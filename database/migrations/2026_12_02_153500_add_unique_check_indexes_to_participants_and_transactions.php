<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function indexExists(string $table, string $indexName): bool
    {
        $rows = DB::select(
            'SELECT 1 FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1',
            [$table, $indexName]
        );

        return ! empty($rows);
    }

    public function up(): void
    {
        if (! $this->indexExists('participants', 'idx_participants_phone')) {
            Schema::table('participants', function (Blueprint $table) {
                $table->index('phone', 'idx_participants_phone');
            });
        }

        if (! $this->indexExists('transactions', 'idx_transactions_event_payment_created')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->index(['event_id', 'payment_status', 'created_at'], 'idx_transactions_event_payment_created');
            });
        }
    }

    public function down(): void
    {
        if ($this->indexExists('participants', 'idx_participants_phone')) {
            Schema::table('participants', function (Blueprint $table) {
                $table->dropIndex('idx_participants_phone');
            });
        }

        if ($this->indexExists('transactions', 'idx_transactions_event_payment_created')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropIndex('idx_transactions_event_payment_created');
            });
        }
    }
};
