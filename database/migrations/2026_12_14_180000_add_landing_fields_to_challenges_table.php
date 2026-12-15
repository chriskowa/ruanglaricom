<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('challenges')) {
            return;
        }

        Schema::table('challenges', function (Blueprint $table) {
            if (! Schema::hasColumn('challenges', 'tagline')) {
                $table->string('tagline', 300)->nullable()->after('title');
            }
            if (! Schema::hasColumn('challenges', 'is_featured')) {
                $table->boolean('is_featured')->default(false)->after('status');
                $table->index(['is_featured', 'status'], 'challenges_featured_status_idx');
            }
            if (! Schema::hasColumn('challenges', 'landing_data')) {
                $table->json('landing_data')->nullable()->after('prize_distribution');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('challenges')) {
            return;
        }

        Schema::table('challenges', function (Blueprint $table) {
            if (Schema::hasColumn('challenges', 'is_featured')) {
                $table->dropIndex('challenges_featured_status_idx');
                $table->dropColumn('is_featured');
            }
            if (Schema::hasColumn('challenges', 'tagline')) {
                $table->dropColumn('tagline');
            }
            if (Schema::hasColumn('challenges', 'landing_data')) {
                $table->dropColumn('landing_data');
            }
        });
    }
};
