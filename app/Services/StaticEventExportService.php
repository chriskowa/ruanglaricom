<?php

namespace App\Services;

use App\Http\Controllers\EventBibCheckController;
use App\Models\Event;
use App\Models\Participant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class StaticEventExportService
{
    private const VALID_PAYMENT_STATUSES = ['paid', 'settlement', 'capture', 'cod'];

    /**
     * Build complete self-contained dataset for offline/static Event Report HTML + JSON.
     *
     * @return array<string, mixed>
     */
    public function buildReportDataset(Event $event): array
    {
        $event->loadMissing(['categories' => function ($q) {
            $q->where('is_active', true);
        }, 'jerseyStock']);

        [$takeLast, $prefix] = $this->getBibCheckConfig($event);

        $rows = Participant::query()
            ->with(['category:id,name,quota', 'transaction.user:id,name,email,phone'])
            ->join('transactions', 'transactions.id', '=', 'participants.transaction_id')
            ->leftJoin('coupons', 'coupons.id', '=', 'transactions.coupon_id')
            ->where('transactions.event_id', $event->id)
            ->orderByDesc('participants.created_at')
            ->select([
                'participants.id',
                'participants.transaction_id',
                'participants.race_category_id',
                'participants.name',
                'participants.bib_name',
                'participants.email',
                'participants.phone',
                'participants.id_card',
                'participants.gender',
                'participants.date_of_birth',
                'participants.bib_number',
                'participants.jersey_size',
                'participants.address',
                'participants.city',
                'participants.province',
                'participants.blood_type',
                'participants.medical_history',
                'participants.emergency_contact_name',
                'participants.emergency_contact_number',
                'participants.emergency_contact_relation',
                'participants.target_time',
                'participants.addons',
                'participants.isApproved',
                'participants.is_picked_up',
                'participants.picked_up_at',
                'participants.picked_up_by',
                'participants.created_at',
                'transactions.payment_status',
                'transactions.final_amount',
                'transactions.discount_amount',
                'transactions.payment_gateway',
                'transactions.payment_channel',
                'transactions.created_at as transaction_created_at',
                'transactions.pic_data',
                'transactions.public_ref',
                DB::raw('COALESCE(coupons.code, "") as coupon_code'),
            ])
            ->get();

        $txSeenRevenue = [];
        $totalRevenue = 0.0;
        $paidCount = 0;
        $pendingCount = 0;
        $codCount = 0;
        $failedCount = 0;
        $pickedUpCount = 0;
        $notPickedUpCount = 0;

        $participants = $rows->map(function ($p) use (
            $event,
            $takeLast,
            $prefix,
            &$txSeenRevenue,
            &$totalRevenue,
            &$paidCount,
            &$pendingCount,
            &$codCount,
            &$failedCount,
            &$pickedUpCount,
            &$notPickedUpCount
        ) {
            $picData = is_array($p->pic_data) ? $p->pic_data : (json_decode((string) $p->pic_data, true) ?: []);
            $txUser = $p->transaction?->user;
            $status = strtolower((string) ($p->payment_status ?? 'pending'));
            $isPaid = in_array($status, ['paid', 'settlement', 'capture'], true);
            $isCod = $status === 'cod';
            $isPending = $status === 'pending';

            if ($isPaid) {
                $paidCount++;
                if (! isset($txSeenRevenue[$p->transaction_id])) {
                    $txSeenRevenue[$p->transaction_id] = true;
                    $totalRevenue += (float) ($p->final_amount ?? 0);
                }
            } elseif ($isCod) {
                $codCount++;
            } elseif ($isPending) {
                $pendingCount++;
            } else {
                $failedCount++;
            }

            $isPickedUp = (bool) $p->is_picked_up;
            if ($isPaid || $isCod) {
                if ($isPickedUp) {
                    $pickedUpCount++;
                } else {
                    $notPickedUpCount++;
                }
            }

            $displayBib = EventBibCheckController::formatDisplayBib(
                $p->bib_number,
                $takeLast,
                $prefix,
                (int) ($p->category?->quota ?? 0)
            );

            $addonNames = [];
            if (is_array($p->addons)) {
                foreach ($p->addons as $a) {
                    if (is_array($a) && ! empty($a['name'])) {
                        $addonNames[] = (string) $a['name'];
                    } elseif (is_string($a) && trim($a) !== '') {
                        $addonNames[] = trim($a);
                    }
                }
            }

            return [
                'id' => (int) $p->id,
                'tx_id' => (int) $p->transaction_id,
                'category_id' => $p->race_category_id ? (int) $p->race_category_id : null,
                'category_name' => $p->category?->name ?? '-',
                'name' => trim((string) ($p->name ?? '')),
                'bib_name' => trim((string) ($p->bib_name ?? '')),
                'bib_number' => trim((string) ($p->bib_number ?? '')),
                'display_bib' => $displayBib,
                'email' => trim((string) ($p->email ?? '')),
                'phone' => trim((string) ($p->phone ?? '')),
                'id_card' => trim((string) ($p->id_card ?? '')),
                'gender' => $this->normalizeGender($p->gender),
                'dob' => $p->date_of_birth ? $p->date_of_birth->format('Y-m-d') : '',
                'age_group' => $p->getAgeGroup($event->start_at) ?: '-',
                'jersey_size' => strtoupper(trim((string) ($p->jersey_size ?? ''))),
                'blood_type' => strtoupper(trim((string) ($p->blood_type ?? ''))),
                'address' => trim((string) ($p->address ?? '')),
                'em_name' => trim((string) ($p->emergency_contact_name ?? '')),
                'em_phone' => trim((string) ($p->emergency_contact_number ?? '')),
                'addons' => $addonNames,
                'payment_status' => $status,
                'payment_gateway' => (string) ($p->payment_gateway ?? '-'),
                'payment_channel' => (string) ($p->payment_channel ?? ''),
                'final_amount' => (float) ($p->final_amount ?? 0),
                'coupon_code' => trim((string) ($p->coupon_code ?? '')),
                'public_ref' => (string) ($p->public_ref ?? ''),
                'pic_name' => (string) ($picData['name'] ?? ($txUser->name ?? '-')),
                'pic_phone' => (string) ($picData['phone'] ?? ($txUser->phone ?? '-')),
                'is_approved' => (bool) $p->isApproved,
                'is_picked_up' => $isPickedUp,
                'picked_up_at' => $p->picked_up_at ? $p->picked_up_at->format('Y-m-d H:i') : '',
                'picked_up_by' => (string) ($p->picked_up_by ?? ''),
                'tx_date' => $p->transaction_created_at
                    ? \Carbon\Carbon::parse($p->transaction_created_at)->format('d M Y H:i')
                    : '-',
            ];
        })->values()->all();

        $jerseyQuotas = [];
        if ($event->jerseyStock) {
            foreach (['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL'] as $sz) {
                $col = strtolower($sz);
                $val = $event->jerseyStock->{$col} ?? null;
                if ($val !== null && (int) $val > 0) {
                    $jerseyQuotas[$sz] = (int) $val;
                }
            }
        }

        $reportToken = (string) ($event->payment_config['report_token'] ?? '');
        $signedReportParams = ['event' => $event->id];
        if ($reportToken !== '') {
            $signedReportParams['token'] = $reportToken;
        }
        $signedReportUrl = URL::signedRoute('report.show', $signedReportParams);
        $signedQuery = (string) parse_url($signedReportUrl, PHP_URL_QUERY);

        return [
            'version' => 1,
            'type' => 'event_report',
            'generated_at' => now()->toIso8601String(),
            'generated_label' => now()->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB',
            'live_sync' => [
                'snapshot_url' => route('report.offline-snapshot', ['event' => $event->id]) . ($signedQuery !== '' ? '?' . $signedQuery : ''),
                'sync_url' => route('report.offline-sync', ['event' => $event->id]) . ($signedQuery !== '' ? '?' . $signedQuery : ''),
            ],
            'event' => [
                'id' => (int) $event->id,
                'name' => (string) $event->name,
                'slug' => (string) $event->slug,
                'location' => (string) ($event->location_name ?? ''),
                'start_at' => $event->start_at ? $event->start_at->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB' : '-',
                'organizer' => (string) ($event->organizer_name ?? ''),
                'categories' => $event->categories->map(fn ($c) => [
                    'id' => (int) $c->id,
                    'name' => (string) $c->name,
                    'quota' => $c->quota !== null ? (int) $c->quota : null,
                ])->values()->all(),
            ],
            'summary' => [
                'total' => count($participants),
                'paid' => $paidCount,
                'cod' => $codCount,
                'pending' => $pendingCount,
                'failed' => $failedCount,
                'picked_up' => $pickedUpCount,
                'not_picked_up' => $notPickedUpCount,
                'revenue' => $totalRevenue,
            ],
            'jersey_quotas' => $jerseyQuotas,
            'participants' => $participants,
        ];
    }

    /**
     * Build public-safe self-contained dataset for offline/static BIB Check HTML + JSON.
     * Strictly excludes NIK, email, and personal phone numbers.
     *
     * @return array<string, mixed>
     */
    public function buildBibCheckDataset(Event $event): array
    {
        [$takeLast, $prefix] = $this->getBibCheckConfig($event);
        $includeEmergency = $this->bibDesignUsesEmergencyContact($event);

        $query = Participant::query()
            ->select([
                'id',
                'transaction_id',
                'race_category_id',
                'event_package_id',
                'name',
                'bib_name',
                'bib_number',
                'gender',
                'date_of_birth',
                'blood_type',
                'emergency_contact_name',
                'emergency_contact_number',
            ])
            ->with([
                'category:id,name,quota',
                'package:id,name',
                'transaction:id,coupon_id',
                'transaction.coupon:id,code',
            ])
            ->whereHas('transaction', function ($q) use ($event) {
                $q->where('event_id', $event->id)
                    ->whereIn('payment_status', self::VALID_PAYMENT_STATUSES);
            });

        if ($event->requires_approval) {
            $query->where('isApproved', true);
        }

        $participants = $query->orderBy('id')->get()->map(function ($p) use ($event, $takeLast, $prefix, $includeEmergency) {
            $displayBib = EventBibCheckController::formatDisplayBib(
                $p->bib_number,
                $takeLast,
                $prefix,
                (int) ($p->category?->quota ?? 0)
            );

            $fullName = trim((string) ($p->name ?? ''));
            $bibName = trim((string) ($p->bib_name ?? ''));
            $bloodType = trim((string) ($p->blood_type ?? ''));

            $row = [
                'id' => (int) $p->id,
                'tx_id' => (int) $p->transaction_id,
                'name' => $fullName !== '' ? strtoupper($fullName) : '-',
                'bib_name' => $bibName !== '' ? strtoupper($bibName) : ($fullName !== '' ? strtoupper($fullName) : '-'),
                'bib_number' => $displayBib,
                'raw_bib' => trim((string) ($p->bib_number ?? '')),
                'gender' => $this->normalizeGender($p->gender),
                'category' => $p->category?->name ?? ($p->package?->name ?? '-'),
                'blood_type' => $bloodType !== '' ? strtoupper($bloodType) : '-',
                'age_group' => $p->getAgeGroup($event->start_at) ?: '-',
                'coupon_code' => $p->transaction?->coupon?->code ?? '-',
            ];

            if ($includeEmergency) {
                $emName = trim((string) ($p->emergency_contact_name ?? ''));
                $emNumber = trim((string) ($p->emergency_contact_number ?? ''));
                $emParts = array_filter([$emName, $emNumber], static fn ($v) => $v !== '');
                $row['emergency_contact_name'] = $emName !== '' ? $emName : '-';
                $row['emergency_contact_number'] = $emNumber !== '' ? $emNumber : '-';
                $row['emergency_contact'] = ! empty($emParts) ? implode(' - ', $emParts) : '-';
            }

            return $row;
        })->values()->all();

        $config = $event->premium_amenities['bib_check'] ?? [];
        $bibDesign = null;
        if (! empty($config['bg_image']) && ! empty($config['canvas_width']) && ! empty($config['canvas_height'])) {
            $bgUrl = asset('storage/' . $config['bg_image']);
            $bgDataUri = $this->encodeStorageImageAsDataUri((string) $config['bg_image']);
            $bibDesign = [
                'bg_url' => $bgDataUri ?: $bgUrl,
                'canvas_width' => (float) $config['canvas_width'],
                'canvas_height' => (float) $config['canvas_height'],
                'texts' => is_array($config['texts'] ?? null) ? $config['texts'] : [],
            ];
        }

        return [
            'version' => 1,
            'type' => 'bib_check',
            'generated_at' => now()->toIso8601String(),
            'generated_label' => now()->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB',
            'event' => [
                'id' => (int) $event->id,
                'name' => (string) $event->name,
                'slug' => (string) $event->slug,
                'location' => (string) ($event->location_name ?? ''),
                'start_at' => $event->start_at ? $event->start_at->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB' : '-',
                'organizer' => (string) ($event->organizer_name ?? ''),
            ],
            'take_last' => $takeLast,
            'prefix' => $prefix,
            'live_lookup_url' => route('api.events.bib-check', ['slug' => $event->slug]),
            'bib_design' => $bibDesign,
            'total' => count($participants),
            'participants' => $participants,
        ];
    }

    /**
     * Render standalone Event Report HTML + JSON string.
     *
     * @return array{html: string, json: string, dataset: array<string, mixed>}
     */
    public function renderReportHtml(Event $event, ?string $externalJsonFilename = null): array
    {
        $dataset = $this->buildReportDataset($event);
        $json = json_encode($dataset, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $html = view('exports.static-report', [
            'event' => $event,
            'dataset' => $dataset,
            'jsonPayload' => $json,
            'externalJsonFilename' => $externalJsonFilename,
        ])->render();

        return [
            'html' => $html,
            'json' => $json,
            'dataset' => $dataset,
        ];
    }

    /**
     * Render standalone BIB Check HTML + JSON string.
     *
     * @return array{html: string, json: string, dataset: array<string, mixed>}
     */
    public function renderBibCheckHtml(Event $event, ?string $externalJsonFilename = null): array
    {
        $dataset = $this->buildBibCheckDataset($event);
        $json = json_encode($dataset, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        $html = view('exports.static-bib-check', [
            'event' => $event,
            'dataset' => $dataset,
            'jsonPayload' => $json,
            'externalJsonFilename' => $externalJsonFilename,
        ])->render();

        return [
            'html' => $html,
            'json' => $json,
            'dataset' => $dataset,
        ];
    }

    /**
     * Write static HTML + JSON files to disk (private storage by default, or public/static-exports when $publish = true).
     * Report files always use an unguessable token-derived suffix when published publicly.
     *
     * @return array<string, array{html_path: string, json_path: string, public_url: ?string, total: int}>
     */
    public function exportToDisk(Event $event, string $type = 'all', bool $publish = false, ?string $customDir = null): array
    {
        $slug = Str::slug($event->slug ?: ('event-' . $event->id));
        $baseDir = $customDir
            ? rtrim($customDir, '\\/')
            : ($publish ? public_path('static-exports/' . $slug) : storage_path('app/static-exports/' . $slug));

        File::ensureDirectoryExists($baseDir);

        $results = [];

        if ($type === 'all' || $type === 'report') {
            $secretSeed = (string) ($event->payment_config['report_token'] ?? '');
            $reportHash = $secretSeed !== ''
                ? substr(hash_hmac('sha256', 'static-report|' . $event->id . '|' . $secretSeed, (string) config('app.key')), 0, 20)
                : Str::lower(Str::random(20));

            $jsonName = "report-{$reportHash}.json";
            $htmlName = "report-{$reportHash}.html";
            $rendered = $this->renderReportHtml($event, $jsonName);

            File::put($baseDir . DIRECTORY_SEPARATOR . $jsonName, $rendered['json']);
            File::put($baseDir . DIRECTORY_SEPARATOR . $htmlName, $rendered['html']);

            $results['report'] = [
                'html_path' => $baseDir . DIRECTORY_SEPARATOR . $htmlName,
                'json_path' => $baseDir . DIRECTORY_SEPARATOR . $jsonName,
                'public_url' => $publish ? url("static-exports/{$slug}/{$htmlName}") : null,
                'total' => (int) ($rendered['dataset']['summary']['total'] ?? 0),
            ];
        }

        if ($type === 'all' || $type === 'bib-check') {
            $jsonName = 'bib-data.json';
            $htmlName = 'bib-check.html';

            // Also copy raw BIB background image file into output folder when present
            $bibCfg = $event->premium_amenities['bib_check'] ?? [];
            $copiedBgFilename = null;
            if (! empty($bibCfg['bg_image'])) {
                $srcPath = $this->resolveStorageImagePath((string) $bibCfg['bg_image']);
                if ($srcPath !== null) {
                    $ext = strtolower(pathinfo($srcPath, PATHINFO_EXTENSION) ?: 'png');
                    $copiedBgFilename = 'bib-bg.' . $ext;
                    @File::copy($srcPath, $baseDir . DIRECTORY_SEPARATOR . $copiedBgFilename);
                }
            }

            $rendered = $this->renderBibCheckHtml($event, $jsonName);

            File::put($baseDir . DIRECTORY_SEPARATOR . $jsonName, $rendered['json']);
            File::put($baseDir . DIRECTORY_SEPARATOR . $htmlName, $rendered['html']);

            $results['bib-check'] = [
                'html_path' => $baseDir . DIRECTORY_SEPARATOR . $htmlName,
                'json_path' => $baseDir . DIRECTORY_SEPARATOR . $jsonName,
                'bg_path' => $copiedBgFilename ? ($baseDir . DIRECTORY_SEPARATOR . $copiedBgFilename) : null,
                'public_url' => $publish ? url("static-exports/{$slug}/{$htmlName}") : null,
                'total' => (int) ($rendered['dataset']['total'] ?? 0),
            ];
        }

        return $results;
    }

    /**
     * Check whether published static HTML files already exist in public/static-exports/{slug}/.
     *
     * @return array{report_url: ?string, report_updated_at: ?string, bib_url: ?string, bib_updated_at: ?string}
     */
    public function getPublishedStatus(Event $event): array
    {
        $slug = Str::slug($event->slug ?: ('event-' . $event->id));
        $baseDir = public_path('static-exports/' . $slug);

        $status = [
            'report_url' => null,
            'report_updated_at' => null,
            'bib_url' => null,
            'bib_updated_at' => null,
        ];

        $secretSeed = (string) ($event->payment_config['report_token'] ?? '');
        if ($secretSeed !== '') {
            $reportHash = substr(hash_hmac('sha256', 'static-report|' . $event->id . '|' . $secretSeed, (string) config('app.key')), 0, 20);
            $repFile = $baseDir . DIRECTORY_SEPARATOR . "report-{$reportHash}.html";
            if (is_file($repFile)) {
                $status['report_url'] = url("static-exports/{$slug}/report-{$reportHash}.html");
                $status['report_updated_at'] = \Carbon\Carbon::createFromTimestamp(filemtime($repFile))->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB';
            }
        }

        $bibFile = $baseDir . DIRECTORY_SEPARATOR . 'bib-check.html';
        if (is_file($bibFile)) {
            $status['bib_url'] = url("static-exports/{$slug}/bib-check.html");
            $status['bib_updated_at'] = \Carbon\Carbon::createFromTimestamp(filemtime($bibFile))->timezone('Asia/Jakarta')->format('d M Y H:i') . ' WIB';
        }

        return $status;
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function getBibCheckConfig(Event $event): array
    {
        $config = $event->premium_amenities['bib_check'] ?? [];
        $takeLast = isset($config['take_last']) ? (string) $config['take_last'] : '';
        $prefix = isset($config['prefix']) ? (string) $config['prefix'] : '';

        return [$takeLast, $prefix];
    }

    private function bibDesignUsesEmergencyContact(Event $event): bool
    {
        $texts = $event->premium_amenities['bib_check']['texts'] ?? [];
        if (! is_array($texts) || empty($texts)) {
            return false;
        }

        foreach ($texts as $t) {
            $raw = (string) ($t['text'] ?? '');
            if (preg_match('/\[E#|\[EN\]|\[EC\]|\{emergency_contact/i', $raw)) {
                return true;
            }
        }

        return false;
    }

    private function normalizeGender(?string $gender): string
    {
        $g = mb_strtolower(trim((string) $gender));

        if (in_array($g, ['male', 'm', 'laki-laki', 'laki - laki', 'l', 'men', 'man', 'pria'], true)) {
            return 'Male';
        }

        if (in_array($g, ['female', 'f', 'perempuan', 'p', 'women', 'woman', 'wanita'], true)) {
            return 'Female';
        }

        return '-';
    }

    private function resolveStorageImagePath(string $relativePath): ?string
    {
        $cleanPath = ltrim(str_replace(['..', '\\'], ['', '/'], $relativePath), '/');
        $candidates = [
            storage_path('app/public/' . $cleanPath),
            public_path('storage/' . $cleanPath),
            public_path($cleanPath),
        ];

        foreach ($candidates as $path) {
            if (is_file($path) && is_readable($path)) {
                return $path;
            }
        }

        return null;
    }

    private function encodeStorageImageAsDataUri(string $relativePath): ?string
    {
        $fullPath = $this->resolveStorageImagePath($relativePath);
        if ($fullPath === null) {
            return null;
        }

        // Guard against extreme files (> 12 MB)
        $size = @filesize($fullPath);
        if ($size === false || $size <= 0 || $size > 12 * 1024 * 1024) {
            return null;
        }

        $mime = @mime_content_type($fullPath) ?: 'image/png';
        if (! str_starts_with($mime, 'image/')) {
            return null;
        }

        // If large (> 1.5 MB) and GD is available, resize smoothly to max 1600px width to keep HTML fast & crisp
        if ($size > 1536 * 1024 && function_exists('imagecreatefromstring') && function_exists('imagejpeg')) {
            $raw = @file_get_contents($fullPath);
            if ($raw !== false) {
                $img = @imagecreatefromstring($raw);
                if ($img !== false) {
                    $w = imagesx($img);
                    $h = imagesy($img);
                    $maxW = 1600;
                    if ($w > $maxW && $w > 0 && $h > 0) {
                        $newH = (int) round($h * ($maxW / $w));
                        $resized = imagecreatetruecolor($maxW, $newH);
                        imagefill($resized, 0, 0, imagecolorallocate($resized, 255, 255, 255));
                        imagecopyresampled($resized, $img, 0, 0, 0, 0, $maxW, $newH, $w, $h);
                        imagedestroy($img);
                        $img = $resized;
                    }
                    ob_start();
                    imagejpeg($img, null, 88);
                    $jpegBytes = ob_get_clean();
                    imagedestroy($img);
                    if (is_string($jpegBytes) && $jpegBytes !== '') {
                        return 'data:image/jpeg;base64,' . base64_encode($jpegBytes);
                    }
                }
            }
        }

        $bytes = @file_get_contents($fullPath);
        if ($bytes === false) {
            return null;
        }

        return 'data:' . $mime . ';base64,' . base64_encode($bytes);
    }
}
