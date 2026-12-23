<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RunLinkServiceOrder extends Model
{
    protected $table = 'runlink_service_orders';

    protected $fillable = [
        'invoice_number',
        'buyer_id',
        'seller_id',
        'service_id',
        'package_id',
        'service_title_snapshot',
        'package_name_snapshot',
        'qty',
        'unit_price',
        'amount',
        'fee_percent',
        'platform_fee_amount',
        'seller_amount',
        'status',
        'fulfillment_mode',
        'preferred_date',
        'pickup_address',
        'customer_note',
        'seller_note',
        'midtrans_order_id',
        'snap_token',
        'paid_at',
        'escrow_locked_at',
        'ready_at',
        'auto_complete_at',
        'completed_at',
        'dispute_reason',
        'dispute_resolution',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'preferred_date' => 'date',
            'qty' => 'integer',
            'unit_price' => 'decimal:2',
            'amount' => 'decimal:2',
            'fee_percent' => 'decimal:2',
            'platform_fee_amount' => 'decimal:2',
            'seller_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'escrow_locked_at' => 'datetime',
            'ready_at' => 'datetime',
            'auto_complete_at' => 'datetime',
            'completed_at' => 'datetime',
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

    public function service(): BelongsTo
    {
        return $this->belongsTo(RunLinkService::class, 'service_id')->withTrashed();
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(RunLinkServicePackage::class, 'package_id');
    }

    public function holdsEscrow(): bool
    {
        return in_array($this->status, ['paid', 'in_progress', 'ready', 'disputed'], true)
            && $this->escrow_locked_at !== null;
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'requested' => 'Menunggu Konfirmasi Penyedia',
            'pending' => 'Menunggu Pembayaran',
            'paid' => 'Sudah Dibayar (Escrow)',
            'in_progress' => 'Sedang Dikerjakan',
            'ready' => 'Siap Diambil / Diantar',
            'completed' => 'Selesai',
            'disputed' => 'Dalam Sengketa',
            'refunded' => 'Dana Dikembalikan',
            'declined' => 'Ditolak Penyedia',
            'cancelled' => 'Dibatalkan',
            default => strtoupper((string) $this->status),
        };
    }

    public function statusBadgeClass(): string
    {
        return match ($this->status) {
            'requested' => 'bg-sky-950 text-sky-300 border-sky-800',
            'pending' => 'bg-amber-950 text-amber-300 border-amber-800',
            'paid', 'in_progress' => 'bg-sky-950 text-sky-300 border-sky-800',
            'ready', 'completed' => 'bg-lime-950 text-lime-300 border-lime-800',
            'disputed' => 'bg-rose-950 text-rose-300 border-rose-800',
            default => 'bg-slate-900 text-slate-300 border-slate-700',
        };
    }
}
