<?php

namespace App\Console\Commands;

use App\Services\RunLinkServiceOrderService;
use Illuminate\Console\Command;

class ReleaseRunLinkServiceEscrow extends Command
{
    protected $signature = 'runlink:release-service-escrow';

    protected $description = 'Auto-complete and release matured RunLink service escrow funds to provider wallets';

    public function handle(RunLinkServiceOrderService $orderService): int
    {
        $released = $orderService->releaseDueEscrows();
        $this->info("Released {$released} RunLink service order(s).");

        return self::SUCCESS;
    }
}
