<div style="font-family: Arial, sans-serif; max-width: 640px; margin: 0 auto; padding: 24px; color: #111827;">
    <h2 style="margin: 0 0 8px 0;">Pesanan Pacer Berhasil Dibuat</h2>
    <p style="margin: 0 0 16px 0; color: #374151;">
        Hai {{ $booking->runner->name ?? 'Runner' }}, pesanan jasa pacer kamu telah tercatat dan menunggu pembayaran.
    </p>

    <div style="border: 1px solid #E5E7EB; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
        <div style="font-size: 12px; color: #6B7280; text-transform: uppercase; letter-spacing: 0.06em;">Nomor Invoice</div>
        <div style="font-size: 18px; font-weight: 700; margin-top: 4px;">{{ $booking->invoice_number }}</div>
        <div style="margin-top: 12px; font-size: 14px; color: #111827; line-height: 1.6;">
            <div><strong>Pacer:</strong> {{ $booking->pacer->user->name ?? '-' }}</div>
            <div><strong>Lomba / Sesi:</strong> {{ $booking->event_name ?: '-' }}</div>
            <div><strong>Tanggal:</strong> {{ $booking->race_date ? $booking->race_date->format('d M Y') : '-' }}</div>
            <div><strong>Jarak:</strong> {{ $booking->distance ?: '-' }}</div>
            <div><strong>Target Pace:</strong> {{ $booking->requested_pace ?: ($booking->target_pace ?: '-') }}</div>
            <div><strong>Titik Temu:</strong> {{ $booking->meeting_point ?: '-' }}</div>
        </div>
    </div>

    <div style="border: 1px solid #E5E7EB; border-radius: 8px; padding: 16px; margin-bottom: 16px;">
        <div style="font-size: 12px; color: #6B7280; text-transform: uppercase; letter-spacing: 0.06em; margin-bottom: 8px;">Rincian Biaya</div>
        <div style="font-size: 14px; color: #111827; line-height: 1.7;">
            <div>
                <strong>{{ $booking->rate?->label ?? 'Layanan Pacing' }}:</strong>
                Rp {{ number_format((float) ($booking->subtotal_amount > 0 ? $booking->subtotal_amount : $booking->total_amount), 0, ',', '.') }}
            </div>
            @foreach($booking->addons as $addon)
                <div style="color: #374151;">
                    + Addon ({{ $addon->name }}): Rp {{ number_format((float) $addon->price, 0, ',', '.') }}
                </div>
            @endforeach
            <div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #E5E7EB; font-size: 16px; font-weight: 700;">
                Total Pembayaran: Rp {{ number_format((float) $booking->total_amount, 0, ',', '.') }}
            </div>
        </div>
    </div>

    <p style="margin: 0 0 18px 0;">
        <a href="{{ route('pacer.bookings.pay', $booking->id) }}" style="display: inline-block; background: #111827; color: #CCFF00; text-decoration: none; font-weight: 700; padding: 10px 18px; border-radius: 6px;">
            Lanjutkan Pembayaran Sekarang
        </a>
    </p>

    <p style="margin: 0; font-size: 12px; color: #6B7280;">
        Dana ditahan aman di escrow RuangLari sampai sesi selesai. Email ini dikirim otomatis oleh RuangLari.
    </p>
</div>
