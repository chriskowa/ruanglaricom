<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Community extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'tagline',
        'slug',
        'pic_name',
        'pic_email',
        'pic_phone',
        'city_id',
        'home_base',
        'office_address',
        'description',
        'vision',
        'mission',
        'logo',
        'owner_user_id',
        'status',
        'is_verified',
        'hero_image',
        'theme_color',
        'landing_template',
        'wa_group_link',
        'instagram_link',
        'tiktok_link',
        'strava_club_url',
        'strava_club_id',
        'strava_connected',
        'schedules',
        'captains',
        'faqs',
        'announcements',
        'sponsors',
        'merchandise_product_ids',
        'allow_public_join',
        'auto_approve_join',
        'gallery',
    ];

    protected $casts = [
        'schedules' => 'array',
        'captains' => 'array',
        'faqs' => 'array',
        'announcements' => 'array',
        'sponsors' => 'array',
        'merchandise_product_ids' => 'array',
        'allow_public_join' => 'boolean',
        'auto_approve_join' => 'boolean',
        'gallery' => 'array',
        'is_verified' => 'boolean',
        'strava_connected' => 'boolean',
    ];

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(CommunityMember::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(CommunityRegistration::class);
    }

    public function runThreads(): HasMany
    {
        return $this->hasMany(RunThread::class, 'community_id');
    }

    public function upcomingRunThreads(): HasMany
    {
        return $this->hasMany(RunThread::class, 'community_id')
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->where('start_date', '>=', now()->toDateString())
            ->orderBy('start_date')
            ->orderBy('start_time');
    }

    public function getLogoUrlAttribute(): ?string
    {
        if (! $this->logo) {
            return null;
        }
        if (str_starts_with($this->logo, 'http')) {
            return $this->logo;
        }

        return asset('storage/'.ltrim($this->logo, '/'));
    }

    public function getHeroImageUrlAttribute(): ?string
    {
        if (! $this->hero_image) {
            return null;
        }
        if (str_starts_with($this->hero_image, 'http')) {
            return $this->hero_image;
        }

        return asset('storage/'.ltrim($this->hero_image, '/'));
    }
}
