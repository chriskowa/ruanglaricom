<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pacer_addons')) {
            return;
        }

        if (! Schema::hasColumn('pacer_addons', 'pacer_id')) {
            Schema::table('pacer_addons', function (Blueprint $table) {
                $table->foreignId('pacer_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('pacers')
                    ->cascadeOnDelete();
                $table->index(['pacer_id', 'is_active']);
            });

            DB::statement('
                UPDATE pacer_addons pa
                INNER JOIN pacer_rates pr ON pr.id = pa.pacer_rate_id
                SET pa.pacer_id = pr.pacer_id
                WHERE pa.pacer_id IS NULL
            ');
        }

        // Allow standalone/global addons that apply across all rates or flexible offers
        Schema::table('pacer_addons', function (Blueprint $table) {
            $table->dropForeign(['pacer_rate_id']);
        });

        Schema::table('pacer_addons', function (Blueprint $table) {
            $table->unsignedBigInteger('pacer_rate_id')->nullable()->change();
            $table->foreign('pacer_rate_id')
                ->references('id')
                ->on('pacer_rates')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('pacer_addons')) {
            return;
        }

        Schema::table('pacer_addons', function (Blueprint $table) {
            $table->dropForeign(['pacer_rate_id']);
        });

        DB::table('pacer_addons')->whereNull('pacer_rate_id')->delete();

        Schema::table('pacer_addons', function (Blueprint $table) {
            $table->unsignedBigInteger('pacer_rate_id')->nullable(false)->change();
            $table->foreign('pacer_rate_id')
                ->references('id')
                ->on('pacer_rates')
                ->cascadeOnDelete();
        });

        if (Schema::hasColumn('pacer_addons', 'pacer_id')) {
            Schema::table('pacer_addons', function (Blueprint $table) {
                $table->dropConstrainedForeignId('pacer_id');
            });
        }
    }
};
