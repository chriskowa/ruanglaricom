<?php

use App\Models\Pacer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pacers', function (Blueprint $table) {
            $table->string('pace_min', 12)->nullable()->after('pace');
            $table->string('pace_max', 12)->nullable()->after('pace_min');
            $table->unsignedSmallInteger('pace_min_sec')->nullable()->after('pace_max');
            $table->unsignedSmallInteger('pace_max_sec')->nullable()->after('pace_min_sec');
            $table->index(['pace_min_sec', 'pace_max_sec'], 'pacers_pace_range_sec_index');
        });

        DB::table('pacers')->select(['id', 'pace'])->orderBy('id')->chunk(100, function ($rows) {
            foreach ($rows as $row) {
                $parsed = Pacer::parsePaceRange($row->pace);
                if ($parsed['min_sec'] !== null && $parsed['max_sec'] !== null) {
                    $formatted = $parsed['min'] === $parsed['max']
                        ? $parsed['min']
                        : $parsed['min'].' - '.$parsed['max'];

                    DB::table('pacers')->where('id', $row->id)->update([
                        'pace' => $formatted,
                        'pace_min' => $parsed['min'],
                        'pace_max' => $parsed['max'],
                        'pace_min_sec' => $parsed['min_sec'],
                        'pace_max_sec' => $parsed['max_sec'],
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('pacers', function (Blueprint $table) {
            $table->dropIndex('pacers_pace_range_sec_index');
            $table->dropColumn(['pace_min', 'pace_max', 'pace_min_sec', 'pace_max_sec']);
        });
    }
};
