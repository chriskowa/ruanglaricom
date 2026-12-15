<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('challenges')) {
            Schema::create('challenges', function (Blueprint $table) {
                $table->id();
                $table->string('slug', 160)->unique();
                $table->string('title', 200);
                $table->longText('description')->nullable();
                $table->longText('terms_and_conditions')->nullable();
                $table->string('cover_image_url', 500)->nullable();
                $table->enum('type', ['distance', 'clue_hunt', 'streak'])->default('distance');
                $table->decimal('target_value', 10, 2)->default(10.00);
                $table->decimal('min_daily_distance_km', 6, 2)->default(1.00);
                $table->dateTime('start_date');
                $table->dateTime('end_date');
                $table->unsignedInteger('deposit_amount')->default(15000);
                $table->boolean('auto_refund_on_complete')->default(false);
                $table->string('refund_policy_note', 500)->nullable();
                $table->enum('status', ['draft', 'upcoming', 'active', 'finished', 'closed'])->default('draft');
                $table->boolean('is_join_open_override')->default(false);
                $table->unsignedBigInteger('prize_pool_total')->default(0);
                $table->json('prize_distribution')->nullable();
                $table->unsignedInteger('participants_count')->default(0);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->index(['status', 'start_date', 'end_date'], 'challenges_status_dates_idx');
                $table->index(['type', 'status'], 'challenges_type_status_idx');
                $table->index(['status', 'participants_count'], 'challenges_status_participants_idx');
                $table->index(['status', 'prize_pool_total'], 'challenges_status_prize_idx');
            });
        }

        if (! Schema::hasTable('challenge_sponsors')) {
            Schema::create('challenge_sponsors', function (Blueprint $table) {
                $table->id();
                $table->foreignId('challenge_id')->constrained('challenges')->cascadeOnDelete();
                $table->string('name', 160);
                $table->string('logo_url', 500)->nullable();
                $table->enum('tier', ['utama', 'pendukung', 'mitra'])->default('mitra');
                $table->string('website_url', 500)->nullable();
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->index(['challenge_id', 'tier', 'sort_order'], 'challenge_sponsors_order_idx');
            });
        }

        if (! Schema::hasTable('challenge_participants')) {
            Schema::create('challenge_participants', function (Blueprint $table) {
                $table->id();
                $table->foreignId('challenge_id')->constrained('challenges')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('joined_at')->useCurrent();
                $table->enum('status', ['registered', 'in_progress', 'completed', 'disqualified'])->default('registered');
                $table->unsignedInteger('deposit_amount_paid')->default(0);
                $table->enum('deposit_status', ['held', 'refunded', 'forfeited'])->default('held');
                $table->timestamp('deposit_refunded_at')->nullable();
                $table->decimal('progress_value', 10, 2)->default(0);
                $table->unsignedInteger('best_pace_sec_per_km')->nullable();
                $table->unsignedInteger('best_time_sec')->nullable();
                $table->unsignedInteger('final_rank')->nullable();
                $table->json('final_result')->nullable();
                $table->timestamp('last_synced_at')->nullable();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('verified_at')->nullable();
                $table->string('disqualified_reason', 500)->nullable();
                $table->timestamps();

                $table->unique(['challenge_id', 'user_id'], 'cp_challenge_user_unique');
                $table->index(['challenge_id', 'status', 'progress_value', 'best_pace_sec_per_km'], 'cp_leaderboard_idx');
                $table->index(['challenge_id', 'deposit_status'], 'cp_deposit_status_idx');
                $table->index(['user_id', 'status'], 'cp_user_status_idx');
            });
        }

        if (! Schema::hasTable('challenge_clue_submissions')) {
            Schema::create('challenge_clue_submissions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('participant_id')->constrained('challenge_participants')->cascadeOnDelete();
                $table->unsignedSmallInteger('clue_index');
                $table->string('photo_url', 500);
                $table->string('strava_activity_url', 500)->nullable();
                $table->string('notes', 500)->nullable();
                $table->timestamp('submitted_at')->useCurrent();
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('rejection_reason', 500)->nullable();
                $table->timestamps();

                $table->index(['participant_id', 'clue_index', 'status'], 'ccs_participant_clue_status_idx');
                $table->index(['status', 'submitted_at'], 'ccs_status_submitted_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('challenge_clue_submissions');
        Schema::dropIfExists('challenge_participants');
        Schema::dropIfExists('challenge_sponsors');
        Schema::dropIfExists('challenges');
    }
};
