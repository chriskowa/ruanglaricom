<?php

namespace App\Enums;

enum PacerBookingStatus: string
{
    case REQUESTED = 'requested';
    case AWAITING_PAYMENT = 'awaiting_payment';
    case PENDING = 'pending'; // legacy: created straight to payment
    case PAID = 'paid'; // legacy: paid before pacer confirmed
    case ACCEPTED = 'accepted';
    case CONFIRMED = 'confirmed'; // legacy alias treated identically to accepted
    case COMPLETED = 'completed';
    case CANCELLED = 'cancelled';
    case DECLINED = 'declined';
    case DISPUTED = 'disputed';
    case REFUNDED = 'refunded';
    case EXPIRED = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::REQUESTED => 'Menunggu Cek Ketersediaan',
            self::AWAITING_PAYMENT => 'Disetujui (Menunggu Pembayaran)',
            self::PENDING => 'Menunggu Pembayaran',
            self::PAID => 'Menunggu Konfirmasi Pacer',
            self::ACCEPTED, self::CONFIRMED => 'Diterima & Berjalan',
            self::COMPLETED => 'Selesai',
            self::CANCELLED => 'Dibatalkan',
            self::DECLINED => 'Ditolak Pacer',
            self::DISPUTED => 'Dalam Sengketa',
            self::REFUNDED => 'Dana Dikembalikan',
            self::EXPIRED => 'Kedaluwarsa (24 Jam)',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::REQUESTED => 'bg-sky-950 text-sky-300 border-sky-800',
            self::AWAITING_PAYMENT => 'bg-amber-950 text-amber-300 border-amber-800',
            self::PENDING => 'bg-slate-800 text-slate-300 border-slate-700',
            self::PAID => 'bg-amber-950 text-amber-300 border-amber-800',
            self::ACCEPTED, self::CONFIRMED => 'bg-lime-950 text-lime-300 border-lime-800',
            self::COMPLETED => 'bg-lime-950 text-lime-300 border-lime-800',
            self::DISPUTED => 'bg-rose-950 text-rose-300 border-rose-800',
            self::DECLINED, self::CANCELLED, self::REFUNDED, self::EXPIRED => 'bg-slate-900 text-slate-400 border-slate-800',
        };
    }

    public function isAccepted(): bool
    {
        return $this === self::ACCEPTED || $this === self::CONFIRMED;
    }

    public function unlocksContact(): bool
    {
        return in_array($this, [
            self::ACCEPTED,
            self::CONFIRMED,
        ], true);
    }

    public function holdsEscrow(): bool
    {
        return in_array($this, [
            self::PAID,
            self::ACCEPTED,
            self::CONFIRMED,
            self::DISPUTED,
        ], true);
    }
}
