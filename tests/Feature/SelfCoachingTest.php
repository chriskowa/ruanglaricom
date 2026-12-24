<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SelfCoachingTest extends TestCase
{
    private const STATE = '{"state":{"edition":10,"profile":{"nick":"Nama Pribadi"},"plans":{},"checks":{},"sessions":[],"reviews":{},"races":{}},"draft":null}';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        Schema::create('users', function (Blueprint $table) {
            $table->id();
        });
        (require database_path('migrations/2026_12_24_000001_create_self_coaching_workspaces_table.php'))->up();
        $this->withoutVite();
    }

    private function asRole(string $role, int $id): void
    {
        DB::table('users')->insertOrIgnore(['id' => $id]);
        $user = new User;
        $user->setRawAttributes(['role' => $role, 'id' => $id, 'name' => 'Tester']);
        $this->actingAs($user);
    }

    public function test_both_endpoints_restrict_access_to_runner_and_coach(): void
    {
        $this->get('/self-coaching')->assertRedirect();
        $this->putJson('/self-coaching')->assertUnauthorized();
        foreach (['eo', 'admin', 'user'] as $id => $role) {
            $this->asRole($role, $id + 1);
            $this->get('/self-coaching')->assertForbidden();
            $this->putJson('/self-coaching')->assertForbidden();
        }
    }

    public function test_workspaces_are_private_encrypted_and_versioned(): void
    {
        $body = ['snapshot' => self::STATE, 'revision' => 0];
        foreach (['runner', 'coach'] as $id => $role) {
            $this->asRole($role, $id + 1);
            $this->get('/self-coaching')->assertOk()->assertViewHas('snapshot', '{}')
                ->assertViewHas('dashboard', $role.'.dashboard');
            $this->putJson('/self-coaching', $body + ['user_id' => 99])->assertUnprocessable();
            $this->putJson('/self-coaching', ['revision' => 0, 'snapshot' => '{}'])->assertUnprocessable();
            $this->putJson('/self-coaching', $body)->assertOk()->assertJsonPath('revision', 1);
            $this->putJson('/self-coaching', $body)->assertConflict();
            $this->putJson('/self-coaching', ['revision' => 1] + $body)->assertOk()->assertJsonPath('revision', 2);
            $this->putJson('/self-coaching', ['revision' => 1] + $body)->assertConflict();
            $this->get('/self-coaching')->assertOk()->assertViewHas('snapshot', self::STATE);
        }
        $this->assertDatabaseCount('self_coaching_workspaces', 2);
        foreach (DB::table('self_coaching_workspaces')->pluck('payload') as $encrypted) {
            $this->assertStringNotContainsString('Nama Pribadi', $encrypted);
        }
    }

    public function test_reading_state_is_validated_encrypted_and_persisted(): void
    {
        $this->asRole('runner', 7);
        $valid = '{"state":{"edition":10,"profile":{},"plans":{},"checks":{},"sessions":[],"reviews":{},"races":{}},"draft":null,"reading":{"last":"p07","read":["p02","p07"],"bookmarks":["p07"],"notes":{"p07":{"text":"Catatan rahasia zona","updated":"2026-12-24T12:00:00Z"}},"prefs":{"size":"lg","theme":"sepia"}}}';
        $bad = '{"state":null,"draft":null,"reading":{"notes":"bukan-objek"}}';
        $this->putJson('/self-coaching', ['revision' => 0, 'snapshot' => $bad])->assertUnprocessable();
        $this->putJson('/self-coaching', ['revision' => 0, 'snapshot' => $valid])->assertOk()->assertJsonPath('revision', 1);
        $this->get('/self-coaching')->assertOk()->assertViewHas('snapshot', $valid);
        $this->get('/self-coaching?lang=en')->assertOk()->assertViewHas('lang', 'en')->assertViewHas('hasEnglish', true);
        $this->get('/self-coaching')->assertOk()->assertViewHas('lang', 'en');
        $this->get('/self-coaching?lang=id')->assertOk()->assertViewHas('lang', 'id');
        $payload = DB::table('self_coaching_workspaces')->where('user_id', 7)->value('payload');
        $this->assertStringNotContainsString('Catatan rahasia zona', $payload);
    }
}

