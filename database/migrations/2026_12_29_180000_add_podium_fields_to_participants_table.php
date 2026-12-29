<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            if (! Schema::hasColumn('participants', 'podium_position')) {
                $table->unsignedTinyInteger('podium_position')->nullable()->index()->after('result_time_ms');
            }
            if (! Schema::hasColumn('participants', 'podium_group')) {
                $table->string('podium_group', 60)->nullable()->after('podium_position');
            }
            if (! Schema::hasColumn('participants', 'podium_label')) {
                $table->string('podium_label', 120)->nullable()->after('podium_group');
            }
            if (! Schema::hasColumn('participants', 'podium_verified_at')) {
                $table->timestamp('podium_verified_at')->nullable()->after('podium_label');
            }
            if (! Schema::hasColumn('participants', 'podium_verified_by')) {
                $table->string('podium_verified_by', 100)->nullable()->after('podium_verified_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('participants', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('participants', 'podium_position') ? 'podium_position' : null,
                Schema::hasColumn('participants', 'podium_group') ? 'podium_group' : null,
                Schema::hasColumn('participants', 'podium_label') ? 'podium_label' : null,
                Schema::hasColumn('participants', 'podium_verified_at') ? 'podium_verified_at' : null,
                Schema::hasColumn('participants', 'podium_verified_by') ? 'podium_verified_by' : null,
            ]);
            if (! empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
