<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Event;
use App\Models\EventAudit;
use App\Models\RaceDistance;
use App\Models\RaceType;
use App\Models\User;
use App\Services\IndonesiaMarathonSyncService;
use App\Services\OpenAiService;
use App\Services\SchedulesRunSyncService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class EventController extends Controller
{
    public function index(Request $request)
    {
        $query = Event::with(['city', 'raceType', 'raceDistances', 'user']);

        if ($request->filled('search')) {
            $s = $request->input('search');
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('location_name', 'like', "%{$s}%")
                    ->orWhereHas('user', function ($uq) use ($s) {
                        $uq->where('name', 'like', "%{$s}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('featured')) {
            $query->where('is_featured', (bool) ((int) $request->input('featured')));
        }

        if ($request->filled('active')) {
            $query->where('is_active', (bool) ((int) $request->input('active')));
        }

        if ($request->filled('eo_id')) {
            $query->where('user_id', (int) $request->input('eo_id'));
        }

        $sort = $request->input('sort', 'created_at_desc');
        switch ($sort) {
            case 'created_at_asc':
                $query->orderBy('created_at', 'asc');
                break;
            case 'start_at_desc':
                $query->orderBy('start_at', 'desc');
                break;
            case 'start_at_asc':
                $query->orderBy('start_at', 'asc');
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            default:
                $query->orderBy('created_at', 'desc');
        }

        $events = $query->paginate(10)->appends($request->only('search', 'sort', 'status', 'featured', 'active', 'eo_id'));

        if ($request->ajax()) {
            return view('admin.events.partials.table', compact('events'))->render();
        }

        $eventOrganizers = User::query()
            ->where('role', 'eo')
            ->orderBy('name')
            ->get(['id', 'name']);

        $draftCount = Event::where('status', 'draft')->count();
        $pendingEventReportsCount = \Illuminate\Support\Facades\Schema::hasTable('running_event_reports')
            ? \App\Models\RunningEventReport::where('status', 'pending')->count()
            : 0;
        $draftNeedsRewriteCount = Event::where('status', 'draft')
            ->where(function ($q) {
                $q->whereNull('full_description')
                    ->orWhere('full_description', 'not like', '%<!-- rl-gpt -->%');
            })
            ->where(function ($q) {
                $q->whereNotNull('full_description')->where('full_description', '!=', '')
                    ->orWhere(function ($q2) {
                        $q2->whereNotNull('short_description')->where('short_description', '!=', '');
                    });
            })
            ->count();

        return view('admin.events.index', [
            'events' => $events,
            'search' => $request->input('search'),
            'sort' => $sort,
            'status' => $request->input('status'),
            'featured' => $request->input('featured'),
            'active' => $request->input('active'),
            'eoId' => $request->input('eo_id'),
            'eventOrganizers' => $eventOrganizers,
            'draftCount' => $draftCount,
            'draftNeedsRewriteCount' => $draftNeedsRewriteCount,
            'pendingEventReportsCount' => $pendingEventReportsCount,
        ]);
    }

    public function create()
    {
        $cities = City::orderBy('name')->get();
        $raceTypes = RaceType::all();
        $raceDistances = RaceDistance::all();

        return view('admin.events.create', compact('cities', 'raceTypes', 'raceDistances'));
    }

    public function parseBannerWithAi(Request $request, OpenAiService $openAi)
    {
        $request->validate([
            'banner_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'banner_url' => ['nullable', 'url', 'max:2000'],
            'save_as_banner' => ['nullable', 'boolean'],
            'qr_links' => ['nullable', 'string', 'max:4000'],
        ]);

        if (! $request->hasFile('banner_file') && ! $request->filled('banner_url')) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih file poster/banner atau masukkan URL gambar terlebih dahulu.',
            ], 422);
        }

        $qrLinks = [];
        if ($request->filled('qr_links')) {
            $decodedQr = json_decode((string) $request->input('qr_links'), true);
            if (is_array($decodedQr)) {
                $qrLinks = array_values(array_slice(array_unique(array_filter(array_map(
                    static fn ($item) => is_string($item) ? mb_substr(trim($item), 0, 500) : '',
                    $decodedQr
                ))), 0, 10));
            }
        }

        try {
            $rawBinary = null;
            $mimeType = 'image/jpeg';
            $savedBannerUrl = null;
            $saveAsBanner = $request->boolean('save_as_banner', true);

            if ($request->hasFile('banner_file')) {
                $file = $request->file('banner_file');
                $mimeType = $file->getMimeType() ?: 'image/jpeg';
                $rawBinary = file_get_contents($file->getRealPath());

                if ($saveAsBanner) {
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                    if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                        $ext = 'jpg';
                    }
                    $filename = 'events/banners/ai-' . now()->format('Ymd-His') . '-' . Str::lower(Str::random(8)) . '.' . $ext;
                    Storage::disk('public')->put($filename, $rawBinary);
                    $savedBannerUrl = asset('storage/' . $filename);
                }
            } else {
                $url = trim((string) $request->input('banner_url'));
                $parsed = parse_url($url);
                $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
                $host = strtolower((string) ($parsed['host'] ?? ''));
                if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
                    return response()->json([
                        'success' => false,
                        'message' => 'URL gambar tidak valid.',
                    ], 422);
                }

                // Allow local app storage files directly without loopback HTTP call
                $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
                $urlPath = (string) ($parsed['path'] ?? '');
                if (($host === $appHost || in_array($host, ['localhost', '127.0.0.1'], true)) && str_starts_with($urlPath, '/storage/')) {
                    $relative = ltrim(substr($urlPath, strlen('/storage/')), '/');
                    if (Storage::disk('public')->exists($relative)) {
                        $rawBinary = Storage::disk('public')->get($relative);
                        $mimeType = Storage::disk('public')->mimeType($relative) ?: 'image/jpeg';
                    }
                }

                if ($rawBinary === null) {
                    $resolvedIp = gethostbyname($host);
                    if (filter_var($resolvedIp, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                        return response()->json([
                            'success' => false,
                            'message' => 'URL gambar mengarah ke alamat jaringan lokal/privat yang tidak diizinkan.',
                        ], 422);
                    }

                    $imgRes = Http::timeout(20)->get($url);
                    if (! $imgRes->successful()) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Gagal mengunduh gambar dari URL (HTTP ' . $imgRes->status() . ').',
                        ], 422);
                    }
                    $ct = strtolower((string) $imgRes->header('Content-Type', ''));
                    if (! str_starts_with($ct, 'image/')) {
                        return response()->json([
                            'success' => false,
                            'message' => 'URL yang diberikan bukan file gambar yang valid.',
                        ], 422);
                    }
                    $rawBinary = $imgRes->body();
                    if (strlen($rawBinary) > 10 * 1024 * 1024) {
                        return response()->json([
                            'success' => false,
                            'message' => 'Ukuran gambar dari URL terlalu besar (maks. 10 MB).',
                        ], 422);
                    }
                    $mimeType = trim(explode(';', $ct)[0]) ?: 'image/jpeg';
                }

                if ($saveAsBanner) {
                    $savedBannerUrl = $url;
                }
            }

            if (empty($rawBinary)) {
                return response()->json([
                    'success' => false,
                    'message' => 'File gambar kosong atau tidak bisa dibaca.',
                ], 422);
            }

            // Keep up to 2048px high-quality JPEG so decorative/cursive fonts remain legible for OpenAI Vision
            $visionBinary = $rawBinary;
            $visionMime = $mimeType;
            try {
                $manager = new ImageManager(new Driver());
                $img = $manager->read($rawBinary);
                if ($img->width() > 2048 || $img->height() > 2048) {
                    $img->scaleDown(width: 2048, height: 2048);
                }
                $visionBinary = (string) $img->toJpeg(92);
                $visionMime = 'image/jpeg';
            } catch (\Throwable $imgErr) {
                // Keep original binary if GD cannot re-encode
            }

            $base64DataUri = 'data:' . $visionMime . ';base64,' . base64_encode($visionBinary);

            $cities = City::orderBy('name')->get(['id', 'name', 'latitude', 'longitude']);
            $raceTypes = RaceType::all(['id', 'name']);
            $raceDistances = RaceDistance::all(['id', 'name', 'slug']);

            $extracted = $openAi->extractEventFromBanner($base64DataUri, [
                'race_types' => $raceTypes->pluck('name')->all(),
                'race_distances' => $raceDistances->pluck('name')->all(),
                'qr_links' => $qrLinks,
            ]);

            if (! empty($extracted['error'])) {
                return response()->json([
                    'success' => false,
                    'message' => (string) $extracted['error'],
                ], 422);
            }

            // Match City with alias normalization & fallback scan across address/location/title
            $normalizeCity = static function (string $val): string {
                $val = preg_replace('/\s+/', ' ', trim($val));
                $val = preg_replace('/^(kota|kabupaten|kab\.?)\s+/i', '', (string) $val);
                return Str::lower(trim((string) $val));
            };

            $cityAliases = [
                'jogja' => 'yogyakarta',
                'yogya' => 'yogyakarta',
                'diy' => 'yogyakarta',
                'solo' => 'surakarta',
                'sby' => 'surabaya',
                'bdg' => 'bandung',
                'jkt' => 'jakarta',
                'jaksel' => 'jakarta selatan',
                'jakpus' => 'jakarta pusat',
                'jakut' => 'jakarta utara',
                'jakbar' => 'jakarta barat',
                'jaktim' => 'jakarta timur',
                'mlg' => 'malang',
                'smg' => 'semarang',
                'mks' => 'makassar',
                'dps' => 'denpasar',
                'bali' => 'denpasar',
                'bgr' => 'bogor',
                'bks' => 'bekasi',
                'tng' => 'tangerang',
                'bsd' => 'tangerang',
                'tangsel' => 'tangerang selatan',
                'dpk' => 'depok',
                'plg' => 'palembang',
                'pku' => 'pekanbaru',
                'bpn' => 'balikpapan',
                'mdn' => 'medan',
            ];

            $findCityByText = static function (string $text) use ($cities, $normalizeCity, $cityAliases) {
                $needle = $normalizeCity($text);
                if ($needle === '') {
                    return null;
                }
                if (isset($cityAliases[$needle])) {
                    $needle = $cityAliases[$needle];
                }

                return $cities->first(fn ($c) => $normalizeCity($c->name) === $needle)
                    ?: $cities->first(fn ($c) => Str::lower(preg_replace('/\s+/', ' ', trim($c->name))) === Str::lower(preg_replace('/\s+/', ' ', trim($text))))
                    ?: $cities->first(function ($c) use ($needle, $normalizeCity) {
                        $cn = $normalizeCity($c->name);
                        return $cn !== '' && (str_contains($cn, $needle) || str_contains($needle, $cn));
                    });
            };

            $matchedCity = null;
            $rawCity = trim((string) ($extracted['city_name'] ?? ''));
            if ($rawCity !== '') {
                $matchedCity = $findCityByText($rawCity);
            }

            if (! $matchedCity) {
                $fallbackHaystack = Str::lower(implode(' ', array_filter([
                    (string) ($extracted['location_address'] ?? ''),
                    (string) ($extracted['location_name'] ?? ''),
                    (string) ($extracted['name'] ?? ''),
                ])));
                if ($fallbackHaystack !== '') {
                    foreach ($cityAliases as $alias => $canonical) {
                        if (preg_match('/\b' . preg_quote($alias, '/') . '\b/i', $fallbackHaystack)) {
                            $matchedCity = $findCityByText($canonical);
                            if ($matchedCity) {
                                break;
                            }
                        }
                    }
                    if (! $matchedCity) {
                        $sortedCities = $cities->sortByDesc(fn ($c) => mb_strlen($normalizeCity($c->name)));
                        foreach ($sortedCities as $c) {
                            $cn = $normalizeCity($c->name);
                            if (mb_strlen($cn) >= 4 && preg_match('/\b' . preg_quote($cn, '/') . '\b/i', $fallbackHaystack)) {
                                $matchedCity = $c;
                                break;
                            }
                        }
                    }
                }
            }

            // Match Race Type
            $matchedRaceType = null;
            $rawRaceType = trim((string) ($extracted['race_type_name'] ?? ''));
            if ($rawRaceType !== '') {
                $rtNeedle = Str::lower($rawRaceType);
                $matchedRaceType = $raceTypes->first(fn ($t) => Str::lower(trim($t->name)) === $rtNeedle)
                    ?: $raceTypes->first(fn ($t) => str_contains(Str::lower($t->name), $rtNeedle) || str_contains($rtNeedle, Str::lower($t->name)));
            }

            // Match Race Distances vs Custom Distances
            $matchedDistanceIds = [];
            $customDistances = [];
            $rawDistances = is_array($extracted['distances'] ?? null) ? $extracted['distances'] : [];
            foreach ($rawDistances as $distRaw) {
                $dStr = trim((string) $distRaw);
                if ($dStr === '') {
                    continue;
                }
                $dSlug = Str::slug($dStr);
                $dCompact = preg_replace('/\s+/', '', Str::lower($dStr));
                $found = $raceDistances->first(function ($rd) use ($dSlug, $dCompact, $dStr) {
                    $rdCompact = preg_replace('/\s+/', '', Str::lower($rd->name));
                    return Str::lower($rd->name) === Str::lower($dStr)
                        || $rd->slug === $dSlug
                        || $rdCompact === $dCompact
                        || ($dCompact === '21k' && in_array($rdCompact, ['21k', '21.1k', 'halfmarathon', 'hm'], true))
                        || ($dCompact === '42k' && in_array($rdCompact, ['42k', '42.2k', 'fullmarathon', 'marathon', 'fm'], true));
                });

                if ($found) {
                    $matchedDistanceIds[] = (int) $found->id;
                } else {
                    $customDistances[] = $dStr;
                }
            }
            $matchedDistanceIds = array_values(array_unique($matchedDistanceIds));
            $customDistances = array_values(array_unique($customDistances));

            // Validate date & time formats cleanly
            $eventDate = null;
            if (! empty($extracted['event_date']) && preg_match('/^\d{4}-\d{2}-\d{2}$/', trim((string) $extracted['event_date']))) {
                $eventDate = trim((string) $extracted['event_date']);
            }
            $startTime = null;
            if (! empty($extracted['start_time']) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', trim((string) $extracted['start_time']))) {
                $startTime = trim((string) $extracted['start_time']);
            }

            $regLink = $this->normalizeRegistrationUrl($extracted['registration_link'] ?? null);
            $socLink = $this->normalizeInstagramUrl($extracted['social_media_link'] ?? null);
            $organizerContact = ! empty($extracted['organizer_contact']) ? trim((string) $extracted['organizer_contact']) : null;

            // Deterministic QR code fallback classification if AI left link/contact empty
            if (! empty($qrLinks)) {
                $fallbackRegCandidate = null;
                $linktreeCandidate = null;

                foreach ($qrLinks as $qrRaw) {
                    $qrNormalized = $this->normalizeRegistrationUrl($qrRaw);
                    if (! $qrNormalized) {
                        continue;
                    }
                    $qrHost = Str::lower((string) parse_url($qrNormalized, PHP_URL_HOST));

                    if (str_contains($qrHost, 'instagram.com') || str_contains($qrHost, 'facebook.com') || str_contains($qrHost, 'fb.com') || str_contains($qrHost, 'tiktok.com')) {
                        if (! $socLink) {
                            $socLink = $qrNormalized;
                        }
                        continue;
                    }

                    if (str_contains($qrHost, 'wa.me') || str_contains($qrHost, 'whatsapp.com')) {
                        if (! $organizerContact) {
                            if (preg_match('/wa\.me\/(\+?\d{8,16})/i', $qrNormalized, $m)) {
                                $organizerContact = $m[1];
                            } elseif (preg_match('/phone=(\+?\d{8,16})/i', $qrNormalized, $m)) {
                                $organizerContact = $m[1];
                            }
                        }
                        continue;
                    }

                    if (str_contains($qrHost, 'linktr.ee') || str_contains($qrHost, 'bio.site') || str_contains($qrHost, 'taplink')) {
                        $linktreeCandidate = $linktreeCandidate ?: $qrNormalized;
                        continue;
                    }

                    $fallbackRegCandidate = $fallbackRegCandidate ?: $qrNormalized;
                }

                if (! $regLink) {
                    $regLink = $fallbackRegCandidate ?: $linktreeCandidate;
                }
            }

            return response()->json([
                'success' => true,
                'model' => $extracted['_model'] ?? null,
                'qr_links' => $qrLinks,
                'data' => [
                    'name' => ! empty($extracted['name']) ? trim((string) $extracted['name']) : null,
                    'event_date' => $eventDate,
                    'start_time' => $startTime,
                    'city_id' => $matchedCity?->id,
                    'city_name' => $matchedCity?->name ?: ($rawCity ?: null),
                    'city_lat' => $matchedCity?->latitude,
                    'city_lng' => $matchedCity?->longitude,
                    'location_name' => ! empty($extracted['location_name']) ? trim((string) $extracted['location_name']) : null,
                    'location_address' => ! empty($extracted['location_address']) ? trim((string) $extracted['location_address']) : null,
                    'description_html' => ! empty($extracted['description_html']) ? trim((string) $extracted['description_html']) : null,
                    'race_type_id' => $matchedRaceType?->id,
                    'race_type_name' => $matchedRaceType?->name ?: ($rawRaceType ?: null),
                    'race_distance_ids' => $matchedDistanceIds,
                    'custom_distances' => implode(', ', $customDistances),
                    'organizer_name' => ! empty($extracted['organizer_name']) ? trim((string) $extracted['organizer_name']) : null,
                    'organizer_contact' => $organizerContact,
                    'registration_link' => $regLink,
                    'social_media_link' => $socLink,
                    'banner_url' => $savedBannerUrl,
                ],
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage() ?: 'Gagal memproses banner dengan AI.',
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $rawRegLink = $request->input('registration_link');
        $rawSocLink = $request->input('social_media_link') ?? $request->input('instagram_link');

        $request->merge([
            'registration_link' => $this->normalizeRegistrationUrl($rawRegLink),
            'social_media_link' => $this->normalizeInstagramUrl($rawSocLink),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'banner_image' => 'nullable|string',
            'description' => 'nullable|string',
            'event_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'city_id' => 'nullable|exists:cities,id',
            'location_name' => 'required|string|max:255',
            'location_address' => 'nullable|string|max:500',
            'location_lat' => 'nullable|numeric|between:-90,90',
            'location_lng' => 'nullable|numeric|between:-180,180',
            'race_type_id' => 'nullable|exists:race_types,id',
            'race_distances' => 'nullable|array',
            'race_distances.*' => 'exists:race_distances,id',
            'custom_distances' => 'nullable|string|max:500',
            'registration_link' => 'nullable|url',
            'social_media_link' => 'nullable|url',
            'organizer_name' => 'nullable|string|max:255',
            'organizer_contact' => 'nullable|string|max:255',
            'contributor_contact' => 'nullable|string|max:255',
            'template' => 'nullable|string|max:255',
            'event_kind' => 'required|in:directory,managed',
            'status' => 'required|in:draft,published,archived',
        ]);

        $startAt = Carbon::parse($validated['event_date']);
        if (! empty($validated['start_time'])) {
            $time = Carbon::createFromFormat('H:i', $validated['start_time']);
            $startAt->setTime($time->hour, $time->minute);
        }
        $validated['start_at'] = $startAt;

        $validated['slug'] = $this->generateSlug($validated['name']);

        $validated['user_id'] = 1; // Admin

        $event = Event::create([
            'user_id' => auth()->id() ?? 1,
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'short_description' => $validated['description'] ?? null,
            'full_description' => $validated['description'] ?? null,
            'start_at' => $validated['start_at'],
            'city_id' => $validated['city_id'] ?? null,
            'location_name' => $validated['location_name'] ?? null,
            'location_address' => $validated['location_address'] ?? null,
            'location_lat' => $validated['location_lat'] ?? null,
            'location_lng' => $validated['location_lng'] ?? null,
            'race_type_id' => $validated['race_type_id'] ?? null,
            'hero_image_url' => $validated['banner_image'] ?? null,
            'external_registration_link' => $validated['registration_link'] ?? null,
            'social_media_link' => $validated['social_media_link'] ?? null,
            'organizer_name' => $validated['organizer_name'] ?? null,
            'organizer_contact' => $validated['organizer_contact'] ?? null,
            'contributor_contact' => $validated['contributor_contact'] ?? null,
            'template' => $validated['template'] ?? 'paolo-fest',
            'event_kind' => $validated['event_kind'],
            'status' => $validated['status'],
            'is_active' => true,
        ]);

        $distanceIds = $validated['race_distances'] ?? [];
        if (!empty($validated['custom_distances'])) {
            $customItems = explode(',', $validated['custom_distances']);
            foreach ($customItems as $item) {
                $itemClean = trim($item);
                if ($itemClean !== '') {
                    $distanceIds[] = $this->parseOrCreateDistance($itemClean);
                }
            }
        }
        $distanceIds = array_values(array_unique($distanceIds));

        if (! empty($distanceIds)) {
            $event->raceDistances()->sync($distanceIds);
        }

        return redirect()->route('admin.events.index')->with('success', 'Event created successfully.');
    }

    public function edit(Event $event)
    {
        $cities = City::orderBy('name')->get();
        $raceTypes = RaceType::all();
        $raceDistances = RaceDistance::all();
        $selectedDistances = $event->raceDistances->pluck('id')->toArray();

        return view('admin.events.edit', compact('event', 'cities', 'raceTypes', 'raceDistances', 'selectedDistances'));
    }

    public function update(Request $request, Event $event)
    {
        $rawRegLink = $request->input('registration_link');
        $rawSocLink = $request->input('social_media_link') ?? $request->input('instagram_link');

        $request->merge([
            'registration_link' => $this->normalizeRegistrationUrl($rawRegLink),
            'social_media_link' => $this->normalizeInstagramUrl($rawSocLink),
        ]);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'banner_image' => 'nullable|string',
            'description' => 'nullable|string',
            'event_date' => 'required|date',
            'start_time' => 'nullable|date_format:H:i',
            'city_id' => 'nullable|exists:cities,id',
            'location_name' => 'required|string|max:255',
            'location_address' => 'nullable|string|max:500',
            'location_lat' => 'nullable|numeric|between:-90,90',
            'location_lng' => 'nullable|numeric|between:-180,180',
            'race_type_id' => 'nullable|exists:race_types,id',
            'race_distances' => 'nullable|array',
            'race_distances.*' => 'exists:race_distances,id',
            'custom_distances' => 'nullable|string|max:500',
            'registration_link' => 'nullable|url',
            'social_media_link' => 'nullable|url',
            'organizer_name' => 'nullable|string|max:255',
            'organizer_contact' => 'nullable|string|max:255',
            'contributor_contact' => 'nullable|string|max:255',
            'template' => 'nullable|string|max:255',
            'event_kind' => 'required|in:directory,managed',
            'status' => 'required|in:draft,published,archived',
        ]);

        $startAt = Carbon::parse($validated['event_date']);
        if (! empty($validated['start_time'])) {
            $time = Carbon::createFromFormat('H:i', $validated['start_time']);
            $startAt->setTime($time->hour, $time->minute);
        }
        $validated['start_at'] = $startAt;

        $event->update([
            'name' => $validated['name'],
            'short_description' => $validated['description'] ?? null,
            'full_description' => $validated['description'] ?? null,
            'start_at' => $validated['start_at'],
            'city_id' => $validated['city_id'] ?? null,
            'location_name' => $validated['location_name'] ?? null,
            'location_address' => $validated['location_address'] ?? null,
            'location_lat' => $validated['location_lat'] ?? null,
            'location_lng' => $validated['location_lng'] ?? null,
            'race_type_id' => $validated['race_type_id'] ?? null,
            'hero_image_url' => $validated['banner_image'] ?? null,
            'external_registration_link' => $validated['registration_link'] ?? null,
            'social_media_link' => $validated['social_media_link'] ?? null,
            'organizer_name' => $validated['organizer_name'] ?? null,
            'organizer_contact' => $validated['organizer_contact'] ?? null,
            'contributor_contact' => $validated['contributor_contact'] ?? null,
            'template' => $validated['template'] ?? $event->template ?? 'paolo-fest',
            'event_kind' => $validated['event_kind'],
            'status' => $validated['status'],
        ]);

        $distanceIds = $validated['race_distances'] ?? [];
        if (!empty($validated['custom_distances'])) {
            $customItems = explode(',', $validated['custom_distances']);
            foreach ($customItems as $item) {
                $itemClean = trim($item);
                if ($itemClean !== '') {
                    $distanceIds[] = $this->parseOrCreateDistance($itemClean);
                }
            }
        }
        $distanceIds = array_values(array_unique($distanceIds));

        if (! empty($distanceIds)) {
            $event->raceDistances()->sync($distanceIds);
        } else {
            $event->raceDistances()->detach();
        }

        return redirect()->route('admin.events.index')->with('success', 'Event updated successfully.');
    }

    public function destroy(Request $request, Event $event)
    {
        $before = [
            'event_id' => $event->id,
            'name' => $event->name,
            'status' => $event->status,
            'is_featured' => $event->is_featured,
            'is_active' => $event->is_active,
        ];

        $this->writeAudit(request(), $event, 'delete', $before, null);

        $event->raceDistances()->detach();
        $event->delete();

        if ($request->ajax()) {
            return response()->json([
                'ok' => true,
                'message' => 'Event berhasil dihapus.',
            ]);
        }

        return redirect()->route('admin.events.index')->with('success', 'Event deleted successfully.');
    }

    public function destroyAllDrafts(Request $request)
    {
        $drafts = Event::where('status', 'draft')->get();

        if ($drafts->isEmpty()) {
            return redirect()->route('admin.events.index')->with('success', 'Tidak ada event berstatus draft untuk dihapus.');
        }

        $hasTransactionsTable = DB::getSchemaBuilder()->hasTable('transactions')
            && DB::getSchemaBuilder()->hasColumn('transactions', 'event_id');
        $hasParticipantsTable = DB::getSchemaBuilder()->hasTable('participants')
            && DB::getSchemaBuilder()->hasColumn('participants', 'event_id');

        $protectedIds = collect();
        $draftIds = $drafts->pluck('id');

        if ($hasTransactionsTable) {
            $protectedIds = $protectedIds->merge(
                DB::table('transactions')->whereIn('event_id', $draftIds)->distinct()->pluck('event_id')
            );
        }
        if ($hasParticipantsTable) {
            $protectedIds = $protectedIds->merge(
                DB::table('participants')->whereIn('event_id', $draftIds)->distinct()->pluck('event_id')
            );
        }
        $protectedIds = $protectedIds->unique()->values();

        $deleted = 0;
        $skipped = 0;

        DB::transaction(function () use ($drafts, $protectedIds, $request, &$deleted, &$skipped) {
            foreach ($drafts as $event) {
                if ($protectedIds->contains($event->id)) {
                    $skipped++;
                    continue;
                }

                $before = [
                    'event_id' => $event->id,
                    'name' => $event->name,
                    'status' => $event->status,
                    'is_featured' => $event->is_featured,
                    'is_active' => $event->is_active,
                ];

                $this->writeAudit($request, $event, 'delete_draft_bulk', $before, null);
                $event->raceDistances()->detach();
                $event->delete();
                $deleted++;
            }
        });

        $message = "{$deleted} event draft berhasil dihapus.";
        if ($skipped > 0) {
            $message .= " {$skipped} event dilewati karena sudah memiliki transaksi atau peserta.";
        }

        return redirect()->route('admin.events.index')->with('success', $message);
    }

    public function toggleFeatured(Request $request, Event $event)
    {
        $expectedLockVersion = $request->integer('lock_version');

        return DB::transaction(function () use ($request, $event, $expectedLockVersion) {
            $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($expectedLockVersion !== null && (int) $locked->lock_version !== (int) $expectedLockVersion) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Data event sudah berubah. Silakan refresh.',
                ], 409);
            }

            $before = [
                'is_featured' => (bool) $locked->is_featured,
            ];

            $locked->is_featured = ! $locked->is_featured;
            $locked->lock_version = ((int) $locked->lock_version) + 1;
            $locked->save();

            $after = [
                'is_featured' => (bool) $locked->is_featured,
            ];

            $this->writeAudit($request, $locked, 'toggle_featured', $before, $after);

            return response()->json([
                'ok' => true,
                'message' => $locked->is_featured ? 'Event ditandai sebagai featured.' : 'Event dihapus dari featured.',
                'is_featured' => (bool) $locked->is_featured,
                'lock_version' => (int) $locked->lock_version,
            ]);
        });
    }

    public function toggleActive(Request $request, Event $event)
    {
        $expectedLockVersion = $request->integer('lock_version');

        return DB::transaction(function () use ($request, $event, $expectedLockVersion) {
            $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($expectedLockVersion !== null && (int) $locked->lock_version !== (int) $expectedLockVersion) {
                return response()->json([
                    'ok' => false,
                    'message' => 'Data event sudah berubah. Silakan refresh.',
                ], 409);
            }

            $before = [
                'is_active' => (bool) $locked->is_active,
            ];

            $locked->is_active = ! $locked->is_active;
            $locked->lock_version = ((int) $locked->lock_version) + 1;
            $locked->save();

            $after = [
                'is_active' => (bool) $locked->is_active,
            ];

            $this->writeAudit($request, $locked, 'toggle_active', $before, $after);
            app(\App\Services\EventCacheService::class)->invalidateEventCache($locked);

            return response()->json([
                'ok' => true,
                'message' => $locked->is_active ? 'Event diaktifkan.' : 'Event dinonaktifkan.',
                'is_active' => (bool) $locked->is_active,
                'lock_version' => (int) $locked->lock_version,
            ]);
        });
    }

    public function setStatus(Request $request, Event $event, OpenAiService $openAi)
    {
        $data = $request->validate([
            'status' => 'required|in:draft,published',
            'lock_version' => 'nullable|integer',
        ]);

        $expectedLockVersion = array_key_exists('lock_version', $data) ? (int) $data['lock_version'] : null;

        // First commit the status update quickly under lock
        $result = DB::transaction(function () use ($request, $event, $data, $expectedLockVersion) {
            $locked = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();

            if ($expectedLockVersion !== null && (int) $locked->lock_version !== (int) $expectedLockVersion) {
                return [
                    'conflict' => true,
                    'response' => response()->json([
                        'ok' => false,
                        'message' => 'Data event sudah berubah. Silakan refresh.',
                    ], 409),
                ];
            }

            $before = [
                'status' => (string) $locked->status,
                'is_active' => (bool) $locked->is_active,
            ];

            $locked->status = $data['status'];
            if ($data['status'] === 'published') {
                $locked->is_active = true;
            }
            $locked->lock_version = ((int) $locked->lock_version) + 1;
            $locked->save();

            $after = [
                'status' => (string) $locked->status,
                'is_active' => (bool) $locked->is_active,
            ];

            $this->writeAudit($request, $locked, 'set_status', $before, $after);
            \App\Models\RunLinkPage::forgetSubdomainMapCache();

            return [
                'conflict' => false,
                'was_status' => $before['status'],
                'event' => $locked->fresh(),
            ];
        });

        if (! empty($result['conflict'])) {
            return $result['response'];
        }

        /** @var Event $updatedEvent */
        $updatedEvent = $result['event'];
        $notes = ['Status publish diperbarui.'];

        // On Publish: download external banner -> compress WebP as featured image, and rewrite description via GPT-6-Luna
        if ($data['status'] === 'published') {
            $notes = ['Event dipublish.'];

            $heroUrl = trim((string) ($updatedEvent->hero_image_url ?? ''));
            $isExternalHero = $heroUrl !== ''
                && filter_var($heroUrl, FILTER_VALIDATE_URL)
                && ! str_contains(strtolower($heroUrl), 'ruanglari.com/storage')
                && ! str_contains(strtolower($heroUrl), 'ruanglari.id/storage')
                && ! str_contains(strtolower($heroUrl), 'ruanglari.test/storage');

            if ($isExternalHero) {
                $bannerRes = $this->downloadAndCompressBanner($updatedEvent, $heroUrl);
                if ($bannerRes) {
                    $notes[] = 'Banner dikompres WebP.';
                } else {
                    $notes[] = 'Banner eksternal gagal diunduh (tetap pakai URL lama).';
                }
            }

            $fullDesc = (string) ($updatedEvent->full_description ?? '');
            $shortDesc = (string) ($updatedEvent->short_description ?? '');
            $needsRewrite = ! str_contains($fullDesc, '<!-- rl-gpt -->')
                && (trim(strip_tags($fullDesc)) !== '' || trim(strip_tags($shortDesc)) !== '');

            if ($needsRewrite) {
                $dateLabel = $updatedEvent->start_at ? $updatedEvent->start_at->translatedFormat('l, d F Y') : '-';
                $rw = $openAi->rewriteEventDescription(
                    (string) $updatedEvent->name,
                    $dateLabel,
                    (string) ($updatedEvent->location_name ?: ''),
                    $shortDesc,
                    $fullDesc,
                    'gpt-6-luna'
                );
                if ($rw['rewritten']) {
                    $updatedEvent->update([
                        'short_description' => $rw['short_description'],
                        'full_description' => rtrim($rw['full_description']) . "\n<!-- rl-gpt -->",
                    ]);
                    $notes[] = 'Deskripsi ditulis ulang GPT.';
                }
            }
        }

        return response()->json([
            'ok' => true,
            'message' => implode(' ', $notes),
            'status' => (string) $updatedEvent->status,
            'lock_version' => (int) $updatedEvent->lock_version,
            'hero_image_url' => $updatedEvent->fresh()?->hero_image_url,
        ]);
    }

    protected function writeAudit(Request $request, ?Event $event, string $action, ?array $before, ?array $after): void
    {
        $adminId = auth()->id();
        if (! $adminId) {
            return;
        }

        EventAudit::create([
            'event_id' => $event?->id,
            'admin_id' => $adminId,
            'action' => $action,
            'before' => $before,
            'after' => $after,
            'ip' => $request->ip(),
            'user_agent' => (string) $request->userAgent(),
        ]);
    }

    public function import()
    {
        return view('admin.events.import');
    }

    public function schedulesRun(Request $request, SchedulesRunSyncService $service)
    {
        $page = max(1, (int) $request->query('page', 1));
        $preview = $service->fetchPreview($page, 50);

        return view('admin.events.schedules-run', [
            'preview' => $preview,
            'page' => $page,
        ]);
    }

    public function syncSchedulesRun(Request $request, SchedulesRunSyncService $service)
    {
        $validated = $request->validate([
            'mode' => ['nullable', 'in:page,all,selected'],
            'page' => ['nullable', 'integer', 'min:1'],
            'status' => ['nullable', 'in:draft,published'],
            'fetch_detail' => ['nullable', 'boolean'],
            'slugs' => ['nullable', 'array'],
            'slugs.*' => ['string', 'max:255'],
        ]);

        $mode = $validated['mode'] ?? 'page';
        $page = (int) ($validated['page'] ?? 1);
        $status = $validated['status'] ?? 'draft';
        $fetchDetail = $request->boolean('fetch_detail', false);
        $selectedSlugs = $mode === 'selected' ? ($validated['slugs'] ?? []) : null;

        if ($mode === 'selected' && empty($selectedSlugs)) {
            return back()->with('error', 'Pilih minimal satu event untuk diimpor.');
        }

        $result = $service->sync(
            mode: $mode === 'all' ? 'all' : 'page',
            page: $page,
            perPage: 50,
            status: $status,
            adminUserId: (int) (auth()->id() ?: 1),
            selectedSlugs: $selectedSlugs,
            fetchDetail: $fetchDetail,
        );

        if (! $result['ok']) {
            return back()->with('error', $result['message'] ?? 'Sinkronisasi Schedules.run gagal.');
        }

        $skippedPast = (int) ($result['skipped_past'] ?? 0);
        $summary = "Sinkronisasi Schedules.run selesai: {$result['created']} baru, {$result['updated']} diperbarui, {$skippedPast} dilewati (sudah lewat), {$result['skipped']} dilewati (sudah ada / dikelola EO), {$result['failed']} gagal dari {$result['fetched']} data.";

        if (! empty($result['errors'])) {
            $summary .= ' Catatan: ' . implode(' | ', array_slice($result['errors'], 0, 3));
        }

        return redirect()
            ->route('admin.events.schedules-run', ['page' => $page])
            ->with('success', $summary);
    }

    public function indonesiaMarathon(Request $request, IndonesiaMarathonSyncService $service)
    {
        $page = max(1, (int) $request->query('page', 1));
        $year = max(2025, min(2035, (int) $request->query('year', 2027)));
        $preview = $service->fetchPreview($page, 30, $year);

        return view('admin.events.indonesia-marathon', [
            'preview' => $preview,
            'page' => $page,
            'year' => $year,
        ]);
    }

    public function syncIndonesiaMarathon(Request $request, IndonesiaMarathonSyncService $service)
    {
        $validated = $request->validate([
            'mode' => ['nullable', 'in:page,all,selected'],
            'page' => ['nullable', 'integer', 'min:1'],
            'year' => ['nullable', 'integer', 'min:2025', 'max:2035'],
            'status' => ['nullable', 'in:draft,published'],
            'fetch_detail' => ['nullable', 'boolean'],
            'slugs' => ['nullable', 'array'],
            'slugs.*' => ['string', 'max:255'],
        ]);

        $mode = $validated['mode'] ?? 'page';
        $page = (int) ($validated['page'] ?? 1);
        $year = (int) ($validated['year'] ?? 2027);
        $status = $validated['status'] ?? 'draft';
        $fetchDetail = $request->boolean('fetch_detail', true);
        $selectedSlugs = $mode === 'selected' ? ($validated['slugs'] ?? []) : null;

        if ($mode === 'selected' && empty($selectedSlugs)) {
            return back()->with('error', 'Pilih minimal satu event untuk diimpor.');
        }

        $result = $service->sync(
            mode: $mode === 'all' ? 'all' : 'page',
            page: $page,
            perPage: 30,
            year: $year,
            status: $status,
            adminUserId: (int) (auth()->id() ?: 1),
            selectedSlugs: $selectedSlugs,
            fetchDetail: $fetchDetail,
        );

        if (! $result['ok']) {
            return back()->with('error', $result['message'] ?? 'Sinkronisasi IndonesiaMarathon gagal.');
        }

        $skippedPast = (int) ($result['skipped_past'] ?? 0);
        $summary = "Sinkronisasi IndonesiaMarathon selesai: {$result['created']} baru, {$result['updated']} diperbarui, {$skippedPast} dilewati (sudah lewat), {$result['skipped']} dilewati (sudah ada / dikelola EO), {$result['failed']} gagal dari {$result['fetched']} data.";

        if (! empty($result['errors'])) {
            $summary .= ' Catatan: ' . implode(' | ', array_slice($result['errors'], 0, 3));
        }

        return redirect()
            ->route('admin.events.indonesia-marathon', ['page' => $page, 'year' => $year])
            ->with('success', $summary);
    }

    public function storeImport(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt',
        ]);

        $file = $request->file('file');
        $handle = fopen($file->getPathname(), 'r');

        // Skip header
        fgetcsv($handle);

        $row = 0;
        $success = 0;
        $errors = [];

        while (($data = fgetcsv($handle, 1000, ',')) !== false) {
            $row++;
            try {
                if (count($data) < 2) {
                    continue;
                }

                $name = $data[0] ?? null;
                $dateStr = $data[1] ?? null;
                if (! $name || ! $dateStr) {
                    continue;
                }

                $city = null;
                if (! empty($data[4])) {
                    $city = City::where('name', 'like', trim($data[4]))->first();
                }

                $raceType = null;
                if (! empty($data[5])) {
                    $raceType = RaceType::where('name', 'like', trim($data[5]))->first();
                }

                $startAt = Carbon::parse($dateStr);
                if (! empty($data[2])) {
                    $time = Carbon::createFromFormat('H:i', $data[2]);
                    $startAt->setTime($time->hour, $time->minute);
                }

                $event = Event::create([
                    'name' => $name,
                    'start_at' => $startAt,
                    'location_name' => $data[3] ?? null,
                    'city_id' => $city ? $city->id : null,
                    'race_type_id' => $raceType ? $raceType->id : null,
                    'registration_link' => $data[7] ?? null,
                    'organizer_name' => $data[8] ?? null,
                    'status' => 'published',
                    'description' => 'Imported via CSV',
                    'user_id' => 1,
                    'slug' => $this->generateSlug($name),
                ]);

                if (! empty($data[6])) {
                    $distanceNames = explode(',', $data[6]);
                    $distanceIds = [];
                    foreach ($distanceNames as $distName) {
                        $distName = trim($distName);
                        $dist = RaceDistance::where('name', 'like', $distName)->first();
                        if ($dist) {
                            $distanceIds[] = $dist->id;
                        }
                    }
                    if (! empty($distanceIds)) {
                        $event->raceDistances()->sync($distanceIds);
                    }
                }

                $success++;

            } catch (\Exception $e) {
                $errors[] = "Row {$row}: ".$e->getMessage();
            }
        }

        fclose($handle);

        $message = "Imported {$success} events.";
        if (count($errors) > 0) {
            $message .= ' Errors: '.implode(', ', array_slice($errors, 0, 5));
        }

        return redirect()->route('admin.events.index')->with('success', $message);
    }

    public function sync()
    {
        try {
            @set_time_limit(120);
            $count = 0;
            $updated = 0;
            $skippedPast = 0;
            $cutoff = now('Asia/Jakarta')->startOfDay();

            $months = [
                'januari' => '01', 'februari' => '02', 'maret' => '03', 'april' => '04',
                'mei' => '05', 'juni' => '06', 'juli' => '07', 'agustus' => '08',
                'september' => '09', 'oktober' => '10', 'november' => '11', 'desember' => '12',
            ];

            $parseIndoDate = function (string $raw) use ($months): ?Carbon {
                $clean = preg_replace('/^[a-zA-Z\s\-]+,\s*/', '', trim($raw));
                if (preg_match('/(\d{1,2})\s+(januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|desember)\s+(20\d{2})/i', $clean, $m)) {
                    $day = str_pad($m[1], 2, '0', STR_PAD_LEFT);
                    $month = $months[strtolower($m[2])] ?? '01';
                    try {
                        return Carbon::parse("{$m[3]}-{$month}-{$day}", 'Asia/Jakarta')->setTime(5, 0);
                    } catch (\Throwable $e) {
                        return null;
                    }
                }
                return null;
            };

            // jadwallari.id moved 2027+ events to custom post type `jadwal-event`
            $items = [];
            for ($page = 1; $page <= 3; $page++) {
                $response = Http::withoutVerifying()
                    ->timeout(15)
                    ->get('https://jadwallari.id/wp-json/wp/v2/jadwal-event', [
                        'per_page' => 50,
                        'page' => $page,
                    ]);

                if (! $response->successful()) {
                    if ($page === 1) {
                        return back()->with('error', 'Failed to fetch events from JadwalLari.id (jadwal-event API).');
                    }
                    break;
                }

                $batch = $response->json();
                if (! is_array($batch) || empty($batch)) {
                    break;
                }

                $items = array_merge($items, $batch);
                $totalPages = (int) $response->header('X-WP-TotalPages', '1');
                if ($page >= $totalPages) {
                    break;
                }
            }

            // Pre-parse fields & batch-fetch HTML detail pages in parallel for speed
            $prepared = [];
            $needDetailUrls = [];

            foreach ($items as $idx => $item) {
                $link = $item['link'] ?? '';
                if (! $link || ! str_contains($link, '/events/')) {
                    continue;
                }

                $name = html_entity_decode(trim(str_replace("\xE2\x80\x8B", '', $item['title']['rendered'] ?? '')));
                if (empty($name)) {
                    continue;
                }

                $ogDesc = html_entity_decode($item['yoast_head_json']['og_description'] ?? '');
                $parts = array_map('trim', explode('|', $ogDesc));

                $date = null;
                $locationName = '';

                if (count($parts) >= 4) {
                    $date = $parseIndoDate($parts[1]);
                    $locationName = $parts[3];
                }
                if (! $date) {
                    $date = $parseIndoDate($ogDesc);
                }

                $contentText = html_entity_decode(strip_tags(str_replace(['<br>', '<br/>', '</p>', '</li>'], "\n", $item['content']['rendered'] ?? '')));
                if (! $date) {
                    $date = $parseIndoDate($contentText);
                }

                $prepared[$idx] = [
                    'item' => $item,
                    'link' => $link,
                    'name' => $name,
                    'ogDesc' => $ogDesc,
                    'date' => $date,
                    'locationName' => $locationName,
                ];

                if (! $date || $locationName === '') {
                    $needDetailUrls[$idx] = $link;
                }
            }

            // Parallel fetch HTML detail pages in chunks of 10
            $detailHtmlMap = [];
            foreach (array_chunk($needDetailUrls, 10, true) as $chunk) {
                $responses = Http::pool(function ($pool) use ($chunk) {
                    foreach ($chunk as $idx => $url) {
                        $pool->as((string) $idx)->withoutVerifying()->timeout(8)->get($url);
                    }
                });
                foreach ($chunk as $idx => $url) {
                    $res = $responses[(string) $idx] ?? null;
                    if ($res instanceof \Illuminate\Http\Client\Response && $res->successful()) {
                        $detailHtmlMap[$idx] = $res->body();
                    }
                }
            }

            foreach ($prepared as $idx => $entry) {
                $item = $entry['item'];
                $link = $entry['link'];
                $name = $entry['name'];
                $ogDesc = $entry['ogDesc'];
                $date = $entry['date'];
                $locationName = $entry['locationName'];

                if (isset($detailHtmlMap[$idx]) && (! $date || $locationName === '')) {
                    $cleanText = preg_replace('/\s+/', ' ', html_entity_decode(strip_tags(preg_replace('#<(script|style)\b[^>]*>.*?</\1>#is', ' ', $detailHtmlMap[$idx]))));

                    if (! $date && preg_match('/Tanggal\s+Event\s*([^L]{4,60}?)(?:Lokasi\s+Event|$)/i', $cleanText, $dm)) {
                        $date = $parseIndoDate($dm[1]);
                    }
                    if (! $date) {
                        $date = $parseIndoDate($cleanText);
                    }

                    if ($locationName === '' && preg_match('/Lokasi\s+Event\s*(.+?)(?:\d+(?:[.,]\d+)?\s*K\b|Half\s+Marathon|Full\s+Marathon|TENTANG\s+EVENT|Trail\b|Virtual\s+Run\b|$)/i', $cleanText, $lm)) {
                        $locationName = trim($lm[1], " \t\n\r\0\x0B,-|.");
                    }
                }

                if ($locationName === '') {
                    $locationName = 'Lihat deskripsi';
                }

                if (! $date) {
                    continue;
                }

                if ($date->copy()->startOfDay()->lt($cutoff)) {
                    $skippedPast++;
                    continue;
                }

                $existing = Event::where('name', $name)
                    ->whereDate('start_at', $date->toDateString())
                    ->first();

                if ($existing) {
                    if (empty($existing->external_registration_link) && ! empty($link)) {
                        $existing->update(['external_registration_link' => $link]);
                        $updated++;
                    }
                    continue;
                }

                $city = null;
                if (! empty($locationName) && $locationName !== 'Lihat deskripsi') {
                    $segments = array_map('trim', explode(',', $locationName));
                    foreach ($segments as $segment) {
                        if (empty($segment)) continue;

                        $cleanSegment = trim(str_ireplace([
                            'Kec.', 'Kab.', 'Kecamatan', 'Kabupaten', 'Kota', 'Provinsi', 'Prov.', 'Prov'
                        ], '', $segment));

                        if (empty($cleanSegment) || mb_strlen($cleanSegment) < 3) continue;

                        $found = City::where('name', 'like', "%{$cleanSegment}%")
                            ->orWhere('name', 'like', "Kota %{$cleanSegment}%")
                            ->orWhere('name', 'like', "Kabupaten %{$cleanSegment}%")
                            ->first();
                        if ($found) {
                            $city = $found;
                            break;
                        }
                    }
                }

                $heroImageUrl = $item['yoast_head_json']['og_image'][0]['url']
                    ?? $item['better_featured_image']['source_url']
                    ?? null;
                $excerpt = trim(strip_tags($item['excerpt']['rendered'] ?? $ogDesc));
                $content = $item['content']['rendered'] ?? '';

                $raceTypesAll ??= RaceType::all(['id', 'name']);
                $raceDistancesAll ??= RaceDistance::all(['id', 'name']);
                $combinedText = trim($name . ' ' . $ogDesc . ' ' . $locationName . ' ' . strip_tags($content));
                $detectedType = IndonesiaMarathonSyncService::detectRaceType($raceTypesAll, '', false, $combinedText);
                $detectedDistances = IndonesiaMarathonSyncService::detectDistanceIds($raceDistancesAll, [], $combinedText);

                $createdEvent = Event::create([
                    'name' => $name,
                    'slug' => $this->generateSlug($name),
                    'start_at' => $date->copy()->setTime(5, 0),
                    'end_at' => $date->copy()->setTime(10, 0),
                    'location_name' => $locationName,
                    'city_id' => $city ? $city->id : null,
                    'race_type_id' => $detectedType?->id,
                    'external_registration_link' => $link,
                    'status' => 'draft',
                    'event_kind' => 'directory',
                    'short_description' => $excerpt,
                    'full_description' => $content,
                    'hero_image_url' => $heroImageUrl,
                    'user_id' => 1,
                ]);
                if (! empty($detectedDistances)) {
                    $createdEvent->raceDistances()->syncWithoutDetaching($detectedDistances);
                }
                $count++;
            }

            $msg = "Sync selesai (jadwal-event). {$count} event draft baru ditambahkan, {$updated} diperbarui, {$skippedPast} dilewati (tanggal sudah lewat).";
            if ($count > 0) {
                $msg .= " Klik 'Rewrite GPT' untuk menulis ulang deskripsi per 5 event tanpa timeout.";
            }

            return redirect()->route('admin.events.index')->with('success', $msg);

        } catch (\Exception $e) {
            return back()->with('error', 'Sync failed: '.$e->getMessage());
        }
    }

    public function rewriteDraftDescriptions(Request $request, OpenAiService $openAi)
    {
        @set_time_limit(120);
        $batchSize = max(1, min(10, (int) $request->input('limit', 5)));

        $drafts = Event::where('status', 'draft')
            ->where(function ($q) {
                $q->whereNull('full_description')
                    ->orWhere('full_description', 'not like', '%<!-- rl-gpt -->%');
            })
            ->where(function ($q) {
                $q->whereNotNull('full_description')->where('full_description', '!=', '')
                    ->orWhere(function ($q2) {
                        $q2->whereNotNull('short_description')->where('short_description', '!=', '');
                    });
            })
            ->orderBy('start_at', 'asc')
            ->take($batchSize)
            ->get();

        if ($drafts->isEmpty()) {
            return redirect()->route('admin.events.index')
                ->with('success', 'Semua deskripsi event draft sudah ditulis ulang GPT.');
        }

        $rewritten = 0;
        $failed = 0;

        foreach ($drafts as $event) {
            $dateLabel = $event->start_at ? $event->start_at->translatedFormat('l, d F Y') : '-';
            $res = $openAi->rewriteEventDescription(
                (string) $event->name,
                $dateLabel,
                (string) ($event->location_name ?: ''),
                (string) ($event->short_description ?: ''),
                (string) ($event->full_description ?: ''),
                'gpt-6-luna'
            );

            if ($res['rewritten']) {
                $event->update([
                    'short_description' => $res['short_description'],
                    'full_description' => rtrim($res['full_description']) . "\n<!-- rl-gpt -->",
                ]);
                $rewritten++;
            } else {
                $failed++;
            }
        }

        $remaining = Event::where('status', 'draft')
            ->where(function ($q) {
                $q->whereNull('full_description')
                    ->orWhere('full_description', 'not like', '%<!-- rl-gpt -->%');
            })
            ->where(function ($q) {
                $q->whereNotNull('full_description')->where('full_description', '!=', '')
                    ->orWhere(function ($q2) {
                        $q2->whereNotNull('short_description')->where('short_description', '!=', '');
                    });
            })
            ->count();

        $msg = "Rewrite GPT selesai: {$rewritten} deskripsi diperbarui"
            . ($failed > 0 ? ", {$failed} gagal (pakai teks asli)" : '')
            . ($remaining > 0 ? ". Sisa {$remaining} draft belum ditulis ulang." : '. Semua draft sudah selesai.');

        return redirect()->route('admin.events.index')->with('success', $msg);
    }

    private function generateSlug($name)
    {
        $baseSlug = Str::slug($name);
        $slug = $baseSlug;
        $counter = 1;
        while (Event::where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    /**
     * Download an external banner image, compress to WebP, save to BlogMedia & event gallery,
     * and replace hero_image_url with the local RuangLari URL.
     *
     * @return array{path: string, url: string, hero_image_url: string, gallery: array<int, string>}|null
     */
    private function downloadAndCompressBanner(Event $event, string $url): ?array
    {
        try {
            $response = Http::withoutVerifying()->timeout(15)->get($url);
            if (! $response->successful()) {
                return null;
            }

            $imageContent = $response->body();
            $manager = new ImageManager(new Driver);
            $image = $manager->read($imageContent);

            $filename = uniqid() . '_' . time() . '.webp';
            $folder = 'blog/media';
            $path = $folder . '/' . $filename;

            if ($image->width() > 1400) {
                $image->scale(width: 1400);
            }

            $webpImage = $image->toWebp(78);

            if (! Storage::disk('public')->exists($folder)) {
                Storage::disk('public')->makeDirectory($folder);
            }

            $fullPath = Storage::disk('public')->path($path);
            $webpImage->save($fullPath);

            $fileSize = Storage::disk('public')->size($path);

            \App\Models\BlogMedia::create([
                'user_id' => auth()->id() ?? 1,
                'filename' => $filename,
                'path' => $path,
                'disk' => 'public',
                'mime_type' => 'image/webp',
                'size' => $fileSize,
                'alt_text' => Str::limit((string) ($event->name ?: pathinfo($filename, PATHINFO_FILENAME)), 120, ''),
            ]);

            $gallery = $event->gallery ?? [];
            if (! is_array($gallery)) {
                $gallery = [];
            }
            if (! in_array($path, $gallery, true)) {
                $gallery[] = $path;
            }

            $publicUrl = asset('storage/' . $path);

            $event->update([
                'gallery' => $gallery,
                'hero_image_url' => $publicUrl,
            ]);

            return [
                'path' => $path,
                'url' => Storage::url($path),
                'hero_image_url' => $publicUrl,
                'gallery' => $gallery,
            ];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('downloadAndCompressBanner failed', [
                'event_id' => $event->id,
                'url' => $url,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function downloadBannerToGallery(Request $request, Event $event)
    {
        $request->validate([
            'url' => 'required|url',
        ]);

        $saved = $this->downloadAndCompressBanner($event, (string) $request->input('url'));
        if (! $saved) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengunduh atau memproses gambar dari URL yang diberikan.',
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Gambar berhasil diunduh, dikonversi ke WebP, menggantikan Banner Event, dan ditambahkan ke galeri & media library.',
            'path' => $saved['path'],
            'url' => $saved['url'],
            'hero_image_url' => $saved['hero_image_url'],
            'gallery' => $saved['gallery'],
        ]);
    }

    public function removeGalleryImage(Request $request, Event $event)
    {
        $request->validate([
            'path' => 'required|string',
        ]);

        $path = $request->input('path');
        $gallery = $event->gallery ?? [];
        if (!is_array($gallery)) {
            $gallery = [];
        }

        // Find and remove the path
        if (($key = array_search($path, $gallery)) !== false) {
            unset($gallery[$key]);
            // Re-index array
            $gallery = array_values($gallery);

            $event->update([
                'gallery' => $gallery,
            ]);

            // Delete the BlogMedia entry and the file
            $blogMedia = \App\Models\BlogMedia::where('path', $path)->first();
            if ($blogMedia) {
                if (Storage::disk($blogMedia->disk)->exists($blogMedia->path)) {
                    Storage::disk($blogMedia->disk)->delete($blogMedia->path);
                }
                $blogMedia->delete();
            } else {
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Gambar berhasil dihapus dari galeri dan media library.',
                'gallery' => $gallery,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Gambar tidak ditemukan di galeri.',
        ], 422);
    }

    private function parseOrCreateDistance(string $rawName): int
    {
        $name = trim($rawName);
        $slug = Str::slug($name);

        $existing = RaceDistance::where('slug', $slug)
            ->orWhere('name', 'like', $name)
            ->first();

        if ($existing) {
            return $existing->id;
        }

        $meters = 0;
        $cleanName = strtolower($name);
        if (preg_match('/^(\d+(?:\.\d+)?)\s*(?:k|km|kilometer|kilometers)$/', $cleanName, $matches)) {
            $meters = (int) (floatval($matches[1]) * 1000);
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*(?:m|meter|meters)$/', $cleanName, $matches)) {
            $meters = (int) floatval($matches[1]);
        } elseif (preg_match('/^(\d+(?:\.\d+)?)\s*(?:mil|mile|miles)$/', $cleanName, $matches)) {
            $meters = (int) (floatval($matches[1]) * 1609.34);
        } elseif ($cleanName === 'half marathon' || $cleanName === 'half-marathon' || $cleanName === '21k' || $cleanName === '21.1k') {
            $meters = 21097;
        } elseif ($cleanName === 'marathon' || $cleanName === 'full marathon' || $cleanName === 'full-marathon' || $cleanName === '42k' || $cleanName === '42.2k') {
            $meters = 42195;
        }

        $newDistance = RaceDistance::create([
            'name' => $name,
            'slug' => $slug,
            'distance_meter' => $meters,
        ]);

        return $newDistance->id;
    }

    private function normalizeRegistrationUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (preg_match('~^https?:?/{0,2}(.+)~i', $url, $matches)) {
            $url = $matches[1];
        }
        return 'https://' . ltrim($url, '/');
    }

    private function normalizeInstagramUrl(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }
        $url = trim($url);
        if ($url === '') {
            return null;
        }
        if (str_starts_with($url, '@')) {
            return 'https://instagram.com/' . ltrim($url, '@');
        }
        if (preg_match('~^(?:https?:?/{0,2})?(?:www\.)?instagram\.com/(.+)$~i', $url, $matches)) {
            return 'https://instagram.com/' . ltrim($matches[1], '/');
        }
        if (!preg_match('~^https?://~i', $url)) {
            if (str_contains($url, '.') || str_contains($url, '/')) {
                return 'https://' . $url;
            }
            return 'https://instagram.com/' . $url;
        }
        return $url;
    }
}
