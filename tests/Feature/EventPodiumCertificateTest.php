<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Participant;
use App\Models\RaceCategory;
use App\Models\Transaction;
use App\Models\User;
use App\Services\EventCertificateService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class EventPodiumCertificateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');

        Schema::dropAllTables();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('username')->nullable()->unique();
            $table->string('password')->default('secret');
            $table->string('role')->default('eo');
            $table->timestamps();
        });

        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('city_id')->nullable();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('template')->nullable();
            $table->string('location_name')->nullable();
            $table->string('logo_image')->nullable();
            $table->timestamp('start_at')->nullable();
            $table->boolean('requires_approval')->default(false);
            $table->boolean('is_active')->default(true);
            $table->json('premium_amenities')->nullable();
            $table->timestamps();
        });

        Schema::create('race_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id');
            $table->string('name');
            $table->integer('quota')->default(100);
            $table->timestamps();
        });

        Schema::create('event_packages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id');
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code');
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id');
            $table->foreignId('user_id')->nullable();
            $table->foreignId('coupon_id')->nullable();
            $table->string('public_ref')->nullable();
            $table->string('payment_status')->default('paid');
            $table->timestamps();
        });

        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id');
            $table->foreignId('event_package_id')->nullable();
            $table->foreignId('race_category_id')->nullable();
            $table->string('name');
            $table->string('bib_name')->nullable();
            $table->string('gender')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('id_card')->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('bib_number')->nullable();
            $table->string('blood_type')->nullable();
            $table->string('emergency_contact_name')->nullable();
            $table->string('emergency_contact_number')->nullable();
            $table->string('emergency_contact_relation')->nullable();
            $table->boolean('is_picked_up')->default(false);
            $table->boolean('isApproved')->default(true);
            $table->unsignedBigInteger('result_time_ms')->nullable();
            $table->unsignedTinyInteger('podium_position')->nullable();
            $table->string('podium_group', 60)->nullable();
            $table->string('podium_label', 120)->nullable();
            $table->timestamp('podium_verified_at')->nullable();
            $table->string('podium_verified_by', 100)->nullable();
            $table->timestamps();
        });
    }

    public function test_podium_verification_enforces_conflicts_and_supports_top_10(): void
    {
        $owner = User::create(['name' => 'EO', 'email' => 'eo@example.com']);
        $event = Event::create(['user_id' => $owner->id, 'name' => 'Beach Run 2026', 'slug' => 'beach-run-2026', 'template' => 'beach-theme', 'start_at' => now()]);
        $cat = RaceCategory::create(['event_id' => $event->id, 'name' => '10K', 'quota' => 500]);
        $tx = Transaction::create(['event_id' => $event->id, 'payment_status' => 'paid']);

        $p1 = Participant::create(['transaction_id' => $tx->id, 'race_category_id' => $cat->id, 'name' => 'Raka', 'bib_number' => '1001', 'gender' => 'male', 'is_picked_up' => true]);
        $p2 = Participant::create(['transaction_id' => $tx->id, 'race_category_id' => $cat->id, 'name' => 'Dimas', 'bib_number' => '1002', 'gender' => 'male', 'is_picked_up' => true]);

        $svc = new EventCertificateService;

        $res1 = $svc->savePodiumVerification($event, $p1, ['podium_position' => 1, 'podium_group' => 'Putra', 'result_time' => '00:41:25'], 'Admin');
        $this->assertTrue($res1['ok']);
        $this->assertSame('Juara 1 · 10K Putra', $p1->fresh()->podium_label);
        $this->assertSame(2485000, $p1->fresh()->result_time_ms);

        // Duplicate Juara 1 should conflict without force_replace
        $conflict = $svc->savePodiumVerification($event, $p2, ['podium_position' => 1, 'podium_group' => 'Putra'], 'Admin');
        $this->assertFalse($conflict['ok']);
        $this->assertTrue($conflict['conflict'] ?? false);

        // Position 5 (top 10) works cleanly
        $pos5 = $svc->savePodiumVerification($event, $p2, ['podium_position' => 5, 'podium_group' => 'Putra'], 'Admin');
        $this->assertTrue($pos5['ok']);
        $this->assertSame(5, $p2->fresh()->podium_position);

        // Force replace moves Juara 1 to Dimas and clears Raka
        $replaced = $svc->savePodiumVerification($event, $p2, ['podium_position' => 1, 'podium_group' => 'Putra', 'force_replace' => true], 'Admin');
        $this->assertTrue($replaced['ok']);
        $this->assertNull($p1->fresh()->podium_position);
        $this->assertSame(1, $p2->fresh()->podium_position);

        $svc->setPodiumVisibility($event, true);
        $this->assertTrue($svc->isPodiumSectionEnabled($event->fresh()));
    }

    public function test_certificate_download_requires_paid_and_picked_up_and_renders_valid_jpg(): void
    {
        $owner = User::create(['name' => 'EO', 'email' => 'eo2@example.com']);
        $event = Event::create([
            'user_id' => $owner->id,
            'name' => 'Clean Light Run',
            'slug' => 'clean-light-run',
            'template' => 'light-clean',
            'location_name' => 'Surabaya',
            'start_at' => now(),
        ]);
        $cat = RaceCategory::create(['event_id' => $event->id, 'name' => '5K', 'quota' => 300]);
        $txPaid = Transaction::create(['event_id' => $event->id, 'payment_status' => 'paid']);
        $txPending = Transaction::create(['event_id' => $event->id, 'payment_status' => 'pending']);

        $eligible = Participant::create([
            'transaction_id' => $txPaid->id,
            'race_category_id' => $cat->id,
            'name' => 'Siti Aminah',
            'email' => 'siti-secret@example.com',
            'phone' => '081234567890',
            'id_card' => '3578010000000001',
            'bib_number' => '2024',
            'gender' => 'female',
            'is_picked_up' => true,
            'podium_position' => 2,
            'podium_group' => 'Putri',
            'podium_label' => 'Juara 2 · 5K Putri',
        ]);
        Participant::create([
            'transaction_id' => $txPaid->id,
            'race_category_id' => $cat->id,
            'name' => 'Belum Ambil',
            'bib_number' => '2025',
            'is_picked_up' => false,
        ]);
        Participant::create([
            'transaction_id' => $txPending->id,
            'race_category_id' => $cat->id,
            'name' => 'Belum Bayar',
            'bib_number' => '2026',
            'is_picked_up' => true,
        ]);

        // Paid but NOT picked up -> 403
        $this->get('/event/clean-light-run/certificate/2025?format=story')->assertStatus(403);
        // Pending -> 404
        $this->get('/event/clean-light-run/certificate/2026?format=story')->assertStatus(404);

        // Eligible IG Story JPG (1080x1920)
        $storyRes = $this->get('/event/clean-light-run/certificate/2024?format=story');
        $storyRes->assertStatus(200)->assertHeader('Content-Type', 'image/jpeg');
        $storySize = getimagesizefromstring($storyRes->getContent());
        $this->assertSame(1080, $storySize[0]);
        $this->assertSame(1920, $storySize[1]);

        // Eligible Landscape JPG (1600x1131)
        $landRes = $this->get('/event/clean-light-run/certificate/2024?format=landscape');
        $landRes->assertStatus(200)->assertHeader('Content-Type', 'image/jpeg');
        $landSize = getimagesizefromstring($landRes->getContent());
        $this->assertSame(1600, $landSize[0]);
        $this->assertSame(1131, $landSize[1]);

        // Public BIB lookup hides private PII and omits empty finish time
        $lookup = $this->getJson('/api/events/clean-light-run/bib-check?bib=2024');
        $lookup->assertStatus(200)
            ->assertJsonPath('found', true)
            ->assertJsonPath('participant.certificate_eligible', true)
            ->assertJsonPath('participant.podium_position', 2)
            ->assertJsonPath('participant.result_time_formatted', null);
        $this->assertStringNotContainsString('siti-secret@example.com', $lookup->getContent());
        $this->assertStringNotContainsString('081234567890', $lookup->getContent());
        $this->assertStringNotContainsString('3578010000000001', $lookup->getContent());

        // Public podium JSON hides private PII
        $podium = $this->getJson('/api/events/clean-light-run/podium');
        $podium->assertStatus(200)->assertJsonPath('groups.5K · Putri.0.position', 2);
        $this->assertStringNotContainsString('siti-secret@example.com', $podium->getContent());
    }
}
