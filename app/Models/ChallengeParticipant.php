<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ChallengeParticipant extends Model
{
    public const STATUS_REGISTERED = 'registered';

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_DISQUALIFIED = 'disqualified';

    public const DEPOSIT_HELD = 'held';

    public const DEPOSIT_REFUNDED = 'refunded';

    public const DEPOSIT_FORFEITED = 'forfeited';

    protected $fillable = [
        'challenge_id',
        'user_id',
        'joined_at',
        'status',
        'deposit_amount_paid',
        'deposit_status',
        'deposit_refunded_at',
        'progress_value',
        'best_pace_sec_per_km',
        'best_time_sec',
        'final_rank',
        'final_result',
        'last_synced_at',
        'verified_by',
        'verified_at',
        'disqualified_reason',
    ];

    protected function casts(): array
    {
        return [
            'joined_at' => 'datetime',
            'deposit_amount_paid' => 'integer',
            'deposit_refunded_at' => 'datetime',
            'progress_value' => 'float',
            'best_pace_sec_per_km' => 'integer',
            'best_time_sec' => 'integer',
            'final_rank' => 'integer',
            'final_result' => 'array',
            'last_synced_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function challenge(): BelongsTo
    {
        return $this->belongsTo(Challenge::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function clueSubmissions(): HasMany
    {
        return $this->hasMany(ChallengeClueSubmission::class, 'participant_id')->orderBy('clue_index')->orderByDesc('submitted_at');
    }

    public function getProgressPercentAttribute(): int
    {
        $target = (float) ($this->challenge?->target_value ?? 0);
        if ($target <= 0) {
            return $this->status === self::STATUS_COMPLETED ? 100 : 0;
        }

        return (int) min(100, max(0, round(((float) $this->progress_value / $target) * 100)));
    }

    public function getFormattedProgressAttribute(): string
    {
        $challenge = $this->challenge;
        if (! $challenge) {
            return (string) $this->progress_value;
        }

        $targetLabel = $challenge->formatTargetNumber($challenge->target_value);
        $currentLabel = $challenge->formatTargetNumber($this->progress_value);

        return match ($challenge->type) {
            Challenge::TYPE_DISTANCE => "{$currentLabel}K dari {$targetLabel}K",
            Challenge::TYPE_CLUE_HUNT => "Clue {$currentLabel} dari {$targetLabel} ditemukan",
            Challenge::TYPE_STREAK => "Streak {$currentLabel} dari {$targetLabel} hari",
            default => "{$currentLabel} / {$targetLabel}",
        };
    }

    public function getFormattedPaceAttribute(): ?string
    {
        if (! $this->best_pace_sec_per_km || $this->best_pace_sec_per_km <= 0) {
            return $this->final_result['pace_formatted'] ?? null;
        }

        $mins = intdiv($this->best_pace_sec_per_km, 60);
        $secs = $this->best_pace_sec_per_km % 60;

        return sprintf('%d:%02d /km', $mins, $secs);
    }
}
