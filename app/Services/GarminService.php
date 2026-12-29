<?php

namespace App\Services;

use App\Models\CustomWorkout;
use App\Models\GarminConnection;
use App\Models\ProgramEnrollment;
use App\Models\ProgramSessionTracking;
use App\Models\StravaActivity;
use App\Models\User;
use App\Models\UserActivity;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class GarminService
{
    private const USER = 'https://apis.garmin.com/wellness-api/rest/user/';
    private const TOKEN_URL = 'https://diauth.garmin.com/di-oauth2-service/oauth/token';
    private const AUTH_URL = 'https://connect.garmin.com/oauth2Confirm';
    private const WORKOUT_URL = 'https://apis.garmin.com/training-api/workout/v2';
    private const SCHEDULE_URL = 'https://apis.garmin.com/training-api/schedule';

    public static function enabled(): bool
    {
        return filled(config('services.garmin.client_id'))
            && filled(config('services.garmin.client_secret'))
            && filled(self::redirectUri());
    }

    public static function redirectUri(): ?string
    {
        $configured = config('services.garmin.redirect');
        if (filled($configured)) {
            return (string) $configured;
        }

        return Route::has('runner.garmin.callback') ? route('runner.garmin.callback') : null;
    }

    public static function trainingApiEnabled(): bool
    {
        return (bool) config('services.garmin.training_api_enabled', false);
    }

    public function authorizationUrl(string $state, string $verifier): string
    {
        $challenge = base64_encode(hash('sha256', $verifier, true));

        return self::AUTH_URL.'?'.http_build_query([
            'response_type' => 'code',
            'client_id' => config('services.garmin.client_id'),
            'redirect_uri' => self::redirectUri(),
            'state' => $state,
            'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr($challenge, '+/', '-_'), '='),
        ]);
    }

    private function tokens(GarminConnection $link, array $grant): void
    {
        $response = Http::asForm()->withoutRedirecting()->timeout(12)
            ->post(self::TOKEN_URL, $grant + [
                'client_id' => config('services.garmin.client_id'),
                'client_secret' => config('services.garmin.client_secret'),
            ]);

        if (! $response->successful()
            || ! is_string($response['access_token']) || blank($response['access_token'])
            || ! is_string($response['refresh_token']) || blank($response['refresh_token'])
            || (int) $response['expires_in'] <= 0) {
            throw new RuntimeException('Invalid Garmin token response (HTTP '.$response->status().')');
        }

        $link->access_token = $response['access_token'];
        $link->refresh_token = $response['refresh_token'];
        $link->expires_at = now()->addSeconds((int) $response['expires_in']);
    }

    public function freshToken(GarminConnection $link): string
    {
        if (! $link->expires_at || $link->expires_at->lte(now()->addMinute())) {
            $this->tokens($link, [
                'grant_type' => 'refresh_token',
                'refresh_token' => $link->refresh_token,
            ]);
            $link->save();
        }

        return (string) $link->access_token;
    }

    public function connect(int $userId, string $code, string $verifier): GarminConnection
    {
        $link = GarminConnection::firstOrNew(['user_id' => $userId]);
        $link->user_id = $userId;

        $this->tokens($link, [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'code_verifier' => $verifier,
            'redirect_uri' => self::redirectUri(),
        ]);

        $identity = Http::withToken($link->access_token)
            ->withoutRedirecting()
            ->timeout(12)
            ->get(self::USER.'id');

        if (! $identity->successful() || ! is_string($identity['userId']) || blank($identity['userId'])) {
            throw new RuntimeException('Invalid Garmin identity (HTTP '.$identity->status().')');
        }

        $link->garmin_id = $identity['userId'];
        $link->save();

        return $link;
    }

    public function disconnect(GarminConnection $link): void
    {
        try {
            $token = $this->freshToken($link);
            $response = Http::withToken($token)
                ->withoutRedirecting()
                ->timeout(12)
                ->delete(self::USER.'registration');

            if (! $response->successful() && $response->status() !== 404) {
                throw new RuntimeException('Garmin deauthorization failed (HTTP '.$response->status().')');
            }
        } finally {
            $link->delete();
        }
    }

    /**
     * Fetch user's granted Garmin Connect permissions (e.g. ACTIVITY_EXPORT, HEALTH_EXPORT, WORKOUT_IMPORT).
     */
    public function permissions(GarminConnection $link): array
    {
        $response = Http::withToken($this->freshToken($link))
            ->withoutRedirecting()
            ->timeout(12)
            ->get(self::USER.'permissions');

        if (! $response->successful()) {
            return [];
        }

        $body = $response->json();

        return is_array($body) ? array_values(array_filter($body, 'is_string')) : [];
    }

    public function hasTrainingWritePermission(array $permissions): bool
    {
        foreach ($permissions as $perm) {
            $upper = strtoupper($perm);
            if (str_contains($upper, 'WORKOUT') || str_contains($upper, 'TRAINING') || str_contains($upper, 'PARTNER_WRITE')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Create a structured running workout in Garmin Connect via Training API v2.
     */
    public function createWorkout(GarminConnection $link, array $payload): array
    {
        $response = Http::withToken($this->freshToken($link))
            ->acceptJson()
            ->asJson()
            ->withoutRedirecting()
            ->timeout(15)
            ->post(self::WORKOUT_URL, $payload);

        if ($response->status() === 401 || $response->status() === 403) {
            throw new RuntimeException('GARMIN_TRAINING_API_FORBIDDEN');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Gagal membuat workout di Garmin (HTTP '.$response->status().').');
        }

        return (array) $response->json();
    }

    /**
     * Schedule an existing Garmin workoutId onto a YYYY-MM-DD calendar date.
     */
    public function scheduleWorkout(GarminConnection $link, int|string $workoutId, string $date): array
    {
        $response = Http::withToken($this->freshToken($link))
            ->acceptJson()
            ->asJson()
            ->withoutRedirecting()
            ->timeout(15)
            ->post(self::SCHEDULE_URL, [
                'workoutId' => $workoutId,
                'date' => $date,
            ]);

        if ($response->status() === 401 || $response->status() === 403) {
            throw new RuntimeException('GARMIN_TRAINING_API_FORBIDDEN');
        }

        if (! $response->successful()) {
            throw new RuntimeException('Gagal menjadwalkan workout ke Garmin Calendar (HTTP '.$response->status().').');
        }

        return (array) $response->json();
    }

    public function deleteWorkout(GarminConnection $link, int|string $workoutId): void
    {
        $response = Http::withToken($this->freshToken($link))
            ->withoutRedirecting()
            ->timeout(12)
            ->delete(self::WORKOUT_URL.'/'.$workoutId);

        if (! $response->successful() && $response->status() !== 404) {
            throw new RuntimeException('Gagal menghapus workout dari Garmin (HTTP '.$response->status().').');
        }
    }

    /**
     * Push upcoming sessions from an active ProgramEnrollment to Garmin Connect Calendar.
     *
     * @return array{synced:int, skipped:int, errors:array<int,string>, requires_approval:bool, preview:array<int,array<string,mixed>>}
     */
    public function syncEnrollment(GarminConnection $link, ProgramEnrollment $enrollment, int $daysAhead = 14): array
    {
        $daysAhead = max(1, min(30, $daysAhead));
        $sessions = $this->upcomingEnrollmentSessions($enrollment, $daysAhead);
        $paces = $enrollment->runner?->training_paces;

        $synced = 0;
        $skipped = 0;
        $errors = [];
        $requiresApproval = false;
        $preview = [];

        foreach ($sessions as $entry) {
            $payload = $this->buildWorkoutPayload($entry['session'], $entry['date'], is_array($paces) ? $paces : null);
            if (! $payload) {
                $skipped++;

                continue;
            }

            $preview[] = [
                'date' => $entry['date'],
                'name' => $payload['workoutName'],
                'type' => (string) ($entry['session']['type'] ?? 'run'),
                'distance_km' => isset($entry['session']['distance']) ? (float) $entry['session']['distance'] : null,
            ];

            if ($requiresApproval) {
                continue;
            }

            try {
                $created = $this->createWorkout($link, $payload);
                $workoutId = $created['workoutId'] ?? null;
                if (! $workoutId) {
                    $errors[] = $entry['date'].': workoutId tidak dikembalikan oleh Garmin.';

                    continue;
                }

                $this->scheduleWorkout($link, $workoutId, $entry['date']);
                $synced++;
            } catch (RuntimeException $e) {
                if ($e->getMessage() === 'GARMIN_TRAINING_API_FORBIDDEN') {
                    $requiresApproval = true;
                    $errors[] = 'Aplikasi Garmin belum mendapat izin Training API (WORKOUT_IMPORT / PARTNER_WRITE) dari Garmin Connect Developer Portal.';
                } else {
                    $errors[] = $entry['date'].': '.$e->getMessage();
                }
            }
        }

        return [
            'synced' => $synced,
            'skipped' => $skipped,
            'errors' => $errors,
            'requires_approval' => $requiresApproval,
            'preview' => $preview,
        ];
    }

    /**
     * Convert a RuangLari session array into a Garmin Training API v2 structured workout payload.
     */
    public function buildWorkoutPayload(array $session, string $date, ?array $paces = null): ?array
    {
        $rawType = strtolower(trim((string) ($session['type'] ?? '')));
        if ($rawType === '' || $rawType === 'rest' || $rawType === 'off') {
            return null;
        }

        $distanceKm = isset($session['distance']) && is_numeric($session['distance']) ? (float) $session['distance'] : 0.0;
        $durationSec = $this->parseDurationSeconds($session['duration'] ?? null);
        $description = trim((string) ($session['description'] ?? ''));
        $label = trim((string) ($session['workout_name'] ?? ''));

        if ($label === '') {
            $label = match ($rawType) {
                'easy_run', 'easy' => 'Easy Run',
                'recovery', 'recovery_run' => 'Recovery Run',
                'long_run', 'long' => 'Long Run',
                'tempo', 'tempo_run', 'threshold' => 'Tempo Run',
                'interval', 'intervals' => 'Interval Session',
                'repetition', 'rep', 'strides' => 'Repetition / Speed',
                'marathon_pace', 'mp' => 'Marathon Pace',
                'fartlek' => 'Fartlek Run',
                'race' => 'Race Day',
                default => Str::title(str_replace(['_', '-'], ' ', $rawType)),
            };
        }

        $workoutName = Str::limit(
            sprintf('RL %s%s', $label, $distanceKm > 0 ? ' '.rtrim(rtrim(number_format($distanceKm, 1), '0'), '.').'K' : ''),
            50,
            ''
        );

        [$paceLowSec, $paceHighSec] = $this->targetPaceRangeSec($rawType, $paces);
        $target = [];
        if ($paceLowSec && $paceHighSec) {
            // Garmin Training API PACE target uses speed in m/s (lower speed = slower pace)
            $target = [
                'targetType' => 'PACE',
                'targetValueLow' => round(1000 / $paceHighSec, 3),
                'targetValueHigh' => round(1000 / $paceLowSec, 3),
            ];
        } else {
            $target = ['targetType' => 'OPEN'];
        }

        $intensity = match ($rawType) {
            'easy_run', 'easy', 'recovery', 'recovery_run', 'long_run', 'long' => 'ACTIVE',
            'tempo', 'tempo_run', 'threshold', 'interval', 'intervals', 'repetition', 'rep', 'fartlek', 'marathon_pace', 'mp', 'race' => 'INTERVAL',
            default => 'ACTIVE',
        };

        $steps = [];
        $order = 1;

        $needsWarmup = in_array($rawType, ['tempo', 'tempo_run', 'threshold', 'interval', 'intervals', 'repetition', 'rep', 'fartlek'], true);
        if ($needsWarmup) {
            $steps[] = [
                'type' => 'WorkoutStep',
                'stepOrder' => $order++,
                'intensity' => 'WARMUP',
                'durationType' => 'TIME',
                'durationValue' => 600,
                'targetType' => 'OPEN',
            ];
        }

        if ($distanceKm > 0) {
            $mainMeters = (int) round($distanceKm * 1000);
            if ($needsWarmup && $mainMeters > 3000) {
                $mainMeters -= 2000;
            }
            $steps[] = array_merge([
                'type' => 'WorkoutStep',
                'stepOrder' => $order++,
                'intensity' => $intensity,
                'durationType' => 'DISTANCE',
                'durationValue' => max(200, $mainMeters),
                'description' => Str::limit($description, 200, ''),
            ], $target);
        } elseif ($durationSec > 0) {
            $steps[] = array_merge([
                'type' => 'WorkoutStep',
                'stepOrder' => $order++,
                'intensity' => $intensity,
                'durationType' => 'TIME',
                'durationValue' => max(60, $durationSec),
                'description' => Str::limit($description, 200, ''),
            ], $target);
        } else {
            $steps[] = array_merge([
                'type' => 'WorkoutStep',
                'stepOrder' => $order++,
                'intensity' => $intensity,
                'durationType' => 'LAP_BUTTON',
                'durationValue' => null,
                'description' => Str::limit($description, 200, ''),
            ], $target);
        }

        if ($needsWarmup) {
            $steps[] = [
                'type' => 'WorkoutStep',
                'stepOrder' => $order++,
                'intensity' => 'COOLDOWN',
                'durationType' => 'TIME',
                'durationValue' => 600,
                'targetType' => 'OPEN',
            ];
        }

        return [
            'workoutName' => $workoutName,
            'description' => Str::limit($description !== '' ? $description : 'Program latihan RuangLari ('.$date.')', 512, ''),
            'sport' => 'RUNNING',
            'estimatedDurationInSecs' => $durationSec > 0 ? $durationSec : ($distanceKm > 0 ? (int) round($distanceKm * 360) : 1800),
            'segments' => [
                [
                    'segmentOrder' => 1,
                    'sport' => 'RUNNING',
                    'steps' => $steps,
                ],
            ],
        ];
    }

    /**
     * Collect upcoming scheduled sessions for an enrollment.
     *
     * @return array<int, array{date:string, day:int, session:array<string,mixed>, status:string}>
     */
    public function upcomingEnrollmentSessions(ProgramEnrollment $enrollment, int $daysAhead = 14): array
    {
        $program = $enrollment->program;
        $sessions = $program?->program_json['sessions'] ?? [];
        if (! is_array($sessions) || ! $enrollment->start_date) {
            return [];
        }

        $trackings = ProgramSessionTracking::where('enrollment_id', $enrollment->id)->get()->keyBy('session_day');
        $resHistory = is_array($enrollment->reschedule_history) ? $enrollment->reschedule_history : [];
        $deletedDays = $resHistory['deleted_session_days'] ?? [];

        $today = now()->startOfDay();
        $until = $today->copy()->addDays($daysAhead);
        $startDate = Carbon::parse($enrollment->start_date)->startOfDay();

        $out = [];
        foreach ($sessions as $session) {
            if (! is_array($session) || ! isset($session['day']) || ! is_numeric($session['day'])) {
                continue;
            }
            $day = (int) $session['day'];
            if (in_array($day, $deletedDays, true)) {
                continue;
            }

            $tracking = $trackings->get($day);
            $sessionDate = ($tracking && $tracking->rescheduled_date)
                ? Carbon::parse($tracking->rescheduled_date)->startOfDay()
                : $startDate->copy()->addDays($day - 1);

            if ($sessionDate->lt($today) || $sessionDate->gt($until)) {
                continue;
            }

            $out[] = [
                'date' => $sessionDate->format('Y-m-d'),
                'day' => $day,
                'session' => $session,
                'status' => (string) ($tracking->status ?? 'pending'),
            ];
        }

        usort($out, fn ($a, $b) => strcmp($a['date'], $b['date']));

        return $out;
    }

    /**
     * Build a compact (< 1 KB) watch summary payload for Connect IQ Glance / Background Service.
     * Merges active ProgramEnrollment and Self Coaching workspace (Self Coaching wins for today when present).
     * Contains NO secrets, tokens, email, or personal identity fields.
     */
    public function buildWatchSummary(User $user): array
    {
        $todayStr = now()->format('Y-m-d');
        $todaySession = null;
        $source = 'none';
        $advice = '';
        $phase = '';

        $enrollment = ProgramEnrollment::where('runner_id', $user->id)
            ->where('status', 'active')
            ->whereHas('program', fn ($q) => $q->where('is_active', true))
            ->with('program')
            ->latest('start_date')
            ->first();

        $scState = $this->readSelfCoachingState($user);
        $scSessions = $scState ? $this->selfCoachingSessions($scState, 7) : [];
        $scToday = null;
        foreach ($scSessions as $entry) {
            if ($entry['date'] === $todayStr) {
                $scToday = $entry;
                break;
            }
        }

        if ($scState) {
            $advice = $this->selfCoachingMorningCue($scState, $todayStr, $scToday['raw_kind'] ?? null);
        }

        // Prefer today's Self Coaching entry when present
        if ($scToday) {
            $s = $scToday['session'];
            $source = 'self_coaching';
            $phase = Str::limit((string) ($scToday['phase'] ?? ''), 18, '');
            $todaySession = [
                'date' => $scToday['date'],
                'title' => Str::limit((string) ($s['workout_name'] ?? $scToday['raw_kind']), 28, ''),
                'type' => (string) ($s['type'] ?? 'easy_run'),
                'km' => 0.0,
                'dur' => Str::limit((string) ($s['duration'] ?? ''), 12, ''),
                'status' => 'planned',
                'is_today' => true,
            ];
        }

        // Otherwise check active ProgramEnrollment
        if (! $todaySession && $enrollment) {
            $upcoming = $this->upcomingEnrollmentSessions($enrollment, 7);
            foreach ($upcoming as $entry) {
                if ($entry['date'] === $todayStr) {
                    $s = $entry['session'];
                    $rawType = strtolower(trim((string) ($s['type'] ?? 'run')));
                    $source = 'program';
                    $todaySession = [
                        'date' => $entry['date'],
                        'title' => Str::limit($this->shortSessionTitle($s, $rawType), 28, ''),
                        'type' => $rawType,
                        'km' => isset($s['distance']) && is_numeric($s['distance']) ? round((float) $s['distance'], 1) : 0.0,
                        'dur' => Str::limit((string) ($s['duration'] ?? ''), 12, ''),
                        'status' => $entry['status'],
                        'is_today' => true,
                    ];
                    break;
                }
            }

            if (! $todaySession && ! empty($upcoming)) {
                $next = $upcoming[0];
                $s = $next['session'];
                $rawType = strtolower(trim((string) ($s['type'] ?? 'run')));
                $source = 'program';
                $todaySession = [
                    'date' => $next['date'],
                    'title' => Str::limit($this->shortSessionTitle($s, $rawType), 28, ''),
                    'type' => $rawType,
                    'km' => isset($s['distance']) && is_numeric($s['distance']) ? round((float) $s['distance'], 1) : 0.0,
                    'dur' => Str::limit((string) ($s['duration'] ?? ''), 12, ''),
                    'status' => $next['status'],
                    'is_today' => false,
                ];
            }
        }

        // Fallback to next upcoming Self Coaching session if no ProgramEnrollment
        if (! $todaySession && ! empty($scSessions)) {
            $next = $scSessions[0];
            $s = $next['session'];
            $source = 'self_coaching';
            $phase = Str::limit((string) ($next['phase'] ?? ''), 18, '');
            $todaySession = [
                'date' => $next['date'],
                'title' => Str::limit((string) ($s['workout_name'] ?? $next['raw_kind']), 28, ''),
                'type' => (string) ($s['type'] ?? 'easy_run'),
                'km' => 0.0,
                'dur' => Str::limit((string) ($s['duration'] ?? ''), 12, ''),
                'status' => 'planned',
                'is_today' => false,
            ];
        }

        // Next race from custom workouts (race type), enrollment target_race_date, or Self Coaching profile.race
        $nextRace = CustomWorkout::where('runner_id', $user->id)
            ->where('type', 'race')
            ->whereDate('workout_date', '>=', $todayStr)
            ->orderBy('workout_date')
            ->first();

        $raceName = '';
        $raceDate = null;
        $daysToRace = -1;

        if ($nextRace && $nextRace->workout_date) {
            $raceName = Str::limit((string) ($nextRace->workout_structure['race_name'] ?? 'Race Day'), 22, '');
            $raceDate = $nextRace->workout_date->format('Y-m-d');
            $daysToRace = max(0, (int) now()->startOfDay()->diffInDays($nextRace->workout_date->copy()->startOfDay(), false));
        } elseif ($enrollment && $enrollment->target_race_date && $enrollment->target_race_date->gte(now()->startOfDay())) {
            $raceName = Str::limit((string) ($enrollment->program?->distance_target ?: $enrollment->program?->title ?: 'Race Day'), 22, '');
            $raceDate = $enrollment->target_race_date->format('Y-m-d');
            $daysToRace = max(0, (int) now()->startOfDay()->diffInDays($enrollment->target_race_date->copy()->startOfDay(), false));
        } elseif (! empty($scState['profile']['race']) && is_string($scState['profile']['race'])) {
            try {
                $scRace = Carbon::parse($scState['profile']['race'])->startOfDay();
                if ($scRace->gte(now()->startOfDay())) {
                    $label = trim((string) ($scState['profile']['distance'] ?? ''));
                    if ($label === '') {
                        $label = trim((string) ($scState['profile']['goal'] ?? 'Race Day'));
                    }
                    $raceName = Str::limit($label !== '' ? $label : 'Race Day', 22, '');
                    $raceDate = $scRace->format('Y-m-d');
                    $daysToRace = max(0, (int) now()->startOfDay()->diffInDays($scRace, false));
                }
            } catch (\Throwable $e) {
                // Ignore invalid date in profile
            }
        }

        // 7-day completed running distance from StravaActivity + UserActivity
        $since = now()->subDays(6)->startOfDay();
        $stravaMeters = (int) StravaActivity::where('user_id', $user->id)
            ->where('start_date', '>=', $since)
            ->sum('distance_m');
        $garminKm = (float) UserActivity::where('user_id', $user->id)
            ->where('start_time', '>=', $since)
            ->sum('distance_km');
        $doneKm = round(($stravaMeters / 1000) + $garminKm, 1);
        $targetKm = round((float) ($user->weekly_km_target ?: $user->weekly_volume ?: 30), 1);

        return [
            'v' => 2,
            'source' => $source,
            'phase' => $phase,
            'advice' => Str::limit($advice, 34, ''),
            'synced_at' => now()->format('Y-m-d\TH:i:sP'),
            'today' => $todaySession ?? [
                'date' => $todayStr,
                'title' => 'Rest / No Plan',
                'type' => 'rest',
                'km' => 0.0,
                'dur' => '',
                'status' => 'none',
                'is_today' => true,
            ],
            'week' => [
                'done_km' => $doneKm,
                'target_km' => $targetKm,
            ],
            'race' => [
                'name' => $raceName,
                'date' => $raceDate,
                'days' => $daysToRace,
            ],
        ];
    }

    /**
     * Decrypt and return the user's Self Coaching state (edition 10) safely.
     */
    public function readSelfCoachingState(User $user): ?array
    {
        if (! Schema::hasTable('self_coaching_workspaces')) {
            return null;
        }

        $record = DB::table('self_coaching_workspaces')
            ->where('user_id', $user->id)
            ->first();

        if (! $record || empty($record->payload)) {
            return null;
        }

        try {
            $json = Crypt::decryptString((string) $record->payload);
            $decoded = json_decode($json, true);
            $state = is_array($decoded) ? ($decoded['state'] ?? null) : null;

            return is_array($state) ? $state : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /**
     * Extract upcoming sessions from Self Coaching state.plans for the next N days.
     *
     * @return array<int, array{date:string, raw_kind:string, phase:string, session:array<string,mixed>}>
     */
    public function selfCoachingSessions(array $state, int $daysAhead = 14): array
    {
        $plans = $state['plans'] ?? [];
        if (! is_array($plans) || empty($plans)) {
            return [];
        }

        $today = now()->startOfDay();
        $until = $today->copy()->addDays(max(1, min(90, $daysAhead)));
        $out = [];

        foreach ($plans as $week) {
            if (! is_array($week) || empty($week['days']) || ! is_array($week['days'])) {
                continue;
            }
            $phase = (string) ($week['phase'] ?? '');

            foreach ($week['days'] as $date => $entry) {
                if (! is_string($date) || ! is_array($entry)) {
                    continue;
                }
                $rawKind = trim((string) ($entry['kind'] ?? ''));
                if ($rawKind === '') {
                    continue;
                }

                try {
                    $dayCarbon = Carbon::parse($date)->startOfDay();
                } catch (\Throwable $e) {
                    continue;
                }

                if ($dayCarbon->lt($today) || $dayCarbon->gt($until)) {
                    continue;
                }

                $mins = isset($entry['min']) && is_numeric($entry['min']) ? (int) $entry['min'] : 0;
                $mappedType = match ($rawKind) {
                    'Santai' => 'easy_run',
                    'Lari-jalan' => 'recovery',
                    'Kualitas' => 'tempo',
                    'Lari panjang' => 'long_run',
                    'Lomba' => 'race',
                    'Penguatan' => 'strength',
                    'Sepeda / lainnya' => 'cross_training',
                    'Libur' => 'rest',
                    default => 'easy_run',
                };

                $detail = trim((string) ($entry['detail'] ?? ''));
                $durationLabel = $mins > 0 ? $mins.' mnt' : '';
                $title = $rawKind.($mins > 0 ? ' '.$mins.'m' : '');

                $out[] = [
                    'date' => $dayCarbon->format('Y-m-d'),
                    'raw_kind' => $rawKind,
                    'phase' => $phase,
                    'session' => [
                        'type' => $mappedType,
                        'workout_name' => $title,
                        'duration' => $durationLabel,
                        'description' => $detail !== '' ? $detail : 'Self Coaching RuangLari ('.$rawKind.($phase !== '' ? ', '.$phase : '').')',
                    ],
                ];
            }
        }

        usort($out, fn ($a, $b) => strcmp($a['date'], $b['date']));

        return $out;
    }

    /**
     * Derive a concise morning coaching cue from Self Coaching daily check-in gates.
     */
    public function selfCoachingMorningCue(array $state, string $date, ?string $planKind = null): string
    {
        $c = is_array($state['checks'][$date] ?? null) ? $state['checks'][$date] : [];
        if (empty($c)) {
            return 'CEK PAGI DULU';
        }

        $sign = isset($c['sign']) ? (string) $c['sign'] : '';
        $pain = isset($c['pain']) ? (string) $c['pain'] : '';
        $sleep = isset($c['sleep']) ? (string) $c['sleep'] : '';
        $energy = isset($c['energy']) ? (string) $c['energy'] : '';
        $warm = isset($c['warm']) ? (string) $c['warm'] : '';
        $painScale = isset($c['painScale']) && is_numeric($c['painScale']) ? (int) $c['painScale'] : 0;

        if ($sign === '3') {
            return 'CEK MEDIS / STOP';
        }
        if ($sign === '2' || $pain === '2' || $warm === '2') {
            return 'HENTIKAN LATIHAN';
        }
        if ($sign === '1') {
            return 'ISTIRAHAT (SAKIT)';
        }
        if ($pain === '1' || $painScale > 0) {
            return 'TUNDA SESI NYERI';
        }
        if ($energy === '2' || $sleep === '2') {
            return 'PILIH PEMULIHAN';
        }
        if ($planKind === 'Libur') {
            return 'HARI LIBUR';
        }
        if ($warm === '1' || $energy === '1' || $sleep === '1') {
            return 'RINGANKAN / LIBUR';
        }
        if ($sign === '0' && $pain === '0' && $sleep === '0' && $energy === '0') {
            return 'GAS SESUAI JADWAL';
        }

        return 'CEK PAGI DULU';
    }

    /**
     * Push upcoming running sessions from Self Coaching state.plans to Garmin Connect Calendar.
     *
     * @return array{synced:int, skipped:int, errors:array<int,string>, requires_approval:bool, preview:array<int,array<string,mixed>>}
     */
    public function syncSelfCoaching(GarminConnection $link, User $user, int $daysAhead = 14): array
    {
        $state = $this->readSelfCoachingState($user);
        if (! $state) {
            return [
                'synced' => 0,
                'skipped' => 0,
                'errors' => ['Belum ada data program Self Coaching yang tersimpan.'],
                'requires_approval' => false,
                'preview' => [],
            ];
        }

        $entries = $this->selfCoachingSessions($state, max(1, min(30, $daysAhead)));
        $paces = $user->training_paces;

        $synced = 0;
        $skipped = 0;
        $errors = [];
        $requiresApproval = false;
        $preview = [];

        foreach ($entries as $entry) {
            $type = (string) ($entry['session']['type'] ?? '');
            if (in_array($type, ['rest', 'strength', 'cross_training'], true)) {
                $skipped++;

                continue;
            }

            $payload = $this->buildWorkoutPayload($entry['session'], $entry['date'], is_array($paces) ? $paces : null);
            if (! $payload) {
                $skipped++;

                continue;
            }

            $preview[] = [
                'date' => $entry['date'],
                'name' => $payload['workoutName'],
                'type' => $type,
                'duration' => (string) ($entry['session']['duration'] ?? ''),
            ];

            if ($requiresApproval) {
                continue;
            }

            try {
                $created = $this->createWorkout($link, $payload);
                $workoutId = $created['workoutId'] ?? null;
                if (! $workoutId) {
                    $errors[] = $entry['date'].': workoutId tidak dikembalikan oleh Garmin.';

                    continue;
                }
                $this->scheduleWorkout($link, $workoutId, $entry['date']);
                $synced++;
            } catch (RuntimeException $e) {
                if ($e->getMessage() === 'GARMIN_TRAINING_API_FORBIDDEN') {
                    $requiresApproval = true;
                    $errors[] = 'Aplikasi Garmin belum mendapat izin Training API (WORKOUT_IMPORT / PARTNER_WRITE).';
                } else {
                    $errors[] = $entry['date'].': '.$e->getMessage();
                }
            }
        }

        return [
            'synced' => $synced,
            'skipped' => $skipped,
            'errors' => $errors,
            'requires_approval' => $requiresApproval,
            'preview' => $preview,
        ];
    }

    /**
     * Generate RFC 5545 .ics calendar feed for any active enrollment (immediate fallback before Garmin Training API approval).
     */
    public function buildIcsExport(ProgramEnrollment $enrollment, ?Collection $trackings = null, int $daysAhead = 90): string
    {
        $upcoming = $this->upcomingEnrollmentSessions($enrollment, $daysAhead);
        $programTitle = (string) ($enrollment->program?->title ?? 'Program RuangLari');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//RuangLari//Training Program//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.$this->escapeIcs($programTitle),
        ];

        $stamp = now()->utc()->format('Ymd\THis\Z');
        foreach ($upcoming as $entry) {
            $s = $entry['session'];
            $rawType = strtolower(trim((string) ($s['type'] ?? 'run')));
            if ($rawType === 'rest' || $rawType === 'off') {
                continue;
            }

            $dateCompact = str_replace('-', '', $entry['date']);
            $nextCompact = Carbon::parse($entry['date'])->addDay()->format('Ymd');
            $summary = $this->shortSessionTitle($s, $rawType);
            if (! empty($s['distance'])) {
                $summary .= ' ('.$s['distance'].' km)';
            }
            $desc = trim((string) ($s['description'] ?? ''));
            if (! empty($s['duration'])) {
                $desc .= ($desc !== '' ? "\n" : '').'Durasi estimasi: '.$s['duration'];
            }

            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:rl-'.$enrollment->id.'-d'.$entry['day'].'-'.$dateCompact.'@ruanglari.com';
            $lines[] = 'DTSTAMP:'.$stamp;
            $lines[] = 'DTSTART;VALUE=DATE:'.$dateCompact;
            $lines[] = 'DTEND;VALUE=DATE:'.$nextCompact;
            $lines[] = 'SUMMARY:'.$this->escapeIcs($summary);
            if ($desc !== '') {
                $lines[] = 'DESCRIPTION:'.$this->escapeIcs($desc);
            }
            $lines[] = 'END:VEVENT';
        }

        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", $lines)."\r\n";
    }

    /**
     * Ingest Garmin Activity API push payload items into UserActivity (idempotent).
     *
     * @param  array<int, array<string, mixed>>  $activities
     */
    public function ingestActivityWebhook(array $activities): int
    {
        $saved = 0;

        foreach ($activities as $item) {
            if (! is_array($item)) {
                continue;
            }

            $garminUserId = (string) ($item['userId'] ?? '');
            $summaryId = (string) ($item['summaryId'] ?? $item['activityId'] ?? '');
            if ($garminUserId === '' || $summaryId === '') {
                continue;
            }

            $link = GarminConnection::where('garmin_id', $garminUserId)->first();
            if (! $link) {
                continue;
            }

            $tag = '[garmin:'.$summaryId.']';
            $exists = UserActivity::where('user_id', $link->user_id)
                ->where('notes', 'like', '%'.$tag.'%')
                ->exists();
            if ($exists) {
                continue;
            }

            $distanceM = (float) ($item['distanceInMeters'] ?? 0);
            $durationS = (int) ($item['durationInSeconds'] ?? 0);
            $startTs = isset($item['startTimeInSeconds']) ? (int) $item['startTimeInSeconds'] : time();
            $start = Carbon::createFromTimestamp($startTs);
            $avgSpeedMs = (float) ($item['averageSpeedInMetersPerSecond'] ?? 0);
            if ($avgSpeedMs <= 0 && $distanceM > 0 && $durationS > 0) {
                $avgSpeedMs = $distanceM / $durationS;
            }
            $avgPaceSec = $avgSpeedMs > 0 ? (int) round(1000 / $avgSpeedMs) : null;

            UserActivity::create([
                'user_id' => $link->user_id,
                'title' => Str::limit((string) ($item['activityName'] ?? 'Garmin Run'), 120, ''),
                'sport_type' => strtolower((string) ($item['activityType'] ?? 'running')),
                'start_time' => $start,
                'end_time' => $durationS > 0 ? $start->copy()->addSeconds($durationS) : null,
                'distance_km' => round($distanceM / 1000, 2),
                'moving_time_s' => $durationS,
                'elapsed_time_s' => $durationS,
                'avg_pace_sec' => $avgPaceSec,
                'avg_speed_kmh' => $avgSpeedMs > 0 ? round($avgSpeedMs * 3.6, 2) : null,
                'elevation_gain_m' => isset($item['totalElevationGainInMeters']) ? round((float) $item['totalElevationGainInMeters'], 1) : null,
                'calories' => isset($item['activeKilocalories']) ? (int) $item['activeKilocalories'] : null,
                'notes' => trim($tag.' Sinkronisasi otomatis Garmin Connect'),
                'is_public' => false,
            ]);

            $saved++;
        }

        return $saved;
    }

    private function shortSessionTitle(array $session, string $rawType): string
    {
        if (! empty($session['workout_name'])) {
            return (string) $session['workout_name'];
        }

        return match ($rawType) {
            'easy_run', 'easy' => 'Easy Run',
            'recovery', 'recovery_run' => 'Recovery Run',
            'long_run', 'long' => 'Long Run',
            'tempo', 'tempo_run', 'threshold' => 'Tempo Run',
            'interval', 'intervals' => 'Interval',
            'repetition', 'rep', 'strides' => 'Repetition',
            'marathon_pace', 'mp' => 'Marathon Pace',
            'fartlek' => 'Fartlek',
            'race' => 'Race Day',
            'rest', 'off' => 'Rest Day',
            default => Str::title(str_replace(['_', '-'], ' ', $rawType)),
        };
    }

    private function parseDurationSeconds(mixed $value): int
    {
        if (is_numeric($value)) {
            $num = (int) $value;

            return $num > 180 ? $num : $num * 60;
        }
        if (! is_string($value) || trim($value) === '') {
            return 0;
        }
        $v = trim($value);
        if (preg_match('/^(\d+):(\d{2}):(\d{2})$/', $v, $m)) {
            return ((int) $m[1] * 3600) + ((int) $m[2] * 60) + (int) $m[3];
        }
        if (preg_match('/^(\d+):(\d{2})$/', $v, $m)) {
            return ((int) $m[1] * 60) + (int) $m[2];
        }
        if (preg_match('/(\d+)\s*(min|menit|m)/i', $v, $m)) {
            return (int) $m[1] * 60;
        }

        return 0;
    }

    /**
     * @return array{0:int|null, 1:int|null} [fastPaceSecPerKm, slowPaceSecPerKm]
     */
    private function targetPaceRangeSec(string $rawType, ?array $paces): array
    {
        if (! is_array($paces) || empty($paces)) {
            return [null, null];
        }

        $key = match ($rawType) {
            'easy_run', 'easy', 'recovery', 'recovery_run', 'long_run', 'long' => 'E',
            'marathon_pace', 'mp' => 'M',
            'tempo', 'tempo_run', 'threshold' => 'T',
            'interval', 'intervals' => 'I',
            'repetition', 'rep' => 'R',
            default => null,
        };

        if (! $key || empty($paces[$key])) {
            return [null, null];
        }

        $center = $this->parseDurationSeconds((string) $paces[$key]);
        if ($center <= 120 || $center >= 900) {
            return [null, null];
        }

        $delta = $key === 'E' ? 20 : 10;

        return [max(120, $center - $delta), $center + $delta];
    }

    private function escapeIcs(string $value): string
    {
        return str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\;', '\,', '\n', '\n', '\n'],
            $value
        );
    }
}
