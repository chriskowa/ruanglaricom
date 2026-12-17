<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Community;
use App\Models\CommunityMember;
use App\Models\Marketplace\MarketplaceProduct;
use App\Models\RunThread;
use App\Models\StravaActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CommunityProfileController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $cityId = $request->query('city_id');
        $hasSchedule = $request->boolean('has_schedule');
        $sort = (string) $request->query('sort', 'active');

        $query = Community::query()
            ->with([
                'city',
                'owner:id,name,avatar',
                'upcomingRunThreads' => function ($q) {
                    $q->withCount(['participants as joined_count' => fn ($p) => $p->where('status', 'joined')])
                        ->limit(2);
                },
            ])
            ->withCount(['members', 'upcomingRunThreads'])
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', 'active');
            });

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('tagline', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('home_base', 'like', "%{$search}%")
                    ->orWhereHas('city', fn ($c) => $c->where('name', 'like', "%{$search}%"));
            });
        }

        if ($cityId) {
            $query->where('city_id', (int) $cityId);
        }

        if ($hasSchedule) {
            $query->whereHas('upcomingRunThreads');
        }

        match ($sort) {
            'newest' => $query->latest(),
            'az' => $query->orderBy('name'),
            'schedules' => $query->orderByDesc('upcoming_run_threads_count')->latest(),
            default => $query->orderByDesc('is_verified')
                ->orderByDesc('upcoming_run_threads_count')
                ->latest(),
        };

        $communities = $query->paginate(12)->withQueryString();

        $cities = City::query()
            ->whereHas('communities', function ($q) {
                $q->whereNull('status')->orWhere('status', 'active');
            })
            ->withCount(['communities' => function ($q) {
                $q->whereNull('status')->orWhere('status', 'active');
            }])
            ->orderBy('name')
            ->get();

        $upcomingCommunityRuns = RunThread::query()
            ->with([
                'community:id,name,slug,logo,city_id',
                'community.city:id,name',
                'creator:id,name,avatar',
                'participants' => fn ($q) => $q->whereIn('status', ['joined', 'pending']),
            ])
            ->whereNotNull('community_id')
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->where('start_date', '>=', now()->toDateString())
            ->orderBy('start_date')
            ->orderBy('start_time')
            ->limit(6)
            ->get();

        $totalCommunities = Community::where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))->count();
        $totalCities = Community::where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))
            ->whereNotNull('city_id')
            ->distinct('city_id')
            ->count('city_id');
        $totalActiveRuns = RunThread::whereNotNull('community_id')
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->where('start_date', '>=', now()->toDateString())
            ->count();

        return view('community.directory', compact(
            'communities',
            'cities',
            'upcomingCommunityRuns',
            'totalCommunities',
            'totalCities',
            'totalActiveRuns',
            'search',
            'cityId',
            'hasSchedule',
            'sort'
        ));
    }

    public function show($slug)
    {
        $community = Community::with([
            'city',
            'owner:id,name,avatar,username,strava_id',
            'members' => fn ($q) => $q
                ->where(fn ($w) => $w->whereNull('status')->orWhere('status', 'approved'))
                ->with('user.city:id,name')
                ->latest(),
        ])
            ->withCount(['members' => fn ($q) => $q->where(fn ($w) => $q->whereNull('status')->orWhere('status', 'approved'))])
            ->where('slug', $slug)
            ->firstOrFail();

        $currentMembership = auth()->check()
            ? CommunityMember::where('community_id', $community->id)
                ->where('user_id', auth()->id())
                ->first()
            : null;

        // Process weekly static schedules
        $schedules = collect($community->schedules ?? [])
            ->filter(fn ($s) => ! empty($s['day']) || ! empty($s['activity']))
            ->map(function ($s) {
                return [
                    'day' => $s['day'] ?? '',
                    'time' => $s['time'] ?? '',
                    'type' => $s['activity'] ?? '',
                    'loc' => $s['location'] ?? '',
                ];
            })
            ->values();

        // Process captains with safe fallback avatar
        $captains = collect($community->captains ?? [])
            ->filter(fn ($c) => ! empty($c['name']))
            ->map(function ($c) {
                $img = ! empty($c['image'])
                    ? (str_starts_with($c['image'], 'http') ? $c['image'] : asset('storage/'.ltrim($c['image'], '/')))
                    : asset('images/default-male.svg');

                return [
                    'name' => $c['name'] ?? '',
                    'role' => $c['role'] ?? 'Captain',
                    'img' => $img,
                ];
            })
            ->values();

        // Process FAQs
        $faqs = collect($community->faqs ?? [])
            ->filter(fn ($f) => ! empty($f['question']))
            ->map(function ($f) {
                return [
                    'question' => $f['question'] ?? '',
                    'answer' => $f['answer'] ?? '',
                ];
            })
            ->values();

        // Live upcoming schedules powered by RunConnect
        $upcomingRuns = $community->upcomingRunThreads()
            ->with([
                'creator:id,name,avatar',
                'participants' => fn ($q) => $q->whereIn('status', ['joined', 'pending'])->with('user:id,name,avatar'),
            ])
            ->limit(20)
            ->get();

        $canManage = auth()->check()
            && ((int) $community->owner_user_id === (int) auth()->id() || auth()->user()->role === 'admin');

        $otherCommunities = Community::with('city')
            ->withCount('upcomingRunThreads')
            ->where('id', '!=', $community->id)
            ->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))
            ->when($community->city_id, fn ($q) => $q->orderByRaw('CASE WHEN city_id = ? THEN 0 ELSE 1 END', [$community->city_id]))
            ->orderByDesc('upcoming_run_threads_count')
            ->latest()
            ->limit(3)
            ->get();

        $upcomingRaces = \App\Models\Event::published()
            ->upcoming()
            ->with('city:id,name')
            ->select(['id', 'name', 'slug', 'start_at', 'location_name', 'city_id', 'event_kind', 'external_registration_link', 'hero_image'])
            ->when($community->city_id, fn ($q) => $q->orderByRaw('CASE WHEN city_id = ? THEN 0 ELSE 1 END', [$community->city_id]))
            ->orderBy('start_at')
            ->limit(5)
            ->get();

        // Pinned Announcements
        $announcements = collect($community->announcements ?? [])
            ->filter(fn ($a) => ! empty($a['title']) && ($a['active'] ?? true))
            ->map(fn ($a) => [
                'title' => (string) ($a['title'] ?? ''),
                'body' => (string) ($a['body'] ?? ''),
                'level' => (string) ($a['level'] ?? 'info'),
                'date' => (string) ($a['date'] ?? ''),
            ])
            ->values();

        // Community Partners & Sponsors
        $sponsors = collect($community->sponsors ?? [])
            ->filter(fn ($s) => ! empty($s['name']))
            ->map(function ($s) {
                $logo = $s['logo'] ?? null;
                $logoUrl = $logo
                    ? (str_starts_with($logo, 'http') ? $logo : asset('storage/'.ltrim($logo, '/')))
                    : null;

                return [
                    'name' => (string) ($s['name'] ?? ''),
                    'tier' => (string) ($s['tier'] ?? 'Partner'),
                    'benefit' => (string) ($s['benefit'] ?? ''),
                    'url' => (string) ($s['url'] ?? ''),
                    'logo_url' => $logoUrl,
                ];
            })
            ->values();

        // Linked Marketplace Merchandise Products
        $merchIds = collect($community->merchandise_product_ids ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $merchandiseProducts = ! empty($merchIds)
            ? MarketplaceProduct::publicListing()
                ->with(['primaryImage', 'images', 'category'])
                ->whereIn('id', $merchIds)
                ->get()
            : collect();

        // Monthly Strava Leaderboard for approved members
        $memberUserIds = $community->members
            ->pluck('user_id')
            ->push($community->owner_user_id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $stravaLeaderboard = collect();
        if (! empty($memberUserIds)) {
            $cacheKey = 'community:'.$community->id.':strava_leaderboard:'.now()->format('Y-m');
            $stravaLeaderboard = Cache::remember($cacheKey, 900, function () use ($memberUserIds) {
                return StravaActivity::query()
                    ->whereIn('user_id', $memberUserIds)
                    ->whereBetween('start_date', [now()->startOfMonth(), now()->endOfMonth()])
                    ->where(fn ($q) => $q->whereIn('type', ['Run', 'TrailRun', 'VirtualRun'])->orWhereNull('type'))
                    ->selectRaw('user_id, COUNT(*) as runs_count, SUM(distance_m) as total_distance_m, SUM(moving_time_s) as total_moving_time_s')
                    ->groupBy('user_id')
                    ->orderByDesc('total_distance_m')
                    ->limit(8)
                    ->with('user:id,name,avatar,username')
                    ->get();
            });
        }

        return view('community.detail', compact(
            'community',
            'schedules',
            'captains',
            'faqs',
            'announcements',
            'sponsors',
            'merchandiseProducts',
            'stravaLeaderboard',
            'currentMembership',
            'upcomingRuns',
            'upcomingRaces',
            'canManage',
            'otherCommunities'
        ));
    }

    public function join(Request $request, $slug)
    {
        $community = Community::where('slug', $slug)->firstOrFail();

        if (! $community->allow_public_join) {
            return response()->json(['ok' => false, 'message' => 'Pendaftaran anggota baru sedang ditutup oleh admin komunitas.'], 422);
        }

        $user = $request->user();
        $existing = CommunityMember::where('community_id', $community->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing && $existing->status === 'approved') {
            return response()->json(['ok' => false, 'message' => 'Kamu sudah terdaftar sebagai anggota komunitas ini.'], 422);
        }

        if ($existing && $existing->status === 'pending') {
            return response()->json(['ok' => false, 'message' => 'Permintaan bergabungmu sedang menunggu persetujuan admin komunitas.'], 422);
        }

        $validated = $request->validate([
            'phone' => 'nullable|string|max:30',
            'jersey_size' => 'nullable|string|max:10',
            'pace_note' => 'nullable|string|max:40',
            'bio' => 'nullable|string|max:300',
        ]);

        $status = $community->auto_approve_join ? 'approved' : 'pending';

        if ($existing) {
            $existing->update([
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $validated['phone'] ?? $existing->phone,
                'jersey_size' => $validated['jersey_size'] ?? $existing->jersey_size,
                'pace_note' => $validated['pace_note'] ?? $existing->pace_note,
                'bio' => $validated['bio'] ?? $existing->bio,
                'status' => $status,
            ]);
        } else {
            CommunityMember::create([
                'community_id' => $community->id,
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $validated['phone'] ?? $user->phone,
                'jersey_size' => $validated['jersey_size'] ?? null,
                'pace_note' => $validated['pace_note'] ?? null,
                'bio' => $validated['bio'] ?? null,
                'role_title' => 'Member',
                'status' => $status,
            ]);
        }

        Cache::forget('community:'.$community->id.':strava_leaderboard:'.now()->format('Y-m'));

        $msg = $status === 'approved'
            ? 'Selamat bergabung! Kamu resmi tercatat sebagai anggota '.$community->name.'.'
            : 'Permintaan bergabung terkirim. Admin komunitas akan segera meninjau pendaftaranmu.';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'status' => $status,
                'message' => $msg,
            ]);
        }

        return back()->with('success', $msg);
    }
}
