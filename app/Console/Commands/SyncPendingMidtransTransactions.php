<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Services\MidtransService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncPendingMidtransTransactions extends Command
{
    protected $signature = 'events:sync-pending-midtrans
                            {--hours=72 : Look back window in hours for Midtrans transactions}
                            {--limit=40 : Maximum transactions to check per run}
                            {--event= : Optional specific event ID to sync}
                            {--reverify-paid : Also re-verify paid Midtrans transactions that do not yet have settlement/capture status}';

    protected $description = 'Reconcile pending or unverified-paid Midtrans event transactions via Midtrans Status API';

    public function handle(MidtransService $midtransService): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $limit = max(1, min(200, (int) $this->option('limit')));
        $eventId = $this->option('event');
        $reverifyPaid = (bool) $this->option('reverify-paid');

        $query = Transaction::query()
            ->where('payment_gateway', 'midtrans')
            ->whereNotNull('midtrans_order_id')
            ->where('midtrans_order_id', '!=', '')
            ->where('created_at', '>=', now()->subHours($hours))
            ->orderBy('updated_at', 'asc')
            ->limit($limit);

        if ($reverifyPaid) {
            $query->where('payment_status', 'paid')
                ->where('final_amount', '>', 0)
                ->where(function ($m) {
                    $m->whereNull('midtrans_mode')->orWhere('midtrans_mode', '!=', 'sandbox');
                })
                ->where('midtrans_order_id', 'not like', 'EVENT-SBX-%')
                ->where('midtrans_order_id', 'not like', 'TEST-%')
                ->where(function ($s) {
                    $s->whereNull('midtrans_transaction_status')
                        ->orWhereNotIn('midtrans_transaction_status', ['settlement', 'capture', 'not_found', 'expire', 'cancel', 'deny']);
                });
        } else {
            $query->where('payment_status', 'pending');
        }

        if ($eventId !== null && $eventId !== '') {
            $query->where('event_id', (int) $eventId);
        }

        $transactions = $query->get();

        if ($transactions->isEmpty()) {
            return self::SUCCESS;
        }

        $settledCount = 0;
        $failedOrMismatchCount = 0;
        $unchangedCount = 0;
        $errorCount = 0;

        foreach ($transactions as $tx) {
            $result = $midtransService->syncEventTransactionStatus($tx, $reverifyPaid);

            if (! ($result['success'] ?? false)) {
                $errorCount++;
                $tx->touch();
                continue;
            }

            if ($result['changed'] ?? false) {
                $mtStatus = strtolower((string) ($result['midtrans_transaction_status'] ?? ''));
                if (in_array($mtStatus, ['settlement', 'capture'], true)) {
                    $settledCount++;
                } else {
                    $failedOrMismatchCount++;
                }
            } else {
                $unchangedCount++;
                $tx->touch();
            }
        }

        if ($settledCount > 0 || $failedOrMismatchCount > 0) {
            Log::info('events:sync-pending-midtrans completed', [
                'mode' => $reverifyPaid ? 'reverify_paid' : 'pending',
                'checked' => $transactions->count(),
                'settled' => $settledCount,
                'failed_or_unsettled' => $failedOrMismatchCount,
                'unchanged' => $unchangedCount,
                'errors' => $errorCount,
            ]);
        }

        $modeLabel = $reverifyPaid ? 'unverified-paid' : 'pending';
        $this->info("Checked {$transactions->count()} {$modeLabel} Midtrans tx: {$settledCount} settled, {$failedOrMismatchCount} expired/unsettled, {$unchangedCount} unchanged, {$errorCount} errors.");

        return self::SUCCESS;
    }
}
