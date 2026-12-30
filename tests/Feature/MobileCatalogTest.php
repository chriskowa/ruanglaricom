<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MobileCatalogTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'catalog_test', 'database.connections.catalog_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::statement('CREATE TABLE events (id INTEGER PRIMARY KEY, slug TEXT, name TEXT, status TEXT, is_active INT, city_id INT, race_type_id INT, start_at TEXT, created_at TEXT, event_kind TEXT, short_description TEXT, facilities TEXT, location_name TEXT)');
        DB::statement('CREATE TABLE race_categories (id INTEGER PRIMARY KEY, event_id INT, is_active INT, name TEXT, price_regular INT)');
        DB::statement('CREATE TABLE cities (id INTEGER PRIMARY KEY, name TEXT, province_id INT)');
        DB::statement('CREATE TABLE provinces (id INTEGER PRIMARY KEY, name TEXT)');
        DB::statement('CREATE TABLE race_types (id INTEGER PRIMARY KEY, slug TEXT)');
        DB::table('provinces')->insert(['id' => 1, 'name' => 'Jawa Timur']);
        DB::table('cities')->insert(['id' => 1, 'name' => 'Malang', 'province_id' => 1]);
        DB::table('race_types')->insert(['id' => 1, 'slug' => 'trail-run']);
        foreach (range(1, 34) as $id) {
            DB::table('events')->insert([
                'id' => $id, 'name' => "Race $id", 'slug' => "race-$id", 'status' => $id === 32 ? 'draft' : 'published',
                'is_active' => $id !== 33, 'city_id' => 1, 'race_type_id' => 1, 'event_kind' => 'managed',
                'start_at' => $id === 34 ? '2035-03-01 00:00:00' : '2035-02-01 04:00:00',
            ]);
        }
        DB::table('race_categories')->insert([
            ['id' => 1, 'event_id' => 1, 'name' => '5K', 'price_regular' => 150000, 'is_active' => 1],
            ['id' => 2, 'event_id' => 1, 'name' => '10K', 'price_regular' => 0, 'is_active' => 0],
            ['id' => 3, 'event_id' => 2, 'name' => '5K', 'price_regular' => 0, 'is_active' => 1],
        ]);
    }

    public function test_month_calendar_counts_all_pages_and_respects_filters(): void
    {
        $this->getJson('/api/v1/events?month=2035-02&per_page=15&page=3')->assertOk()
            ->assertJsonPath('data.pagination.total', 31)->assertJsonPath('data.events.0.slug', 'race-31');
        $this->getJson('/api/v1/events-calendar?month=2035-02&per_page=15')->assertOk()
            ->assertJsonPath('data.days', [['date' => '2035-02-01', 'count' => 31]]);
        $this->getJson('/api/v1/events-calendar?month=2035-02&category=5K')->assertOk()
            ->assertJsonPath('data.days.0.count', 2);
        $this->getJson('/api/v1/events?month=2035-13')->assertUnprocessable();
        $this->getJson('/api/v1/events?per_page=99999')->assertUnprocessable();
    }

    public function test_detail_visibility_price_and_city_contract(): void
    {
        $this->getJson('/api/v1/events/race-32')->assertNotFound();
        $this->getJson('/api/v1/events/33')->assertNotFound();
        $this->getJson('/api/v1/events/race-1')->assertOk()->assertJsonPath('data.price_from', 150000)
            ->assertJsonCount(1, 'data.categories')->assertJsonPath('data.terrain', 'Trail')
            ->assertJsonPath('data.local_date', '2035-02-01')->assertJsonPath('data.registration_mode', 'internal');
        $this->getJson('/api/v1/events/2')->assertOk()->assertJsonPath('data.price_from', 0);
        $this->getJson('/api/v1/events/3')->assertOk()->assertJsonPath('data.price_from', null);
        $this->getJson('/api/v1/cities?search=Mal')->assertOk()->assertJsonPath('data.cities.0.province', 'Jawa Timur');
    }
}
