<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('event_submissions', function (Blueprint $table) {
            if (! Schema::hasColumn('event_submissions', 'user_id')) {
                $table->unsignedBigInteger('user_id')->nullable()->after('status')->index();
            }
            if (! Schema::hasColumn('event_submissions', 'points_awarded')) {
                $table->unsignedInteger('points_awarded')->default(0)->after('user_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('event_submissions', function (Blueprint $table) {
            foreach (['user_id', 'points_awarded'] as $col) {
                if (Schema::hasColumn('event_submissions', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
