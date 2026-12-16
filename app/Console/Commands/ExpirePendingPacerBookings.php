<?php

namespace App\Console\Commands;

use App\Services\PacerBookingService;
use Illuminate\Console\Command;

class ExpirePendingPacerBookings extends Command
{
    protected $signature = 'pacer:expire-pending-requests';

    protected $description = 'Auto-decline paid pacer bookings unaccepted after 24 hours and refund runner wallet 100%.';

    public function handle(PacerBookingService $bookingService): int
    {
        $count = $bookingService->expirePendingRequests();
        $this->info("Expired and refunded {$count} pacer booking(s).");

        return self::SUCCESS;
    }
}
