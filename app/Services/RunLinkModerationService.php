<?php

namespace App\Services;

use App\Models\AppSettings;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class RunLinkModerationService
{
    public const DEFAULT_NEGATIVE_PATTERNS = [
        '/\b(judi|slot\s*gacor|maxwin|rtp\s*slot|togel|sbobet|casino|taruhan|poker\s*online|sabung\s*ayam)\b/i',
        '/\b(pinjol|pinjaman\s*online|kredit\s*tanpa\s*agunan|dana\s*cepat|gestun|paylater\s*cair)\b/i',
        '/\b(bokep|porno|pornografi|xxx|dewasa\s*18\+|onlyfans|vcs|open\s*bo)\b/i',
        '/\b(narkoba|sabu|ganja|ekstasi|obat\s*keras|obat\s*kuat|steroid|doping\s*ilegal|sarms|epo\s*injeksi)\b/i',
        '/\b(crack|keygen|bajakan|warez|hack\s*akun|jasa\s*phishing|carding|skimming|bot\s*auto\s*claim)\b/i',
        '/\b(skripsi|tesis|joki\s*tugas|jasa\s*nikah\s*siri|trading\s*binary|robot\s*trading|skema\s*ponzi|money\s*game)\b/i',
        '/\b(vape|liquid\s*vape|rokok\s*elektrik|senjata\s*api|airsoft\s*ilegal)\b/i',
    ];

    /**
     * Evaluate a RunLink digital product (Layer 1: regex negative words, Layer 2: gpt-6-luna running relevance).
     *
     * @return array{status:string,note:?string,meta:array<string,mixed>}
     */
    public function moderateProduct(string $title, ?string $summary, ?string $description, ?string $fileName = null): array
    {
        $combined = trim(implode("\n", array_filter([
            $title,
            $summary,
            strip_tags((string) $description),
            $fileName,
        ])));

        $regexHits = $this->checkNegativeRegex($combined);
        if ($regexHits !== []) {
            return [
                'status' => 'pending',
                'note' => 'Terdeteksi kata/pola terlarang oleh filter otomatis: '.implode(', ', array_slice($regexHits, 0, 5)).'. Menunggu peninjauan admin.',
                'meta' => [
                    'layer' => 'regex',
                    'regex_hits' => $regexHits,
                    'ai_checked' => false,
                    'checked_at' => now()->toISOString(),
                ],
            ];
        }

        $aiEnabled = filter_var(AppSettings::get('runlink_ai_moderation_enabled', true), FILTER_VALIDATE_BOOLEAN);
        if (! $aiEnabled) {
            return [
                'status' => $this->defaultPublishStatus(),
                'note' => null,
                'meta' => [
                    'layer' => 'auto',
                    'regex_hits' => [],
                    'ai_checked' => false,
                    'checked_at' => now()->toISOString(),
                ],
            ];
        }

        $ai = $this->checkRunningRelevanceWithAi($title, $summary, $description);
        if (! $ai['checked']) {
            return [
                'status' => $this->defaultPublishStatus(),
                'note' => null,
                'meta' => array_merge([
                    'layer' => 'auto_ai_skipped',
                    'regex_hits' => [],
                    'checked_at' => now()->toISOString(),
                ], $ai),
            ];
        }

        $isRunning = (bool) ($ai['is_running_related'] ?? false);
        $isSafe = (bool) ($ai['is_safe'] ?? false);
        $reason = trim((string) ($ai['reason'] ?? ''));

        if (! $isSafe) {
            return [
                'status' => 'pending',
                'note' => 'Ditahan untuk review admin (keamanan konten): '.($reason ?: 'terindikasi tidak aman atau melanggar kebijakan.'),
                'meta' => array_merge([
                    'layer' => 'ai_safety',
                    'regex_hits' => [],
                    'checked_at' => now()->toISOString(),
                ], $ai),
            ];
        }

        if (! $isRunning) {
            return [
                'status' => 'pending',
                'note' => 'Ditahan untuk review admin karena tampak kurang berkaitan dengan olahraga lari: '.($reason ?: 'konten di luar topik running.'),
                'meta' => array_merge([
                    'layer' => 'ai_relevance',
                    'regex_hits' => [],
                    'checked_at' => now()->toISOString(),
                ], $ai),
            ];
        }

        return [
            'status' => $this->defaultPublishStatus(),
            'note' => null,
            'meta' => array_merge([
                'layer' => 'ai_approved',
                'regex_hits' => [],
                'checked_at' => now()->toISOString(),
            ], $ai),
        ];
    }

    /**
     * Quick check for custom link title/subtitle/URL against negative regex patterns.
     *
     * @return list<string>
     */
    public function checkNegativeRegex(string $text): array
    {
        if (trim($text) === '') {
            return [];
        }

        $patterns = $this->activePatterns();
        $hits = [];

        foreach ($patterns as $pattern) {
            if (@preg_match($pattern, $text, $m) === 1) {
                $match = isset($m[0]) ? trim($m[0]) : '';
                if ($match !== '' && ! in_array(mb_strtolower($match), array_map('mb_strtolower', $hits), true)) {
                    $hits[] = $match;
                }
            }
        }

        return $hits;
    }

    /**
     * Return compiled safe regex patterns (defaults + admin custom rules).
     *
     * @return list<string>
     */
    public function activePatterns(): array
    {
        $raw = (string) AppSettings::get('runlink_negative_regex', '');
        $patterns = self::DEFAULT_NEGATIVE_PATTERNS;

        if (trim($raw) !== '') {
            $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
            foreach ($lines as $line) {
                $line = trim($line);
                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }
                if (strlen($line) > 2 && $line[0] === '/' && strrpos($line, '/') > 0) {
                    if (@preg_match($line, '') !== false) {
                        $patterns[] = $line;
                    }
                } else {
                    $patterns[] = '/\b'.preg_quote($line, '/').'\b/iu';
                }
            }
        }

        return array_values(array_unique($patterns));
    }

    /**
     * Verify running relevance and content safety using cheap OpenAI gpt-6-luna model.
     *
     * @return array{checked:bool,model?:string,is_running_related?:bool,is_safe?:bool,confidence?:float,reason?:string,error?:string}
     */
    protected function checkRunningRelevanceWithAi(string $title, ?string $summary, ?string $description): array
    {
        $apiKey = (string) (config('services.openai.api_key') ?: env('OPENAI_API_KEY', ''));
        if ($apiKey === '') {
            return ['checked' => false, 'error' => 'missing_api_key'];
        }

        $model = (string) config('services.openai.moderation_model', 'gpt-6-luna');
        $snippet = mb_substr(trim(strip_tags((string) $description)), 0, 800);

        $systemPrompt = 'Kamu adalah moderator marketplace RunLink milik RuangLari (platform olahraga lari Indonesia). '
            .'Tugasmu menilai apakah produk digital ATAU jasa/layanan yang diajukan AMAN (bebas judi, scam, phishing, pornografi, ilegal, doping) '
            .'DAN RELEVAN dengan ekosistem olahraga lari / running (termasuk marathon, trail running, jogging, pace, latihan kekuatan/mobilitas untuk pelari, '
            .'nutrisi & hidrasi olahraga, pemulihan/cedera lari, race checklist, log latihan, coaching, pacing, perlengkapan lari, '
            .'cuci sepatu lari, perawatan/unyellowing/reglue/reparasi sol sepatu, laundry jersey, sport massage, fisioterapi, gait analysis, fitting sepatu, fotografi/video race, katering pelari, support event & komunitas lari). '
            .'Jawab HANYA JSON valid dengan format: '
            .'{"is_running_related": boolean, "is_safe": boolean, "confidence": number (0..1), "reason": "alasan singkat dalam Bahasa Indonesia maksimal 18 kata"}';

        $userPrompt = "Judul: {$title}\nRingkasan: ".($summary ?: '-')."\nDeskripsi: ".($snippet ?: '-');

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
                Log::warning('RunLink AI moderation non-200', ['status' => $response->status()]);

                return ['checked' => false, 'model' => $model, 'error' => 'http_'.$response->status()];
            }

            $content = (string) data_get($response->json(), 'choices.0.message.content', '');
            $parsed = json_decode($content, true);
            if (! is_array($parsed) || ! array_key_exists('is_running_related', $parsed)) {
                return ['checked' => false, 'model' => $model, 'error' => 'invalid_json'];
            }

            return [
                'checked' => true,
                'model' => $model,
                'is_running_related' => (bool) $parsed['is_running_related'],
                'is_safe' => (bool) ($parsed['is_safe'] ?? true),
                'confidence' => isset($parsed['confidence']) ? round((float) $parsed['confidence'], 2) : 0.0,
                'reason' => (string) ($parsed['reason'] ?? ''),
            ];
        } catch (\Throwable $e) {
            Log::warning('RunLink AI moderation failed: '.$e->getMessage());

            return ['checked' => false, 'model' => $model, 'error' => 'exception'];
        }
    }

    protected function defaultPublishStatus(): string
    {
        $mode = (string) AppSettings::get('runlink_moderation_mode', 'auto_approve');

        return $mode === 'manual_review' ? 'pending' : 'approved';
    }
}
