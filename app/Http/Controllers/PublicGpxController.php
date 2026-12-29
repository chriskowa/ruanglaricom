<?php

namespace App\Http\Controllers;

use App\Models\GpxTitleSuggestion;
use App\Models\MasterGpx;
use App\Models\Notification;
use App\Models\User;
use App\Services\SubmissionAutoModerationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PublicGpxController extends Controller
{
    public function index(Request $request)
    {
        $query = MasterGpx::query()
            ->with(['user', 'event'])
            ->where('is_published', true);

        // GPS Radius / Proximity calculation (Haversine formula)
        $userLat = $request->filled('user_lat') ? (float) $request->input('user_lat') : ($request->filled('lat') ? (float) $request->input('lat') : null);
        $userLng = $request->filled('user_lng') ? (float) $request->input('user_lng') : ($request->filled('lng') ? (float) $request->input('lng') : null);
        $radius = $request->filled('radius') && is_numeric($request->input('radius')) ? (float) $request->input('radius') : null;

        $hasCoordinates = ($userLat !== null && $userLng !== null && $userLat >= -90 && $userLat <= 90 && $userLng >= -180 && $userLng <= 180);

        if ($hasCoordinates) {
            $haversineSql = "(6371 * acos(least(1.0, greatest(-1.0, cos(radians(?)) * cos(radians(COALESCE(start_latitude, 0))) * cos(radians(COALESCE(start_longitude, 0)) - radians(?)) + sin(radians(?)) * sin(radians(COALESCE(start_latitude, 0)))))))";
            
            $query->select('master_gpxes.*')
                ->selectRaw("{$haversineSql} AS user_distance_km", [$userLat, $userLng, $userLat]);

            if ($radius !== null && $radius > 0) {
                $query->whereNotNull('start_latitude')
                    ->whereNotNull('start_longitude')
                    ->whereRaw("{$haversineSql} <= ?", [$userLat, $userLng, $userLat, $radius]);
            }
        }

        // Filter: Search Keyword
        if ($request->filled('q')) {
            $search = $request->input('q');
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        // Filter: City
        if ($request->filled('city')) {
            $query->where('city', $request->input('city'));
        }

        // Filter: Distance Range
        if ($request->filled('distance')) {
            switch ($request->input('distance')) {
                case 'under_5k':
                    $query->where('distance_km', '<', 5);
                    break;
                case '5k_10k':
                    $query->whereBetween('distance_km', [5, 10]);
                    break;
                case '10k_21k':
                    $query->whereBetween('distance_km', [10, 21.1]);
                    break;
                case 'over_21k':
                    $query->where('distance_km', '>', 21.1);
                    break;
            }
        }

        // Filter: Route Type (Road, Trail, Track)
        if ($request->filled('route_type') && in_array($request->input('route_type'), ['road', 'trail', 'track'])) {
            $query->where('route_type', $request->input('route_type'));
        }

        // Filter: Elevation Gain
        if ($request->filled('elevation')) {
            switch ($request->input('elevation')) {
                case 'flat':
                    $query->where('elevation_gain_m', '<', 100);
                    break;
                case 'hilly':
                    $query->whereBetween('elevation_gain_m', [100, 300]);
                    break;
                case 'mountainous':
                    $query->where('elevation_gain_m', '>', 300);
                    break;
            }
        }

        // Sort: Default is Titik Start Terdekat -> Kota -> Abjad Judul / Font (A-Z)
        $query->withCount(['likes', 'saves']);
        if (auth()->check()) {
            $uid = auth()->id();
            $query->withExists([
                'likes as is_liked' => fn ($q) => $q->where('user_id', $uid),
                'saves as is_saved' => fn ($q) => $q->where('user_id', $uid),
            ]);
        }

        $sort = $request->input('sort', 'default');
        switch ($sort) {
            case 'popular':
                $query->orderByDesc('likes_count')->orderByDesc('created_at');
                break;
            case 'nearest':
            case 'default':
                if ($hasCoordinates) {
                    $query->orderByRaw("CASE WHEN start_latitude IS NOT NULL AND start_longitude IS NOT NULL THEN 0 ELSE 1 END")
                        ->orderBy('user_distance_km', 'asc')
                        ->orderByRaw("CASE WHEN city IS NOT NULL AND city != '' THEN 0 ELSE 1 END")
                        ->orderBy('city', 'asc')
                        ->orderBy('title', 'asc');
                } else {
                    $query->orderByRaw("CASE WHEN city IS NOT NULL AND city != '' THEN 0 ELSE 1 END")
                        ->orderBy('city', 'asc')
                        ->orderBy('title', 'asc')
                        ->orderByDesc('created_at');
                }
                break;
            case 'title_asc':
            case 'alphabetical':
                $query->orderBy('title', 'asc');
                break;
            case 'city':
                $query->orderByRaw("CASE WHEN city IS NOT NULL AND city != '' THEN 0 ELSE 1 END")
                    ->orderBy('city', 'asc')
                    ->orderBy('title', 'asc');
                break;
            case 'distance_desc':
                $query->orderByDesc('distance_km');
                break;
            case 'distance_asc':
                $query->orderBy('distance_km');
                break;
            case 'elevation_desc':
                $query->orderByDesc('elevation_gain_m');
                break;
            case 'oldest':
                $query->orderBy('created_at');
                break;
            case 'latest':
                $query->orderByDesc('created_at');
                break;
            default:
                if ($hasCoordinates) {
                    $query->orderByRaw("CASE WHEN start_latitude IS NOT NULL AND start_longitude IS NOT NULL THEN 0 ELSE 1 END")
                        ->orderBy('user_distance_km', 'asc')
                        ->orderByRaw("CASE WHEN city IS NOT NULL AND city != '' THEN 0 ELSE 1 END")
                        ->orderBy('city', 'asc')
                        ->orderBy('title', 'asc');
                } else {
                    $query->orderByRaw("CASE WHEN city IS NOT NULL AND city != '' THEN 0 ELSE 1 END")
                        ->orderBy('city', 'asc')
                        ->orderBy('title', 'asc')
                        ->orderByDesc('created_at');
                }
                break;
        }

        // Prepare published routes with start coordinates matching current filters for the Interactive Explorer Map
        $mapRoutes = (clone $query)
            ->reorder()
            ->whereNotNull('start_latitude')
            ->whereNotNull('start_longitude')
            ->get([
                'id',
                'slug',
                'title',
                'city',
                'route_type',
                'distance_km',
                'elevation_gain_m',
                'elevation_loss_m',
                'start_latitude',
                'start_longitude',
            ])
            ->map(function ($route) {
                return [
                    'id' => $route->id,
                    'title' => $route->title,
                    'city' => $route->city ?? 'Indonesia',
                    'route_type' => $route->route_type ?? 'road',
                    'route_type_label' => $route->route_type_label ?? ucfirst($route->route_type ?? 'Road'),
                    'distance_km' => $route->distance_km ? number_format($route->distance_km, 2) : null,
                    'elevation_gain_m' => round($route->elevation_gain_m ?? 0),
                    'elevation_loss_m' => round($route->elevation_loss_m ?? 0),
                    'start_lat' => (float) $route->start_latitude,
                    'start_lng' => (float) $route->start_longitude,
                    'url' => route('gpx.show', $route->slug ?: $route->id),
                    'download_url' => route('gpx.download', $route->id),
                ];
            });

        $items = $query->paginate(12)->withQueryString();

        // Get distinct cities for filter dropdown
        $cities = MasterGpx::query()
            ->where('is_published', true)
            ->whereNotNull('city')
            ->where('city', '!=', '')
            ->distinct()
            ->orderBy('city')
            ->pluck('city');

        if ($request->ajax() || $request->wantsJson() || $request->has('ajax')) {
            return response()->json([
                'success' => true,
                'html' => view('gpx.partials.cards', [
                    'items' => $items,
                    'userLat' => $userLat,
                    'userLng' => $userLng,
                    'hasCoordinates' => $hasCoordinates,
                ])->render(),
                'total' => $items->total(),
                'mapRoutes' => $mapRoutes,
            ]);
        }

        return view('gpx.index', [
            'items' => $items,
            'cities' => $cities,
            'mapRoutes' => $mapRoutes,
            'userLat' => $userLat,
            'userLng' => $userLng,
            'hasCoordinates' => $hasCoordinates,
            'filters' => $request->all(),
        ]);
    }

    public function show($identifier)
    {
        $item = MasterGpx::query()
            ->with(['user', 'event'])
            ->where(function ($q) use ($identifier) {
                if (is_numeric($identifier)) {
                    $q->where('id', $identifier)->orWhere('slug', $identifier);
                } else {
                    $q->where('slug', $identifier);
                }
            })
            ->firstOrFail();

        if (! $item->is_published && (! auth()->check() || (! auth()->user()->isAdmin() && auth()->id() !== $item->user_id))) {
            abort(404);
        }

        // Auto-generate slug if missing
        if (empty($item->slug)) {
            $item->slug = MasterGpx::generateUniqueSlug($item->title, $item->id);
            $item->save();
        }

        // Auto-parse coordinates_json from GPX file if missing or lacks elevation data
        if ($item->gpx_path && Storage::disk('public')->exists($item->gpx_path)) {
            $needsParse = empty($item->coordinates_json) ||
                (is_array($item->coordinates_json) && count($item->coordinates_json) > 0 && !array_key_exists('ele', (array)$item->coordinates_json[0]));
            
            if ($needsParse) {
                $parsedCoords = $this->parseGpxCoordinates(Storage::disk('public')->path($item->gpx_path));
                if (! empty($parsedCoords)) {
                    $item->coordinates_json = $parsedCoords;
                    $item->save();
                }
            }
        }

        // Related GPX routes in the same city or general
        $related = MasterGpx::query()
            ->where('is_published', true)
            ->where('id', '!=', $item->id)
            ->where(function ($q) use ($item) {
                if ($item->city) {
                    $q->where('city', $item->city);
                }
            })
            ->limit(4)
            ->get();

        if ($related->count() < 4) {
            $existingIds = $related->pluck('id')->push($item->id);
            $fallback = MasterGpx::query()
                ->where('is_published', true)
                ->whereNotIn('id', $existingIds)
                ->orderByDesc('created_at')
                ->limit(4 - $related->count())
                ->get();
            $related = $related->concat($fallback);
        }

        $item->loadCount(['likes', 'saves']);
        $isLiked = auth()->check() ? $item->likes()->where('user_id', auth()->id())->exists() : false;
        $isSaved = auth()->check() ? $item->saves()->where('user_id', auth()->id())->exists() : false;

        return view('gpx.show', [
            'item' => $item,
            'related' => $related,
            'isLiked' => $isLiked,
            'isSaved' => $isSaved,
        ]);
    }

    public function publishedJson(Request $request)
    {
        $query = MasterGpx::query()
            ->with('user:id,name')
            ->where('is_published', true);

        if ($request->filled('id')) {
            $query->where('id', $request->input('id'));
        } elseif ($request->filled('gpx_id')) {
            $query->where('id', $request->input('gpx_id'));
        } elseif ($request->filled('slug') || $request->filled('gpx_slug')) {
            $slug = $request->input('slug') ?: $request->input('gpx_slug');
            $query->where('slug', $slug);
        } elseif ($request->filled('q')) {
            $search = trim($request->input('q'));
            $query->where(function ($q) use ($search) {
                if (is_numeric($search)) {
                    $q->where('id', (int) $search);
                }
                $q->orWhere('slug', $search)
                  ->orWhere('title', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $items = $query->orderByDesc('created_at')->limit(50)->get()->map(function ($item) {
            return [
                'id' => $item->id,
                'title' => $item->title,
                'slug' => $item->slug ?: $item->id,
                'city' => $item->city ?? 'Indonesia',
                'distance_km' => $item->distance_km ? (float) $item->distance_km : null,
                'elevation_gain_m' => $item->elevation_gain_m,
                'uploader' => $item->user?->name ?? 'RuangLari',
                'coordinates_json' => $item->coordinates_json,
                'gpx_url' => $item->gpx_path ? Storage::disk('public')->url($item->gpx_path) : null,
                'detail_url' => route('gpx.show', $item->slug ?: $item->id),
            ];
        });

        return response()->json([
            'success' => true,
            'items' => $items,
        ]);
    }

    /**
     * Autocomplete Indonesian & International cities
     */
    public function searchCities(Request $request)
    {
        $q = trim($request->input('q', ''));
        if (mb_strlen($q) < 1) {
            return response()->json([]);
        }

        $results = [];

        // 1. Search database Indonesian cities
        if (class_exists(\App\Models\City::class)) {
            $dbCities = \App\Models\City::with('province')
                ->where('name', 'like', "%{$q}%")
                ->limit(10)
                ->get()
                ->map(function ($c) {
                    return [
                        'name' => $c->name,
                        'display' => $c->name . ($c->province ? ', ' . $c->province->name : ''),
                        'province' => $c->province?->name,
                        'country' => 'Indonesia',
                    ];
                })
                ->toArray();
            $results = array_merge($results, $dbCities);
        }

        // 2. Search distinct MasterGpx cities
        $gpxCities = MasterGpx::where('city', 'like', "%{$q}%")
            ->distinct()
            ->limit(8)
            ->pluck('city')
            ->map(function ($name) {
                return [
                    'name' => $name,
                    'display' => $name,
                    'province' => '',
                    'country' => '',
                ];
            })
            ->toArray();
        $results = array_merge($results, $gpxCities);

        // 3. Search Global & International Cities via Photon Komoot API
        try {
            $cacheKey = 'photon_cities_' . md5(strtolower($q));
            $photonResults = \Illuminate\Support\Facades\Cache::remember($cacheKey, 86400, function () use ($q) {
                $response = \Illuminate\Support\Facades\Http::timeout(3)
                    ->withHeaders(['User-Agent' => 'RuangLari-App/1.0'])
                    ->get('https://photon.komoot.io/api/', [
                        'q' => $q,
                        'limit' => 8,
                    ]);

                if (! $response->successful()) {
                    return [];
                }

                $data = $response->json('features') ?? [];
                $items = [];

                foreach ($data as $feat) {
                    $props = $feat['properties'] ?? [];
                    $name = $props['name'] ?? null;
                    if (! $name) {
                        continue;
                    }

                    $state = $props['state'] ?? ($props['county'] ?? '');
                    $country = $props['country'] ?? '';
                    $countryCode = strtoupper($props['countrycode'] ?? '');

                    $displayParts = array_filter([$name, $state, $country]);
                    $display = implode(', ', $displayParts);

                    // Formatted final name for city input: if foreign, e.g. "Tokyo, Japan"
                    $finalName = ($country && $countryCode !== 'ID') ? "{$name}, {$country}" : $name;

                    $items[] = [
                        'name' => $finalName,
                        'display' => $display,
                        'province' => $state ?: $country,
                        'country' => $country,
                        'country_code' => $countryCode,
                    ];
                }

                return $items;
            });

            if (! empty($photonResults)) {
                $results = array_merge($results, $photonResults);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Photon autocomplete error: ' . $e->getMessage());
        }

        // Deduplicate by normalized name
        $unique = [];
        foreach ($results as $item) {
            $key = strtolower(trim($item['name']));
            if (! isset($unique[$key])) {
                $unique[$key] = $item;
            }
        }

        return response()->json(array_values($unique));
    }

    public function download($identifier)
    {
        $masterGpx = MasterGpx::where('id', $identifier)
            ->orWhere('slug', $identifier)
            ->firstOrFail();

        if (! $masterGpx->is_published && (! auth()->check() || (! auth()->user()->isAdmin() && auth()->id() !== $masterGpx->user_id))) {
            abort(404);
        }

        if (! $masterGpx->gpx_path || ! Storage::disk('public')->exists($masterGpx->gpx_path)) {
            abort(404, 'File GPX tidak ditemukan.');
        }

        $fileName = \Illuminate\Support\Str::slug($masterGpx->title) . '.gpx';
        return Storage::disk('public')->download($masterGpx->gpx_path, $fileName);
    }

    public function submitModal(Request $request)
    {
        if (! auth()->check()) {
            return response()->json([
                'success' => false,
                'requires_login' => true,
                'message' => 'Silakan login / register sebagai Runner terlebih dahulu untuk mengirimkan GPX rute.',
            ], 401);
        }

        // Anti-Bot Honeypot Protection: Reject silently/422 if filled
        if ($request->filled('website_url') || $request->filled('_rl_hp_check')) {
            return response()->json([
                'success' => false,
                'message' => 'Aktivitas mencurigakan terdeteksi.',
            ], 422);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'city' => 'required|string|max:255',
            'route_type' => 'nullable|string|in:road,trail,track',
            'gpx_file' => 'required|file|mimes:gpx,xml,application/gpx+xml,text/xml|max:10240',
            'description' => 'nullable|string|max:5000',
            'notes' => 'nullable|string|max:3000',
            'client_distance_km' => 'nullable|numeric',
            'client_elevation_gain' => 'nullable|numeric',
            'client_elevation_loss' => 'nullable|numeric',
            'coordinates_json' => 'nullable|string',
        ]);

        $path = $request->file('gpx_file')->store('master-gpx', 'public');
        $fullPath = Storage::disk('public')->path($path);

        $stats = $this->extractGpxStats($fullPath);

        $distanceKm = $stats['distance_km'] ?? $request->input('client_distance_km');
        $gainM = $stats['elevation_gain_m'] ?? $request->input('client_elevation_gain');
        $lossM = $stats['elevation_loss_m'] ?? $request->input('client_elevation_loss');

        $coords = null;
        if ($request->filled('coordinates_json')) {
            $coords = json_decode($request->input('coordinates_json'), true);
        }
        if (empty($coords) || ! is_array($coords)) {
            $parsedCoords = $this->parseGpxCoordinates($fullPath);
            if (! empty($parsedCoords)) {
                $coords = $parsedCoords;
            }
        }

        // Validate that GPX file contains real route coordinates (anti-empty/corrupt file)
        if (! $distanceKm || $distanceKm <= 0 || (is_array($coords) && count($coords) < 2)) {
            // Check if extractGpxStats extracted anything
            if (! $distanceKm || $distanceKm <= 0) {
                Storage::disk('public')->delete($path);
                return response()->json([
                    'success' => false,
                    'message' => 'File GPX tidak valid atau tidak memiliki titik koordinat rute yang dapat diproses.',
                ], 422);
            }
        }

        $startLat = null;
        $startLng = null;
        if (is_array($coords) && isset($coords[0]) && is_array($coords[0])) {
            $startLat = $coords[0]['lat'] ?? ($coords[0][0] ?? null);
            $startLng = $coords[0]['lng'] ?? ($coords[0]['lon'] ?? ($coords[0][1] ?? null));
        }

        /** @var SubmissionAutoModerationService $autoMod */
        $autoMod = app(SubmissionAutoModerationService::class);
        $modResult = $autoMod->evaluateGpxSubmission([
            'title' => $request->input('title'),
            'city' => $request->input('city'),
            'description' => $request->input('description') ?? $request->input('notes'),
            'notes' => $request->input('notes'),
            'distance_km' => (float) $distanceKm,
            'elevation_gain_m' => (float) ($gainM ?? 0),
            'start_latitude' => $startLat,
            'start_longitude' => $startLng,
        ]);

        $user = auth()->user();
        $isAutoPublished = (bool) $modResult['auto_approve'];

        $masterGpx = MasterGpx::create([
            'user_id' => $user->id,
            'title' => $request->input('title'),
            'city' => $request->input('city'),
            'route_type' => $request->input('route_type') ?: null,
            'description' => $request->input('description') ?? $request->input('notes'),
            'gpx_path' => $path,
            'distance_km' => $distanceKm,
            'elevation_gain_m' => $gainM,
            'elevation_loss_m' => $lossM,
            'coordinates_json' => $coords,
            'is_published' => $isAutoPublished,
            'notes' => $request->input('notes'),
        ]);

        $rewardPoints = 0;
        $todayApprovedCount = \App\Models\UserAchievement::where('user_id', $user->id)
            ->where('activity_type', 'submit_gpx')
            ->whereDate('created_at', now()->toDateString())
            ->count();

        if ($isAutoPublished) {
            $pointCfg = \App\Models\PointRedemption::config();
            if ($pointCfg['submit_gpx'] > 0 && \App\Models\PointRedemption::withinDailyLimit($pointCfg['submit_gpx_daily_limit'], $todayApprovedCount)) {
                $rewardPoints = $pointCfg['submit_gpx'];
                $user->addPoints($rewardPoints);
                \App\Models\UserAchievement::create([
                    'user_id' => $user->id,
                    'activity_type' => 'submit_gpx',
                    'points' => $rewardPoints,
                    'reference_id' => (string) $masterGpx->id,
                ]);
            }

            $message = $rewardPoints > 0
                ? 'Rute GPX lolos verifikasi otomatis dan langsung tayang! Kamu mendapatkan +'.$rewardPoints.' poin runner.'
                : 'Rute GPX lolos verifikasi otomatis dan langsung tayang di direktori rute!';

            try {
                Notification::create([
                    'user_id' => $user->id,
                    'type' => 'gpx_submission',
                    'title' => 'Rute GPX Disetujui Otomatis!',
                    'message' => 'Rute GPX "'.$masterGpx->title.'" ('.($masterGpx->city ?? 'Indonesia').') langsung dipublikasikan.'.($rewardPoints > 0 ? ' Kamu mendapatkan +'.$rewardPoints.' poin runner.' : ''),
                    'reference_type' => 'MasterGpx',
                    'reference_id' => $masterGpx->id,
                    'is_read' => false,
                ]);
            } catch (\Throwable $e) {
                Log::error('Failed to create GPX auto-approve notification: '.$e->getMessage());
            }

            return response()->json([
                'success' => true,
                'pending_approval' => false,
                'auto_approved' => true,
                'message' => $message,
                'gpx_id' => $masterGpx->id,
                'gpx' => [
                    'title' => $masterGpx->title,
                    'city' => $masterGpx->city ?: 'Indonesia',
                    'distance_km' => $masterGpx->distance_km ? number_format((float) $masterGpx->distance_km, 2) . ' km' : '-',
                ],
                'points_earned' => $rewardPoints,
                'total_points' => $user->fresh()->run_points,
            ]);
        }

        $message = $todayApprovedCount < 3
            ? 'Rute GPX berhasil dikirim dan menunggu peninjauan admin. Kamu akan mendapatkan +10 poin runner setelah rute disetujui (maks. 3 rute/hari).'
            : 'Rute GPX berhasil dikirim dan menunggu peninjauan admin.';

        // Send Notification to Admins and Submitter
        try {
            $adminUsers = \App\Models\User::where('role', 'admin')->get();
            $now = now();
            $notifRows = [];
            foreach ($adminUsers as $admin) {
                $notifRows[] = [
                    'user_id' => $admin->id,
                    'type' => 'gpx_submission',
                    'title' => 'Pengajuan Rute GPX Baru (Perlu Cek)',
                    'message' => ($user->name ?? 'User') . ' mengunggah "' . $masterGpx->title . '" (' . number_format($masterGpx->distance_km ?? 0, 1) . ' km, ' . ($masterGpx->city ?? 'Indonesia') . '). Catatan otomatis: ' . $modResult['reason'],
                    'reference_type' => 'MasterGpx',
                    'reference_id' => $masterGpx->id,
                    'is_read' => false,
                    'read_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            // Notification for the runner who uploaded
            $notifRows[] = [
                'user_id' => $user->id,
                'type' => 'gpx_submission',
                'title' => 'Pengajuan Rute GPX Terkirim',
                'message' => 'Rute GPX "' . $masterGpx->title . '" (' . ($masterGpx->city ?? 'Indonesia') . ') berhasil dikirim dan sedang dalam antrean verifikasi admin.',
                'reference_type' => 'MasterGpx',
                'reference_id' => $masterGpx->id,
                'is_read' => false,
                'read_at' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            if (!empty($notifRows)) {
                \App\Models\Notification::insert($notifRows);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Failed to create notification for GPX submission: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'pending_approval' => true,
            'message' => $message,
            'gpx_id' => $masterGpx->id,
            'gpx' => [
                'title' => $masterGpx->title,
                'city' => $masterGpx->city ?: 'Indonesia',
                'distance_km' => $masterGpx->distance_km ? number_format((float) $masterGpx->distance_km, 2) . ' km' : '-',
            ],
            'points_earned' => $rewardPoints,
            'total_points' => $user->fresh()->run_points,
        ]);
    }

    private function extractGpxStats(string $absolutePath): array
    {
        $distanceKm = null;
        $gain = null;
        $loss = null;

        $xml = @simplexml_load_file($absolutePath);
        if (! $xml) {
            return [
                'distance_km' => $distanceKm,
                'elevation_gain_m' => $gain,
                'elevation_loss_m' => $loss,
            ];
        }

        $trkpts = $xml->xpath('//*[local-name()="trkpt"]');
        if (! $trkpts || count($trkpts) < 2) {
            $trkpts = $xml->xpath('//*[local-name()="rtept"]');
        }
        if (! $trkpts || count($trkpts) < 2) {
            return [
                'distance_km' => $distanceKm,
                'elevation_gain_m' => $gain,
                'elevation_loss_m' => $loss,
            ];
        }

        $prevLat = null;
        $prevLon = null;
        $prevEle = null;
        $total = 0.0;
        $gainSum = 0.0;
        $lossSum = 0.0;
        $hasEle = false;

        foreach ($trkpts as $pt) {
            $lat = isset($pt['lat']) ? (float) $pt['lat'] : null;
            $lon = isset($pt['lon']) ? (float) $pt['lon'] : null;
            if (! is_finite($lat) || ! is_finite($lon)) {
                continue;
            }

            $eleNode = $pt->xpath('./*[local-name()="ele"]');
            $ele = null;
            if ($eleNode && isset($eleNode[0])) {
                $ele = (float) $eleNode[0];
                $hasEle = true;
            }

            if ($prevLat !== null) {
                $total += $this->haversineKm($prevLat, $prevLon, $lat, $lon);
                if ($hasEle && $prevEle !== null && $ele !== null) {
                    $d = $ele - $prevEle;
                    if ($d > 0) {
                        $gainSum += $d;
                    }
                    if ($d < 0) {
                        $lossSum += abs($d);
                    }
                }
            }

            $prevLat = $lat;
            $prevLon = $lon;
            $prevEle = $ele;
        }

        $distanceKm = $total > 0 ? round($total, 3) : null;
        if ($hasEle) {
            $gain = (int) round($gainSum);
            $loss = (int) round($lossSum);
        }

        return [
            'distance_km' => $distanceKm,
            'elevation_gain_m' => $gain,
            'elevation_loss_m' => $loss,
        ];
    }

    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $R = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $R * $c;
    }

    private function parseGpxCoordinates(string $absolutePath): array
    {
        $xml = @simplexml_load_file($absolutePath);
        if (! $xml) {
            return [];
        }

        $trkpts = $xml->xpath('//*[local-name()="trkpt"]');
        if (! $trkpts || count($trkpts) < 2) {
            $trkpts = $xml->xpath('//*[local-name()="rtept"]');
        }
        if (! $trkpts) {
            return [];
        }

        $coords = [];
        $totalPts = count($trkpts);
        $step = $totalPts > 2000 ? (int) ceil($totalPts / 2000) : 1;
        $cumulativeDist = 0.0;
        $prevLat = null;
        $prevLon = null;

        for ($i = 0; $i < $totalPts; $i += $step) {
            $pt = $trkpts[$i];
            $lat = isset($pt['lat']) ? (float) $pt['lat'] : null;
            $lon = isset($pt['lon']) ? (float) $pt['lon'] : (isset($pt['lng']) ? (float) $pt['lng'] : null);

            $eleNode = $pt->xpath('./*[local-name()="ele"]');
            $ele = null;
            if ($eleNode && isset($eleNode[0])) {
                $ele = round((float) $eleNode[0], 1);
            }

            if (is_finite($lat) && is_finite($lon)) {
                if ($prevLat !== null && $prevLon !== null) {
                    $cumulativeDist += $this->haversineKm($prevLat, $prevLon, $lat, $lon);
                }
                $prevLat = $lat;
                $prevLon = $lon;

                $coords[] = [
                    'lat' => $lat,
                    'lng' => $lon,
                    'ele' => $ele,
                    'dist' => round($cumulativeDist, 3),
                ];
            }
        }

        return $coords;
    }

    /**
     * Display list of GPX routes uploaded by the logged-in runner
     */
    public function myGpx(Request $request)
    {
        $user = auth()->user();
        $tab = $request->query('tab') === 'saved' ? 'saved' : 'uploaded';
        $search = trim((string) $request->input('q', ''));

        $uploadedCount = MasterGpx::where('user_id', $user->id)->count();
        $savedCount = $user->savedGpxRoutes()->where('is_published', true)->count();

        if ($tab === 'saved') {
            $query = $user->savedGpxRoutes()
                ->with('user:id,name')
                ->withCount(['likes', 'saves'])
                ->where('is_published', true)
                ->orderByDesc('master_gpx_saves.created_at');
        } else {
            $query = MasterGpx::query()
                ->where('user_id', $user->id)
                ->withCount(['likes', 'saves'])
                ->orderByDesc('created_at');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('city', 'like', "%{$search}%");
            });
        }

        $items = $query->paginate(15)->withQueryString();

        return view('runner.gpx.index', [
            'withSidebar' => true,
            'items' => $items,
            'search' => $search,
            'tab' => $tab,
            'uploadedCount' => $uploadedCount,
            'savedCount' => $savedCount,
        ]);
    }

    /**
     * Edit form for runner's own GPX route
     */
    public function editMyGpx(MasterGpx $masterGpx)
    {
        if ((int) $masterGpx->user_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki akses untuk mengedit rute GPX ini.');
        }

        return view('runner.gpx.edit', [
            'withSidebar' => true,
            'item' => $masterGpx,
        ]);
    }

    /**
     * Update runner's own GPX route
     */
    public function updateMyGpx(Request $request, MasterGpx $masterGpx)
    {
        if ((int) $masterGpx->user_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah rute GPX ini.');
        }

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'city' => 'nullable|string|max:255',
            'route_type' => 'nullable|string|in:road,trail,track',
            'description' => 'nullable|string|max:5000',
            'notes' => 'nullable|string|max:3000',
        ]);

        $masterGpx->update([
            'title' => $data['title'],
            'city' => $data['city'] ?? null,
            'route_type' => $data['route_type'] ?? $masterGpx->route_type,
            'description' => $data['description'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        return redirect()->route('runner.gpx.index')->with('success', 'Rute GPX berhasil diperbarui.');
    }

    /**
     * Delete runner's own GPX route
     */
    public function destroyMyGpx(MasterGpx $masterGpx)
    {
        if ((int) $masterGpx->user_id !== (int) auth()->id()) {
            abort(403, 'Anda tidak memiliki akses untuk menghapus rute GPX ini.');
        }

        if ($masterGpx->gpx_path) {
            Storage::disk('public')->delete($masterGpx->gpx_path);
        }

        $masterGpx->delete();

        return redirect()->route('runner.gpx.index')->with('success', 'Rute GPX berhasil dihapus.');
    }

    /**
     * Submit a crowdsourced route title suggestion
     */
    public function suggestTitle(Request $request, MasterGpx $masterGpx)
    {
        if (!auth()->check()) {
            return response()->json([
                'success' => false,
                'require_login' => true,
                'message' => 'Silakan login terlebih dahulu untuk menyarankan nama rute.',
            ], 401);
        }

        $validated = $request->validate([
            'proposed_title' => 'required|string|min:3|max:255',
            'reason' => 'nullable|string|max:500',
        ], [
            'proposed_title.required' => 'Nama rute usulan wajib diisi.',
            'proposed_title.min' => 'Nama rute usulan minimal 3 karakter.',
            'proposed_title.max' => 'Nama rute usulan maksimal 255 karakter.',
            'reason.max' => 'Catatan alasan maksimal 500 karakter.',
        ]);

        $proposedTitle = trim($validated['proposed_title']);

        // Check if identical to current title
        if (strcasecmp($proposedTitle, $masterGpx->title) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'Nama usulan sama persis dengan nama rute saat ini.',
            ], 422);
        }

        // Check for pending suggestion from the same user for this GPX
        $existing = GpxTitleSuggestion::where('master_gpx_id', $masterGpx->id)
            ->where('user_id', auth()->id())
            ->where('status', 'pending')
            ->first();

        if ($existing) {
            $existing->update([
                'proposed_title' => $proposedTitle,
                'reason' => $validated['reason'] ?? null,
            ]);
            $suggestion = $existing;
            $msg = 'Saran nama rute kamu berhasil diperbarui dan sedang menunggu tinjauan admin.';
        } else {
            $suggestion = GpxTitleSuggestion::create([
                'master_gpx_id' => $masterGpx->id,
                'user_id' => auth()->id(),
                'proposed_title' => $proposedTitle,
                'reason' => $validated['reason'] ?? null,
                'status' => 'pending',
            ]);
            $msg = 'Terima kasih! Saran nama rute kamu berhasil dikirim dan akan segera ditinjau admin.';
        }

        // Send notifications to all Admin users
        try {
            $adminUsers = User::where('role', 'admin')->get();
            $submitterName = auth()->user()->name ?? 'Runner';
            foreach ($adminUsers as $admin) {
                Notification::create([
                    'user_id' => $admin->id,
                    'type' => 'gpx_title_suggestion',
                    'title' => 'Saran Nama Rute: ' . $masterGpx->title,
                    'message' => $submitterName . ' menyarankan nama: "' . $proposedTitle . '"',
                    'reference_type' => 'MasterGpx',
                    'reference_id' => $masterGpx->id,
                    'is_read' => false,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Failed sending admin notification for gpx title suggestion: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => $msg,
            'suggestion_id' => $suggestion->id,
        ]);
    }

    public function toggleLike(Request $request, MasterGpx $masterGpx)
    {
        return $this->toggleGpxRelation(
            $request,
            $masterGpx,
            'likes',
            'liked',
            'Rute ditambahkan ke Favorit.',
            'Favorit rute dihapus.'
        );
    }

    public function toggleSave(Request $request, MasterGpx $masterGpx)
    {
        return $this->toggleGpxRelation(
            $request,
            $masterGpx,
            'saves',
            'saved',
            'Rute berhasil disimpan ke Saved Routes.',
            'Rute dihapus dari Saved Routes.'
        );
    }

    private function toggleGpxRelation(
        Request $request,
        MasterGpx $masterGpx,
        string $relation,
        string $stateKey,
        string $addedMsg,
        string $removedMsg
    ) {
        if (! $masterGpx->is_published && (! auth()->user()->isAdmin() && auth()->id() !== $masterGpx->user_id)) {
            abort(404);
        }

        $changes = $masterGpx->{$relation}()->toggle(auth()->id());
        $isActive = count($changes['attached'] ?? []) > 0;
        $masterGpx->loadCount(['likes', 'saves']);
        $message = $isActive ? $addedMsg : $removedMsg;

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                $stateKey => $isActive,
                'likes_count' => (int) ($masterGpx->likes_count ?? 0),
                'saves_count' => (int) ($masterGpx->saves_count ?? 0),
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }
}
