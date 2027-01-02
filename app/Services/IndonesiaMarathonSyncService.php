<?php

namespace App\Services;

use App\Models\City;
use App\Models\Event;
use App\Models\RaceDistance;
use App\Models\RaceType;
use Carbon\Carbon;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class IndonesiaMarathonSyncService
{
    private const BASE_URL = 'https://dasbor.indonesiamarathon.com/api/v1/events';

    /** @var Collection<int, City>|null */
    private ?Collection $cities = null;

    /** @var Collection<int, RaceType>|null */
    private ?Collection $raceTypes = null;

    /** @var Collection<int, RaceDistance>|null */
    private ?Collection $raceDistances = null;

    /**
     * Fetch a single page preview of upcoming events from IndonesiaMarathon API.
     *
     * @return array{ok: bool, message?: string, items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function fetchPreview(int $page = 1, int $perPage = 30, int $year = 2027): array
    {
        $page = max(1, $page);
        $perPage = max(10, min(50, $perPage));
        $year = max(2025, min(2035, $year));

        try {
            $response = Http::timeout(20)
                ->acceptJson()
                ->withHeaders(['User-Agent' => 'RuangLariAdmin/1.0 (+https://ruanglari.com)'])
                ->get(self::BASE_URL, [
                    'page' => $page,
                    'per_page' => $perPage,
                    'year' => $year,
                    'status' => 'published',
                    'sort' => 'upcoming',
                    'order_by' => 'event_date',
                    'order' => 'asc',
                    'include' => 'categories',
                ]);
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Gagal menghubungi API IndonesiaMarathon: ' . $e->getMessage(),
                'items' => [],
                'meta' => [],
            ];
        }

        if (! $response->successful()) {
            return [
                'ok' => false,
                'message' => 'API IndonesiaMarathon merespons status HTTP ' . $response->status() . '.',
                'items' => [],
                'meta' => [],
            ];
        }

        $json = $response->json();
        $rows = is_array($json['data'] ?? null) ? $json['data'] : [];
        $pagination = is_array($json['meta']['pagination'] ?? null) ? $json['meta']['pagination'] : [];

        $this->loadLookups();
        $cutoff = now('Asia/Jakarta')->startOfDay();
        $skippedPast = 0;
        $items = [];

        foreach ($rows as $row) {
            if (! is_array($row) || empty($row['title']) || empty($row['event_date'])) {
                continue;
            }

            $startAt = $this->parseDate((string) $row['event_date']);
            if ($startAt && $startAt->copy()->startOfDay()->lt($cutoff)) {
                $skippedPast++;
                continue;
            }

            $rawSlug = trim((string) ($row['slug'] ?? ''));
            $title = trim((string) $row['title']);
            $existing = $this->findExistingEvent($rawSlug, $title, $startAt);
            $matchedCity = $this->matchCity((string) ($row['city'] ?? ''), (string) ($row['province'] ?? ''));
            $categories = is_array($row['categories'] ?? null) ? $row['categories'] : [];
            $distances = array_values(array_filter(array_map(
                static fn ($c) => is_array($c) ? trim((string) ($c['name'] ?? '')) : '',
                $categories
            )));

            $items[] = [
                'slug' => $rawSlug,
                'title' => $title,
                'image' => $this->cleanUrl($row['image'] ?? null),
                'event_date' => (string) ($row['event_date'] ?? ''),
                'event_date_label' => $startAt ? $startAt->format('d M Y') : (string) ($row['event_date'] ?? '-'),
                'event_end_date' => $row['event_end_date'] ?? null,
                'event_type' => (string) ($row['event_type'] ?? ''),
                'location_name' => trim((string) ($row['location_name'] ?? '')),
                'city' => trim((string) ($row['city'] ?? '')),
                'province' => trim((string) ($row['province'] ?? '')),
                'matched_city_name' => $matchedCity?->name,
                'is_virtual' => ! empty($row['is_virtual']),
                'distances' => $distances,
                'existing_id' => $existing?->id,
                'existing_kind' => $existing?->event_kind,
                'existing_status' => $existing?->status,
            ];
        }

        return [
            'ok' => true,
            'items' => $items,
            'meta' => [
                'page' => (int) ($pagination['current_page'] ?? $page),
                'per_page' => (int) ($pagination['per_page'] ?? $perPage),
                'total' => (int) ($pagination['total'] ?? count($rows)),
                'total_pages' => max(1, (int) ($pagination['last_page'] ?? 1)),
                'has_more' => ! empty($pagination['has_more_pages']),
                'year' => $year,
                'skipped_past' => $skippedPast,
            ],
        ];
    }

    /**
     * Sync upcoming events from IndonesiaMarathon API into RuangLari directory events.
     *
     * @param  array<int, string>|null  $selectedSlugs
     * @return array{ok: bool, message?: string, fetched: int, created: int, updated: int, skipped: int, skipped_past: int, failed: int, errors: array<int, string>}
     */
    public function sync(
        string $mode = 'page',
        int $page = 1,
        int $perPage = 30,
        int $year = 2027,
        string $status = 'draft',
        int $adminUserId = 1,
        ?array $selectedSlugs = null,
        bool $fetchDetail = true
    ): array {
        @set_time_limit(180);

        $status = in_array($status, ['draft', 'published'], true) ? $status : 'draft';
        $perPage = max(10, min(50, $perPage));
        $page = max(1, $page);
        $year = max(2025, min(2035, $year));
        $maxPages = $mode === 'all' ? 10 : 1;

        $this->loadLookups();
        $cutoff = now('Asia/Jakarta')->startOfDay();

        $selectedLookup = null;
        if (is_array($selectedSlugs) && count($selectedSlugs) > 0) {
            $selectedLookup = array_flip(array_map('strval', $selectedSlugs));
        }

        $stats = [
            'ok' => true,
            'fetched' => 0,
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
            'skipped_past' => 0,
            'failed' => 0,
            'errors' => [],
        ];

        $currentPage = $page;
        $pagesFetched = 0;

        while ($pagesFetched < $maxPages) {
            try {
                $response = Http::timeout(20)
                    ->acceptJson()
                    ->withHeaders(['User-Agent' => 'RuangLariAdmin/1.0 (+https://ruanglari.com)'])
                    ->get(self::BASE_URL, [
                        'page' => $currentPage,
                        'per_page' => $perPage,
                        'year' => $year,
                        'status' => 'published',
                        'sort' => 'upcoming',
                        'order_by' => 'event_date',
                        'order' => 'asc',
                        'include' => 'categories',
                    ]);
            } catch (\Throwable $e) {
                if ($pagesFetched === 0) {
                    return array_merge($stats, [
                        'ok' => false,
                        'message' => 'Gagal menghubungi API IndonesiaMarathon: ' . $e->getMessage(),
                    ]);
                }
                $stats['errors'][] = "Halaman {$currentPage}: " . $e->getMessage();
                break;
            }

            if (! $response->successful()) {
                if ($pagesFetched === 0) {
                    return array_merge($stats, [
                        'ok' => false,
                        'message' => 'API IndonesiaMarathon merespons status HTTP ' . $response->status() . '.',
                    ]);
                }
                break;
            }

            $json = $response->json();
            $rows = is_array($json['data'] ?? null) ? $json['data'] : [];
            $pagination = is_array($json['meta']['pagination'] ?? null) ? $json['meta']['pagination'] : [];

            if (empty($rows)) {
                break;
            }

            $candidates = [];
            foreach ($rows as $row) {
                if (! is_array($row) || empty($row['title']) || empty($row['event_date'])) {
                    $stats['skipped']++;
                    continue;
                }

                $slug = trim((string) ($row['slug'] ?? ''));
                if ($selectedLookup !== null && ! isset($selectedLookup[$slug])) {
                    continue;
                }

                $startAt = $this->parseDate((string) $row['event_date']);
                if (! $startAt) {
                    $stats['skipped']++;
                    continue;
                }

                if ($startAt->copy()->startOfDay()->lt($cutoff)) {
                    $stats['skipped_past']++;
                    continue;
                }

                $stats['fetched']++;
                $candidates[] = ['row' => $row, 'slug' => $slug, 'startAt' => $startAt];
            }

            // Parallel fetch detail endpoint for registration_url & full description
            $detailMap = [];
            if ($fetchDetail && ! empty($candidates)) {
                $slugsToFetch = [];
                foreach ($candidates as $c) {
                    if ($c['slug'] !== '') {
                        $slugsToFetch[] = $c['slug'];
                    }
                }
                foreach (array_chunk(array_unique($slugsToFetch), 10) as $chunk) {
                    try {
                        $responses = Http::pool(function ($pool) use ($chunk) {
                            foreach ($chunk as $slug) {
                                $pool->as($slug)
                                    ->timeout(10)
                                    ->acceptJson()
                                    ->withHeaders(['User-Agent' => 'RuangLariAdmin/1.0 (+https://ruanglari.com)'])
                                    ->get(self::BASE_URL . '/' . urlencode($slug));
                            }
                        });
                        foreach ($chunk as $slug) {
                            $res = $responses[$slug] ?? null;
                            if ($res instanceof Response && $res->successful()) {
                                $detail = $res->json('data');
                                if (is_array($detail)) {
                                    $detailMap[$slug] = $detail;
                                }
                            }
                        }
                    } catch (\Throwable $e) {
                        Log::warning('IndonesiaMarathon detail pool error: ' . $e->getMessage());
                    }
                }
            }

            foreach ($candidates as $c) {
                $row = $c['row'];
                $slug = $c['slug'];
                if ($slug !== '' && isset($detailMap[$slug])) {
                    $row = array_merge($row, array_filter($detailMap[$slug], static fn ($v) => $v !== null && $v !== ''));
                }

                try {
                    $result = $this->upsertRow($row, $c['startAt'], $status, $adminUserId);
                    $stats[$result]++;
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    $stats['errors'][] = trim((string) $row['title']) . ': ' . $e->getMessage();
                }
            }

            $pagesFetched++;
            $hasMore = ! empty($pagination['has_more_pages']);
            if ($mode !== 'all' || ! $hasMore) {
                break;
            }
            $currentPage++;
        }

        return $stats;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return 'created'|'updated'|'skipped'
     */
    private function upsertRow(array $row, Carbon $startAt, string $status, int $adminUserId): string
    {
        $title = trim((string) $row['title']);
        $rawSlug = trim((string) ($row['slug'] ?? ''));

        $endDate = ! empty($row['event_end_date']) ? $this->parseDate((string) $row['event_end_date']) : null;
        $endAt = $endDate ? $endDate->copy()->setTime(10, 0) : $startAt->copy()->addHours(5);

        $locationName = trim((string) ($row['location_name'] ?? ''));
        $cityName = trim((string) ($row['city'] ?? ''));
        $provinceName = trim((string) ($row['province'] ?? ''));
        $locationAddress = trim(implode(', ', array_filter([$locationName, $cityName, $provinceName])));

        $regUrl = $this->cleanUrl($row['registration_url'] ?? null);
        $heroImageUrl = $this->cleanUrl($row['image'] ?? null);
        $organizerName = trim((string) ($row['organizer_name'] ?? ''));
        $socialMedia = null;
        if (is_string($row['social_media'] ?? null)) {
            $socialMedia = $this->cleanUrl($row['social_media']);
        } elseif (is_array($row['social_media'] ?? null)) {
            foreach (['instagram', 'website', 'facebook', 'tiktok'] as $k) {
                $candidate = $this->cleanUrl($row['social_media'][$k] ?? null);
                if ($candidate) {
                    $socialMedia = $candidate;
                    break;
                }
            }
        }

        $rawDescription = trim((string) ($row['description'] ?? ''));
        $plainDescription = trim(strip_tags($rawDescription));
        $shortDescription = $plainDescription !== '' ? mb_substr($plainDescription, 0, 260) : null;
        $fullDescription = $plainDescription !== ''
            ? '<p>' . nl2br(e($plainDescription)) . '</p>'
            : null;

        $city = $this->matchCity($cityName, $provinceName);
        $categories = is_array($row['categories'] ?? null) ? $row['categories'] : [];
        $combinedText = trim(implode(' ', array_filter([
            $title,
            (string) ($row['event_type'] ?? ''),
            (string) ($row['course_surface'] ?? ''),
            $locationName,
            $plainDescription,
        ])));
        $raceType = $this->matchRaceType((string) ($row['event_type'] ?? ''), ! empty($row['is_virtual']), $combinedText);
        $distanceIds = $this->matchDistanceIds(
            $categories,
            $combinedText,
            $row['course_distance_km'] ?? null,
            ! empty($row['is_virtual'])
        );

        $existing = $this->findExistingEvent($rawSlug, $title, $startAt);

        if ($existing) {
            if ($existing->event_kind === 'managed') {
                return 'skipped';
            }

            $updates = [];
            if (empty($existing->external_registration_link) && $regUrl) {
                $updates['external_registration_link'] = $regUrl;
            }
            if (empty($existing->hero_image_url) && $heroImageUrl) {
                $updates['hero_image_url'] = $heroImageUrl;
            }
            if (empty($existing->city_id) && $city) {
                $updates['city_id'] = $city->id;
            }
            if (empty($existing->race_type_id) && $raceType) {
                $updates['race_type_id'] = $raceType->id;
            }
            if ((empty($existing->location_name) || $existing->location_name === 'TBA' || $existing->location_name === 'Lihat deskripsi') && $locationName !== '') {
                $updates['location_name'] = $locationName;
            }
            if (empty($existing->location_address) && $locationAddress !== '') {
                $updates['location_address'] = $locationAddress;
            }
            if (empty($existing->organizer_name) && $organizerName !== '') {
                $updates['organizer_name'] = $organizerName;
            }
            if (empty($existing->social_media_link) && $socialMedia) {
                $updates['social_media_link'] = $socialMedia;
            }

            $syncedDistances = false;
            if (! empty($distanceIds) && $existing->raceDistances()->count() === 0) {
                $existing->raceDistances()->syncWithoutDetaching($distanceIds);
                $syncedDistances = true;
            }

            if (! empty($updates)) {
                $existing->update($updates);
            }

            return (! empty($updates) || $syncedDistances) ? 'updated' : 'skipped';
        }

        $event = Event::create([
            'user_id' => $adminUserId,
            'name' => $title,
            'slug' => $this->uniqueSlug($rawSlug !== '' ? $rawSlug : $title),
            'start_at' => $startAt,
            'end_at' => $endAt,
            'location_name' => $locationName !== '' ? $locationName : ($cityName !== '' ? $cityName : 'TBA'),
            'location_address' => $locationAddress !== '' ? $locationAddress : null,
            'city_id' => $city?->id,
            'race_type_id' => $raceType?->id,
            'organizer_name' => $organizerName !== '' ? $organizerName : null,
            'external_registration_link' => $regUrl,
            'social_media_link' => $socialMedia,
            'hero_image_url' => $heroImageUrl,
            'short_description' => $shortDescription,
            'full_description' => $fullDescription,
            'status' => $status,
            'is_active' => $status === 'published',
            'event_kind' => 'directory',
        ]);

        if (! empty($distanceIds)) {
            $event->raceDistances()->syncWithoutDetaching($distanceIds);
        }

        return 'created';
    }

    private function findExistingEvent(string $rawSlug, string $title, ?Carbon $startAt): ?Event
    {
        if ($rawSlug !== '') {
            $bySlug = Event::where('slug', Str::slug($rawSlug))->first();
            if ($bySlug) {
                return $bySlug;
            }
        }

        if ($startAt) {
            return Event::whereRaw('LOWER(name) = ?', [Str::lower(trim($title))])
                ->whereDate('start_at', $startAt->toDateString())
                ->first();
        }

        return null;
    }

    private function uniqueSlug(string $source): string
    {
        $base = Str::slug($source) ?: ('event-' . Str::random(6));
        $slug = $base;
        $counter = 1;
        while (Event::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $counter;
            $counter++;
        }

        return $slug;
    }

    private function parseDate(string $value): ?Carbon
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        try {
            return Carbon::parse($value, 'Asia/Jakarta')->setTime(5, 0);
        } catch (\Throwable $e) {
            return null;
        }
    }

    private function cleanUrl(mixed $url): ?string
    {
        if (! is_string($url)) {
            return null;
        }
        $url = trim($url);
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        return $url;
    }

    private function loadLookups(): void
    {
        $this->cities ??= City::all(['id', 'name']);
        $this->raceTypes ??= RaceType::all(['id', 'name']);
        $this->raceDistances ??= RaceDistance::all(['id', 'name']);
    }

    private function matchCity(string $cityName, string $provinceName): ?City
    {
        $needles = array_filter([
            trim(str_ireplace(['Kabupaten ', 'Kota ', 'Kab. '], '', $cityName)),
            trim($cityName),
            trim($provinceName),
        ]);

        foreach ($needles as $needle) {
            if (mb_strlen($needle) < 3) {
                continue;
            }
            $lower = Str::lower($needle);
            $exact = $this->cities->first(fn (City $c) => Str::lower($c->name) === $lower);
            if ($exact) {
                return $exact;
            }
            $partial = $this->cities->first(fn (City $c) => str_contains(Str::lower($c->name), $lower));
            if ($partial) {
                return $partial;
            }
        }

        return null;
    }

    private function matchRaceType(string $eventType, bool $isVirtual, string $textContext = ''): ?RaceType
    {
        return self::detectRaceType($this->raceTypes, $eventType, $isVirtual, $textContext);
    }

    /**
     * @param  Collection<int, RaceType>  $raceTypes
     */
    public static function detectRaceType(Collection $raceTypes, string $eventType = '', bool $isVirtual = false, string $textContext = ''): ?RaceType
    {
        $type = Str::lower(trim($eventType));
        $haystack = Str::lower(trim($type . ' ' . $textContext));

        $keyword = match (true) {
            $isVirtual || str_contains($type, 'virtual') || preg_match('/\b(virtual\s+run|lari\s+di\s*mana\s*saja|anywhere|online\s+run)\b/i', $haystack) => 'virtual',
            str_contains($type, 'triathlon') || preg_match('/\b(triathlon|duathlon|aquathlon)\b/i', $haystack) => 'triathlon',
            str_contains($type, 'obstacle') || preg_match('/\b(obstacle|ocr|spartan)\b/i', $haystack) => 'obstacle',
            str_contains($type, 'ultra') || preg_match('/\b(ultra\s+marathon|ultra\s+trail|\b(?:50|60|70|80|100)\s*k\b|\b100\s*m\b)\b/i', $haystack) => 'ultra',
            str_contains($type, 'trail') || preg_match('/\b(trail\s+run|trail\s+running|skyrun|mountain\s+run|forest\s+run|lintas\s+alam|offroad|off-road|kaldera|caldera)\b/i', $haystack) => 'trail',
            str_contains($type, 'fun') || preg_match('/\b(fun\s+run|color\s+run|colour\s+run|family\s+run|kids\s+run|charity\s+fun)\b/i', $haystack) => 'fun',
            default => 'road',
        };

        return $raceTypes->first(fn (RaceType $rt) => str_contains(Str::lower($rt->name), $keyword))
            ?? $raceTypes->first(fn (RaceType $rt) => str_contains(Str::lower($rt->name), 'road'))
            ?? $raceTypes->first();
    }

    /**
     * @param  array<int, mixed>  $categories
     * @return array<int, int>
     */
    private function matchDistanceIds(array $categories, string $textContext = '', mixed $courseDistanceKm = null, bool $isVirtual = false): array
    {
        return self::detectDistanceIds($this->raceDistances, $categories, $textContext, $courseDistanceKm, $isVirtual);
    }

    /**
     * @param  Collection<int, RaceDistance>  $raceDistances
     * @param  array<int, mixed>  $categories
     * @return array<int, int>
     */
    public static function detectDistanceIds(
        Collection $raceDistances,
        array $categories = [],
        string $textContext = '',
        mixed $courseDistanceKm = null,
        bool $isVirtual = false
    ): array {
        $tokens = [];

        foreach ($categories as $cat) {
            $name = is_array($cat) ? trim((string) ($cat['name'] ?? '')) : trim((string) $cat);
            if ($name !== '') {
                $tokens[] = $name;
            }
        }

        if (is_numeric($courseDistanceKm) && (float) $courseDistanceKm > 0) {
            $tokens[] = (string) round((float) $courseDistanceKm) . 'K';
        }

        $haystack = Str::lower(implode(' ', $tokens) . ' ' . $textContext);
        $ids = [];

        $addByMatch = static function (callable $predicate) use ($raceDistances, &$ids): void {
            $found = $raceDistances->first($predicate);
            if ($found) {
                $ids[] = $found->id;
            }
        };

        if (preg_match('/\b(kids?\s*(dash|run|fun)|anak|400\s*m|800\s*m)\b/i', $haystack)) {
            $addByMatch(fn (RaceDistance $d) => str_contains(Str::lower($d->name), 'kids'));
        }
        if (preg_match('/(?<![\d.,])(3\s*k|3\.?0?\s*km|family\s+run|2\.?5\s*k)\b/i', $haystack)) {
            $addByMatch(fn (RaceDistance $d) => str_contains(Str::lower($d->name), '3k') || str_contains(Str::lower($d->name), 'family'));
        }
        if (preg_match('/(?<![\d.,])(5\s*k|5\.?0?\s*km)\b/i', $haystack)) {
            $addByMatch(fn (RaceDistance $d) => Str::lower($d->name) === '5k' || preg_match('/\b5k\b/i', $d->name));
        }
        if (preg_match('/(?<![\d.,])(7(\.?[0-9])?\s*k|7(\.?[0-9])?\s*km|8\s*k)\b/i', $haystack)) {
            $addByMatch(fn (RaceDistance $d) => Str::lower($d->name) === '7k' || preg_match('/\b7k\b/i', $d->name));
        }
        if (preg_match('/(?<![\d.,])(10\s*k|10\.?0?\s*km)\b/i', $haystack)) {
            $addByMatch(fn (RaceDistance $d) => Str::lower($d->name) === '10k' || preg_match('/\b10k\b/i', $d->name));
        }
        if (preg_match('/(?<![\d.,])(21(\.?1)?\s*k|21(\.?1)?\s*km|half\s*marathon|\bhm\b)\b/i', $haystack)) {
            $addByMatch(fn (RaceDistance $d) => str_contains(Str::lower($d->name), 'half') || str_contains(Str::lower($d->name), '21k'));
        }
        if (preg_match('/(?<![\d.,])(42(\.?2)?\s*k|42(\.?2)?\s*km|full\s*marathon|\bfm\b)\b/i', $haystack)
            || (preg_match('/\bmarathon\b/i', $haystack) && ! preg_match('/\b(half\s*marathon|ultra\s*marathon|marathon\s+20\d{2}\b)/i', $haystack))) {
            $addByMatch(fn (RaceDistance $d) => (str_contains(Str::lower($d->name), 'marathon') && ! str_contains(Str::lower($d->name), 'half') && ! str_contains(Str::lower($d->name), 'ultra')) || str_contains(Str::lower($d->name), '42k'));
        }
        if (preg_match('/(?<![\d.,])(50\s*k|50\s*km|ultra\s*50)\b/i', $haystack)) {
            $addByMatch(fn (RaceDistance $d) => str_contains(Str::lower($d->name), '50k'));
        }
        if (preg_match('/(?<![\d.,])(100\s*k|100\s*km|ultra\s*100)\b/i', $haystack)) {
            $addByMatch(fn (RaceDistance $d) => str_contains(Str::lower($d->name), '100k'));
        }
        if ($isVirtual || preg_match('/\bvirtual\s+run\b/i', $haystack)) {
            $addByMatch(fn (RaceDistance $d) => str_contains(Str::lower($d->name), 'virtual'));
        }

        return array_values(array_unique($ids));
    }
}
