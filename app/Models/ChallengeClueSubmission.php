<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ChallengeClueSubmission extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    protected $fillable = [
        'participant_id',
        'clue_index',
        'photo_url',
        'strava_activity_url',
        'notes',
        'submitted_at',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'clue_index' => 'integer',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function participant(): BelongsTo
    {
        return $this->belongsTo(ChallengeParticipant::class, 'participant_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function getResolvedPhotoUrlAttribute(): ?string
    {
        if (! $this->photo_url) {
            return null;
        }
        if (Str::startsWith($this->photo_url, ['http://', 'https://', '/'])) {
            return $this->photo_url;
        }

        return asset('storage/'.$this->photo_url);
    }
}
