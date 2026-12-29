<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Participant extends Model
{
    use HasFactory;

    protected $fillable = [
        'transaction_id',
        'event_package_id',
        'race_category_id',
        'name',
        'bib_name',
        'gender',
        'phone',
        'email',
        'id_card',
        'address',
        'city',
        'province',
        'postal_code',
        'emergency_contact_name',
        'emergency_contact_relation',
        'emergency_contact_number',
        'date_of_birth',
        'target_time',
        'bib_number',
        'jersey_size',
        'blood_type',
        'medical_history',
        'strava_url',
        'photo',
        'addons',
        'status',
        'is_picked_up',
        'picked_up_at',
        'picked_up_by',
        'price_type',
        'isApproved',
        'result_time_ms',
        'podium_position',
        'podium_group',
        'podium_label',
        'podium_verified_at',
        'podium_verified_by',
        'notes',
    ];

    protected $casts = [
        'isApproved' => 'boolean',
        'is_picked_up' => 'boolean',
        'picked_up_at' => 'datetime',
        'podium_position' => 'integer',
        'podium_verified_at' => 'datetime',
        'addons' => 'array',
        'date_of_birth' => 'date',
    ];

    public function getFormattedResultTimeAttribute(): ?string
    {
        $ms = (int) ($this->result_time_ms ?? 0);
        if ($ms <= 0) {
            return null;
        }
        $totalSec = (int) floor($ms / 1000);
        $h = (int) floor($totalSec / 3600);
        $m = (int) floor(($totalSec % 3600) / 60);
        $s = $totalSec % 60;

        return sprintf('%02d:%02d:%02d', $h, $m, $s);
    }

    public function getIsPodiumAttribute(): bool
    {
        $pos = (int) ($this->podium_position ?? 0);

        return $pos >= 1 && $pos <= 10;
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(EventPackage::class, 'event_package_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(RaceCategory::class, 'race_category_id');
    }

    public function supports(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ParticipantSupport::class);
    }

    public function getDisplayBibNameAttribute(): string
    {
        return trim((string) ($this->bib_name ?: $this->name));
    }

    /**
     * Calculate age group based on event start date
     */
    public function getAgeGroup($eventDate)
    {
        if (! $this->date_of_birth || ! $eventDate) {
            return '-';
        }

        $eventDate = \Carbon\Carbon::parse($eventDate);
        $age = $this->date_of_birth->diffInYears($eventDate);
        if ($age >= 50) {
            return '50+';
        }
        if ($age >= 45) {
            return 'Master 45+';
        }
        if ($age >= 40) {
            return 'Master';
        }
        if ($age >= 13 && $age <= 17) {
            return 'Pelajar 13-17';
        }
        if ($age >= 6 && $age <= 12) {
            return 'Kids 6-12';
        }

        return 'Umum';
    }

    public function scopeFilterAgeGroup($query, ?string $group, $eventDate = null, string $column = 'date_of_birth')
    {
        if (! $group) {
            return $query;
        }

        $date = $eventDate ? \Carbon\Carbon::parse($eventDate) : now();

        if ($group === '50+') {
            return $query->whereDate($column, '<=', $date->copy()->subYears(50));
        }
        if ($group === 'Master 45+') {
            return $query->whereDate($column, '<=', $date->copy()->subYears(45))
                ->whereDate($column, '>', $date->copy()->subYears(50));
        }
        if ($group === 'Master') {
            return $query->whereDate($column, '<=', $date->copy()->subYears(40))
                ->whereDate($column, '>', $date->copy()->subYears(45));
        }
        if ($group === 'Pelajar 13-17') {
            return $query->whereDate($column, '<=', $date->copy()->subYears(13))
                ->whereDate($column, '>', $date->copy()->subYears(18));
        }
        if ($group === 'Kids 6-12') {
            return $query->whereDate($column, '<=', $date->copy()->subYears(6))
                ->whereDate($column, '>', $date->copy()->subYears(13));
        }
        if ($group === 'Umum') {
            return $query->where(function ($q) use ($column, $date) {
                $q->where(function ($sub) use ($column, $date) {
                    $sub->whereDate($column, '<=', $date->copy()->subYears(18))
                        ->whereDate($column, '>', $date->copy()->subYears(40));
                })->orWhereDate($column, '>', $date->copy()->subYears(6));
            });
        }

        return $query;
    }

    public function getPicNameAttribute()
    {
        return $this->transaction->pic_data['name'] ?? $this->transaction->user->name ?? '-';
    }

    public function getPicEmailAttribute()
    {
        return $this->transaction->pic_data['email'] ?? $this->transaction->user->email ?? '-';
    }

    public function getPicPhoneAttribute()
    {
        return $this->transaction->pic_data['phone'] ?? $this->transaction->user->phone ?? '-';
    }
}
