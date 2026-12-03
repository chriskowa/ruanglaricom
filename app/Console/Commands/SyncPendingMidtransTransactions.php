<?php

namespace App\Console\Commands;

use App\Models\Transaction;
use App\Services\MidtransService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SyncPendingMidtransTransactions extends Command
{
    protected $signature = 'events:sync-pending-midtrans
                            {--hours=72 : Look back window in hours for pending Midtrans transactions}
                            {--limit=40 : Maximum transactions to check per run}
                            {--event= : Optional specific event ID to sync}';

    protected $description = 'Reconcile pending Midtrans event transactions via Midtrans Status API as a webhook fallback';

    public function handle(MidtransService $midtransService): int
    {
        $hours = max(1, (int) $this->option('hours'));
        $limit = max(1, min(200, (int) $this->option('limit')));
        $eventId = $this->option('event');

        $query = Transaction::query()
            ->where('payment_gateway', 'midtrans')
            ->where('payment_status', 'pending')
            ->whereNotNull('midtrans_order_id')
            ->where('midtrans_order_id', '!=', '')
            ->where('created_at', '>=', now()->subHours($hours))
            ->orderBy('updated_at', 'asc')
            ->limit($limit);

        if ($eventId !== null && $eventId !== '') {
            $query->where('event_id', (int) $eventId);
        }

        $pendingTransactions = $query->get();

        if ($pendingTransactions->isEmpty()) {
            return self::SUCCESS;
        }

        $paidCount = 0;
        $failedCount = 0;
        $unchangedCount = 0;
        $errorCount = 0;

        foreach ($pendingTransactions as $tx) {
            $result = $midtransService->syncEventTransactionStatus($tx);

            if (! ($result['success'] ?? false)) {
                $errorCount++;
                // Rotate checked timestamp so a 404/unopened Snap session doesn't block newer pending rows
                $tx->touch();
                continue;
            }

            if ($result['changed'] ?? false) {
                if (($result['payment_status'] ?? '') === 'paid') {
                    $paidCount++;
                } else {
                    $failedCount++;
                }
            } else {
                $unchangedCount++;
                $tx->touch();
            }
        }

        if ($paidCount > 0 || $failedCount > 0) {
            Log::info('events:sync-pending-midtrans completed', [
                'checked' => $pendingTransactions->count(),
                'paid' => $paidCount,
                'failed_or_expired' => $failedCount,
                'still_pending' => $unchangedCount,
                'errors' => $errorCount,
            ]);
        }

        $this->info("Checked {$pendingTransactions->count()} pending Midtrans tx: {$paidCount} paid, {$failedCount} failed/expired, {$unchangedCount} pending, {$errorCount} errors.");

        return self::SUCCESS;
    }
}
