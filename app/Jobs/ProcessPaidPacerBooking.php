<?php

namespace App\Jobs;

use App\Models\PacerBooking;
use App\Services\PacerBookingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class ProcessPaidPacerBooking implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param  array<string, mixed>  $gatewayMeta
     */
    public function __construct(
        public int $bookingId,
        public array $gatewayMeta = []
    ) {}

    public function handle(PacerBookingService $bookingService): void
    {
        $booking = PacerBooking::find($this->bookingId);
        if (! $booking) {
            return;
        }

        $bookingService->lockEscrowAndNotify($booking, $this->gatewayMeta);
    }
}
