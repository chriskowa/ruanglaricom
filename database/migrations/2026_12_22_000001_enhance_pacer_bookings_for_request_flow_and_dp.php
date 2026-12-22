<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pacer_bookings', function (Blueprint $table) {
            if (! Schema::hasColumn('pacer_bookings', 'booking_type')) {
                $table->string('booking_type', 20)->default('race')->after('pacer_rate_id');
            }
            if (! Schema::hasColumn('pacer_bookings', 'session_at')) {
                $table->dateTime('session_at')->nullable()->after('race_date');
            }
            if (! Schema::hasColumn('pacer_bookings', 'payment_scheme')) {
                $table->string('payment_scheme', 12)->default('full')->after('fee_percent');
            }
            if (! Schema::hasColumn('pacer_bookings', 'dp_percent')) {
                $table->decimal('dp_percent', 5, 2)->nullable()->after('payment_scheme');
            }
            if (! Schema::hasColumn('pacer_bookings', 'dp_amount')) {
                $table->decimal('dp_amount', 12, 2)->default(0)->after('dp_percent');
            }
            if (! Schema::hasColumn('pacer_bookings', 'paid_amount')) {
                $table->decimal('paid_amount', 12, 2)->default(0)->after('total_amount');
            }
            if (! Schema::hasColumn('pacer_bookings', 'remaining_amount')) {
                $table->decimal('remaining_amount', 12, 2)->default(0)->after('paid_amount');
            }
            if (! Schema::hasColumn('pacer_bookings', 'balance_due_at')) {
                $table->dateTime('balance_due_at')->nullable()->after('remaining_amount');
            }
            if (! Schema::hasColumn('pacer_bookings', 'balance_paid_at')) {
                $table->dateTime('balance_paid_at')->nullable()->after('balance_due_at');
            }
            if (! Schema::hasColumn('pacer_bookings', 'quoted_at')) {
                $table->dateTime('quoted_at')->nullable()->after('accept_deadline_at');
            }
            if (! Schema::hasColumn('pacer_bookings', 'quote_approved_at')) {
                $table->dateTime('quote_approved_at')->nullable()->after('quoted_at');
            }
            if (! Schema::hasColumn('pacer_bookings', 'race_slot_status')) {
                $table->string('race_slot_status', 30)->nullable()->after('notes');
            }
            if (! Schema::hasColumn('pacer_bookings', 'race_slot_amount')) {
                $table->decimal('race_slot_amount', 12, 2)->default(0)->after('race_slot_status');
            }
            if (! Schema::hasColumn('pacer_bookings', 'race_slot_note')) {
                $table->string('race_slot_note', 255)->nullable()->after('race_slot_amount');
            }
            if (! Schema::hasColumn('pacer_bookings', 'travel_accommodation_status')) {
                $table->string('travel_accommodation_status', 30)->nullable()->after('race_slot_note');
            }
            if (! Schema::hasColumn('pacer_bookings', 'travel_accommodation_amount')) {
                $table->decimal('travel_accommodation_amount', 12, 2)->default(0)->after('travel_accommodation_status');
            }
            if (! Schema::hasColumn('pacer_bookings', 'travel_accommodation_note')) {
                $table->string('travel_accommodation_note', 255)->nullable()->after('travel_accommodation_amount');
            }
        });

        if (! Schema::hasTable('pacer_booking_payments')) {
            Schema::create('pacer_booking_payments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('pacer_booking_id')->constrained('pacer_bookings')->cascadeOnDelete();
                $table->string('payment_type', 20); // full | dp | balance
                $table->decimal('amount', 12, 2);
                $table->string('midtrans_order_id', 100)->nullable()->unique();
                $table->string('snap_token', 255)->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending | paid | cancelled | expired
                $table->dateTime('paid_at')->nullable();
                $table->dateTime('escrow_locked_at')->nullable();
                $table->json('gateway_meta')->nullable();
                $table->timestamps();
            });
        }

        // Backfill existing bookings safely so legacy paid/active bookings keep exact escrow balances
        DB::table('pacer_bookings')
            ->where('paid_amount', 0)
            ->whereIn('status', ['paid', 'accepted', 'confirmed', 'completed', 'disputed'])
            ->update([
                'paid_amount' => DB::raw('total_amount'),
                'remaining_amount' => 0,
            ]);

        DB::table('pacer_bookings')
            ->where('paid_amount', 0)
            ->where('remaining_amount', 0)
            ->whereIn('status', ['pending', 'requested', 'awaiting_payment'])
            ->update([
                'remaining_amount' => DB::raw('total_amount'),
            ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('pacer_booking_payments');

        Schema::table('pacer_bookings', function (Blueprint $table) {
            $cols = [
                'booking_type',
                'session_at',
                'payment_scheme',
                'dp_percent',
                'dp_amount',
                'paid_amount',
                'remaining_amount',
                'balance_due_at',
                'balance_paid_at',
                'quoted_at',
                'quote_approved_at',
                'race_slot_status',
                'race_slot_amount',
                'race_slot_note',
                'travel_accommodation_status',
                'travel_accommodation_amount',
                'travel_accommodation_note',
            ];
            $existing = array_values(array_filter($cols, fn ($c) => Schema::hasColumn('pacer_bookings', $c)));
            if ($existing !== []) {
                $table->dropColumn($existing);
            }
        });
    }
};
