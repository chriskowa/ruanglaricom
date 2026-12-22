<?php

namespace App\Http\Controllers;

use App\Enums\PacerBookingStatus;
use App\Jobs\ProcessPaidPacerBooking;
use App\Models\PacerBooking;
use App\Models\PacerBookingPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PacerBookingWebhookController extends Controller
{
    public function handle(Request $request)
    {
        $payload = $request->all();
        $orderId = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? '');

        Log::info('Pacer Booking Webhook received', [
            'order_id' => $orderId,
            'transaction_status' => $transactionStatus,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'ip' => $request->ip(),
        ]);

        if ($orderId === '' || $statusCode === '' || $grossAmount === '' || $signatureKey === '') {
            return response()->json(['message' => 'Missing required Midtrans notification fields'], 422);
        }

        $serverKey = config('midtrans.is_production')
            ? (string) config('midtrans.server_key')
            : (string) (config('midtrans.server_key_sandbox') ?: config('midtrans.server_key'));

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);
        if (! hash_equals($expectedSignature, $signatureKey)) {
            Log::warning('Pacer Booking Webhook: Invalid signature', ['order_id' => $orderId]);

            return response()->json(['message' => 'Invalid signature'], 401);
        }

        // Primary lookup: dedicated payment leg (supports full, DP 30/50, and balance settlement)
        $payment = PacerBookingPayment::with('booking')->where('midtrans_order_id', $orderId)->first();
        if ($payment && $payment->booking) {
            if (abs((float) $grossAmount - (float) $payment->amount) > 1.0) {
                Log::warning('Pacer Booking Webhook: Payment leg gross amount mismatch', [
                    'order_id' => $orderId,
                    'expected' => $payment->amount,
                    'received' => $grossAmount,
                ]);

                return response()->json(['message' => 'Amount mismatch'], 422);
            }

            if ($transactionStatus === 'capture' || $transactionStatus === 'settlement') {
                if ($fraudStatus === 'challenge') {
                    return response()->json(['status' => 'challenge']);
                }

                if ($payment->escrow_locked_at === null) {
                    ProcessPaidPacerBooking::dispatch($payment->booking->id, [
                        'payment_type' => $payload['payment_type'] ?? null,
                        'transaction_id' => $payload['transaction_id'] ?? null,
                        'order_id' => $orderId,
                    ], $payment->id);
                }
            } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'], true)) {
                if ($payment->status === PacerBookingPayment::STATUS_PENDING) {
                    $payment->update([
                        'status' => $transactionStatus === 'expire'
                            ? PacerBookingPayment::STATUS_EXPIRED
                            : PacerBookingPayment::STATUS_CANCELLED,
                    ]);
                }
            }

            return response()->json(['status' => 'ok']);
        }

        // Legacy fallback: single-payment bookings keyed by invoice_number
        $baseOrderId = $orderId;
        if (str_contains($orderId, '-')) {
            $lastPart = substr(strrchr($orderId, '-'), 1);
            if (is_numeric($lastPart)) {
                $baseOrderId = substr($orderId, 0, strrpos($orderId, '-'));
            }
        }

        $booking = PacerBooking::where('invoice_number', $baseOrderId)->first();
        if (! $booking) {
            return response()->json(['message' => 'Booking not found'], 404);
        }

        if (abs((float) $grossAmount - (float) $booking->total_amount) > 1.0) {
            Log::warning('Pacer Booking Webhook: Gross amount mismatch', [
                'order_id' => $orderId,
                'expected' => $booking->total_amount,
                'received' => $grossAmount,
            ]);

            return response()->json(['message' => 'Amount mismatch'], 422);
        }

        if ($transactionStatus === 'capture' || $transactionStatus === 'settlement') {
            if ($fraudStatus === 'challenge') {
                return response()->json(['status' => 'challenge']);
            }

            if ($booking->status === PacerBookingStatus::PENDING->value) {
                $booking->update([
                    'status' => PacerBookingStatus::PAID->value,
                    'paid_at' => now(),
                    'accept_deadline_at' => now()->addHours(24),
                ]);

                ProcessPaidPacerBooking::dispatch($booking->id, [
                    'payment_type' => $payload['payment_type'] ?? null,
                    'transaction_id' => $payload['transaction_id'] ?? null,
                    'order_id' => $orderId,
                ]);
            }
        } elseif (in_array($transactionStatus, ['cancel', 'deny', 'expire'], true)) {
            if ($booking->status === PacerBookingStatus::PENDING->value) {
                $booking->update([
                    'status' => PacerBookingStatus::CANCELLED->value,
                    'cancelled_at' => now(),
                    'cancelled_by' => 'gateway',
                    'cancel_reason' => 'Midtrans status: '.$transactionStatus,
                ]);
            }
        }

        return response()->json(['status' => 'ok']);
    }
}
