<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pacers', function (Blueprint $table) {
            if (! Schema::hasColumn('pacers', 'status')) {
                $table->string('status', 20)->default('pending_review')->index()->after('verified');
            }
            if (! Schema::hasColumn('pacers', 'drink_support_agreed_at')) {
                $table->timestamp('drink_support_agreed_at')->nullable()->after('status');
            }
            if (! Schema::hasColumn('pacers', 'terms_agreed_at')) {
                $table->timestamp('terms_agreed_at')->nullable()->after('drink_support_agreed_at');
            }
            if (! Schema::hasColumn('pacers', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('terms_agreed_at');
            }
            if (! Schema::hasColumn('pacers', 'reviewed_by')) {
                $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('pacers', 'rejection_note')) {
                $table->text('rejection_note')->nullable()->after('reviewed_by');
            }
            if (! Schema::hasColumn('pacers', 'violation_count')) {
                $table->unsignedTinyInteger('violation_count')->default(0)->after('rejection_note');
            }
            if (! Schema::hasColumn('pacers', 'response_time_avg_minutes')) {
                $table->unsignedInteger('response_time_avg_minutes')->nullable()->after('violation_count');
            }
            if (! Schema::hasColumn('pacers', 'booking_count')) {
                $table->unsignedInteger('booking_count')->default(0)->after('response_time_avg_minutes');
            }
            if (! Schema::hasColumn('pacers', 'completed_count')) {
                $table->unsignedInteger('completed_count')->default(0)->after('booking_count');
            }
            if (! Schema::hasColumn('pacers', 'avg_rating')) {
                $table->decimal('avg_rating', 3, 2)->nullable()->after('completed_count');
            }
        });

        // Backfill status for existing verified pacers so live catalog stays functional
        DB::table('pacers')->where('verified', true)->update([
            'status' => 'active',
            'drink_support_agreed_at' => DB::raw('COALESCE(drink_support_agreed_at, created_at, NOW())'),
            'terms_agreed_at' => DB::raw('COALESCE(terms_agreed_at, created_at, NOW())'),
        ]);

        Schema::table('pacer_bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('pacer_bookings', 'pacer_rate_id')) {
                $table->foreignId('pacer_rate_id')->nullable()->after('pacer_id')->constrained('pacer_rates')->nullOnDelete();
            }
            if (! Schema::hasColumn('pacer_bookings', 'subtotal_amount')) {
                $table->decimal('subtotal_amount', 12, 2)->default(0)->after('notes');
            }
            if (! Schema::hasColumn('pacer_bookings', 'addons_amount')) {
                $table->decimal('addons_amount', 12, 2)->default(0)->after('subtotal_amount');
            }
            if (! Schema::hasColumn('pacer_bookings', 'fee_percent')) {
                $table->decimal('fee_percent', 5, 2)->default(10.00)->after('addons_amount');
            }
            if (! Schema::hasColumn('pacer_bookings', 'requested_pace')) {
                $table->string('requested_pace', 30)->nullable()->after('target_pace');
            }
            if (! Schema::hasColumn('pacer_bookings', 'actual_pace')) {
                $table->string('actual_pace', 30)->nullable()->after('requested_pace');
            }
            if (! Schema::hasColumn('pacer_bookings', 'accept_deadline_at')) {
                $table->timestamp('accept_deadline_at')->nullable()->after('paid_at');
            }
            if (! Schema::hasColumn('pacer_bookings', 'auto_complete_at')) {
                $table->timestamp('auto_complete_at')->nullable()->after('confirmed_at');
            }
            if (! Schema::hasColumn('pacer_bookings', 'dispute_deadline_at')) {
                $table->timestamp('dispute_deadline_at')->nullable()->after('auto_complete_at');
            }
            if (! Schema::hasColumn('pacer_bookings', 'declined_at')) {
                $table->timestamp('declined_at')->nullable()->after('cancelled_at');
            }
            if (! Schema::hasColumn('pacer_bookings', 'cancel_reason')) {
                $table->text('cancel_reason')->nullable()->after('declined_at');
            }
            if (! Schema::hasColumn('pacer_bookings', 'cancelled_by')) {
                $table->string('cancelled_by', 20)->nullable()->after('cancel_reason');
            }
            if (! Schema::hasColumn('pacer_bookings', 'dispute_reason')) {
                $table->text('dispute_reason')->nullable()->after('disputed_at');
            }
            if (! Schema::hasColumn('pacer_bookings', 'dispute_evidence_url')) {
                $table->string('dispute_evidence_url', 255)->nullable()->after('dispute_reason');
            }
            if (! Schema::hasColumn('pacer_bookings', 'dispute_resolution')) {
                $table->string('dispute_resolution', 40)->nullable()->after('dispute_evidence_url');
            }
            if (! Schema::hasColumn('pacer_bookings', 'dispute_resolved_by')) {
                $table->foreignId('dispute_resolved_by')->nullable()->after('dispute_resolution')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('pacer_bookings', 'dispute_resolved_at')) {
                $table->timestamp('dispute_resolved_at')->nullable()->after('dispute_resolved_by');
            }
        });

        // Backfill subtotal_amount on existing bookings
        DB::table('pacer_bookings')
            ->where('subtotal_amount', 0)
            ->where('total_amount', '>', 0)
            ->update([
                'subtotal_amount' => DB::raw('total_amount'),
                'requested_pace' => DB::raw('target_pace'),
            ]);
    }

    public function down(): void
    {
        Schema::table('pacer_bookings', function (Blueprint $table) {
            $cols = [
                'pacer_rate_id', 'subtotal_amount', 'addons_amount', 'fee_percent',
                'requested_pace', 'actual_pace', 'accept_deadline_at', 'auto_complete_at',
                'dispute_deadline_at', 'declined_at', 'cancel_reason', 'cancelled_by',
                'dispute_reason', 'dispute_evidence_url', 'dispute_resolution',
                'dispute_resolved_by', 'dispute_resolved_at',
            ];
            foreach (['pacer_rate_id', 'dispute_resolved_by'] as $fk) {
                if (Schema::hasColumn('pacer_bookings', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            $remaining = array_values(array_filter(
                array_diff($cols, ['pacer_rate_id', 'dispute_resolved_by']),
                fn ($c) => Schema::hasColumn('pacer_bookings', $c)
            ));
            if ($remaining !== []) {
                $table->dropColumn($remaining);
            }
        });

        Schema::table('pacers', function (Blueprint $table) {
            if (Schema::hasColumn('pacers', 'reviewed_by')) {
                $table->dropConstrainedForeignId('reviewed_by');
            }
            $cols = [
                'status', 'drink_support_agreed_at', 'terms_agreed_at', 'reviewed_at',
                'rejection_note', 'violation_count', 'response_time_avg_minutes',
                'booking_count', 'completed_count', 'avg_rating',
            ];
            $existing = array_values(array_filter($cols, fn ($c) => Schema::hasColumn('pacers', $c)));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
