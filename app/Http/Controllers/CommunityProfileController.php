<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Community;
use App\Models\RunThread;
use Illuminate\Http\Request;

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
        $community = Community::with(['city', 'owner:id,name,avatar,username'])
            ->withCount('members')
            ->where('slug', $slug)
            ->firstOrFail();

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

        return view('community.detail', compact(
            'community',
            'schedules',
            'captains',
            'faqs',
            'upcomingRuns',
            'canManage',
            'otherCommunities'
        ));
    }
}
