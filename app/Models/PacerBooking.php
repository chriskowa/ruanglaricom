<?php

namespace App\Models;

use App\Enums\PacerBookingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PacerBooking extends Model
{
    protected $fillable = [
        'invoice_number',
        'runner_id',
        'pacer_id',
        'pacer_rate_id',
        'event_name',
        'race_date',
        'distance',
        'target_pace',
        'requested_pace',
        'actual_pace',
        'meeting_point',
        'notes',
        'subtotal_amount',
        'addons_amount',
        'fee_percent',
        'total_amount',
        'platform_fee_amount',
        'pacer_amount',
        'status',
        'midtrans_order_id',
        'snap_token',
        'paid_at',
        'accept_deadline_at',
        'confirmed_at',
        'auto_complete_at',
        'dispute_deadline_at',
        'completed_at',
        'cancelled_at',
        'declined_at',
        'cancel_reason',
        'cancelled_by',
        'disputed_at',
        'dispute_reason',
        'dispute_evidence_url',
        'dispute_resolution',
        'dispute_resolved_by',
        'dispute_resolved_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'race_date' => 'date',
            'subtotal_amount' => 'decimal:2',
            'addons_amount' => 'decimal:2',
            'fee_percent' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'platform_fee_amount' => 'decimal:2',
            'pacer_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'accept_deadline_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'auto_complete_at' => 'datetime',
            'dispute_deadline_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'declined_at' => 'datetime',
            'disputed_at' => 'datetime',
            'dispute_resolved_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function runner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'runner_id');
    }

    public function pacer(): BelongsTo
    {
        return $this->belongsTo(Pacer::class);
    }

    public function rate(): BelongsTo
    {
        return $this->belongsTo(PacerRate::class, 'pacer_rate_id');
    }

    public function addons(): HasMany
    {
        return $this->hasMany(PacerBookingAddon::class);
    }

    public function review(): HasOne
    {
        return $this->hasOne(PacerReview::class);
    }

    public function disputeResolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dispute_resolved_by');
    }

    public function statusEnum(): PacerBookingStatus
    {
        return PacerBookingStatus::tryFrom((string) $this->status) ?? PacerBookingStatus::PENDING;
    }

    public function isAccepted(): bool
    {
        return $this->statusEnum()->isAccepted();
    }

    public function canBeDisputed(): bool
    {
        if (! in_array($this->status, [PacerBookingStatus::PAID->value, PacerBookingStatus::ACCEPTED->value, PacerBookingStatus::CONFIRMED->value], true)) {
            return false;
        }

        return $this->dispute_deadline_at === null || now()->lte($this->dispute_deadline_at);
    }

    public function canBeReviewed(): bool
    {
        if ($this->status !== PacerBookingStatus::COMPLETED->value) {
            return false;
        }

        return $this->relationLoaded('review') ? $this->review === null : ! $this->review()->exists();
    }
}
