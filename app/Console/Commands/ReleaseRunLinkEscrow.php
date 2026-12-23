<?php

namespace App\Console\Commands;

use App\Services\RunLinkOrderService;
use Illuminate\Console\Command;

class ReleaseRunLinkEscrow extends Command
{
    protected $signature = 'runlink:release-escrow';

    protected $description = 'Release matured RunLink digital product escrow funds to creator wallets';

    public function handle(RunLinkOrderService $orderService): int
    {
        $released = $orderService->releaseDueEscrows();
        $this->info("Released {$released} RunLink digital order(s).");

        return self::SUCCESS;
    }
}
