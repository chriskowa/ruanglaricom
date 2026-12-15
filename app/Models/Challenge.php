<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Challenge extends Model
{
    public const TYPE_DISTANCE = 'distance';

    public const TYPE_CLUE_HUNT = 'clue_hunt';

    public const TYPE_STREAK = 'streak';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_UPCOMING = 'upcoming';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_FINISHED = 'finished';

    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'slug',
        'title',
        'tagline',
        'description',
        'terms_and_conditions',
        'cover_image_url',
        'type',
        'target_value',
        'min_daily_distance_km',
        'start_date',
        'end_date',
        'deposit_amount',
        'auto_refund_on_complete',
        'refund_policy_note',
        'status',
        'is_featured',
        'is_join_open_override',
        'prize_pool_total',
        'prize_distribution',
        'landing_data',
        'participants_count',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'target_value' => 'float',
            'min_daily_distance_km' => 'float',
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'deposit_amount' => 'integer',
            'auto_refund_on_complete' => 'boolean',
            'is_featured' => 'boolean',
            'is_join_open_override' => 'boolean',
            'prize_pool_total' => 'integer',
            'prize_distribution' => 'array',
            'landing_data' => 'array',
            'participants_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Challenge $challenge) {
            if (empty($challenge->slug)) {
                $challenge->slug = static::generateUniqueSlug($challenge->title);
            }
        });
    }

    public static function generateUniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug($title) ?: 'challenge';
        $slug = $base;
        $counter = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = $base.'-'.$counter;
            $counter++;
        }

        return $slug;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function sponsors(): HasMany
    {
        return $this->hasMany(ChallengeSponsor::class)->orderByRaw("FIELD(tier, 'utama', 'pendukung', 'mitra')")->orderBy('sort_order')->orderBy('id');
    }

    public function participants(): HasMany
    {
        return $this->hasMany(ChallengeParticipant::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', '!=', self::STATUS_DRAFT);
    }

    public function scopeActiveListing(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_UPCOMING, self::STATUS_ACTIVE]);
    }

    public function scopeArchivedListing(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_FINISHED, self::STATUS_CLOSED]);
    }

    public function getEffectiveStatusAttribute(): string
    {
        if (in_array($this->status, [self::STATUS_DRAFT, self::STATUS_CLOSED, self::STATUS_FINISHED], true)) {
            return $this->status;
        }

        $now = now();
        if ($this->end_date && $now->gt($this->end_date)) {
            return self::STATUS_FINISHED;
        }
        if ($this->start_date && $now->lt($this->start_date)) {
            return self::STATUS_UPCOMING;
        }

        return self::STATUS_ACTIVE;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->effective_status) {
            self::STATUS_UPCOMING => 'Akan Datang',
            self::STATUS_ACTIVE => 'Sedang Berjalan',
            self::STATUS_FINISHED => 'Selesai',
            self::STATUS_CLOSED => 'Ditutup',
            default => 'Draft',
        };
    }

    public function getTypeLabelAttribute(): string
    {
        $target = $this->formatTargetNumber($this->target_value);

        return match ($this->type) {
            self::TYPE_DISTANCE => "Jarak {$target}K",
            self::TYPE_CLUE_HUNT => "Clue Hunt ({$target} Clue)",
            self::TYPE_STREAK => "Streak {$target} Hari",
            default => 'Challenge',
        };
    }

    public function getTypeShortLabelAttribute(): string
    {
        return match ($this->type) {
            self::TYPE_DISTANCE => 'Jarak',
            self::TYPE_CLUE_HUNT => 'Clue Hunt',
            self::TYPE_STREAK => 'Streak',
            default => 'Challenge',
        };
    }

    public function getCanJoinAttribute(): bool
    {
        if ($this->status === self::STATUS_DRAFT || $this->status === self::STATUS_CLOSED) {
            return false;
        }

        if ($this->is_join_open_override) {
            return true;
        }

        if ($this->status === self::STATUS_FINISHED) {
            return false;
        }

        return ! $this->end_date || now()->lte($this->end_date);
    }

    public function isJoinOpen(): bool
    {
        return $this->can_join;
    }

    public function getTargetLabelAttribute(): string
    {
        $target = $this->formatTargetNumber($this->target_value);

        return match ($this->type) {
            self::TYPE_DISTANCE => "{$target} KM",
            self::TYPE_CLUE_HUNT => "{$target} Clue",
            self::TYPE_STREAK => "{$target} Hari",
            default => $target,
        };
    }

    public function getTopPrizeLabelAttribute(): string
    {
        return $this->main_prize_label;
    }

    public function getMainPrizeLabelAttribute(): string
    {
        $distribution = is_array($this->prize_distribution) ? $this->prize_distribution : [];
        if (! empty($distribution)) {
            usort($distribution, fn ($a, $b) => ((int) ($a['rank'] ?? 999)) <=> ((int) ($b['rank'] ?? 999)));
            $top = $distribution[0];
            $amount = (int) ($top['amount'] ?? 0);
            $label = trim((string) ($top['label'] ?? ''));
            if ($amount > 0) {
                $prefix = $label !== '' ? $label : ('Juara '.((int) ($top['rank'] ?? 1)));

                return $prefix.': Rp'.number_format($amount, 0, ',', '.');
            }
            if ($label !== '') {
                return $label;
            }
        }

        if ($this->prize_pool_total > 0) {
            return 'Total Hadiah: Rp'.number_format($this->prize_pool_total, 0, ',', '.');
        }

        return 'E-Certificate & Finisher Badge';
    }

    public function getResolvedCoverUrlAttribute(): ?string
    {
        return static::resolveMediaUrl($this->cover_image_url);
    }

    public static function resolveMediaUrl(?string $path): ?string
    {
        $clean = trim((string) $path);
        if ($clean === '') {
            return null;
        }
        if (Str::startsWith($clean, ['http://', 'https://', '/'])) {
            return $clean;
        }

        return asset('storage/'.ltrim($clean, '/'));
    }

    public function getDurationDaysAttribute(): int
    {
        if (! $this->start_date || ! $this->end_date) {
            return 14;
        }

        return max(1, (int) $this->start_date->copy()->startOfDay()->diffInDays($this->end_date->copy()->startOfDay()) + 1);
    }

    /**
     * Split title into two display lines + trailing accent word for editorial hero typography.
     *
     * @return array{line1: string, line2_prefix: string, line2_accent: string}
     */
    public function getSplitHeadlineAttribute(): array
    {
        $customAccent = trim((string) ($this->landing_data['hero_accent_line'] ?? ''));
        $title = trim((string) $this->title);

        if ($customAccent !== '') {
            $accentWords = preg_split('/\s+/', $customAccent) ?: [];
            $lastWord = count($accentWords) > 1 ? array_pop($accentWords) : $customAccent;
            $prefix = count($accentWords) > 0 && $lastWord !== $customAccent ? implode(' ', $accentWords) : '';

            return [
                'line1' => $title,
                'line2_prefix' => $prefix,
                'line2_accent' => $lastWord,
            ];
        }

        $words = preg_split('/\s+/', $title) ?: [$title];
        if (count($words) <= 2) {
            return [
                'line1' => $words[0] ?? $title,
                'line2_prefix' => '',
                'line2_accent' => $words[1] ?? $this->target_label,
            ];
        }

        $mid = (int) ceil(count($words) / 2);
        $firstLine = implode(' ', array_slice($words, 0, $mid));
        $rest = array_slice($words, $mid);
        $lastWord = (string) array_pop($rest);

        return [
            'line1' => $firstLine,
            'line2_prefix' => implode(' ', $rest),
            'line2_accent' => $lastWord,
        ];
    }

    /**
     * Sensible Indonesian defaults for the editorial challenge template based on type/target/deposit.
     *
     * @return array<string, mixed>
     */
    public static function defaultLandingData(
        string $type = self::TYPE_DISTANCE,
        float|int $target = 20,
        int $deposit = 15000,
        int $days = 14
    ): array {
        $targetStr = (abs((float) $target - round((float) $target)) < 0.001)
            ? (string) (int) round((float) $target)
            : rtrim(rtrim(number_format((float) $target, 2, '.', ''), '0'), '.');

        $depositLabel = $deposit > 0 ? 'Rp'.number_format($deposit, 0, ',', '.') : 'Gratis';

        $journey = match ($type) {
            self::TYPE_STREAK => [
                ['index' => '01 / FASE AWAL', 'title' => 'Mulai ritme harian.', 'description' => 'Bangun kebiasaan lari ringan setiap hari tanpa memaksakan pace. Fokus pada konsistensi check-in.', 'meta' => 'Hari Awal · Kunci kebiasaan'],
                ['index' => '02 / FASE ADAPTASI', 'title' => 'Jaga rantai streak.', 'description' => 'Pertahankan jarak minimum harian dan pantau sinkronisasi otomatis Strava langsung dari halaman detail.', 'meta' => 'Pertengahan · Jangan putus'],
                ['index' => '03 / FASE KETAHANAN', 'title' => 'Kelola pemulihan.', 'description' => 'Atur hari easy run untuk menjaga kebugaran kaki agar tetap segar hingga garis akhir periode.', 'meta' => 'Menuju Puncak · Tetap stabil'],
                ['index' => '04 / FASE FINISHER', 'title' => 'Tuntaskan & klaim.', 'description' => 'Selesaikan hari terakhir streak, verifikasi otomatis tercatat, dan deposit komitmen kembali 100%.', 'meta' => 'Hari Akhir · Finisher resmi'],
            ],
            self::TYPE_CLUE_HUNT => [
                ['index' => '01 / BRIEFING CLUE', 'title' => 'Pahami petunjuk rute.', 'description' => 'Baca petunjuk titik lokasi clue resmi dan rencanakan rute lari teraman di sekitar area challenge.', 'meta' => 'Persiapan · Cek petunjuk'],
                ['index' => '02 / EKSPLORASI', 'title' => 'Lari & temukan titik.', 'description' => 'Rekam lari via Strava dan ambil foto bukti jelas di setiap lokasi clue yang berhasil kamu capai.', 'meta' => 'Di Lapangan · Kumpulkan bukti'],
                ['index' => '03 / SUBMIT BUKTI', 'title' => 'Unggah dari halaman ini.', 'description' => 'Kirim foto bukti beserta tautan aktivitas Strava langsung di panel peserta untuk direview tim admin.', 'meta' => 'Verifikasi · Review admin'],
                ['index' => '04 / FINISH & REWARD', 'title' => 'Kunci peringkat akhir.', 'description' => 'Selesaikan seluruh '.$targetStr.' titik clue sebelum batas waktu untuk mengamankan peringkat & refund deposit.', 'meta' => 'Selesai · Klaim hadiah'],
            ],
            default => [
                ['index' => '01 / FASE SATU', 'title' => 'Bangun ritme awal.', 'description' => 'Mulai dari pace nyamanmu. Hubungkan Strava dan catat kilometer pertama tanpa tekanan.', 'meta' => '25% Target · Mulai bergerak'],
                ['index' => '02 / FASE DUA', 'title' => 'Kumpulkan momentum.', 'description' => 'Susun jarak secara konsisten tiap pekan. Setiap aktivitas lari terverifikasi langsung memperbarui papan peringkat.', 'meta' => '50% Target · Jaga konsistensi'],
                ['index' => '03 / FASE TIGA', 'title' => 'Uji daya tahanmu.', 'description' => 'Tingkatkan jarak long run dan pantau selisih kilometer menuju garis finis '.$targetStr.' KM.', 'meta' => '75% Target · Dorong batas'],
                ['index' => '04 / FASE EMPAT', 'title' => 'Tuntaskan dengan kuat.', 'description' => 'Selesaikan total '.$targetStr.' KM sebelum periode berakhir. Status finisher tercatat dan deposit kembali 100%.', 'meta' => '100% Target · Finisher resmi'],
            ],
        };

        $rewards = [
            [
                'tag' => 'Tanda Finisher Resmi',
                'title' => 'Podium & Pool Hadiah',
                'description' => 'Penghargaan khusus bagi pelari terbaik serta rekam jejak finisher resmi di profil RuangLari.',
                'visual' => 'medal',
                'image_url' => '',
            ],
            [
                'tag' => 'Rekam Jejak Digital',
                'title' => 'E-Certificate Finisher',
                'description' => 'Sertifikat digital personal berisi total capaian jarak dan peringkat akhir challenge.',
                'visual' => 'certificate',
                'image_url' => '',
            ],
            [
                'tag' => 'Identitas Komunitas',
                'title' => 'Community Finisher Badge',
                'description' => 'Lencana resmi yang menandai komitmenmu menuntaskan tantangan bersama pelari RuangLari.',
                'visual' => 'badge',
                'image_url' => '',
            ],
            [
                'tag' => 'Komitmen 100% Kembali',
                'title' => 'Deposit Refundable',
                'description' => $deposit > 0
                    ? 'Deposit '.$depositLabel.' dikembalikan penuh ke dompet RuangLari begitu target tuntas & terverifikasi.'
                    : 'Bebas biaya pendaftaran. Cukup daftar, lari terverifikasi Strava, dan raih hadiahnya.',
                'visual' => 'draw',
                'image_url' => '',
            ],
        ];

        $benefits = [
            ['icon' => 'consistency', 'title' => 'Bangun konsistensi', 'description' => 'Target terukur dengan tenggat jelas membuat jadwal lari rutin jauh lebih terjaga.'],
            ['icon' => 'fitness', 'title' => 'Terverifikasi Strava', 'description' => 'Aktivitas lari tersinkronisasi otomatis tanpa input manual yang merepotkan.'],
            ['icon' => 'accountable', 'title' => 'Komitmen terukur', 'description' => 'Skema deposit refundable mendorongmu benar-benar menyelesaikan target hingga tuntas.'],
            ['icon' => 'community', 'title' => 'Energi komunitas', 'description' => 'Leaderboard real-time mempertemukanmu dengan pelari Malang dan seluruh Indonesia.'],
        ];

        $faqs = [
            [
                'question' => 'Apakah pelari pemula boleh ikut challenge ini?',
                'answer' => 'Sangat boleh. Kamu bebas berlari dengan pace nyamanmu sendiri, termasuk kombinasi lari-jalan, selama aktivitas tercatat valid dan jujur pada periode challenge.',
            ],
            [
                'question' => 'Bagaimana cara kerja verifikasi aktivitas lari?',
                'answer' => $type === self::TYPE_CLUE_HUNT
                    ? 'Untuk Clue Hunt, unggah foto bukti di tiap titik lokasi clue beserta tautan aktivitas Strava pada halaman detail challenge ini. Tim admin RuangLari akan meninjau dan menyetujuinya.'
                    : 'Hubungkan akun Strava kamu di dashboard RuangLari. Sistem menarik aktivitas lari secara otomatis setiap hari dan kamu juga bisa menekan tombol Sinkronkan Strava kapan saja.',
            ],
            [
                'question' => 'Bagaimana ketentuan deposit komitmen dan pengembaliannya?',
                'answer' => $deposit > 0
                    ? 'Saat mendaftar, saldo dompet sebesar '.$depositLabel.' ditahan sebagai deposit komitmen (jika saldo kurang bisa langsung bayar QRIS di modal pendaftaran). Deposit dikembalikan 100% ke dompet RuangLari setelah periode selesai dan targetmu terverifikasi.'
                    : 'Challenge ini gratis tanpa potongan deposit komitmen. Kamu bisa langsung mendaftar setelah login ke akun RuangLari.',
            ],
            [
                'question' => 'Apakah saya bisa bergabung dari mana saja?',
                'answer' => $type === self::TYPE_CLUE_HUNT
                    ? 'Clue Hunt dilakukan langsung di titik-titik lokasi yang ditentukan panitia (area Malang dan sekitarnya). Pastikan membaca detail lokasi pada deskripsi challenge.'
                    : 'Ya, challenge berbasis Strava dapat diikuti dari rute lari favoritmu di mana pun, baik outdoor road, track, maupun trail sesuai ketentuan deskripsi.',
            ],
            [
                'question' => 'Apa yang terjadi jika terdeteksi aktivitas tidak valid atau curang?',
                'answer' => 'Aktivitas yang tidak wajar (misalnya aktivitas kendaraan, input manual tanpa GPS, atau manipulasi bukti) dapat didiskualifikasi oleh admin dan deposit komitmen dinyatakan hangus.',
            ],
        ];

        return [
            'hero_kicker' => 'RuangLari · Challenge '.$days.' Hari',
            'hero_accent_line' => '',
            'overview_summary' => 'Tuntaskan target '.$targetStr.($type === self::TYPE_DISTANCE ? ' KM' : ($type === self::TYPE_STREAK ? ' hari beruntun' : ' titik clue')).' dalam '.$days.' hari bersama komunitas RuangLari. Terhubung Strava, transparan di leaderboard, dengan deposit komitmen yang kembali 100% saat tuntas.',
            'overview_video_url' => '',
            'contact_whatsapp' => '',
            'journey_steps' => $journey,
            'reward_items' => $rewards,
            'gallery_items' => [],
            'benefits' => $benefits,
            'testimonials' => [],
            'faqs' => $faqs,
        ];
    }

    /**
     * Merge persisted landing_data cleanly over smart defaults (no fake gallery or testimonials).
     *
     * @return array<string, mixed>
     */
    public function resolvedLandingData(): array
    {
        $defaults = static::defaultLandingData(
            (string) ($this->type ?: self::TYPE_DISTANCE),
            (float) ($this->target_value ?: 20),
            (int) ($this->deposit_amount ?? 15000),
            $this->duration_days
        );

        $saved = is_array($this->landing_data) ? $this->landing_data : [];

        $pickNonEmptyString = static function (array $src, array $fallback, string $key): string {
            $val = trim((string) ($src[$key] ?? ''));

            return $val !== '' ? $val : (string) ($fallback[$key] ?? '');
        };

        $pickList = static function (array $src, array $fallback, string $key, bool $allowEmpty = false): array {
            if (array_key_exists($key, $src) && is_array($src[$key])) {
                $filtered = array_values(array_filter($src[$key], fn ($item) => is_array($item) && count(array_filter($item, fn ($v) => trim((string) $v) !== '')) > 0));
                if ($allowEmpty || count($filtered) > 0) {
                    return $filtered;
                }
            }

            return $fallback[$key] ?? [];
        };

        $gallery = array_map(function (array $item) {
            $item['title'] = trim((string) ($item['title'] ?? $item['caption'] ?? 'Momen RuangLari'));
            $item['subtitle'] = trim((string) ($item['subtitle'] ?? $item['tag'] ?? ''));
            $item['resolved_image_url'] = static::resolveMediaUrl($item['image_url'] ?? null);

            return $item;
        }, $pickList($saved, $defaults, 'gallery_items', true));
        $gallery = array_values(array_filter($gallery, fn ($g) => ! empty($g['resolved_image_url'])));

        $rewards = array_map(function (array $item) {
            $item['tag'] = trim((string) ($item['tag'] ?? ''));
            $item['title'] = trim((string) ($item['title'] ?? ''));
            $item['description'] = trim((string) ($item['description'] ?? ''));
            $item['visual'] = trim((string) ($item['visual'] ?? 'badge'));
            $item['resolved_image_url'] = static::resolveMediaUrl($item['image_url'] ?? null);

            return $item;
        }, $pickList($saved, $defaults, 'reward_items', false));

        $testimonials = array_map(function (array $item) {
            $item['quote'] = trim((string) ($item['quote'] ?? ''));
            $item['name'] = trim((string) ($item['name'] ?? 'Runner RuangLari'));
            $item['meta'] = trim((string) ($item['meta'] ?? ''));
            $item['resolved_avatar_url'] = static::resolveMediaUrl($item['avatar_url'] ?? null);

            return $item;
        }, $pickList($saved, $defaults, 'testimonials', true));
        $testimonials = array_values(array_filter($testimonials, fn ($t) => trim((string) ($t['quote'] ?? '')) !== ''));

        return [
            'hero_kicker' => $pickNonEmptyString($saved, $defaults, 'hero_kicker'),
            'hero_accent_line' => trim((string) ($saved['hero_accent_line'] ?? '')),
            'overview_summary' => $pickNonEmptyString($saved, $defaults, 'overview_summary'),
            'overview_video_url' => trim((string) ($saved['overview_video_url'] ?? '')),
            'contact_whatsapp' => trim((string) ($saved['contact_whatsapp'] ?? '')),
            'journey_steps' => $pickList($saved, $defaults, 'journey_steps', false),
            'reward_items' => $rewards,
            'gallery_items' => $gallery,
            'benefits' => $pickList($saved, $defaults, 'benefits', false),
            'testimonials' => $testimonials,
            'faqs' => $pickList($saved, $defaults, 'faqs', false),
        ];
    }

    public function formatTargetNumber(float|int|null $value): string
    {
        $v = (float) ($value ?? 0);
        if (abs($v - round($v)) < 0.001) {
            return (string) (int) round($v);
        }

        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }
}
