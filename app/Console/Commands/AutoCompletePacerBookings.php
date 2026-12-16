<?php

namespace App\Console\Commands;

use App\Services\PacerBookingService;
use Illuminate\Console\Command;

class AutoCompletePacerBookings extends Command
{
    protected $signature = 'pacer:auto-complete';

    protected $description = 'Auto-complete accepted pacer bookings past the 3-day dispute window and release escrow payout.';

    public function handle(PacerBookingService $bookingService): int
    {
        $count = $bookingService->autoCompleteEligible();
        $this->info("Auto-completed and released payout for {$count} pacer booking(s).");

        return self::SUCCESS;
    }
}
