<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RunLinkDigitalOrder extends Model
{
    protected $table = 'runlink_digital_orders';

    protected $fillable = [
        'invoice_number',
        'buyer_id',
        'seller_id',
        'product_id',
        'amount',
        'fee_percent',
        'platform_fee_amount',
        'seller_amount',
        'status',
        'midtrans_order_id',
        'snap_token',
        'paid_at',
        'escrow_locked_at',
        'escrow_release_at',
        'completed_at',
        'download_count',
        'max_downloads',
        'last_downloaded_at',
        'dispute_reason',
        'dispute_resolution',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'fee_percent' => 'decimal:2',
            'platform_fee_amount' => 'decimal:2',
            'seller_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'escrow_locked_at' => 'datetime',
            'escrow_release_at' => 'datetime',
            'completed_at' => 'datetime',
            'download_count' => 'integer',
            'max_downloads' => 'integer',
            'last_downloaded_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'seller_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(RunLinkDigitalProduct::class, 'product_id')->withTrashed();
    }

    public function canDownload(): bool
    {
        return in_array($this->status, ['paid', 'completed'], true)
            && $this->download_count < $this->max_downloads;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'pending' => 'Menunggu Pembayaran',
            'paid' => 'Lunas (Masa Proteksi)',
            'completed' => 'Selesai',
            'disputed' => 'Dalam Sengketa',
            'refunded' => 'Dana Dikembalikan',
            'cancelled' => 'Dibatalkan',
            default => strtoupper((string) $this->status),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'pending' => 'bg-amber-950 text-amber-300 border-amber-800',
            'paid' => 'bg-sky-950 text-sky-300 border-sky-800',
            'completed' => 'bg-lime-950 text-lime-300 border-lime-800',
            'disputed' => 'bg-rose-950 text-rose-300 border-rose-800',
            default => 'bg-slate-900 text-slate-300 border-slate-700',
        };
    }
}
