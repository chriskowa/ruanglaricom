<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if (Schema::hasTable('wallet_transactions') && in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE wallet_transactions MODIFY COLUMN type VARCHAR(40) NOT NULL');
        }

        if (Schema::hasTable('fee_configs')) {
            $exists = DB::table('fee_configs')->where('module', 'pacer')->exists();
            if ($exists) {
                DB::table('fee_configs')->where('module', 'pacer')->update([
                    'fee_percentage' => 10.00,
                    'is_active' => true,
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('fee_configs')->insert([
                    'module' => 'pacer',
                    'fee_percentage' => 10.00,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('fee_configs')) {
            DB::table('fee_configs')->where('module', 'pacer')->update([
                'fee_percentage' => 2.00,
                'updated_at' => now(),
            ]);
        }
    }
};
