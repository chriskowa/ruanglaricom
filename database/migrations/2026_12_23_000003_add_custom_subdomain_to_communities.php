<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('communities')) {
            return;
        }

        Schema::table('communities', function (Blueprint $table) {
            if (! Schema::hasColumn('communities', 'custom_subdomain')) {
                $table->string('custom_subdomain', 40)->nullable()->unique()->after('slug');
            }
            if (! Schema::hasColumn('communities', 'subdomain_status')) {
                $table->string('subdomain_status', 20)->default('none')->index()->after('custom_subdomain');
            }
            if (! Schema::hasColumn('communities', 'subdomain_note')) {
                $table->string('subdomain_note', 255)->nullable()->after('subdomain_status');
            }
            if (! Schema::hasColumn('communities', 'subdomain_requested_at')) {
                $table->timestamp('subdomain_requested_at')->nullable()->after('subdomain_note');
            }
            if (! Schema::hasColumn('communities', 'subdomain_reviewed_by')) {
                $table->unsignedBigInteger('subdomain_reviewed_by')->nullable()->after('subdomain_requested_at');
            }
            if (! Schema::hasColumn('communities', 'subdomain_reviewed_at')) {
                $table->timestamp('subdomain_reviewed_at')->nullable()->after('subdomain_reviewed_by');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('communities')) {
            return;
        }

        Schema::table('communities', function (Blueprint $table) {
            $cols = array_filter([
                Schema::hasColumn('communities', 'custom_subdomain') ? 'custom_subdomain' : null,
                Schema::hasColumn('communities', 'subdomain_status') ? 'subdomain_status' : null,
                Schema::hasColumn('communities', 'subdomain_note') ? 'subdomain_note' : null,
                Schema::hasColumn('communities', 'subdomain_requested_at') ? 'subdomain_requested_at' : null,
                Schema::hasColumn('communities', 'subdomain_reviewed_by') ? 'subdomain_reviewed_by' : null,
                Schema::hasColumn('communities', 'subdomain_reviewed_at') ? 'subdomain_reviewed_at' : null,
            ]);
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
