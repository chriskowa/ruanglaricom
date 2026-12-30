<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\Api\V1\RunningEventResource;
use App\Models\City;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class EventCalendarApiController extends BaseApiController
{
    /**
     * Browse upcoming race events calendar with filters
     */
    private function catalog(Request $request): Builder
    {
        $request->validate([
            'month' => ['sometimes', 'regex:/^(?:[1-9][0-9]{3}-(?:0[1-9]|1[0-2])|0?[1-9]|1[0-2])$/'],
            'per_page' => 'sometimes|integer|between:1,100',
            'page' => 'sometimes|integer|min:1',
            'city_id' => 'nullable|integer|min:1',
            'city' => 'nullable|string|max:120',
            'category' => 'nullable|string|max:100',
            'search' => 'nullable|string|max:150',
        ]);
        $query = Event::published()->whereNotNull('slug')->where('slug', '!=', '');

        // Month filter (e.g., ?month=2026-08 or ?month=08)
        if ($request->filled('month')) {
            $monthInput = (string) $request->month;
            if (str_contains($monthInput, '-')) {
                $start = Carbon::parse($monthInput.'-01')->startOfDay();
                $query->where('start_at', '>=', $start)->where('start_at', '<', $start->copy()->addMonth());
            } else {
                $query->whereMonth('start_at', (int) $monthInput);
            }
        }

        // City filter
        if ($request->filled('city_id')) {
            $query->where('city_id', $request->city_id);
        } elseif ($request->filled('city')) {
            $citySearch = trim($request->city);
            $query->where(function ($q) use ($citySearch) {
                $q->whereHas('city', function ($cq) use ($citySearch) {
                    $cq->where('name', 'like', "%{$citySearch}%");
                })->orWhere('location_name', 'like', "%{$citySearch}%");
            });
        }

        // Category filter (5k, 10k, hm, fm, trail, etc.)
        if ($request->filled('category')) {
            $catSearch = trim($request->category);
            $query->whereHas('categories', function ($cq) use ($catSearch) {
                $cq->where('is_active', true)->where('name', 'like', "%{$catSearch}%");
            });
        }

        // Name search
        if ($request->filled('search')) {
            $search = trim($request->search);
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('short_description', 'like', "%{$search}%");
            });
        }

        // Featured filter
        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        return $query;
    }

    public function cities(Request $request): JsonResponse
    {
        $request->validate(['search' => 'nullable|string|max:120']);
        $cities = City::with('province:id,name')
            ->where('name', 'like', '%'.trim((string) $request->query('search')).'%')
            ->orderBy('name')->orderBy('id')->limit(50)
            ->get(['id', 'name', 'province_id'])
            ->map(fn (City $city) => ['id' => $city->id, 'name' => $city->name, 'province' => $city->province?->name]);

        return $this->successResponse(['cities' => $cities]);
    }

    public function calendar(Request $request): JsonResponse
    {
        $request->validate(['month' => 'required|date_format:Y-m']);
        $days = $this->catalog($request)
            ->selectRaw('DATE(start_at) as event_day, COUNT(*) as total')
            ->groupBy('event_day')->orderBy('event_day')->get()
            ->map(fn ($row) => ['date' => $row->event_day, 'count' => (int) $row->total]);

        return $this->successResponse(['days' => $days]);
    }

    public function index(Request $request): JsonResponse
    {
        $events = $this->catalog($request)->with(['city', 'categories', 'raceType'])
            ->orderByRaw('COALESCE(start_at, created_at) ASC')->orderBy('id')
            ->paginate($request->integer('per_page', 15));

        return $this->successResponse([
            'events' => RunningEventResource::collection($events),
            'pagination' => [
                'total' => $events->total(),
                'per_page' => $events->perPage(),
                'current_page' => $events->currentPage(),
                'last_page' => $events->lastPage(),
            ],
        ], 'Jadwal event lari berhasil dimuat');
    }

    /**
     * Get race event details by slug or ID
     */
    public function show(string $slug): JsonResponse
    {
        $query = Event::published()->with(['city', 'categories', 'raceType']);
        $event = (clone $query)->where('slug', $slug)->first();
        if (! $event && ctype_digit($slug)) {
            $event = $query->whereNotNull('slug')->where('slug', '!=', '')->find($slug);
        }

        if (! $event) {
            return $this->errorResponse('Event lari tidak ditemukan.', 404);
        }

        return $this->successResponse(new RunningEventResource($event), 'Detail event lari berhasil dimuat');
    }

    /**
     * Bookmark / Save race event for runner
     */
    public function toggleBookmark(Request $request, int $id): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $event = Event::published()->find($id);
        if (! $event) {
            return $this->errorResponse('Event lari tidak ditemukan.', 404);
        }

        $audit = $user->audit_history ?? [];
        $savedEventIds = $audit['saved_event_ids'] ?? [];

        if (in_array($id, $savedEventIds, true)) {
            $savedEventIds = array_values(array_diff($savedEventIds, [$id]));
            $isSaved = false;
        } else {
            $savedEventIds[] = $id;
            $isSaved = true;
        }

        $audit['saved_event_ids'] = array_values(array_unique($savedEventIds));
        $user->update(['audit_history' => $audit]);

        return $this->successResponse([
            'event_id' => $id,
            'is_saved' => $isSaved,
        ], $isSaved ? 'Event lari disimpan ke kalender' : 'Event lari dihapus dari simpanan');
    }

    /**
     * Get runner's saved race events
     */
    public function savedEvents(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $audit = $user->audit_history ?? [];
        $savedIds = $audit['saved_event_ids'] ?? [];

        if (empty($savedIds)) {
            return $this->successResponse([], 'Belum ada event lari yang disimpan');
        }

        $events = Event::published()->whereIn('id', $savedIds)
            ->with(['city', 'categories', 'raceType'])
            ->orderByRaw('COALESCE(start_at, created_at) ASC')
            ->get();

        return $this->successResponse(RunningEventResource::collection($events), 'Daftar event lari simpanan berhasil dimuat');
    }
}
