<?php

namespace App\Services;

use App\Models\City;
use App\Models\Event;
use App\Models\RaceDistance;
use App\Models\RaceType;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SchedulesRunSyncService
{
    private const BASE_URL = 'https://api.schedules.run/v1/schedules';

    private const TIMEZONE = 'Asia/Jakarta';

    /** @var Collection<int, City>|null */
    private ?Collection $cities = null;

    /** @var Collection<int, RaceType>|null */
    private ?Collection $raceTypes = null;

    /** @var Collection<int, RaceDistance>|null */
    private ?Collection $raceDistances = null;

    /**
     * Fetch one page from Schedules.run and annotate each item with local duplicate status.
     *
     * @return array{ok: bool, message?: string, items: array<int, array<string, mixed>>, meta: array<string, mixed>}
     */
    public function fetchPreview(int $page = 1, int $perPage = 50): array
    {
        $page = max(1, $page);
        $perPage = max(10, min(50, $perPage));

        try {
            $response = Http::timeout(15)
                ->acceptJson()
                ->withHeaders(['User-Agent' => 'RuangLariAdmin/1.0 (+https://ruanglari.com)'])
                ->get(self::BASE_URL, [
                    'page' => $page,
                    'per_page' => $perPage,
                ]);
        } catch (\Throwable $e) {
            Log::warning('Schedules.run preview request failed', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'message' => 'Gagal terhubung ke API Schedules.run: ' . $e->getMessage(),
                'items' => [],
                'meta' => ['page' => $page, 'per_page' => $perPage, 'total' => 0, 'total_pages' => 1, 'has_more' => false],
            ];
        }

        if (! $response->successful()) {
            return [
                'ok' => false,
                'message' => 'API Schedules.run merespons status HTTP ' . $response->status() . '.',
                'items' => [],
                'meta' => ['page' => $page, 'per_page' => $perPage, 'total' => 0, 'total_pages' => 1, 'has_more' => false],
            ];
        }

        $payload = $response->json();
        $rows = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [
            'page' => $page,
            'per_page' => $perPage,
            'total' => count($rows),
            'total_pages' => 1,
            'has_more' => false,
        ];

        $this->loadLookups();

        $items = [];
        $cutoff = now('Asia/Jakarta')->startOfDay();
        $skippedPast = 0;
        foreach ($rows as $row) {
            if (! is_array($row) || empty($row['title']) || empty($row['started_at'])) {
                continue;
            }
            $startAt = $this->parseDateTime($row['started_at'] ?? null);
            if ($startAt && $startAt->copy()->startOfDay()->lt($cutoff)) {
                $skippedPast++;
                continue;
            }
            $existing = $this->findExistingEvent((string) ($row['slug'] ?? ''), (string) $row['title'], $startAt);
            $matchedCity = $this->matchCity((string) ($row['city'] ?? ''), (string) ($row['region'] ?? ''));

            $items[] = [
                'slug' => (string) ($row['slug'] ?? ''),
                'title' => trim((string) $row['title']),
                'url' => $this->cleanUrl($row['url'] ?? null),
                'registration_url' => $this->cleanUrl($row['registration_url'] ?? null),
                'badge' => (string) ($row['badge'] ?? 'unverified'),
                'started_at' => (string) ($row['started_at'] ?? ''),
                'start_at_local' => $startAt ? $startAt->format('d M Y H:i') . ' WIB' : ($row['local_started_at'] ?? '-'),
                'date_local' => $startAt ? $startAt->toDateString() : '',
                'local_started_at' => (string) ($row['local_started_at'] ?? ''),
                'finished_at' => $row['finished_at'] ?? null,
                'is_virtual' => ! empty($row['is_virtual']),
                'venue' => $this->cleanVenue($row['venue'] ?? null),
                'city' => trim((string) ($row['city'] ?? '')),
                'region' => trim((string) ($row['region'] ?? '')),
                'matched_city_name' => $matchedCity?->name,
                'types' => is_array($row['types'] ?? null) ? array_values($row['types']) : [],
                'distances' => is_array($row['distances'] ?? null) ? array_values($row['distances']) : [],
                'existing_id' => $existing?->id,
                'existing_kind' => $existing?->event_kind,
                'existing_status' => $existing?->status,
            ];
        }

        $meta['skipped_past'] = $skippedPast;

        return [
            'ok' => true,
            'items' => $items,
            'meta' => $meta,
        ];
    }

    /**
     * Sync events from Schedules.run into RuangLari directory events.
     *
     * @param  array<int, string>|null  $selectedSlugs  If provided, sync only these slugs from the selected page.
     * @return array{ok: bool, message?: string, fetched: int, created: int, updated: int, skipped: int, skipped_past: int, failed: int, errors: array<int, string>}
     */
    public function sync(
        string $mode = 'page',
        int $page = 1,
        int $perPage = 50,
        string $status = 'draft',
        int $adminUserId = 1,
        ?array $selectedSlugs = null,
        bool $fetchDetail = false
    ): array {
        $status = in_array($status, ['draft', 'published'], true) ? $status : 'draft';
        $perPage = max(10, min(50, $perPage));
        $page = max(1, $page);
        $maxPages = $mode === 'all' ? 10 : 1;

        $this->loadLookups();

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
                    ]);
            } catch (\Throwable $e) {
                if ($pagesFetched === 0) {
                    return array_merge($stats, [
                        'ok' => false,
                        'message' => 'Gagal menghubungi API Schedules.run: ' . $e->getMessage(),
                    ]);
                }
                $stats['errors'][] = "Halaman {$currentPage}: " . $e->getMessage();
                break;
            }

            if (! $response->successful()) {
                if ($pagesFetched === 0) {
                    return array_merge($stats, [
                        'ok' => false,
                        'message' => 'API Schedules.run merespons HTTP ' . $response->status() . '.',
                    ]);
                }
                $stats['errors'][] = "Halaman {$currentPage}: HTTP " . $response->status();
                break;
            }

            $payload = $response->json();
            $rows = is_array($payload['data'] ?? null) ? $payload['data'] : [];
            $meta = is_array($payload['meta'] ?? null) ? $payload['meta'] : [];

            if (empty($rows)) {
                break;
            }

            foreach ($rows as $row) {
                if (! is_array($row) || empty($row['title']) || empty($row['started_at'])) {
                    $stats['skipped']++;
                    continue;
                }

                $slug = (string) ($row['slug'] ?? '');
                if ($selectedLookup !== null && ! isset($selectedLookup[$slug])) {
                    continue;
                }

                $stats['fetched']++;

                try {
                    if ($fetchDetail && $slug !== '') {
                        $detail = $this->fetchDetail($slug);
                        if ($detail) {
                            $row = array_merge($row, array_filter($detail, static fn ($v) => $v !== null && $v !== ''));
                        }
                    }

                    $result = $this->upsertRow($row, $status, $adminUserId);
                    $stats[$result]++;
                } catch (\Throwable $e) {
                    $stats['failed']++;
                    $stats['errors'][] = trim((string) $row['title']) . ': ' . $e->getMessage();
                }
            }

            $pagesFetched++;
            $hasMore = ! empty($meta['has_more']);
            if ($mode !== 'all' || ! $hasMore) {
                break;
            }
            $currentPage++;
        }

        return $stats;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function fetchDetail(string $slug): ?array
    {
        try {
            $res = Http::timeout(10)
                ->acceptJson()
                ->withHeaders(['User-Agent' => 'RuangLariAdmin/1.0 (+https://ruanglari.com)'])
                ->get(self::BASE_URL . '/' . urlencode($slug));

            if ($res->successful() && is_array($res->json())) {
                return $res->json();
            }
        } catch (\Throwable $e) {
            Log::warning('Schedules.run detail fetch failed', ['slug' => $slug, 'error' => $e->getMessage()]);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $row
     * @return 'created'|'updated'|'skipped'|'skipped_past'
     */
    private function upsertRow(array $row, string $status, int $adminUserId): string
    {
        $title = trim((string) $row['title']);
        $rawSlug = trim((string) ($row['slug'] ?? ''));
        $startAt = $this->parseDateTime($row['started_at'] ?? null);
        if (! $startAt || $title === '') {
            return 'skipped';
        }
        if ($startAt->copy()->startOfDay()->lt(now('Asia/Jakarta')->startOfDay())) {
            return 'skipped_past';
        }

        $endAt = $this->parseDateTime($row['finished_at'] ?? null) ?? $startAt->copy()->addHours(4);
        $regUrl = $this->cleanUrl($row['registration_url'] ?? null);
        $venue = $this->cleanVenue($row['venue'] ?? null);
        $cityName = trim((string) ($row['city'] ?? ''));
        $regionName = trim((string) ($row['region'] ?? ''));
        $locationAddress = trim(implode(', ', array_filter([$venue, $cityName, $regionName])));
        $city = $this->matchCity($cityName, $regionName);
        $raceType = $this->matchRaceType(is_array($row['types'] ?? null) ? $row['types'] : []);
        $distanceIds = $this->matchDistanceIds(is_array($row['distances'] ?? null) ? $row['distances'] : []);

        $existing = $this->findExistingEvent($rawSlug, $title, $startAt);

        if ($existing) {
            // Never modify managed EO ticketing events
            if ($existing->event_kind === 'managed') {
                return 'skipped';
            }

            $updates = [];
            if (empty($existing->external_registration_link) && $regUrl) {
                $updates['external_registration_link'] = $regUrl;
            }
            if (empty($existing->city_id) && $city) {
                $updates['city_id'] = $city->id;
            }
            if (empty($existing->race_type_id) && $raceType) {
                $updates['race_type_id'] = $raceType->id;
            }
            if ((empty($existing->location_name) || $existing->location_name === 'TBA') && $venue) {
                $updates['location_name'] = $venue;
            }
            if (empty($existing->location_address) && $locationAddress !== '') {
                $updates['location_address'] = $locationAddress;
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

        $distanceList = is_array($row['distances'] ?? null) ? implode(', ', array_filter($row['distances'])) : '';
        $typeList = is_array($row['types'] ?? null) ? implode(', ', array_filter($row['types'])) : '';
        $summaryParts = array_filter([
            $typeList !== '' ? $typeList : null,
            $distanceList !== '' ? 'Kategori ' . $distanceList : null,
            $cityName !== '' ? $cityName : null,
            ! empty($row['is_virtual']) ? 'Virtual Run' : null,
        ]);

        $description = trim((string) ($row['description'] ?? ''));
        $shortDescription = $description !== ''
            ? Str::limit(strip_tags($description), 220)
            : (! empty($summaryParts) ? implode(' · ', $summaryParts) : $title);

        $event = Event::create([
            'user_id' => $adminUserId,
            'name' => $title,
            'slug' => $this->uniqueSlug($rawSlug !== '' ? $rawSlug : $title),
            'start_at' => $startAt,
            'end_at' => $endAt,
            'city_id' => $city?->id,
            'race_type_id' => $raceType?->id,
            'location_name' => $venue ?: ($cityName !== '' ? $cityName : 'TBA'),
            'location_address' => $locationAddress !== '' ? $locationAddress : null,
            'external_registration_link' => $regUrl,
            'short_description' => $shortDescription,
            'full_description' => $description !== '' ? $description : null,
            'event_kind' => 'directory',
            'status' => $status,
            'is_active' => true,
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

        if ($startAt && $title !== '') {
            $byNameDate = Event::whereRaw('LOWER(name) = ?', [Str::lower(trim($title))])
                ->whereDate('start_at', $startAt->toDateString())
                ->first();
            if ($byNameDate) {
                return $byNameDate;
            }
        }

        return null;
    }

    private function parseDateTime(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }
        try {
            $parsed = Carbon::parse(trim($value))->setTimezone(self::TIMEZONE);
            if ($parsed->format('H:i') === '00:00') {
                $parsed->setTime(5, 0);
            }
            return $parsed;
        } catch (\Throwable) {
            return null;
        }
    }

    private function cleanUrl(mixed $url): ?string
    {
        $url = is_string($url) ? trim($url) : '';
        if ($url === '') {
            return null;
        }
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return null;
        }

        return filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }

    private function cleanVenue(mixed $venue): ?string
    {
        $venue = is_string($venue) ? trim($venue) : '';
        if ($venue === '' || strtoupper($venue) === 'TBA') {
            return null;
        }

        return $venue;
    }

    private function uniqueSlug(string $source): string
    {
        $base = Str::slug($source);
        if ($base === '') {
            $base = 'event-' . Str::lower(Str::random(6));
        }
        $slug = $base;
        $i = 1;
        while (Event::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i;
            $i++;
        }

        return $slug;
    }

    private function loadLookups(): void
    {
        if ($this->cities === null) {
            $this->cities = City::all(['id', 'name']);
        }
        if ($this->raceTypes === null) {
            $this->raceTypes = RaceType::all(['id', 'name']);
        }
        if ($this->raceDistances === null) {
            $this->raceDistances = RaceDistance::all(['id', 'name', 'slug']);
        }
    }

    private function matchCity(string $cityName, string $regionName): ?City
    {
        $normalize = static function (string $val): string {
            $val = preg_replace('/\s+/', ' ', trim($val));
            $val = preg_replace('/^(kota|kabupaten|kab\.?|daerah istimewa)\s+/i', '', (string) $val);

            return Str::lower(trim((string) $val));
        };

        $candidates = array_filter([
            $normalize($cityName),
            $cityName === '' ? $normalize($regionName) : '',
        ]);

        foreach ($candidates as $needle) {
            if ($needle === '') {
                continue;
            }
            $exact = $this->cities->first(fn (City $c) => $normalize($c->name) === $needle);
            if ($exact) {
                return $exact;
            }
            $contains = $this->cities->first(function (City $c) use ($needle, $normalize) {
                $cn = $normalize($c->name);

                return mb_strlen($cn) >= 4 && mb_strlen($needle) >= 4 && (str_contains($cn, $needle) || str_contains($needle, $cn));
            });
            if ($contains) {
                return $contains;
            }
        }

        return null;
    }

    /**
     * @param  array<int, mixed>  $types
     */
    private function matchRaceType(array $types): ?RaceType
    {
        foreach ($types as $raw) {
            $needle = Str::lower(trim((string) $raw));
            if ($needle === '') {
                continue;
            }
            $found = $this->raceTypes->first(fn (RaceType $t) => Str::lower(trim($t->name)) === $needle)
                ?: $this->raceTypes->first(fn (RaceType $t) => str_contains(Str::lower($t->name), $needle) || str_contains($needle, Str::lower($t->name)));
            if ($found) {
                return $found;
            }
        }

        return null;
    }

    /**
     * @param  array<int, mixed>  $distances
     * @return array<int, int>
     */
    private function matchDistanceIds(array $distances): array
    {
        $ids = [];
        foreach ($distances as $raw) {
            $dStr = trim((string) $raw);
            if ($dStr === '') {
                continue;
            }
            $dSlug = Str::slug($dStr);
            $dCompact = preg_replace('/\s+/', '', Str::lower($dStr));

            $found = $this->raceDistances->first(function (RaceDistance $rd) use ($dSlug, $dCompact, $dStr) {
                $rdCompact = preg_replace('/\s+/', '', Str::lower($rd->name));

                return Str::lower($rd->name) === Str::lower($dStr)
                    || $rd->slug === $dSlug
                    || $rdCompact === $dCompact
                    || ($dCompact === '21k' && in_array($rdCompact, ['21k', '21.1k', 'halfmarathon', 'hm'], true))
                    || ($dCompact === '42k' && in_array($rdCompact, ['42k', '42.2k', 'fullmarathon', 'marathon', 'fm'], true));
            });

            if ($found) {
                $ids[] = (int) $found->id;
            }
        }

        return array_values(array_unique($ids));
    }
}
