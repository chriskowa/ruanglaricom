<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('runlink_pages', function (Blueprint $table) {
            if (! Schema::hasColumn('runlink_pages', 'custom_subdomain')) {
                $table->string('custom_subdomain', 50)->nullable()->unique()->after('username_changed_at');
            }
            if (! Schema::hasColumn('runlink_pages', 'subdomain_status')) {
                $table->string('subdomain_status', 20)->default('none')->index()->after('custom_subdomain');
            }
            if (! Schema::hasColumn('runlink_pages', 'subdomain_note')) {
                $table->string('subdomain_note', 255)->nullable()->after('subdomain_status');
            }
            if (! Schema::hasColumn('runlink_pages', 'subdomain_requested_at')) {
                $table->timestamp('subdomain_requested_at')->nullable()->after('subdomain_note');
            }
            if (! Schema::hasColumn('runlink_pages', 'subdomain_reviewed_by')) {
                $table->foreignId('subdomain_reviewed_by')->nullable()->after('subdomain_requested_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('runlink_pages', 'subdomain_reviewed_at')) {
                $table->timestamp('subdomain_reviewed_at')->nullable()->after('subdomain_reviewed_by');
            }
        });
    }

    public function down(): void
    {
        Schema::table('runlink_pages', function (Blueprint $table) {
            if (Schema::hasColumn('runlink_pages', 'subdomain_reviewed_by')) {
                $table->dropConstrainedForeignId('subdomain_reviewed_by');
            }
            $cols = [
                'custom_subdomain',
                'subdomain_status',
                'subdomain_note',
                'subdomain_requested_at',
                'subdomain_reviewed_at',
            ];
            $existing = array_values(array_filter($cols, fn ($c) => Schema::hasColumn('runlink_pages', $c)));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
