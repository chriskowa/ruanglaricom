<?php

namespace App\Http\Controllers;

use App\Models\City;
use App\Models\Event;
use App\Models\EventRating;
use App\Models\EventReminder;
use App\Models\RaceDistance;
use App\Models\RaceType;
use App\Services\EventReminderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PublicRunningEventController extends Controller
{
    public function index(Request $request)
    {
        $query = Event::whereIn('event_kind', ['directory', 'managed'])
            ->published()
            ->with(['city', 'raceType', 'raceDistances', 'categories']);

        $hasSpecificTimeFilter = false;

        if ($request->filled('month')) {
            $hasSpecificTimeFilter = true;
            if (preg_match('/^\d{4}-\d{2}$/', $request->month)) {
                $parts = explode('-', $request->month);
                $query->whereYear('start_at', $parts[0])
                      ->whereMonth('start_at', $parts[1]);
            } else {
                $query->whereMonth('start_at', $request->month);
            }
        }

        if ($request->filled('year')) {
            $hasSpecificTimeFilter = true;
            $query->whereYear('start_at', $request->year);
        }

        if ($request->filled('date_from') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->date_from)) {
            $hasSpecificTimeFilter = true;
            $query->whereDate('start_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to') && preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $request->date_to)) {
            $hasSpecificTimeFilter = true;
            $query->whereDate('start_at', '<=', $request->date_to);
        }

        // Default to Upcoming (hari ini ke depan) saat browsing normal, tapi saat user melakukan pencarian kata kunci tanpa filter waktu, tampilkan semua agar event yang dicari tetap ditemukan
        $isSearching = $request->filled('search');
        if (!$hasSpecificTimeFilter && $request->get('time') !== 'all' && (!$isSearching || $request->get('time') === 'upcoming')) {
            $query->whereDate('start_at', '>=', today());
        }

        if ($request->filled('city_id')) {
            $query->where('city_id', $request->city_id);
        } elseif ($request->filled('city')) {
            $citySearch = $request->city;
            $query->where(function ($q) use ($citySearch) {
                $q->whereHas('city', function ($sq) use ($citySearch) {
                    $sq->where('name', 'like', "%{$citySearch}%");
                })->orWhere('location_name', 'like', "%{$citySearch}%");
            });
        }

        if ($request->filled('race_distance_id')) {
            $query->whereHas('raceDistances', function ($q) use ($request) {
                $q->where('event_distances.race_distance_id', $request->race_distance_id);
            });
        } elseif ($request->filled('category')) {
            $rawCat = strtolower(trim((string) $request->category));
            $terms = match ($rawCat) {
                'half-marathon', 'hm', '21k' => ['21K', '21.1K', 'Half Marathon', 'HM'],
                'marathon', 'fm', '42k' => ['42K', '42.2K', 'Full Marathon', 'Marathon', 'FM'],
                'trail', 'trail-run' => ['Trail', 'Ultra'],
                default => [str_replace('-', ' ', $rawCat)],
            };
            $query->where(function ($outer) use ($terms) {
                $outer->whereHas('raceDistances', function ($q) use ($terms) {
                    $q->where(function ($sq) use ($terms) {
                        foreach ($terms as $t) {
                            $sq->orWhere('name', 'like', "%{$t}%");
                        }
                    });
                })->orWhereHas('categories', function ($q) use ($terms) {
                    $q->where(function ($sq) use ($terms) {
                        foreach ($terms as $t) {
                            $sq->orWhere('name', 'like', "%{$t}%");
                        }
                    });
                })->orWhereHas('raceType', function ($q) use ($terms) {
                    $q->where(function ($sq) use ($terms) {
                        foreach ($terms as $t) {
                            $sq->orWhere('name', 'like', "%{$t}%");
                        }
                    });
                });
            });
        }

        if ($request->filled('race_type_id')) {
            $query->where('race_type_id', $request->race_type_id);
        }

        if ($request->filled('search')) {
            $rawSearch = trim((string) $request->search);
            $tokens = array_slice(preg_split('/\s+/', mb_strtolower($rawSearch), -1, PREG_SPLIT_NO_EMPTY) ?: [], 0, 5);
            $query->where(function ($outer) use ($tokens) {
                foreach ($tokens as $token) {
                    $tokenLike = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $token) . '%';
                    $outer->where(function ($q) use ($tokenLike) {
                        $q->where('name', 'like', $tokenLike)
                            ->orWhere('location_name', 'like', $tokenLike)
                            ->orWhere('organizer_name', 'like', $tokenLike)
                            ->orWhereHas('city', function ($cq) use ($tokenLike) {
                                $cq->where('name', 'like', $tokenLike);
                            });
                    });
                }
            });
        }

        // Sorting: saat mencari, prioritaskan event mendatang & managed terlebih dahulu
        if ($request->filled('search')) {
            $query->orderByRaw('CASE WHEN start_at >= CURDATE() THEN 0 ELSE 1 END ASC')
                ->orderByRaw("CASE WHEN event_kind = 'managed' THEN 0 ELSE 1 END ASC")
                ->orderBy('start_at', 'asc');
        } else {
            $query->orderBy('start_at', 'asc');
        }

        // Prepare map events for Interactive Explorer Map
        $cityCoordinatesFallback = [
            'jakarta' => [-6.2088, 106.8456],
            'dki jakarta' => [-6.2088, 106.8456],
            'bandung' => [-6.9175, 107.6191],
            'surabaya' => [-7.2575, 112.7521],
            'yogyakarta' => [-7.7956, 110.3695],
            'jogja' => [-7.7956, 110.3695],
            'semarang' => [-6.9667, 110.4167],
            'bogor' => [-6.5971, 106.8060],
            'tangerang' => [-6.1783, 106.6319],
            'tangerang selatan' => [-6.2888, 106.7179],
            'bekasi' => [-6.2383, 106.9756],
            'depok' => [-6.4025, 106.7942],
            'malang' => [-7.9666, 112.6326],
            'bali' => [-8.6705, 115.2126],
            'denpasar' => [-8.6705, 115.2126],
            'badung' => [-8.5819, 115.1771],
            'solo' => [-7.5755, 110.8243],
            'surakarta' => [-7.5755, 110.8243],
            'medan' => [3.5952, 98.6722],
            'makassar' => [-5.1477, 119.4327],
            'balikpapan' => [-1.2379, 116.8529],
            'samarinda' => [-0.5022, 117.1536],
            'batam' => [1.1301, 104.0529],
            'palembang' => [-2.9761, 104.7754],
            'pekanbaru' => [0.5071, 101.4478],
            'lampung' => [-5.4500, 105.2667],
            'bandar lampung' => [-5.4500, 105.2667],
            'padang' => [-0.9471, 100.4172],
            'pontianak' => [-0.0263, 109.3425],
            'banjarmasin' => [-3.3194, 114.5908],
            'manado' => [1.4748, 124.8421],
            'mataram' => [-8.5833, 116.1167],
            'lombok' => [-8.5833, 116.1167],
            'kupang' => [-10.1772, 123.6070],
            'cirebon' => [-6.7320, 108.5523],
            'tasikmalaya' => [-7.3274, 108.2207],
            'sukabumi' => [-6.9277, 106.9300],
            'magelang' => [-7.4706, 110.2178],
        ];

        $allFilteredEvents = (clone $query)->reorder()->get();

        $calendarEvents = $allFilteredEvents
            ->map(function ($event) {
                $distances = $event->raceDistances->pluck('name')->toArray();
                if (empty($distances) && $event->categories) {
                    $distances = $event->categories->pluck('name')->toArray();
                }

                return [
                    'id' => $event->id,
                    'name' => $event->name,
                    'slug' => $event->slug,
                    'url' => $event->public_url,
                    'start_at' => $event->start_at ? $event->start_at->translatedFormat('d M Y') : null,
                    'start_date_iso' => $event->start_at ? $event->start_at->format('Y-m-d') : null,
                    'city' => $event->city?->name ?: ($event->location_name ?: 'Indonesia'),
                    'race_type' => $event->raceType?->name ?: 'Road Run',
                    'distances' => $distances,
                    'is_featured' => (bool) $event->is_featured,
                ];
            })
            ->values();

        $mapEvents = $allFilteredEvents
            ->map(function ($event) use ($cityCoordinatesFallback) {
                $lat = $event->location_lat ?: ($event->rpc_latitude ?: ($event->city?->latitude ?? null));
                $lng = $event->location_lng ?: ($event->rpc_longitude ?: ($event->city?->longitude ?? null));

                if (!$lat || !$lng) {
                    $cityNameLower = strtolower(trim($event->city?->name ?? ''));
                    if (!$cityNameLower && $event->location_name) {
                        $cityNameLower = strtolower(trim($event->location_name));
                    }
                    foreach ($cityCoordinatesFallback as $k => $coords) {
                        if (str_contains($cityNameLower, $k)) {
                            $lat = $coords[0];
                            $lng = $coords[1];
                            break;
                        }
                    }
                }

                if (!$lat || !$lng) {
                    return null;
                }

                $distances = $event->raceDistances->pluck('name')->toArray();
                if (empty($distances) && $event->categories) {
                    $distances = $event->categories->pluck('name')->toArray();
                }

                return [
                    'id' => $event->id,
                    'name' => $event->name,
                    'slug' => $event->slug,
                    'url' => $event->public_url,
                    'hero_image' => $event->getHeroImageUrl() ?: asset('images/hero/jadwal-lari.webp'),
                    'start_at' => $event->start_at ? $event->start_at->translatedFormat('d M Y') : null,
                    'start_date_iso' => $event->start_at ? $event->start_at->format('Y-m-d') : null,
                    'city' => $event->city?->name ?: ($event->location_name ?: 'Indonesia'),
                    'location_name' => $event->location_name ?: ($event->city?->name ?: ''),
                    'race_type' => $event->raceType?->name ?: 'Road Run',
                    'race_type_id' => $event->race_type_id,
                    'distances' => $distances,
                    'is_featured' => (bool) $event->is_featured,
                    'lat' => (float) $lat,
                    'lng' => (float) $lng,
                ];
            })
            ->filter()
            ->values();

        if ($request->ajax()) {
            $events = $query->paginate(10);

            return response()->json([
                'html' => view('events.partials.list', compact('events'))->render(),
                'pagination' => (string) $events->links(),
                'mapEvents' => $mapEvents,
                'calendarEvents' => $calendarEvents,
                'total' => $events->total(),
            ]);
        }

        $cities = \Illuminate\Support\Facades\Cache::remember('events.landing.cities', 300, function () {
            return City::whereHas('events', fn ($q) => $q->directory())->orderBy('name')->get();
        });
        $raceTypes = \Illuminate\Support\Facades\Cache::remember('events.landing.race_types', 300, function () {
            return RaceType::whereHas('events', fn ($q) => $q->directory())->get();
        });
        $raceDistances = \Illuminate\Support\Facades\Cache::remember('events.landing.race_distances', 300, function () {
            return RaceDistance::whereHas('events', fn ($q) => $q->directory())->get();
        });

        $featuredEvents = \Illuminate\Support\Facades\Cache::remember('events.landing.featured', 300, function () {
            $featured = Event::whereIn('event_kind', ['directory', 'managed'])
                ->published()
                ->upcoming()
                ->where('is_featured', true)
                ->with(['city', 'raceType', 'raceDistances', 'categories'])
                ->orderBy('start_at', 'asc')
                ->get();

            if ($featured->isEmpty()) {
                $featured = Event::whereIn('event_kind', ['directory', 'managed'])
                    ->published()
                    ->upcoming()
                    ->with(['city', 'raceType', 'raceDistances', 'categories'])
                    ->orderBy('start_at', 'asc')
                    ->limit(3)
                    ->get();
            }

            return $featured;
        });

        $events = $query->paginate(10);

        return view('events.landing', compact(
            'events', 'cities', 'raceTypes', 'raceDistances', 'featuredEvents', 'mapEvents', 'calendarEvents'
        ));
    }

    public function show($slug)
    {
        $event = Event::whereIn('event_kind', ['directory', 'managed'])
            ->where('slug', $slug)
            ->where('is_active', true)
            ->whereIn('status', ['published', 'archived'])
            ->with(['city', 'raceType', 'raceDistances', 'categories'])
            ->firstOrFail();

        // Cache related & same-date events briefly to avoid repeated queries per pageview
        $relatedEvents = \Illuminate\Support\Facades\Cache::remember(
            "running_event.detail.related.{$event->id}",
            600,
            function () use ($event) {
                if (! $event->race_type_id) {
                    return collect();
                }

                return Event::where('race_type_id', $event->race_type_id)
                    ->where('id', '!=', $event->id)
                    ->directory()
                    ->published()
                    ->upcoming()
                    ->with(['city', 'raceType'])
                    ->limit(3)
                    ->get();
            }
        );

        $sameDateEvents = \Illuminate\Support\Facades\Cache::remember(
            "running_event.detail.same_date.{$event->id}",
            600,
            function () use ($event) {
                if (! $event->start_at) {
                    return collect();
                }

                return Event::whereDate('start_at', $event->start_at)
                    ->where('id', '!=', $event->id)
                    ->directory()
                    ->published()
                    ->with(['city', 'raceType'])
                    ->limit(3)
                    ->get();
            }
        );

        $ratingAverage = 0.0;
        $ratingCount = 0;
        try {
            $stats = EventRating::where('event_id', $event->id)
                ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as rating_count')
                ->first();

            $ratingAverage = round((float) ($stats->avg_rating ?? 0), 2);
            $ratingCount = (int) ($stats->rating_count ?? 0);
        } catch (\Throwable $e) {
            $ratingAverage = 0.0;
            $ratingCount = 0;
        }

        $cookieName = 'rl_rating_id';
        $cookieValue = request()->cookie($cookieName) ?: (string) Str::uuid();
        $cookie = cookie(
            $cookieName,
            $cookieValue,
            60 * 24 * 365,
            '/',
            null,
            app()->environment('production'),
            true,
            false,
            'Lax'
        );

        $eventReminder = null;
        if (auth()->check() && Schema::hasTable('event_reminders')) {
            $eventReminder = EventReminder::where('user_id', auth()->id())
                ->where('event_id', $event->id)
                ->first();
        }

        return response()
            ->view('events.running-event-detail', compact('event', 'relatedEvents', 'sameDateEvents', 'ratingAverage', 'ratingCount', 'eventReminder'))
            ->withCookie($cookie);
    }

    public function toggleReminder(Request $request, string $slug, EventReminderService $service)
    {
        if (! auth()->check()) {
            return response()->json([
                'requires_auth' => true,
                'message' => 'Silakan masuk atau buat akun terlebih dahulu untuk mengaktifkan pengingat.',
            ], 401);
        }

        $event = Event::where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $result = $service->toggle(
            user: auth()->user(),
            event: $event,
            notifyEmail: $request->boolean('notify_email', true),
            notifyPush: $request->boolean('notify_push', true),
            updateOnly: $request->boolean('update_only', false),
        );

        return response()->json($result);
    }

    public function cityArchive($citySlug)
    {
        $citySlug = trim(Str::lower((string) $citySlug));

        $city = City::where('seourl', $citySlug)->first();
        if (! $city) {
            $candidate = City::query()
                ->select(['id', 'name', 'seourl'])
                ->get()
                ->first(function ($c) use ($citySlug) {
                    return Str::slug((string) $c->name) === $citySlug;
                });

            if ($candidate) {
                $city = City::find($candidate->id);
            }
        }

        if (! $city) {
            abort(404);
        }

        if ($city->seourl && $city->seourl !== $citySlug) {
            $to = route('events.city', ['city' => $city->seourl]);
            $qs = request()->getQueryString();
            if ($qs) {
                $to .= '?'.$qs;
            }

            return redirect()->to($to, 301);
        }

        // Upcoming events
        $upcomingEvents = Event::published()
            ->upcoming()
            ->where('city_id', $city->id)
            ->with(['raceType', 'raceDistances'])
            ->orderBy('start_at', 'asc')
            ->get();

        // Past events
        $pastEvents = Event::published()
            ->where('start_at', '<', now())
            ->where('city_id', $city->id)
            ->with(['raceType', 'raceDistances'])
            ->orderBy('start_at', 'desc')
            ->limit(12)
            ->get();

        return view('events.city-archive', compact('city', 'upcomingEvents', 'pastEvents'));
    }

    public function categoryArchive(Request $request, $categorySlug)
    {
        $categorySlug = Str::lower($categorySlug);
        
        $categoryMeta = [
            '5k' => [
                'title' => 'Jadwal Lari 5K 2026 Indonesia | Event Lari Terbaru',
                'meta_title' => 'Jadwal Lari 5K 2026 Indonesia | Event Lari Terbaru',
                'meta_description' => 'Daftar lengkap jadwal event lari 5K di Indonesia tahun 2026. Temukan info pendaftaran fun run, road run, dan charity run 5K terdekat lengkap dengan tanggal dan lokasi.',
                'h1' => 'Jadwal Lari 5K 2026 Indonesia',
                'description' => 'Temukan jadwal lari 5K 2026 di Indonesia terupdate. Dapatkan info lengkap tentang event fun run 5K, rute jalan raya (road run), pendaftaran online, biaya, lokasi, dan tanggal pelaksanaan.',
                'filter_type' => 'distance',
                'filter_id' => 1 // 5K
            ],
            '10k' => [
                'title' => 'Jadwal Lari 10K 2026 Indonesia | Kalender Event Lari',
                'meta_title' => 'Jadwal Lari 10K 2026 Indonesia | Kalender Event Lari',
                'meta_description' => 'Daftar lengkap jadwal lari 10K di Indonesia tahun 2026. Cek jadwal lomba lari 10K terdekat, tanggal, lokasi, biaya pendaftaran, dan informasi race pack.',
                'h1' => 'Jadwal Lari 10K 2026 Indonesia',
                'description' => 'Temukan jadwal lari 10K 2026 di Indonesia terupdate. Dapatkan info lengkap tentang event lomba lari 10K, rute jalan raya (road run), pendaftaran online, biaya, lokasi, dan tanggal pelaksanaan.',
                'filter_type' => 'distance',
                'filter_id' => 2 // 10K
            ],
            'half-marathon' => [
                'title' => 'Jadwal Half Marathon 2026 Indonesia | Event Lari 21K Terbaru',
                'meta_title' => 'Jadwal Half Marathon 2026 Indonesia | Event Lari 21K Terbaru',
                'meta_description' => 'Daftar lengkap jadwal event lari Half Marathon (21K) di Indonesia tahun 2026. Temukan jadwal lomba lari HM terdekat lengkap dengan rute, lokasi, dan tanggal.',
                'h1' => 'Jadwal Half Marathon 2026 Indonesia',
                'description' => 'Temukan jadwal Half Marathon (21K) 2026 di Indonesia terupdate. Dapatkan info lengkap tentang event lomba lari HM, rute jalan raya, pendaftaran online, biaya, lokasi, dan tanggal pelaksanaan.',
                'filter_type' => 'distance',
                'filter_id' => 3 // Half Marathon (21K)
            ],
            'marathon' => [
                'title' => 'Jadwal Marathon 2026 Indonesia | Event Full Marathon 42K',
                'meta_title' => 'Jadwal Marathon 2026 Indonesia | Event Full Marathon 42K',
                'meta_description' => 'Daftar lengkap jadwal event lari Full Marathon (42K) di Indonesia tahun 2026. Cek tanggal, lokasi, biaya pendaftaran, dan rute lomba lari FM terbaru.',
                'h1' => 'Jadwal Marathon 2026 Indonesia',
                'description' => 'Temukan jadwal Full Marathon (42K) 2026 di Indonesia terupdate. Dapatkan info lengkap tentang event lomba lari FM, rute jalan raya, pendaftaran online, biaya, lokasi, dan tanggal pelaksanaan.',
                'filter_type' => 'distance',
                'filter_id' => 4 // Marathon (42K)
            ],
            'ultra-marathon' => [
                'title' => 'Jadwal Ultra Marathon 2026 Indonesia | Event Lari Ultra',
                'meta_title' => 'Jadwal Ultra Marathon 2026 Indonesia | Event Lari Ultra',
                'meta_description' => 'Daftar lengkap jadwal event lari Ultra Marathon (di atas 42K) di Indonesia tahun 2026. Temukan event ultra road & trail lari terdekat lengkap dengan info pendaftaran.',
                'h1' => 'Jadwal Ultra Marathon 2026 Indonesia',
                'description' => 'Temukan jadwal Ultra Marathon 2026 di Indonesia terupdate. Dapatkan info lengkap tentang event lomba lari ultra, rute jalan raya dan trail, pendaftaran online, biaya, lokasi, dan tanggal pelaksanaan.',
                'filter_type' => 'type',
                'filter_id' => 3 // Ultra Marathon
            ],
            'trail-run' => [
                'title' => 'Jadwal Trail Run 2026 Indonesia | Event Lari Lintas Alam',
                'meta_title' => 'Jadwal Trail Run 2026 Indonesia | Event Lari Lintas Alam',
                'meta_description' => 'Daftar lengkap jadwal event lari Trail Run (lintas alam) di Indonesia tahun 2026. Cek tanggal, lokasi gunung/hutan, kategori jarak, dan link pendaftaran trail run terbaru.',
                'h1' => 'Jadwal Trail Run 2026 Indonesia',
                'description' => 'Temukan jadwal Trail Run 2026 di Indonesia terupdate. Dapatkan info lengkap tentang event lomba lari lintas alam (trail run), rute pegunungan/hutan, pendaftaran online, biaya, lokasi, dan tanggal pelaksanaan.',
                'filter_type' => 'type',
                'filter_id' => 2 // Trail Run
            ],
            'fun-run' => [
                'title' => 'Jadwal Fun Run 2026 Indonesia | Event Lari Santai Terbaru',
                'meta_title' => 'Jadwal Fun Run 2026 Indonesia | Event Lari Santai Terbaru',
                'meta_description' => 'Daftar lengkap jadwal event Fun Run (lari santai/keluarga) di Indonesia tahun 2026. Temukan jadwal lari gembira terdekat lengkap dengan info registrasi dan lokasi.',
                'h1' => 'Jadwal Fun Run 2026 Indonesia',
                'description' => 'Temukan jadwal Fun Run 2026 di Indonesia terupdate. Dapatkan info lengkap tentang event lomba lari santai (fun run), rute jalan raya, pendaftaran online, biaya, lokasi, dan tanggal pelaksanaan.',
                'filter_type' => 'type',
                'filter_id' => 4 // Fun Run
            ],
            'virtual-run' => [
                'title' => 'Jadwal Virtual Run 2026 Indonesia | Event Lari Online',
                'meta_title' => 'Jadwal Virtual Run 2026 Indonesia | Event Lari Online',
                'meta_description' => 'Daftar lengkap jadwal event Virtual Run di Indonesia tahun 2026. Temukan jadwal lari virtual terdekat lengkap dengan info pendaftaran, submisi lari, dan medali.',
                'h1' => 'Jadwal Virtual Run 2026 Indonesia',
                'description' => 'Temukan jadwal Virtual Run 2026 di Indonesia terupdate. Dapatkan info lengkap tentang event lomba lari online (virtual run), pendaftaran online, biaya, lokasi, dan tanggal pelaksanaan.',
                'filter_type' => 'type',
                'filter_id' => 5 // Virtual Run
            ],
        ];

        if (!isset($categoryMeta[$categorySlug])) {
            abort(404);
        }

        $meta = $categoryMeta[$categorySlug];

        $query = Event::whereIn('event_kind', ['directory', 'managed'])
            ->published()
            ->upcoming()
            ->with(['city', 'raceType', 'raceDistances', 'categories']);

        if ($meta['filter_type'] === 'distance') {
            $query->whereHas('raceDistances', function ($q) use ($meta) {
                $q->where('event_distances.race_distance_id', $meta['filter_id']);
            });
        } else {
            $query->where('race_type_id', $meta['filter_id']);
        }

        // Sorting
        $query->orderBy('start_at', 'asc');

        if ($request->ajax()) {
            $events = $query->paginate(10);

            return response()->json([
                'html' => view('events.partials.list', compact('events'))->render(),
                'pagination' => (string) $events->links(),
            ]);
        }

        $cities = City::whereHas('events', fn ($q) => $q->directory())->orderBy('name')->get();
        $raceTypes = RaceType::whereHas('events', fn ($q) => $q->directory())->get();
        $raceDistances = RaceDistance::whereHas('events', fn ($q) => $q->directory())->get();

        $events = $query->paginate(10);

        return view('events.category-archive', compact('events', 'cities', 'raceTypes', 'raceDistances', 'meta', 'categorySlug'));
    }

    public function report(Request $request, string $slug)
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('running_event_reports')) {
            return response()->json([
                'success' => false,
                'message' => 'Fitur laporan event belum aktif di database.',
            ], 503);
        }

        $event = Event::where('slug', $slug)->firstOrFail();

        $data = $request->validate([
            'reason' => 'required|in:' . implode(',', array_keys(\App\Models\RunningEventReport::REASONS)),
            'details' => 'required|string|min:10|max:1000',
            'reporter_contact' => 'nullable|string|max:120',
        ], [
            'reason.required' => 'Pilih alasan laporan.',
            'details.required' => 'Jelaskan singkat koreksi atau kendala event ini.',
            'details.min' => 'Keterangan minimal 10 karakter.',
        ]);

        $ip = $request->ip();
        $recentDuplicate = \App\Models\RunningEventReport::where('event_id', $event->id)
            ->where('ip_address', $ip)
            ->where('created_at', '>=', now()->subMinutes(10))
            ->exists();

        if ($recentDuplicate) {
            return response()->json([
                'success' => false,
                'message' => 'Laporan kamu sudah diterima sebelumnya. Tim RuangLari sedang meninjau.',
            ], 429);
        }

        $report = \App\Models\RunningEventReport::create([
            'event_id' => $event->id,
            'reporter_user_id' => auth()->id(),
            'reporter_contact' => $data['reporter_contact'] ?? (optional(auth()->user())->phone ?: optional(auth()->user())->email),
            'reason' => $data['reason'],
            'details' => trim(strip_tags($data['details'])),
            'status' => 'pending',
            'ip_address' => $ip,
        ]);

        // Notify all admins in-app
        $adminIds = \App\Models\User::where('role', 'admin')->pluck('id');
        if ($adminIds->isNotEmpty()) {
            $reasonLabel = \App\Models\RunningEventReport::REASONS[$data['reason']] ?? $data['reason'];
            $snippet = \Illuminate\Support\Str::limit($report->details, 120);
            foreach ($adminIds as $adminId) {
                \App\Models\Notification::create([
                    'user_id' => $adminId,
                    'type' => 'event_report',
                    'title' => 'Laporan Event: ' . $event->name,
                    'message' => "[{$reasonLabel}] {$snippet}",
                    'reference_type' => \App\Models\RunningEventReport::class,
                    'reference_id' => $report->id,
                    'is_read' => false,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Terima kasih. Laporan sudah dikirim ke tim RuangLari untuk diperiksa.',
        ]);
    }
}
