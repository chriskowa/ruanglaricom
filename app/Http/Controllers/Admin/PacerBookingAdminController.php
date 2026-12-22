<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PacerBookingStatus;
use App\Http\Controllers\Controller;
use App\Models\PacerBooking;
use App\Services\PacerBookingService;
use DomainException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PacerBookingAdminController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('search', ''));

        $query = PacerBooking::with(['runner', 'pacer.user', 'rate', 'addons', 'disputeResolver']);

        if ($status !== '' && $status !== 'all') {
            if ($status === 'accepted') {
                $query->whereIn('status', [PacerBookingStatus::ACCEPTED->value, PacerBookingStatus::CONFIRMED->value]);
            } else {
                $query->where('status', $status);
            }
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('event_name', 'like', "%{$search}%")
                    ->orWhereHas('runner', fn ($rq) => $rq->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('pacer.user', fn ($pq) => $pq->where('name', 'like', "%{$search}%"));
            });
        }

        $bookings = $query->latest('id')->paginate(20)->withQueryString();

        $escrowHeld = (float) PacerBooking::whereIn('status', [
            PacerBookingStatus::PAID->value,
            PacerBookingStatus::ACCEPTED->value,
            PacerBookingStatus::CONFIRMED->value,
            PacerBookingStatus::DISPUTED->value,
        ])->get(['paid_amount', 'total_amount', 'status'])
            ->sum(fn (PacerBooking $b) => $b->escrowAmount());

        $platformFeeEarned = (float) PacerBooking::where('status', PacerBookingStatus::COMPLETED->value)
            ->sum('platform_fee_amount');

        $disputedCount = PacerBooking::where('status', PacerBookingStatus::DISPUTED->value)->count();
        $completedCount = PacerBooking::where('status', PacerBookingStatus::COMPLETED->value)->count();

        return view('admin.pacer-bookings.index', compact(
            'bookings',
            'status',
            'search',
            'escrowHeld',
            'platformFeeEarned',
            'disputedCount',
            'completedCount'
        ));
    }

    public function resolveDispute(Request $request, PacerBooking $booking, PacerBookingService $bookingService)
    {
        $data = $request->validate([
            'decision' => ['required', 'in:refund_runner,release_pacer,split_50_50'],
            'admin_note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $bookingService->resolveDispute($booking, Auth::user(), $data['decision'], $data['admin_note'] ?? null);

            return back()->with('success', 'Sengketa '.$booking->invoice_number.' berhasil diselesaikan.');
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
