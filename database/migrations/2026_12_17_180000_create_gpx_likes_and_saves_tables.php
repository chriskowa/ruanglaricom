<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_gpx_likes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('master_gpx_id')->constrained('master_gpxes')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'master_gpx_id']);
            $table->index('master_gpx_id');
        });

        Schema::create('master_gpx_saves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('master_gpx_id')->constrained('master_gpxes')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'master_gpx_id']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_gpx_saves');
        Schema::dropIfExists('master_gpx_likes');
    }
};
