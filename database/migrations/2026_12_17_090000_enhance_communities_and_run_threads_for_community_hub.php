<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            if (! Schema::hasColumn('communities', 'tagline')) {
                $table->string('tagline', 180)->nullable()->after('name');
            }
            if (! Schema::hasColumn('communities', 'home_base')) {
                $table->string('home_base', 180)->nullable()->after('city_id');
            }
            if (! Schema::hasColumn('communities', 'status')) {
                $table->string('status', 20)->default('active')->after('owner_user_id');
            }
            if (! Schema::hasColumn('communities', 'is_verified')) {
                $table->boolean('is_verified')->default(false)->after('status');
            }
        });

        Schema::table('run_threads', function (Blueprint $table) {
            if (! Schema::hasColumn('run_threads', 'recurrence_type')) {
                $table->string('recurrence_type', 20)->default('none')->after('is_recurring');
            }
            if (! Schema::hasColumn('run_threads', 'recurrence_days')) {
                $table->json('recurrence_days')->nullable()->after('recurrence_type');
            }
        });
    }

    public function down(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            $cols = array_values(array_filter(['tagline', 'home_base', 'status', 'is_verified'], fn ($c) => Schema::hasColumn('communities', $c)));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('run_threads', function (Blueprint $table) {
            $cols = array_values(array_filter(['recurrence_type', 'recurrence_days'], fn ($c) => Schema::hasColumn('run_threads', $c)));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
