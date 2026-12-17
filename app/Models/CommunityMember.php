<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CommunityMember extends Model
{
    protected $fillable = [
        'community_id',
        'user_id',
        'name',
        'role_title',
        'status',
        'photo',
        'bio',
        'email',
        'phone',
        'id_card',
        'gender',
        'date_of_birth',
        'blood_type',
        'jersey_size',
        'pace_note',
        'address',
        'emergency_contact_name',
        'emergency_contact_number',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
    ];

    public function community(): BelongsTo
    {
        return $this->belongsTo(Community::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function participants(): HasMany
    {
        return $this->hasMany(CommunityParticipant::class);
    }

    public function getPhotoUrlAttribute(): string
    {
        if ($this->photo) {
            return str_starts_with($this->photo, 'http')
                ? $this->photo
                : asset('storage/' . ltrim($this->photo, '/'));
        }
        if ($this->user) {
            return $this->user->avatar_url;
        }

        return asset('images/profile/17.jpg');
    }
}
