<div style="font-family: Arial, sans-serif; max-width: 640px; margin: 0 auto; padding: 24px; color: #111827;">
    <h2 style="margin: 0 0 8px 0;">Pembayaran Booking Pacer Berhasil ({{ $booking->paymentStatusLabel() }})</h2>
    <p style="margin: 0 0 16px 0; color: #374151;">
        Pembayaran jasa untuk booking <strong>{{ $booking->invoice_number }}</strong> telah masuk dan diamankan di escrow RuangLari.
    </p>

    <div style="border: 1px solid #E5E7EB; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
        <div style="font-size: 12px; color: #6B7280; text-transform: uppercase; letter-spacing: 0.06em;">Invoice</div>
        <div style="font-size: 18px; font-weight: 700; margin-top: 4px;">{{ $booking->invoice_number }}</div>
        <div style="margin-top: 12px; font-size: 14px; color: #111827; line-height: 1.6;">
            <div><strong>Runner:</strong> {{ $booking->runner->name }}</div>
            <div><strong>Pacer:</strong> {{ $booking->pacer->user->name }}</div>
            <div><strong>Jenis Sesi:</strong> {{ $booking->isRaceBooking() ? 'Race / Lomba' : 'Sesi Latihan' }}</div>
            <div><strong>Nama Sesi / Lomba:</strong> {{ $booking->event_name ?: '-' }}</div>
            <div><strong>Jadwal Sesi:</strong> {{ $booking->sessionScheduleLabel() }}</div>
            <div><strong>Jarak:</strong> {{ $booking->distance ?: '-' }}</div>
            <div><strong>Target Pace:</strong> {{ $booking->requested_pace ?: ($booking->target_pace ?: '-') }}</div>
            <div><strong>Titik Temu:</strong> {{ $booking->meeting_point ?: '-' }}</div>
            @if($booking->addons->isNotEmpty())
                <div><strong>Addon:</strong> {{ $booking->addons->map(fn($a) => $a->name . ' (' . ((float) $a->price > 0 ? 'Rp ' . number_format((float) $a->price, 0, ',', '.') : 'Gratis') . ')')->implode(', ') }}</div>
            @endif
            <div><strong>Total Jasa:</strong> Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}</div>
            <div><strong>Sudah Dibayar (Escrow):</strong> Rp {{ number_format($booking->escrowAmount(), 0, ',', '.') }}</div>
            @if($booking->hasBalanceDue())
                <div><strong>Sisa Pelunasan:</strong> Rp {{ number_format($booking->effectiveRemainingAmount(), 0, ',', '.') }} (jatuh tempo {{ $booking->balance_due_at ? $booking->balance_due_at->format('d M Y, H:i').' WIB' : 'H-1' }})</div>
            @endif
        </div>
    </div>

    <p style="margin: 0 0 16px 0; color: #374151;">
        @if($booking->isContactUnlocked())
            Kontak koordinasi WhatsApp kini sudah terbuka di RuangLari. Silakan login untuk berkoordinasi mengenai jadwal, slot race, dan transportasi bila diperlukan.
        @else
            Silakan login ke RuangLari untuk konfirmasi booking dan koordinasi.
        @endif
    </p>

    <p style="margin: 0; font-size: 12px; color: #6B7280;">
        Email ini dikirim otomatis oleh RuangLari.
    </p>
</div>
