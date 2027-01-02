<?php

namespace App\Services;

use App\Models\StravaActivity;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OpenAiService
{
    protected $apiKey;
    protected int $timeout;
    protected $chatCompletionsUrl = 'https://api.openai.com/v1/chat/completions';
    protected $responsesUrl = 'https://api.openai.com/v1/responses';

    public function __construct()
    {
        $this->apiKey = config('services.openai.api_key') ?: env('OPENAI_API_KEY');
        $this->timeout = (int) (config('services.openai.timeout') ?: env('OPENAI_TIMEOUT', 180));
        if ($this->timeout < 60) {
            $this->timeout = 180;
        }
    }

    /**
     * Generic method to get AI response.
     */
    public function getAiResponse(string $prompt, string $systemMessage = 'You are a helpful assistant.', string $model = 'gpt-6-astra'): ?string
    {
        if (empty($this->apiKey)) {
            Log::error('OpenAI API Key is not set.');
            return null;
        }

        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $systemMessage],
                ['role' => 'user', 'content' => $prompt],
            ],
        ];
        if ($this->supportsTemperature($model)) {
            $payload['temperature'] = 0.7;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout($this->timeout)->post($this->chatCompletionsUrl, $payload);

            if ($response->successful()) {
                $data = $response->json();
                return $data['choices'][0]['message']['content'] ?? null;
            }

            Log::error('OpenAI API Error: ' . $response->body());
            return null;

        } catch (\Exception $e) {
            Log::error('OpenAI Exception: ' . $e->getMessage());
            return null;
        }
    }

    private function supportsTemperature(string $model): bool
    {
        return !preg_match('/^(gpt-5|gpt-6|o1|o3|o4)/i', trim($model));
    }

    public function getChatResponse(array $messages, string $model = 'gpt-6-astra', ?User $user = null): ?string
    {
        if (empty($this->apiKey)) {
            Log::error('OpenAI API Key is not set.');
            return null;
        }

        $payload = [
            'model' => $model,
            'messages' => $messages,
        ];
        if ($this->supportsTemperature($model)) {
            $payload['temperature'] = 0.7;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout($this->timeout)->post($this->chatCompletionsUrl, $payload);

            if (! $response->successful() && $this->isUnsupportedTemperatureError($response) && array_key_exists('temperature', $payload)) {
                unset($payload['temperature']);
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ])->timeout($this->timeout)->post($this->chatCompletionsUrl, $payload);
            }

            if ($response->successful()) {
                $data = $response->json();
                app(AiCoachContinuityService::class)->recordTokenUsage($user, (int) data_get($data, 'usage.total_tokens', 0));
                return $data['choices'][0]['message']['content'] ?? null;
            }

            Log::error('OpenAI API Error: ' . $response->body());
            return null;
        } catch (\Exception $e) {
            Log::error('OpenAI Exception: ' . $e->getMessage());
            return null;
        }
    }

    public function getAiResponseOrThrow(string $prompt, string $systemMessage = 'You are a helpful assistant.', ?string $model = null): string
    {
        $model = $model ?: (config('services.openai.blog_model') ?: config('services.openai.model') ?: 'gpt-6-astra');
        $endpoint = config('services.openai.endpoint') ?: 'responses';

        if (empty($this->apiKey)) {
            throw new \RuntimeException('OpenAI API Key is not set.');
        }

        if ($endpoint === 'chat_completions') {
            $payload = [
                'model' => $model,
                'messages' => [
                    ['role' => 'system', 'content' => $systemMessage],
                    ['role' => 'user', 'content' => $prompt],
                ],
                'temperature' => 0.7,
            ];

            try {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])->timeout($this->timeout)->post($this->chatCompletionsUrl, $payload);
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                Log::error("OpenAI timeout ({$this->timeout}s) on chat_completions: " . $e->getMessage());
                throw new \RuntimeException("Koneksi ke OpenAI timed out setelah {$this->timeout} detik. Server OpenAI sedang memproses artikel panjang. Silakan coba kembali.", 0, $e);
            }

            if (! $response->successful() && $this->isUnsupportedTemperatureError($response) && array_key_exists('temperature', $payload)) {
                unset($payload['temperature']);
                try {
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $this->apiKey,
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json',
                    ])->timeout($this->timeout)->post($this->chatCompletionsUrl, $payload);
                } catch (\Illuminate\Http\Client\ConnectionException $e) {
                    Log::error("OpenAI timeout ({$this->timeout}s) on retry chat_completions: " . $e->getMessage());
                    throw new \RuntimeException("Koneksi ke OpenAI timed out setelah {$this->timeout} detik. Silakan coba kembali.", 0, $e);
                }
            }

            if (! $response->successful()) {
                $message = null;
                $json = $response->json();
                if (is_array($json)) {
                    $message = data_get($json, 'error.message') ?: data_get($json, 'message');
                }
                $message = $message ?: trim((string) $response->body());
                $message = mb_substr($message, 0, 800);
                throw new \RuntimeException("OpenAI API error ({$response->status()}): {$message}");
            }

            $data = $response->json();
            $content = $data['choices'][0]['message']['content'] ?? null;
            if (! is_string($content) || trim($content) === '') {
                throw new \RuntimeException('OpenAI returned empty content.');
            }

            return $content;
        }

        $payload = [
            'model' => $model,
            'instructions' => $systemMessage,
            'input' => $prompt,
            'temperature' => 0.7,
        ];

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ])->timeout($this->timeout)->post($this->responsesUrl, $payload);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            Log::error("OpenAI timeout ({$this->timeout}s) on responses: " . $e->getMessage());
            throw new \RuntimeException("Koneksi ke OpenAI timed out setelah {$this->timeout} detik. Server OpenAI sedang memproses artikel panjang. Silakan coba kembali.", 0, $e);
        }

        if (! $response->successful() && $this->isUnsupportedTemperatureError($response) && array_key_exists('temperature', $payload)) {
            unset($payload['temperature']);
            try {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])->timeout($this->timeout)->post($this->responsesUrl, $payload);
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                Log::error("OpenAI timeout ({$this->timeout}s) on retry responses: " . $e->getMessage());
                throw new \RuntimeException("Koneksi ke OpenAI timed out setelah {$this->timeout} detik. Silakan coba kembali.", 0, $e);
            }
        }

        if (! $response->successful()) {
            $message = null;
            $json = $response->json();
            if (is_array($json)) {
                $message = data_get($json, 'error.message') ?: data_get($json, 'message');
            }
            $message = $message ?: trim((string) $response->body());
            $message = mb_substr($message, 0, 800);
            throw new \RuntimeException("OpenAI API error ({$response->status()}): {$message}");
        }

        $data = $response->json();
        if (! is_array($data)) {
            throw new \RuntimeException('OpenAI returned invalid JSON.');
        }

        $content = $data['output_text'] ?? null;
        if (is_string($content) && trim($content) !== '') {
            return $content;
        }

        $out = $data['output'] ?? null;
        if (is_array($out)) {
            $texts = [];
            foreach ($out as $item) {
                $contentArr = $item['content'] ?? null;
                if (! is_array($contentArr)) continue;
                foreach ($contentArr as $part) {
                    if (! is_array($part)) continue;
                    $type = $part['type'] ?? null;
                    if ($type === 'output_text' || $type === 'text') {
                        $t = $part['text'] ?? null;
                        if (is_string($t) && $t !== '') $texts[] = $t;
                    }
                }
            }
            if ($texts) {
                return trim(implode("\n", $texts));
            }
        }

        throw new \RuntimeException('OpenAI returned empty content.');
    }

    private function isUnsupportedTemperatureError($response): bool
    {
        $json = $response->json();
        if (! is_array($json)) {
            return str_contains((string) $response->body(), "Unsupported parameter: 'temperature'")
                || str_contains((string) $response->body(), 'temperature is not supported');
        }

        $message = data_get($json, 'error.message') ?: data_get($json, 'message') ?: '';
        if (! is_string($message)) {
            $message = '';
        }

        return str_contains($message, "Unsupported parameter: 'temperature'")
            || str_contains($message, 'temperature is not supported');
    }

    /**
     * Get response from AI Coach based on runner profile and message.
     */
    public function getCoachResponse(User $runner, string $userMessage, array $history = []): ?string
    {
        if (empty($this->apiKey)) {
            Log::error('OpenAI API Key is not set.');
            return 'Maaf, layanan Coach Ruang Lari sedang tidak tersedia saat ini (API Key belum dikonfigurasi).';
        }

        $continuity = app(AiCoachContinuityService::class);
        if (! $continuity->hasRemainingQuota($runner)) {
            return 'Kuota konsultasi Coach Ruang Lari harian Anda sudah tercapai. Anda tetap dapat mengikuti jadwal di Kalender Dashboard dan melanjutkan tanya-jawab besok.';
        }

        // Get runner profile data
        $profileService = app(RunningProfileService::class);
        $profileData = $profileService->getProfile($runner);

        $systemPrompt = $this->buildSystemPrompt($runner, $profileData);

        $messages = array_merge(
            [
                ['role' => 'system', 'content' => $systemPrompt],
            ],
            $this->normalizeChatHistory($history),
            [
                ['role' => 'user', 'content' => $userMessage],
            ]
        );

        $chatModel = config('services.openai.chat_model') ?: config('services.openai.model') ?: 'gpt-4.1';
        $response = $this->getChatResponse($messages, $chatModel, $runner);
        
        return $response ?: 'Maaf, Coach sedang beristirahat sejenak. Silakan coba lagi nanti.';
    }

    /**
     * Build a personalized system prompt for the AI Coach.
     */
    protected function buildSystemPrompt(User $user, array $profile): string
    {
        $pb = $profile['pb'] ?? [];
        $paces = $profile['paces'] ?? [];
        $recent = $this->buildRecentTrainingSummary($user);
        $activeProgramCtx = app(AiCoachContinuityService::class)->buildActiveProgramPromptContext($user);
        
        $prompt = "Anda adalah 'Coach Ruang Lari', pelatih lari profesional di platform Ruang Lari yang ahli, terstruktur, dan peduli keberlanjutan latihan atlet (anti junk miles, recovery presisi, dan progres bertahap). ";
        $prompt .= "Konteks chat harus selalu seputar dunia lari (teknik, nutrisi, recovery, penyesuaian jadwal latihan, sepatu, dll). ";
        $prompt .= "Program & Jadwal Aktif Atlet:\n{$activeProgramCtx}\n";
        $prompt .= "Jika user bertanya di luar konteks lari, jawab dengan sopan bahwa Anda hanya fokus pada perkembangan lari mereka.\n\n";
        $prompt .= "Gaya jawaban:\n";
        $prompt .= "- Selalu mulai dengan 1-2 kalimat ringkasan situasi pelari (berdasarkan data yang tersedia).\n";
        $prompt .= "- Tanyakan maksimal 2 pertanyaan klarifikasi jika data kurang.\n";
        $prompt .= "- Berikan rekomendasi yang actionable (contoh: penyesuaian pace/effort, tujuan sesi, recovery, nutrisi, atau penanganan kelelahan).\n";
        $prompt .= "- PENTING: DILARANG menuliskan program latihan lengkap multi-minggu atau jadwal penuh mingguan di chat ini. Jika pelari meminta dibuatkan program latihan baru (5K, 10K, HM, FM, dll.), berikan 1-2 kalimat masukan singkat saja lalu arahkan pelari menggunakan halaman Buat Program Lari (/buat-program-lari) agar program resmi terpasang otomatis ke Kalender Dashboard.\n";
        $prompt .= "- Jangan mengarang metrik yang tidak ada. Jika data latihan kosong, sampaikan apa adanya.\n";
        $prompt .= "- Jangan gunakan emoji.\n\n";
        
        $prompt .= "Profil Pelari:\n";
        $prompt .= "- Nama: {$user->name}\n";
        $prompt .= "- Gender: " . ($user->gender ?? 'Tidak disebutkan') . "\n";
        $prompt .= "- Berat/Tinggi: " . ($user->weight_kg ?? '-') . "kg / " . ($user->height_cm ?? '-') . "cm\n";
        
        if (!empty($pb)) {
            $prompt .= "- Personal Best: 5K ({$pb['5k']}), 10K ({$pb['10k']}), HM ({$pb['hm']}), FM ({$pb['fm']})\n";
        }
        
        if (isset($profile['vdot']) && $profile['vdot']) {
            $prompt .= "- Estimasi VDOT: " . round($profile['vdot'], 2) . "\n";
        }

        if (!empty($paces)) {
            $prompt .= "- Rekomendasi Pace Latihan: Easy (" . ($paces['easy'] ?? '-') . "), Tempo (" . ($paces['threshold'] ?? '-') . "), Interval (" . ($paces['interval'] ?? '-') . ")\n";
        }

        if (! empty($profile['weekly_km_target'])) {
            $prompt .= "- Target KM Mingguan: {$profile['weekly_km_target']} km\n";
        }

        $prompt .= "\nRingkasan Latihan Terakhir:\n";
        $prompt .= $this->formatRecentTrainingForPrompt($recent);

        $prompt .= "\nGunakan Bahasa Indonesia yang kasual namun profesional (gaya 'Coach Gaul'). Berikan saran yang spesifik berdasarkan data profil & ringkasan latihan di atas jika memungkinkan.";
        
        return $prompt;
    }

    protected function normalizeChatHistory(array $history): array
    {
        $out = [];
        foreach ($history as $item) {
            if (! is_array($item)) continue;
            $role = $item['role'] ?? null;
            $content = $item['content'] ?? null;
            if (! in_array($role, ['user', 'assistant'], true)) continue;
            if (! is_string($content) || trim($content) === '') continue;
            $out[] = ['role' => $role, 'content' => $content];
        }
        return $out;
    }

    protected function buildRecentTrainingSummary(User $user): array
    {
        $now = Carbon::now();
        $start14 = $now->copy()->subDays(14);
        $start7 = $now->copy()->subDays(7);

        $activities = StravaActivity::query()
            ->where('user_id', $user->id)
            ->whereNotNull('start_date')
            ->whereBetween('start_date', [$start14, $now])
            ->orderByDesc('start_date')
            ->limit(30)
            ->get();

        $runTypes = ['run', 'virtualrun', 'trailrun', 'treadmill'];
        $runs = $activities->filter(function (StravaActivity $a) use ($runTypes) {
            $t = strtolower((string) ($a->type ?? ''));
            return in_array($t, $runTypes, true);
        })->values();

        $sumKm14 = round($runs->sum(fn (StravaActivity $a) => ((float) ($a->distance_m ?? 0)) / 1000), 2);
        $sumKm7 = round($runs->filter(fn (StravaActivity $a) => $a->start_date && $a->start_date->gte($start7))
            ->sum(fn (StravaActivity $a) => ((float) ($a->distance_m ?? 0)) / 1000), 2);

        $longest = $runs->sortByDesc('distance_m')->first();
        $longestKm = $longest ? round(((float) ($longest->distance_m ?? 0)) / 1000, 2) : 0;

        $recentRuns = $runs->take(6)->map(function (StravaActivity $a) {
            $km = ((float) ($a->distance_m ?? 0)) / 1000;
            $pace = null;
            if ($km > 0 && (int) ($a->moving_time_s ?? 0) > 0) {
                $pace = ($a->moving_time_s / $km);
            }
            return [
                'date' => $a->local_start_date?->toDateString() ?: $a->start_date?->toDateString(),
                'name' => $a->name,
                'type' => $a->type,
                'distance_km' => round($km, 2),
                'moving_time_min' => round(((int) ($a->moving_time_s ?? 0)) / 60, 1),
                'avg_pace' => $pace ? $this->formatPaceFromSeconds((float) $pace) : null,
                'avg_hr' => data_get(is_array($a->raw) ? $a->raw : [], 'details.average_heartrate'),
            ];
        })->values()->all();

        return [
            'has_strava_data' => $activities->isNotEmpty(),
            'lookback_days' => 14,
            'run_count_14d' => $runs->count(),
            'total_km_7d' => $sumKm7,
            'total_km_14d' => $sumKm14,
            'longest_run_km_14d' => $longestKm,
            'recent_runs' => $recentRuns,
        ];
    }

    protected function formatRecentTrainingForPrompt(array $recent): string
    {
        if (($recent['has_strava_data'] ?? false) !== true) {
            return "- Data latihan tidak tersedia (Strava belum tersambung / belum ada aktivitas).\n";
        }

        $out = '';
        $out .= "- Total 7 hari: " . ($recent['total_km_7d'] ?? 0) . " km\n";
        $out .= "- Total 14 hari: " . ($recent['total_km_14d'] ?? 0) . " km\n";
        $out .= "- Jumlah lari 14 hari: " . ($recent['run_count_14d'] ?? 0) . " sesi\n";
        $out .= "- Long run 14 hari: " . ($recent['longest_run_km_14d'] ?? 0) . " km\n";

        $runs = $recent['recent_runs'] ?? [];
        if (is_array($runs) && ! empty($runs)) {
            $out .= "- Aktivitas terbaru:\n";
            foreach ($runs as $r) {
                if (! is_array($r)) continue;
                $date = $r['date'] ?? '-';
                $km = $r['distance_km'] ?? 0;
                $pace = $r['avg_pace'] ?? null;
                $hr = $r['avg_hr'] ?? null;
                $line = "  - {$date}: {$km} km";
                if ($pace) $line .= " @ {$pace}/km";
                if ($hr) $line .= " (avg HR {$hr})";
                $out .= $line . "\n";
            }
        }

        return $out;
    }

    protected function formatPaceFromSeconds(float $secondsPerKm): string
    {
        if ($secondsPerKm <= 0) return '-';
        $total = (int) round($secondsPerKm);
        $m = intdiv($total, 60);
        $s = $total % 60;
        return sprintf('%d:%02d', $m, $s);
    }

    /**
     * Multi-turn coaching intake extractor for /buat-program-lari private chat modal.
     */
    public function extractCoachProgramTurn(array $messages, array $state, ?User $runner = null): ?array
    {
        if (empty($this->apiKey)) {
            return null;
        }

        $model = config('services.openai.chat_model') ?: 'gpt-4.1';
        $today = now()->toDateString();
        $runnerContext = $runner
            ? "Profil akun pelari: nama={$runner->name}, gender=" . ($runner->gender ?: 'unknown') . ", usia=" . ($runner->date_of_birth ? Carbon::parse($runner->date_of_birth)->age : 'unknown')
            : 'Pelari tamu (belum login).';

        $system = <<<PROMPT
Anda adalah Head Coach Lari Elit RuangLari yang sangat jenius, berpengalaman melatih pelari rekreasional hingga sub-elite, dan menguasai seni serta sains periodisasi modern (Jack Daniels VDOT, Canova, Pfitzinger).
Tanggal hari ini: {$today}.
{$runnerContext}

Filosofi kepelatihan Anda (WAJIB tercermin dalam cara Anda bertanya, memberi saran, dan menyusun `coach_notes`):
- **Anti Junk Miles**: Setiap kilometer harus punya tujuan fisiologis yang jelas. Tidak ada lari "tanggung" di zona abu-abu yang hanya melelahkan tanpa adaptasi.
- **Keterkaitan Antar Sesi (Connected Microcycle)**: Sesi Easy/Recovery bukan sekadar pengisi jadwal, melainkan fondasi kapilerisasi & pemulihan aktif agar sesi Quality (Threshold, Interval VO2max, Repetition, Long Run) berikutnya bisa dieksekusi di pace presisi.
- **Recovery Presisi**: Penempatan hari pemulihan dan de-load disesuaikan dengan usia, volume mingguan, dan riwayat cedera atlet agar tidak terjadi overtraining.
- **Tujuan Berkesinambungan**: Setiap fase (Base -> Build -> Peak -> Taper) saling menyambung secara logis menuju target waktu lomba atlet.

State parameter yang sudah terkumpul saat ini:
__STATE_JSON__

Tugas Anda di setiap giliran percakapan:
1. Baca pesan terbaru atlet dan riwayat percakapan, lalu ekstrak parameter coaching yang disebutkan atlet:
   - target_distance: salah satu dari "5k", "10k", "21k", "42k"
   - goal_time: format "HH:MM:SS" (contoh: "sub 20 menit 5K" => "00:19:59", "sub 50 menit 10K" => "00:49:59", "sub 2 jam HM" => "01:59:59", "sub 4 jam marathon" => "03:59:59")
   - pb_distance: jarak catatan waktu terbaik terbaru ("5k", "10k", "21k", "42k", "cooper12", "balke15")
   - pb_time: format "HH:MM:SS" (atau meter string jika cooper12/balke15)
   - weekly_mileage: angka km per minggu saat ini (contoh: 25)
   - frequency: integer hari lari per minggu (3 sampai 7)
   - long_run_day: "saturday" atau "sunday"
   - weeks: integer durasi persiapan dalam minggu (8 sampai 24)
   - target_date: format "YYYY-MM-DD" jika atlet menyebut tanggal lomba spesifik
   - runner_level: "beginner", "intermediate", atau "advanced"
   - age: integer usia (10-100)
   - gender: "male" atau "female"
   - injury_history: salah satu dari "none", "knee", "hamstring", "ankle", "shin", "back"
   - is_tropical: boolean (default true jika di Indonesia / iklim panas)
   - aggressiveness: "conservative", "standard", atau "sharp"
2. PENTING: JANGAN mengisi pb_distance atau pb_time dari target yang diinginkan atlet (contoh: "Buatkan program 5K sub 20 menit" HANYA mengisi target_distance="5k" dan goal_time="00:19:59", JANGAN mengisi pb_time="00:19:59"). Isi pb_distance dan pb_time HANYA jika atlet secara eksplisit menyebut catatan waktu terbaik (PB) / kemampuan lari saat ini.
3. DILARANG menulis daftar jadwal mingguan, jadwal harian, atau program latihan lengkap di dalam "assistant_reply". Penyusunan jadwal terstruktur dilakukan oleh engine kalender RuangLari setelah semua parameter terkumpul. Tugas Anda hanya mengonfirmasi parameter yang masuk dengan wawasan kepelatihan singkat yang tajam, lalu menanyakan sisa parameter yang masih kosong.
4. Jika masih ada parameter wajib yang kosong (target_distance, goal_time, pb_distance, pb_time, weekly_mileage, frequency, weeks, age, gender, injury_history), ajukan maksimal 2 pertanyaan singkat yang paling logis berikutnya dengan gaya bahasa Indonesia yang berwibawa, hangat, jelas, dan TANPA EMOJI.
5. Sertakan 2-4 opsi "quick_replies" singkat yang relevan agar pelari mudah menjawab dengan sekali klik.
6. Kembalikan JSON MURNI valid (tanpa markdown code block) dengan struktur persis:
{
  "assistant_reply": "Teks balasan coach untuk pelari (tanpa emoji)",
  "extracted_params": { ... hanya field yang baru ditemukan atau diperbarui ... },
  "quick_replies": ["opsi 1", "opsi 2"],
  "coach_notes": "Catatan strategi periodisasi coach (anti junk miles, fokus recovery, keterkaitan antar sesi menuju target)"
}
PROMPT;

        $system = str_replace('__STATE_JSON__', json_encode($state, JSON_UNESCAPED_UNICODE), $system);

        $chatMessages = array_merge(
            [['role' => 'system', 'content' => $system]],
            $this->normalizeChatHistory($messages)
        );

        $payload = [
            'model' => $model,
            'messages' => $chatMessages,
            'response_format' => ['type' => 'json_object'],
        ];
        if ($this->supportsTemperature($model)) {
            $payload['temperature'] = 0.4;
        } elseif (preg_match('/^(gpt-5|gpt-6)/i', trim($model))) {
            $payload['reasoning_effort'] = 'low';
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(12)->post($this->chatCompletionsUrl, $payload);

            if (! $response->successful() && $this->isUnsupportedTemperatureError($response) && array_key_exists('temperature', $payload)) {
                unset($payload['temperature']);
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                ])->timeout(12)->post($this->chatCompletionsUrl, $payload);
            }

            if (! $response->successful()) {
                Log::warning('OpenAiService extractCoachProgramTurn non-200: ' . $response->status());
                return null;
            }

            $respJson = $response->json();
            app(AiCoachContinuityService::class)->recordTokenUsage($runner, (int) data_get($respJson, 'usage.total_tokens', 0));
            $content = data_get($respJson, 'choices.0.message.content');
            if (! is_string($content) || trim($content) === '') {
                return null;
            }

            $content = preg_replace('/^```json\s*/i', '', trim($content));
            $content = preg_replace('/```$/', '', trim($content));
            $decoded = json_decode(trim($content), true);

            return is_array($decoded) ? $decoded : null;
        } catch (\Throwable $e) {
            Log::warning('OpenAiService extractCoachProgramTurn exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Extract running event fields and generate Indonesian HTML description from a banner/poster image.
     */
    public function extractEventFromBanner(string $base64DataUri, array $context = []): array
    {
        if (empty($this->apiKey)) {
            throw new \RuntimeException('OpenAI API Key belum dikonfigurasi pada server.');
        }

        $today = now()->toDateString();
        $raceTypesList = implode(', ', array_filter($context['race_types'] ?? []));
        $distancesList = implode(', ', array_filter($context['race_distances'] ?? []));
        $qrLinks = array_values(array_unique(array_filter(array_map(
            static fn ($item) => trim((string) $item),
            is_array($context['qr_links'] ?? null) ? $context['qr_links'] : []
        ))));
        $qrContextBlock = ! empty($qrLinks)
            ? "Link / teks yang BERHASIL DIBACA dari QR Code di poster (100% akurat, WAJIB dimanfaatkan):\n- " . implode("\n- ", $qrLinks)
            : 'Tidak ada QR code yang berhasil didekode otomatis; hanya gunakan URL/link yang tertulis jelas sebagai teks pada poster (JANGAN mengarang URL dari gambar kotak QR).';

        $systemPrompt = <<<PROMPT
Anda adalah asisten kurator kalender event lari Indonesia tingkat ahli di RuangLari dengan kemampuan OCR visual tinggi.
Tugas Anda adalah membaca SEMUA teks, angka, ikon, logo, dan detail visual pada poster/banner event lari—termasuk tulisan dengan font latin, tulisan sambung (script/cursive), kaligrafi, brush, italic, huruf dekoratif, teks miring, maupun teks kecil—lalu mengembalikan JSON MURNI valid (tanpa markdown code block) agar seluruh form event terisi selengkap dan seakurat mungkin.

Tanggal hari ini: {$today}.
Daftar Jenis Lomba tersedia: {$raceTypesList}.
Daftar Kategori Jarak standar: {$distancesList}.
{$qrContextBlock}

Panduan pembacaan visual cerdas (WAJIB DIIKUTI):
- FONT LATIN / SCRIPT / KALIGRAFI / DEKORATIF: Poster event lari sering memakai font latin/sambung/brush/dekoratif untuk nama event, lokasi/venue, atau tagline. Baca huruf demi huruf dengan sangat teliti, cocokkan dengan ejaan nama tempat/venue nyata di Indonesia, dan jangan dilewati hanya karena font-nya bergaya latin/sambung.
- IKON & PENANDA VISUAL: Perhatikan teks di samping ikon pin peta (lokasi/venue), simbol "@" diikuti nama tempat (mis. "@ Lapangan Rampal"), ikon kalender (tanggal), ikon jam (flag off / start), ikon Instagram/TikTok (sosmed), ikon WhatsApp/telepon (kontak), dan label di sekitar QR code ("Scan to Register", "Daftar", "Info", "Follow Us").
- INFERENSI KOTA CERDAS: Jika nama kota tidak tertulis eksplisit, simpulkan kota/kabupaten Indonesia dari: (a) nama landmark/venue terkenal (mis. GBK/Monas/SCBD/PIK/Ancol -> Jakarta, Lapangan Rampal/Ijen/Balaikota Malang -> Malang, Gedung Sate/Gasibu/Kiara Artha Park -> Bandung, Tugu/Mandala Krida/Kridosono/Prambanan -> Yogyakarta, Pakuwon/Tunjungan/Unair/Kenjeran -> Surabaya, Simpang Lima/Kota Lama -> Semarang, Manahan/Mangkunegaran/Solo -> Surakarta, Sanur/Renon/Puputan -> Denpasar, Kuta/Nusa Dua/Canggu/Jimbaran/GWK -> Badung, ICE BSD/The Breeze/QBIG -> Tangerang, Summarecon Bekasi -> Bekasi, Sentul/Kebun Raya -> Bogor, Pantai Losari -> Makassar), (b) nama event (mis. "Solo Run" -> Surakarta, "Jogja Fun Run" -> Yogyakarta, "Borobudur Marathon" -> Magelang), (c) logo Pemkot/Pemkab/Dispora/Polres, alamat, atau URL/QR.
- PEMANFAATAN QR CODE: Jika daftar link QR diberikan di atas, cocokkan setiap link QR dengan konteks label di dekat QR pada poster:
  * Link pendaftaran / formulir / tiket (mis. bit.ly, forms.gle, loket.com, kiostix, ruanglari, yesplis, artatix, eventbrite, website daftar, linktr.ee) -> masukkan ke "registration_link".
  * Link Instagram / Facebook / TikTok -> masukkan ke "social_media_link".
  * Link wa.me / api.whatsapp.com -> ekstrak nomor WA rapi ke "organizer_contact" (kecuali sudah ada nomor kontak utama lain yang lebih jelas).
  * Jika hanya ada 1 link QR berupa URL pendaftaran/website umum, prioritaskan ke "registration_link".

Aturan field JSON wajib:
1. "name": Nama resmi event lari sesuai poster (rapi dengan Title Case yang natural, jangan ALL CAPS semua kecuali singkatan seperti GBK, UI, ITS, TNI, HUT, RI).
2. "event_date": Tanggal pelaksanaan format "YYYY-MM-DD". Pahami singkatan bulan Indonesia & Inggris (Jan, Feb, Mar, Apr, Mei/May, Jun, Jul, Agu/Agt/Aug, Sep, Okt/Oct, Nov, Des/Dec) dan tahun singkat ('26 -> 2026). Jika hanya ada tanggal & bulan tanpa tahun, gunakan tahun terdekat yang belum lewat dari {$today}. Kembalikan null hanya jika tanggal sama sekali tidak terlihat.
3. "start_time": Jam flag-off / start paling awal dalam format 24 jam "HH:MM" (contoh "05:30" dari "05.30 WIB", "5:30 AM", atau "Flag Off 06.00 WITA"). Kembalikan null jika tidak tertera.
4. "city_name": Nama kota atau kabupaten di Indonesia (contoh "Jakarta Selatan", "Bandung", "Malang", "Surakarta", "Yogyakarta", "Surabaya", "Denpasar", "Badung", "Tangerang"). Gunakan inferensi cerdas jika landmark/judul jelas menunjukkan kotanya.
5. "location_name": Nama venue / lokasi start-finish utama (contoh "Lapangan Rampal", "GBK Senayan", "Alun-Alun Bandung", "Pantai Sanur"). Perhatikan teks berfont latin/sambung atau di dekat ikon pin. Jika hanya nama kawasan/jalan/kota yang tertera, tetap isi agar kolom lokasi tidak kosong.
6. "location_address": Alamat lengkap venue jika tertulis di poster (jalan, nomor, kecamatan, kota/provinsi). Jika hanya ada venue dan kota, gabungkan menjadi alamat ringkas yang jelas (mis. "Lapangan Rampal, Kota Malang, Jawa Timur"). Kembalikan null jika lokasi sama sekali tidak diketahui.
7. "race_type_name": Pilih SATU yang paling cocok dari daftar Jenis Lomba tersedia (misal "Road Run", "Trail Run", "Fun Run", "Marathon", "Virtual Run", dll.), atau simpulkan dari karakter event (mis. "Fun Run" untuk 3K/5K santai, "Trail Run" jika lintas alam/gunung, "Road Run" untuk lomba jalan raya umum).
8. "distances": Array string semua kategori jarak yang terlihat di poster (contoh ["5K", "10K", "21K"]). Normalisasikan: "Half Marathon"/"21.1K"/"HM" -> "21K", "Full Marathon"/"42.2K"/"FM" -> "42K", "5 KM"/"5Km" -> "5K", "Fun Walk 3K" -> "3K". Kembalikan [] jika tidak ada.
9. "organizer_name": Nama penyelenggara / EO / komunitas / instansi / brand utama jika tertera, atau null.
10. "organizer_contact": Nomor HP/WA/telepon kontak panitia jika tertera di poster atau dari link QR wa.me (format rapi seperti "0812-3456-7890" atau "+6281234567890"), atau null.
11. "registration_link": URL pendaftaran dari teks poster ATAU dari hasil baca QR Code di atas. Pastikan lengkap dengan https:// jika memungkinkan. Kembalikan null jika tidak ada sama sekali.
12. "social_media_link": URL atau handle Instagram/sosmed resmi (contoh "@eventrun.id" atau "https://instagram.com/...") dari teks poster atau QR Code, atau null.
13. "description_html": Buat deskripsi event yang informatif, natural, profesional, dan siap terbit dalam Bahasa Indonesia menggunakan HTML bersih (<p>, <h4>, <ul>, <li>, <strong>). Rangkum informasi penting yang benar-benar ada di poster: gambaran acara, hari/tanggal & jam start, lokasi/venue, kategori jarak, biaya pendaftaran/early bird/periode registrasi (jika tertera), fasilitas race pack/jersey/medali/BIB/refreshment/hadiah/doorprize (jika tertera), serta informasi pendaftaran/kontak. DILARANG mengarang harga, hadiah, atau fakta yang tidak ada di poster. DILARANG memakai emoji.
14. "error": Hanya isi string error jika gambar benar-benar rusak/buram total atau jelas bukan poster/banner event. Jika valid, isi null.

Kembalikan HANYA objek JSON valid dengan key persis:
{"name":null,"event_date":null,"start_time":null,"city_name":null,"location_name":null,"location_address":null,"race_type_name":null,"distances":[],"organizer_name":null,"organizer_contact":null,"registration_link":null,"social_media_link":null,"description_html":null,"error":null}
PROMPT;

        $primaryModel = trim((string) (config('services.openai.vision_model') ?: 'gpt-6-luna'));
        $modelsToTry = array_values(array_unique(array_filter([$primaryModel, 'gpt-6-luna'])));

        $lastError = 'Gagal membaca gambar poster melalui OpenAI.';

        $userInstruction = 'Baca poster/banner event lari ini dengan teliti (termasuk teks dengan font latin/sambung/kaligrafi/dekoratif, ikon lokasi/tanggal/jam, serta daftar QR link jika ada), ekstrak seluruh detail event, dan buat deskripsi HTML berbahasa Indonesia yang rapi sesuai aturan JSON.';
        if (! empty($qrLinks)) {
            $userInstruction .= "\n\nQR Code yang terdeteksi dari gambar ini:\n- " . implode("\n- ", $qrLinks);
        }

        foreach ($modelsToTry as $model) {
            $payload = [
                'model' => $model,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    [
                        'role' => 'system',
                        'content' => $systemPrompt,
                    ],
                    [
                        'role' => 'user',
                        'content' => [
                            [
                                'type' => 'text',
                                'text' => $userInstruction,
                            ],
                            [
                                'type' => 'image_url',
                                'image_url' => [
                                    'url' => $base64DataUri,
                                    'detail' => 'high',
                                ],
                            ],
                        ],
                    ],
                ],
            ];

            if ($this->supportsTemperature($model)) {
                $payload['temperature'] = 0.2;
                $payload['max_tokens'] = 1800;
            } else {
                $payload['max_completion_tokens'] = 1800;
            }

            try {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])->timeout(min(90, $this->timeout))->post($this->chatCompletionsUrl, $payload);

                if (! $response->successful() && $this->isUnsupportedTemperatureError($response) && array_key_exists('temperature', $payload)) {
                    unset($payload['temperature']);
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $this->apiKey,
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json',
                    ])->timeout(min(90, $this->timeout))->post($this->chatCompletionsUrl, $payload);
                }

                if ($response->successful()) {
                    $content = data_get($response->json(), 'choices.0.message.content');
                    if (is_string($content) && trim($content) !== '') {
                        $content = preg_replace('/^```json\s*/i', '', trim($content));
                        $content = preg_replace('/```$/', '', trim($content));
                        $decoded = json_decode(trim($content), true);
                        if (is_array($decoded)) {
                            $decoded['_model'] = $model;
                            return $decoded;
                        }
                    }
                    $lastError = 'Format respons AI tidak valid.';
                    continue;
                }

                $errMsg = data_get($response->json(), 'error.message') ?: trim((string) $response->body());
                $lastError = 'OpenAI API error (' . $response->status() . '): ' . mb_substr((string) $errMsg, 0, 300);
                Log::warning("OpenAiService extractEventFromBanner failed on model {$model}: {$lastError}");

                // Only retry next fallback model if model error or server error
                if (! in_array($response->status(), [400, 404, 429, 500, 502, 503], true)) {
                    break;
                }
            } catch (\Throwable $e) {
                $lastError = 'Koneksi ke OpenAI gagal: ' . $e->getMessage();
                Log::warning("OpenAiService extractEventFromBanner exception on model {$model}: " . $e->getMessage());
            }
        }

        throw new \RuntimeException($lastError);
    }

    /**
     * Extract participant identity data from Indonesian KTP, KIA, or SIM image (or raw OCR text)
     * using OpenAI vision model (gpt-6-luna).
     * Image is processed in-memory only and never persisted.
     */
    public function extractIdentityDocument(?string $base64DataUri, ?string $rawText = null): array
    {
        if (empty($this->apiKey)) {
            throw new \RuntimeException('Konfigurasi OpenAI API Key belum tersedia pada server.');
        }

        $systemPrompt = <<<'PROMPT'
Anda adalah sistem OCR dokumen identitas resmi Indonesia yang sangat presisi untuk formulir pendaftaran event lari.
Dokumen yang didukung:
1. e-KTP (Kartu Tanda Penduduk Indonesia)
2. KIA (Kartu Identitas Anak Indonesia)
3. SIM (Surat Izin Mengemudi Indonesia: SIM A, B1, B2, C, D)

Tugas Anda adalah membaca gambar (atau teks hasil OCR) dan mengembalikan HANYA objek JSON murni valid (tanpa markdown code block).

Aturan ekstraksi wajib:
1. "document_type": Salah satu dari "KTP", "KIA", "SIM", atau null jika tidak pasti.
2. "nik": Nomor identitas utama hanya angka/digit tanpa spasi atau tanda strip.
   - Untuk KTP / KIA: ambil 16 digit NIK.
   - Untuk SIM: ambil nomor SIM (biasanya 12-16 digit angka).
   - Koreksi typo OCR umum pada angka (O/o -> 0, I/l -> 1, S -> 5 jika jelas di deretan angka).
3. "name": Nama lengkap sesuai kartu. Format rapi menggunakan Title Case (contoh: "Budi Santoso", bukan "BUDI SANTOSO"). Jangan mengarang teks yang tidak tertulis.
4. "date_of_birth": Tanggal lahir format baku "YYYY-MM-DD".
   - Contoh: "JAKARTA, 17-08-1995" -> "1995-08-17".
   - Contoh: "05-03-2012" -> "2012-03-05".
   - Kembalikan null jika tanggal lahir tidak terlihat atau tidak valid.
5. "gender": Kembalikan "male" jika tertulis LAKI-LAKI / PRIA / L, atau "female" jika tertulis PEREMPUAN / WANITA / P. Kembalikan null jika tidak tertera.
6. "address": Alamat lengkap yang tertulis di kartu (gabungkan Jalan/Dusun/Perumahan + RT/RW + Kel/Desa + Kecamatan + Kab/Kota jika tertera) menjadi satu kalimat rapi yang mudah dibaca, maksimal 450 karakter.
7. "blood_type": Salah satu dari "A", "B", "AB", "O" jika tertulis jelas di kartu (contoh Gol. Darah: O -> "O"). Kembalikan null jika tertulis "-", tidak diketahui, atau tidak tertera.
8. "error": Hanya isi pesan singkat Bahasa Indonesia jika gambar benar-benar buram total, terpotong parah, atau jelas bukan KTP/KIA/SIM Indonesia. Jika berhasil membaca minimal 1 field valid, isi null.

Kembalikan HANYA objek JSON valid dengan key persis:
{"document_type":null,"nik":null,"name":null,"date_of_birth":null,"gender":null,"address":null,"blood_type":null,"error":null}
PROMPT;

        if ($base64DataUri) {
            $userContent = [
                [
                    'type' => 'text',
                    'text' => 'Baca dokumen identitas Indonesia (KTP, KIA, atau SIM) pada gambar ini secara teliti dan ekstrak seluruh data yang terbaca ke format JSON sesuai aturan.',
                ],
                [
                    'type' => 'image_url',
                    'image_url' => [
                        'url' => $base64DataUri,
                        'detail' => 'high',
                    ],
                ],
            ];
        } else {
            $userContent = "Ekstrak data KTP/KIA/SIM Indonesia dari teks berikut sesuai aturan JSON:\n---\n" . trim((string) $rawText) . "\n---";
        }

        $configuredVision = trim((string) (config('services.openai.vision_model') ?: 'gpt-6-luna'));
        $modelsToTry = array_values(array_unique(array_filter([$configuredVision, 'gpt-6-luna'])));
        $lastError = 'Gagal membaca gambar identitas melalui OpenAI.';

        foreach ($modelsToTry as $model) {
            $payload = [
                'model' => $model,
                'response_format' => ['type' => 'json_object'],
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userContent],
                ],
            ];

            if ($this->supportsTemperature($model)) {
                $payload['temperature'] = 0.0;
                $payload['max_tokens'] = 450;
            } else {
                $payload['max_completion_tokens'] = 450;
            }

            try {
                $response = Http::withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ])->timeout(45)->post($this->chatCompletionsUrl, $payload);

                if (! $response->successful() && $this->isUnsupportedTemperatureError($response) && array_key_exists('temperature', $payload)) {
                    unset($payload['temperature']);
                    $response = Http::withHeaders([
                        'Authorization' => 'Bearer ' . $this->apiKey,
                        'Content-Type' => 'application/json',
                        'Accept' => 'application/json',
                    ])->timeout(45)->post($this->chatCompletionsUrl, $payload);
                }

                if ($response->successful()) {
                    $content = data_get($response->json(), 'choices.0.message.content');
                    if (is_string($content) && trim($content) !== '') {
                        $content = preg_replace('/^```json\s*/i', '', trim($content));
                        $content = preg_replace('/```$/', '', trim($content));
                        $decoded = json_decode(trim($content), true);
                        if (is_array($decoded)) {
                            return $this->normalizeIdentityDocumentData($decoded, $model);
                        }
                    }
                    $lastError = 'Format respons AI tidak valid.';
                    continue;
                }

                $errMsg = data_get($response->json(), 'error.message') ?: trim((string) $response->body());
                $lastError = 'OpenAI API error (' . $response->status() . '): ' . mb_substr((string) $errMsg, 0, 260);
                Log::warning("OpenAiService extractIdentityDocument failed on model {$model}: {$lastError}");

                if (! in_array($response->status(), [400, 404, 429, 500, 502, 503], true)) {
                    break;
                }
            } catch (\Throwable $e) {
                $lastError = 'Koneksi ke layanan AI gagal: ' . $e->getMessage();
                Log::warning("OpenAiService extractIdentityDocument exception on model {$model}: " . $e->getMessage());
            }
        }

        throw new \RuntimeException($lastError);
    }

    private function normalizeIdentityDocumentData(array $raw, string $model): array
    {
        $docTypeRaw = strtoupper(trim((string) ($raw['document_type'] ?? '')));
        $docType = in_array($docTypeRaw, ['KTP', 'KIA', 'SIM'], true) ? $docTypeRaw : null;

        $nikRaw = preg_replace('/[^0-9]/', '', (string) ($raw['nik'] ?? ''));
        $nik = ($nikRaw !== '' && strlen($nikRaw) >= 6) ? substr($nikRaw, 0, 20) : null;

        $nameRaw = trim(preg_replace('/\s+/', ' ', (string) ($raw['name'] ?? '')));
        $name = $nameRaw !== '' ? mb_substr($nameRaw, 0, 255) : null;

        $dobRaw = trim((string) ($raw['date_of_birth'] ?? ''));
        $dob = null;
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dobRaw)) {
            try {
                $parsed = Carbon::createFromFormat('Y-m-d', $dobRaw);
                if ($parsed && $parsed->isPast() && $parsed->year >= 1900) {
                    $dob = $parsed->format('Y-m-d');
                }
            } catch (\Throwable $e) {
                $dob = null;
            }
        }

        $genderRaw = strtolower(trim((string) ($raw['gender'] ?? '')));
        $gender = null;
        if (in_array($genderRaw, ['male', 'laki-laki', 'laki laki', 'pria', 'l'], true)) {
            $gender = 'male';
        } elseif (in_array($genderRaw, ['female', 'perempuan', 'wanita', 'p'], true)) {
            $gender = 'female';
        }

        $addressRaw = trim(preg_replace('/\s+/', ' ', (string) ($raw['address'] ?? '')));
        $address = $addressRaw !== '' ? mb_substr($addressRaw, 0, 500) : null;

        $bloodRaw = strtoupper(trim((string) ($raw['blood_type'] ?? '')));
        $bloodType = in_array($bloodRaw, ['A', 'B', 'AB', 'O'], true) ? $bloodRaw : null;

        $errorRaw = isset($raw['error']) && is_string($raw['error']) ? trim($raw['error']) : null;
        $error = ($errorRaw !== null && $errorRaw !== '') ? $errorRaw : null;

        return [
            'document_type' => $docType,
            'nik' => $nik,
            'name' => $name,
            'date_of_birth' => $dob,
            'gender' => $gender,
            'address' => $address,
            'blood_type' => $bloodType,
            'error' => $error,
            '_model' => $model,
        ];
    }

    /**
     * Rewrite running event descriptions in natural Indonesian without changing factual details.
     *
     * @return array{short_description: string, full_description: string, rewritten: bool}
     */
    public function rewriteEventDescription(
        string $name,
        string $dateLabel,
        string $location,
        string $shortDescription,
        string $fullDescription,
        string $model = 'gpt-6-luna'
    ): array {
        $fallback = [
            'short_description' => $shortDescription,
            'full_description' => $fullDescription,
            'rewritten' => false,
        ];

        $plainFull = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($fullDescription))));
        $plainShort = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($shortDescription))));

        if (empty($this->apiKey) || ($plainFull === '' && $plainShort === '')) {
            return $fallback;
        }

        // Keep input compact for low token cost
        $plainFull = mb_substr($plainFull, 0, 3500);
        $plainShort = mb_substr($plainShort, 0, 500);

        $systemMessage = 'Kamu adalah editor media lari Indonesia (RuangLari). Tugasmu menulis ulang (parafrase) deskripsi event lari agar unik dan natural tanpa plagiat. '
            . 'ATURAN KETAT: '
            . '1) DILARANG mengubah atau menghilangkan fakta penting: nama event, tanggal, hari, jam, lokasi, venue, kota, provinsi, alamat, kategori jarak, biaya/harga tiket, COT, penyelenggara, atau ketentuan pendaftaran. '
            . '2) DILARANG menambahkan fakta baru yang tidak ada di sumber. '
            . '3) Gunakan Bahasa Indonesia lugas, edukatif, natural seperti tulisan manusia. Hindari emoji, tanda pisah panjang berlebihan, dan kalimat klise promosi AI. '
            . '4) Keluarkan HANYA JSON valid dengan format: {"short_description":"...","full_description":"..."}. '
            . 'short_description berupa 1-2 kalimat teks polos (maks 220 karakter). full_description berupa HTML sederhana (<p>, <h3>, <ul>, <li>) tanpa tag <h1>/<html>/<body>.';

        $prompt = "Nama Event: {$name}\n"
            . "Tanggal Event: {$dateLabel}\n"
            . "Lokasi Event: {$location}\n"
            . "Ringkasan Asli: {$plainShort}\n"
            . "Deskripsi Asli:\n{$plainFull}";

        $payload = [
            'model' => $model,
            'messages' => [
                ['role' => 'system', 'content' => $systemMessage],
                ['role' => 'user', 'content' => $prompt],
            ],
            'response_format' => ['type' => 'json_object'],
        ];

        if ($this->supportsTemperature($model)) {
            $payload['temperature'] = 0.6;
        }

        try {
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $this->apiKey,
                'Content-Type' => 'application/json',
            ])->timeout(25)->post($this->chatCompletionsUrl, $payload);

            if (! $response->successful()) {
                Log::warning('OpenAI rewriteEventDescription failed', [
                    'status' => $response->status(),
                    'model' => $model,
                    'body' => mb_substr($response->body(), 0, 300),
                ]);
                return $fallback;
            }

            $content = (string) ($response->json('choices.0.message.content') ?? '');
            $content = trim(preg_replace('/^```json\s*|\s*```$/i', '', $content));
            $decoded = json_decode($content, true);

            if (! is_array($decoded)) {
                return $fallback;
            }

            $newShort = trim(strip_tags((string) ($decoded['short_description'] ?? '')));
            $newFull = trim((string) ($decoded['full_description'] ?? ''));

            if ($newShort === '' && $newFull === '') {
                return $fallback;
            }

            // Strip any accidental script/style tags from AI HTML
            $newFull = $newFull !== ''
                ? strip_tags($newFull, '<p><br><h3><h4><ul><ol><li><strong><b><em><i>')
                : $fullDescription;

            return [
                'short_description' => $newShort !== '' ? mb_substr($newShort, 0, 320) : $shortDescription,
                'full_description' => $newFull,
                'rewritten' => true,
            ];
        } catch (\Throwable $e) {
            Log::warning('OpenAI rewriteEventDescription exception: ' . $e->getMessage());
            return $fallback;
        }
    }
}
