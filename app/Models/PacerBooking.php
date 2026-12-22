<?php

namespace App\Models;

use App\Enums\PacerBookingStatus;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PacerBooking extends Model
{
    public const SCHEME_FULL = 'full';

    public const SCHEME_DP_30 = 'dp_30';

    public const SCHEME_DP_50 = 'dp_50';

    public const BOOKING_TYPE_TRAINING = 'training';

    public const BOOKING_TYPE_RACE = 'race';

    protected $fillable = [
        'invoice_number',
        'runner_id',
        'pacer_id',
        'pacer_rate_id',
        'booking_type',
        'event_name',
        'race_date',
        'session_at',
        'distance',
        'target_pace',
        'requested_pace',
        'actual_pace',
        'meeting_point',
        'notes',
        'race_slot_status',
        'race_slot_amount',
        'race_slot_note',
        'travel_accommodation_status',
        'travel_accommodation_amount',
        'travel_accommodation_note',
        'subtotal_amount',
        'addons_amount',
        'fee_percent',
        'payment_scheme',
        'dp_percent',
        'dp_amount',
        'total_amount',
        'paid_amount',
        'remaining_amount',
        'balance_due_at',
        'balance_paid_at',
        'platform_fee_amount',
        'pacer_amount',
        'status',
        'midtrans_order_id',
        'snap_token',
        'paid_at',
        'accept_deadline_at',
        'quoted_at',
        'quote_approved_at',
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
            'session_at' => 'datetime',
            'race_slot_amount' => 'decimal:2',
            'travel_accommodation_amount' => 'decimal:2',
            'subtotal_amount' => 'decimal:2',
            'addons_amount' => 'decimal:2',
            'fee_percent' => 'decimal:2',
            'dp_percent' => 'decimal:2',
            'dp_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'paid_amount' => 'decimal:2',
            'remaining_amount' => 'decimal:2',
            'balance_due_at' => 'datetime',
            'balance_paid_at' => 'datetime',
            'platform_fee_amount' => 'decimal:2',
            'pacer_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'accept_deadline_at' => 'datetime',
            'quoted_at' => 'datetime',
            'quote_approved_at' => 'datetime',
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

    public function payments(): HasMany
    {
        return $this->hasMany(PacerBookingPayment::class)->orderBy('id');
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

    public function isContactUnlocked(): bool
    {
        return $this->isAccepted() && $this->escrowAmount() > 0;
    }

    public function isRaceBooking(): bool
    {
        return ($this->booking_type ?: self::BOOKING_TYPE_RACE) === self::BOOKING_TYPE_RACE;
    }

    public function isDpScheme(): bool
    {
        return in_array($this->payment_scheme, [self::SCHEME_DP_30, self::SCHEME_DP_50], true);
    }

    public function effectivePaidAmount(): float
    {
        return (float) $this->paid_amount;
    }

    public function effectiveRemainingAmount(): float
    {
        if ((float) $this->paid_amount > 0 || in_array($this->status, [
            PacerBookingStatus::REQUESTED->value,
            PacerBookingStatus::AWAITING_PAYMENT->value,
            PacerBookingStatus::PENDING->value,
        ], true)) {
            return max(0.0, (float) $this->remaining_amount);
        }

        return 0.0;
    }

    public function isFullyPaid(): bool
    {
        $total = (float) $this->total_amount;
        if ($total <= 0) {
            return true;
        }

        return $this->effectivePaidAmount() + 0.01 >= $total && $this->effectiveRemainingAmount() <= 0.01;
    }

    public function hasBalanceDue(): bool
    {
        return $this->effectivePaidAmount() > 0 && $this->effectiveRemainingAmount() > 0.01;
    }

    /**
     * Exact money held in escrow for this booking (safe for DP-only & legacy rows).
     */
    public function escrowAmount(): float
    {
        if ((float) $this->paid_amount > 0) {
            return (float) $this->paid_amount;
        }

        if ($this->statusEnum()->holdsEscrow()) {
            return (float) $this->total_amount;
        }

        return 0.0;
    }

    public function paymentSchemeLabel(): string
    {
        return match ($this->payment_scheme) {
            self::SCHEME_DP_30 => 'DP 30%',
            self::SCHEME_DP_50 => 'DP 50%',
            default => 'Lunas 100%',
        };
    }

    public function paymentStatusLabel(): string
    {
        if ($this->effectivePaidAmount() <= 0) {
            return 'Belum Dibayar';
        }

        if ($this->isFullyPaid()) {
            return 'Lunas';
        }

        $pct = $this->dp_percent ? number_format((float) $this->dp_percent, 0).'%' : '';

        return trim('DP '.$pct.' Dibayar');
    }

    public function effectiveSessionAt(): ?CarbonInterface
    {
        if ($this->session_at) {
            return $this->session_at;
        }

        return $this->race_date ? $this->race_date->copy()->endOfDay() : null;
    }

    public function sessionScheduleLabel(): string
    {
        if ($this->session_at) {
            return $this->session_at->format('d M Y, H:i').' WIB';
        }

        return $this->race_date ? $this->race_date->format('d M Y') : '-';
    }

    public function directSettlementTotal(): float
    {
        $slot = $this->race_slot_status === 'direct_settlement' ? (float) $this->race_slot_amount : 0.0;
        $travel = $this->travel_accommodation_status === 'direct_settlement' ? (float) $this->travel_accommodation_amount : 0.0;

        return $slot + $travel;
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
