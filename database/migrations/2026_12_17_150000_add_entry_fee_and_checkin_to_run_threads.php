<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('run_threads', function (Blueprint $table) {
            if (! Schema::hasColumn('run_threads', 'entry_fee')) {
                $table->unsignedInteger('entry_fee')->default(0)->after('quota');
            }
        });

        Schema::table('run_thread_participants', function (Blueprint $table) {
            if (! Schema::hasColumn('run_thread_participants', 'paid_amount')) {
                $table->unsignedInteger('paid_amount')->default(0)->after('joined_at');
            }
            if (! Schema::hasColumn('run_thread_participants', 'platform_fee')) {
                $table->unsignedInteger('platform_fee')->default(0)->after('paid_amount');
            }
            if (! Schema::hasColumn('run_thread_participants', 'net_amount')) {
                $table->unsignedInteger('net_amount')->default(0)->after('platform_fee');
            }
            if (! Schema::hasColumn('run_thread_participants', 'payment_status')) {
                $table->string('payment_status', 20)->default('free')->after('net_amount');
            }
            if (! Schema::hasColumn('run_thread_participants', 'wallet_transaction_id')) {
                $table->unsignedBigInteger('wallet_transaction_id')->nullable()->after('payment_status');
            }
            if (! Schema::hasColumn('run_thread_participants', 'checked_in_at')) {
                $table->timestamp('checked_in_at')->nullable()->after('wallet_transaction_id');
            }
            if (! Schema::hasColumn('run_thread_participants', 'checked_in_by')) {
                $table->unsignedBigInteger('checked_in_by')->nullable()->after('checked_in_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('run_threads', function (Blueprint $table) {
            if (Schema::hasColumn('run_threads', 'entry_fee')) {
                $table->dropColumn('entry_fee');
            }
        });

        Schema::table('run_thread_participants', function (Blueprint $table) {
            foreach (['paid_amount', 'platform_fee', 'net_amount', 'payment_status', 'wallet_transaction_id', 'checked_in_at', 'checked_in_by'] as $col) {
                if (Schema::hasColumn('run_thread_participants', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
