<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MobileAccountTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'account_test', 'database.connections.account_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ], 'cache.default' => 'array']);
        Notification::fake();
        DB::statement('CREATE TABLE users (id INTEGER PRIMARY KEY, email TEXT UNIQUE, name TEXT, role TEXT, username TEXT, password TEXT, is_active INTEGER, phone TEXT, gender TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE personal_access_tokens (id INTEGER PRIMARY KEY, tokenable_type TEXT, tokenable_id INTEGER, name TEXT, token TEXT, abilities TEXT, last_used_at TEXT, expires_at TEXT, created_at TEXT, updated_at TEXT)');
        DB::statement('CREATE TABLE password_reset_tokens (email TEXT PRIMARY KEY, token TEXT, created_at TEXT)');
    }

    public function test_account_lifecycle_and_current_session_logout(): void
    {
        $data = ['name' => 'Tester', 'email' => 'runner@example.test', 'password' => 'demo-local-123'];
        $a = $this->postJson('/api/v1/auth/register', $data)->assertCreated()
            ->assertJsonPath('data.user.email', $data['email'])->json('data.token');
        $this->postJson('/api/v1/auth/register', ['email' => strtoupper($data['email'])] + $data)
            ->assertUnprocessable();
        $b = $this->postJson('/api/v1/auth/login', $data)->assertOk()->json('data.token');
        $this->withToken($b)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.name', 'Tester');
        $this->withToken($b)->postJson('/api/v1/auth/logout')->assertOk();
        $this->withToken($b)->getJson('/api/v1/me')->assertUnauthorized();
        $this->withToken($a)->getJson('/api/v1/me')->assertOk();
        $user = User::firstOrFail();
        $user->update(['is_active' => false]);
        $this->withToken($a)->getJson('/api/v1/me')->assertForbidden();
    }

    public function test_reset_notifies_only_existing_account_with_same_public_response(): void
    {
        $user = User::create(['email' => 'runner@example.test', 'name' => 'Runner']);
        $missing = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'absent@example.test'])->assertOk();
        Notification::assertNothingSent();
        $this->postJson('/api/v1/auth/forgot-password', ['email' => $user->email])
            ->assertOk()->assertExactJson($missing->json());
        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_private_profile_rejects_missing_and_expired_sessions(): void
    {
        $this->getJson('/api/v1/me')->assertUnauthorized();
        $user = User::create(['email' => 'runner@example.test', 'name' => 'Runner', 'is_active' => true]);
        $session = $user->createToken('mobile-app');
        $session['accessToken']->update(['expires_at' => now()->subMinute()]);
        $this->withToken($session['plainTextToken'])->getJson('/api/v1/me')->assertUnauthorized();
    }

    private function plans(): array
    {
        DB::statement('CREATE TABLE programs (id INTEGER PRIMARY KEY, title TEXT, is_active INTEGER, program_json TEXT, duration_weeks INTEGER, is_self_generated INTEGER)');
        DB::statement('CREATE TABLE program_enrollments (id INTEGER PRIMARY KEY, program_id INTEGER, runner_id INTEGER, status TEXT, start_date TEXT, reschedule_history TEXT, payment_status TEXT)');
        DB::statement('CREATE TABLE program_session_tracking (id INTEGER PRIMARY KEY, enrollment_id INTEGER, session_day INTEGER, status TEXT, rescheduled_date TEXT, completed_at TEXT, rpe INTEGER, notes TEXT, created_at TEXT, updated_at TEXT, UNIQUE(enrollment_id, session_day))');
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-02-02 13:00:00'));
        DB::table('programs')->insert([
            'id' => 1, 'title' => '10K', 'is_active' => 1, 'duration_weeks' => 2, 'is_self_generated' => 1,
            'program_json' => json_encode(['sessions' => [
                ['day' => 1, 'type' => 'easy_run', 'distance' => 5, 'target_pace' => '6:00', 'duration' => '00:30:00'],
                ['day' => 2, 'type' => 'rest'],
                ['day' => 3, 'type' => 'interval', 'blocks' => ['Pemanasan', 'Inti'], 'status' => 'completed'],
                ['day' => 4, 'type' => 'long_run'],
                ['day' => 5, 'type' => 'race'],
                ['day' => 6, 'type' => 'easy_run'],
                ['day' => 8, 'type' => 'tempo', 'description' => 'Materi berbayar'],
            ]]),
        ]);
        foreach (['A', 'B'] as $id => $name) {
            $user = User::create(['email' => $name.'@example.test', 'name' => $name, 'is_active' => true]);
            $tokens[] = $user->createToken()['plainTextToken'];
            DB::table('program_enrollments')->insert([
                'id' => $id + 1, 'runner_id' => $user->id, 'program_id' => 1, 'start_date' => '2027-01-31',
                'status' => 'active', 'payment_status' => $id ? 'paid' : 'pending',
                'reschedule_history' => json_encode(['deleted_session_days' => [6]]),
            ]);
        }
        DB::table('program_session_tracking')->insert(['enrollment_id' => 1, 'session_day' => 1, 'status' => 'pending', 'rescheduled_date' => '2027-02-02']);

        return $tokens;
    }

    public function test_active_program_is_private_and_uses_effective_dates(): void
    {
        [$a, $b] = $this->plans();
        $this->getJson('/api/v1/me/enrollments')->assertUnauthorized();
        $this->withToken($a)->getJson('/api/v1/me/enrollments?status=active')->assertOk()
            ->assertJsonCount(1, 'data.enrollments')->assertJsonPath('data.enrollments.0.id', 1)
            ->assertJsonPath('data.enrollments.0.progress.total', 3)
            ->assertJsonPath('data.enrollments.0.progress.percent', 0)
            ->assertJsonCount(5, 'data.enrollments.0.sessions')
            ->assertJsonPath('data.enrollments.0.sessions.1.scheduled_date', '2027-02-02')
            ->assertJsonPath('data.enrollments.0.sessions.1.actual_km', null)
            ->assertJsonPath('data.enrollments.0.sessions.2.blocks.0', 'Pemanasan')
            ->assertDontSee('Materi berbayar');
        $this->withToken($b)->getJson('/api/v1/me/enrollments')->assertOk()
            ->assertJsonPath('data.enrollments.0.id', 2)->assertSee('Materi berbayar');
        DB::table('program_enrollments')->where('id', 2)->update(['status' => 'cancelled']);
        $this->withToken($b)->getJson('/api/v1/me/enrollments')->assertJsonCount(0, 'data.enrollments');
    }

    public function test_program_completion_is_idempotent_and_owner_only(): void
    {
        [$a, $b] = $this->plans();
        $url = fn ($day) => "/api/v1/me/program-sessions/prog_1_d{$day}/completion";
        $this->withToken($b)->putJson($url(3))->assertNotFound();
        foreach ([2, 4, 5] as $day) {
            $this->withToken($a)->putJson($url($day))->assertUnprocessable();
        }
        foreach ([6, 8, 999] as $day) {
            $this->withToken($a)->putJson($url($day))->assertNotFound();
        }
        $this->withToken($a)->putJson($url(3), ['rpe' => 11, 'notes' => str_repeat('x', 501)])
            ->assertJsonValidationErrors(['rpe', 'notes']);
        $first = $this->withToken($a)->putJson($url(3), ['rpe' => 5, 'notes' => 'OK'])->assertOk()
            ->assertJsonPath('data.progress.percent', 33)->json('data.completed_at');
        $this->travel(3)->minutes();
        $this->withToken($a)->putJson($url(3), ['rpe' => 9])->assertOk()->assertJsonPath('data.completed_at', $first);
        $this->assertDatabaseHas('program_session_tracking', ['session_day' => 3, 'rpe' => 5, 'notes' => 'OK']);
        $this->withToken($a)->putJson($url(1))->assertOk()->assertJsonPath('data.progress.completed', 2);
        $this->assertDatabaseCount('program_session_tracking', 2);
    }
}
