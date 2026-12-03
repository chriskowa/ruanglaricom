<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessPaidEventTransaction;
use App\Models\ParticipantSupport;
use App\Models\Transaction;
use App\Services\MidtransService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class EventTransactionWebhookController extends Controller
{
    protected $midtransService;

    public function __construct(MidtransService $midtransService)
    {
        $this->midtransService = $midtransService;
    }

    /**
     * Handle Midtrans webhook for event transactions
     */
    public function handle(Request $request)
    {
        $payload = $request->all();
        $orderId = $request->input('order_id');
        $transactionStatus = $request->input('transaction_status');
        $fraudStatus = $request->input('fraud_status');
        $statusCode = $request->input('status_code');
        $grossAmount = $request->input('gross_amount');
        $signatureKey = $request->input('signature_key');

        Log::info('Event transaction webhook received', [
            'order_id' => $orderId,
            'transaction_status' => $transactionStatus,
            'fraud_status' => $fraudStatus,
            'payment_type' => $payload['payment_type'] ?? null,
            'status_code' => $statusCode,
            'ip' => $request->ip(),
            'host' => $request->getHost(),
        ]);

        // Handle Participant Support Transactions
        if (str_starts_with($orderId, 'SUPPORT-')) {
            $support = ParticipantSupport::where('midtrans_order_id', $orderId)->first();

            if (! $support) {
                Log::warning('Event transaction webhook: Support not found', ['order_id' => $orderId]);
                return response()->json(['success' => false, 'message' => 'Support not found'], 404);
            }

            // Verify signature using default server key (assuming support uses default config)
            $serverKey = config('midtrans.is_production') ? config('midtrans.server_key') : config('midtrans.server_key_sandbox');
            $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

            if (! hash_equals($expectedSignature, (string) $signatureKey)) {
                Log::warning('Event transaction webhook: Invalid support signature', ['order_id' => $orderId]);
                return response()->json(['success' => false, 'message' => 'Invalid signature'], 401);
            }

            if ($transactionStatus == 'settlement' || $transactionStatus == 'capture') {
                if ($fraudStatus == 'accept') {
                    $support->update(['status' => 'paid']);
                    return response()->json(['success' => true, 'message' => 'Support paid']);
                }
            } elseif ($transactionStatus == 'pending') {
                $support->update(['status' => 'pending']);
                return response()->json(['success' => true, 'message' => 'Support pending']);
            } elseif (in_array($transactionStatus, ['deny', 'expire', 'cancel'])) {
                $support->update(['status' => 'failed']);
                return response()->json(['success' => false, 'message' => 'Support failed']);
            }
            
            return response()->json(['success' => true, 'message' => 'Support status updated']);
        }

        // Find transaction by order ID
        $transaction = Transaction::where('midtrans_order_id', $orderId)->first();

        if (! $transaction) {
            Log::warning('Event transaction webhook: Transaction not found', [
                'order_id' => $orderId,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Transaction not found',
            ], 404);
        }

        if (($transaction->payment_gateway ?? null) !== 'midtrans') {
            return response()->json([
                'success' => false,
                'message' => 'Invalid payment gateway',
            ], 409);
        }

        $incomingMode = null;
        if (is_string($orderId) && str_contains($orderId, 'EVENT-SBX-')) {
            $incomingMode = 'sandbox';
        } elseif (is_string($orderId) && str_contains($orderId, 'EVENT-PRD-')) {
            $incomingMode = 'production';
        }

        $storedMode = (string) ($transaction->midtrans_mode ?? 'production');
        if ($incomingMode !== null && $incomingMode !== $storedMode) {
            Log::warning('Event transaction webhook: Mode mismatch', [
                'order_id' => $orderId,
                'incoming_mode' => $incomingMode,
                'stored_mode' => $storedMode,
                'transaction_id' => $transaction->id,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Mode mismatch',
            ], 409);
        }

        if (! $statusCode || ! $grossAmount || ! $signatureKey) {
            Log::warning('Event transaction webhook: Missing signature fields', [
                'order_id' => $orderId,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Missing signature fields',
            ], 400);
        }

        $serverKey = $storedMode === 'sandbox'
            ? (string) config('midtrans.server_key_sandbox')
            : (string) config('midtrans.server_key');

        if ($serverKey === '') {
            Log::error('Event transaction webhook: Server key not configured', [
                'order_id' => $orderId,
                'mode' => $storedMode,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Server key not configured',
            ], 500);
        }

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);
        if (! hash_equals($expectedSignature, (string) $signatureKey)) {
            Log::warning('Event transaction webhook: Invalid signature', [
                'order_id' => $orderId,
                'mode' => $storedMode,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Invalid signature',
            ], 401);
        }

        $resolvedChannel = $this->resolveMidtransChannel($payload);

        if (($transaction->payment_status ?? null) === 'paid') {
            $paidUpdate = [];
            if ($transactionStatus) {
                $paidUpdate['midtrans_transaction_status'] = $transactionStatus;
            }
            if ($resolvedChannel !== null && empty($transaction->payment_channel)) {
                $paidUpdate['payment_channel'] = $resolvedChannel;
            }
            if (! empty($paidUpdate)) {
                $transaction->update($paidUpdate);
            }

            return response()->json([
                'success' => true,
                'message' => 'Transaction already paid',
            ]);
        }

        // Check transaction status
        if ($transactionStatus == 'settlement' || $transactionStatus == 'capture') {
            $isFraudCleared = ($transactionStatus === 'settlement')
                || ($fraudStatus === null || $fraudStatus === '' || $fraudStatus === 'accept');

            if ($isFraudCleared) {
                $shouldDispatch = false;

                \Illuminate\Support\Facades\DB::transaction(function () use ($transaction, $orderId, $transactionStatus, $resolvedChannel, &$shouldDispatch) {
                    $lockedTx = Transaction::where('id', $transaction->id)->lockForUpdate()->first();
                    if (! $lockedTx || ($lockedTx->payment_status ?? null) === 'paid') {
                        if ($lockedTx && $transactionStatus) {
                            $lockedTx->update(['midtrans_transaction_status' => $transactionStatus]);
                        }
                        return;
                    }

                    $lockedTx->markAsPaid($orderId, $transactionStatus);
                    if ($resolvedChannel !== null) {
                        $lockedTx->update(['payment_channel' => $resolvedChannel]);
                    }
                    $shouldDispatch = true;
                });

                if ($shouldDispatch) {
                    ProcessPaidEventTransaction::dispatch($transaction->fresh());
                }

                return response()->json([
                    'success' => true,
                    'message' => $shouldDispatch ? 'Transaction processed successfully' : 'Transaction already paid',
                ]);
            }
        } elseif ($transactionStatus == 'pending') {
            // Transaction is pending
            $pendingUpdate = [
                'payment_status' => 'pending',
                'midtrans_transaction_status' => $transactionStatus,
            ];
            if ($resolvedChannel !== null) {
                $pendingUpdate['payment_channel'] = $resolvedChannel;
            }
            $transaction->update($pendingUpdate);

            return response()->json([
                'success' => true,
                'message' => 'Transaction pending',
            ]);
        } elseif (in_array($transactionStatus, ['deny', 'expire', 'cancel'], true)) {
            $targetPaymentStatus = $transactionStatus === 'expire' ? 'expired' : 'failed';
            $transaction->markAsFailed($orderId, $transactionStatus, $targetPaymentStatus);

            return response()->json([
                'success' => false,
                'message' => 'Transaction '.$transactionStatus,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'Unknown transaction status',
        ]);
    }

    protected function resolveMidtransChannel(array $payload): ?string
    {
        $paymentType = strtolower(trim((string) ($payload['payment_type'] ?? '')));
        if ($paymentType === '') {
            return null;
        }

        if ($paymentType === 'bank_transfer') {
            $vaNumbers = $payload['va_numbers'] ?? null;
            if (is_array($vaNumbers) && ! empty($vaNumbers[0]['bank'])) {
                return 'va_' . strtolower(trim((string) $vaNumbers[0]['bank']));
            }
            if (! empty($payload['permata_va_number'])) {
                return 'va_permata';
            }

            return 'bank_transfer';
        }

        if ($paymentType === 'echannel') {
            return 'va_mandiri';
        }

        if ($paymentType === 'cstore' && ! empty($payload['store'])) {
            return strtolower(trim((string) $payload['store']));
        }

        return $paymentType;
    }
}
