<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            if (! Schema::hasColumn('communities', 'vision')) {
                $table->text('vision')->nullable()->after('description');
            }
            if (! Schema::hasColumn('communities', 'mission')) {
                $table->text('mission')->nullable()->after('vision');
            }
        });
    }

    public function down(): void
    {
        Schema::table('communities', function (Blueprint $table) {
            foreach (['vision', 'mission'] as $col) {
                if (Schema::hasColumn('communities', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
