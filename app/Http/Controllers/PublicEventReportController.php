<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\Participant;
use App\Models\Transaction;
use App\Services\EventReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class PublicEventReportController extends Controller
{
    public function show(Request $request, EventReportService $reportService, $event)
    {
        if (! $this->validateReportAccess($request, $event)) {
            abort(403, 'Invalid signature or session expired.');
        }

        $eventModel = $this->resolveReportEventModel($event);
        if (! $eventModel) {
            abort(404, 'Event tidak ditemukan.');
        }
        $eventModel->load('categories');

        // Ensure session covers both event ID and slug
        $expectedToken = $eventModel->payment_config['report_token'] ?? null;
        $sessionData = [
            'report_access_' . $event => true,
            'report_access_' . $eventModel->id => true,
            'report_access_' . $eventModel->slug => true,
        ];
        if (! empty($expectedToken)) {
            $sessionData['report_access_token_' . $eventModel->id] = $expectedToken;
        }
        session($sessionData);

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'payment_status' => ['nullable', 'string', 'max:50'],
            'is_picked_up' => ['nullable', 'string', 'max:10'],
            'gender' => ['nullable', 'string', 'max:20'],
            'coupon_id' => ['nullable', 'string', 'max:50'],
            'addon' => ['nullable', 'string', 'max:100'],
            'jersey_size' => ['nullable', 'string', 'max:50'],
            'age_group' => ['nullable', 'string', 'max:100'],
            'min_age' => ['nullable', 'integer'],
            'max_age' => ['nullable', 'integer'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'category_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', 'min:5', 'max:200'],
            'page' => ['nullable', 'integer', 'min:1'],
            'sales_group' => ['nullable', 'in:day,month'],
            'sales_start_date' => ['nullable', 'date'],
            'sales_end_date' => ['nullable', 'date'],
        ]);

        $filters = [
            'search' => trim((string) ($validated['search'] ?? '')),
            'payment_status' => (string) ($validated['payment_status'] ?? 'all'),
            'is_picked_up' => isset($validated['is_picked_up']) ? (string) $validated['is_picked_up'] : '',
            'gender' => (string) ($validated['gender'] ?? ''),
            'coupon_id' => (string) ($validated['coupon_id'] ?? ''),
            'addon' => (string) ($validated['addon'] ?? ''),
            'jersey_size' => (string) ($validated['jersey_size'] ?? ''),
            'age_group' => (string) ($validated['age_group'] ?? ''),
            'min_age' => isset($validated['min_age']) ? (int) $validated['min_age'] : null,
            'max_age' => isset($validated['max_age']) ? (int) $validated['max_age'] : null,
            'start_date' => (string) ($validated['start_date'] ?? ''),
            'end_date' => (string) ($validated['end_date'] ?? ''),
            'category_id' => isset($validated['category_id']) ? (int) $validated['category_id'] : null,
            'per_page' => (int) ($validated['per_page'] ?? 25),
            'page' => (int) ($validated['page'] ?? 1),
            'sales_group' => (string) ($validated['sales_group'] ?? 'day'),
            'sales_start_date' => (string) ($validated['sales_start_date'] ?? ''),
            'sales_end_date' => (string) ($validated['sales_end_date'] ?? ''),
        ];

        if ($filters['category_id'] && ! $eventModel->categories->contains('id', $filters['category_id'])) {
            $filters['category_id'] = null;
        }

        $salesStart = $filters['sales_start_date'] ?: ($filters['start_date'] ?: '');
        $salesEnd = $filters['sales_end_date'] ?: ($filters['end_date'] ?: '');
        if ($salesStart === '' && $salesEnd === '') {
            $salesEnd = now()->toDateString();
            $salesStart = now()->subDays(29)->toDateString();
        } elseif ($salesStart !== '' && $salesEnd === '') {
            $salesEnd = now()->toDateString();
        } elseif ($salesStart === '' && $salesEnd !== '') {
            $salesStart = \Carbon\Carbon::parse($salesEnd)->subDays(29)->toDateString();
        }

        try {
            $salesStartCarbon = \Carbon\Carbon::parse($salesStart)->startOfDay();
            $salesEndCarbon = \Carbon\Carbon::parse($salesEnd)->endOfDay();
            if ($salesEndCarbon->lt($salesStartCarbon)) {
                [$salesStartCarbon, $salesEndCarbon] = [$salesEndCarbon->startOfDay(), $salesStartCarbon->endOfDay()];
            }
            if ($salesEndCarbon->diffInDays($salesStartCarbon) > 366) {
                $salesStartCarbon = $salesEndCarbon->copy()->subDays(366)->startOfDay();
            }
            $salesStart = $salesStartCarbon->toDateString();
            $salesEnd = $salesEndCarbon->toDateString();
        } catch (\Exception $e) {
            $salesEnd = now()->toDateString();
            $salesStart = now()->subDays(29)->toDateString();
        }

        $filters['sales_start_date'] = $salesStart;
        $filters['sales_end_date'] = $salesEnd;

        $participantsOnly = $request->expectsJson() && $request->boolean('participants_only');
        $forceRefresh = $request->boolean('refresh');

        $participantsQuery = Participant::query()
            ->with(['category', 'transaction.user'])
            ->join('transactions', 'transactions.id', '=', 'participants.transaction_id')
            ->leftJoin('coupons', 'coupons.id', '=', 'transactions.coupon_id')
            ->where('transactions.event_id', $eventModel->id)
            ->select([
                'participants.*',
                'transactions.payment_status',
                'transactions.final_amount',
                'transactions.discount_amount',
                'transactions.payment_gateway',
                'transactions.payment_proof',
                'transactions.payment_proof_uploaded_at',
                'transactions.proof_notes',
                'transactions.created_at as transaction_created_at',
                'transactions.pic_data',
                'transactions.public_ref',
                DB::raw('COALESCE(coupons.code, "") as coupon_code'),
            ]);

        if (! empty($filters['category_id'])) {
            $participantsQuery->where('participants.race_category_id', $filters['category_id']);
        }

        if (isset($filters['is_picked_up']) && $filters['is_picked_up'] !== '') {
            $participantsQuery->where('participants.is_picked_up', $filters['is_picked_up'] == '1');
        }

        if (! empty($filters['gender'])) {
            $participantsQuery->where('participants.gender', $filters['gender']);
        }

        if (! empty($filters['coupon_id'])) {
            $couponFilter = $filters['coupon_id'];
            if ($couponFilter === 'with') {
                $participantsQuery->whereNotNull('transactions.coupon_id');
            } elseif ($couponFilter === 'without') {
                $participantsQuery->whereNull('transactions.coupon_id');
            } else {
                $participantsQuery->where('transactions.coupon_id', $couponFilter);
            }
        }

        if (! empty($filters['addon'])) {
            $addonFilter = $filters['addon'];
            if ($addonFilter === 'with') {
                $participantsQuery->whereNotNull('participants.addons')->whereJsonLength('participants.addons', '>', 0);
            } elseif ($addonFilter === 'without') {
                $participantsQuery->where(function ($q) {
                    $q->whereNull('participants.addons')->orWhereJsonLength('participants.addons', 0);
                });
            } else {
                $participantsQuery->whereJsonContains('participants.addons', ['name' => $addonFilter]);
            }
        }

        if (! empty($filters['jersey_size'])) {
            $jerseySizeFilter = $filters['jersey_size'];
            $matchSizes = [strtoupper($jerseySizeFilter)];
            if (in_array(strtoupper($jerseySizeFilter), ['2XL', 'XXL'])) {
                $matchSizes = ['2XL', 'XXL'];
            } elseif (in_array(strtoupper($jerseySizeFilter), ['3XL', 'XXXL'])) {
                $matchSizes = ['3XL', 'XXXL'];
            }
            $participantsQuery->whereNotNull('participants.jersey_size')
                ->whereIn(\DB::raw('UPPER(TRIM(participants.jersey_size))'), $matchSizes);
        }

        if (! empty($filters['age_group'])) {
            $participantsQuery->filterAgeGroup($filters['age_group'], $eventModel->start_at, 'participants.date_of_birth');
        }

        if ($filters['min_age'] !== null) {
            $minAge = (int) $filters['min_age'];
            $eventDate = $eventModel->start_at ?: now();
            $participantsQuery->whereDate('participants.date_of_birth', '<=', $eventDate->copy()->subYears($minAge));
        }

        if ($filters['max_age'] !== null) {
            $maxAge = (int) $filters['max_age'];
            $eventDate = $eventModel->start_at ?: now();
            $participantsQuery->whereDate('participants.date_of_birth', '>', $eventDate->copy()->subYears($maxAge + 1));
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $participantsQuery->where(function ($qq) use ($search) {
                $qq->where('participants.name', 'like', "%{$search}%")
                    ->orWhere('participants.email', 'like', "%{$search}%")
                    ->orWhere('participants.phone', 'like', "%{$search}%")
                    ->orWhere('participants.bib_number', 'like', "%{$search}%")
                    ->orWhere('participants.id_card', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['start_date'])) {
            $participantsQuery->whereDate('participants.created_at', '>=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $participantsQuery->whereDate('participants.created_at', '<=', $filters['end_date']);
        }

        if (! empty($filters['payment_status']) && $filters['payment_status'] !== 'all') {
            $participantsQuery->where('transactions.payment_status', $filters['payment_status']);
        }

        $participants = $participantsQuery
            ->orderByDesc('participants.created_at')
            ->paginate($filters['per_page'])
            ->withQueryString();

        $participants->getCollection()->each(function ($p) use ($eventModel) {
            $p->setAttribute('age_group', $p->getAgeGroup($eventModel->start_at));
            $p->setAttribute('category_name', $p->category ? $p->category->name : '-');
            $p->setAttribute('pic_name', $p->transaction->pic_data['name'] ?? ($p->transaction->user->name ?? '-'));
            $p->setAttribute('pic_phone', $p->transaction->pic_data['phone'] ?? ($p->transaction->user->phone ?? '-'));
            $p->setAttribute('pic_email', $p->transaction->pic_data['email'] ?? ($p->transaction->user->email ?? '-'));
            $p->setAttribute('transaction_date', $p->transaction_created_at ? \Carbon\Carbon::parse($p->transaction_created_at)->format('d M Y H:i') : '-');
            $p->setAttribute('payment_method', $p->payment_gateway ?? '-');
            $p->setAttribute('photo_url', $p->photo ? asset('storage/' . $p->photo) : null);
        });

        $couponReport = null;
        if (! empty($filters['coupon_id']) && $filters['coupon_id'] !== 'without') {
            $couponReportQuery = \App\Models\Participant::query()
                ->join('transactions', 'transactions.id', '=', 'participants.transaction_id')
                ->where('transactions.event_id', $eventModel->id)
                ->whereIn('transactions.payment_status', ['paid', 'settlement', 'capture', 'cod']);

            $couponFilter = $filters['coupon_id'];
            if ($couponFilter === 'with') {
                $couponReportQuery->whereNotNull('transactions.coupon_id');
            } else {
                $couponReportQuery->where('transactions.coupon_id', $couponFilter);
            }

            if (! empty($filters['category_id'])) {
                $couponReportQuery->where('participants.race_category_id', $filters['category_id']);
            }
            if (isset($filters['is_picked_up']) && $filters['is_picked_up'] !== '') {
                $couponReportQuery->where('participants.is_picked_up', $filters['is_picked_up'] == '1');
            }
            if (! empty($filters['jersey_size'])) {
                $jerseySizeFilter = $filters['jersey_size'];
                $matchSizes = [strtoupper($jerseySizeFilter)];
                if (in_array(strtoupper($jerseySizeFilter), ['2XL', 'XXL'])) {
                    $matchSizes = ['2XL', 'XXL'];
                } elseif (in_array(strtoupper($jerseySizeFilter), ['3XL', 'XXXL'])) {
                    $matchSizes = ['3XL', 'XXXL'];
                }
                $couponReportQuery->whereNotNull('participants.jersey_size')
                    ->whereIn(\DB::raw('UPPER(TRIM(participants.jersey_size))'), $matchSizes);
            }
            if (! empty($filters['gender'])) {
                $couponReportQuery->where('participants.gender', $filters['gender']);
            }
            if (! empty($filters['search'])) {
                $search = $filters['search'];
                $couponReportQuery->where(function ($qq) use ($search) {
                    $qq->where('participants.name', 'like', "%{$search}%")
                        ->orWhere('participants.email', 'like', "%{$search}%")
                        ->orWhere('participants.phone', 'like', "%{$search}%")
                        ->orWhere('participants.bib_number', 'like', "%{$search}%")
                        ->orWhere('participants.id_card', 'like', "%{$search}%");
                });
            }

            $couponParticipants = $couponReportQuery
                ->select([
                    'participants.id',
                    'participants.name',
                    'participants.bib_number',
                    'participants.jersey_size',
                    'participants.is_picked_up',
                ])
                ->orderBy('participants.name', 'asc')
                ->get();

            $jerseyCounts = [];
            foreach ($couponParticipants as $cp) {
                $size = strtoupper(trim((string) $cp->jersey_size));
                if ($size === '') {
                    $size = 'NO SIZE';
                }
                if ($size === 'XXL') {
                    $size = '2XL';
                } elseif ($size === 'XXXL') {
                    $size = '3XL';
                }
                $jerseyCounts[$size] = ($jerseyCounts[$size] ?? 0) + 1;
            }

            $standardOrder = ['XXS', 'XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL', 'NO SIZE'];
            uksort($jerseyCounts, function ($a, $b) use ($standardOrder) {
                $posA = array_search($a, $standardOrder);
                $posB = array_search($b, $standardOrder);
                $posA = $posA === false ? 999 : $posA;
                $posB = $posB === false ? 999 : $posB;
                return $posA <=> $posB;
            });

            $couponReport = [
                'jersey_totals' => $jerseyCounts,
                'participants' => $couponParticipants->map(function ($cp) {
                    $bib = $cp->bib_number;
                    if ($bib && strpos($bib, '-') !== false) {
                        $parts = explode('-', $bib);
                        $bib = end($parts);
                    }
                    return [
                        'id' => $cp->id,
                        'name' => $cp->name,
                        'bib' => $bib ?: '-',
                        'jersey_size' => $cp->jersey_size ?: '-',
                        'is_picked_up' => (bool) $cp->is_picked_up,
                    ];
                })->toArray(),
            ];
        }

        $noIndexHeader = 'noindex, nofollow, noarchive';

        $responseFilters = [
            'payment_status' => $filters['payment_status'],
            'is_picked_up' => $filters['is_picked_up'],
            'gender' => $filters['gender'] ?: null,
            'coupon_id' => $filters['coupon_id'] ?: null,
            'addon' => $filters['addon'] ?: null,
            'jersey_size' => $filters['jersey_size'] ?: null,
            'age_group' => $filters['age_group'] ?: null,
            'min_age' => $filters['min_age'],
            'max_age' => $filters['max_age'],
            'start_date' => $filters['start_date'] ?: null,
            'end_date' => $filters['end_date'] ?: null,
            'category_id' => $filters['category_id'],
            'search' => $filters['search'] ?: null,
            'per_page' => $filters['per_page'],
            'sales_group' => $filters['sales_group'],
            'sales_start_date' => $filters['sales_start_date'] ?: null,
            'sales_end_date' => $filters['sales_end_date'] ?: null,
        ];

        if ($participantsOnly) {
            return response()
                ->json([
                    'participants_only' => true,
                    'event' => [
                        'id' => $eventModel->id,
                        'name' => $eventModel->name,
                        'slug' => $eventModel->slug,
                    ],
                    'participants' => $participants,
                    'coupon_report' => $couponReport,
                    'filters' => $responseFilters,
                ])
                ->header('X-Robots-Tag', $noIndexHeader);
        }

        // Summary stats & sales chart depend only on date/sales filters — share one Redis cache across all staff desks
        $summaryFilterKey = [
            'start_date' => $filters['start_date'] ?: null,
            'end_date' => $filters['end_date'] ?: null,
            'sales_group' => $filters['sales_group'],
            'sales_start_date' => $filters['sales_start_date'] ?: null,
            'sales_end_date' => $filters['sales_end_date'] ?: null,
        ];
        $summaryVer = (int) Cache::get('public_event_report_ver_'.$eventModel->id, 1);
        $summaryCacheKey = 'public_event_report_summary_'.$eventModel->id.'_v'.$summaryVer.'_'.md5(json_encode($summaryFilterKey));

        if ($forceRefresh) {
            Cache::forget($summaryCacheKey);
        }

        $summary = Cache::remember($summaryCacheKey, 60, function () use ($eventModel, $filters, $reportService, $forceRefresh) {
            $reportFilters = [
                'start_date' => $filters['start_date'] ?: null,
                'end_date' => $filters['end_date'] ?: null,
            ];
            if ($forceRefresh) {
                Cache::forget('event_report_'.$eventModel->id.'_'.md5(json_encode($reportFilters)));
            }
            $report = $reportService->getEventReport($eventModel, $reportFilters);

            $couponUsageQuery = Transaction::query()
                ->join('coupons', 'coupons.id', '=', 'transactions.coupon_id')
                ->where('transactions.event_id', $eventModel->id)
                ->whereNotNull('transactions.coupon_id')
                ->whereIn('transactions.payment_status', ['paid', 'settlement', 'capture', 'pending'])
                ->select([
                    'coupons.code',
                    DB::raw('count(*) as total_transactions'),
                    DB::raw('sum(transactions.discount_amount) as total_discount'),
                ])
                ->groupBy('coupons.code')
                ->orderByDesc('total_transactions');

            if (! empty($filters['start_date'])) {
                $couponUsageQuery->whereDate('transactions.created_at', '>=', $filters['start_date']);
            }

            if (! empty($filters['end_date'])) {
                $couponUsageQuery->whereDate('transactions.created_at', '<=', $filters['end_date']);
            }

            return [
                'report' => $report,
                'coupon_usage' => $couponUsageQuery->get(),
                'sales' => $this->buildSalesSeries($eventModel->id, $filters),
                'rpc_summary' => $this->buildRpcSummary($eventModel, $reportFilters, $report['jersey_stock_quotas'] ?? []),
            ];
        });

        if ($request->expectsJson()) {
            return response()
                ->json([
                    'participants_only' => false,
                    'event' => [
                        'id' => $eventModel->id,
                        'name' => $eventModel->name,
                        'slug' => $eventModel->slug,
                    ],
                    'report' => $summary['report'],
                    'rpc_summary' => $summary['rpc_summary'] ?? null,
                    'coupon_usage' => $summary['coupon_usage'],
                    'participants' => $participants,
                    'sales' => $summary['sales'],
                    'coupon_report' => $couponReport,
                    'filters' => $responseFilters,
                ])
                ->header('X-Robots-Tag', $noIndexHeader);
        }

        $coupons = \App\Models\Coupon::where('event_id', $eventModel->id)
            ->where('is_active', true)
            ->orderBy('code')
            ->get();

        return response()
            ->view('reports.event', [
                'event' => $eventModel,
                'report' => $summary['report'],
                'rpcSummary' => $summary['rpc_summary'] ?? null,
                'couponUsage' => $summary['coupon_usage'],
                'participants' => $participants,
                'sales' => $summary['sales'],
                'filters' => $filters,
                'coupons' => $coupons,
                'couponReport' => $couponReport,
            ])
            ->header('X-Robots-Tag', $noIndexHeader);
    }

    public function updateParticipant(Request $request, $event, $participantId)
    {
        // Check session access
        if (! $this->hasValidReportSession($event)) {
            abort(403, 'Unauthorized action.');
        }

        $eventModel = $this->resolveReportEventModel($event);
        if (! $eventModel) {
            abort(404, 'Event tidak ditemukan.');
        }

        $participant = Participant::whereHas('transaction', function ($q) use ($eventModel) {
            $q->where('event_id', $eventModel->id);
        })->findOrFail($participantId);

        $validated = $request->validate([
            'isApproved' => ['required', 'boolean'],
            'target_time' => ['nullable', 'string', 'max:50'],
            'photo' => ['nullable', 'image', 'max:5120'], // Max 5MB
        ]);

        $participant->isApproved = (bool) $validated['isApproved'];
        
        if ($request->has('target_time')) {
            $participant->target_time = $validated['target_time'];
        }

        if ($request->hasFile('photo')) {
            if ($participant->photo && Storage::disk('public')->exists($participant->photo)) {
                Storage::disk('public')->delete($participant->photo);
            }
            $path = $request->file('photo')->store('participants', 'public');
            $participant->photo = $path;
        }

        $participant->save();
        $this->bustReportSummaryCache((int) $eventModel->id);
        $this->bustOfflineSnapshotCache((int) $eventModel->id);

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => 'Peserta berhasil diperbarui.']);
        }
        
        return back()->with('success', 'Peserta berhasil diperbarui.');
    }

    public function updateParticipantPodium(Request $request, $event, $participantId, \App\Services\EventCertificateService $service)
    {
        if (! $this->hasValidReportSession($event)) {
            abort(403, 'Unauthorized action.');
        }

        $eventModel = $this->resolveReportEventModel($event);
        if (! $eventModel) {
            abort(404, 'Event tidak ditemukan.');
        }

        $participant = Participant::with('category')
            ->whereHas('transaction', fn ($q) => $q->where('event_id', $eventModel->id))
            ->findOrFail($participantId);

        $validated = $request->validate([
            'podium_position' => ['nullable', 'integer', 'min:1', 'max:10'],
            'podium_group' => ['nullable', 'string', 'max:60'],
            'podium_label' => ['nullable', 'string', 'max:120'],
            'result_time' => ['nullable', 'string', 'max:20'],
            'force_replace' => ['nullable', 'boolean'],
        ]);

        $verifier = trim((string) ($request->user()?->name ?: $request->input('verifier_name', 'Panitia Report')));
        $result = $service->savePodiumVerification($eventModel, $participant, $validated, $verifier);
        $this->bustReportSummaryCache((int) $eventModel->id);
        $this->bustOfflineSnapshotCache((int) $eventModel->id);

        if (! $result['ok']) {
            return response()->json([
                'success' => false,
                'conflict' => (bool) ($result['conflict'] ?? false),
                'message' => $result['message'],
            ], ! empty($result['conflict']) ? 409 : 422);
        }

        return response()->json([
            'success' => true,
            'message' => $result['message'],
            'participant' => $result['participant'] ?? null,
        ]);
    }

    public function togglePodiumVisibility(Request $request, $event, \App\Services\EventCertificateService $service)
    {
        if (! $this->hasValidReportSession($event)) {
            abort(403, 'Unauthorized action.');
        }

        $eventModel = $this->resolveReportEventModel($event);
        if (! $eventModel) {
            abort(404, 'Event tidak ditemukan.');
        }

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $service->setPodiumVisibility($eventModel, (bool) $validated['enabled']);
        $this->bustReportSummaryCache((int) $eventModel->id);

        return response()->json([
            'success' => true,
            'enabled' => (bool) $validated['enabled'],
            'message' => $validated['enabled']
                ? 'Section Podium & E-Certificate ditampilkan di halaman event.'
                : 'Section Podium & E-Certificate disembunyikan dari halaman event.',
        ]);
    }

    private function buildSalesSeries(int $eventId, array $filters): array
    {
        $group = ($filters['sales_group'] ?? 'day') === 'month' ? 'month' : 'day';
        $start = (string) ($filters['sales_start_date'] ?? '');
        $end = (string) ($filters['sales_end_date'] ?? '');

        $startCarbon = $start ? \Carbon\Carbon::parse($start)->startOfDay() : now()->subDays(29)->startOfDay();
        $endCarbon = $end ? \Carbon\Carbon::parse($end)->endOfDay() : now()->endOfDay();
        if ($endCarbon->lt($startCarbon)) {
            [$startCarbon, $endCarbon] = [$endCarbon->startOfDay(), $startCarbon->endOfDay()];
        }

        $paidStatuses = ['paid', 'settlement', 'capture'];
        $pendingStatuses = ['pending'];

        $bucketExpr = $group === 'month'
            ? DB::raw("DATE_FORMAT(participants.created_at, '%Y-%m') as bucket")
            : DB::raw('DATE(participants.created_at) as bucket');

        $rows = Participant::query()
            ->join('transactions', 'transactions.id', '=', 'participants.transaction_id')
            ->where('transactions.event_id', $eventId)
            ->whereBetween('participants.created_at', [$startCarbon, $endCarbon])
            ->select([
                $bucketExpr,
                DB::raw('SUM(CASE WHEN transactions.payment_status IN ("'.implode('","', $paidStatuses).'") THEN 1 ELSE 0 END) as paid_slots'),
                DB::raw('SUM(CASE WHEN transactions.payment_status IN ("'.implode('","', $pendingStatuses).'") THEN 1 ELSE 0 END) as pending_slots'),
                DB::raw('COUNT(*) as total_slots'),
            ])
            ->groupBy('bucket')
            ->orderBy('bucket')
            ->get();

        $map = [];
        foreach ($rows as $r) {
            $key = (string) ($r->bucket ?? '');
            if ($key === '') {
                continue;
            }
            $map[$key] = [
                'paid' => (int) ($r->paid_slots ?? 0),
                'pending' => (int) ($r->pending_slots ?? 0),
                'total' => (int) ($r->total_slots ?? 0),
            ];
        }

        $labels = [];
        if ($group === 'month') {
            $cursor = $startCarbon->copy()->startOfMonth();
            $last = $endCarbon->copy()->startOfMonth();
            while ($cursor->lte($last)) {
                $labels[] = $cursor->format('Y-m');
                $cursor->addMonthNoOverflow();
            }
        } else {
            $cursor = $startCarbon->copy()->startOfDay();
            $last = $endCarbon->copy()->startOfDay();
            while ($cursor->lte($last)) {
                $labels[] = $cursor->toDateString();
                $cursor->addDay();
            }
        }

        $paid = [];
        $pending = [];
        $total = [];
        $cumulativePaid = [];

        $sumPaid = 0;
        $sumPending = 0;
        $runningPaid = 0;

        foreach ($labels as $label) {
            $v = $map[$label] ?? ['paid' => 0, 'pending' => 0, 'total' => 0];
            $paid[] = (int) $v['paid'];
            $pending[] = (int) $v['pending'];
            $total[] = (int) $v['total'];

            $sumPaid += (int) $v['paid'];
            $sumPending += (int) $v['pending'];
            $runningPaid += (int) $v['paid'];
            $cumulativePaid[] = $runningPaid;
        }

        return [
            'group' => $group,
            'start_date' => $startCarbon->toDateString(),
            'end_date' => $endCarbon->toDateString(),
            'labels' => $labels,
            'series' => [
                'paid' => $paid,
                'pending' => $pending,
                'total' => $total,
                'cumulative_paid' => $cumulativePaid,
            ],
            'totals' => [
                'paid' => $sumPaid,
                'pending' => $sumPending,
                'total' => $sumPaid + $sumPending,
            ],
        ];
    }

    public function exportParticipants(Request $request, $event)
    {
        if (! $this->hasValidReportSession($event)) {
            abort(403, 'Unauthorized action.');
        }

        $eventModel = $this->resolveReportEventModel($event);
        if (! $eventModel) {
            abort(404, 'Event tidak ditemukan.');
        }

        $query = Participant::whereHas('transaction', function ($q) use ($eventModel) {
            $q->where('event_id', $eventModel->id);
        })
        ->with(['transaction.coupon', 'transaction.participants', 'category']);

        $this->applyParticipantFilters($query, $request, $eventModel);

        $filename = 'participants_'.$eventModel->slug.'_'.date('Y-m-d').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $queryForStream = clone $query;

        $callback = function () use ($queryForStream) {
            $file = fopen('php://output', 'w');

            // BOM for Excel UTF-8 support
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header
            fputcsv($file, \App\Services\GoogleSheetsParticipantExporter::OUTPUT_COLUMNS);

            // Data
            $rowNumber = 0;
            $queryForStream->join('transactions', 'participants.transaction_id', '=', 'transactions.id')
                ->leftJoin('coupons', 'transactions.coupon_id', '=', 'coupons.id')
                ->select('participants.*')
                ->orderBy('coupons.code', 'asc')
                ->orderBy('participants.created_at', 'asc')
                ->chunk(1000, function ($participants) use ($file, &$rowNumber) {
                foreach ($participants as $participant) {
                    $rowNumber++;

                    $priceType = $participant->price_type ?? 'regular';
                    $ticketPrice = 0;
                    if ($participant->category) {
                        if ($priceType === 'early' && isset($participant->category->price_early) && $participant->category->price_early > 0) {
                            $ticketPrice = (float) $participant->category->price_early;
                        } elseif ($priceType === 'late' && isset($participant->category->price_late) && $participant->category->price_late > 0) {
                            $ticketPrice = (float) $participant->category->price_late;
                        } else {
                            $ticketPrice = (float) ($participant->category->price_regular ?? 0);
                        }
                    }

                    $txParticipantsCount = $participant->transaction && $participant->transaction->participants ? $participant->transaction->participants->count() : 1;
                    $txParticipantsCount = max(1, $txParticipantsCount);

                    $couponDiscount = $participant->transaction ? ((float) $participant->transaction->discount_amount / $txParticipantsCount) : 0.0;
                    $platformFee = $participant->transaction ? ((float) $participant->transaction->admin_fee / $txParticipantsCount) : 0.0;

                    $rawGateway = $participant->transaction->payment_gateway ?? '-';
                    $inputMethodName = match($rawGateway) {
                        'manual' => 'Manual',
                        'manual_csv' => 'Manual CSV',
                        'midtrans' => 'Midtrans',
                        'moota' => 'Moota',
                        'cod' => 'COD',
                        'community_import' => 'Community Import',
                        '-' => '-',
                        default => ucfirst($rawGateway),
                    };

                    fputcsv($file, [
                        $rowNumber,
                        $participant->name,
                        $participant->bib_name ?? '-',
                        ucfirst($participant->gender ?? '-'),
                        $participant->date_of_birth ? $participant->date_of_birth->format('Y-m-d') : '-',
                        $participant->email,
                        $participant->phone,
                        $participant->id_card,
                        $participant->address ?? '-',
                        $participant->category ? $participant->category->name : '-',
                        $participant->bib_number ?? '-',
                        $participant->jersey_size ?? '-',
                        $participant->blood_type ?? '-',
                        $participant->medical_history ?? '-',
                        (! empty($participant->addons) && is_array($participant->addons)) ? collect($participant->addons)->pluck('name')->filter()->implode(', ') : '-',
                        $participant->target_time ?? '-',
                        $participant->transaction && $participant->transaction->coupon ? $participant->transaction->coupon->code : '-',
                        $couponDiscount,
                        $ticketPrice,
                        $platformFee,
                        $participant->emergency_contact_name ?? '-',
                        $participant->emergency_contact_number ?? '-',
                        $participant->emergency_contact_relation ?? '-',
                        ucfirst($participant->transaction->payment_status ?? 'pending'),
                        $inputMethodName,
                        $participant->is_picked_up ? 'Sudah Diambil' : 'Belum Diambil',
                        $participant->created_at ? $participant->created_at->format('Y-m-d H:i:s') : '-',
                        $participant->picked_up_at ? $participant->picked_up_at->format('Y-m-d H:i:s') : '-',
                        $participant->picked_up_by ?? '-',
                    ]);
                }
            });

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportParticipantsXlsx(Request $request, $event)
    {
        if (! $this->hasValidReportSession($event)) {
            abort(403, 'Unauthorized action.');
        }

        $eventModel = $this->resolveReportEventModel($event);
        if (! $eventModel) {
            abort(404, 'Event tidak ditemukan.');
        }

        $query = Participant::whereHas('transaction', function ($q) use ($eventModel) {
            $q->where('event_id', $eventModel->id);
        })
        ->with(['transaction.coupon', 'transaction.participants', 'category']);

        $this->applyParticipantFilters($query, $request, $eventModel);

        $filename = 'participants_'.$eventModel->slug.'_'.date('Y-m-d').'.xlsx';

        $queryForStream = clone $query;

        return response()->streamDownload(function () use ($queryForStream) {
            $writer = new \OpenSpout\Writer\XLSX\Writer;
            $writer->openToFile('php://output');

            $writer->addRow(\OpenSpout\Common\Entity\Row::fromValues(\App\Services\GoogleSheetsParticipantExporter::OUTPUT_COLUMNS));

            $rowNumber = 0;
            $queryForStream->join('transactions', 'participants.transaction_id', '=', 'transactions.id')
                ->leftJoin('coupons', 'transactions.coupon_id', '=', 'coupons.id')
                ->select('participants.*')
                ->orderBy('coupons.code', 'asc')
                ->orderBy('participants.created_at', 'asc')
                ->chunk(1000, function ($participants) use (&$rowNumber, $writer) {
                $rows = [];
                foreach ($participants as $participant) {
                    $rowNumber++;

                    $priceType = $participant->price_type ?? 'regular';
                    $ticketPrice = 0;
                    if ($participant->category) {
                        if ($priceType === 'early' && isset($participant->category->price_early) && $participant->category->price_early > 0) {
                            $ticketPrice = (float) $participant->category->price_early;
                        } elseif ($priceType === 'late' && isset($participant->category->price_late) && $participant->category->price_late > 0) {
                            $ticketPrice = (float) $participant->category->price_late;
                        } else {
                            $ticketPrice = (float) ($participant->category->price_regular ?? 0);
                        }
                    }

                    $txParticipantsCount = $participant->transaction && $participant->transaction->participants ? $participant->transaction->participants->count() : 1;
                    $txParticipantsCount = max(1, $txParticipantsCount);

                    $couponDiscount = $participant->transaction ? ((float) $participant->transaction->discount_amount / $txParticipantsCount) : 0.0;
                    $platformFee = $participant->transaction ? ((float) $participant->transaction->admin_fee / $txParticipantsCount) : 0.0;

                    $rawGateway = $participant->transaction->payment_gateway ?? '-';
                    $inputMethodName = match($rawGateway) {
                        'manual' => 'Manual',
                        'manual_csv' => 'Manual CSV',
                        'midtrans' => 'Midtrans',
                        'moota' => 'Moota',
                        'cod' => 'COD',
                        'community_import' => 'Community Import',
                        '-' => '-',
                        default => ucfirst($rawGateway),
                    };

                    $rows[] = \OpenSpout\Common\Entity\Row::fromValues([
                        $rowNumber,
                        $participant->name,
                        $participant->bib_name ?? '-',
                        ucfirst($participant->gender ?? '-'),
                        $participant->date_of_birth ? $participant->date_of_birth->format('Y-m-d') : '-',
                        $participant->email,
                        $participant->phone,
                        $participant->id_card,
                        $participant->address ?? '-',
                        $participant->category ? $participant->category->name : '-',
                        $participant->bib_number ?? '-',
                        $participant->jersey_size ?? '-',
                        $participant->blood_type ?? '-',
                        $participant->medical_history ?? '-',
                        (! empty($participant->addons) && is_array($participant->addons)) ? collect($participant->addons)->pluck('name')->filter()->implode(', ') : '-',
                        $participant->target_time ?? '-',
                        $participant->transaction && $participant->transaction->coupon ? $participant->transaction->coupon->code : '-',
                        $couponDiscount,
                        $ticketPrice,
                        $platformFee,
                        $participant->emergency_contact_name ?? '-',
                        $participant->emergency_contact_number ?? '-',
                        $participant->emergency_contact_relation ?? '-',
                        ucfirst($participant->transaction->payment_status ?? 'pending'),
                        $inputMethodName,
                        $participant->is_picked_up ? 'Sudah Diambil' : 'Belum Diambil',
                        $participant->created_at ? $participant->created_at->format('Y-m-d H:i:s') : '-',
                        $participant->picked_up_at ? $participant->picked_up_at->format('Y-m-d H:i:s') : '-',
                        $participant->picked_up_by ?? '-',
                    ]);
                }
                if ($rows) {
                    $writer->addRows($rows);
                }
            });

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function updateParticipantStatus(Request $request, $event, Participant $participant)
    {
        if (! $this->validateReportAccess($request, $event)) {
            abort(403, 'Unauthorized action.');
        }

        $eventModel = $this->resolveReportEventModel($event);
        if (! $eventModel) {
            abort(404, 'Event tidak ditemukan.');
        }

        // Verify participant belongs to this event
        $participantEventId = (int) ($participant?->transaction?->event_id ?? 0);
        if ($participantEventId !== (int) $eventModel->id) {
            abort(403, 'Unauthorized');
        }

        $validated = $request->validate([
            'is_picked_up' => 'nullable|boolean',
            'picked_up_by' => 'nullable|string|max:255',
            'payment_status' => 'nullable|string|in:paid,pending,failed,expired,cancelled,cod',
        ]);

        $statusMessage = 'Status berhasil diperbarui';
        if ($request->filled('payment_status')) {
            $newPaymentStatus = (string) $validated['payment_status'];
            $transaction = $participant->transaction;
            if ($transaction) {
                $wasPaid = ($transaction->payment_status ?? null) === 'paid';
                $transaction->update([
                    'payment_status' => $newPaymentStatus,
                    'paid_at' => $newPaymentStatus === 'paid' ? ($transaction->paid_at ?? now()) : null,
                ]);

                if ($newPaymentStatus === 'paid') {
                    $transaction->participants()->update([
                        'isApproved' => 1,
                        'status' => 'confirmed',
                    ]);
                    if (! $wasPaid) {
                        \App\Jobs\ProcessPaidEventTransaction::dispatchAfterResponse($transaction);
                        $statusMessage = 'Status diubah menjadi Paid & e-Ticket dikirim ke peserta.';
                    }
                } elseif (in_array($newPaymentStatus, ['failed', 'expired', 'cancelled'], true)) {
                    $transaction->participants()->update([
                        'isApproved' => 0,
                        'status' => 'cancelled',
                    ]);
                } elseif ($newPaymentStatus === 'cod' && empty($participant->bib_number)) {
                    if (method_exists($participant, 'assignBibNumber')) {
                        $participant->assignBibNumber();
                    }
                }
            }
        }

        $wasPickedUp = (bool) $participant->is_picked_up;
        $previousPickedUpBy = $participant->picked_up_by;
        $isPickedUp = isset($validated['is_picked_up']) ? (bool) $validated['is_picked_up'] : $wasPickedUp;

        if ($isPickedUp && ! $wasPickedUp) {
            $paymentStatus = (string) ($participant->transaction->fresh()->payment_status ?? '');
            if (! in_array($paymentStatus, ['paid', 'cod'], true)) {
                $message = 'Tidak bisa pickup: status pembayaran belum paid/cod.';
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json([
                        'success' => false,
                        'message' => $message,
                    ], 422);
                }
                return back()->with('error', $message);
            }
        }

        if (isset($validated['is_picked_up'])) {
            $conflictPayload = DB::transaction(function () use ($participant, $isPickedUp, $validated) {
                $locked = Participant::whereKey($participant->id)->lockForUpdate()->first();
                if (! $locked) {
                    return null;
                }

                // Prevent double-pickup when two staff desks click "Not Picked" on the same participant
                if ($isPickedUp && (bool) $locked->is_picked_up) {
                    $pickedAtStr = $locked->picked_up_at ? $locked->picked_up_at->format('d/m/Y H:i') : '-';
                    $originalStaff = $locked->picked_up_by ?: 'Staff';
                    return [
                        'success' => false,
                        'already_picked_up' => true,
                        'message' => "SUDAH DIAMBIL: {$locked->name} sudah diambil pada {$pickedAtStr} oleh {$originalStaff}.",
                        'participant' => [
                            'id' => $locked->id,
                            'name' => $locked->name,
                            'bib_number' => $locked->bib_number ?: '-',
                            'is_picked_up' => true,
                            'picked_up_at' => $locked->picked_up_at ? $locked->picked_up_at->format('Y-m-d H:i:s') : null,
                            'picked_up_by' => $originalStaff,
                        ],
                    ];
                }

                if ((bool) $locked->is_picked_up !== $isPickedUp) {
                    $locked->update([
                        'is_picked_up' => $isPickedUp,
                        'picked_up_at' => $isPickedUp ? now() : null,
                        'picked_up_by' => $isPickedUp ? (($validated['picked_up_by'] ?? null) ?: 'Public Report') : null,
                    ]);
                }

                return null;
            });

            if ($conflictPayload !== null) {
                if ($request->ajax() || $request->wantsJson()) {
                    return response()->json($conflictPayload, 409);
                }
                return back()->with('error', $conflictPayload['message']);
            }
        }

        if ($request->filled('payment_status') || (isset($validated['is_picked_up']) && $wasPickedUp !== $isPickedUp)) {
            $this->bustReportSummaryCache((int) $eventModel->id);
        }
        $this->bustOfflineSnapshotCache((int) $eventModel->id);

        $participant->refresh();
        $participant->load(['transaction', 'category:id,name,quota']);
        $displayBib = $this->formatPrintedBib($eventModel, $participant);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $statusMessage,
                'pickup_changed' => $wasPickedUp !== (bool) $participant->is_picked_up,
                'participant' => [
                    'id' => $participant->id,
                    'name' => $participant->name,
                    'bib_number' => $displayBib,
                    'display_bib_number' => $displayBib,
                    'raw_bib_number' => $participant->bib_number ?: '-',
                    'category_name' => $participant->category?->name ?? '-',
                    'jersey_size' => $participant->jersey_size,
                    'is_picked_up' => (bool) $participant->is_picked_up,
                    'picked_up_at' => $participant->picked_up_at ? $participant->picked_up_at->format('Y-m-d H:i:s') : null,
                    'picked_up_by' => $participant->picked_up_by,
                    'previous_picked_up_by' => $previousPickedUpBy,
                    'payment_status' => $participant->transaction->payment_status ?? 'pending',
                    'age_group' => $participant->getAgeGroup($eventModel->start_at),
                    'addons' => $participant->addons ?? [],
                ],
            ]);
        }

        return back()->with('success', 'Status pengambilan berhasil diperbarui');
    }

    public function scanQr(Request $request, $event)
    {
        if (! $this->validateReportAccess($request, $event)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi scanner kedaluwarsa atau signature tidak valid. Silakan muat ulang halaman laporan.',
            ], 403);
        }

        $eventModel = Event::query()
            ->where(function($q) use ($event) {
                if (is_numeric($event)) {
                    $q->where('id', (int) $event);
                } else {
                    $q->where('slug', $event);
                }
            })
            ->first();

        if (! $eventModel) {
            return response()->json(['success' => false, 'message' => 'Event tidak ditemukan.'], 404);
        }

        $rawCode = trim((string) $request->input('code', ''));
        if ($rawCode === '') {
            return response()->json(['success' => false, 'message' => 'Kode QR kosong.'], 422);
        }

        // Normalize if scanned QR is a BIB Check URL (e.g. https://.../event/slug/bib/25338 or ?bib=25338)
        $code = $rawCode;
        if (filter_var($rawCode, FILTER_VALIDATE_URL)) {
            $parsedUrl = parse_url($rawCode);
            if (! empty($parsedUrl['query'])) {
                parse_str($parsedUrl['query'], $qParams);
                if (! empty($qParams['bib']) && is_string($qParams['bib'])) {
                    $code = trim($qParams['bib']);
                }
            }
            if ($code === $rawCode && ! empty($parsedUrl['path'])) {
                $segs = array_values(array_filter(explode('/', $parsedUrl['path'])));
                $lastSeg = end($segs);
                if (is_string($lastSeg) && $lastSeg !== '' && $lastSeg !== 'bib-check') {
                    $code = urldecode(trim($lastSeg));
                }
            }
        }

        // Resolve matching participant ID outside transaction via lightweight indexed JOIN
        // so the InnoDB row lock only ever touches 1 primary key row.
        $lookupQuery = Participant::query()
            ->join('transactions', 'transactions.id', '=', 'participants.transaction_id')
            ->where('transactions.event_id', $eventModel->id);

        if (preg_match('/ticket-(\d+)(?:-(\d+))?/i', $code, $matches)) {
            $lookupQuery->where('participants.id', (int) $matches[1]);
        } elseif (preg_match('/bib[:\s-]?([a-z0-9\-]+)/i', $code, $matches)) {
            $lookupQuery->where('participants.bib_number', trim($matches[1]));
        } elseif (is_numeric($code) && (int) $code > 0) {
            $numericVal = (int) $code;
            $lookupQuery
                ->where(function ($q) use ($numericVal, $code) {
                    $q->where('participants.id', $numericVal)
                        ->orWhere('participants.bib_number', $code);
                })
                ->orderByRaw('CASE WHEN participants.id = ? THEN 0 ELSE 1 END', [$numericVal]);
        } else {
            $lookupQuery->where(function ($q) use ($code) {
                $q->where('participants.bib_number', $code)
                    ->orWhere('participants.phone', $code)
                    ->orWhere('participants.id_card', $code)
                    ->orWhere('participants.email', $code)
                    ->orWhere('participants.name', 'like', "%{$code}%");
            });
        }

        $matchedParticipantId = $lookupQuery->value('participants.id');

        // Fallback: match printed/formatted BIB (e.g. "25338" matching "POLKESMASI-2026-0338" via Print BIB prefix/take_last)
        if (! $matchedParticipantId) {
            [$takeLast, $prefix] = $this->getBibPrintConfig($eventModel);
            if ($prefix !== '' || $takeLast !== '') {
                $suffixQuery = $code;
                if ($prefix !== '' && str_starts_with(mb_strtolower($suffixQuery), mb_strtolower($prefix))) {
                    $suffixQuery = substr($suffixQuery, strlen($prefix));
                }
                if ($suffixQuery !== '') {
                    $escaped = addcslashes($suffixQuery, '%_\\');
                    $candidates = Participant::query()
                        ->with(['category:id,name,quota'])
                        ->join('transactions', 'transactions.id', '=', 'participants.transaction_id')
                        ->where('transactions.event_id', $eventModel->id)
                        ->where('participants.bib_number', 'like', '%' . $escaped)
                        ->select('participants.id', 'participants.bib_number', 'participants.race_category_id')
                        ->limit(25)
                        ->get();

                    foreach ($candidates as $cand) {
                        $formatted = $this->formatPrintedBib($eventModel, $cand);
                        if (mb_strtolower($formatted) === mb_strtolower($code)) {
                            $matchedParticipantId = (int) $cand->id;
                            break;
                        }
                    }
                }
            }
        }

        if (! $matchedParticipantId) {
            return response()->json([
                'success' => false,
                'message' => "Peserta dengan kode/BIB/identitas '{$code}' tidak ditemukan pada event ini.",
            ], 404);
        }

        $scanResult = DB::transaction(function () use ($eventModel, $matchedParticipantId, $code, $request) {
            $participant = Participant::query()
                ->with(['transaction', 'category:id,name,quota'])
                ->whereKey($matchedParticipantId)
                ->lockForUpdate()
                ->first();

            if (! $participant || (int) ($participant->transaction?->event_id ?? 0) !== (int) $eventModel->id) {
                return ['status' => 404, 'payload' => [
                    'success' => false,
                    'message' => "Peserta dengan kode/BIB/identitas '{$code}' tidak ditemukan pada event ini.",
                ]];
            }

            $displayBib = $this->formatPrintedBib($eventModel, $participant);
            $rawBib = $participant->bib_number ?: '-';
            $categoryName = $participant->category?->name ?? '-';
            $paymentStatus = (string) ($participant->transaction?->payment_status ?? 'pending');

            if (! in_array($paymentStatus, ['paid', 'cod'], true)) {
                return ['status' => 422, 'payload' => [
                    'success' => false,
                    'message' => "Tidak bisa pickup: pembayaran atas nama {$participant->name} belum lunas (Status: " . strtoupper($paymentStatus) . ').',
                    'participant' => [
                        'id' => $participant->id,
                        'name' => $participant->name,
                        'bib_number' => $displayBib,
                        'display_bib_number' => $displayBib,
                        'raw_bib_number' => $rawBib,
                        'jersey_size' => $participant->jersey_size ?: '-',
                        'category_name' => $categoryName,
                        'payment_status' => $paymentStatus,
                        'is_picked_up' => (bool) $participant->is_picked_up,
                    ],
                ]];
            }

            $wasPickedUp = (bool) $participant->is_picked_up;
            $pickedByInput = trim((string) $request->input('picked_up_by', ''));
            $staffLabel = $pickedByInput !== '' ? mb_substr($pickedByInput, 0, 120) : 'Public QR Scanner';

            if ($wasPickedUp) {
                $pickedAtStr = $participant->picked_up_at ? $participant->picked_up_at->format('d/m/Y H:i') : '-';
                $originalStaff = $participant->picked_up_by ?: 'Staff';

                return ['status' => 409, 'payload' => [
                    'success' => false,
                    'already_picked_up' => true,
                    'message' => "SUDAH DIAMBIL: {$participant->name} (BIB: {$displayBib}) sudah diambil pada {$pickedAtStr} oleh {$originalStaff}.",
                    'participant' => [
                        'id' => $participant->id,
                        'name' => $participant->name,
                        'bib_number' => $displayBib,
                        'display_bib_number' => $displayBib,
                        'raw_bib_number' => $rawBib,
                        'category_name' => $categoryName,
                        'jersey_size' => $participant->jersey_size ?: '-',
                        'is_picked_up' => true,
                        'picked_up_at' => $participant->picked_up_at ? $participant->picked_up_at->format('Y-m-d H:i:s') : null,
                        'picked_up_by' => $originalStaff,
                        'payment_status' => $paymentStatus,
                        'age_group' => $participant->getAgeGroup($eventModel->start_at),
                        'addons' => $participant->addons ?? [],
                    ],
                ]];
            }

            $participant->update([
                'is_picked_up' => true,
                'picked_up_at' => now(),
                'picked_up_by' => $staffLabel,
            ]);

            $participant->refresh();

            return ['status' => 200, 'payload' => [
                'success' => true,
                'already_picked_up' => false,
                'message' => "Berhasil verifikasi pickup untuk {$participant->name} (BIB: {$displayBib}) oleh {$participant->picked_up_by}!",
                'participant' => [
                    'id' => $participant->id,
                    'name' => $participant->name,
                    'bib_number' => $displayBib,
                    'display_bib_number' => $displayBib,
                    'raw_bib_number' => $rawBib,
                    'category_name' => $categoryName,
                    'jersey_size' => $participant->jersey_size ?: '-',
                    'is_picked_up' => true,
                    'picked_up_at' => $participant->picked_up_at ? $participant->picked_up_at->format('Y-m-d H:i:s') : null,
                    'picked_up_by' => $participant->picked_up_by,
                    'payment_status' => $paymentStatus,
                    'age_group' => $participant->getAgeGroup($eventModel->start_at),
                    'addons' => $participant->addons ?? [],
                ],
            ]];
        });

        if (($scanResult['status'] ?? 0) === 200) {
            $this->bustReportSummaryCache((int) $eventModel->id);
            $this->bustOfflineSnapshotCache((int) $eventModel->id);
        }

        return response()->json($scanResult['payload'], $scanResult['status']);
    }

    public function recentScans(Request $request, $event)
    {
        if (! $this->validateReportAccess($request, $event)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi kedaluwarsa atau signature tidak valid.',
            ], 403);
        }

        $eventModel = $this->resolveReportEventModel($event);
        if (! $eventModel) {
            return response()->json([
                'success' => false,
                'message' => 'Event tidak ditemukan.',
            ], 404);
        }

        $scans = Participant::query()
            ->with(['category:id,name'])
            ->join('transactions', 'transactions.id', '=', 'participants.transaction_id')
            ->where('transactions.event_id', $eventModel->id)
            ->where('participants.is_picked_up', true)
            ->orderByDesc('participants.picked_up_at')
            ->limit(50)
            ->select([
                'participants.id',
                'participants.name',
                'participants.bib_number',
                'participants.jersey_size',
                'participants.picked_up_at',
                'participants.picked_up_by',
                'participants.race_category_id',
            ])
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'bib' => $p->bib_number ?: '-',
                    'jersey_size' => $p->jersey_size ?: '-',
                    'category' => $p->category?->name ?? '-',
                    'picked_up_by' => $p->picked_up_by ?: 'Staff',
                    'picked_up_at' => $p->picked_up_at ? $p->picked_up_at->format('d M H:i:s') : '-',
                ];
            });

        return response()->json([
            'success' => true,
            'scans' => $scans,
        ]);
    }

    public function offlineSnapshot(Request $request, $event)
    {
        if (! $this->validateReportAccess($request, $event)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi kedaluwarsa atau signature tidak valid. Silakan muat ulang halaman laporan.',
            ], 403);
        }

        $eventModel = $this->resolveReportEventModel($event);
        if (! $eventModel) {
            return response()->json(['success' => false, 'message' => 'Event tidak ditemukan.'], 404);
        }

        $snapVer = (int) Cache::get('public_event_offline_ver_'.$eventModel->id, 1);
        $cacheKey = 'public_event_offline_snapshot_'.$eventModel->id.'_v'.$snapVer;

        if ($request->boolean('fresh')) {
            Cache::forget($cacheKey);
        }

        $snapshot = Cache::remember($cacheKey, 20, function () use ($eventModel) {
            $rows = Participant::query()
                ->with(['category:id,name,quota', 'transaction.user:id,name,email,phone'])
                ->join('transactions', 'transactions.id', '=', 'participants.transaction_id')
                ->leftJoin('coupons', 'coupons.id', '=', 'transactions.coupon_id')
                ->where('transactions.event_id', $eventModel->id)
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
                    'participants.photo',
                    'participants.created_at',
                    'transactions.payment_status',
                    'transactions.final_amount',
                    'transactions.discount_amount',
                    'transactions.payment_gateway',
                    'transactions.payment_proof',
                    'transactions.proof_notes',
                    'transactions.created_at as transaction_created_at',
                    'transactions.pic_data',
                    'transactions.public_ref',
                    'transactions.coupon_id',
                    DB::raw('COALESCE(coupons.code, "") as coupon_code'),
                ])
                ->get()
                ->map(function ($p) use ($eventModel) {
                    $picData = is_array($p->pic_data) ? $p->pic_data : (json_decode((string) $p->pic_data, true) ?: []);
                    $txUser = $p->transaction?->user;

                    return [
                        'id' => (int) $p->id,
                        'race_category_id' => $p->race_category_id ? (int) $p->race_category_id : null,
                        'category_name' => $p->category?->name ?? '-',
                        'name' => (string) ($p->name ?? ''),
                        'bib_name' => $p->bib_name,
                        'email' => (string) ($p->email ?? ''),
                        'phone' => (string) ($p->phone ?? ''),
                        'id_card' => (string) ($p->id_card ?? ''),
                        'gender' => $p->gender,
                        'date_of_birth' => $p->date_of_birth ? $p->date_of_birth->format('Y-m-d') : null,
                        'age_group' => $p->getAgeGroup($eventModel->start_at),
                        'bib_number' => $p->bib_number,
                        'display_bib_number' => $this->formatPrintedBib($eventModel, $p),
                        'jersey_size' => $p->jersey_size,
                        'address' => $p->address,
                        'city' => $p->city,
                        'province' => $p->province,
                        'blood_type' => $p->blood_type,
                        'medical_history' => $p->medical_history,
                        'emergency_contact_name' => $p->emergency_contact_name,
                        'emergency_contact_number' => $p->emergency_contact_number,
                        'emergency_contact_relation' => $p->emergency_contact_relation,
                        'target_time' => $p->target_time,
                        'addons' => is_array($p->addons) ? $p->addons : [],
                        'isApproved' => (bool) $p->isApproved,
                        'is_picked_up' => (bool) $p->is_picked_up,
                        'picked_up_at' => $p->picked_up_at ? $p->picked_up_at->format('Y-m-d H:i:s') : null,
                        'picked_up_by' => $p->picked_up_by,
                        'photo' => $p->photo,
                        'photo_url' => $p->photo ? asset('storage/' . $p->photo) : null,
                        'created_at' => $p->created_at ? $p->created_at->toIso8601String() : null,
                        'payment_status' => (string) ($p->payment_status ?? 'pending'),
                        'final_amount' => (float) ($p->final_amount ?? 0),
                        'discount_amount' => (float) ($p->discount_amount ?? 0),
                        'payment_method' => $p->payment_gateway ?? '-',
                        'payment_proof' => $p->payment_proof,
                        'proof_notes' => $p->proof_notes,
                        'transaction_date' => $p->transaction_created_at ? \Carbon\Carbon::parse($p->transaction_created_at)->format('d M Y H:i') : '-',
                        'pic_name' => $picData['name'] ?? ($txUser->name ?? '-'),
                        'pic_phone' => $picData['phone'] ?? ($txUser->phone ?? '-'),
                        'pic_email' => $picData['email'] ?? ($txUser->email ?? '-'),
                        'public_ref' => $p->public_ref,
                        'coupon_id' => $p->coupon_id ? (int) $p->coupon_id : null,
                        'coupon_code' => (string) ($p->coupon_code ?? ''),
                    ];
                })
                ->values()
                ->all();

            return [
                'success' => true,
                'event' => [
                    'id' => $eventModel->id,
                    'name' => $eventModel->name,
                    'slug' => $eventModel->slug,
                ],
                'generated_at' => now()->toIso8601String(),
                'total' => count($rows),
                'participants' => $rows,
            ];
        });

        $response = response()
            ->json($snapshot)
            ->header('X-Robots-Tag', 'noindex, nofollow, noarchive')
            ->header('Access-Control-Allow-Origin', '*')
            ->header('Access-Control-Allow-Methods', 'GET, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Content-Type, Accept, X-Requested-With');

        if ($request->boolean('download')) {
            $filename = 'offline_report_' . $eventModel->slug . '_' . now()->format('Ymd_His') . '.json';
            $response->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
        }

        return $response;
    }

    public function offlineSync(Request $request, $event)
    {
        if (! $this->validateReportAccess($request, $event)) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi sinkronisasi kedaluwarsa atau signature tidak valid. Silakan muat ulang halaman laporan.',
            ], 403);
        }

        $eventModel = $this->resolveReportEventModel($event);
        if (! $eventModel) {
            return response()->json(['success' => false, 'message' => 'Event tidak ditemukan.'], 404);
        }

        $validated = $request->validate([
            'items' => 'required|array|min:1|max:500',
            'items.*.op_id' => 'required|string|max:120',
            'items.*.participant_id' => 'required|integer|min:1',
            'items.*.is_picked_up' => 'required|boolean',
            'items.*.picked_up_by' => 'nullable|string|max:120',
            'items.*.picked_up_at' => 'nullable|string|max:40',
        ]);

        $results = [];
        $syncedCount = 0;
        $alreadySyncedCount = 0;
        $conflictCount = 0;
        $errorCount = 0;
        $mutated = false;

        foreach ($validated['items'] as $item) {
            $opId = (string) $item['op_id'];
            $participantId = (int) $item['participant_id'];
            $targetPickedUp = (bool) $item['is_picked_up'];
            $staffLabel = trim((string) ($item['picked_up_by'] ?? ''));
            if ($staffLabel === '') {
                $staffLabel = 'Offline Sync';
            }

            $pickedAt = now();
            if (! empty($item['picked_up_at'])) {
                try {
                    $pickedAt = \Carbon\Carbon::parse($item['picked_up_at']);
                } catch (\Throwable $e) {
                    $pickedAt = now();
                }
            }

            $itemResult = DB::transaction(function () use ($eventModel, $opId, $participantId, $targetPickedUp, $staffLabel, $pickedAt) {
                $locked = Participant::query()
                    ->with('transaction')
                    ->whereKey($participantId)
                    ->lockForUpdate()
                    ->first();

                if (! $locked || (int) ($locked->transaction?->event_id ?? 0) !== (int) $eventModel->id) {
                    return [
                        'op_id' => $opId,
                        'participant_id' => $participantId,
                        'status' => 'error',
                        'message' => 'Peserta tidak ditemukan pada event ini.',
                    ];
                }

                $paymentStatus = (string) ($locked->transaction?->payment_status ?? 'pending');
                if ($targetPickedUp && ! in_array($paymentStatus, ['paid', 'cod'], true)) {
                    return [
                        'op_id' => $opId,
                        'participant_id' => $participantId,
                        'name' => $locked->name,
                        'bib_number' => $locked->bib_number ?: '-',
                        'status' => 'error',
                        'message' => 'Pembayaran belum lunas (' . strtoupper($paymentStatus) . ').',
                    ];
                }

                if ($targetPickedUp && (bool) $locked->is_picked_up) {
                    $existingStaff = (string) ($locked->picked_up_by ?: 'Staff');
                    $existingAt = $locked->picked_up_at ? $locked->picked_up_at->format('d/m/Y H:i') : '-';

                    if (strcasecmp($existingStaff, $staffLabel) === 0) {
                        return [
                            'op_id' => $opId,
                            'participant_id' => $participantId,
                            'name' => $locked->name,
                            'bib_number' => $locked->bib_number ?: '-',
                            'status' => 'already_synced',
                            'message' => 'Sudah tersinkron sebelumnya.',
                            'is_picked_up' => true,
                            'picked_up_by' => $existingStaff,
                            'picked_up_at' => $locked->picked_up_at ? $locked->picked_up_at->format('Y-m-d H:i:s') : null,
                        ];
                    }

                    return [
                        'op_id' => $opId,
                        'participant_id' => $participantId,
                        'name' => $locked->name,
                        'bib_number' => $locked->bib_number ?: '-',
                        'status' => 'conflict',
                        'message' => "KONFLIK: {$locked->name} (BIB: {$locked->bib_number}) sudah diambil pada {$existingAt} oleh {$existingStaff}.",
                        'is_picked_up' => true,
                        'picked_up_by' => $existingStaff,
                        'picked_up_at' => $locked->picked_up_at ? $locked->picked_up_at->format('Y-m-d H:i:s') : null,
                    ];
                }

                $changed = (bool) $locked->is_picked_up !== $targetPickedUp;
                if ($changed) {
                    $locked->update([
                        'is_picked_up' => $targetPickedUp,
                        'picked_up_at' => $targetPickedUp ? $pickedAt : null,
                        'picked_up_by' => $targetPickedUp ? $staffLabel : null,
                    ]);
                }

                return [
                    'op_id' => $opId,
                    'participant_id' => $participantId,
                    'name' => $locked->name,
                    'bib_number' => $locked->bib_number ?: '-',
                    'status' => $changed ? 'synced' : 'already_synced',
                    'mutated' => $changed,
                    'is_picked_up' => $targetPickedUp,
                    'picked_up_by' => $targetPickedUp ? $staffLabel : null,
                    'picked_up_at' => $targetPickedUp ? $pickedAt->format('Y-m-d H:i:s') : null,
                ];
            });

            if (! empty($itemResult['mutated'])) {
                $mutated = true;
            }
            unset($itemResult['mutated']);

            switch ($itemResult['status']) {
                case 'synced':
                    $syncedCount++;
                    break;
                case 'already_synced':
                    $alreadySyncedCount++;
                    break;
                case 'conflict':
                    $conflictCount++;
                    break;
                default:
                    $errorCount++;
                    break;
            }

            $results[] = $itemResult;
        }

        if ($mutated) {
            $this->bustReportSummaryCache((int) $eventModel->id);
            $this->bustOfflineSnapshotCache((int) $eventModel->id);
        }

        return response()->json([
            'success' => true,
            'synced_count' => $syncedCount,
            'already_synced_count' => $alreadySyncedCount,
            'conflict_count' => $conflictCount,
            'error_count' => $errorCount,
            'results' => $results,
            'server_time' => now()->toIso8601String(),
        ])->header('Access-Control-Allow-Origin', '*')
          ->header('Access-Control-Allow-Methods', 'POST, OPTIONS')
          ->header('Access-Control-Allow-Headers', 'Content-Type, Accept, X-Requested-With');
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function getBibPrintConfig(Event $event): array
    {
        $config = is_array($event->premium_amenities['bib_check'] ?? null)
            ? $event->premium_amenities['bib_check']
            : [];
        $takeLast = isset($config['take_last']) ? (string) $config['take_last'] : '';
        $prefix = isset($config['prefix']) ? (string) $config['prefix'] : '';

        return [$takeLast, $prefix];
    }

    protected function formatPrintedBib(Event $event, ?Participant $participant): string
    {
        [$takeLast, $prefix] = $this->getBibPrintConfig($event);
        $quota = (int) ($participant?->category?->quota ?? 0);

        return EventBibCheckController::formatDisplayBib(
            $participant?->bib_number,
            $takeLast,
            $prefix,
            $quota
        );
    }

    protected function buildRpcSummary(Event $event, array $filters = [], array $jerseyStockQuotas = []): array
    {
        $soldStatuses = ['paid', 'settlement', 'capture', 'cod'];
        $base = Participant::query()
            ->join('transactions', 'transactions.id', '=', 'participants.transaction_id')
            ->where('transactions.event_id', $event->id)
            ->whereIn('transactions.payment_status', $soldStatuses);

        if (! empty($filters['start_date'])) {
            $base->whereDate('transactions.created_at', '>=', $filters['start_date']);
        }
        if (! empty($filters['end_date'])) {
            $base->whereDate('transactions.created_at', '<=', $filters['end_date']);
        }

        // 1. Jersey pickup breakdown (Total Paid vs Picked Up vs Remaining Unpicked at desk)
        $jerseyRaw = (clone $base)
            ->selectRaw("UPPER(TRIM(COALESCE(participants.jersey_size, ''))) as sz")
            ->selectRaw('COUNT(*) as total_paid')
            ->selectRaw('SUM(CASE WHEN participants.is_picked_up = 1 THEN 1 ELSE 0 END) as picked_up')
            ->groupBy('sz')
            ->get();

        $jerseyMap = [];
        foreach ($jerseyRaw as $row) {
            $key = (string) $row->sz;
            if ($key === '') {
                $key = 'NO SIZE';
            } elseif ($key === 'XXL') {
                $key = '2XL';
            } elseif ($key === 'XXXL') {
                $key = '3XL';
            }
            if (! isset($jerseyMap[$key])) {
                $jerseyMap[$key] = ['size' => $key, 'total_paid' => 0, 'picked_up' => 0, 'remaining_unpicked' => 0, 'quota' => null];
            }
            $jerseyMap[$key]['total_paid'] += (int) $row->total_paid;
            $jerseyMap[$key]['picked_up'] += (int) $row->picked_up;
        }

        foreach ($jerseyStockQuotas as $qSize => $qVal) {
            $key = strtoupper(trim((string) $qSize));
            if ($key === 'XXL') $key = '2XL';
            if ($key === 'XXXL') $key = '3XL';
            if (! isset($jerseyMap[$key])) {
                $jerseyMap[$key] = ['size' => $key, 'total_paid' => 0, 'picked_up' => 0, 'remaining_unpicked' => 0, 'quota' => null];
            }
            $jerseyMap[$key]['quota'] = (int) $qVal;
        }

        $standardOrder = ['XXS', 'XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL', 'NO SIZE'];
        uksort($jerseyMap, function ($a, $b) use ($standardOrder) {
            $pa = array_search($a, $standardOrder, true);
            $pb = array_search($b, $standardOrder, true);
            $pa = $pa === false ? 999 : $pa;
            $pb = $pb === false ? 999 : $pb;
            return $pa === $pb ? strcmp($a, $b) : ($pa <=> $pb);
        });

        $jerseyTotals = ['total_paid' => 0, 'picked_up' => 0, 'remaining_unpicked' => 0, 'quota' => ! empty($jerseyStockQuotas) ? array_sum($jerseyStockQuotas) : null];
        $jerseyList = [];
        foreach ($jerseyMap as $item) {
            $item['remaining_unpicked'] = max(0, $item['total_paid'] - $item['picked_up']);
            $jerseyTotals['total_paid'] += $item['total_paid'];
            $jerseyTotals['picked_up'] += $item['picked_up'];
            $jerseyTotals['remaining_unpicked'] += $item['remaining_unpicked'];
            $jerseyList[] = $item;
        }

        // 2. Staff / Desk pickup breakdown
        $todayStr = now()->toDateString();
        $staffRaw = (clone $base)
            ->where('participants.is_picked_up', true)
            ->selectRaw("COALESCE(NULLIF(TRIM(participants.picked_up_by), ''), 'Tanpa Nama Petugas') as staff_name")
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN DATE(participants.picked_up_at) = ? THEN 1 ELSE 0 END) as today_total', [$todayStr])
            ->selectRaw('MAX(participants.picked_up_at) as last_picked_at')
            ->groupBy('staff_name')
            ->orderByDesc('total')
            ->get();

        $totalPickedAll = (int) $staffRaw->sum('total');
        $pickedTodayAll = (int) $staffRaw->sum('today_total');

        $staffBreakdown = $staffRaw->map(function ($row) use ($totalPickedAll) {
            $cnt = (int) $row->total;
            return [
                'staff_name' => (string) $row->staff_name,
                'total' => $cnt,
                'today_total' => (int) $row->today_total,
                'percent' => $totalPickedAll > 0 ? round(($cnt / $totalPickedAll) * 100, 1) : 0,
                'last_picked_at' => $row->last_picked_at ? \Carbon\Carbon::parse($row->last_picked_at)->format('d M H:i') : '-',
            ];
        })->values()->all();

        // 3. Category pickup progress
        $categoryRaw = (clone $base)
            ->leftJoin('race_categories', 'race_categories.id', '=', 'participants.race_category_id')
            ->selectRaw('participants.race_category_id as category_id')
            ->selectRaw("COALESCE(race_categories.name, 'Tanpa Kategori') as category_name")
            ->selectRaw('COUNT(*) as total_paid')
            ->selectRaw('SUM(CASE WHEN participants.is_picked_up = 1 THEN 1 ELSE 0 END) as picked_up')
            ->groupBy('participants.race_category_id', 'race_categories.name')
            ->orderByDesc('total_paid')
            ->get();

        $categoryPickup = $categoryRaw->map(function ($row) {
            $total = (int) $row->total_paid;
            $picked = (int) $row->picked_up;
            return [
                'category_id' => $row->category_id ? (int) $row->category_id : null,
                'category_name' => (string) $row->category_name,
                'total_paid' => $total,
                'picked_up' => $picked,
                'remaining_unpicked' => max(0, $total - $picked),
                'percent' => $total > 0 ? round(($picked / $total) * 100, 1) : 0,
            ];
        })->values()->all();

        // 4. Addons pickup breakdown (only queries rows that actually have addons)
        $addonRows = (clone $base)
            ->whereNotNull('participants.addons')
            ->whereJsonLength('participants.addons', '>', 0)
            ->select(['participants.addons', 'participants.is_picked_up'])
            ->get();

        $addonsMap = [];
        foreach ($addonRows as $row) {
            $addons = is_array($row->addons) ? $row->addons : [];
            $isPicked = (bool) $row->is_picked_up;
            foreach ($addons as $ad) {
                $name = is_array($ad) ? trim((string) ($ad['name'] ?? '')) : trim((string) $ad);
                if ($name === '') {
                    continue;
                }
                if (! isset($addonsMap[$name])) {
                    $addonsMap[$name] = ['addon_name' => $name, 'total_paid' => 0, 'picked_up' => 0, 'remaining_unpicked' => 0, 'percent' => 0];
                }
                $addonsMap[$name]['total_paid']++;
                if ($isPicked) {
                    $addonsMap[$name]['picked_up']++;
                }
            }
        }
        $addonsPickup = [];
        foreach ($addonsMap as $item) {
            $item['remaining_unpicked'] = max(0, $item['total_paid'] - $item['picked_up']);
            $item['percent'] = $item['total_paid'] > 0 ? round(($item['picked_up'] / $item['total_paid']) * 100, 1) : 0;
            $addonsPickup[] = $item;
        }
        usort($addonsPickup, fn ($a, $b) => $b['total_paid'] <=> $a['total_paid']);

        // 5. Daily RPC pickup breakdown (per hari RPC)
        $byDateRaw = (clone $base)
            ->where('participants.is_picked_up', true)
            ->whereNotNull('participants.picked_up_at')
            ->selectRaw('DATE(participants.picked_up_at) as pick_date, COUNT(*) as total')
            ->groupBy('pick_date')
            ->orderByDesc('pick_date')
            ->limit(14)
            ->get();

        $byDate = $byDateRaw->map(function ($row) {
            return [
                'date' => (string) $row->pick_date,
                'date_label' => \Carbon\Carbon::parse($row->pick_date)->format('d M Y'),
                'total' => (int) $row->total,
            ];
        })->values()->all();

        $totalPaidAll = (int) $categoryRaw->sum('total_paid');

        return [
            'totals' => [
                'total_paid' => $totalPaidAll,
                'picked_up' => $totalPickedAll,
                'remaining_unpicked' => max(0, $totalPaidAll - $totalPickedAll),
                'picked_today' => $pickedTodayAll,
                'pickup_percent' => $totalPaidAll > 0 ? round(($totalPickedAll / $totalPaidAll) * 100, 1) : 0,
            ],
            'jersey_pickup' => $jerseyList,
            'jersey_totals' => $jerseyTotals,
            'staff_breakdown' => $staffBreakdown,
            'category_pickup' => $categoryPickup,
            'addons_pickup' => $addonsPickup,
            'by_date' => $byDate,
        ];
    }

    public function exportRpcSummary(Request $request, $event)
    {
        if (! $this->validateReportAccess($request, $event)) {
            abort(403, 'Unauthorized action.');
        }

        $eventModel = $this->resolveReportEventModel($event);
        if (! $eventModel) {
            abort(404);
        }

        $filters = [
            'start_date' => $request->query('start_date') ?: null,
            'end_date' => $request->query('end_date') ?: null,
        ];
        $quotas = is_array($eventModel->jersey_stock_quotas ?? null) ? $eventModel->jersey_stock_quotas : [];
        $rpc = $this->buildRpcSummary($eventModel, $filters, $quotas);

        $filename = 'laporan_rpc_' . $eventModel->slug . '_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($eventModel, $rpc) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF));

            fputcsv($out, ['LAPORAN OPERASIONAL RACE PACK COLLECTION (RPC)']);
            fputcsv($out, ['Event', $eventModel->name]);
            fputcsv($out, ['Waktu Ekspor', now()->format('d M Y H:i:s')]);
            fputcsv($out, ['Total Peserta Paid', $rpc['totals']['total_paid']]);
            fputcsv($out, ['Sudah Diambil', $rpc['totals']['picked_up'] . ' (' . $rpc['totals']['pickup_percent'] . '%)']);
            fputcsv($out, ['Belum Diambil (Sisa)', $rpc['totals']['remaining_unpicked']]);
            fputcsv($out, ['Diambil Hari Ini', $rpc['totals']['picked_today']]);
            fputcsv($out, []);

            fputcsv($out, ['1. REKAP STOK & SISA JERSEY PER UKURAN']);
            fputcsv($out, ['Ukuran', 'Total Paid', 'Sudah Diambil', 'Sisa Belum Diambil (Di Meja)', 'Kuota Stok']);
            foreach ($rpc['jersey_pickup'] as $j) {
                fputcsv($out, [$j['size'], $j['total_paid'], $j['picked_up'], $j['remaining_unpicked'], $j['quota'] ?? '-']);
            }
            fputcsv($out, ['TOTAL', $rpc['jersey_totals']['total_paid'], $rpc['jersey_totals']['picked_up'], $rpc['jersey_totals']['remaining_unpicked'], $rpc['jersey_totals']['quota'] ?? '-']);
            fputcsv($out, []);

            fputcsv($out, ['2. REKAP PENGAMBILAN PER PETUGAS / MEJA']);
            fputcsv($out, ['Petugas / Meja', 'Total Diambil', 'Diambil Hari Ini', 'Persentase', 'Scan Terakhir']);
            foreach ($rpc['staff_breakdown'] as $s) {
                fputcsv($out, [$s['staff_name'], $s['total'], $s['today_total'], $s['percent'] . '%', $s['last_picked_at']]);
            }
            fputcsv($out, []);

            fputcsv($out, ['3. PROGRES PENGAMBILAN PER KATEGORI LOMBA']);
            fputcsv($out, ['Kategori', 'Total Paid', 'Sudah Diambil', 'Sisa Belum Diambil', 'Persentase']);
            foreach ($rpc['category_pickup'] as $c) {
                fputcsv($out, [$c['category_name'], $c['total_paid'], $c['picked_up'], $c['remaining_unpicked'], $c['percent'] . '%']);
            }

            if (! empty($rpc['addons_pickup'])) {
                fputcsv($out, []);
                fputcsv($out, ['4. REKAP PENGAMBILAN ADDONS']);
                fputcsv($out, ['Nama Addon', 'Total Paid', 'Sudah Diambil', 'Sisa Belum Diambil', 'Persentase']);
                foreach ($rpc['addons_pickup'] as $a) {
                    fputcsv($out, [$a['addon_name'], $a['total_paid'], $a['picked_up'], $a['remaining_unpicked'], $a['percent'] . '%']);
                }
            }

            if (! empty($rpc['by_date'])) {
                fputcsv($out, []);
                fputcsv($out, ['5. REKAP PENGAMBILAN HARIAN RPC']);
                fputcsv($out, ['Tanggal', 'Jumlah Diambil']);
                foreach ($rpc['by_date'] as $d) {
                    fputcsv($out, [$d['date_label'], $d['total']]);
                }
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Download self-contained static HTML (with embedded JSON dataset) for 100% offline/server-independent Report.
     */
    public function exportStaticHtml(Request $request, $event, \App\Services\StaticEventExportService $exportService)
    {
        if (! $this->validateReportAccess($request, $event)) {
            abort(403, 'Invalid signature or session expired.');
        }

        $eventModel = $this->resolveReportEventModel($event);
        if (! $eventModel) {
            abort(404, 'Event tidak ditemukan.');
        }

        $rendered = $exportService->renderReportHtml($eventModel);
        $filename = 'report-' . ($eventModel->slug ?: ('event-' . $eventModel->id)) . '-' . now()->format('Ymd_Hi') . '.html';

        return response($rendered['html'], 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'X-Robots-Tag' => 'noindex, nofollow, noarchive',
        ]);
    }

    protected function bustReportSummaryCache(int $eventId): void
    {
        $verKey = 'public_event_report_ver_'.$eventId;
        $nextVer = ((int) Cache::get($verKey, 1)) + 1;
        Cache::put($verKey, $nextVer, 86400);
        Cache::forget('event_report_'.$eventId.'_'.md5(json_encode([
            'start_date' => null,
            'end_date' => null,
        ])));
    }

    protected function bustOfflineSnapshotCache(int $eventId): void
    {
        $verKey = 'public_event_offline_ver_'.$eventId;
        $nextVer = ((int) Cache::get($verKey, 1)) + 1;
        Cache::put($verKey, $nextVer, 86400);
    }

    protected function resolveReportEventModel($event): ?Event
    {
        return Event::query()
            ->where(function ($q) use ($event) {
                if (is_numeric($event)) {
                    $q->where('id', (int) $event);
                } else {
                    $q->where('slug', $event);
                }
            })
            ->first();
    }

    protected function hasValidReportSession($event): bool
    {
        $sessionKey = 'report_access_' . $event;
        if (! session($sessionKey)) {
            return false;
        }

        $eventModel = $this->resolveReportEventModel($event);
        if (! $eventModel) {
            return false;
        }

        $expectedToken = $eventModel->payment_config['report_token'] ?? null;
        if (! empty($expectedToken)) {
            $sessionToken = (string) session('report_access_token_' . $eventModel->id, '');
            if ($sessionToken === '' || ! hash_equals((string) $expectedToken, $sessionToken)) {
                session()->forget([$sessionKey, 'report_access_' . $eventModel->id, 'report_access_' . $eventModel->slug, 'report_access_token_' . $eventModel->id]);
                return false;
            }
        }

        return true;
    }

    protected function validateReportAccess(Request $request, $event): bool
    {
        $sessionKey = 'report_access_' . $event;
        $eventModel = $this->resolveReportEventModel($event);
        $expectedToken = $eventModel?->payment_config['report_token'] ?? null;

        $tokenMatches = static function (?string $provided) use ($expectedToken): bool {
            if (empty($expectedToken)) {
                return true;
            }

            return ! empty($provided) && hash_equals((string) $expectedToken, (string) $provided);
        };

        $grantSession = function () use ($sessionKey, $eventModel, $expectedToken): void {
            $data = [$sessionKey => true];
            if ($eventModel) {
                $data['report_access_' . $eventModel->id] = true;
                $data['report_access_' . $eventModel->slug] = true;
                if (! empty($expectedToken)) {
                    $data['report_access_token_' . $eventModel->id] = $expectedToken;
                }
            }
            session($data);
        };

        $checkSignedBaseUrl = static function (string $baseUrl, array $filteredParams): bool {
            if (empty($filteredParams['signature'])) {
                return false;
            }
            $checkUrl = $baseUrl . '?' . http_build_query($filteredParams);
            $tempRequest = Request::create($checkUrl);
            return $tempRequest->hasValidSignature();
        };

        if ($request->has('signature') || $request->has('token')) {
            if (! $tokenMatches($request->query('token'))) {
                return false;
            }

            if ($request->hasValidSignature()) {
                $grantSession();
                return true;
            }

            if ($request->has('signature')) {
                $queryParams = $request->query();
                $allowedParams = ['token', 'signature', 'expires'];
                $filteredParams = array_intersect_key($queryParams, array_flip($allowedParams));

                // Check current URL (stripped of extra query params like ?fresh=1 or ?search=...)
                // AND also check the canonical report.show URL when sub-endpoints (/offline-snapshot, /offline-sync, /scan-qr)
                // forward window.location.search from the signed report page.
                $schemeHost = $request->getSchemeAndHttpHost();
                $candidateBaseUrls = array_unique(array_filter([
                    $request->url(),
                    $schemeHost . '/reports/' . $event,
                    $eventModel ? ($schemeHost . '/reports/' . $eventModel->id) : null,
                    $eventModel && $eventModel->slug ? ($schemeHost . '/reports/' . $eventModel->slug) : null,
                    route('report.show', ['event' => $event]),
                    $eventModel ? route('report.show', ['event' => $eventModel->id]) : null,
                    $eventModel && $eventModel->slug ? route('report.show', ['event' => $eventModel->slug]) : null,
                ]));

                foreach ($candidateBaseUrls as $baseUrl) {
                    if ($checkSignedBaseUrl($baseUrl, $filteredParams)) {
                        $grantSession();
                        return true;
                    }
                }
            }
        }

        if ($this->hasValidReportSession($event)) {
            return true;
        }

        $referer = $request->headers->get('referer');
        if ($referer && str_contains($referer, 'signature=')) {
            $refererQuery = [];
            parse_str(parse_url($referer, PHP_URL_QUERY) ?? '', $refererQuery);
            if ($tokenMatches($refererQuery['token'] ?? null)) {
                $refererReq = Request::create($referer);
                if ($refererReq->hasValidSignature()) {
                    $grantSession();
                    return true;
                }

                if (! empty($refererQuery['signature'])) {
                    $filtered = array_intersect_key($refererQuery, array_flip(['token', 'signature', 'expires']));
                    $reconstructed = strtok($referer, '?');
                    if (! empty($filtered)) {
                        $reconstructed .= '?' . http_build_query($filtered);
                    }
                    $tempRef = Request::create($reconstructed);
                    if ($tempRef->hasValidSignature()) {
                        $grantSession();
                        return true;
                    }
                }
            }
        }

        if (auth()->check() && $eventModel) {
            $user = auth()->user();
            if ($eventModel->user_id === $user->id || (method_exists($user, 'isAdmin') && $user->isAdmin())) {
                return true;
            }
        }

        return false;
    }

    private function getJerseyPendingPickupCounts(Event $event): array
    {
        $soldStatuses = ['paid'];

        $raw = Participant::query()
            ->join('transactions', 'transactions.id', '=', 'participants.transaction_id')
            ->where('transactions.event_id', $event->id)
            ->whereIn('transactions.payment_status', $soldStatuses)
            ->where('participants.is_picked_up', false)
            ->whereNotNull('participants.jersey_size')
            ->where('participants.jersey_size', '!=', '')
            ->selectRaw('UPPER(participants.jersey_size) as jersey_size, COUNT(*) as total')
            ->groupBy('jersey_size')
            ->pluck('total', 'jersey_size')
            ->toArray();

        $normalized = [];
        foreach ($raw as $size => $total) {
            $key = strtoupper(trim((string) $size));
            if ($key === 'XXL') {
                $key = '2XL';
            } elseif ($key === 'XXXL') {
                $key = '3XL';
            }
            $normalized[$key] = (int) ($normalized[$key] ?? 0) + (int) $total;
        }

        return $normalized;
    }

    private function applyParticipantFilters($query, Request $request, Event $eventModel)
    {
        if ($request->has('payment_status') && $request->payment_status && $request->payment_status !== 'all') {
            $query->whereHas('transaction', function ($q) use ($request) {
                $q->where('payment_status', $request->payment_status);
            });
        }

        if ($request->filled('category_id')) {
            $query->where('race_category_id', $request->category_id);
        }

        if ($request->has('is_picked_up') && $request->is_picked_up !== '') {
            $query->where('is_picked_up', $request->is_picked_up == '1');
        }

        if ($request->filled('gender')) {
            $query->where('gender', $request->gender);
        }

        if ($request->filled('coupon_id')) {
            $couponFilter = $request->coupon_id;
            if ($couponFilter === 'with') {
                $query->whereHas('transaction', function ($q) {
                    $q->whereNotNull('coupon_id');
                });
            } elseif ($couponFilter === 'without') {
                $query->whereHas('transaction', function ($q) {
                    $q->whereNull('coupon_id');
                });
            } else {
                $query->whereHas('transaction', function ($q) use ($couponFilter) {
                    $q->where('coupon_id', $couponFilter);
                });
            }
        }

        if ($request->filled('addon')) {
            $addonFilter = $request->addon;
            if ($addonFilter === 'with') {
                $query->whereNotNull('addons')->whereJsonLength('addons', '>', 0);
            } elseif ($addonFilter === 'without') {
                $query->where(function ($q) {
                    $q->whereNull('addons')->orWhereJsonLength('addons', 0);
                });
            } else {
                $query->whereJsonContains('addons', ['name' => $addonFilter]);
            }
        }

        if ($request->filled('jersey_size')) {
            $jerseySizeFilter = $request->jersey_size;
            $matchSizes = [strtoupper($jerseySizeFilter)];
            if (in_array(strtoupper($jerseySizeFilter), ['2XL', 'XXL'])) {
                $matchSizes = ['2XL', 'XXL'];
            } elseif (in_array(strtoupper($jerseySizeFilter), ['3XL', 'XXXL'])) {
                $matchSizes = ['3XL', 'XXXL'];
            }
            $query->whereNotNull('jersey_size')->whereIn(\DB::raw('UPPER(TRIM(jersey_size))'), $matchSizes);
        }

        if ($request->filled('age_group')) {
            $query->filterAgeGroup($request->age_group, $eventModel->start_at);
        }

        if ($request->filled('min_age')) {
            $minAge = (int) $request->min_age;
            $eventDate = $eventModel->start_at ?: now();
            $query->whereDate('date_of_birth', '<=', $eventDate->copy()->subYears($minAge));
        }

        if ($request->filled('max_age')) {
            $maxAge = (int) $request->max_age;
            $eventDate = $eventModel->start_at ?: now();
            $query->whereDate('date_of_birth', '>', $eventDate->copy()->subYears($maxAge + 1));
        }

        if ($request->has('search') && trim($request->search) !== '') {
            $search = trim($request->search);
            $query->where(function ($qq) use ($search) {
                $qq->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('bib_number', 'like', "%{$search}%")
                    ->orWhere('id_card', 'like', "%{$search}%")
                    ->orWhereHas('category', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('transaction', function ($t) use ($search) {
                        $t->where(function ($jt) use ($search) {
                            $jt->where('pic_data->name', 'like', "%{$search}%")
                                ->orWhere('pic_data->email', 'like', "%{$search}%")
                                ->orWhere('pic_data->phone', 'like', "%{$search}%")
                                ->orWhere('pic_data', 'like', "%{$search}%");
                        })->orWhereHas('user', function ($u) use ($search) {
                            $u->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        });
                    });
            });
        }

        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        return $query;
    }

    public function doorprizeList(Request $request, $event)
    {
        if (! $this->hasValidReportSession($event)) {
            abort(403, 'Unauthorized');
        }

        $eventModel = $this->resolveReportEventModel($event);
        if (! $eventModel) {
            abort(404, 'Event tidak ditemukan.');
        }
        
        $query = \App\Models\Participant::whereHas('transaction', function ($q) use ($eventModel) {
            $q->where('event_id', $eventModel->id)
              ->where('payment_status', 'paid');
        });

        $this->applyParticipantFilters($query, $request, $eventModel);

        $participants = $query->select(
            'participants.id',
            'participants.bib_number',
            'participants.name',
            'participants.phone',
            'participants.address',
            'participants.city',
            'participants.province'
        )
        ->orderBy('participants.bib_number')
        ->get();

        return response()->json([
            'success' => true,
            'data' => $participants
        ]);
    }
}

