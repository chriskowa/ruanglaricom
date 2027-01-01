<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('event_reminders')) {
            return;
        }

        Schema::create('event_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('event_id')->constrained('events')->cascadeOnDelete();
            $table->boolean('notify_email')->default(true);
            $table->boolean('notify_push')->default(true);
            $table->timestamp('reminded_open_at')->nullable();
            $table->timestamp('reminded_h7_at')->nullable();
            $table->timestamp('reminded_h1_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'event_id']);
            $table->index(['event_id', 'notify_email', 'notify_push']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_reminders');
    }
};
