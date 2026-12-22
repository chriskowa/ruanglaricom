<?php

namespace App\Http\Controllers;

use App\Enums\PacerBookingStatus;
use App\Models\Pacer;
use App\Models\PacerBooking;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\WalletWithdrawal;
use Illuminate\Support\Facades\Auth;

class PacerEarningsController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        if (! $user) {
            abort(403, 'Hanya pacer yang dapat mengakses halaman penghasilan.');
        }

        $pacer = Pacer::where('user_id', $user->id)->firstOrFail();

        $wallet = $user->wallet ?? Wallet::create([
            'user_id' => $user->id,
            'balance' => 0,
            'locked_balance' => 0,
        ]);

        $escrowBookings = PacerBooking::where('pacer_id', $pacer->id)
            ->whereIn('status', [
                PacerBookingStatus::PAID->value,
                PacerBookingStatus::ACCEPTED->value,
                PacerBookingStatus::CONFIRMED->value,
                PacerBookingStatus::DISPUTED->value,
            ])
            ->get(['total_amount', 'paid_amount', 'fee_percent', 'pacer_amount', 'status']);

        $escrowAmount = (float) $escrowBookings->sum(function (PacerBooking $b) {
            if ($b->isFullyPaid()) {
                return (float) $b->pacer_amount;
            }
            $held = $b->escrowAmount();

            return round($held * (1 - (((float) $b->fee_percent) / 100)));
        });

        $totalEarned = (float) PacerBooking::where('pacer_id', $pacer->id)
            ->where('status', PacerBookingStatus::COMPLETED->value)
            ->sum('pacer_amount');

        $completedBookings = PacerBooking::with(['runner', 'rate'])
            ->where('pacer_id', $pacer->id)
            ->whereIn('status', [
                PacerBookingStatus::PAID->value,
                PacerBookingStatus::ACCEPTED->value,
                PacerBookingStatus::CONFIRMED->value,
                PacerBookingStatus::COMPLETED->value,
                PacerBookingStatus::DISPUTED->value,
            ])
            ->latest('id')
            ->paginate(15);

        $transactions = WalletTransaction::where('wallet_id', $wallet->id)
            ->whereIn('type', ['pacer_payout', 'withdraw'])
            ->latest('id')
            ->limit(20)
            ->get();

        $withdrawals = WalletWithdrawal::where('user_id', $user->id)
            ->latest('id')
            ->limit(10)
            ->get();

        return view('pacer.earnings.index', compact(
            'pacer',
            'wallet',
            'escrowAmount',
            'totalEarned',
            'completedBookings',
            'transactions',
            'withdrawals'
        ));
    }
}
