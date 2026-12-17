<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            if (! Schema::hasColumn('communities', 'landing_template')) {
                $table->string('landing_template', 32)->default('dark')->after('theme_color');
            }
            if (! Schema::hasColumn('communities', 'office_address')) {
                $table->text('office_address')->nullable()->after('home_base');
            }
            if (! Schema::hasColumn('communities', 'gallery')) {
                $table->json('gallery')->nullable()->after('faqs');
            }
            if (! Schema::hasColumn('communities', 'strava_club_url')) {
                $table->string('strava_club_url')->nullable()->after('tiktok_link');
            }
            if (! Schema::hasColumn('communities', 'strava_club_id')) {
                $table->string('strava_club_id', 64)->nullable()->after('strava_club_url');
            }
            if (! Schema::hasColumn('communities', 'strava_connected')) {
                $table->boolean('strava_connected')->default(false)->after('strava_club_id');
            }
        });

        Schema::table('community_members', function (Blueprint $table) {
            if (! Schema::hasColumn('community_members', 'user_id')) {
                $table->foreignId('user_id')->nullable()->after('community_id')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('community_members', 'role_title')) {
                $table->string('role_title', 80)->nullable()->after('name');
            }
            if (! Schema::hasColumn('community_members', 'photo')) {
                $table->string('photo')->nullable()->after('role_title');
            }
            if (! Schema::hasColumn('community_members', 'bio')) {
                $table->string('bio', 255)->nullable()->after('photo');
            }
        });
    }

    public function down(): void
    {
        Schema::table('community_members', function (Blueprint $table) {
            if (Schema::hasColumn('community_members', 'user_id')) {
                $table->dropConstrainedForeignId('user_id');
            }
            foreach (['role_title', 'photo', 'bio'] as $col) {
                if (Schema::hasColumn('community_members', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('communities', function (Blueprint $table) {
            foreach (['landing_template', 'office_address', 'gallery', 'strava_club_url', 'strava_club_id', 'strava_connected'] as $col) {
                if (Schema::hasColumn('communities', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
