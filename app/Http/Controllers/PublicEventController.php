<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\ParticipantSupport;
use App\Models\Transaction;
use App\Services\EventCacheService;
use App\Services\MootaService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;

class PublicEventController extends Controller
{
    protected $mootaService;
    protected $cacheService;

    public function __construct(MootaService $mootaService, EventCacheService $cacheService)
    {
        $this->mootaService = $mootaService;
        $this->cacheService = $cacheService;
    }

    /**
     * Event landing list page
     */
    public function index(Request $request)
    {
        $query = Event::query()->where('is_active', true);

        // Filters
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('location_name', 'like', "%{$s}%");
            });
        }

        if ($request->filled('month') && $request->month !== 'All') {
            $query->whereMonth('start_at', $this->mapMonthNameToNumber($request->month));
        }

        if ($request->filled('location') && $request->location !== 'All') {
            $query->where('location_name', $request->location);
        }

        // Load categories for distance chips
        $query->with(['categories' => function ($q) {
            $q->where('is_active', true);
        }]);

        $events = $query->orderByRaw('COALESCE(start_at, created_at) ASC')->paginate(12);

        // Distinct filters
        $months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $locations = Event::select('location_name')->whereNotNull('location_name')->distinct()->pluck('location_name');
        $distances = ['5K', '10K', 'HM', 'FM', 'Ultra'];

        return view('events.index', compact('events', 'months', 'locations', 'distances'));
    }

    private function mapMonthNameToNumber(string $name): int
    {
        $map = [
            'Januari' => 1, 'Februari' => 2, 'Maret' => 3, 'April' => 4, 'Mei' => 5, 'Juni' => 6,
            'Juli' => 7, 'Agustus' => 8, 'September' => 9, 'Oktober' => 10, 'November' => 11, 'Desember' => 12,
        ];

        return $map[$name] ?? date('n');
    }

    /**
     * Show event landing page with Redis cache & optional Virtual Waiting Room gate
     */
    public function show($slug)
    {
        // Try to get from cache first
        $event = $this->cacheService->getCachedEventDetail($slug);

        if (! $event) {
            // Cache miss - query from database
            $event = Event::where('slug', $slug)
                ->with(['categories' => function ($q) {
                    $q->where('is_active', true)->with('masterGpx');
                }, 'user', 'jerseyStock'])
                ->firstOrFail();

            // Cache the event detail
            $this->cacheService->cacheEventDetail($event);
        }

        // Block inactive events on public URL (EO can still inspect via /eo/events/{event}/preview)
        if (! (bool) $event->is_active) {
            abort(404);
        }

        // Virtual Waiting Room Gate (pure Redis ZSET check BEFORE heavy DB queries)
        $wrCookie = null;
        $waitingRoom = app(\App\Services\EventWaitingRoomService::class);
        if (! $waitingRoom->shouldBypass(request(), $event)) {
            $wrToken = $waitingRoom->resolveToken(request(), $event->id);
            $wrState = $waitingRoom->checkOrEnter($event, $wrToken);
            $wrCookie = cookie($waitingRoom->cookieName($event->id), $wrState['token'], 60, '/', null, request()->isSecure(), true, false, 'Lax');

            if (empty($wrState['allowed'])) {
                return response()
                    ->view('events.waiting-room', [
                        'event' => $event,
                        'waitingState' => $wrState,
                    ], 200)
                    ->withCookie($wrCookie)
                    ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
            }
        }

        $categories = $event->categories;
        $seo = $this->buildSeo($event);
        $hasPaidParticipants = Cache::remember("event:has_paid_participants:{$event->id}", 60, function () use ($event) {
            $query = DB::table('participants as p')
                ->join('transactions as t', 't.id', '=', 'p.transaction_id')
                ->where('t.event_id', $event->id)
                ->whereIn('t.payment_status', ['paid', 'settlement', 'capture', 'cod']);

            if ($event->requires_approval) {
                $query->where('p.isApproved', 1);
            }

            return $query->exists();
        });

        $this->trackEventDetailView($event);

        if ($event->hardcoded === 'latbarkamis') {
            $participants = $this->getLatbarParticipants($event);
            $stats = $this->getLatbarStats($event);
            $midtransDemoMode = filter_var($event->payment_config['midtrans_demo_mode'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
            $midtransUrl = $midtransDemoMode ? config('midtrans.base_url_sandbox') : 'https://app.midtrans.com';
            $midtransClientKey = $midtransDemoMode ? config('midtrans.client_key_sandbox') : config('midtrans.client_key');

            $resp = response()->view('events.latbar3', [
                'event' => $event,
                'categories' => $categories,
                'participants' => $participants,
                'stats' => $stats,
                'hasPaidParticipants' => $hasPaidParticipants,
                'midtransUrl' => $midtransUrl,
                'midtransClientKey' => $midtransClientKey,
            ]);

            return $wrCookie ? $resp->withCookie($wrCookie) : $resp;
        }

        $successTransaction = $this->resolveSuccessTransaction($event);

        $resp = response()->view('events.show', [
            'event' => $event,
            'categories' => $categories,
            'seo' => $seo,
            'hasPaidParticipants' => $hasPaidParticipants,
            'successTransaction' => $successTransaction,
        ]);

        return $wrCookie ? $resp->withCookie($wrCookie) : $resp;
    }

    /**
     * Stateless, lightweight Redis-only polling endpoint for Virtual Waiting Room (0 MySQL queries on cache hit).
     */
    public function waitingRoomStatus(Request $request, string $slug)
    {
        $meta = Cache::remember("wr:event:meta:{$slug}", 120, function () use ($slug) {
            $cachedEvent = $this->cacheService->getCachedEventDetail($slug);
            $event = $cachedEvent ?: Event::select(['id', 'slug', 'is_active', 'premium_amenities'])
                ->where('slug', $slug)
                ->first();

            if (! $event || ! (bool) $event->is_active) {
                return null;
            }

            $rules = $event->getRegistrationRules();

            return [
                'id' => (int) $event->id,
                'enabled' => ! empty($rules['waiting_room_enabled']),
                'max_active' => (int) ($rules['waiting_room_max_active'] ?? 50),
            ];
        });

        if (! is_array($meta)) {
            return response()->json(['allowed' => true, 'bypassed' => true], 404)
                ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        if (empty($meta['enabled'])) {
            return response()->json([
                'allowed' => true,
                'bypassed' => true,
                'position' => 0,
            ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        $waitingRoom = app(\App\Services\EventWaitingRoomService::class);
        $token = $waitingRoom->resolveToken($request, $meta['id']);
        $state = $waitingRoom->checkOrEnterByEventId($meta['id'], $meta['max_active'], $token);
        $cookie = cookie($waitingRoom->cookieName($meta['id']), $state['token'], 60, '/', null, $request->isSecure(), true, false, 'Lax');

        return response()->json([
            'allowed' => (bool) $state['allowed'],
            'position' => (int) $state['position'],
            'queue_size' => (int) $state['queue_size'],
            'active_count' => (int) $state['active_count'],
            'max_active' => (int) $state['max_active'],
            'estimated_minutes' => (int) $state['estimated_minutes'],
        ])
            ->withCookie($cookie)
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Resolve transaction on success callback/redirect with efficient, indexed lookups
     */
    public function resolveSuccessTransaction(Event $event, bool $isApi = false): ?Transaction
    {
        $request = request();
        $paymentParam = strtolower((string) $request->get('payment'));
        $paymentStatusParam = strtolower((string) $request->get('transaction_status'));

        // Never treat pending / approval_pending / failed redirects as confirmed e-ticket views
        if (! $isApi && in_array($paymentParam, ['approval_pending', 'cod_pending', 'pending', 'failed', 'expired', 'cancel', 'deny'], true)) {
            return null;
        }

        $isPaymentSuccess = $isApi
            || $paymentParam === 'success'
            || in_array($paymentStatusParam, ['settlement', 'capture', 'success'], true)
            || (string) $request->get('status_code') === '200'
            || ($request->has('tx') && $request->has('ref'));

        // Fast-path: return null immediately for normal page views (0 DB queries)
        if (! $isPaymentSuccess) {
            return null;
        }

        $txParam = $request->get('tx');
        $refParam = $request->get('ref') ?? $request->get('registration_id');
        $orderIdParam = $request->get('order_id') ?? $request->get('midtrans_order_id');

        $query = Transaction::where('event_id', $event->id);

        if ($txParam || $refParam || $orderIdParam) {
            $query->where(function ($q) use ($txParam, $refParam, $orderIdParam) {
                if ($txParam) {
                    if (is_numeric($txParam)) {
                        $q->orWhere('id', (int) $txParam);
                    }
                    $q->orWhere('public_ref', $txParam)
                      ->orWhere('midtrans_order_id', $txParam);
                }
                if ($refParam) {
                    $q->orWhere('public_ref', $refParam);
                    if (is_numeric($refParam)) {
                        $q->orWhere('id', (int) $refParam);
                    }
                }
                if ($orderIdParam) {
                    $q->orWhere('midtrans_order_id', $orderIdParam)
                      ->orWhere('public_ref', $orderIdParam);
                    if (preg_match('/EVENT-(?:PRD|SBX)-(\d+)/i', $orderIdParam, $m)) {
                        $q->orWhere('id', (int) $m[1]);
                    }
                }
            });
        } elseif (session()->has('last_transaction_id') && session('last_event_id') == $event->id) {
            $query->where('id', session('last_transaction_id'));
        } elseif (auth()->check()) {
            $query->where('user_id', auth()->id())->latest('id');
        } else {
            return null;
        }

        $tx = $query->with(['participants.category', 'participants.package'])->first();
        if (! $tx) {
            return null;
        }

        // If runner just returned from Midtrans Snap and webhook hasn't arrived yet, verify directly (10s debounce)
        if (
            ($tx->payment_gateway ?? null) === 'midtrans'
            && ($tx->payment_status ?? null) === 'pending'
            && ! empty($tx->midtrans_order_id)
            && Cache::add('midtrans_return_sync_'.$tx->id, 1, 10)
        ) {
            app(\App\Services\MidtransService::class)->syncEventTransactionStatus($tx);
            $tx->refresh();
            $tx->load(['participants.category', 'participants.package']);
        }

        // Block E-Ticket issuance for unpaid / pending / unapproved EO-review registrations
        $requiresApproval = ! empty($event->premium_amenities['requires_approval']);
        $isPaid = in_array((string) $tx->payment_status, ['paid', 'settlement', 'capture'], true);
        if (! $isPaid) {
            return null;
        }
        if ($requiresApproval && $tx->participants->where('isApproved', 1)->isEmpty()) {
            return null;
        }

        return $tx;
    }

    /**
     * API: Get Ticket Details for Success Modal
     */
    public function getSuccessTicket(string $slug)
    {
        $event = Event::where('slug', $slug)->firstOrFail();
        $tx = $this->resolveSuccessTransaction($event, true);

        if (! $tx) {
            $requiresApproval = ! empty($event->premium_amenities['requires_approval']);
            return response()->json([
                'success' => false,
                'pending_approval' => $requiresApproval,
                'message' => $requiresApproval
                    ? 'E-Ticket belum tersedia karena pendaftaran menunggu persetujuan (approval) panitia EO.'
                    : 'Data tiket tidak ditemukan atau belum lunas.',
            ], $requiresApproval ? 403 : 404);
        }

        $tx->loadMissing(['participants.category', 'participants.package']);
        $requiresApproval = ! empty($event->premium_amenities['requires_approval']);
        $eligibleParticipants = $requiresApproval
            ? $tx->participants->filter(fn ($p) => (int) ($p->isApproved ?? 0) === 1)->values()
            : $tx->participants;

        if ($eligibleParticipants->isEmpty()) {
            return response()->json([
                'success' => false,
                'pending_approval' => true,
                'message' => 'E-Ticket belum tersedia karena pendaftaran menunggu persetujuan (approval) panitia EO.',
            ], 403);
        }

        $ticketDate = '-';
        if ($event->start_at) {
            $ticketDate = \Carbon\Carbon::parse($event->start_at)->translatedFormat('d M Y, H:i');
        } elseif ($event->date) {
            $ticketDate = \Carbon\Carbon::parse($event->date)->translatedFormat('d M Y') . ($event->start_time ? ', ' . substr($event->start_time, 0, 5) : '');
        }

        $participants = $eligibleParticipants->map(function ($p) use ($tx) {
            $qrCode = 'TICKET-' . $p->id . '-' . $tx->id;
            return [
                'id' => $p->id,
                'participant_name' => (string) ($p->name ?? '-'),
                'jersey_size_label' => (string) ($p->jersey_size ?? '-'),
                'category_label' => (string) ($p->category->name ?? ($p->package->name ?? '-')),
                'bib' => $p->bib_number ?? null,
                'qr_data' => $qrCode,
                'qr_url' => 'https://api.qrserver.com/v1/create-qr-code/?size=150x150&data=' . urlencode($qrCode),
            ];
        })->values()->toArray();

        return response()->json([
            'success' => true,
            'transaction_id' => $tx->id,
            'registration_id' => $tx->public_ref ?? $tx->id,
            'event_id' => $event->id,
            'event_name' => $event->name,
            'event_date' => $ticketDate,
            'event_location' => $event->location_name ?? '-',
            'participants' => $participants,
        ]);
    }

    private function trackEventDetailView(Event $event): void
    {
        try {
            $request = request();
            if (! $request->isMethod('get') || $request->ajax() || $request->wantsJson()) {
                return;
            }

            $hasTable = Cache::remember('schema:has_table:eo_page_stats', 86400, static fn () => Schema::hasTable('eo_page_stats'));
            if (! $hasTable) {
                return;
            }

            $page = 'public_event_detail';
            $today = now()->toDateString();
            $visitorHash = sha1(implode('|', [
                $request->hasSession() ? (string) $request->session()->getId() : '',
                (string) $request->ip(),
                (string) $request->userAgent(),
            ]));

            $uniqueCacheKey = "page_unique:{$page}:{$event->id}:{$today}:{$visitorHash}";
            $isUnique = Cache::add($uniqueCacheKey, 1, now()->addDays(2));

            // Buffer view counts in Cache/Redis and flush to MySQL at most once every 60s to prevent row-lock storms
            $viewsBufKey = "eo_page_views_buf:{$event->id}:{$page}:{$today}";
            $uviewsBufKey = "eo_page_uviews_buf:{$event->id}:{$page}:{$today}";
            $flushLockKey = "eo_page_views_flush:{$event->id}:{$page}:{$today}";

            if (! Cache::has($viewsBufKey)) {
                Cache::add($viewsBufKey, 0, now()->addHours(26));
            }
            Cache::increment($viewsBufKey);

            if ($isUnique) {
                if (! Cache::has($uviewsBufKey)) {
                    Cache::add($uviewsBufKey, 0, now()->addHours(26));
                }
                Cache::increment($uviewsBufKey);
            }

            if (! Cache::add($flushLockKey, 1, 60)) {
                return;
            }

            $deltaViews = (int) Cache::pull($viewsBufKey, 0);
            $deltaUnique = (int) Cache::pull($uviewsBufKey, 0);
            if ($deltaViews <= 0 && $deltaUnique <= 0) {
                return;
            }

            $statsRowCacheKey = "eo_page_stats_exists:{$event->id}:{$page}:{$today}";
            Cache::remember($statsRowCacheKey, 86400, function () use ($event, $page, $today) {
                DB::table('eo_page_stats')->insertOrIgnore([
                    'event_id' => $event->id,
                    'page' => $page,
                    'stat_date' => $today,
                    'views' => 0,
                    'unique_views' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return true;
            });

            $update = [
                'views' => DB::raw('views + ' . max(0, $deltaViews)),
                'updated_at' => now(),
            ];
            if ($deltaUnique > 0) {
                $update['unique_views'] = DB::raw('unique_views + ' . $deltaUnique);
            }

            DB::table('eo_page_stats')
                ->where('event_id', $event->id)
                ->where('page', $page)
                ->where('stat_date', $today)
                ->update($update);
        } catch (\Throwable $e) {
            // Analytics must never degrade or block public event registration pages
        }
    }

    private function buildSeo(Event $event): array
    {
        $baseTitle = trim((string) ($event->name ?? ''));
        $locationPart = $event->location_name ? (' di '.$event->location_name) : '';

        $rawDescription = strip_tags((string) ($event->short_description ?? ''));
        if ($rawDescription === '') {
            $rawDescription = strip_tags((string) ($event->full_description ?? ''));
        }
        if ($rawDescription === '') {
            $rawDescription = $baseTitle.$locationPart;
        }



        $description = preg_replace('/\s+/', ' ', $rawDescription);
        $description = Str::limit(trim((string) $description), 160);

        $url = route('events.show', $event->slug);
        $image = $event->getHeroImageUrl() ?? asset('images/ruanglari_green.png');

        $keywordsParts = [
            'ruang lari',
            'ruanglari',
            'event lari',
            'race',
            'running',
            'marathon',
        ];

        if ($baseTitle !== '') {
            $keywordsParts[] = strtolower($baseTitle);
        }

        if ($event->location_name) {
            $keywordsParts[] = strtolower($event->location_name);
        }

        return [
            'title' => ($baseTitle !== '' ? $baseTitle.' | RuangLari' : 'RuangLari'),
            'description' => $description,
            'keywords' => implode(', ', array_unique($keywordsParts)),
            'url' => $url,
            'image' => $image,
        ];
    }

    public function getParticipants(Request $request, $slug)
    {
        $event = Event::where('slug', $slug)->firstOrFail();

        if (! $event->show_participant_list) {
            return response()->json([
                'data' => [],
                'current_page' => 1,
                'last_page' => 1,
                'total' => 0,
            ]);
        }

        $fromDate = $event->registration_open_at ? $event->registration_open_at->copy()->startOfDay() : null;

        $query = \App\Models\Participant::whereHas('transaction', function ($q) use ($event, $fromDate) {
            $q->where('event_id', $event->id)
                ->whereIn('payment_status', ['paid', 'settlement', 'capture', 'cod']);

            if ($fromDate) {
                $q->where('created_at', '>=', $fromDate);
            }
        });

        if ($event->requires_approval) {
            $query->where('isApproved', 1);
        }

        if ($request->has('category_id') && $request->category_id) {
            $query->where('race_category_id', $request->category_id);
        }

        if ($request->has('gender') && $request->gender && $request->gender !== 'all') {
            $query->where('gender', $request->gender);
        }

        if ($request->has('age_group') && $request->age_group && $request->age_group !== 'all') {
            $query->filterAgeGroup($request->age_group, $event->start_at);
        }

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('id_card', 'like', "%{$search}%");
            });
        }

        $participants = $query->orderBy('created_at', 'desc')
            ->select('transaction_id', 'name', 'bib_number', 'race_category_id', 'created_at', 'gender', 'id_card', 'date_of_birth')
            ->with(['category:id,name', 'transaction:id,payment_status'])
            ->paginate(10);

        $participants->getCollection()->transform(function ($participant) use ($event) {
            $participant->age_group = $participant->getAgeGroup($event->start_at);
            $participant->payment_status_public = $participant->transaction?->payment_status === 'cod' ? 'cod' : 'paid';

            return $participant;
        });

        return response()->json($participants);
    }

    public function storeSupport(Request $request, $slug)
    {
        $event = Event::where('slug', $slug)->firstOrFail();

        $request->validate([
            'participant_id' => 'required|exists:participants,id',
            'supporter_name' => 'required|string|max:255',
            'supporter_phone' => 'required|string|max:20',
            'nominal' => 'required|numeric|min:5000',
            'payment_method' => 'required|in:midtrans,moota',
        ]);

        // Create initial support record
        $support = ParticipantSupport::create([
            'participant_id' => $request->participant_id,
            'supporter_name' => $request->supporter_name,
            'supporter_phone' => $request->supporter_phone,
            'nominal' => $request->nominal,
            'payment_method' => $request->payment_method,
            'status' => 'pending',
        ]);

        if ($request->payment_method === 'moota') {
            try {
                // Generate unique code checking both tables
                $uniqueCode = 0;
                $finalAmount = $support->nominal;
                
                // Try up to 50 times
                for ($i = 0; $i < 50; $i++) {
                    $code = rand(1, 999);
                    $checkAmount = $support->nominal + $code;
                    
                    // Check Transaction table
                    $existsInTransactions = \App\Models\Transaction::where('payment_gateway', 'moota')
                        ->where('payment_status', 'pending')
                        ->where('final_amount', $checkAmount)
                        ->where('created_at', '>=', now()->subHours(24))
                        ->exists();
                        
                    // Check ParticipantSupport table
                    $existsInSupports = ParticipantSupport::where('payment_method', 'moota')
                        ->where('status', 'pending')
                        ->where('nominal', $checkAmount) // nominal in DB stores the FINAL amount for Moota? 
                                                        // Wait, if I update nominal, I lose the original donation amount?
                                                        // Better to store unique_code separately or update nominal?
                                                        // Usually nominal is the final amount.
                        ->where('created_at', '>=', now()->subHours(24))
                        ->exists();

                    if (!$existsInTransactions && !$existsInSupports) {
                        $uniqueCode = $code;
                        $finalAmount = $checkAmount;
                        break;
                    }
                }

                if ($uniqueCode === 0) {
                    throw new \Exception('Gagal membuat kode unik pembayaran. Silakan coba lagi.');
                }

                $support->unique_code = $uniqueCode;
                $support->nominal = $finalAmount; // Update nominal to include unique code
                $support->expires_at = now()->addHours(24);
                $support->save();

                return response()->json([
                    'success' => true,
                    'payment_method' => 'moota',
                    'support_id' => $support->id,
                    'nominal' => $finalAmount,
                    'unique_code' => $uniqueCode,
                    'expires_at' => $support->expires_at,
                    'bank_accounts' => config('moota.bank_accounts')
                ]);

            } catch (\Exception $e) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage()
                ], 500);
            }
        }

        // Midtrans Logic
        $midtransDemoMode = filter_var($event->payment_config['midtrans_demo_mode'] ?? null, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;

        // Configure Midtrans
        Config::$serverKey = $midtransDemoMode ? config('midtrans.server_key_sandbox') : config('midtrans.server_key');
        Config::$isProduction = ! $midtransDemoMode;
        Config::$isSanitized = true;
        Config::$is3ds = true;

        $orderId = 'SUPPORT-' . $support->id . '-' . time();
        $support->midtrans_order_id = $orderId;
        $support->save();

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => (int) $support->nominal,
            ],
            'customer_details' => [
                'first_name' => $support->supporter_name,
                'phone' => $support->supporter_phone,
            ],
            'item_details' => [
                [
                    'id' => 'SUPPORT-' . $support->participant_id,
                    'price' => (int) $support->nominal,
                    'quantity' => 1,
                    'name' => 'Dukungan untuk ' . $support->participant->name,
                ]
            ]
        ];

        try {
            $snapToken = Snap::getSnapToken($params);
            $support->snap_token = $snapToken;
            $support->save();

            return response()->json([
                'success' => true,
                'payment_method' => 'midtrans',
                'snap_token' => $snapToken,
                'support_id' => $support->id
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get participants for Latbar event with caching
     */
    private function getLatbarParticipants(Event $event)
    {
        // Cache for 60 seconds to reduce DB load on high traffic
        // Using a short cache time because new registrations need to appear relatively quickly
        return Cache::remember('event_participants_' . $event->id, 60, function () use ($event) {
            return \App\Models\Participant::withSum(['supports as total_support' => function($q) {
                    $q->where('status', 'paid');
                }], 'nominal')
                ->select([
                    'id',
                    'name',
                    'email',
                    'target_time',
                    'result_time_ms',
                    'photo',
                    'address',
                    'isApproved',
                    'created_at',
                ])
                ->whereHas('transaction', function ($q) use ($event) {
                    $q->where('event_id', $event->id)
                      ->whereIn('payment_status', ['paid', 'settlement', 'capture', 'pending', 'cod']);
                })
                ->when($event->registration_open_at, function ($q) use ($event) {
                    $q->where('created_at', '>=', $event->registration_open_at);
                })
                ->orderBy('created_at', 'desc')
                ->get();
        });
    }

    private function getLatbarStats(Event $event)
    {
        $baseQuery = \App\Models\Participant::whereHas('transaction', function ($q) use ($event) {
            $q->where('event_id', $event->id);
        })->when($event->registration_open_at, function ($q) use ($event) {
            $q->where('created_at', '>=', $event->registration_open_at);
        });

        $codQuery = (clone $baseQuery)->whereHas('transaction', function ($q) {
            $q->where('payment_status', 'cod');
        });

        $paidQuery = (clone $baseQuery)->whereHas('transaction', function ($q) {
            $q->whereIn('payment_status', ['paid', 'settlement', 'capture']);
        });

        return [
            'codCount' => $codQuery->clone()->count(),
            'paidCount' => $paidQuery->clone()->count(),
            'codNames' => $codQuery->clone()->orderBy('created_at', 'desc')->limit(10)->get(['name']),
            'paidNames' => $paidQuery->clone()->orderBy('created_at', 'desc')->limit(10)->get(['name']),
        ];
    }
}
