<?php

namespace App\Http\Controllers;

use App\Models\Challenge;
use App\Models\ChallengeClueSubmission;
use App\Models\ChallengeParticipant;
use App\Models\ChallengeSponsor;
use App\Models\WalletTopup;
use App\Services\ChallengeDepositService;
use App\Services\ChallengeStravaSyncService;
use App\Services\MidtransService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PublicChallengeController extends Controller
{
    public function __construct(
        protected ChallengeDepositService $depositService,
        protected ChallengeStravaSyncService $stravaSyncService,
        protected MidtransService $midtransService
    ) {}

    public function index(Request $request)
    {
        $statusFilter = trim((string) $request->query('status', ''));
        $typeFilter = trim((string) $request->query('type', ''));
        $dateFrom = trim((string) $request->query('date_from', ''));
        $dateTo = trim((string) $request->query('date_to', ''));
        $sort = trim((string) $request->query('sort', 'newest'));
        $search = trim((string) $request->query('q', ''));

        $applyFilters = function (Builder $query) use ($typeFilter, $dateFrom, $dateTo, $search, $sort) {
            if (in_array($typeFilter, [Challenge::TYPE_DISTANCE, Challenge::TYPE_CLUE_HUNT, Challenge::TYPE_STREAK], true)) {
                $query->where('type', $typeFilter);
            }
            if ($dateFrom !== '') {
                $query->whereDate('end_date', '>=', $dateFrom);
            }
            if ($dateTo !== '') {
                $query->whereDate('start_date', '<=', $dateTo);
            }
            if ($search !== '') {
                $query->where('title', 'like', '%'.$search.'%');
            }

            if ($sort === 'most_participants') {
                $query->orderByDesc('participants_count')->orderByDesc('start_date');
            } elseif ($sort === 'biggest_prize') {
                $query->orderByDesc('prize_pool_total')->orderByDesc('start_date');
            } else {
                $query->orderByDesc('created_at');
            }
        };

        $showActiveSection = $statusFilter === '' || $statusFilter === 'active';
        $showArchivedSection = $statusFilter === '' || $statusFilter === 'finished';

        $activeChallenges = $showActiveSection
            ? Challenge::query()
                ->published()
                ->activeListing()
                ->with(['sponsors' => fn ($q) => $q->select(['id', 'challenge_id', 'name', 'logo_url', 'tier', 'website_url', 'sort_order'])])
                ->tap($applyFilters)
                ->paginate(9, ['*'], 'active_page')
                ->withQueryString()
            : null;

        $archivedChallenges = $showArchivedSection
            ? Challenge::query()
                ->published()
                ->archivedListing()
                ->with(['sponsors' => fn ($q) => $q->select(['id', 'challenge_id', 'name', 'logo_url', 'tier', 'website_url', 'sort_order'])])
                ->tap($applyFilters)
                ->paginate(9, ['*'], 'archive_page')
                ->withQueryString()
            : null;

        $joinedChallengeIds = [];
        if (auth()->check()) {
            $joinedChallengeIds = ChallengeParticipant::query()
                ->where('user_id', auth()->id())
                ->pluck('challenge_id')
                ->all();
        }

        $totalVisible = ($activeChallenges?->total() ?? 0) + ($archivedChallenges?->total() ?? 0);

        $viewData = [
            'activeChallenges' => $activeChallenges,
            'archivedChallenges' => $archivedChallenges,
            'joinedChallengeIds' => $joinedChallengeIds,
            'totalVisible' => $totalVisible,
            'filters' => [
                'status' => $statusFilter,
                'type' => $typeFilter,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'sort' => $sort,
                'q' => $search,
            ],
        ];

        if ($request->expectsJson() || $request->boolean('partial')) {
            return response()->json([
                'success' => true,
                'total_visible' => $totalVisible,
                'html' => view('challenges.partials.listing-sections', $viewData)->render(),
            ]);
        }

        $featuredChallenge = Challenge::query()
            ->published()
            ->activeListing()
            ->with(['sponsors' => fn ($q) => $q->select(['id', 'challenge_id', 'name', 'logo_url', 'tier', 'website_url', 'sort_order'])])
            ->orderByDesc('is_featured')
            ->orderByDesc('participants_count')
            ->orderByDesc('start_date')
            ->first();

        if (! $featuredChallenge) {
            $featuredChallenge = Challenge::query()
                ->published()
                ->with(['sponsors' => fn ($q) => $q->select(['id', 'challenge_id', 'name', 'logo_url', 'tier', 'website_url', 'sort_order'])])
                ->orderByDesc('is_featured')
                ->latest('created_at')
                ->first();
        }

        $homeStats = Cache::remember('challenge:home:stats', 60, function () {
            $totalParticipants = (int) Challenge::query()->published()->sum('participants_count');
            $activeCount = (int) Challenge::query()->published()->activeListing()->count();
            $totalPrizePool = (int) Challenge::query()->published()->activeListing()->sum('prize_pool_total');
            $totalDistanceKm = (float) ChallengeParticipant::query()
                ->where('status', '!=', ChallengeParticipant::STATUS_DISQUALIFIED)
                ->whereHas('challenge', fn (Builder $q) => $q->published()->where('type', Challenge::TYPE_DISTANCE))
                ->sum('progress_value');

            $sponsors = ChallengeSponsor::query()
                ->whereHas('challenge', fn (Builder $q) => $q->published())
                ->orderByRaw("FIELD(tier, 'utama', 'pendukung', 'mitra')")
                ->orderBy('sort_order')
                ->limit(12)
                ->get()
                ->unique(fn ($s) => strtolower(trim((string) $s->name)))
                ->values();

            $recentRunners = ChallengeParticipant::query()
                ->with(['user:id,name,avatar', 'challenge:id,title,type,target_value'])
                ->where('status', '!=', ChallengeParticipant::STATUS_DISQUALIFIED)
                ->whereHas('challenge', fn (Builder $q) => $q->published())
                ->orderByDesc('progress_value')
                ->orderByDesc('joined_at')
                ->limit(4)
                ->get();

            $avatars = $recentRunners->map(function (ChallengeParticipant $p) {
                $av = $p->user?->avatar;
                if ($av && ! str_starts_with($av, 'http') && ! str_starts_with($av, '/')) {
                    $av = asset('storage/'.$av);
                }

                return [
                    'name' => $p->user?->name ?? 'Runner',
                    'avatar' => $av,
                ];
            })->all();

            $highlights = $recentRunners->take(3)->map(function (ChallengeParticipant $p) {
                $ch = $p->challenge;
                $av = $p->user?->avatar;
                if ($av && ! str_starts_with($av, 'http') && ! str_starts_with($av, '/')) {
                    $av = asset('storage/'.$av);
                }
                $badge = $ch && $ch->type === Challenge::TYPE_DISTANCE
                    ? $ch->formatTargetNumber($p->progress_value).' KM'
                    : ($ch && $ch->type === Challenge::TYPE_STREAK
                        ? ((int) $p->progress_value).' Hari'
                        : ((int) $p->progress_value).' Clue');

                return [
                    'name' => $p->user?->name ?? 'Runner',
                    'avatar' => $av,
                    'subtitle' => $ch?->title ?? 'RuangLari Challenge',
                    'metric' => $badge,
                ];
            })->all();

            return [
                'total_participants' => $totalParticipants,
                'active_count' => $activeCount,
                'total_prize_pool' => $totalPrizePool,
                'total_distance_km' => round($totalDistanceKm, 1),
                'sponsors' => $sponsors,
                'avatars' => $avatars,
                'highlights' => $highlights,
            ];
        });

        $viewData['featuredChallenge'] = $featuredChallenge;
        $viewData['homeStats'] = $homeStats;

        return view('challenges.index', $viewData);
    }

    public function show(Request $request, string $slug)
    {
        $challenge = Challenge::query()
            ->where('slug', $slug)
            ->when(! auth()->user()?->isAdmin(), fn (Builder $q) => $q->published())
            ->with(['sponsors'])
            ->firstOrFail();

        $effectiveStatus = $challenge->effective_status;
        $showLeaderboard = in_array($effectiveStatus, [Challenge::STATUS_ACTIVE, Challenge::STATUS_FINISHED, Challenge::STATUS_CLOSED], true);

        $leaderboard = $showLeaderboard
            ? Cache::remember("challenge:leaderboard:top10:{$challenge->id}", 60, function () use ($challenge) {
                return $this->buildLeaderboardQuery($challenge)
                    ->limit(10)
                    ->get()
                    ->map(fn (ChallengeParticipant $p, int $idx) => $this->formatPublicLeaderboardRow($p, $challenge, $idx + 1))
                    ->all();
            })
            : [];

        $user = auth()->user();
        $myParticipation = null;
        $myStravaActivities = collect();
        $myClueSubmissions = collect();
        $walletBalance = 0;
        $stravaConnected = false;

        if ($user) {
            $wallet = $this->depositService->getOrCreateWallet($user);
            $walletBalance = (int) floor((float) $wallet->balance);
            $stravaConnected = ! empty($user->strava_access_token) && ! str_contains((string) $user->strava_access_token, 'dummy');

            $myParticipation = ChallengeParticipant::query()
                ->where('challenge_id', $challenge->id)
                ->where('user_id', $user->id)
                ->with(['clueSubmissions'])
                ->first();

            if ($myParticipation) {
                $myParticipation->setRelation('challenge', $challenge);
                $myStravaActivities = $this->stravaSyncService->getRunnerChallengeActivities($myParticipation);
                $myClueSubmissions = $myParticipation->clueSubmissions;
            }
        }

        $sponsorsByTier = [
            'utama' => $challenge->sponsors->where('tier', 'utama')->values(),
            'pendukung' => $challenge->sponsors->where('tier', 'pendukung')->values(),
            'mitra' => $challenge->sponsors->where('tier', 'mitra')->values(),
        ];

        $prizeDistribution = is_array($challenge->prize_distribution) ? $challenge->prize_distribution : [];
        usort($prizeDistribution, fn ($a, $b) => ((int) ($a['rank'] ?? 999)) <=> ((int) ($b['rank'] ?? 999)));

        $landingData = $challenge->resolvedLandingData();

        $challengeMetrics = Cache::remember("challenge:metrics:{$challenge->id}", 60, function () use ($challenge) {
            $baseQuery = ChallengeParticipant::query()
                ->where('challenge_id', $challenge->id)
                ->where('status', '!=', ChallengeParticipant::STATUS_DISQUALIFIED);

            $totalValid = (int) (clone $baseQuery)->count();
            $completedCount = (int) (clone $baseQuery)->where('status', ChallengeParticipant::STATUS_COMPLETED)->count();
            $totalProgress = (float) (clone $baseQuery)->sum('progress_value');

            $topParticipants = $this->buildLeaderboardQuery($challenge)
                ->limit(4)
                ->get();

            $avatars = $topParticipants->map(function (ChallengeParticipant $p) {
                $av = $p->user?->avatar;
                if ($av && ! str_starts_with($av, 'http') && ! str_starts_with($av, '/')) {
                    $av = asset('storage/'.$av);
                }

                return [
                    'name' => $p->user?->name ?? 'Runner',
                    'avatar' => $av,
                ];
            })->all();

            $highlights = $topParticipants->take(3)->map(function (ChallengeParticipant $p, int $idx) use ($challenge) {
                $row = $this->formatPublicLeaderboardRow($p, $challenge, $idx + 1);

                return [
                    'name' => $row['name'],
                    'avatar' => $row['avatar'],
                    'subtitle' => $row['is_completed'] ? 'Finisher terverifikasi' : ('Progress '.$row['progress_percent'].'%'),
                    'metric' => $row['result_text'],
                ];
            })->all();

            $standout = null;
            if ($topParticipants->isNotEmpty()) {
                $first = $topParticipants->first();
                $firstRow = $this->formatPublicLeaderboardRow($first, $challenge, 1);
                $standout = [
                    'name' => $firstRow['name'],
                    'avatar' => $firstRow['avatar'],
                    'value' => $challenge->formatTargetNumber($first->progress_value),
                    'unit' => match ($challenge->type) {
                        Challenge::TYPE_DISTANCE => 'KM TERCATAT',
                        Challenge::TYPE_STREAK => 'HARI STREAK',
                        Challenge::TYPE_CLUE_HUNT => 'CLUE TERVERIFIKASI',
                        default => 'PROGRESS',
                    },
                    'result_text' => $firstRow['result_text'],
                    'is_completed' => $firstRow['is_completed'],
                ];
            }

            return [
                'total_valid' => $totalValid,
                'completed_count' => $completedCount,
                'completion_rate' => $totalValid > 0 ? (int) round(($completedCount / $totalValid) * 100) : 0,
                'total_progress' => round($totalProgress, 1),
                'avatars' => $avatars,
                'highlights' => $highlights,
                'standout' => $standout,
            ];
        });

        return view('challenges.show', [
            'challenge' => $challenge,
            'landingData' => $landingData,
            'challengeMetrics' => $challengeMetrics,
            'effectiveStatus' => $effectiveStatus,
            'showLeaderboard' => $showLeaderboard,
            'leaderboard' => $leaderboard,
            'sponsorsByTier' => $sponsorsByTier,
            'prizeDistribution' => $prizeDistribution,
            'myParticipation' => $myParticipation,
            'myStravaActivities' => $myStravaActivities,
            'myClueSubmissions' => $myClueSubmissions,
            'walletBalance' => $walletBalance,
            'stravaConnected' => $stravaConnected,
            'openJoinModal' => $request->boolean('open_join'),
        ]);
    }

    /**
     * Public paginated participants/leaderboard list (strictly exposes public leaderboard fields only).
     */
    public function participants(Request $request, string $slug)
    {
        $challenge = Challenge::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $paginator = $this->buildLeaderboardQuery($challenge)->paginate(20);
        $offset = ($paginator->currentPage() - 1) * $paginator->perPage();

        $rows = $paginator->getCollection()
            ->values()
            ->map(fn (ChallengeParticipant $p, int $idx) => $this->formatPublicLeaderboardRow($p, $challenge, $offset + $idx + 1))
            ->all();

        return response()->json([
            'success' => true,
            'data' => $rows,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function join(Request $request, string $slug)
    {
        $request->validate([
            'agree_terms' => ['required', 'accepted'],
        ], [
            'agree_terms.required' => 'Kamu wajib menyetujui syarat & ketentuan challenge.',
            'agree_terms.accepted' => 'Kamu wajib menyetujui syarat & ketentuan challenge.',
        ]);

        $challenge = Challenge::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $user = $request->user();
        $result = $this->depositService->joinWithDeposit($challenge, $user);

        if (! empty($result['ok'])) {
            $challenge->refresh();
            /** @var ChallengeParticipant $participant */
            $participant = $result['participant'];
            $participant->setRelation('challenge', $challenge);
            $wallet = $this->depositService->getOrCreateWallet($user);
            $detailUrl = route('challenges.show', $challenge->slug);

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'status' => 'joined',
                    'message' => 'Pendaftaran berhasil. Deposit komitmen telah diamankan di dompet.',
                    'redirect_url' => $detailUrl,
                    'participants_count' => (int) $challenge->participants_count,
                    'wallet_balance' => (int) floor((float) $wallet->balance),
                    'participant' => $this->formatParticipantState($participant, $challenge),
                ]);
            }

            return redirect($detailUrl)->with('success', 'Pendaftaran berhasil. Deposit komitmen telah diamankan di dompet.');
        }

        if (($result['code'] ?? '') === 'insufficient_balance') {
            $shortfall = max(1000, (int) ($result['shortfall'] ?? $challenge->deposit_amount));

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'code' => 'insufficient_balance',
                    'message' => $result['message'],
                    'balance' => $result['balance'] ?? 0,
                    'required' => $result['required'] ?? $challenge->deposit_amount,
                    'shortfall' => $shortfall,
                    'can_qris' => true,
                ], 422);
            }

            return back()->with('error', $result['message']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'code' => $result['code'] ?? 'join_failed',
                'message' => $result['message'] ?? 'Gagal bergabung ke challenge.',
            ], 422);
        }

        return back()->with('error', $result['message'] ?? 'Gagal bergabung ke challenge.');
    }

    /**
     * AJAX: Create direct Midtrans QRIS payment for shortfall/deposit when wallet balance is insufficient.
     */
    public function createQrisDeposit(Request $request, string $slug)
    {
        $request->validate([
            'agree_terms' => ['required', 'accepted'],
        ], [
            'agree_terms.required' => 'Kamu wajib menyetujui syarat & ketentuan challenge.',
            'agree_terms.accepted' => 'Kamu wajib menyetujui syarat & ketentuan challenge.',
        ]);

        $challenge = Challenge::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        if (! $challenge->isJoinOpen()) {
            return response()->json([
                'success' => false,
                'message' => 'Pendaftaran challenge ini sudah ditutup.',
            ], 422);
        }

        $user = $request->user();
        $alreadyJoined = ChallengeParticipant::query()
            ->where('challenge_id', $challenge->id)
            ->where('user_id', $user->id)
            ->first();

        if ($alreadyJoined) {
            $alreadyJoined->setRelation('challenge', $challenge);

            return response()->json([
                'success' => true,
                'status' => 'joined',
                'message' => 'Kamu sudah terdaftar pada challenge ini.',
                'participants_count' => (int) $challenge->participants_count,
                'participant' => $this->formatParticipantState($alreadyJoined, $challenge),
            ]);
        }

        $wallet = $this->depositService->getOrCreateWallet($user);
        $balance = (int) floor((float) $wallet->balance);
        $required = (int) $challenge->deposit_amount;
        $shortfall = max(0, $required - $balance);

        // Balance became sufficient in the meantime: join immediately
        if ($shortfall <= 0) {
            $joinResult = $this->depositService->joinWithDeposit($challenge, $user);
            if (! empty($joinResult['ok'])) {
                $challenge->refresh();
                $wallet->refresh();
                $p = $joinResult['participant'];
                $p->setRelation('challenge', $challenge);

                return response()->json([
                    'success' => true,
                    'status' => 'joined',
                    'message' => 'Saldo dompet mencukupi. Kamu berhasil terdaftar!',
                    'participants_count' => (int) $challenge->participants_count,
                    'wallet_balance' => (int) floor((float) $wallet->balance),
                    'participant' => $this->formatParticipantState($p, $challenge),
                ]);
            }

            return response()->json([
                'success' => false,
                'message' => $joinResult['message'] ?? 'Gagal mendaftar challenge.',
            ], 422);
        }

        $qrisAmount = max(1000, $shortfall);
        $payment = $this->midtransService->createQrisTopupTransaction(
            $user,
            $qrisAmount,
            'Deposit Challenge: '.$challenge->title
        );

        if (empty($payment['success'])) {
            return response()->json([
                'success' => false,
                'message' => $payment['message'] ?? 'Gagal membuat kode QRIS. Silakan coba lagi.',
            ], 422);
        }

        // Testing mode auto-settles immediately
        if (! empty($payment['paid'])) {
            $joinResult = $this->depositService->joinWithDeposit($challenge, $user);
            if (! empty($joinResult['ok'])) {
                $challenge->refresh();
                $wallet->refresh();
                $p = $joinResult['participant'];
                $p->setRelation('challenge', $challenge);

                return response()->json([
                    'success' => true,
                    'status' => 'joined',
                    'message' => 'Pembayaran QRIS berhasil dan pendaftaran challenge selesai.',
                    'participants_count' => (int) $challenge->participants_count,
                    'wallet_balance' => (int) floor((float) $wallet->balance),
                    'participant' => $this->formatParticipantState($p, $challenge),
                ]);
            }
        }

        $snapJsUrl = config('midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';

        return response()->json([
            'success' => true,
            'status' => 'pending',
            'channel' => $payment['channel'],
            'topup_id' => $payment['topup_id'],
            'order_id' => $payment['order_id'],
            'amount' => $payment['amount'],
            'qr_url' => $payment['qr_url'] ?? null,
            'qr_string' => $payment['qr_string'] ?? null,
            'snap_token' => $payment['snap_token'] ?? null,
            'redirect_url' => $payment['redirect_url'] ?? null,
            'expiry_time' => $payment['expiry_time'] ?? null,
            'client_key' => config('midtrans.client_key'),
            'snap_js_url' => $snapJsUrl,
            'status_url' => route('challenges.qris-status', ['slug' => $challenge->slug, 'topup' => $payment['topup_id']]),
        ]);
    }

    /**
     * AJAX polling endpoint: Checks QRIS payment status and auto-joins runner immediately upon settlement.
     */
    public function checkQrisDepositStatus(Request $request, string $slug, WalletTopup $topup)
    {
        $user = $request->user();
        if ((int) $topup->user_id !== (int) $user->id) {
            abort(403);
        }

        $challenge = Challenge::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $existing = ChallengeParticipant::query()
            ->where('challenge_id', $challenge->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->setRelation('challenge', $challenge);
            $wallet = $this->depositService->getOrCreateWallet($user);

            return response()->json([
                'success' => true,
                'status' => 'joined',
                'message' => 'Pembayaran QRIS terverifikasi. Kamu resmi terdaftar!',
                'participants_count' => (int) $challenge->participants_count,
                'wallet_balance' => (int) floor((float) $wallet->balance),
                'participant' => $this->formatParticipantState($existing, $challenge),
            ]);
        }

        $sync = $this->midtransService->syncTopupStatus($topup);

        if (! empty($sync['paid'])) {
            $joinResult = $this->depositService->joinWithDeposit($challenge, $user);
            $challenge->refresh();
            $wallet = $this->depositService->getOrCreateWallet($user);

            if (! empty($joinResult['ok'])) {
                $p = $joinResult['participant'];
                $p->setRelation('challenge', $challenge);

                return response()->json([
                    'success' => true,
                    'status' => 'joined',
                    'message' => 'Pembayaran QRIS diterima! Kamu langsung terdaftar di challenge.',
                    'participants_count' => (int) $challenge->participants_count,
                    'wallet_balance' => (int) floor((float) $wallet->balance),
                    'participant' => $this->formatParticipantState($p, $challenge),
                ]);
            }

            return response()->json([
                'success' => false,
                'status' => 'paid_but_join_failed',
                'message' => $joinResult['message'] ?? 'Saldo berhasil masuk dompet, namun pendaftaran gagal. Silakan coba klik Join kembali.',
                'wallet_balance' => (int) floor((float) $wallet->balance),
            ], 422);
        }

        if (in_array($sync['status'], ['failed', 'expired', 'expire', 'deny', 'cancel'], true)) {
            return response()->json([
                'success' => false,
                'status' => 'expired',
                'message' => 'Kode QRIS sudah kedaluwarsa atau dibatalkan. Buat kode QRIS baru untuk melanjutkan.',
            ]);
        }

        return response()->json([
            'success' => true,
            'status' => 'pending',
            'message' => 'Menunggu pembayaran QRIS…',
        ]);
    }

    /**
     * Runner-owned Strava sync endpoint (enforces strict participation ownership).
     */
    public function syncMyProgress(Request $request, string $slug)
    {
        $challenge = Challenge::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        $participant = ChallengeParticipant::query()
            ->where('challenge_id', $challenge->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $participant) {
            abort(403, 'Kamu belum terdaftar pada challenge ini.');
        }

        if ($participant->status === ChallengeParticipant::STATUS_DISQUALIFIED) {
            return response()->json([
                'success' => false,
                'message' => 'Status partisipasi kamu didiskualifikasi.',
            ], 422);
        }

        if ($challenge->type !== Challenge::TYPE_CLUE_HUNT && empty($request->user()->strava_access_token)) {
            return response()->json([
                'success' => false,
                'message' => 'Hubungkan akun Strava kamu terlebih dahulu untuk sinkronisasi otomatis.',
                'strava_connect_url' => route('runner.strava.connect'),
            ], 422);
        }

        $updated = $this->stravaSyncService->evaluateParticipantProgress($participant, true);
        $this->stravaSyncService->recalculateLeaderboard($challenge);
        $updated->refresh();
        $updated->setRelation('challenge', $challenge);

        $activities = $this->stravaSyncService->getRunnerChallengeActivities($updated)
            ->map(fn ($act) => [
                'name' => $act->name ?: 'Aktivitas Lari',
                'date_label' => $act->start_date?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
                'distance_km' => number_format(((float) $act->distance_m) / 1000, 2),
                'duration_label' => gmdate(((int) $act->moving_time_s) >= 3600 ? 'H:i:s' : 'i:s', max(0, (int) $act->moving_time_s)),
            ])
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Progress berhasil diperbarui dari Strava.',
            'participant' => $this->formatParticipantState($updated, $challenge),
            'activities' => $activities,
        ]);
    }

    /**
     * Clue Hunt proof submission (photo + optional Strava activity URL).
     */
    public function submitClue(Request $request, string $slug)
    {
        $challenge = Challenge::query()
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();

        if ($challenge->type !== Challenge::TYPE_CLUE_HUNT) {
            abort(404);
        }

        $participant = ChallengeParticipant::query()
            ->where('challenge_id', $challenge->id)
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $participant) {
            abort(403, 'Kamu belum terdaftar pada challenge ini.');
        }

        if ($participant->status === ChallengeParticipant::STATUS_DISQUALIFIED) {
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => 'Status partisipasi kamu didiskualifikasi.'], 422);
            }

            return back()->with('error', 'Status partisipasi kamu didiskualifikasi.');
        }

        $maxClues = max(1, (int) round((float) $challenge->target_value));
        $validated = $request->validate([
            'clue_index' => ['required', 'integer', 'min:1', 'max:'.$maxClues],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'strava_activity_url' => ['nullable', 'url', 'max:450'],
            'notes' => ['nullable', 'string', 'max:450'],
        ], [
            'photo.required' => 'Foto bukti di titik clue wajib diunggah.',
            'photo.image' => 'File bukti harus berupa gambar (JPG/PNG/WEBP).',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $alreadyApproved = ChallengeClueSubmission::query()
            ->where('participant_id', $participant->id)
            ->where('clue_index', (int) $validated['clue_index'])
            ->where('status', ChallengeClueSubmission::STATUS_APPROVED)
            ->exists();

        if ($alreadyApproved) {
            $msg = 'Clue #'.$validated['clue_index'].' sudah diverifikasi dan disetujui.';
            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return back()->with('error', $msg);
        }

        $photoPath = $request->file('photo')->store('challenges/clues/'.$challenge->id, 'public');

        $submission = ChallengeClueSubmission::create([
            'participant_id' => $participant->id,
            'clue_index' => (int) $validated['clue_index'],
            'photo_url' => $photoPath,
            'strava_activity_url' => $validated['strava_activity_url'] ?? null,
            'notes' => $validated['notes'] ?? null,
            'submitted_at' => now(),
            'status' => ChallengeClueSubmission::STATUS_PENDING,
        ]);

        if ($participant->status === ChallengeParticipant::STATUS_REGISTERED) {
            $participant->update(['status' => ChallengeParticipant::STATUS_IN_PROGRESS]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Bukti Clue #'.$validated['clue_index'].' berhasil dikirim dan menunggu verifikasi admin.',
                'submission' => [
                    'id' => $submission->id,
                    'clue_index' => $submission->clue_index,
                    'status' => $submission->status,
                    'photo_url' => $submission->resolved_photo_url,
                    'strava_activity_url' => $submission->strava_activity_url,
                    'submitted_at' => $submission->submitted_at?->timezone('Asia/Jakarta')->format('d M Y, H:i'),
                ],
            ]);
        }

        return back()->with('success', 'Bukti Clue #'.$validated['clue_index'].' berhasil dikirim dan menunggu verifikasi admin.');
    }

    private function formatParticipantState(ChallengeParticipant $participant, Challenge $challenge): array
    {
        $participant->setRelation('challenge', $challenge);

        return [
            'status' => $participant->status,
            'deposit_status' => $participant->deposit_status,
            'deposit_amount_paid' => (int) $participant->deposit_amount_paid,
            'progress_value' => (float) $participant->progress_value,
            'progress_percent' => $participant->progress_percent,
            'formatted_progress' => $participant->formatted_progress,
            'formatted_pace' => $participant->formatted_pace,
            'final_rank' => $participant->final_rank,
            'is_completed' => $participant->status === ChallengeParticipant::STATUS_COMPLETED,
            'is_disqualified' => $participant->status === ChallengeParticipant::STATUS_DISQUALIFIED,
        ];
    }

    private function buildLeaderboardQuery(Challenge $challenge): Builder
    {
        $query = ChallengeParticipant::query()
            ->with(['user:id,name,avatar'])
            ->where('challenge_id', $challenge->id)
            ->where('status', '!=', ChallengeParticipant::STATUS_DISQUALIFIED)
            ->orderByRaw("CASE WHEN status = 'completed' THEN 0 ELSE 1 END");

        if ($challenge->type === Challenge::TYPE_DISTANCE) {
            $query->orderByDesc('progress_value')
                ->orderByRaw('CASE WHEN best_pace_sec_per_km IS NULL THEN 999999 ELSE best_pace_sec_per_km END ASC')
                ->orderBy('joined_at');
        } elseif ($challenge->type === Challenge::TYPE_CLUE_HUNT) {
            $query->orderByDesc('progress_value')
                ->orderByRaw('CASE WHEN best_time_sec IS NULL THEN 999999999 ELSE best_time_sec END ASC')
                ->orderBy('joined_at');
        } else {
            $query->orderByDesc('progress_value')
                ->orderByRaw('CASE WHEN best_pace_sec_per_km IS NULL THEN 999999 ELSE best_pace_sec_per_km END ASC')
                ->orderBy('joined_at');
        }

        return $query;
    }

    private function formatPublicLeaderboardRow(ChallengeParticipant $p, Challenge $challenge, int $fallbackRank): array
    {
        $p->setRelation('challenge', $challenge);
        $resultText = match ($challenge->type) {
            Challenge::TYPE_DISTANCE => $challenge->formatTargetNumber($p->progress_value).' km'.($p->formatted_pace ? ' · '.$p->formatted_pace : ''),
            Challenge::TYPE_CLUE_HUNT => ((int) $p->progress_value).'/'.((int) round($challenge->target_value)).' Clue'.(! empty($p->final_result['completion_time_formatted']) ? ' · '.$p->final_result['completion_time_formatted'] : ''),
            Challenge::TYPE_STREAK => ((int) $p->progress_value).' Hari'.(! empty($p->final_result['total_distance_km']) ? ' · '.$challenge->formatTargetNumber($p->final_result['total_distance_km']).' km' : ''),
            default => (string) $p->progress_value,
        };

        $avatar = $p->user?->avatar;
        if ($avatar && ! str_starts_with($avatar, 'http') && ! str_starts_with($avatar, '/')) {
            $avatar = asset('storage/'.$avatar);
        }

        return [
            'rank' => $p->final_rank ?: $fallbackRank,
            'name' => $p->user?->name ?? 'Runner',
            'avatar' => $avatar,
            'status' => $p->status,
            'is_completed' => $p->status === ChallengeParticipant::STATUS_COMPLETED,
            'result_text' => $resultText,
            'progress_percent' => $p->progress_percent,
        ];
    }
}
