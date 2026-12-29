<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventSubmission;
use App\Models\MasterGpx;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class SubmissionAutoModerationService
{
    public const MIN_CONFIDENCE = 0.75;

    public const GPX_MIN_KM = 0.5;

    public const GPX_MAX_KM = 350.0;

    public const SUSPICIOUS_URL_PATTERNS = [
        '#^https?://\d{1,3}(\.\d{1,3}){3}([:/]|$)#i',
        '#\b(bit\.ly|tinyurl\.com|s\.id|t\.ly|shorturl\.at|cutt\.ly|rb\.gy)/#i',
        '#\.(xyz|top|click|buzz|loan|work|gq|ml|tk|cf)(/|$|\?)#i',
    ];

    public function __construct(
        protected RunLinkModerationService $baseModeration
    ) {}

    /**
     * Evaluate a public running event submission for anti-duplicate, anti-scam regex, and gpt-6-luna check.
     *
     * @param  array<string, mixed>  $data
     * @return array{auto_approve:bool,layer:string,reason:string,duplicate_of:?string,regex_hits:list<string>,ai:array<string,mixed>}
     */
    public function evaluateEventSubmission(array $data): array
    {
        $eventName = trim((string) ($data['event_name'] ?? ''));
        $eventDate = $data['event_date'] ?? null;
        $locationName = trim((string) ($data['location_name'] ?? ''));
        $cityId = isset($data['city_id']) ? (int) $data['city_id'] : null;
        $cityText = trim((string) ($data['city_text'] ?? ''));
        $regLink = trim((string) ($data['registration_link'] ?? ''));
        $socialLink = trim((string) ($data['social_media_link'] ?? ''));
        $organizer = trim((string) ($data['organizer_name'] ?? ''));
        $notes = trim((string) ($data['notes'] ?? ''));

        // 1. Date sanity check (past events go to manual review)
        if (! $eventDate || Carbon::parse($eventDate)->endOfDay()->lt(now()->startOfDay())) {
            return [
                'auto_approve' => false,
                'layer' => 'date_past',
                'reason' => 'Tanggal event sudah lewat, perlu peninjauan manual admin.',
                'duplicate_of' => null,
                'regex_hits' => [],
                'ai' => [],
            ];
        }

        // 2. Anti-duplicate against existing published/draft Events & pending/approved Submissions
        $dup = $this->findDuplicateEvent($eventName, (string) $eventDate, $cityId, $cityText, $regLink);
        if ($dup !== null) {
            return [
                'auto_approve' => false,
                'layer' => 'duplicate',
                'reason' => 'Terindikasi duplikat dengan '.$dup.'.',
                'duplicate_of' => $dup,
                'regex_hits' => [],
                'ai' => [],
            ];
        }

        // 3. Layer 1: Negative word regex + suspicious URL detection
        $combined = implode("\n", array_filter([$eventName, $locationName, $organizer, $regLink, $socialLink, $notes]));
        $hits = $this->baseModeration->checkNegativeRegex($combined);
        if ($hits !== []) {
            return [
                'auto_approve' => false,
                'layer' => 'regex',
                'reason' => 'Terdeteksi kata/pola negatif: '.implode(', ', array_slice($hits, 0, 5)).'.',
                'duplicate_of' => null,
                'regex_hits' => $hits,
                'ai' => [],
            ];
        }

        foreach (array_filter([$regLink, $socialLink]) as $url) {
            foreach (self::SUSPICIOUS_URL_PATTERNS as $pat) {
                if (preg_match($pat, $url) === 1) {
                    return [
                        'auto_approve' => false,
                        'layer' => 'suspicious_url',
                        'reason' => 'Tautan pendaftaran/sosmed memakai shortlink atau domain berisiko ('.$url.').',
                        'duplicate_of' => null,
                        'regex_hits' => [],
                        'ai' => [],
                    ];
                }
            }
        }

        // 4. Layer 2: OpenAI gpt-6-luna scam & running-event legitimacy verification
        $prompt = "Evaluasi apakah pengajuan EVENT LARI di Indonesia ini ASLI/WAJAR, AMAN (bukan scam, penipuan, judi, giveaway palsu, phishing, spam, atau teks acak), dan relevan dengan olahraga lari.\n"
            ."Jawab HANYA JSON valid:\n"
            .'{"is_legitimate_running": boolean, "is_safe": boolean, "confidence": number (0..1), "reason": "alasan singkat Bahasa Indonesia maksimal 18 kata"}';
        $payloadText = "Nama Event: {$eventName}\nTanggal: {$eventDate}\nLokasi: {$locationName}\nKota: ".($cityText ?: '-')
            ."\nPenyelenggara: ".($organizer ?: '-')."\nLink Daftar: ".($regLink ?: '-')."\nSosmed: ".($socialLink ?: '-')
            ."\nCatatan: ".mb_substr($notes, 0, 500);

        $ai = $this->callAiModerator($prompt, $payloadText, 'is_legitimate_running');
        if (! ($ai['checked'] ?? false)) {
            return [
                'auto_approve' => false,
                'layer' => 'ai_unavailable',
                'reason' => 'Verifikasi AI tidak tersedia ('.($ai['error'] ?? 'skip').'), menunggu review admin.',
                'duplicate_of' => null,
                'regex_hits' => [],
                'ai' => $ai,
            ];
        }

        if (! ($ai['is_safe'] ?? false) || ! ($ai['is_legitimate_running'] ?? false) || (float) ($ai['confidence'] ?? 0) < self::MIN_CONFIDENCE) {
            return [
                'auto_approve' => false,
                'layer' => 'ai_flagged',
                'reason' => 'Ditahan untuk review admin: '.($ai['reason'] ?: 'keyakinan AI rendah atau perlu verifikasi manual.'),
                'duplicate_of' => null,
                'regex_hits' => [],
                'ai' => $ai,
            ];
        }

        return [
            'auto_approve' => true,
            'layer' => 'auto_approved',
            'reason' => 'Lolos cek duplikat, regex negatif, & AI ('.number_format((float) $ai['confidence'] * 100, 0).'%): '.($ai['reason'] ?: 'event lari valid.'),
            'duplicate_of' => null,
            'regex_hits' => [],
            'ai' => $ai,
        ];
    }

    /**
     * Evaluate a public GPX route submission for anti-duplicate (geospatial + title), sanity bounds, regex, and gpt-6-luna check.
     *
     * @param  array<string, mixed>  $data
     * @return array{auto_approve:bool,layer:string,reason:string,duplicate_of:?string,regex_hits:list<string>,ai:array<string,mixed>}
     */
    public function evaluateGpxSubmission(array $data): array
    {
        $title = trim((string) ($data['title'] ?? ''));
        $city = trim((string) ($data['city'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $notes = trim((string) ($data['notes'] ?? ''));
        $distanceKm = (float) ($data['distance_km'] ?? 0);
        $gainM = (float) ($data['elevation_gain_m'] ?? 0);
        $startLat = isset($data['start_latitude']) && is_numeric($data['start_latitude']) ? (float) $data['start_latitude'] : null;
        $startLng = isset($data['start_longitude']) && is_numeric($data['start_longitude']) ? (float) $data['start_longitude'] : null;

        // 1. Distance sanity check (blocks accidental micro-tracks or non-running vehicle tracks)
        if ($distanceKm < self::GPX_MIN_KM || $distanceKm > self::GPX_MAX_KM) {
            return [
                'auto_approve' => false,
                'layer' => 'distance_bounds',
                'reason' => 'Jarak rute ('.number_format($distanceKm, 2).' km) di luar rentang wajar lari ('.self::GPX_MIN_KM.'–'.self::GPX_MAX_KM.' km).',
                'duplicate_of' => null,
                'regex_hits' => [],
                'ai' => [],
            ];
        }

        // 2. Anti-duplicate check (geospatial start point + distance OR normalized title + city)
        $dup = $this->findDuplicateGpx($title, $city, $distanceKm, $startLat, $startLng);
        if ($dup !== null) {
            return [
                'auto_approve' => false,
                'layer' => 'duplicate',
                'reason' => 'Terindikasi duplikat dengan rute: '.$dup.'.',
                'duplicate_of' => $dup,
                'regex_hits' => [],
                'ai' => [],
            ];
        }

        // 3. Layer 1: Negative word regex
        $combined = implode("\n", array_filter([$title, $city, $description, $notes]));
        $hits = $this->baseModeration->checkNegativeRegex($combined);
        if ($hits !== []) {
            return [
                'auto_approve' => false,
                'layer' => 'regex',
                'reason' => 'Terdeteksi kata/pola negatif: '.implode(', ', array_slice($hits, 0, 5)).'.',
                'duplicate_of' => null,
                'regex_hits' => $hits,
                'ai' => [],
            ];
        }

        // 4. Layer 2: OpenAI gpt-6-luna quality & safety check
        $prompt = "Evaluasi apakah kontribusi RUTE GPX LARI ini wajar, informatif, AMAN (bukan spam, iklan judi/scam, tautan berbahaya, teks asal-asalan seperti 'asdf'/'test 123', atau promosi non-lari).\n"
            ."Jawab HANYA JSON valid:\n"
            .'{"is_legitimate_running": boolean, "is_safe": boolean, "confidence": number (0..1), "reason": "alasan singkat Bahasa Indonesia maksimal 18 kata"}';
        $payloadText = "Judul Rute: {$title}\nKota: {$city}\nJarak: ".number_format($distanceKm, 2)." km\nElevasi Gain: ".round($gainM)." m"
            ."\nDeskripsi: ".mb_substr($description, 0, 500)."\nCatatan: ".mb_substr($notes, 0, 300);

        $ai = $this->callAiModerator($prompt, $payloadText, 'is_legitimate_running');
        if (! ($ai['checked'] ?? false)) {
            return [
                'auto_approve' => false,
                'layer' => 'ai_unavailable',
                'reason' => 'Verifikasi AI tidak tersedia ('.($ai['error'] ?? 'skip').'), menunggu review admin.',
                'duplicate_of' => null,
                'regex_hits' => [],
                'ai' => $ai,
            ];
        }

        if (! ($ai['is_safe'] ?? false) || ! ($ai['is_legitimate_running'] ?? false) || (float) ($ai['confidence'] ?? 0) < self::MIN_CONFIDENCE) {
            return [
                'auto_approve' => false,
                'layer' => 'ai_flagged',
                'reason' => 'Ditahan untuk review admin: '.($ai['reason'] ?: 'perlu pengecekan manual admin.'),
                'duplicate_of' => null,
                'regex_hits' => [],
                'ai' => $ai,
            ];
        }

        return [
            'auto_approve' => true,
            'layer' => 'auto_approved',
            'reason' => 'Lolos cek duplikat, jarak wajar, regex negatif, & AI ('.number_format((float) $ai['confidence'] * 100, 0).'%).',
            'duplicate_of' => null,
            'regex_hits' => [],
            'ai' => $ai,
        ];
    }

    protected function findDuplicateEvent(string $eventName, string $eventDate, ?int $cityId, string $cityText, string $regLink): ?string
    {
        $normTitle = Str::slug($eventName);
        if ($normTitle === '') {
            return null;
        }

        $date = Carbon::parse($eventDate);
        $minDate = $date->copy()->subDays(2)->toDateString();
        $maxDate = $date->copy()->addDays(2)->toDateString();
        $cleanLink = $this->normalizeUrlForCompare($regLink);

        // Check existing Events
        $existingEvents = Event::query()
            ->whereBetween('start_at', [$minDate.' 00:00:00', $maxDate.' 23:59:59'])
            ->get(['id', 'name', 'slug', 'city_id', 'external_registration_link']);

        foreach ($existingEvents as $ev) {
            if ($cleanLink !== '' && $this->normalizeUrlForCompare((string) $ev->external_registration_link) === $cleanLink) {
                return 'Event "'.$ev->name.'" (#'.$ev->id.', tautan pendaftaran sama)';
            }
            $evSlug = Str::slug((string) $ev->name);
            if ($evSlug === $normTitle) {
                return 'Event "'.$ev->name.'" (#'.$ev->id.', nama & tanggal sama)';
            }
            $pct = 0.0;
            similar_text(strtolower($eventName), strtolower((string) $ev->name), $pct);
            if ($pct >= 82.0 && (! $cityId || ! $ev->city_id || (int) $ev->city_id === $cityId)) {
                return 'Event "'.$ev->name.'" (#'.$ev->id.', kemiripan '.round($pct).'%)';
            }
        }

        // Check existing pending/approved EventSubmissions
        $existingSubs = EventSubmission::query()
            ->whereIn('status', ['pending', 'approved'])
            ->whereBetween('event_date', [$minDate, $maxDate])
            ->get(['id', 'event_name', 'city_id', 'city_text', 'registration_link']);

        foreach ($existingSubs as $sub) {
            if ($cleanLink !== '' && $this->normalizeUrlForCompare((string) $sub->registration_link) === $cleanLink) {
                return 'Pengajuan "'.$sub->event_name.'" (#'.$sub->id.', tautan sama)';
            }
            if (Str::slug((string) $sub->event_name) === $normTitle) {
                return 'Pengajuan "'.$sub->event_name.'" (#'.$sub->id.', nama & tanggal sama)';
            }
            $pct = 0.0;
            similar_text(strtolower($eventName), strtolower((string) $sub->event_name), $pct);
            $sameCity = (! $cityId && $cityText === '')
                || ($cityId && (int) $sub->city_id === $cityId)
                || ($cityText !== '' && strtolower($cityText) === strtolower((string) $sub->city_text));
            if ($pct >= 82.0 && $sameCity) {
                return 'Pengajuan "'.$sub->event_name.'" (#'.$sub->id.', kemiripan '.round($pct).'%)';
            }
        }

        return null;
    }

    protected function findDuplicateGpx(string $title, string $city, float $distanceKm, ?float $startLat, ?float $startLng): ?string
    {
        $normTitle = Str::slug($title);
        $normCity = strtolower(trim($city));

        $candidates = MasterGpx::query()
            ->whereBetween('distance_km', [max(0, $distanceKm - 0.5), $distanceKm + 0.5])
            ->get(['id', 'title', 'city', 'distance_km', 'start_latitude', 'start_longitude']);

        foreach ($candidates as $row) {
            $rowDist = (float) ($row->distance_km ?? 0);

            // Exact/near start coordinate + identical distance (within 150 m) catches renamed re-uploads!
            if (
                $startLat !== null && $startLng !== null
                && $row->start_latitude !== null && $row->start_longitude !== null
                && abs($rowDist - $distanceKm) <= 0.15
            ) {
                $gapKm = $this->haversineKm($startLat, $startLng, (float) $row->start_latitude, (float) $row->start_longitude);
                if ($gapKm <= 0.15) {
                    return '"'.$row->title.'" (#'.$row->id.', titik start & jarak sama)';
                }
            }

            // Same title + city + similar distance
            if ($normTitle !== '' && Str::slug((string) $row->title) === $normTitle && strtolower(trim((string) $row->city)) === $normCity) {
                return '"'.$row->title.'" (#'.$row->id.', judul & kota sama)';
            }
        }

        return null;
    }

    /**
     * @return array{checked:bool,model?:string,is_legitimate_running?:bool,is_safe?:bool,confidence?:float,reason?:string,error?:string}
     */
    protected function callAiModerator(string $systemPrompt, string $userPrompt, string $flagKey): array
    {
        $apiKey = (string) (config('services.openai.api_key') ?: env('OPENAI_API_KEY', ''));
        if ($apiKey === '') {
            return ['checked' => false, 'error' => 'missing_api_key'];
        }

        $model = (string) config('services.openai.moderation_model', 'gpt-6-luna');

        $payload = [
            'model' => $model,
            'response_format' => ['type' => 'json_object'],
            'messages' => [
                ['role' => 'system', 'content' => $systemPrompt],
                ['role' => 'user', 'content' => $userPrompt],
            ],
        ];
        if (preg_match('/^(gpt-5|gpt-6|o1|o3|o4)/i', trim($model))) {
            $payload['max_completion_tokens'] = 120;
        } else {
            $payload['temperature'] = 0.1;
            $payload['max_tokens'] = 120;
        }

        try {
            $response = Http::withToken($apiKey)
                ->timeout(12)
                ->post('https://api.openai.com/v1/chat/completions', $payload);

            if (! $response->successful()) {
                Log::warning('Submission AI moderation non-200', ['status' => $response->status()]);

                return ['checked' => false, 'model' => $model, 'error' => 'http_'.$response->status()];
            }

            $content = (string) data_get($response->json(), 'choices.0.message.content', '');
            $parsed = json_decode($content, true);
            if (! is_array($parsed) || ! array_key_exists($flagKey, $parsed)) {
                return ['checked' => false, 'model' => $model, 'error' => 'invalid_json'];
            }

            return [
                'checked' => true,
                'model' => $model,
                'is_legitimate_running' => (bool) $parsed[$flagKey],
                'is_safe' => (bool) ($parsed['is_safe'] ?? true),
                'confidence' => isset($parsed['confidence']) ? round((float) $parsed['confidence'], 2) : 0.0,
                'reason' => (string) ($parsed['reason'] ?? ''),
            ];
        } catch (\Throwable $e) {
            Log::warning('Submission AI moderation failed: '.$e->getMessage());

            return ['checked' => false, 'model' => $model, 'error' => 'exception'];
        }
    }

    protected function normalizeUrlForCompare(string $url): string
    {
        $url = trim(strtolower($url));
        if ($url === '') {
            return '';
        }
        $parts = parse_url($url);
        if (! is_array($parts) || empty($parts['host'])) {
            return $url;
        }
        $host = preg_replace('/^www\./', '', $parts['host']);
        $path = rtrim((string) ($parts['path'] ?? ''), '/');

        return $host.$path;
    }

    protected function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $r = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return $r * (2 * atan2(sqrt($a), sqrt(max(0, 1 - $a))));
    }
}
