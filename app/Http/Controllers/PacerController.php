<?php

namespace App\Http\Controllers;

use App\Enums\PacerBookingStatus;
use App\Enums\PacerStatus;
use App\Models\AppSettings;
use App\Models\City;
use App\Models\MasterGpx;
use App\Models\Pacer;
use App\Models\PacerAddon;
use App\Models\PacerBooking;
use App\Models\PacerRate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class PacerController extends Controller
{
    public function cityArchive(Request $request, string $citySlug)
    {
        $city = City::where('seourl', $citySlug)->first();
        if (! $city) {
            $needle = trim(str_replace('-', ' ', $citySlug));
            $city = City::where('name', 'like', $needle)->first();
        }
        abort_unless($city, 404);

        $request->merge(['city_id' => (string) $city->id]);

        return $this->index($request, $city);
    }

    public function index(Request $request, ?City $archiveCity = null)
    {
        $query = Pacer::with(['user.city', 'activeRates'])
            ->withCount('reviews')
            ->where('status', PacerStatus::ACTIVE->value)
            ->where('verified', true)
            ->whereHas('user', function (Builder $q) {
                $q->where('is_pacer', true);
            });

        // Resolve user location reference (browser GPS > selected city > logged-in user's city)
        $userLat = $request->filled('user_lat') && is_numeric($request->user_lat) ? (float) $request->user_lat : null;
        $userLng = $request->filled('user_lng') && is_numeric($request->user_lng) ? (float) $request->user_lng : null;
        $hasBrowserCoords = ($userLat !== null && $userLng !== null && $userLat >= -90 && $userLat <= 90 && $userLng >= -180 && $userLng <= 180);

        $selectedCityModel = null;
        if ($request->filled('city_id')) {
            $selectedCityModel = City::find($request->city_id);
            $query->whereHas('user', function (Builder $q) use ($request) {
                $q->where('city_id', $request->city_id);
            });
        } elseif ($request->filled('city')) {
            $cityName = $request->city;
            $selectedCityModel = City::where('name', 'like', "%{$cityName}%")->first();
            $query->whereHas('user.city', function (Builder $q) use ($cityName) {
                $q->where('name', 'like', "%{$cityName}%");
            });
        }

        // Search by Name, Nickname, or City
        if ($request->filled('search')) {
            $search = trim((string) $request->search);
            $query->where(function ($q) use ($search) {
                $q->whereHas('user', function ($uq) use ($search) {
                    $uq->where('name', 'like', "%{$search}%");
                })
                    ->orWhere('nickname', 'like', "%{$search}%")
                    ->orWhereHas('user.city', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by Pace (matches pacer whose capable range covers the requested pace)
        if ($request->filled('pace')) {
            $paceQuery = trim((string) $request->pace);
            $targetSec = Pacer::parsePaceToSeconds($paceQuery);
            $query->where(function (Builder $pq) use ($paceQuery, $targetSec) {
                if ($targetSec !== null) {
                    $pq->where(function (Builder $rq) use ($targetSec) {
                        $rq->whereNotNull('pace_min_sec')
                            ->whereNotNull('pace_max_sec')
                            ->where('pace_min_sec', '<=', $targetSec)
                            ->where('pace_max_sec', '>=', $targetSec);
                    })->orWhere('pace', 'like', '%'.$paceQuery.'%');
                } else {
                    $pq->where('pace', 'like', '%'.$paceQuery.'%');
                }
            });
        }

        // Filter by Distance Rate (5k, 10k, hm, fm) or Category
        if ($request->filled('distance_code') && $request->distance_code !== 'all') {
            $dc = strtolower((string) $request->distance_code);
            $catAlias = match ($dc) {
                '5k' => '5K',
                '10k' => '10K',
                'hm' => 'HM (21K)',
                'fm' => 'FM (42K)',
                default => strtoupper($dc),
            };
            $query->where(function (Builder $q) use ($dc, $catAlias) {
                $q->where('category', $catAlias)
                    ->orWhereHas('activeRates', fn ($rq) => $rq->where('distance_code', $dc));
            });
        }

        // Filter by Maximum Price
        if ($request->filled('max_price') && is_numeric($request->max_price)) {
            $maxPrice = (float) $request->max_price;
            $query->whereHas('activeRates', function (Builder $q) use ($maxPrice) {
                $q->where('price', '<=', $maxPrice);
            });
        }

        // Filter by Support Drink commitment
        if ($request->boolean('drink_support')) {
            $query->whereNotNull('drink_support_agreed_at');
        }

        // Filter by minimum rating
        if ($request->filled('min_rating') && is_numeric($request->min_rating)) {
            $query->where('avg_rating', '>=', (float) $request->min_rating);
        }

        // Filter by PB (Faster than or equal to input)
        $pbFields = ['pb_5k', 'pb_10k', 'pb_hm', 'pb_fm'];
        foreach ($pbFields as $field) {
            if ($request->filled($field)) {
                $query->whereHas('user', function (Builder $q) use ($field, $request) {
                    $q->where($field, '<=', $request->input($field))
                        ->whereNotNull($field)
                        ->where($field, '!=', '');
                });
            }
        }

        if ($request->filled('category') && $request->category !== 'All') {
            $query->where('category', $request->category);
        }

        $detectedCity = null;
        $refLat = null;
        $refLng = null;

        if ($hasBrowserCoords) {
            $refLat = $userLat;
            $refLng = $userLng;
            $detectedCity = $this->findNearestCity($userLat, $userLng);
        } elseif ($selectedCityModel && $selectedCityModel->latitude && $selectedCityModel->longitude) {
            $refLat = (float) $selectedCityModel->latitude;
            $refLng = (float) $selectedCityModel->longitude;
            $detectedCity = $selectedCityModel;
        } elseif (auth()->check() && auth()->user()->city && auth()->user()->city->latitude && auth()->user()->city->longitude) {
            $detectedCity = auth()->user()->city;
            $refLat = (float) $detectedCity->latitude;
            $refLng = (float) $detectedCity->longitude;
        }

        $sort = (string) $request->query('sort', 'nearest');

        $pacers = $query
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->orderByDesc('verified')
            ->orderByDesc('avg_rating')
            ->orderByDesc('total_races')
            ->get();

        // Compute proximity distance (km) and hide personal WhatsApp from public payloads
        $pacers->each(function (Pacer $pacer) use ($refLat, $refLng) {
            $pacer->makeHidden(['whatsapp']);
            if ($pacer->user) {
                $pacer->user->makeHidden(['phone', 'email', 'instagram_url', 'facebook_url', 'tiktok_url']);
            }
            $city = $pacer->user?->city;
            if ($refLat !== null && $refLng !== null && $city && $city->latitude !== null && $city->longitude !== null) {
                $km = $this->haversineKm($refLat, $refLng, (float) $city->latitude, (float) $city->longitude);
                $pacer->setAttribute('distance_km', round($km, 1));
            } else {
                $pacer->setAttribute('distance_km', null);
            }
        });

        // Apply sorting (default: nearest location when coordinates available)
        if ($sort === 'nearest' && $refLat !== null && $refLng !== null) {
            $pacers = $pacers->sort(function (Pacer $a, Pacer $b) {
                $da = $a->getAttribute('distance_km');
                $db = $b->getAttribute('distance_km');
                if ($da === null && $db !== null) {
                    return 1;
                }
                if ($da !== null && $db === null) {
                    return -1;
                }
                if ($da !== null && $db !== null && abs($da - $db) > 0.5) {
                    return $da <=> $db;
                }
                $actA = $a->status === PacerStatus::ACTIVE->value ? 0 : 1;
                $actB = $b->status === PacerStatus::ACTIVE->value ? 0 : 1;
                if ($actA !== $actB) {
                    return $actA <=> $actB;
                }

                return ((float) ($b->avg_rating ?? 0) <=> (float) ($a->avg_rating ?? 0))
                    ?: ((int) ($b->total_races ?? 0) <=> (int) ($a->total_races ?? 0));
            })->values();
        } elseif ($sort === 'rating') {
            $pacers = $pacers->sortByDesc(fn (Pacer $p) => [(float) ($p->avg_rating ?? 0), (int) ($p->reviews_count ?? 0), (int) ($p->total_races ?? 0)])->values();
        } elseif ($sort === 'price_asc') {
            $pacers = $pacers->sortBy(fn (Pacer $p) => $p->startingPrice() ?? PHP_INT_MAX)->values();
        }

        // Build $pacerRates keyed by pacer_id without N+1 queries
        $pacerRates = $pacers->mapWithKeys(function (Pacer $pacer) {
            return [
                $pacer->id => $pacer->activeRates->map(fn ($r) => [
                    'id' => $r->id,
                    'label' => $r->label,
                    'pricing_type' => $r->pricing_type,
                    'distance_code' => $r->distance_code,
                    'duration_minutes' => $r->duration_minutes,
                    'price' => (int) round((float) $r->price),
                ])->all(),
            ];
        });

        // Cities with verified & active pacers + count for searchable autocomplete dropdown
        $verifiedPacerScope = function (Builder $q) {
            $q->where('is_pacer', true)->whereHas('pacer', function (Builder $pq) {
                $pq->where('status', PacerStatus::ACTIVE->value)
                    ->where('verified', true);
            });
        };

        $cities = City::whereHas('users', $verifiedPacerScope)
            ->withCount(['users as pacers_count' => $verifiedPacerScope])
            ->orderBy('name')
            ->get(['id', 'name', 'seourl', 'latitude', 'longitude']);

        // Nearby GPX routes for "Cari Rute" sidebar section (auto-detected by selected/detected city & coords)
        $gpxCityContext = $selectedCityModel ?: $detectedCity;
        $gpxLat = ($selectedCityModel && $selectedCityModel->latitude && $selectedCityModel->longitude)
            ? (float) $selectedCityModel->latitude
            : $refLat;
        $gpxLng = ($selectedCityModel && $selectedCityModel->latitude && $selectedCityModel->longitude)
            ? (float) $selectedCityModel->longitude
            : $refLng;
        $gpxRoutes = $this->findNearbyGpxRoutes($gpxCityContext, $gpxLat, $gpxLng, 5);

        $gpxPayload = $gpxRoutes->map(fn (MasterGpx $g) => [
            'id' => $g->id,
            'title' => $g->title,
            'slug' => $g->slug,
            'url' => route('gpx.show', $g->slug),
            'city' => $g->city ?: ($gpxCityContext?->name ?? 'Indonesia'),
            'route_type' => $g->route_type ?: 'road',
            'route_type_label' => $g->route_type_label,
            'distance_km' => $g->distance_km !== null ? round((float) $g->distance_km, 1) : null,
            'elevation_gain_m' => $g->elevation_gain_m !== null ? (int) round((float) $g->elevation_gain_m) : null,
            'user_distance_km' => isset($g->user_distance_km) ? round((float) $g->user_distance_km, 1) : null,
        ])->values();

        if ($request->wantsJson()) {
            return response()->json([
                'pacers' => $pacers,
                'cities' => $cities,
                'count' => $pacers->count(),
                'detected_city' => $detectedCity ? [
                    'id' => $detectedCity->id,
                    'name' => $detectedCity->name,
                ] : null,
                'gpx_city_label' => $gpxCityContext?->name,
                'gpx_routes' => $gpxPayload,
                'location_active' => $refLat !== null && $refLng !== null,
                'sort' => $sort,
            ]);
        }

        $registerCities = City::with('province:id,name')->orderBy('name')->get(['id', 'name', 'province_id']);

        return view('pacer.index', [
            'pacers' => $pacers,
            'cities' => $cities,
            'registerCities' => $registerCities,
            'pacerRates' => $pacerRates,
            'gpxRoutes' => $gpxPayload,
            'gpxCityLabel' => $gpxCityContext?->name,
            'detectedCity' => $detectedCity,
            'locationActive' => $refLat !== null && $refLng !== null,
            'activeSort' => $sort,
            'archiveCity' => $archiveCity,
        ]);
    }

    public function show(string $slug)
    {
        $pacer = Pacer::with([
            'user.city',
            'activeRates.activeAddons',
            'activeGlobalAddons',
            'reviews.runner',
        ])->where('seo_slug', $slug)->firstOrFail();

        $activeAcceptedBooking = null;
        if (auth()->check()) {
            $user = auth()->user();

            if ($user->isRunner()) {
                $activeAcceptedBooking = PacerBooking::where('runner_id', $user->id)
                    ->where('pacer_id', $pacer->id)
                    ->whereIn('status', [
                        PacerBookingStatus::ACCEPTED->value,
                        PacerBookingStatus::CONFIRMED->value,
                    ])
                    ->latest()
                    ->first();
            }
        }

        $activeRates = $pacer->activeRates;
        $globalAddons = $pacer->activeGlobalAddons;
        $hasConfiguredAddons = $pacer->addons()->exists();
        $reviews = $pacer->reviews->take(12);
        $fallbackPrice = max(PacerRate::MIN_PRICE, (int) round((float) AppSettings::get('pacer_booking_base_price', PacerRate::MIN_PRICE)));
        $presetAddons = PacerAddon::SYSTEM_PRESETS;
        $adminWhatsapp = Pacer::adminWhatsappNumber();
        $sanitizedBio = Pacer::sanitizePublicText($pacer->bio);

        return view('pacer.profile', compact(
            'pacer',
            'activeAcceptedBooking',
            'activeRates',
            'globalAddons',
            'hasConfiguredAddons',
            'reviews',
            'fallbackPrice',
            'presetAddons',
            'adminWhatsapp',
            'sanitizedBio'
        ));
    }

    private function findNearestCity(float $lat, float $lng): ?City
    {
        $haversine = '(6371 * acos(least(1.0, greatest(-1.0, cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))))';

        return City::whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->select('cities.*')
            ->selectRaw("{$haversine} AS distance_km", [$lat, $lng, $lat])
            ->orderBy('distance_km', 'asc')
            ->first();
    }

    private function findNearbyGpxRoutes(?City $city, ?float $lat, ?float $lng, int $limit = 5): Collection
    {
        $cleanCityName = $city ? trim((string) preg_replace('/^(kabupaten|kota)\s+/i', '', (string) $city->name)) : '';
        $hasCoords = ($lat !== null && $lng !== null);

        $query = MasterGpx::query()->where('is_published', true);

        if ($hasCoords) {
            $haversine = '(6371 * acos(least(1.0, greatest(-1.0, cos(radians(?)) * cos(radians(COALESCE(start_latitude, 0))) * cos(radians(COALESCE(start_longitude, 0)) - radians(?)) + sin(radians(?)) * sin(radians(COALESCE(start_latitude, 0)))))))';
            $query->select('master_gpxes.*')
                ->selectRaw("{$haversine} AS user_distance_km", [$lat, $lng, $lat])
                ->where(function (Builder $q) use ($cleanCityName, $haversine, $lat, $lng) {
                    if ($cleanCityName !== '') {
                        $q->where('city', 'like', "%{$cleanCityName}%");
                    }
                    $q->orWhere(function (Builder $cq) use ($haversine, $lat, $lng) {
                        $cq->whereNotNull('start_latitude')
                            ->whereNotNull('start_longitude')
                            ->whereRaw("{$haversine} <= ?", [$lat, $lng, $lat, 45]);
                    });
                })
                ->orderByRaw('CASE WHEN start_latitude IS NOT NULL AND start_longitude IS NOT NULL THEN 0 ELSE 1 END')
                ->orderBy('user_distance_km', 'asc')
                ->limit($limit);

            $results = $query->get();
            if ($results->isNotEmpty()) {
                return $results;
            }
        } elseif ($cleanCityName !== '') {
            $results = MasterGpx::where('is_published', true)
                ->where('city', 'like', "%{$cleanCityName}%")
                ->latest()
                ->limit($limit)
                ->get();
            if ($results->isNotEmpty()) {
                return $results;
            }
        }

        // Graceful fallback to latest published routes if no local route within 45km
        return MasterGpx::where('is_published', true)
            ->latest()
            ->limit($limit)
            ->get();
    }

    private function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);

        return $earthRadius * 2 * atan2(sqrt($a), sqrt(max(0.0, 1 - $a)));
    }
}
