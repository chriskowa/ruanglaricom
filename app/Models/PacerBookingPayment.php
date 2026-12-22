<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PacerBookingPayment extends Model
{
    public const TYPE_FULL = 'full';

    public const TYPE_DP = 'dp';

    public const TYPE_BALANCE = 'balance';

    public const STATUS_PENDING = 'pending';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'pacer_booking_id',
        'payment_type',
        'amount',
        'midtrans_order_id',
        'snap_token',
        'status',
        'paid_at',
        'escrow_locked_at',
        'gateway_meta',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'escrow_locked_at' => 'datetime',
            'gateway_meta' => 'array',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(PacerBooking::class, 'pacer_booking_id');
    }

    public function typeLabel(): string
    {
        return match ($this->payment_type) {
            self::TYPE_DP => 'Uang Muka (DP)',
            self::TYPE_BALANCE => 'Pelunasan Sisa',
            default => 'Pembayaran Penuh',
        };
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }
}
