<?php

namespace App\Http\Controllers\Runner;

use App\Http\Controllers\Controller;
use App\Models\AppSettings;
use App\Models\City;
use App\Models\Community;
use App\Models\RunThread;
use App\Models\RunThreadParticipant;
use App\Models\UserAchievement;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        $mapConfig = AppSettings::mapConfig();

        return view('runner.communities.form', compact('community', 'cities', 'upcomingRuns', 'pastRuns', 'mapConfig'));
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

        return view('runner.communities.form', compact('community', 'cities', 'upcomingRuns', 'pastRuns', 'mapConfig'));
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
                UserAchievement::create([
                    'user_id' => $user->id,
                    'activity_type' => 'create_thread',
                    'points' => 50,
                    'reference_id' => (string) $parentId,
                ]);
                $user->increment('run_points', 50);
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
            'pic_name' => 'required|string|max:160',
            'pic_email' => 'required|email|max:180',
            'pic_phone' => 'required|string|max:30',
            'description' => 'nullable|string|max:3000',
            'logo' => 'nullable|image|max:2048',
            'hero_image' => 'nullable|image|max:4096',
            'theme_color' => 'nullable|string|in:neon,dark,blue,red',
            'wa_group_link' => 'nullable|url|max:255',
            'instagram_link' => 'nullable|url|max:255',
            'tiktok_link' => 'nullable|url|max:255',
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
        ]);
    }

    private function prepareCommunityPayload(Request $request, array $validated, ?Community $existing = null): array
    {
        $data = [
            'name' => $validated['name'],
            'tagline' => $validated['tagline'] ?? null,
            'city_id' => $validated['city_id'],
            'home_base' => $validated['home_base'] ?? null,
            'pic_name' => $validated['pic_name'],
            'pic_email' => $validated['pic_email'],
            'pic_phone' => $validated['pic_phone'],
            'description' => $validated['description'] ?? null,
            'wa_group_link' => $validated['wa_group_link'] ?? null,
            'instagram_link' => $validated['instagram_link'] ?? null,
            'tiktok_link' => $validated['tiktok_link'] ?? null,
        ];

        if ($request->hasFile('logo')) {
            if ($existing?->logo && Storage::disk('public')->exists($existing->logo)) {
                Storage::disk('public')->delete($existing->logo);
            }
            $data['logo'] = $request->file('logo')->store('communities/logos', 'public');
        }

        if ($request->hasFile('hero_image')) {
            if ($existing?->hero_image && Storage::disk('public')->exists($existing->hero_image)) {
                Storage::disk('public')->delete($existing->hero_image);
            }
            $data['hero_image'] = $request->file('hero_image')->store('communities/heroes', 'public');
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
                $imgPath = $request->file("captains.{$idx}.image")->store('communities/captains', 'public');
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

        return $data;
    }
}
