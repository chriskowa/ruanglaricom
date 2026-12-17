<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            if (! Schema::hasColumn('communities', 'announcements')) {
                $table->json('announcements')->nullable()->after('faqs');
            }
            if (! Schema::hasColumn('communities', 'sponsors')) {
                $table->json('sponsors')->nullable()->after('announcements');
            }
            if (! Schema::hasColumn('communities', 'merchandise_product_ids')) {
                $table->json('merchandise_product_ids')->nullable()->after('sponsors');
            }
            if (! Schema::hasColumn('communities', 'allow_public_join')) {
                $table->boolean('allow_public_join')->default(true)->after('merchandise_product_ids');
            }
            if (! Schema::hasColumn('communities', 'auto_approve_join')) {
                $table->boolean('auto_approve_join')->default(false)->after('allow_public_join');
            }
        });

        Schema::table('community_members', function (Blueprint $table) {
            if (! Schema::hasColumn('community_members', 'status')) {
                $table->string('status', 20)->default('approved')->after('role_title');
            }
            if (! Schema::hasColumn('community_members', 'pace_note')) {
                $table->string('pace_note', 40)->nullable()->after('jersey_size');
            }
        });
    }

    public function down(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            foreach (['announcements', 'sponsors', 'merchandise_product_ids', 'allow_public_join', 'auto_approve_join'] as $col) {
                if (Schema::hasColumn('communities', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('community_members', function (Blueprint $table) {
            foreach (['status', 'pace_note'] as $col) {
                if (Schema::hasColumn('community_members', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
