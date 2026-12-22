<div style="font-family: Arial, sans-serif; max-width: 640px; margin: 0 auto; padding: 24px; color: #111827;">
    <h2 style="margin: 0 0 8px 0;">Permintaan Cek Ketersediaan Pacer Terkirim</h2>
    <p style="margin: 0 0 16px 0; color: #374151;">
        Hai {{ $booking->runner->name ?? 'Runner' }}, permintaan jadwal kamu telah dikirim ke pacer.
        <strong>Belum ada pembayaran yang dilakukan sekarang</strong> — kamu baru membayar setelah pacer menyetujui ketersediaan dan rincian biaya.
    </p>

    <div style="border: 1px solid #E5E7EB; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
        <div style="font-size: 12px; color: #6B7280; text-transform: uppercase; letter-spacing: 0.06em;">Nomor Invoice</div>
        <div style="font-size: 18px; font-weight: 700; margin-top: 4px;">{{ $booking->invoice_number }}</div>
        <div style="margin-top: 12px; font-size: 14px; color: #111827; line-height: 1.6;">
            <div><strong>Pacer:</strong> {{ $booking->pacer->user->name ?? '-' }}</div>
            <div><strong>Jenis Sesi:</strong> {{ $booking->isRaceBooking() ? 'Race / Lomba' : 'Sesi Latihan' }}</div>
            <div><strong>Nama Sesi / Lomba:</strong> {{ $booking->event_name ?: '-' }}</div>
            <div><strong>Jadwal Sesi:</strong> {{ $booking->sessionScheduleLabel() }}</div>
            <div><strong>Jarak:</strong> {{ $booking->distance ?: '-' }}</div>
            <div><strong>Target Pace:</strong> {{ $booking->requested_pace ?: ($booking->target_pace ?: '-') }}</div>
            <div><strong>Titik Temu:</strong> {{ $booking->meeting_point ?: '-' }}</div>
            <div><strong>Pilihan Pembayaran:</strong> {{ $booking->paymentSchemeLabel() }}</div>
        </div>
    </div>

    <div style="border: 1px solid #E5E7EB; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
        <div style="font-size: 12px; color: #6B7280; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 8px;">Rincian Jasa (Escrow RuangLari)</div>
        <div style="font-size: 14px; color: #111827; line-height: 1.7;">
            <div>
                <strong>{{ $booking->rate?->label ?? 'Layanan Pacing' }}:</strong>
                Rp {{ number_format((float) ($booking->subtotal_amount > 0 ? $booking->subtotal_amount : $booking->total_amount), 0, ',', '.') }}
            </div>
            @foreach($booking->addons as $addon)
                <div style="color: #374151;">
                    + Addon ({{ $addon->name }}):
                    {{ (float) $addon->price > 0 ? 'Rp '.number_format((float) $addon->price, 0, ',', '.') : 'Nego / tentukan pacer' }}
                </div>
            @endforeach
            <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #E5E7EB; font-size: 16px; font-weight: 700;">
                Total Jasa: Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}
            </div>
            @if($booking->isDpScheme())
                <div style="font-size: 13px; color: #374151; margin-top: 4px;">
                    Estimasi DP ({{ number_format((float) $booking->dp_percent, 0) }}%): Rp {{ number_format((float) $booking->dp_amount, 0, ',', '.') }}
                    (pelunasan H-1{{ $booking->balance_due_at ? ' / '.$booking->balance_due_at->format('d M Y, H:i').' WIB' : '' }})
                </div>
            @endif
        </div>
    </div>

    @if($booking->race_slot_status === 'direct_settlement' || $booking->travel_accommodation_status === 'direct_settlement')
        <div style="border: 1px solid #E5E7EB; border-radius: 8px; padding: 14px 16px; margin-bottom: 16px; font-size: 13px; color: #374151;">
            <strong style="display: block; color: #111827; margin-bottom: 4px;">Catatan Biaya Langsung Runner &amp; Pacer (Di Luar RuangLari)</strong>
            @if($booking->race_slot_status === 'direct_settlement')
                <div>Estimasi Slot Race: Rp {{ number_format((float) $booking->race_slot_amount, 0, ',', '.') }} {{ $booking->race_slot_note ? '('.$booking->race_slot_note.')' : '' }}</div>
            @endif
            @if($booking->travel_accommodation_status === 'direct_settlement')
                <div>Estimasi Transport &amp; Akomodasi: Rp {{ number_format((float) $booking->travel_accommodation_amount, 0, ',', '.') }} {{ $booking->travel_accommodation_note ? '('.$booking->travel_accommodation_note.')' : '' }}</div>
            @endif
        </div>
    @endif

    <p style="margin: 0 0 18px 0;">
        <a href="{{ route('runner.pacer-bookings.my') }}" style="display: inline-block; background: #111827; color: #CCFF00; text-decoration: none; font-weight: 700; padding: 10px 18px; border-radius: 6px;">
            Pantau Status Booking
        </a>
    </p>

    <p style="margin: 0; font-size: 12px; color: #6B7280;">
        Pacer memiliki waktu hingga 24 jam untuk mengonfirmasi ketersediaan jadwal. Email ini dikirim otomatis oleh RuangLari.
    </p>
</div>
