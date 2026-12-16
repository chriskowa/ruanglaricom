<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pacer_rates')) {
            Schema::create('pacer_rates', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pacer_id')->constrained('pacers')->cascadeOnDelete();
                $table->string('label', 80);
                $table->string('pricing_type', 20)->default('distance'); // distance, hourly, race_package
                $table->string('distance_code', 10)->nullable(); // 5k, 10k, hm, fm, custom
                $table->decimal('distance_km', 5, 2)->nullable();
                $table->unsignedInteger('duration_minutes')->nullable();
                $table->decimal('price', 12, 2);
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['pacer_id', 'is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('pacer_addons')) {
            Schema::create('pacer_addons', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pacer_rate_id')->constrained('pacer_rates')->cascadeOnDelete();
                $table->string('name', 80);
                $table->string('unit', 20)->default('per_race'); // per_race, per_hour
                $table->decimal('price', 12, 2);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['pacer_rate_id', 'is_active']);
            });
        }

        if (! Schema::hasTable('pacer_booking_addons')) {
            Schema::create('pacer_booking_addons', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pacer_booking_id')->constrained('pacer_bookings')->cascadeOnDelete();
                $table->foreignId('pacer_addon_id')->nullable()->constrained('pacer_addons')->nullOnDelete();
                $table->string('name', 80);
                $table->string('unit', 20)->default('per_race');
                $table->decimal('price', 12, 2);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('pacer_reviews')) {
            Schema::create('pacer_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pacer_booking_id')->unique()->constrained('pacer_bookings')->cascadeOnDelete();
                $table->foreignId('pacer_id')->constrained('pacers')->cascadeOnDelete();
                $table->foreignId('runner_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedTinyInteger('rating'); // 1..5
                $table->unsignedTinyInteger('pace_accuracy')->nullable(); // 1..5
                $table->unsignedTinyInteger('drink_support_rating')->nullable(); // 1..5
                $table->text('comment')->nullable();
                $table->timestamps();

                $table->index(['pacer_id', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pacer_reviews');
        Schema::dropIfExists('pacer_booking_addons');
        Schema::dropIfExists('pacer_addons');
        Schema::dropIfExists('pacer_rates');
    }
};
