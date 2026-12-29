<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Participant;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class EventCertificateService
{
    public const VALID_PAYMENT_STATUSES = ['paid', 'settlement', 'capture', 'cod'];

    public static function parseTimeToMs(?string $time): ?int
    {
        if ($time === null || trim($time) === '') {
            return null;
        }

        $clean = trim($time);
        if (preg_match('/^(\d{1,2}):([0-5]\d):([0-5]\d)$/', $clean, $m)) {
            $sec = ((int) $m[1] * 3600) + ((int) $m[2] * 60) + (int) $m[3];

            return $sec > 0 ? $sec * 1000 : null;
        }
        if (preg_match('/^(\d{1,3}):([0-5]\d)$/', $clean, $m)) {
            $sec = ((int) $m[1] * 60) + (int) $m[2];

            return $sec > 0 ? $sec * 1000 : null;
        }

        return null;
    }

    public static function formatMs(?int $ms): ?string
    {
        if ($ms === null || $ms <= 0) {
            return null;
        }
        $totalSec = (int) floor($ms / 1000);
        $h = (int) floor($totalSec / 3600);
        $m = (int) floor(($totalSec % 3600) / 60);
        $s = $totalSec % 60;

        return sprintf('%02d:%02d:%02d', $h, $m, $s);
    }

    public function isEligible(Event $event, Participant $participant): bool
    {
        $txStatus = strtolower((string) ($participant->transaction?->payment_status ?? ''));
        if (! in_array($txStatus, self::VALID_PAYMENT_STATUSES, true)) {
            return false;
        }

        if (! (bool) $participant->is_picked_up) {
            return false;
        }

        if ($event->requires_approval && ! (bool) $participant->isApproved) {
            return false;
        }

        return true;
    }

    public function isPodiumSectionEnabled(Event $event): bool
    {
        $amenities = is_array($event->premium_amenities) ? $event->premium_amenities : [];
        if (array_key_exists('after_race', $amenities) && is_array($amenities['after_race'])) {
            return (bool) ($amenities['after_race']['enabled'] ?? false);
        }

        return false;
    }

    /**
     * Collect verified podium entries (positions 1..10) safe for public display.
     * Contains NO email, phone, NIK, address, or emergency contact data.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPodiumGroups(Event $event): array
    {
        if (! Schema::hasColumn('participants', 'podium_position')) {
            return [];
        }

        $rows = Participant::query()
            ->select([
                'id',
                'transaction_id',
                'race_category_id',
                'name',
                'bib_name',
                'bib_number',
                'gender',
                'is_picked_up',
                'isApproved',
                'result_time_ms',
                'podium_position',
                'podium_group',
                'podium_label',
            ])
            ->with(['category:id,name', 'transaction:id,event_id,payment_status'])
            ->whereHas('transaction', function ($q) use ($event) {
                $q->where('event_id', $event->id)
                    ->whereIn('payment_status', self::VALID_PAYMENT_STATUSES);
            })
            ->whereNotNull('podium_position')
            ->whereBetween('podium_position', [1, 10])
            ->orderBy('podium_position')
            ->orderByRaw('CASE WHEN result_time_ms IS NULL OR result_time_ms = 0 THEN 1 ELSE 0 END')
            ->orderBy('result_time_ms')
            ->get();

        $groups = [];
        foreach ($rows as $p) {
            if ($event->requires_approval && ! $p->isApproved) {
                continue;
            }
            $categoryName = trim((string) ($p->category?->name ?? 'Umum'));
            $groupName = trim((string) ($p->podium_group ?: $this->defaultGroupLabel($p)));
            $key = $categoryName.' · '.$groupName;
            $bib = trim((string) ($p->bib_number ?? ''));
            $eligible = $this->isEligible($event, $p) && $bib !== '';

            $groups[$key][] = [
                'position' => (int) $p->podium_position,
                'name' => $p->display_bib_name,
                'bib_number' => $bib,
                'category' => $categoryName,
                'group' => $groupName,
                'label' => trim((string) ($p->podium_label ?: ('Juara '.$p->podium_position.' · '.$key))),
                'result_time' => self::formatMs($p->result_time_ms ? (int) $p->result_time_ms : null),
                'certificate_eligible' => $eligible,
                'certificate_story_url' => $eligible ? route('events.certificate.download', ['slug' => $event->slug, 'bib' => $bib, 'format' => 'story']) : null,
                'certificate_landscape_url' => $eligible ? route('events.certificate.download', ['slug' => $event->slug, 'bib' => $bib, 'format' => 'landscape']) : null,
            ];
        }

        return $groups;
    }

    public function defaultGroupLabel(Participant $p): string
    {
        $g = strtolower(trim((string) ($p->gender ?? '')));
        if (in_array($g, ['male', 'm', 'l', 'pria', 'putra', 'laki-laki'], true)) {
            return 'Putra';
        }
        if (in_array($g, ['female', 'f', 'p', 'wanita', 'putri', 'perempuan'], true)) {
            return 'Putri';
        }

        return 'Umum';
    }

    /**
     * Render JPG digital certificate (story 1080x1920 or landscape 1600x1131) with event logo.
     */
    public function renderJpg(Event $event, Participant $participant, string $format = 'story'): string
    {
        $isStory = $format !== 'landscape';
        $w = $isStory ? 1080 : 1600;
        $h = $isStory ? 1920 : 1131;

        $img = imagecreatetruecolor($w, $h);
        imageantialias($img, true);

        $palette = $this->resolvePalette((string) ($event->template ?? ''));
        $bg = $this->alloc($img, $palette['bg']);
        $panel = $this->alloc($img, $palette['panel']);
        $ink = $this->alloc($img, $palette['ink']);
        $muted = $this->alloc($img, $palette['muted']);
        $accent = $this->alloc($img, $palette['accent']);
        $accentFg = $this->alloc($img, $palette['accent_fg']);
        $border = $this->alloc($img, $palette['border']);

        imagefilledrectangle($img, 0, 0, $w, $h, $bg);

        // Clean inner frame
        $pad = $isStory ? 54 : 52;
        imagefilledrectangle($img, $pad, $pad, $w - $pad, $h - $pad, $panel);
        imagesetthickness($img, 3);
        imagerectangle($img, $pad, $pad, $w - $pad, $h - $pad, $border);
        imagesetthickness($img, 1);
        imagerectangle($img, $pad + 18, $pad + 18, $w - $pad - 18, $h - $pad - 18, $border);

        // Accent top stripe (sharp structural bar)
        imagefilledrectangle($img, $pad, $pad, $w - $pad, $pad + 16, $accent);

        $fontExtra = public_path('storage/fonts/Montserrat-ExtraBold.ttf');
        $fontBold = public_path('storage/fonts/Montserrat-Bold.ttf');
        $fontReg = public_path('storage/fonts/Montserrat-Regular.ttf');
        if (! is_file($fontExtra)) {
            $fontExtra = $fontBold;
        }

        $cx = (int) ($w / 2);
        $cursorY = $isStory ? 170 : 120;

        // Draw event logo centered when available
        $logoDrawn = $this->drawEventLogo($img, $event, $cx, $cursorY, $isStory ? 340 : 280, $isStory ? 160 : 115);
        $cursorY += $logoDrawn ? ($isStory ? 195 : 140) : 20;

        $eventName = Str::upper(trim((string) $event->name));
        $this->drawWrappedCenter($img, $fontBold, $isStory ? 28 : 24, $cx, $cursorY, $w - ($pad * 4), $eventName, $muted, $isStory ? 40 : 34, 2);
        $cursorY += $isStory ? 120 : 88;

        // Certificate classification badge
        $pos = (int) ($participant->podium_position ?? 0);
        $isPodium = $pos >= 1 && $pos <= 10;
        $heading = $isPodium ? ('SERTIFIKAT JUARA '.$pos) : 'E-CERTIFICATE FINISHER';

        $badgeW = $isStory ? 540 : 480;
        $badgeH = $isStory ? 68 : 56;
        imagefilledrectangle($img, $cx - (int) ($badgeW / 2), $cursorY, $cx + (int) ($badgeW / 2), $cursorY + $badgeH, $accent);
        $this->drawCenteredText($img, $fontExtra, $isStory ? 26 : 22, $cx, $cursorY + (int) ($badgeH / 2), $heading, $accentFg);
        $cursorY += $badgeH + ($isStory ? 95 : 64);

        $this->drawCenteredText($img, $fontReg, $isStory ? 26 : 22, $cx, $cursorY, 'Diberikan kepada', $muted);
        $cursorY += $isStory ? 72 : 58;

        // Participant name
        $displayName = trim((string) ($participant->display_bib_name ?: $participant->name));
        $nameSize = mb_strlen($displayName) > 22 ? ($isStory ? 48 : 44) : ($isStory ? 62 : 56);
        $lines = $this->drawWrappedCenter($img, $fontExtra, $nameSize, $cx, $cursorY, $w - ($pad * 3.5), $displayName, $ink, $isStory ? 76 : 68, 2);
        $cursorY += ($lines * ($isStory ? 76 : 68)) + ($isStory ? 30 : 22);

        // Divider line under name
        imagesetthickness($img, 2);
        imageline($img, $cx - 180, $cursorY, $cx + 180, $cursorY, $accent);
        imagesetthickness($img, 1);
        $cursorY += $isStory ? 62 : 48;

        // BIB & category row
        $bib = trim((string) ($participant->bib_number ?: '-'));
        $catName = trim((string) ($participant->category?->name ?: 'Umum'));
        $podiumSub = $isPodium
            ? trim((string) ($participant->podium_label ?: ('Juara '.$pos.' · '.$catName)))
            : ('Kategori '.$catName);
        $metaLine = 'NO. BIB '.$bib.'  |  '.$podiumSub;
        $this->drawWrappedCenter($img, $fontBold, $isStory ? 28 : 24, $cx, $cursorY, $w - ($pad * 4), $metaLine, $ink, $isStory ? 42 : 34, 2);
        $cursorY += $isStory ? 110 : 80;

        // Approved Indonesian body copy (with or without finish time)
        $timeFormatted = self::formatMs($participant->result_time_ms ? (int) $participant->result_time_ms : null);
        $dateText = $event->start_at ? $event->start_at->translatedFormat('d F Y') : '-';
        $locText = trim((string) ($event->location_name ?: ($event->city?->name ?? '')));
        $whereWhen = $locText !== '' ? ('pada '.$dateText.' di '.$locText) : ('pada '.$dateText);

        if ($isPodium && $timeFormatted) {
            $body = 'Atas pencapaian meraih Juara '.$pos.' pada kategori '.$catName.' dalam '.$event->name.' '.$whereWhen.' dengan catatan waktu '.$timeFormatted.'.';
        } elseif ($isPodium) {
            $body = 'Atas pencapaian meraih Juara '.$pos.' pada kategori '.$catName.' dalam '.$event->name.' '.$whereWhen.'.';
        } elseif ($timeFormatted) {
            $body = 'Telah menyelesaikan '.$event->name.' '.$whereWhen.' dengan catatan waktu '.$timeFormatted.'.';
        } else {
            $body = 'Telah menyelesaikan lari dan berpartisipasi dalam '.$event->name.' '.$whereWhen.'.';
        }

        $bodyLines = $this->drawWrappedCenter($img, $fontReg, $isStory ? 28 : 24, $cx, $cursorY, $w - ($pad * 4.2), $body, $muted, $isStory ? 46 : 38, 5);
        $cursorY += ($bodyLines * ($isStory ? 46 : 38)) + ($isStory ? 70 : 40);

        // Show finish time block ONLY when result_time_ms actually exists
        if ($timeFormatted) {
            $boxW = $isStory ? 560 : 440;
            $boxH = $isStory ? 148 : 112;
            imagefilledrectangle($img, $cx - (int) ($boxW / 2), $cursorY, $cx + (int) ($boxW / 2), $cursorY + $boxH, $bg);
            imagerectangle($img, $cx - (int) ($boxW / 2), $cursorY, $cx + (int) ($boxW / 2), $cursorY + $boxH, $border);
            $this->drawCenteredText($img, $fontBold, $isStory ? 20 : 17, $cx, $cursorY + ($isStory ? 38 : 28), 'WAKTU TEMPUH', $muted);
            $this->drawCenteredText($img, $fontExtra, $isStory ? 54 : 44, $cx, $cursorY + ($isStory ? 98 : 74), $timeFormatted, $ink);
        }

        // Verification footer
        $code = 'VERIFIKASI: RL-'.$event->id.'-'.Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $bib));
        $footerY = $h - $pad - ($isStory ? 78 : 56);
        imageline($img, $pad + 70, $footerY - 36, $w - $pad - 70, $footerY - 36, $border);
        $this->drawCenteredText($img, $fontBold, $isStory ? 20 : 17, $cx, $footerY, $code.'  |  RUANGLARI.COM', $muted);

        ob_start();
        imagejpeg($img, null, 92);
        $binary = (string) ob_get_clean();
        imagedestroy($img);

        return $binary;
    }

    private function drawEventLogo($img, Event $event, int $cx, int $topY, int $maxW, int $maxH): bool
    {
        $logoRel = trim((string) ($event->logo_image ?? ''));
        if ($logoRel === '') {
            return false;
        }

        $candidates = [
            Storage::disk('public')->path(ltrim($logoRel, '/')),
            public_path('storage/'.ltrim($logoRel, '/')),
        ];
        $path = null;
        foreach ($candidates as $cand) {
            if (is_file($cand)) {
                $path = $cand;
                break;
            }
        }
        if (! $path) {
            return false;
        }

        $raw = @file_get_contents($path);
        if (! $raw) {
            return false;
        }
        $src = @imagecreatefromstring($raw);
        if (! $src) {
            return false;
        }

        $sw = imagesx($src);
        $sh = imagesy($src);
        if ($sw <= 0 || $sh <= 0) {
            imagedestroy($src);

            return false;
        }

        $scale = min($maxW / $sw, $maxH / $sh);
        $dw = max(1, (int) round($sw * $scale));
        $dh = max(1, (int) round($sh * $scale));
        $dx = $cx - (int) ($dw / 2);
        $dy = $topY + (int) (($maxH - $dh) / 2);

        imagealphablending($img, true);
        imagecopyresampled($img, $src, $dx, $dy, 0, 0, $dw, $dh, $sw, $sh);
        imagedestroy($src);

        return true;
    }

    private function resolvePalette(string $template): array
    {
        $t = strtolower($template);
        if (str_contains($t, 'beach')) {
            return [
                'bg' => [244, 240, 230],
                'panel' => [255, 253, 248],
                'ink' => [15, 23, 42],
                'muted' => [71, 85, 105],
                'accent' => [2, 132, 199],
                'accent_fg' => [255, 255, 255],
                'border' => [203, 213, 225],
            ];
        }
        if (str_contains($t, 'dark') || str_contains($t, 'golden')) {
            return [
                'bg' => [10, 15, 24],
                'panel' => [17, 24, 39],
                'ink' => [255, 255, 255],
                'muted' => [203, 213, 225],
                'accent' => [204, 255, 0],
                'accent_fg' => [10, 15, 24],
                'border' => [51, 65, 85],
            ];
        }

        return [
            'bg' => [241, 240, 233],
            'panel' => [255, 255, 255],
            'ink' => [16, 23, 19],
            'muted' => [82, 92, 85],
            'accent' => [41, 77, 59],
            'accent_fg' => [255, 255, 255],
            'border' => [209, 213, 219],
        ];
    }

    /**
     * Save or clear podium verification (positions 1..10) for a participant.
     *
     * @return array{ok:bool, conflict?:bool, message:string, participant?:array<string,mixed>}
     */
    public function savePodiumVerification(Event $event, Participant $participant, array $data, string $verifier): array
    {
        if (! Schema::hasColumn('participants', 'podium_position')) {
            return ['ok' => false, 'message' => 'Kolom podium belum tersedia. Jalankan php artisan migrate terlebih dahulu.'];
        }

        $pos = isset($data['podium_position']) && $data['podium_position'] !== '' && $data['podium_position'] !== null
            ? (int) $data['podium_position']
            : null;
        $force = (bool) ($data['force_replace'] ?? false);

        if ($pos === null) {
            $participant->podium_position = null;
            $participant->podium_group = null;
            $participant->podium_label = null;
            $participant->podium_verified_at = null;
            $participant->podium_verified_by = null;
            if (array_key_exists('result_time', $data)) {
                $participant->result_time_ms = self::parseTimeToMs($data['result_time']);
            }
            $participant->save();

            return [
                'ok' => true,
                'message' => 'Status juara untuk '.$participant->name.' berhasil dihapus.',
                'participant' => $this->serializeParticipantPodium($participant),
            ];
        }

        $group = trim((string) ($data['podium_group'] ?? ''));
        if ($group === '') {
            $group = $this->defaultGroupLabel($participant);
        }

        $categoryName = trim((string) ($participant->category?->name ?? 'Umum'));
        $label = trim((string) ($data['podium_label'] ?? ''));
        if ($label === '') {
            $label = 'Juara '.$pos.' · '.$categoryName.' '.$group;
        }

        // Prevent accidental duplicate rank in the same category + group
        $duplicate = Participant::query()
            ->whereHas('transaction', fn ($q) => $q->where('event_id', $event->id))
            ->where('id', '!=', $participant->id)
            ->where('race_category_id', $participant->race_category_id)
            ->where('podium_group', $group)
            ->where('podium_position', $pos)
            ->first();

        if ($duplicate && ! $force) {
            return [
                'ok' => false,
                'conflict' => true,
                'message' => 'Kategori '.$categoryName.' '.$group.' sudah memiliki Juara '.$pos.' ('.$duplicate->name.'). Ganti dengan peserta ini?',
            ];
        }

        if ($duplicate && $force) {
            $duplicate->podium_position = null;
            $duplicate->podium_group = null;
            $duplicate->podium_label = null;
            $duplicate->podium_verified_at = null;
            $duplicate->podium_verified_by = null;
            $duplicate->save();
        }

        $participant->podium_position = $pos;
        $participant->podium_group = Str::limit($group, 60, '');
        $participant->podium_label = Str::limit($label, 120, '');
        $participant->podium_verified_at = now();
        $participant->podium_verified_by = Str::limit($verifier, 100, '');
        if (array_key_exists('result_time', $data)) {
            $participant->result_time_ms = self::parseTimeToMs($data['result_time']);
        }
        $participant->save();

        $bibText = $participant->bib_number ? ' (BIB '.$participant->bib_number.')' : '';

        return [
            'ok' => true,
            'message' => 'Status juara untuk '.$participant->name.$bibText.' berhasil disimpan.',
            'participant' => $this->serializeParticipantPodium($participant),
        ];
    }

    public function setPodiumVisibility(Event $event, bool $enabled): void
    {
        $amenities = is_array($event->premium_amenities) ? $event->premium_amenities : [];
        $afterRace = is_array($amenities['after_race'] ?? null) ? $amenities['after_race'] : [];
        $afterRace['enabled'] = $enabled;
        $amenities['after_race'] = $afterRace;
        $event->premium_amenities = $amenities;
        $event->save();
    }

    private function serializeParticipantPodium(Participant $p): array
    {
        return [
            'id' => $p->id,
            'podium_position' => $p->podium_position,
            'podium_group' => $p->podium_group,
            'podium_label' => $p->podium_label,
            'result_time_formatted' => self::formatMs($p->result_time_ms ? (int) $p->result_time_ms : null),
            'podium_verified_at' => $p->podium_verified_at?->toIso8601String(),
        ];
    }

    private function alloc($img, array $rgb): int
    {
        return imagecolorallocate($img, (int) $rgb[0], (int) $rgb[1], (int) $rgb[2]);
    }

    private function drawCenteredText($img, string $font, int $size, int $cx, int $cy, string $text, int $color): void
    {
        $box = imagettfbbox($size, 0, $font, $text);
        $tw = abs($box[2] - $box[0]);
        $th = abs($box[7] - $box[1]);
        $x = $cx - (int) ($tw / 2);
        $y = $cy + (int) ($th / 2);
        imagettftext($img, $size, 0, $x, $y, $color, $font, $text);
    }

    private function drawWrappedCenter($img, string $font, int $size, int $cx, int $startY, float $maxWidth, string $text, int $color, int $lineHeight, int $maxLines = 4): int
    {
        $words = preg_split('/\s+/', trim($text)) ?: [];
        $lines = [];
        $current = '';

        foreach ($words as $word) {
            $try = $current === '' ? $word : $current.' '.$word;
            $box = imagettfbbox($size, 0, $font, $try);
            if (abs($box[2] - $box[0]) > $maxWidth && $current !== '') {
                $lines[] = $current;
                $current = $word;
                if (count($lines) >= $maxLines - 1) {
                    continue;
                }
            } else {
                $current = $try;
            }
        }
        if ($current !== '') {
            $lines[] = $current;
        }
        $lines = array_slice($lines, 0, $maxLines);

        foreach ($lines as $i => $line) {
            $this->drawCenteredText($img, $font, $size, $cx, $startY + ($i * $lineHeight), $line, $color);
        }

        return count($lines);
    }
}
