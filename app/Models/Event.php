<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'short_description',
        'full_description',
        'terms_and_conditions',
        'start_at',
        'end_at',
        'city_id',      // Added
        'race_type_id', // Added
        'location_name',
        'location_address',
        'location_lat',
        'location_lng',
        'rpc_location_name',
        'rpc_location_address',
        'rpc_latitude',
        'rpc_longitude',
        'slug',
        'custom_subdomain',
        'subdomain_status',
        'subdomain_note',
        'subdomain_requested_at',
        'subdomain_reviewed_by',
        'subdomain_reviewed_at',
        'hardcoded',
        'hero_image_url',
        'hero_image',
        'hero_images',
        'logo_image',
        'favicon_image',
        'floating_image',
        'medal_image',
        'jersey_image',
        'jersey_chart_image',
        'twibbon_image',
        'map_embed_url',
        'google_calendar_url',
        'registration_open_at',
        'registration_close_at',
        'promo_code',
        'promo_buy_x',
        'custom_email_message',
        'ticket_email_use_qr',
        'ticket_email_template',
        'ticket_email_show_jersey',
        'ticket_email_show_addons',
        'ticket_email_show_pic',
        'is_instant_notification',
        'ticket_email_rate_limit_per_minute',
        'blast_email_rate_limit_per_minute',
        'facilities',
        'addons',
        'jersey_sizes',
        'gallery',
        'theme_colors',
        'premium_amenities',
        'template',
        'platform_fee',
        'sponsors',
        'external_registration_link',
        'social_media_link',
        'organizer_name',
        'organizer_contact',
        'contributor_contact',
        'is_featured',
        'show_participant_list',
        'event_kind', // Added this field
        'status',
        'is_active',
        'lock_version',
        'payment_config',
        'whatsapp_config',
        'sheets_config',
    ];

    protected $casts = [
        'user_id' => 'integer',
        'start_at' => 'datetime',
        'end_at' => 'datetime',
        'registration_open_at' => 'datetime',
        'registration_close_at' => 'datetime',
        'subdomain_requested_at' => 'datetime',
        'subdomain_reviewed_at' => 'datetime',
        'facilities' => 'array',
        'addons' => 'array',
        'jersey_sizes' => 'array',
        'gallery' => 'array',
        'hero_images' => 'array',
        'theme_colors' => 'array',
        'premium_amenities' => 'array',
        'sponsors' => 'array',
        'is_instant_notification' => 'boolean',
        'ticket_email_rate_limit_per_minute' => 'integer',
        'blast_email_rate_limit_per_minute' => 'integer',
        'ticket_email_use_qr' => 'boolean',
        'ticket_email_show_jersey' => 'boolean',
        'ticket_email_show_addons' => 'boolean',
        'ticket_email_show_pic' => 'boolean',
        'is_featured' => 'boolean',
        'show_participant_list' => 'boolean',
        'is_active' => 'boolean',
        'lock_version' => 'integer',
        'payment_config' => 'array',
        'whatsapp_config' => 'array',
        'sheets_config' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($event) {
            if (empty($event->slug)) {
                $event->slug = Str::slug($event->name);
            }
        });

        static::updating(function ($event) {
            if (empty($event->slug) && $event->isDirty('name')) {
                $event->slug = Str::slug($event->name);
            }
        });

        static::saved(function ($event) {
            try {
                app(\App\Services\EventCacheService::class)->invalidateEventCache($event);
            } catch (\Throwable $e) {}
        });

        static::deleted(function ($event) {
            try {
                app(\App\Services\EventCacheService::class)->invalidateEventCache($event);
            } catch (\Throwable $e) {}
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(RaceCategory::class);
    }

    public function raceResults(): HasMany
    {
        return $this->hasMany(RaceResult::class);
    }

    /**
     * Get cache key for event detail
     */
    public function getCacheKey(): string
    {
        return "event:detail:{$this->slug}";
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function raceType(): BelongsTo
    {
        return $this->belongsTo(RaceType::class);
    }

    public function raceDistances(): BelongsToMany
    {
        return $this->belongsToMany(RaceDistance::class, 'event_distances');
    }

    public function masterGpxes(): HasMany
    {
        return $this->hasMany(MasterGpx::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(EventAudit::class);
    }

    public function participants(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(Participant::class, Transaction::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')->where('is_active', true);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('start_at', '>=', now()->startOfDay())->orderBy('start_at', 'asc');
    }

    public function scopeDirectory($query)
    {
        return $query->where('event_kind', 'directory');
    }

    public function scopeManaged($query)
    {
        return $query->where('event_kind', 'managed');
    }

    /**
     * Get hero image URL (prioritize uploaded image over URL)
     */
    public function getHeroImageUrl()
    {
        if (! empty($this->attributes['hero_image'])) {
            return asset('storage/'.$this->attributes['hero_image']);
        }

        // Fallback to hero_image_url if no uploaded image
        $url = $this->attributes['hero_image_url'] ?? null;

        if ($url && ! str_starts_with($url, 'http://') && ! str_starts_with($url, 'https://')) {
            return asset('storage/'.$url);
        }

        return $url;
    }

    public function getHeroImageUrlAttribute()
    {
        return $this->getHeroImageUrl();
    }

    /**
     * Get logo image URL
     */
    public function getLogoImageUrl()
    {
        if ($this->logo_image) {
            return asset('storage/'.$this->logo_image);
        }

        return null;
    }

    /**
     * Get floating image URL
     */
    public function getFloatingImageUrl()
    {
        if ($this->floating_image) {
            return asset('storage/'.$this->floating_image);
        }

        return null;
    }

    /**
     * Get medal image URL
     */
    public function getMedalImageUrl()
    {
        if ($this->medal_image) {
            return asset('storage/'.$this->medal_image);
        }

        return null;
    }

    /**
     * Get jersey image URL
     */
    public function getJerseyImageUrl()
    {
        if ($this->jersey_image) {
            return asset('storage/'.$this->jersey_image);
        }

        return null;
    }

    /**
     * Get list of hero images (supports up to 5 slider images, fallbacks to single hero_image)
     *
     * @return array
     */
    public function getHeroImagesListAttribute(): array
    {
        $images = $this->hero_images;
        if (is_array($images) && count($images) > 0) {
            return array_values(array_filter($images));
        }

        return $this->hero_image ? [$this->hero_image] : [];
    }

    /**
     * Get jersey chart image URL (with fallback to default RuangLari size chart)
     *
     * @return string
     */
    public function getJerseyChartUrlAttribute(): string
    {
        if ($this->jersey_chart_image) {
            return asset('storage/'.$this->jersey_chart_image);
        }

        return 'https://res.cloudinary.com/dqm0gzjmu/image/upload/v1791534615/size_jersey_new_xlqovf.webp';
    }

    /**
     * Check if registration is open
     */
    public function isRegistrationOpen(): bool
    {
        $now = now();

        if ($this->registration_open_at && $now < $this->registration_open_at) {
            return false;
        }

        if ($this->registration_close_at && $now > $this->registration_close_at) {
            return false;
        }

        return true;
    }

    /**
     * Accessor for backward compatibility with RunningEvent
     */
    public function getEventDateAttribute()
    {
        return $this->start_at;
    }

    public function getStartTimeAttribute()
    {
        return $this->start_at;
    }

    public function getDistancesAttribute()
    {
        // Combine raceDistances and categories
        $distances = collect();

        if ($this->relationLoaded('raceDistances')) {
            $distances = $distances->concat($this->getRelation('raceDistances'));
        }

        if ($this->relationLoaded('categories')) {
            $mappedCategories = $this->getRelation('categories')->map(function ($cat) {
                return new RaceDistance([
                    'name' => $cat->name,
                    'distance_meter' => ($cat->distance_km ?? 0) * 1000,
                ]);
            });
            $distances = $distances->concat($mappedCategories);
        }

        return $distances->unique('name');
    }

    public function getRequiresApprovalAttribute(): bool
    {
        return ! empty($this->premium_amenities['requires_approval']);
    }

    public function getIsEoAttribute()
    {
        // If user_id is not 1 (Admin), it's likely an EO event
        // Or check if it has internal categories
        return $this->user_id !== 1;
    }

    public function getPublicUrlAttribute()
    {
        // 1. External Registration Link -> Listing View (/event-lari/)
        if ($this->external_registration_link) {
            return route('running-event.detail', $this->slug);
        }

        // 2. Check event_kind explicitly
        if ($this->event_kind === 'directory') {
            return route('running-event.detail', $this->slug);
        }

        if ($this->event_kind === 'managed') {
            return route('events.show', $this->slug);
        }

        // 3. Admin / Aggregator Event -> Listing View (/event-lari/)
        // Prioritize Admin events to always use Listing View
        if ($this->user_id === 1) {
            return route('running-event.detail', $this->slug);
        }

        // 3. Internal Registration (Managed Event) -> Landing View (/events/)
        // Event yang dimanage penuh pasti punya jadwal registrasi
        if ($this->registration_open_at) {
            return route('events.show', $this->slug);
        }

        // 4. Event oleh EO (Non-Admin) -> Landing View (/events/)
        // Asumsi EO selalu membuat event managed, meskipun belum set tanggal registrasi
        if ($this->user_id && $this->user_id !== 1) {
            return route('events.show', $this->slug);
        }

        // 5. Fallback (Admin/Aggregator/Listing) -> Listing View (/event-lari/)
        return route('running-event.detail', $this->slug);
    }

    public function photoTaggingPhotos(): HasMany
    {
        return $this->hasMany(PhotoTaggingPhoto::class, 'event_id');
    }

    public function photoTaggingPhotoTags(): HasMany
    {
        return $this->hasMany(PhotoTaggingPhotoTag::class, 'event_id');
    }

    public function jerseyStock(): HasOne
    {
        return $this->hasOne(JerseySize::class, 'event_id');
    }

    public function getSanitizedDescriptionHtmlAttribute()
    {
        $html = $this->full_description ?: $this->short_description;
        if (empty($html)) {
            return '';
        }

        $dom = new \DOMDocument();
        // Disable error reporting for malformed HTML
        libxml_use_internal_errors(true);
        
        // Load HTML with UTF-8 encoding wrapped in a single root element
        $dom->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        $allowedTags = [
            'p', 'a', 'b', 'i', 'strong', 'em', 'u', 's', 'strike', 'del', 'sub', 'sup',
            'ul', 'ol', 'li', 'br', 'hr', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
            'span', 'div', 'img', 'figure', 'figcaption',
            'table', 'thead', 'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'colgroup', 'col',
            'blockquote', 'pre', 'code', 'mark', 'small', 'input', 'iframe'
        ];

        // Recursively clean DOM elements
        $cleanNode = function(\DOMNode $node) use (&$cleanNode, $allowedTags) {
            if ($node->nodeType === XML_ELEMENT_NODE) {
                $tagName = strtolower($node->tagName);
                
                // Allow our container div wrapper
                if ($tagName !== 'div' || $node->parentNode->nodeName !== '#document') {
                    if (!in_array($tagName, $allowedTags)) {
                        // Dangerous/unwanted tags are removed entirely
                        if (in_array($tagName, ['script', 'style', 'object', 'embed', 'applet', 'meta', 'link'])) {
                            $node->parentNode->removeChild($node);
                            return;
                        } else {
                            // Safely unwrap unknown non-harmful containers so children/tables/text aren't wiped out
                            while ($node->firstChild) {
                                $node->parentNode->insertBefore($node->firstChild, $node);
                            }
                            $node->parentNode->removeChild($node);
                            return;
                        }
                    }
                }

                // If iframe, only allow safe trusted video embeds (youtube, vimeo, spotify)
                if ($tagName === 'iframe') {
                    $src = strtolower(trim($node->getAttribute('src')));
                    $isTrustedSrc = str_contains($src, 'youtube.com') || str_contains($src, 'youtu.be') || str_contains($src, 'vimeo.com') || str_contains($src, 'spotify.com');
                    if (!$isTrustedSrc) {
                        $node->parentNode->removeChild($node);
                        return;
                    }
                }

                // Clean attributes
                $attributes = [];
                foreach ($node->attributes as $attr) {
                    $attributes[] = $attr->name;
                }

                foreach ($attributes as $attrName) {
                    $attrNameLower = strtolower($attrName);
                    
                    // Strip on* events (onclick, onload, onerror, etc.)
                    if (str_starts_with($attrNameLower, 'on')) {
                        $node->removeAttribute($attrName);
                        continue;
                    }

                    // Strip href or src if they start with javascript: or data: (except data:image)
                    if (in_array($attrNameLower, ['href', 'src'])) {
                        $val = strtolower(trim($node->getAttribute($attrName)));
                        if (str_starts_with($val, 'javascript:') || (str_starts_with($val, 'data:') && !str_starts_with($val, 'data:image'))) {
                            $node->removeAttribute($attrName);
                        }
                    }
                }
            }

            // Clean children recursively (copying nodes to a list since childNodes array changes dynamically)
            if ($node->hasChildNodes()) {
                $children = [];
                foreach ($node->childNodes as $child) {
                    $children[] = $child;
                }
                foreach ($children as $child) {
                    if ($child->parentNode) {
                        $cleanNode($child);
                    }
                }
            }
        };

        // Clean container div and its children
        if ($dom->documentElement) {
            $cleanNode($dom->documentElement);
            
            // Extract inner HTML of container div
            $innerHtml = '';
            foreach ($dom->documentElement->childNodes as $child) {
                $innerHtml .= $dom->saveHTML($child);
            }
            return $innerHtml;
        }

        return '';
    }

    public function getFaviconUrl(): string
    {
        if (!empty($this->favicon_image)) {
            return asset('storage/' . $this->favicon_image);
        }
        if (!empty($this->logo_image)) {
            return asset('storage/' . $this->logo_image);
        }
        return asset('images/green/favicon-32x32.png');
    }

    public function coupons(): HasMany
    {
        return $this->hasMany(Coupon::class);
    }

    /**
     * Check if the event has any active, usable promo/coupon codes (including global coupons).
     */
    public function hasActiveCoupons(): bool
    {
        if ($this->relationLoaded('coupons')) {
            $hasEventCoupon = $this->coupons->contains(function ($coupon) {
                return $coupon->is_active
                    && (! $coupon->expires_at || $coupon->expires_at->isFuture())
                    && (! $coupon->max_uses || $coupon->used_count < $coupon->max_uses);
            });
            if ($hasEventCoupon) {
                return true;
            }
        } else {
            $hasEventCoupon = $this->coupons()
                ->where('is_active', true)
                ->where(function ($q) {
                    $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
                })
                ->where(function ($q) {
                    $q->whereNull('max_uses')->orWhereRaw('used_count < max_uses');
                })
                ->exists();
            if ($hasEventCoupon) {
                return true;
            }
        }

        return Coupon::whereNull('event_id')
            ->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            })
            ->where(function ($q) {
                $q->whereNull('max_uses')->orWhereRaw('used_count < max_uses');
            })
            ->exists();
    }

    /**
     * Get event addons with calculated sold and remaining quota status.
     *
     * @return array
     */
    public function getAddonsWithQuotaAttribute(): array
    {
        $addons = is_array($this->addons) ? $this->addons : (is_string($this->addons) ? json_decode($this->addons, true) : []);
        if (empty($addons) || ! is_array($addons)) {
            return [];
        }

        $soldStatuses = ['paid', 'settlement', 'capture', 'cod'];
        $requiresApproval = ! empty($this->premium_amenities['requires_approval']);

        $query = \App\Models\Participant::query()
            ->join('transactions', 'transactions.id', '=', 'participants.transaction_id')
            ->where('transactions.event_id', $this->id)
            ->whereNotNull('participants.addons')
            ->where('participants.status', '!=', 'cancelled');

        if ($requiresApproval) {
            $query->where('participants.isApproved', 1);
        } else {
            $query->whereIn('transactions.payment_status', $soldStatuses);
        }

        $addonCounts = [];
        $rows = $query->select('participants.addons')->get();
        foreach ($rows as $row) {
            $pAddons = is_array($row->addons) ? $row->addons : (is_string($row->addons) ? json_decode($row->addons, true) : []);
            if (! is_array($pAddons)) {
                continue;
            }
            foreach ($pAddons as $a) {
                if (! is_array($a)) {
                    continue;
                }
                $name = trim((string) ($a['name'] ?? ''));
                if ($name !== '') {
                    $addonCounts[$name] = ($addonCounts[$name] ?? 0) + 1;
                }
            }
        }

        $result = [];
        foreach ($addons as $idx => $addon) {
            if (! is_array($addon) || empty($addon['name'])) {
                continue;
            }
            $name = trim($addon['name']);
            $quota = (isset($addon['quota']) && $addon['quota'] !== '' && $addon['quota'] !== null) ? max(0, (int) $addon['quota']) : null;
            $sold = $addonCounts[$name] ?? 0;
            $remaining = $quota !== null ? max(0, $quota - $sold) : null;
            $isSoldOut = $quota !== null && $remaining <= 0;

            $result[] = [
                'index' => $idx,
                'name' => $name,
                'price' => isset($addon['price']) ? (int) $addon['price'] : 0,
                'quota' => $quota,
                'sold' => $sold,
                'remaining' => $remaining,
                'is_sold_out' => $isSoldOut,
            ];
        }

        return $result;
    }

    /**
     * Canonical list of configurable registration form fields.
     *
     * @return array<int, string>
     */
    public static function configurableFormFieldKeys(): array
    {
        return [
            'id_card',
            'address',
            'date_of_birth',
            'emergency_contact',
            'emergency_contact_relation',
            'jersey_size',
            'blood_type',
            'medical_history',
            'target_time',
            'strava_activity',
            'bib_name',
        ];
    }

    /**
     * Whether this event has explicitly saved per-field hidden/optional/required modes (v2).
     */
    public function hasDynamicFormFieldsV2(): bool
    {
        $ff = $this->premium_amenities['form_fields'] ?? null;

        return is_array($ff) && ! empty($ff['_modes_v2']);
    }

    /**
     * Resolve effective visibility & required state for every configurable participant form field.
     * Fully backwards-compatible with legacy events saved before per-field required modes existed.
     *
     * @return array<string, array{show: bool, required: bool, mode: string}>
     */
    public function getFormFieldConfig(?string $themeOverride = null): array
    {
        $ff = is_array($this->premium_amenities['form_fields'] ?? null)
            ? $this->premium_amenities['form_fields']
            : [];
        $regRules = $this->getRegistrationRules();
        $theme = strtolower((string) ($themeOverride ?? $this->theme ?? $this->template ?? ''));
        $isV2 = ! empty($ff['_modes_v2']);
        $hasLegacyConfig = ! empty($ff['_configured']) || ! empty($ff);
        $hasStandardLegacy = isset($ff['id_card'])
            || isset($ff['address'])
            || isset($ff['date_of_birth'])
            || isset($ff['emergency_contact'])
            || isset($ff['jersey_size']);

        $standardFields = ['id_card', 'address', 'date_of_birth', 'emergency_contact', 'jersey_size'];
        $config = [];

        foreach (self::configurableFormFieldKeys() as $key) {
            if ($isV2) {
                $show = ! empty($ff[$key]);
                $required = $show && ! empty($ff[$key . '_required']);
            } elseif (! $hasLegacyConfig) {
                // Brand-new or unconfigured legacy event defaults
                $isStandard = in_array($key, $standardFields, true);
                $show = $isStandard;
                $required = $isStandard && $key !== 'id_card';
            } else {
                // Legacy checkbox-only config (preserve live behavior per theme)
                if ($key === 'id_card') {
                    $show = ! empty($ff['id_card']);
                    $required = $show && ! empty($ff['id_card_required']);
                } elseif (in_array($key, ['address', 'date_of_birth', 'emergency_contact'], true)) {
                    if ($theme === 'quick-light') {
                        $show = ! empty($ff[$key]);
                    } else {
                        // Legacy non-quick-light themes always showed & required these standard fields
                        $show = true;
                    }
                    $required = $show && (array_key_exists($key . '_required', $ff) ? ! empty($ff[$key . '_required']) : true);
                } elseif ($key === 'jersey_size') {
                    $show = ($theme === 'quick-light' || $hasStandardLegacy) ? ! empty($ff['jersey_size']) : true;
                    $required = $show && (array_key_exists('jersey_size_required', $ff) ? ! empty($ff['jersey_size_required']) : true);
                } elseif ($key === 'strava_activity') {
                    $show = ! empty($ff['strava_activity']) || ! empty($ff['strava_url']);
                    $required = $show && ! empty($ff['strava_activity_required']);
                } else {
                    $show = ! empty($ff[$key]);
                    $required = $show && ! empty($ff[$key . '_required']);
                }
            }

            if ($key === 'id_card' && $regRules['unique_id_card']) {
                $show = true;
                $required = true;
            }

            $config[$key] = [
                'show' => $show,
                'required' => $required,
                'mode' => ! $show ? 'hidden' : ($required ? 'required' : 'optional'),
            ];
        }

        return $config;
    }

    /**
     * Per-event participant registration rules configured under premium_amenities.registration_rules.
     *
     * @return array{unique_id_card: bool, unique_phone: bool, unique_email: bool, single_participant_only: bool, show_close_countdown: bool, waiting_room_enabled: bool, waiting_room_max_active: int}
     */
    public function getRegistrationRules(): array
    {
        $rules = is_array($this->premium_amenities['registration_rules'] ?? null)
            ? $this->premium_amenities['registration_rules']
            : [];

        $maxActive = (int) ($rules['waiting_room_max_active'] ?? 50);
        if ($maxActive < 5) {
            $maxActive = 5;
        } elseif ($maxActive > 5000) {
            $maxActive = 5000;
        }

        return [
            'unique_id_card' => ! empty($rules['unique_id_card']),
            'unique_phone' => ! empty($rules['unique_phone']),
            'unique_email' => ! empty($rules['unique_email']),
            'single_participant_only' => ! empty($rules['single_participant_only']),
            'show_close_countdown' => array_key_exists('show_close_countdown', $rules)
                ? ! empty($rules['show_close_countdown'])
                : true,
            'show_ktp_ocr' => array_key_exists('show_ktp_ocr', $rules)
                ? ! empty($rules['show_ktp_ocr'])
                : true,
            'waiting_room_enabled' => ! empty($rules['waiting_room_enabled']),
            'waiting_room_max_active' => $maxActive,
        ];
    }

    /**
     * Custom approval checklist items shown at registration.
     * Returns empty array when disabled or empty so existing templates keep their single default terms checkbox.
     *
     * @return array<int, string>
     */
    public function getApprovalChecklistItems(): array
    {
        $cfg = is_array($this->premium_amenities['approval_checklist'] ?? null)
            ? $this->premium_amenities['approval_checklist']
            : null;

        if (! $cfg || empty($cfg['enabled'])) {
            return [];
        }

        $rawItems = is_array($cfg['items'] ?? null) ? $cfg['items'] : [];

        return array_values(array_filter(array_map(
            static fn ($item) => trim((string) $item),
            $rawItems
        ), static fn ($item) => $item !== ''));
    }

    /**
     * Dynamic labels for the event category section & registration form.
     * Stored under premium_amenities.labels so events can customize "Lomba" -> "Fun Run", "Race", "Trail Run", etc.
     *
     * @return array{term: string, eyebrow: string, heading: string, form_label: string, nav_label: string, subtitle: string}
     */
    public function getCategorySectionLabels(): array
    {
        $labels = is_array($this->premium_amenities['labels'] ?? null)
            ? $this->premium_amenities['labels']
            : [];

        $term = trim((string) ($labels['category_term'] ?? ''));
        if ($term === '') {
            $term = 'Lomba';
        }

        $eyebrow = trim((string) ($labels['category_eyebrow'] ?? ''));
        $heading = trim((string) ($labels['category_heading'] ?? ''));
        $subtitle = trim((string) ($labels['category_subtitle'] ?? ''));

        return [
            'term' => $term,
            'eyebrow' => $eyebrow !== '' ? $eyebrow : "Pilihan Jarak {$term}",
            'heading' => $heading !== '' ? $heading : "Kategori {$term}",
            'form_label' => "Pilih Kategori {$term}",
            'nav_label' => "Kategori {$term}",
            'subtitle' => $subtitle !== '' ? $subtitle : 'Pilih tantangan yang sesuai dengan target kecepatan dan jarak Anda.',
        ];
    }

    public function hasApprovedSubdomain(): bool
    {
        return $this->subdomain_status === 'approved' && ! empty($this->custom_subdomain);
    }

    public function canonicalPublicUrl(): string
    {
        $host = request()?->getHost() ?? 'ruanglari.com';
        $isProdDomain = str_ends_with($host, 'ruanglari.com') || str_ends_with($host, 'ruanglari.id');
        if ($this->hasApprovedSubdomain() && $isProdDomain) {
            $base = str_ends_with($host, '.id') ? 'ruanglari.id' : 'ruanglari.com';

            return 'https://'.$this->custom_subdomain.'.'.$base;
        }

        return $this->public_url;
    }

    public function subdomainStatusLabel(): string
    {
        return match ($this->subdomain_status) {
            'pending' => 'Menunggu Approval Admin',
            'approved' => 'Aktif',
            'rejected' => 'Ditolak',
            'revoked' => 'Dicabut Admin',
            default => 'Belum Diajukan',
        };
    }

    public function subdomainBadgeClass(): string
    {
        return match ($this->subdomain_status) {
            'approved' => 'bg-lime-950 text-lime-300 border-lime-800',
            'pending' => 'bg-amber-950 text-amber-300 border-amber-800',
            'rejected', 'revoked' => 'bg-rose-950 text-rose-300 border-rose-800',
            default => 'bg-slate-800 text-slate-300 border-slate-700',
        };
    }
}
