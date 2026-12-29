<?php

namespace App\Http\Controllers\Runner;

use App\Http\Controllers\Controller;
use App\Models\AppSettings;
use App\Models\City;
use App\Models\Community;
use App\Models\CommunityMember;
use App\Models\Marketplace\MarketplaceProduct;
use App\Models\RunThread;
use App\Models\RunThreadParticipant;
use App\Models\User;
use App\Models\UserAchievement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Models\Notification;
use App\Models\RunLinkPage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class CommunityManageController extends Controller
{
    private function authorizeOwner(Community $community): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403);
        }

        if ((int) $community->owner_user_id !== (int) $user->id && $user->role !== 'admin') {
            abort(403, 'Anda tidak memiliki izin mengelola komunitas ini.');
        }
    }

    public function index()
    {
        $user = Auth::user();
        $communities = Community::with('city')
            ->withCount(['upcomingRunThreads', 'runThreads', 'members'])
            ->where('owner_user_id', $user->id)
            ->latest()
            ->get();

        return view('runner.communities.index', compact('communities'));
    }

    public function create()
    {
        $cities = City::orderBy('name')->get();
        $community = null;
        $upcomingRuns = collect();
        $pastRuns = collect();
        $members = collect();
        $mapConfig = AppSettings::mapConfig();

        return view('runner.communities.form', compact('community', 'cities', 'upcomingRuns', 'pastRuns', 'members', 'mapConfig'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateCommunity($request);
        $data = $this->prepareCommunityPayload($request, $validated);

        $baseSlug = Str::slug($validated['slug'] ?: $validated['name']);
        if ($baseSlug === '') {
            $baseSlug = 'komunitas';
        }
        $slug = $baseSlug;
        $suffix = 2;
        while (Community::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        $data['slug'] = $slug;
        $data['owner_user_id'] = Auth::id();
        $data['status'] = 'active';
        $data['theme_color'] = $validated['theme_color'] ?? 'neon';

        $community = Community::create($data);

        return redirect()
            ->route('runner.communities.edit', ['community' => $community->id, 'tab' => 'schedules'])
            ->with('success', 'Komunitas berhasil didaftarkan. Halaman publik Anda sudah aktif di /komunitas/'.$community->slug.' — sekarang Anda bisa membuat jadwal lari RunConnect.');
    }

    public function edit(Community $community)
    {
        $this->authorizeOwner($community);

        $cities = City::orderBy('name')->get();
        $upcomingRuns = $community->upcomingRunThreads()
            ->with([
                'participants' => fn ($q) => $q->whereIn('status', ['joined', 'pending'])->with('user:id,name,avatar,phone'),
            ])
            ->withCount(['participants as joined_count' => fn ($q) => $q->where('status', 'joined')])
            ->get();

        $pastRuns = $community->runThreads()
            ->withCount(['participants as joined_count' => fn ($q) => $q->where('status', 'joined')])
            ->where(function ($q) {
                $q->where('start_date', '<', now()->toDateString())
                    ->orWhereIn('status', ['completed', 'cancelled']);
            })
            ->latest('start_date')
            ->limit(10)
            ->get();

        $mapConfig = AppSettings::mapConfig();
        $members = $community->members()->with('user.city')->latest()->get();
        $sellerProducts = MarketplaceProduct::where('user_id', $community->owner_user_id)
            ->where(fn ($q) => $q->whereNull('is_archived')->orWhere('is_archived', false))
            ->with('primaryImage')
            ->latest()
            ->get(['id', 'title', 'slug', 'price', 'stock', 'is_active', 'is_sold']);

        return view('runner.communities.form', compact('community', 'cities', 'upcomingRuns', 'pastRuns', 'members', 'sellerProducts', 'mapConfig'));
    }

    public function update(Request $request, Community $community)
    {
        $this->authorizeOwner($community);

        $validated = $this->validateCommunity($request, $community->id);
        $data = $this->prepareCommunityPayload($request, $validated, $community);

        if (! empty($validated['slug'])) {
            $data['slug'] = Str::slug($validated['slug']);
        }

        $community->update($data);
        RunLinkPage::forgetSubdomainMapCache();

        return redirect()
            ->route('runner.communities.edit', ['community' => $community->id, 'tab' => 'profile'])
            ->with('success', 'Profil & landing page komunitas berhasil diperbarui.');
    }

    public function storeSchedule(Request $request, Community $community)
    {
        $this->authorizeOwner($community);

        $validated = $request->validate([
            'title' => 'required|string|max:100',
            'type' => 'required|string|in:Community Run,Casual Run,Long Run,Speed Session,Recovery Run,Race Prep',
            'run_distance_km' => 'required|numeric|min:0.5|max:100',
            'pace_min' => 'nullable|string|max:10',
            'pace_max' => 'nullable|string|max:10',
            'start_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|string|max:10',
            'start_location_name' => 'required|string|max:150',
            'start_latitude' => 'required|numeric|between:-90,90',
            'start_longitude' => 'required|numeric|between:-180,180',
            'quota' => 'required|integer|min:2|max:200',
            'entry_fee' => 'nullable|integer|min:0|max:5000000',
            'visibility' => 'required|string|in:public,community',
            'description' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:500',
            'route_url' => 'nullable|url|max:255',
            'gpx_file' => 'nullable|file|max:5120',
            'is_beginner_friendly' => 'nullable|boolean',
            'is_women_friendly' => 'nullable|boolean',
            'recurrence_type' => 'required|string|in:none,daily,weekly',
            'recurrence_count' => 'nullable|integer|min:1|max:14',
            'recurrence_days' => 'nullable|array',
            'recurrence_days.*' => 'integer|between:0,6',
        ]);

        $recurrenceType = $validated['recurrence_type'];
        $recurrenceCount = (int) ($validated['recurrence_count'] ?? ($recurrenceType === 'daily' ? 7 : ($recurrenceType === 'weekly' ? 4 : 1)));
        $recurrenceDays = collect($validated['recurrence_days'] ?? [])
            ->map(fn ($d) => (int) $d)
            ->unique()
            ->sort()
            ->values()
            ->all();

        $startDate = Carbon::parse($validated['start_date'])->startOfDay();
        $dates = [];

        if ($recurrenceType === 'none') {
            $dates[] = $startDate->copy();
        } elseif ($recurrenceType === 'daily') {
            $daysCount = min(max($recurrenceCount, 1), 14);
            for ($i = 0; $i < $daysCount; $i++) {
                $dates[] = $startDate->copy()->addDays($i);
            }
        } elseif ($recurrenceType === 'weekly') {
            $weeksCount = min(max($recurrenceCount, 1), 8);
            if (! empty($recurrenceDays)) {
                $endDate = $startDate->copy()->addWeeks($weeksCount)->subDay();
                $cursor = $startDate->copy();
                while ($cursor->lte($endDate) && count($dates) < 24) {
                    if (in_array($cursor->dayOfWeek, $recurrenceDays, true)) {
                        $dates[] = $cursor->copy();
                    }
                    $cursor->addDay();
                }
                if (empty($dates)) {
                    $dates[] = $startDate->copy();
                }
            } else {
                for ($w = 0; $w < $weeksCount; $w++) {
                    $dates[] = $startDate->copy()->addWeeks($w);
                }
                $recurrenceDays = [$startDate->dayOfWeek];
            }
        }

        $gpxPath = null;
        if ($request->hasFile('gpx_file')) {
            $stored = $request->file('gpx_file')->store('gpx', 'public');
            $gpxPath = '/storage/'.$stored;
        }

        $createdCount = 0;

        DB::transaction(function () use ($validated, $community, $dates, $recurrenceType, $recurrenceDays, $gpxPath, &$createdCount) {
            $user = Auth::user();
            $parentId = null;

            foreach ($dates as $idx => $dateObj) {
                $thread = RunThread::create([
                    'creator_id' => $user->id,
                    'community_id' => $community->id,
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'type' => $validated['type'],
                    'run_distance_km' => $validated['run_distance_km'],
                    'pace_min' => ($validated['pace_min'] ?? null) ?: null,
                    'pace_max' => ($validated['pace_max'] ?? null) ?: null,
                    'start_date' => $dateObj->toDateString(),
                    'start_time' => $validated['start_time'],
                    'start_location_name' => $validated['start_location_name'],
                    'start_latitude' => $validated['start_latitude'],
                    'start_longitude' => $validated['start_longitude'],
                    'route_url' => ($validated['route_url'] ?? null) ?: null,
                    'gpx_file_path' => $gpxPath,
                    'quota' => $validated['quota'],
                    'entry_fee' => (int) ($validated['entry_fee'] ?? 0),
                    'status' => 'open',
                    'visibility' => $validated['visibility'],
                    'is_recurring' => $recurrenceType !== 'none',
                    'recurrence_type' => $recurrenceType,
                    'recurrence_days' => $recurrenceType === 'weekly' ? $recurrenceDays : null,
                    'parent_thread_id' => $parentId,
                    'is_beginner_friendly' => (bool) ($validated['is_beginner_friendly'] ?? false),
                    'is_women_friendly' => (bool) ($validated['is_women_friendly'] ?? false),
                    'notes' => $validated['notes'] ?? null,
                ]);

                if ($idx === 0) {
                    $parentId = $thread->id;
                }

                RunThreadParticipant::create([
                    'run_thread_id' => $thread->id,
                    'user_id' => $user->id,
                    'status' => 'joined',
                    'joined_at' => now(),
                ]);

                $createdCount++;
            }

            if ($parentId) {
                $createPts = \App\Models\PointRedemption::reward('create_thread');
                if ($createPts > 0) {
                    UserAchievement::create([
                        'user_id' => $user->id,
                        'activity_type' => 'create_thread',
                        'points' => $createPts,
                        'reference_id' => (string) $parentId,
                    ]);
                    $user->increment('run_points', $createPts);
                }
            }
        });

        $msg = $createdCount > 1
            ? "{$createdCount} sesi jadwal lari komunitas berhasil dipublikasikan ke RunConnect & landing page komunitas."
            : 'Jadwal lari komunitas berhasil dipublikasikan ke RunConnect & landing page komunitas.';

        return redirect()
            ->route('runner.communities.edit', ['community' => $community->id, 'tab' => 'schedules'])
            ->with('success', $msg);
    }

    public function destroySchedule(Request $request, Community $community, RunThread $thread)
    {
        $this->authorizeOwner($community);

        if ((int) $thread->community_id !== (int) $community->id) {
            abort(404);
        }

        if ($request->boolean('delete_series')) {
            $rootId = $thread->parent_thread_id ?: $thread->id;
            RunThread::where('community_id', $community->id)
                ->where(function ($q) use ($rootId) {
                    $q->where('id', $rootId)->orWhere('parent_thread_id', $rootId);
                })
                ->where('start_date', '>=', now()->toDateString())
                ->delete();

            $message = 'Seluruh rangkaian jadwal lari berulang yang akan datang telah dihapus.';
        } else {
            $thread->delete();
            $message = 'Jadwal lari berhasil dihapus dari RunConnect.';
        }

        return redirect()
            ->route('runner.communities.edit', ['community' => $community->id, 'tab' => 'schedules'])
            ->with('success', $message);
    }

    public function uploadMedia(Request $request, Community $community)
    {
        $this->authorizeOwner($community);

        $validated = $request->validate([
            'type' => 'required|in:logo,hero_image,gallery',
            'file' => 'required|image|max:5120',
        ]);

        $type = $validated['type'];
        $path = match ($type) {
            'logo' => $this->storeOptimizedWebp($request->file('file'), 'communities/logos', 512, 82),
            'hero_image' => $this->storeOptimizedWebp($request->file('file'), 'communities/heroes', 1800, 80),
            'gallery' => $this->storeOptimizedWebp($request->file('file'), 'communities/gallery', 1400, 78),
        };

        if ($type === 'logo') {
            if ($community->logo && Storage::disk('public')->exists($community->logo)) {
                Storage::disk('public')->delete($community->logo);
            }
            $community->update(['logo' => $path]);
        } elseif ($type === 'hero_image') {
            if ($community->hero_image && Storage::disk('public')->exists($community->hero_image)) {
                Storage::disk('public')->delete($community->hero_image);
            }
            $community->update(['hero_image' => $path]);
        } else {
            $gallery = is_array($community->gallery) ? $community->gallery : [];
            $gallery[] = $path;
            $community->update(['gallery' => array_values($gallery)]);
        }

        return response()->json([
            'success' => true,
            'type' => $type,
            'path' => $path,
            'url' => asset('storage/'.$path),
        ]);
    }

    public function destroyGalleryItem(Request $request, Community $community)
    {
        $this->authorizeOwner($community);

        $validated = $request->validate([
            'path' => 'required|string|max:255',
        ]);

        $path = $validated['path'];
        $gallery = collect($community->gallery ?? [])
            ->reject(fn ($item) => $item === $path)
            ->values()
            ->all();

        $community->update(['gallery' => $gallery]);

        if (str_starts_with($path, 'communities/gallery/') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'gallery' => $gallery]);
        }

        return back()->with('success', 'Foto galeri berhasil dihapus.');
    }

    public function searchRunners(Request $request, Community $community)
    {
        $this->authorizeOwner($community);

        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['runners' => []]);
        }

        $existingUserIds = $community->members()->whereNotNull('user_id')->pluck('user_id')->all();
        $like = '%'.str_replace(['%', '_'], ['\\%', '\\_'], mb_strtolower($q)).'%';

        $runners = User::query()
            ->with('city:id,name')
            ->whereIn('role', ['runner', 'coach', 'pacer'])
            ->whereNotIn('id', $existingUserIds)
            ->where(function ($query) use ($like) {
                $query->where('name', 'like', $like)
                    ->orWhere('username', 'like', $like)
                    ->orWhere('email', 'like', $like);
            })
            ->select(['id', 'name', 'username', 'email', 'avatar', 'city_id', 'pb_5k', 'pb_10k', 'role'])
            ->limit(10)
            ->get()
            ->map(fn (User $u) => [
                'id' => $u->id,
                'name' => $u->name,
                'username' => $u->username,
                'role' => $u->role,
                'avatar_url' => $u->avatar_url,
                'city' => $u->city?->name,
                'pb_5k' => $u->pb_5k,
                'pb_10k' => $u->pb_10k,
                'profile_url' => route('runner.profile.show', $u->username ?: $u->id),
            ])
            ->values();

        return response()->json(['runners' => $runners]);
    }

    public function storeMember(Request $request, Community $community)
    {
        $this->authorizeOwner($community);

        $validated = $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'name' => 'required_without:user_id|nullable|string|max:120',
            'role_title' => 'nullable|string|max:80',
            'bio' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:180',
            'phone' => 'nullable|string|max:30',
            'photo' => 'nullable|image|max:3072',
        ]);

        $linkedUser = ! empty($validated['user_id']) ? User::with('city:id,name')->find($validated['user_id']) : null;

        if ($linkedUser && $community->members()->where('user_id', $linkedUser->id)->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Runner ini sudah terdaftar sebagai anggota komunitas.',
            ], 422);
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $this->storeOptimizedWebp($request->file('photo'), 'communities/members', 600, 80);
        }

        $member = $community->members()->create([
            'user_id' => $linkedUser?->id,
            'name' => $linkedUser ? $linkedUser->name : trim((string) $validated['name']),
            'role_title' => trim((string) ($validated['role_title'] ?? 'Member')) ?: 'Member',
            'bio' => trim((string) ($validated['bio'] ?? '')) ?: null,
            'email' => $linkedUser?->email ?? ($validated['email'] ?? null),
            'phone' => $validated['phone'] ?? null,
            'photo' => $photoPath,
        ]);

        $member->load('user.city');

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'member' => [
                    'id' => $member->id,
                    'user_id' => $member->user_id,
                    'name' => $member->name,
                    'role_title' => $member->role_title ?: 'Member',
                    'bio' => $member->bio,
                    'photo_url' => $member->photo_url,
                    'city' => $member->user?->city?->name,
                    'username' => $member->user?->username,
                    'pb_5k' => $member->user?->pb_5k,
                    'pb_10k' => $member->user?->pb_10k,
                    'profile_url' => $member->user ? route('runner.profile.show', $member->user->username ?: $member->user->id) : null,
                    'delete_url' => route('runner.communities.members.destroy', [$community, $member]),
                ],
            ], 201);
        }

        return redirect()
            ->route('runner.communities.edit', ['community' => $community->id, 'tab' => 'members'])
            ->with('success', 'Anggota komunitas berhasil ditambahkan.');
    }

    public function destroyMember(Request $request, Community $community, CommunityMember $member)
    {
        $this->authorizeOwner($community);

        if ((int) $member->community_id !== (int) $community->id) {
            abort(404);
        }

        if ($member->photo && Storage::disk('public')->exists($member->photo)) {
            Storage::disk('public')->delete($member->photo);
        }

        $member->delete();

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'member_id' => $member->id]);
        }

        return redirect()
            ->route('runner.communities.edit', ['community' => $community->id, 'tab' => 'members'])
            ->with('success', 'Anggota berhasil dihapus.');
    }

    public function approveMember(Request $request, Community $community, CommunityMember $member)
    {
        $this->authorizeOwner($community);

        if ((int) $member->community_id !== (int) $community->id) {
            abort(404);
        }

        $member->update(['status' => 'approved']);
        Cache::forget('community:'.$community->id.':strava_leaderboard:'.now()->format('Y-m'));

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'member_id' => $member->id, 'status' => 'approved']);
        }

        return redirect()
            ->route('runner.communities.edit', ['community' => $community->id, 'tab' => 'members'])
            ->with('success', 'Permintaan anggota disetujui.');
    }

    public function rejectMember(Request $request, Community $community, CommunityMember $member)
    {
        $this->authorizeOwner($community);

        if ((int) $member->community_id !== (int) $community->id) {
            abort(404);
        }

        $member->update(['status' => 'rejected']);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'member_id' => $member->id, 'status' => 'rejected']);
        }

        return redirect()
            ->route('runner.communities.edit', ['community' => $community->id, 'tab' => 'members'])
            ->with('success', 'Permintaan anggota ditolak.');
    }

    private function validateCommunity(Request $request, ?int $ignoreId = null): array
    {
        $slugRule = $ignoreId
            ? 'nullable|string|max:120|unique:communities,slug,'.$ignoreId
            : 'nullable|string|max:120|unique:communities,slug';

        return $request->validate([
            'name' => 'required|string|max:160',
            'tagline' => 'nullable|string|max:180',
            'slug' => $slugRule,
            'city_id' => 'required|exists:cities,id',
            'home_base' => 'nullable|string|max:180',
            'office_address' => 'nullable|string|max:500',
            'pic_name' => 'required|string|max:160',
            'pic_email' => 'required|email|max:180',
            'pic_phone' => 'required|string|max:30',
            'description' => 'nullable|string|max:20000',
            'vision' => 'nullable|string|max:2000',
            'mission' => 'nullable|string|max:4000',
            'logo' => 'nullable|image|max:2048',
            'hero_image' => 'nullable|image|max:4096',
            'theme_color' => ['nullable', 'string', 'max:20', 'regex:/^(lime|orange|red|sky|pink|violet|neon|dark|blue|#[0-9a-fA-F]{3,6})$/'],
            'landing_template' => 'nullable|string|in:light,dark,metal,skena,pink',
            'wa_group_link' => 'nullable|url|max:255',
            'instagram_link' => 'nullable|url|max:255',
            'tiktok_link' => 'nullable|url|max:255',
            'strava_club_url' => 'nullable|url|max:255',
            'strava_connected' => 'nullable|boolean',
            'schedules' => 'nullable|array',
            'schedules.*.day' => 'nullable|string|max:40',
            'schedules.*.time' => 'nullable|string|max:40',
            'schedules.*.activity' => 'nullable|string|max:120',
            'schedules.*.location' => 'nullable|string|max:160',
            'captains' => 'nullable|array',
            'captains.*.name' => 'nullable|string|max:120',
            'captains.*.role' => 'nullable|string|max:80',
            'captains.*.existing_image' => 'nullable|string|max:255',
            'captains.*.image' => 'nullable|image|max:2048',
            'faqs' => 'nullable|array',
            'faqs.*.question' => 'nullable|string|max:255',
            'faqs.*.answer' => 'nullable|string|max:1000',
            'allow_public_join' => 'nullable|boolean',
            'auto_approve_join' => 'nullable|boolean',
            'merchandise_product_ids' => 'nullable|array',
            'merchandise_product_ids.*' => 'integer',
            'announcements' => 'nullable|array',
            'announcements.*.title' => 'nullable|string|max:160',
            'announcements.*.body' => 'nullable|string|max:600',
            'announcements.*.level' => 'nullable|string|in:info,urgent,event',
            'announcements.*.date' => 'nullable|string|max:40',
            'announcements.*.active' => 'nullable|boolean',
            'sponsors' => 'nullable|array',
            'sponsors.*.name' => 'nullable|string|max:140',
            'sponsors.*.tier' => 'nullable|string|max:60',
            'sponsors.*.benefit' => 'nullable|string|max:200',
            'sponsors.*.url' => 'nullable|url|max:255',
            'sponsors.*.existing_logo' => 'nullable|string|max:255',
            'sponsors.*.logo' => 'nullable|image|max:2048',
        ]);
    }

    private function prepareCommunityPayload(Request $request, array $validated, ?Community $existing = null): array
    {
        $stravaClubUrl = $validated['strava_club_url'] ?? null;
        $stravaClubId = null;
        if ($stravaClubUrl && preg_match('#strava\.com/clubs/([^/?\#]+)#i', $stravaClubUrl, $m)) {
            $stravaClubId = $m[1];
        }

        $data = [
            'name' => $validated['name'],
            'tagline' => $validated['tagline'] ?? null,
            'city_id' => $validated['city_id'],
            'home_base' => $validated['home_base'] ?? null,
            'office_address' => $validated['office_address'] ?? null,
            'pic_name' => $validated['pic_name'],
            'pic_email' => $validated['pic_email'],
            'pic_phone' => $validated['pic_phone'],
            'description' => $validated['description'] ?? null,
            'vision' => $validated['vision'] ?? null,
            'mission' => $validated['mission'] ?? null,
            'theme_color' => $validated['theme_color'] ?? ($existing?->theme_color ?? 'lime'),
            'landing_template' => $validated['landing_template'] ?? ($existing?->landing_template ?? 'dark'),
            'wa_group_link' => $validated['wa_group_link'] ?? null,
            'instagram_link' => $validated['instagram_link'] ?? null,
            'tiktok_link' => $validated['tiktok_link'] ?? null,
            'strava_club_url' => $stravaClubUrl,
            'strava_club_id' => $stravaClubId,
            'strava_connected' => (bool) ($stravaClubUrl || Auth::user()?->strava_id),
        ];

        if ($request->hasFile('logo')) {
            if ($existing?->logo && Storage::disk('public')->exists($existing->logo)) {
                Storage::disk('public')->delete($existing->logo);
            }
            $data['logo'] = $this->storeOptimizedWebp($request->file('logo'), 'communities/logos', 512, 82);
        }

        if ($request->hasFile('hero_image')) {
            if ($existing?->hero_image && Storage::disk('public')->exists($existing->hero_image)) {
                Storage::disk('public')->delete($existing->hero_image);
            }
            $data['hero_image'] = $this->storeOptimizedWebp($request->file('hero_image'), 'communities/heroes', 1800, 80);
        }

        // Clean schedules
        $data['schedules'] = collect($request->input('schedules', []))
            ->filter(fn ($s) => ! empty(trim((string) ($s['day'] ?? ''))) || ! empty(trim((string) ($s['activity'] ?? ''))))
            ->map(fn ($s) => [
                'day' => trim((string) ($s['day'] ?? '')),
                'time' => trim((string) ($s['time'] ?? '')),
                'activity' => trim((string) ($s['activity'] ?? '')),
                'location' => trim((string) ($s['location'] ?? '')),
            ])
            ->values()
            ->all();

        // Clean captains + image uploads
        $captainsInput = $request->input('captains', []);
        $processedCaptains = [];
        foreach ($captainsInput as $idx => $cap) {
            $name = trim((string) ($cap['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $imgPath = $cap['existing_image'] ?? null;
            if ($request->hasFile("captains.{$idx}.image")) {
                $imgPath = $this->storeOptimizedWebp($request->file("captains.{$idx}.image"), 'communities/captains', 600, 80);
            }
            $processedCaptains[] = [
                'name' => $name,
                'role' => trim((string) ($cap['role'] ?? 'Captain')),
                'image' => $imgPath,
            ];
        }
        $data['captains'] = $processedCaptains;

        // Clean FAQs
        $data['faqs'] = collect($request->input('faqs', []))
            ->filter(fn ($f) => ! empty(trim((string) ($f['question'] ?? ''))) && ! empty(trim((string) ($f['answer'] ?? ''))))
            ->map(fn ($f) => [
                'question' => trim((string) ($f['question'] ?? '')),
                'answer' => trim((string) ($f['answer'] ?? '')),
            ])
            ->values()
            ->all();

        // Recruitment toggles
        $data['allow_public_join'] = $request->boolean('allow_public_join', true);
        $data['auto_approve_join'] = $request->boolean('auto_approve_join', false);

        // Linked Marketplace Merchandise Products (owned by community owner)
        $ownerId = $existing?->owner_user_id ?? Auth::id();
        $requestedProductIds = collect($request->input('merchandise_product_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();
        $data['merchandise_product_ids'] = ! empty($requestedProductIds)
            ? MarketplaceProduct::where('user_id', $ownerId)
                ->whereIn('id', $requestedProductIds)
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all()
            : [];

        // Clean Announcements
        $data['announcements'] = collect($request->input('announcements', []))
            ->filter(fn ($a) => ! empty(trim((string) ($a['title'] ?? ''))))
            ->map(fn ($a) => [
                'title' => trim((string) ($a['title'] ?? '')),
                'body' => trim((string) ($a['body'] ?? '')),
                'level' => in_array(($a['level'] ?? 'info'), ['info', 'urgent', 'event'], true) ? $a['level'] : 'info',
                'date' => trim((string) ($a['date'] ?? '')),
                'active' => ! isset($a['active']) || (bool) $a['active'],
            ])
            ->values()
            ->all();

        // Clean Sponsors + WebP logo upload
        $sponsorsInput = $request->input('sponsors', []);
        $processedSponsors = [];
        foreach ($sponsorsInput as $idx => $sp) {
            $name = trim((string) ($sp['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $logoPath = $sp['existing_logo'] ?? null;
            if ($request->hasFile("sponsors.{$idx}.logo")) {
                $logoPath = $this->storeOptimizedWebp($request->file("sponsors.{$idx}.logo"), 'communities/sponsors', 512, 82);
            }
            $processedSponsors[] = [
                'name' => $name,
                'tier' => trim((string) ($sp['tier'] ?? 'Partner')),
                'benefit' => trim((string) ($sp['benefit'] ?? '')),
                'url' => trim((string) ($sp['url'] ?? '')),
                'logo' => $logoPath,
            ];
        }
        $data['sponsors'] = $processedSponsors;

        return $data;
    }

    private function storeOptimizedWebp($file, string $folder, int $maxWidth = 1400, int $quality = 80): string
    {
        try {
            $manager = new ImageManager(new Driver);
            $image = $manager->read($file);
            if ($image->width() > $maxWidth) {
                $image->scaleDown(width: $maxWidth);
            }
            $filename = uniqid('', true).'_'.time().'.webp';
            $path = trim($folder, '/').'/'.$filename;
            Storage::disk('public')->put($path, (string) $image->toWebp($quality));

            return $path;
        } catch (\Throwable $e) {
            return $file->store($folder, 'public');
        }
    }

    public function requestSubdomain(Request $request, Community $community)
    {
        $this->authorizeOwner($community);

        $raw = strtolower(trim((string) $request->input('custom_subdomain')));
        $raw = preg_replace('/\.ruanglari\.(com|id)$/i', '', $raw);
        $request->merge(['custom_subdomain' => $raw]);

        $data = $request->validate([
            'custom_subdomain' => [
                'required',
                'string',
                'min:3',
                'max:30',
                'regex:/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/',
                Rule::unique('communities', 'custom_subdomain')->ignore($community->id),
            ],
        ], [
            'custom_subdomain.required' => 'Subdomain wajib diisi.',
            'custom_subdomain.min' => 'Subdomain minimal 3 karakter.',
            'custom_subdomain.max' => 'Subdomain maksimal 30 karakter.',
            'custom_subdomain.regex' => 'Subdomain hanya boleh huruf kecil, angka, dan tanda strip (-) tanpa titik/spasi.',
            'custom_subdomain.unique' => 'Subdomain ini sudah digunakan atau sedang diajukan komunitas lain.',
        ]);

        $sub = strtolower($data['custom_subdomain']);
        if (in_array($sub, RunLinkPage::reservedSubdomains(), true)) {
            return back()->withInput()->withErrors([
                'custom_subdomain' => 'Subdomain "'.$sub.'.ruanglari.com" dicadangkan sistem dan tidak dapat diajukan.',
            ]);
        }

        if (RunLinkPage::isSubdomainTaken($sub, null, $community->id)) {
            return back()->withInput()->withErrors([
                'custom_subdomain' => 'Subdomain ini sudah digunakan atau sedang diajukan oleh pengguna atau komunitas lain.',
            ]);
        }

        if ($community->subdomain_status === 'approved' && $community->custom_subdomain === $sub) {
            return back()->with('info', 'Subdomain '.$sub.'.ruanglari.com sudah aktif untuk komunitas ini.');
        }

        $community->update([
            'custom_subdomain' => $sub,
            'subdomain_status' => 'pending',
            'subdomain_note' => null,
            'subdomain_requested_at' => now(),
            'subdomain_reviewed_by' => null,
            'subdomain_reviewed_at' => null,
        ]);

        RunLinkPage::forgetSubdomainMapCache();

        try {
            User::where('role', 'admin')->pluck('id')->each(function (int $adminId) use ($community, $sub) {
                Notification::create([
                    'user_id' => $adminId,
                    'type' => 'community_subdomain',
                    'title' => 'Pengajuan Subdomain Komunitas Baru',
                    'message' => 'Komunitas '.$community->name.' mengajukan '.$sub.'.ruanglari.com. Tinjau di Admin RunLink → Subdomain.',
                    'reference_type' => Community::class,
                    'reference_id' => $community->id,
                    'is_read' => false,
                ]);
            });
        } catch (\Throwable $e) {
            // Non-blocking notification
        }

        return redirect()
            ->route('runner.communities.edit', ['community' => $community->id, 'tab' => 'profile'])
            ->with('success', 'Pengajuan subdomain '.$sub.'.ruanglari.com untuk '.$community->name.' berhasil dikirim. Menunggu persetujuan admin RuangLari.');
    }

    public function cancelSubdomain(Community $community)
    {
        $this->authorizeOwner($community);

        $community->update([
            'custom_subdomain' => null,
            'subdomain_status' => 'none',
            'subdomain_note' => null,
            'subdomain_requested_at' => null,
            'subdomain_reviewed_by' => null,
            'subdomain_reviewed_at' => null,
        ]);

        RunLinkPage::forgetSubdomainMapCache();

        return redirect()
            ->route('runner.communities.edit', ['community' => $community->id, 'tab' => 'profile'])
            ->with('success', 'Subdomain komunitas dilepas. Halaman tetap aktif di /komunitas/'.$community->slug.'.');
    }
}
