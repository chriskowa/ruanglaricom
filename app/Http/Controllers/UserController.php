<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\User;
use Illuminate\Http\Request;

class UserController extends Controller
{
    /**
     * Sort modes accepted by the runner directory.
     * Anything outside this list falls back to "active".
     */
    private const SORTS = ['active', 'newest', 'name', 'followed'];

    public function index(Request $request)
    {
        // Get role from route parameter or input payload
        $role = $request->route('role') ?? $request->input('role');

        $query = User::query();

        // Filter by role
        if ($role) {
            $query->where('role', $role);
        } else {
            // Default: show runners and coaches
            $query->whereIn('role', ['runner', 'coach']);
        }

        // Search by name, username, or email
        if ($request->filled('q')) {
            $term = '%'.$request->q.'%';
            $query->where(function ($q) use ($term) {
                $q->where('name', 'like', $term)
                    ->orWhere('username', 'like', $term)
                    ->orWhere('email', 'like', $term);
            });
        }

        // Filter by gender
        if ($request->filled('gender')) {
            $query->where('gender', $request->gender);
        }

        // Filter by city
        if ($request->filled('city_id')) {
            $query->where('city_id', $request->city_id);
        }

        if (auth()->check()) {
            $query->withExists(['followers as is_following' => function ($q) {
                $q->where('follower_id', auth()->id());
            }]);
        }

        $sort = in_array($request->input('sort'), self::SORTS, true) ? $request->input('sort') : 'active';

        $query->with('city.province')
            ->withCount(['followers', 'following']);

        switch ($sort) {
            case 'newest':
                $query->orderByDesc('created_at');
                break;
            case 'name':
                $query->orderBy('name');
                break;
            case 'followed':
                $query->orderByDesc('followers_count');
                break;
            default:
                $query->orderByDesc('run_points')
                    ->orderByDesc('weekly_volume')
                    ->orderBy('name');
                break;
        }

        $users = $query->paginate(12)->withQueryString();

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($users);
        }

        $cities = City::with('province')->orderBy('name')->get();
        $title = $role === 'coach' ? 'Daftar Coach' : ($role === 'runner' ? 'Daftar Runner' : 'Daftar User');

        $topRunnersQuery = User::query()
            ->when($role, function ($q) use ($role) {
                $q->where('role', $role);
            }, function ($q) {
                $q->whereIn('role', ['runner', 'coach']);
            });

        if (auth()->check()) {
            $topRunnersQuery->withExists(['followers as is_following' => function ($q) {
                $q->where('follower_id', auth()->id());
            }]);
        }

        $topRunners = $topRunnersQuery->with('city.province', 'wallet')
            ->withCount(['followers', 'following'])
            ->orderByDesc('weekly_volume')
            ->orderByDesc('run_points')
            ->take(2)
            ->get();

        $totalRunners = $role
            ? User::where('role', $role)->count()
            : User::whereIn('role', ['runner', 'coach'])->count();

        return view('users.index', [
            'users' => $users,
            'topRunners' => $topRunners,
            'cities' => $cities,
            'title' => $title,
            'role' => $role,
            'sort' => $sort,
            'totalRunners' => $totalRunners,
            'filters' => $request->only(['q', 'gender', 'city_id', 'sort']),
        ]);
    }
}
