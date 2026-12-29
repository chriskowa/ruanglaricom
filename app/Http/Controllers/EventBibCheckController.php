<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Participant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class EventBibCheckController extends Controller
{
    private const VALID_PAYMENT_STATUSES = ['paid', 'settlement', 'capture', 'cod'];

    /**
     * Render the public/kiosk TV BIB Check landing page for an event.
     */
    public function show(Request $request, string $slug, ?string $bib = null): View
    {
        $event = $this->findEventBySlug($slug);
        [$takeLast, $prefix] = $this->getBibCheckConfig($event);

        $initialQuery = $bib ?? $request->query('bib');
        $initialResult = null;
        $initialNotFound = false;

        if ($initialQuery !== null && trim($initialQuery) !== '') {
            $normalized = $this->normalizeBibInput($initialQuery);
            $participant = $this->findParticipantByBib($event, $normalized, $takeLast, $prefix);

            if ($participant) {
                $initialResult = $this->formatParticipantPayload($participant, $event, $takeLast, $prefix);
            } else {
                $initialNotFound = true;
            }
        }

        $config = $event->premium_amenities['bib_check'] ?? [];
        $bibDesign = null;
        if (! empty($config['bg_image']) && ! empty($config['canvas_width']) && ! empty($config['canvas_height'])) {
            $bibDesign = [
                'bg_url' => asset('storage/' . $config['bg_image']) . '?v=' . ($event->updated_at?->timestamp ?? time()),
                'canvas_width' => (float) $config['canvas_width'],
                'canvas_height' => (float) $config['canvas_height'],
                'texts' => is_array($config['texts'] ?? null) ? $config['texts'] : [],
            ];
        }

        return view('events.bib-check', [
            'event' => $event,
            'initialQuery' => $initialQuery ? $this->normalizeBibInput($initialQuery) : '',
            'initialResult' => $initialResult,
            'initialNotFound' => $initialNotFound,
            'takeLast' => $takeLast,
            'prefix' => $prefix,
            'bibDesign' => $bibDesign,
            'canManage' => $this->canManageEvent($event),
        ]);
    }

    /**
     * Fast JSON lookup endpoint for hardware QR scanner / manual BIB check.
     */
    public function lookup(Request $request, string $slug): JsonResponse
    {
        $validated = $request->validate([
            'bib' => ['required', 'string', 'max:120'],
        ]);

        $event = $this->findEventBySlug($slug);
        [$takeLast, $prefix] = $this->getBibCheckConfig($event);
        $normalized = $this->normalizeBibInput($validated['bib']);

        if ($normalized === '') {
            return response()->json([
                'found' => false,
                'message' => 'Nomor BIB tidak valid.',
            ], 422);
        }

        $participant = $this->findParticipantByBib($event, $normalized, $takeLast, $prefix);

        if (! $participant) {
            return response()->json([
                'found' => false,
                'query' => $normalized,
                'message' => 'Nomor BIB tidak ditemukan pada event ini.',
            ])->header('Access-Control-Allow-Origin', '*');
        }

        return response()->json([
            'found' => true,
            'query' => $normalized,
            'participant' => $this->formatParticipantPayload($participant, $event, $takeLast, $prefix),
        ])->header('Access-Control-Allow-Origin', '*');
    }

    /**
     * Download self-contained static HTML (with embedded public-safe JSON) for offline BIB Check.
     * Restricted to event owner or admin.
     */
    public function exportStaticHtml(Request $request, string $slug, \App\Services\StaticEventExportService $exportService)
    {
        $event = $this->findEventBySlug($slug);
        if (! $this->canManageEvent($event)) {
            abort(403, 'Hanya penyelenggara event atau admin yang dapat mengunduh paket BIB Check offline.');
        }

        $rendered = $exportService->renderBibCheckHtml($event);
        $filename = 'bib-check-' . $event->slug . '-' . now()->format('Ymd_Hi') . '.html';

        return response($rendered['html'], 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    /**
     * Format raw participant BIB using the event's take_last & prefix rules.
     */
    public static function formatDisplayBib(?string $rawBib, string $takeLast = '', string $prefix = '', int $categoryQuota = 0): string
    {
        $dynamicBib = trim((string) ($rawBib ?? ''));
        if ($dynamicBib === '') {
            return '-';
        }

        $takeLastTrimmed = trim($takeLast);

        if ($takeLastTrimmed !== '' && ! is_numeric($takeLastTrimmed)) {
            $dynamicBib = str_replace($takeLastTrimmed, '', $dynamicBib);
        } elseif (strpos($dynamicBib, '-') !== false) {
            $parts = explode('-', $dynamicBib);
            $dynamicBib = end($parts);
        }

        if ($categoryQuota > 0 && is_numeric($dynamicBib)) {
            $padLength = strlen((string) $categoryQuota);
            $dynamicBib = str_pad($dynamicBib, $padLength, '0', STR_PAD_LEFT);
        }

        if ($takeLastTrimmed !== '' && is_numeric($takeLastTrimmed)) {
            $numChars = (int) $takeLastTrimmed;
            if ($numChars > 0) {
                $dynamicBib = substr($dynamicBib, -$numChars);
            }
        }

        if ($prefix !== '') {
            $dynamicBib = $prefix . $dynamicBib;
        }

        return trim($dynamicBib) === '' ? '-' : $dynamicBib;
    }

    private function findEventBySlug(string $slug): Event
    {
        return Event::query()
            ->select([
                'id',
                'user_id',
                'name',
                'slug',
                'start_at',
                'location_name',
                'logo_image',
                'hero_image',
                'hero_image_url',
                'favicon_image',
                'organizer_name',
                'premium_amenities',
                'updated_at',
            ])
            ->where('slug', $slug)
            ->firstOrFail();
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

    private function canManageEvent(Event $event): bool
    {
        $user = Auth::user();
        if (! $user) {
            return false;
        }

        return (int) $event->user_id === (int) $user->id
            || in_array($user->role ?? '', ['admin', 'super_admin'], true);
    }

    /**
     * Normalize raw scanner or manual input (supports plain BIB or scanned URL).
     */
    private function normalizeBibInput(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        if (filter_var($trimmed, FILTER_VALIDATE_URL)) {
            $parsed = parse_url($trimmed);
            if (! empty($parsed['query'])) {
                parse_str($parsed['query'], $queryParams);
                if (! empty($queryParams['bib']) && is_string($queryParams['bib'])) {
                    return trim($queryParams['bib']);
                }
            }
            if (! empty($parsed['path'])) {
                $segments = array_values(array_filter(explode('/', $parsed['path'])));
                $last = end($segments);
                if (is_string($last) && $last !== '' && $last !== 'bib-check') {
                    return urldecode(trim($last));
                }
            }
        }

        return $trimmed;
    }

    private function findParticipantByBib(Event $event, string $bib, string $takeLast, string $prefix): ?Participant
    {
        $baseQuery = Participant::query()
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
                'is_picked_up',
                'isApproved',
                'result_time_ms',
                'emergency_contact_name',
                'emergency_contact_number',
                'emergency_contact_relation',
            ])
            ->with([
                'category:id,name,quota',
                'package:id,name',
                'transaction:id,coupon_id,payment_status',
                'transaction.coupon:id,code',
            ])
            ->whereHas('transaction', function ($q) use ($event) {
                $q->where('event_id', $event->id)
                    ->whereIn('payment_status', self::VALID_PAYMENT_STATUSES);
            });

        if ($event->requires_approval) {
            $baseQuery->where('isApproved', true);
        }

        if (\Illuminate\Support\Facades\Schema::hasColumn('participants', 'podium_position')) {
            $baseQuery->addSelect(['podium_position', 'podium_group', 'podium_label']);
        }

        // 0. E-Ticket QR match: TICKET-{participantId}-{transactionId} or TICKET-{participantId}
        if (preg_match('/^ticket-(\d+)(?:-(\d+))?$/i', $bib, $matches)) {
            $participantId = (int) $matches[1];
            $transactionId = isset($matches[2]) ? (int) $matches[2] : null;

            $ticketQuery = (clone $baseQuery)->where('id', $participantId);
            if ($transactionId !== null && $transactionId > 0) {
                $ticketQuery->where('transaction_id', $transactionId);
            }

            $ticketMatch = $ticketQuery->first();
            if ($ticketMatch) {
                return $ticketMatch;
            }
        }

        // 1. Exact match (fast index lookup for QR scans)
        $exact = (clone $baseQuery)->where('bib_number', $bib)->first();
        if ($exact) {
            return $exact;
        }

        // 2. Case-insensitive fallback
        $ciMatch = (clone $baseQuery)
            ->whereRaw('LOWER(TRIM(bib_number)) = ?', [mb_strtolower($bib)])
            ->first();
        if ($ciMatch) {
            return $ciMatch;
        }

        // 3. Formatted/printed BIB lookup (e.g. "25338" matching "POLKESMASI-2026-0338")
        if ($prefix !== '' || $takeLast !== '') {
            $suffixQuery = $bib;
            if ($prefix !== '' && str_starts_with(mb_strtolower($suffixQuery), mb_strtolower($prefix))) {
                $suffixQuery = substr($suffixQuery, strlen($prefix));
            }

            if ($suffixQuery !== '') {
                $escaped = addcslashes($suffixQuery, '%_\\');
                $candidates = (clone $baseQuery)
                    ->where('bib_number', 'like', '%' . $escaped)
                    ->limit(25)
                    ->get();

                foreach ($candidates as $candidate) {
                    $formatted = self::formatDisplayBib(
                        $candidate->bib_number,
                        $takeLast,
                        $prefix,
                        (int) ($candidate->category?->quota ?? 0)
                    );
                    if (mb_strtolower($formatted) === mb_strtolower($bib)) {
                        return $candidate;
                    }
                }
            }
        }

        // 4. Universal short-suffix fallback (e.g. "0002" or "2" matching "LATIHANBEB-2026-0002")
        $trimmedDigits = ltrim($bib, '0');
        $escapedSuffix = addcslashes($bib, '%_\\');
        $suffixMatch = (clone $baseQuery)
            ->where(function ($q) use ($escapedSuffix) {
                $q->where('bib_number', 'like', '%-' . $escapedSuffix)
                    ->orWhere('bib_number', 'like', '%_' . $escapedSuffix)
                    ->orWhere('bib_number', 'like', '% ' . $escapedSuffix);
            })
            ->limit(2)
            ->get();
        if ($suffixMatch->count() === 1) {
            return $suffixMatch->first();
        }

        if ($trimmedDigits !== '' && ctype_digit($trimmedDigits)) {
            $padded = str_pad($trimmedDigits, 4, '0', STR_PAD_LEFT);
            $padCandidates = (clone $baseQuery)
                ->where(function ($q) use ($padded, $trimmedDigits) {
                    $q->where('bib_number', 'like', '%-' . $padded)
                        ->orWhere('bib_number', 'like', '%-' . $trimmedDigits)
                        ->orWhere('bib_number', $padded)
                        ->orWhere('bib_number', $trimmedDigits);
                })
                ->limit(2)
                ->get();
            if ($padCandidates->count() === 1) {
                return $padCandidates->first();
            }
        }

        return null;
    }

    /**
     * Check whether the saved BIB Check canvas design explicitly includes emergency contact placeholders.
     */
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

    /**
     * Strictly return only public-safe BIB check fields.
     * Emergency contact fields are only included if the EO explicitly placed [EN]/[E#]/[EC] in the saved BIB design.
     */
    private function formatParticipantPayload(Participant $participant, Event $event, string $takeLast, string $prefix): array
    {
        $displayBib = self::formatDisplayBib(
            $participant->bib_number,
            $takeLast,
            $prefix,
            (int) ($participant->category?->quota ?? 0)
        );

        $fullName = trim((string) ($participant->name ?? ''));
        $bibName = trim((string) ($participant->bib_name ?? ''));
        $bloodType = trim((string) ($participant->blood_type ?? ''));

        $certService = app(\App\Services\EventCertificateService::class);
        $rawBib = trim((string) ($participant->bib_number ?? ''));
        $certEligible = $certService->isEligible($event, $participant) && $rawBib !== '';
        $podiumPos = isset($participant->podium_position) ? (int) $participant->podium_position : 0;
        $resultTimeFormatted = \App\Services\EventCertificateService::formatMs($participant->result_time_ms ? (int) $participant->result_time_ms : null);

        $payload = [
            'name' => $fullName !== '' ? strtoupper($fullName) : '-',
            'bib_name' => $bibName !== '' ? strtoupper($bibName) : ($fullName !== '' ? strtoupper($fullName) : '-'),
            'bib_number' => $displayBib,
            'raw_bib' => $rawBib,
            'gender' => $this->normalizeGender($participant->gender),
            'category' => $participant->category?->name ?? ($participant->package?->name ?? '-'),
            'blood_type' => $bloodType !== '' ? strtoupper($bloodType) : '-',
            'age_group' => $participant->getAgeGroup($event->start_at) ?: '-',
            'coupon_code' => $participant->transaction?->coupon?->code ?? '-',
            'is_picked_up' => (bool) $participant->is_picked_up,
            'podium_position' => $podiumPos >= 1 && $podiumPos <= 10 ? $podiumPos : null,
            'podium_group' => $participant->podium_group ?? null,
            'podium_label' => $participant->podium_label ?? null,
            'result_time_formatted' => $resultTimeFormatted,
            'certificate_eligible' => $certEligible,
            'certificate_story_url' => $certEligible ? route('events.certificate.download', ['slug' => $event->slug, 'bib' => $rawBib, 'format' => 'story']) : null,
            'certificate_landscape_url' => $certEligible ? route('events.certificate.download', ['slug' => $event->slug, 'bib' => $rawBib, 'format' => 'landscape']) : null,
        ];

        if ($this->bibDesignUsesEmergencyContact($event)) {
            $emName = trim((string) ($participant->emergency_contact_name ?? ''));
            $emNumber = trim((string) ($participant->emergency_contact_number ?? ''));
            $emParts = array_filter([$emName, $emNumber], fn ($v) => $v !== '');

            $payload['emergency_contact_name'] = $emName !== '' ? $emName : '-';
            $payload['emergency_contact_number'] = $emNumber !== '' ? $emNumber : '-';
            $payload['emergency_contact'] = ! empty($emParts) ? implode(' - ', $emParts) : '-';
        }

        return $payload;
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
}
