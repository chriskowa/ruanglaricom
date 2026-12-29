<?php

namespace Tests\Feature;

use App\Models\CustomWorkout;
use App\Models\GarminConnection;
use App\Models\PersonalAccessToken;
use App\Models\Program;
use App\Models\ProgramEnrollment;
use App\Models\User;
use App\Models\UserActivity;
use App\Services\GarminService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GarminIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Isolated in-memory SQLite schema for fast, zero-side-effect tests
        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        Config::set('services.garmin.client_id', 'test-client-id');
        Config::set('services.garmin.client_secret', 'test-client-secret');
        Config::set('services.garmin.redirect', 'https://ruanglari.com/runner/garmin/callback');
        Config::set('services.garmin.webhook_secret', 'test-webhook-secret');

        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('username')->nullable()->unique();
            $table->string('password')->default('secret');
            $table->string('role')->default('runner');
            $table->decimal('weekly_km_target', 8, 2)->nullable();
            $table->decimal('weekly_volume', 8, 2)->nullable();
            $table->string('pb_5k')->nullable();
            $table->string('pb_10k')->nullable();
            $table->string('pb_hm')->nullable();
            $table->string('pb_fm')->nullable();
            $table->integer('pb_cooper')->nullable();
            $table->integer('pb_balke')->nullable();
            $table->json('audit_history')->nullable();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table) {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('garmin_connections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique();
            $table->string('garmin_id')->unique();
            $table->text('access_token');
            $table->text('refresh_token');
            $table->timestamp('expires_at');
            $table->timestamps();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coach_id')->nullable();
            $table->string('title');
            $table->string('slug')->nullable();
            $table->string('distance_target')->nullable();
            $table->json('program_json')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('program_enrollments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id');
            $table->foreignId('runner_id');
            $table->date('start_date');
            $table->date('target_race_date')->nullable();
            $table->string('status')->default('active');
            $table->json('reschedule_history')->nullable();
            $table->timestamps();
        });

        Schema::create('program_session_tracking', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id');
            $table->integer('session_day');
            $table->string('status')->default('pending');
            $table->date('rescheduled_date')->nullable();
            $table->timestamps();
        });

        Schema::create('custom_workouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('runner_id');
            $table->date('workout_date');
            $table->string('type');
            $table->json('workout_structure')->nullable();
            $table->timestamps();
        });

        Schema::create('strava_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->timestamp('start_date')->nullable();
            $table->integer('distance_m')->default(0);
            $table->timestamps();
        });

        Schema::create('user_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('title');
            $table->string('sport_type');
            $table->timestamp('start_time')->nullable();
            $table->timestamp('end_time')->nullable();
            $table->float('distance_km')->default(0);
            $table->integer('moving_time_s')->default(0);
            $table->integer('elapsed_time_s')->default(0);
            $table->integer('avg_pace_sec')->nullable();
            $table->float('avg_speed_kmh')->nullable();
            $table->float('elevation_gain_m')->nullable();
            $table->integer('calories')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_public')->default(false);
            $table->timestamps();
        });

        Schema::create('self_coaching_workspaces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique();
            $table->unsignedInteger('revision')->default(1);
            $table->longText('payload');
            $table->timestamps();
        });
    }

    public function test_authorization_url_uses_oauth2_pkce_s256(): void
    {
        $service = new GarminService;
        $url = $service->authorizationUrl('state-123', 'verifier-abc');

        $this->assertStringStartsWith('https://connect.garmin.com/oauth2Confirm?', $url);
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);

        $this->assertSame('code', $query['response_type']);
        $this->assertSame('test-client-id', $query['client_id']);
        $this->assertSame('state-123', $query['state']);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertSame(
            rtrim(strtr(base64_encode(hash('sha256', 'verifier-abc', true)), '+/', '-_'), '='),
            $query['code_challenge']
        );
    }

    public function test_build_workout_payload_and_ics_export(): void
    {
        $service = new GarminService;
        $this->assertNull($service->buildWorkoutPayload(['type' => 'rest'], '2026-12-29'));

        $tempo = $service->buildWorkoutPayload([
            'type' => 'tempo',
            'distance' => 10,
            'duration' => '52:00',
            'description' => 'Tempo 20 min di T pace',
        ], '2026-12-30', ['T' => '4:50']);

        $this->assertIsArray($tempo);
        $this->assertSame('RUNNING', $tempo['sport']);
        $steps = $tempo['segments'][0]['steps'];
        $this->assertCount(3, $steps);
        $this->assertSame('WARMUP', $steps[0]['intensity']);
        $this->assertSame('INTERVAL', $steps[1]['intensity']);
        $this->assertSame('PACE', $steps[1]['targetType']);
        $this->assertSame('COOLDOWN', $steps[2]['intensity']);

        $user = User::create(['name' => 'Raka', 'email' => 'raka@example.com']);
        $program = Program::create([
            'title' => 'Half Marathon 12W',
            'is_active' => true,
            'program_json' => [
                'sessions' => [
                    ['day' => 1, 'type' => 'easy_run', 'distance' => 6, 'duration' => '36:00', 'description' => 'Easy jog'],
                    ['day' => 2, 'type' => 'rest', 'description' => 'Rest day'],
                ],
            ],
        ]);
        $enrollment = ProgramEnrollment::create([
            'program_id' => $program->id,
            'runner_id' => $user->id,
            'start_date' => now()->format('Y-m-d'),
            'status' => 'active',
        ]);

        $ics = $service->buildIcsExport($enrollment);
        $this->assertStringContainsString('BEGIN:VCALENDAR', $ics);
        $this->assertStringContainsString('Easy Run (6 km)', $ics);
        $this->assertStringNotContainsString('Rest Day', $ics);
    }

    public function test_sync_enrollment_handles_success_and_forbidden_approval(): void
    {
        $user = User::create(['name' => 'Dina', 'email' => 'dina@example.com']);
        $link = new GarminConnection;
        $link->user_id = $user->id;
        $link->garmin_id = 'garmin-user-1';
        $link->access_token = 'fake-access';
        $link->refresh_token = 'fake-refresh';
        $link->expires_at = now()->addHour();
        $link->save();

        $program = Program::create([
            'title' => '10K Speed',
            'is_active' => true,
            'program_json' => [
                'sessions' => [
                    ['day' => 1, 'type' => 'easy_run', 'distance' => 5],
                    ['day' => 2, 'type' => 'rest'],
                ],
            ],
        ]);
        $enrollment = ProgramEnrollment::create([
            'program_id' => $program->id,
            'runner_id' => $user->id,
            'start_date' => now()->format('Y-m-d'),
            'status' => 'active',
        ]);

        Http::fake([
            'https://apis.garmin.com/training-api/workout/v2' => Http::response(['workoutId' => 98765], 200),
            'https://apis.garmin.com/training-api/schedule' => Http::response(['scheduleId' => 12345], 200),
        ]);

        $service = new GarminService;
        $ok = $service->syncEnrollment($link, $enrollment, 7);
        $this->assertSame(1, $ok['synced']);
        $this->assertSame(1, $ok['skipped']);
        $this->assertFalse($ok['requires_approval']);
    }

    public function test_sync_enrollment_reports_training_api_approval_required_on_403(): void
    {
        $user = User::create(['name' => 'Eko', 'email' => 'eko@example.com']);
        $link = new GarminConnection;
        $link->user_id = $user->id;
        $link->garmin_id = 'garmin-user-2';
        $link->access_token = 'fake-access';
        $link->refresh_token = 'fake-refresh';
        $link->expires_at = now()->addHour();
        $link->save();

        $program = Program::create([
            'title' => '10K Speed',
            'is_active' => true,
            'program_json' => [
                'sessions' => [
                    ['day' => 1, 'type' => 'easy_run', 'distance' => 5],
                ],
            ],
        ]);
        $enrollment = ProgramEnrollment::create([
            'program_id' => $program->id,
            'runner_id' => $user->id,
            'start_date' => now()->format('Y-m-d'),
            'status' => 'active',
        ]);

        Http::fake([
            'https://apis.garmin.com/training-api/workout/v2' => Http::response(['message' => 'Forbidden'], 403),
        ]);

        $service = new GarminService;
        $forbidden = $service->syncEnrollment($link, $enrollment, 7);
        $this->assertSame(0, $forbidden['synced']);
        $this->assertTrue($forbidden['requires_approval']);
    }

    public function test_watch_summary_endpoint_enforces_token_scope_and_sanitizes_payload(): void
    {
        $user = User::create([
            'name' => 'Budi',
            'email' => 'budi-private@example.com',
            'weekly_km_target' => 40,
        ]);

        CustomWorkout::create([
            'runner_id' => $user->id,
            'workout_date' => now()->addDays(10)->format('Y-m-d'),
            'type' => 'race',
            'workout_structure' => ['race_name' => 'Jakarta HM'],
        ]);

        $this->getJson('/api/v1/garmin/watch-summary')->assertStatus(401);

        $wrongScope = PersonalAccessToken::createToken($user, 'other', ['articles:read']);
        $this->withHeader('Authorization', 'Bearer '.$wrongScope['plainTextToken'])
            ->getJson('/api/v1/garmin/watch-summary')
            ->assertStatus(403);

        $watchToken = PersonalAccessToken::createToken($user, 'garmin-watch', ['garmin:watch']);
        $res = $this->withHeader('Authorization', 'Bearer '.$watchToken['plainTextToken'])
            ->getJson('/api/v1/garmin/watch-summary');

        $res->assertStatus(200)
            ->assertJsonPath('race.name', 'Jakarta HM')
            ->assertJsonPath('race.days', 10)
            ->assertJsonPath('week.target_km', 40);

        $this->assertStringNotContainsString('budi-private@example.com', $res->getContent());
    }

    public function test_activity_webhook_fails_closed_and_is_idempotent(): void
    {
        $user = User::create(['name' => 'Sari', 'email' => 'sari@example.com']);
        $link = new GarminConnection;
        $link->user_id = $user->id;
        $link->garmin_id = 'g-99';
        $link->access_token = 'tok';
        $link->refresh_token = 'ref';
        $link->expires_at = now()->addHour();
        $link->save();

        $payload = [
            'activities' => [[
                'userId' => 'g-99',
                'summaryId' => 'sum-001',
                'activityName' => 'Morning Easy Run',
                'activityType' => 'RUNNING',
                'startTimeInSeconds' => 1767000000,
                'durationInSeconds' => 1800,
                'distanceInMeters' => 5000,
                'averageSpeedInMetersPerSecond' => 2.778,
            ]],
        ];

        $this->withHeader('X-Garmin-Webhook-Secret', 'wrong')
            ->postJson('/api/v1/garmin/webhook/activities', $payload)
            ->assertStatus(403);

        $this->withHeader('X-Garmin-Webhook-Secret', 'test-webhook-secret')
            ->postJson('/api/v1/garmin/webhook/activities', $payload)
            ->assertStatus(200)
            ->assertJsonPath('saved', 1);

        // Replay must not duplicate
        $this->withHeader('X-Garmin-Webhook-Secret', 'test-webhook-secret')
            ->postJson('/api/v1/garmin/webhook/activities', $payload)
            ->assertStatus(200)
            ->assertJsonPath('saved', 0);

        $this->assertSame(1, UserActivity::where('user_id', $user->id)->count());

        Config::set('services.garmin.webhook_secret', '');
        $this->postJson('/api/v1/garmin/webhook/activities', $payload)->assertStatus(503);
    }

    public function test_self_coaching_connects_to_watch_summary_and_garmin_sync(): void
    {
        $user = User::create([
            'name' => 'Tania',
            'email' => 'tania@example.com',
            'weekly_km_target' => 35,
        ]);

        $today = now()->format('Y-m-d');
        $tomorrow = now()->addDay()->format('Y-m-d');
        $raceDate = now()->addDays(21)->format('Y-m-d');

        $workspace = [
            'state' => [
                'edition' => 10,
                'profile' => [
                    'distance' => '10K',
                    'race' => $raceDate,
                    'goal' => 'Sub 52',
                ],
                'plans' => [
                    now()->startOfWeek()->format('Y-m-d') => [
                        'phase' => 'Pengembangan',
                        'days' => [
                            $today => ['kind' => 'Kualitas', 'min' => 45, 'detail' => '4x1000m'],
                            $tomorrow => ['kind' => 'Libur', 'min' => ''],
                        ],
                    ],
                ],
                'checks' => [
                    $today => ['sign' => '0', 'pain' => '0', 'sleep' => '1', 'energy' => '0'],
                ],
            ],
        ];

        \Illuminate\Support\Facades\DB::table('self_coaching_workspaces')->insert([
            'user_id' => $user->id,
            'revision' => 1,
            'payload' => \Illuminate\Support\Facades\Crypt::encryptString(json_encode($workspace)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $service = new GarminService;
        $summary = $service->buildWatchSummary($user);

        $this->assertSame('self_coaching', $summary['source']);
        $this->assertSame('Pengembangan', $summary['phase']);
        $this->assertSame('RINGANKAN / LIBUR', $summary['advice']);
        $this->assertSame('Kualitas 45m', $summary['today']['title']);
        $this->assertSame('10K', $summary['race']['name']);
        $this->assertSame(21, $summary['race']['days']);

        $link = new GarminConnection;
        $link->user_id = $user->id;
        $link->garmin_id = 'g-sc-1';
        $link->access_token = 'tok';
        $link->refresh_token = 'ref';
        $link->expires_at = now()->addHour();
        $link->save();

        Http::fake([
            'https://apis.garmin.com/training-api/workout/v2' => Http::response(['workoutId' => 44444], 200),
            'https://apis.garmin.com/training-api/schedule' => Http::response(['scheduleId' => 55555], 200),
        ]);

        $sync = $service->syncSelfCoaching($link, $user, 7);
        $this->assertSame(1, $sync['synced']);
        $this->assertSame(1, $sync['skipped']); // Libur skipped
        $this->assertFalse($sync['requires_approval']);
    }
}
