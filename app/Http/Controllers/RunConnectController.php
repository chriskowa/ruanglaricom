<?php

namespace App\Http\Controllers;

use App\Models\RunThread;
use App\Models\RunThreadParticipant;
use App\Models\RunThreadReport;
use App\Models\RunThreadMessage;
use App\Models\UserRating;
use App\Models\UserAchievement;
use App\Models\Notification;
use App\Models\Wallet;
use App\Models\WalletTopup;
use App\Models\WalletTransaction;
use App\Services\MidtransService;
use App\Jobs\SendRunConnectNotification;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\RateLimiter;

class RunConnectController extends Controller
{
    /**
     * Render the Run Connect Main Page.
     */
    public function index(Request $request)
    {
        $viewData = [
            'meta_image' => 'https://ruanglari.com/storage/blog/media/Eg6tJAZfqg7uRUqFufYDcPdFzd1uCJy1Uad4A2xg.webp'
        ];

        if ($request->has('thread')) {
            $threadParam = $request->query('thread');
            // Extract ID from slug format (e.g. "5-lari-pagi")
            $threadId = explode('-', $threadParam)[0];
            $thread = RunThread::find($threadId);
            
            if ($thread) {
                $viewData['meta_title'] = $thread->title . ' | Run Connect RuangLari';
                $viewData['meta_description'] = 'Jadwal Lari: ' . \Carbon\Carbon::parse($thread->start_date)->translatedFormat('l, d F Y') . ' jam ' . $thread->start_time . ' di ' . $thread->start_location_name . '. Jarak ' . $thread->run_distance_km . 'km.';
            }
        }

        $mapConfig = \App\Models\AppSettings::mapConfig();

        return Inertia::render('RunConnect', [
            'mapboxToken' => $mapConfig['mapbox_token'],
            'mapProvider' => $mapConfig['provider'],
            'mapOsmStyle' => $mapConfig['osm_style'],
            'recaptchaSiteKey' => config('services.recaptcha.site_key') ?: (env('RECAPTCHA_SITE_KEY_v3') ?: env('RECAPTCHA_SITE_KEY')),
            'auth' => [
                'user' => Auth::user(),
            ]
        ])->withViewData($viewData);
    }

    /**
     * Fetch nearby running threads with filters.
     */
    public function getThreads(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'radius' => 'nullable|numeric|in:1,3,5,10,25',
            'type' => 'nullable|string',
            'distance_filter' => 'nullable|string|in:3_5,5_10,10_15,15_plus',
            'pace_filter' => 'nullable|string|in:relaxed,7_plus,6_7,5_6,sub_5',
            'start_time_filter' => 'nullable|string|in:now,today,tonight,tomorrow_morning,weekend',
            'slot_available' => 'nullable|string',
            'beginner_friendly' => 'nullable|string',
            'women_friendly' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            \Illuminate\Support\Facades\Log::error('RunConnect Validation Failed: ', $validator->errors()->toArray());
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->has('start_date') && $request->has('start_time')) {
            try {
                $startDateTime = \Carbon\Carbon::parse($request->start_date . ' ' . $request->start_time);
                if ($startDateTime->lessThanOrEqualTo(now()->addMinutes(1))) {
                    return response()->json(['errors' => ['start_time' => ['Waktu mulai acara lari harus di masa depan (minimal 1 menit dari sekarang).']]], 422);
                }
            } catch (\Exception $e) {
                // Ignore parse errors, let standard validation handle it
            }
        }

        $query = RunThread::with(['creator', 'community:id,name,slug,logo', 'participants' => function($q) {
            $q->whereIn('status', ['joined', 'pending'])->with('user');
        }]);

        if ($request->filled('community_id')) {
            $query->where('community_id', (int) $request->community_id);
        }

        // Base criteria: exclude cancelled and completed threads, only future or current date threads
        $query->where('status', '!=', 'cancelled')
              ->where('status', '!=', 'completed')
              ->where('start_date', '>=', now()->toDateString());

        // Location-based filtering (Haversine)
        $hasCoords = $request->filled('latitude') && $request->filled('longitude');
        if ($hasCoords) {
            $lat = (float) $request->latitude;
            $lng = (float) $request->longitude;
            $radius = (float) $request->get('radius', 5);
            $query->closeTo($lat, $lng, $radius);
        }

        // Distance filter (Run Distance KM)
        if ($request->filled('distance_filter')) {
            $df = $request->distance_filter;
            if ($df === '3_5') {
                $query->whereBetween('run_distance_km', [3, 5]);
            } elseif ($df === '5_10') {
                $query->whereBetween('run_distance_km', [5, 10]);
            } elseif ($df === '10_15') {
                $query->whereBetween('run_distance_km', [10, 15]);
            } elseif ($df === '15_plus') {
                $query->where('run_distance_km', '>=', 15);
            }
        }

        // Pace filter
        if ($request->filled('pace_filter')) {
            $pf = $request->pace_filter;
            if ($pf === 'relaxed') {
                $query->where(function($q) {
                    $q->where('pace_min', '>=', '7:00')
                      ->orWhereNull('pace_min');
                });
            } elseif ($pf === '7_plus') {
                $query->where('pace_min', '>=', '7:00');
            } elseif ($pf === '6_7') {
                $query->where(function($q) {
                    $q->whereBetween('pace_min', ['6:00', '7:00'])
                      ->orWhereBetween('pace_max', ['6:00', '7:00']);
                });
            } elseif ($pf === '5_6') {
                $query->where(function($q) {
                    $q->whereBetween('pace_min', ['5:00', '6:00'])
                      ->orWhereBetween('pace_max', ['5:00', '6:00']);
                });
            } elseif ($pf === 'sub_5') {
                $query->where('pace_max', '<=', '5:00');
            }
        }

        // Start time filter
        if ($request->filled('start_time_filter')) {
            $stf = $request->start_time_filter;
            if ($stf === 'now') {
                $query->where('start_date', now()->toDateString())
                      ->where('start_time', '>=', now()->toTimeString())
                      ->where('start_time', '<=', now()->addHours(3)->toTimeString());
            } elseif ($stf === 'today') {
                $query->where('start_date', now()->toDateString());
            } elseif ($stf === 'tonight') {
                $query->where('start_date', now()->toDateString())
                      ->whereTime('start_time', '>=', '18:00:00');
            } elseif ($stf === 'tomorrow_morning') {
                $query->where('start_date', now()->addDay()->toDateString())
                      ->whereTime('start_time', '>=', '04:00:00')
                      ->whereTime('start_time', '<=', '11:00:00');
            } elseif ($stf === 'weekend') {
                $query->whereIn(\DB::raw('DAYOFWEEK(start_date)'), [1, 7]); // 1 = Sunday, 7 = Saturday
            }
        }

        // Tipe lari
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Slot available only
        if ($request->has('slot_available') && $request->slot_available === 'true') {
            $query->whereRaw('(SELECT COUNT(*) FROM run_thread_participants WHERE run_thread_participants.run_thread_id = run_threads.id AND run_thread_participants.status = "joined") < quota');
        }

        // Beginner friendly
        if ($request->has('beginner_friendly') && $request->beginner_friendly === 'true') {
            $query->where('is_beginner_friendly', true);
        }

        // Women friendly
        if ($request->has('women_friendly') && $request->women_friendly === 'true') {
            $query->where('is_women_friendly', true);
        }

        // Filter Host Gender (Male / Female)
        if ($request->filled('host_gender')) {
            $query->whereHas('creator', function($q) use ($request) {
                $q->where('gender', $request->host_gender);
            });
        }

        // Filter Host Age Range
        if ($request->filled('host_age_range')) {
            $range = $request->host_age_range;
            if ($range === 'under_20') {
                $maxDate = now()->subYears(20)->toDateString();
                $query->whereHas('creator', function($q) use ($maxDate) {
                    $q->where('date_of_birth', '>', $maxDate);
                });
            } elseif ($range === '20_30') {
                $minDate = now()->subYears(20)->toDateString();
                $maxDate = now()->subYears(31)->toDateString();
                $query->whereHas('creator', function($q) use ($minDate, $maxDate) {
                    $q->whereBetween('date_of_birth', [$maxDate, $minDate]);
                });
            } elseif ($range === '30_40') {
                $minDate = now()->subYears(30)->toDateString();
                $maxDate = now()->subYears(41)->toDateString();
                $query->whereHas('creator', function($q) use ($minDate, $maxDate) {
                    $q->whereBetween('date_of_birth', [$maxDate, $minDate]);
                });
            } elseif ($range === 'above_40') {
                $minDate = now()->subYears(40)->toDateString();
                $query->whereHas('creator', function($q) use ($minDate) {
                    $q->where('date_of_birth', '<', $minDate);
                });
            }
        }

        // Ordering & Pagination
        if ($hasCoords) {
            $query->orderBy('distance', 'asc');
        } else {
            $query->orderBy('start_date', 'asc')->orderBy('start_time', 'asc');
        }

        $threads = $query->paginate(20);

        return response()->json($threads);
    }

    /**
     * Get a specific thread detail.
     */
    public function showThread($id)
    {
        $thread = RunThread::with(['creator', 'community:id,name,slug,logo', 'participants' => function($q) {
            $q->whereIn('status', ['joined', 'pending'])->with('user');
        }])->findOrFail($id);

        return response()->json($thread);
    }

    /**
     * Create a new running thread.
     */
    public function storeThread(Request $request)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Anda harus login untuk membuat thread.'], 401);
        }

        // Simple rate limiting to prevent spam (only enforced in production)
        $rateLimitKey = 'create-run-thread:' . Auth::id();
        if (app()->environment('production') && RateLimiter::tooManyAttempts($rateLimitKey, 5)) {
            return response()->json(['message' => 'Terlalu banyak membuat thread. Silakan coba beberapa saat lagi.'], 429);
        }
        RateLimiter::hit($rateLimitKey, 3600); // 5 per hour

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'type' => 'required|string|in:Casual Run,Long Run,Speed Session,Recovery Run,Race Prep,Community Run',
            'run_distance_km' => 'required|numeric|min:0.5|max:100',
            'pace_min' => 'nullable|string|max:10',
            'pace_max' => 'nullable|string|max:10',
            'start_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|string',
            'start_location_name' => 'required|string|max:150',
            'start_latitude' => 'required|numeric|between:-90,90',
            'start_longitude' => 'required|numeric|between:-180,180',
            'route_url' => 'nullable|url|max:255',
            'quota' => 'required|integer|min:2|max:100',
            'entry_fee' => 'nullable|integer|min:0|max:5000000',
            'visibility' => 'required|string|in:public,community',
            'community_id' => 'nullable|integer|exists:communities,id',
            'is_beginner_friendly' => 'boolean',
            'is_women_friendly' => 'boolean',            'is_recurring' => 'boolean',
            'notes' => 'nullable|string|max:500',
            'gpx_file' => 'nullable|file|max:5120',
        ]);

        if ($validator->fails()) {
            \Illuminate\Support\Facades\Log::error('RunConnect Validation Failed: ', $validator->errors()->toArray());
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->has('start_date') && $request->has('start_time')) {
            try {
                $startDateTime = \Carbon\Carbon::parse($request->start_date . ' ' . $request->start_time);
                if ($startDateTime->lessThanOrEqualTo(now()->addMinutes(1))) {
                    return response()->json(['errors' => ['start_time' => ['Waktu mulai acara lari harus di masa depan (minimal 1 menit dari sekarang).']]], 422);
                }
            } catch (\Exception $e) {
                // Ignore parse errors, let standard validation handle it
            }
        }

        $data = $validator->validated();
        if (!empty($data['community_id'])) {
            $ownsCommunity = \App\Models\Community::where('id', $data['community_id'])
                ->where('owner_user_id', Auth::id())
                ->exists();
            if (!$ownsCommunity && Auth::user()->role !== 'admin') {
                unset($data['community_id']);
            }
        }
        $data['creator_id'] = Auth::id();
        $data['status'] = 'open';
        $data['entry_fee'] = (int) ($data['entry_fee'] ?? 0);

        // Extract gpx_file from data before creating
        $gpxFile = null;
        if ($request->hasFile('gpx_file')) {
            $gpxFile = $request->file('gpx_file');
            unset($data['gpx_file']);
        }

        $thread = RunThread::create($data);

        // Store GPX file if provided
        if ($gpxFile) {
            $path = $gpxFile->store('gpx', 'public');
            $thread->update(['gpx_file_path' => '/storage/' . $path]);
        }

        // Creator automatically joins the thread
        RunThreadParticipant::create([
            'run_thread_id' => $thread->id,
            'user_id' => Auth::id(),
            'status' => 'joined',
            'joined_at' => now(),
        ]);

        // Gamification: Create Thread
        $user = Auth::user();
        $createPts = \App\Models\PointRedemption::reward('create_thread');
        if ($createPts > 0) {
            UserAchievement::create([
                'user_id' => $user->id,
                'activity_type' => 'create_thread',
                'points' => $createPts,
                'reference_id' => (string) $thread->id,
            ]);
            $user->increment('run_points', $createPts);
        }

        return response()->json([
            'message' => 'Running thread berhasil dibuat!',
            'thread' => $thread->load(['creator', 'participants.user'])
        ], 201);
    }

    /**
     * Join an open running thread.
     */
    public function joinThread($id)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
        }

        $userId = Auth::id();
        $thread = RunThread::with('participants')->findOrFail($id);

        if ($thread->status !== 'open') {
            return response()->json(['message' => 'Thread lari ini sudah dimulai, penuh, atau dibatalkan.'], 422);
        }

        // Prevent joining if user is the creator
        if ((int)$thread->creator_id === (int)$userId) {
            return response()->json(['message' => 'Anda tidak dapat bergabung ke thread buatan sendiri.'], 422);
        }

        // Check if user is hosting another thread within 2 hours of this thread's start time
        $targetDateTime = \Carbon\Carbon::parse($thread->start_date->format('Y-m-d') . ' ' . $thread->start_time);
        $hostConflict = RunThread::where('creator_id', $userId)
            ->where('status', '!=', 'cancelled')
            ->where('status', '!=', 'completed')
            ->get()
            ->filter(function($t) use ($targetDateTime) {
                $tDateTime = \Carbon\Carbon::parse($t->start_date->format('Y-m-d') . ' ' . $t->start_time);
                return $tDateTime->diffInHours($targetDateTime) <= 2;
            })->first();

        if ($hostConflict) {
            return response()->json(['message' => 'Anda tidak bisa bergabung karena Anda menjadi host di lari lain (rentang waktu 2 jam).'], 422);
        }

        // Check quota
        $joinedCount = $thread->participants->where('status', 'joined')->count();
        if ($joinedCount >= $thread->quota) {
            // Update status to full
            $thread->update(['status' => 'full']);
            return response()->json(['message' => 'Kuota lari ini sudah penuh.'], 422);
        }

        // Check if user is already joined
        $existing = RunThreadParticipant::where('run_thread_id', $id)
            ->where('user_id', $userId)
            ->first();

        $entryFee = (int) ($thread->entry_fee ?? 0);
        $paymentErrorResponse = null;

        if ($entryFee > 0) {
            DB::transaction(function () use ($thread, $id, $userId, $existing, $entryFee, $joinedCount, &$paymentErrorResponse) {
                $runnerWallet = Wallet::firstOrCreate(
                    ['user_id' => $userId],
                    ['balance' => 0, 'locked_balance' => 0]
                );
                $runnerWallet = Wallet::where('id', $runnerWallet->id)->lockForUpdate()->first();

                $balanceBefore = (float) $runnerWallet->balance;
                if ($balanceBefore < $entryFee) {
                    $paymentErrorResponse = response()->json([
                        'requires_topup' => true,
                        'entry_fee' => $entryFee,
                        'balance' => $balanceBefore,
                        'shortfall' => $entryFee - $balanceBefore,
                        'wallet_url' => route('wallet.index'),
                        'message' => 'Saldo Dompet RuangLari kurang (Rp ' . number_format($balanceBefore, 0, ',', '.') . '). Top-up minimal Rp ' . number_format($entryFee - $balanceBefore, 0, ',', '.') . ' untuk ikut sesi ini.',
                    ], 402);
                    return;
                }

                $balanceAfter = $balanceBefore - $entryFee;
                $runnerWallet->update(['balance' => $balanceAfter]);

                $debitTx = WalletTransaction::create([
                    'wallet_id' => $runnerWallet->id,
                    'type' => 'run_thread_entry',
                    'amount' => -$entryFee,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'status' => 'completed',
                    'reference_type' => RunThread::class,
                    'reference_id' => $thread->id,
                    'description' => 'Biaya sesi RunConnect: ' . $thread->title,
                    'metadata' => ['run_thread_id' => $thread->id, 'entry_fee' => $entryFee],
                    'processed_at' => now(),
                ]);

                $platformFee = RunThread::calculatePlatformFee($entryFee);
                $netAmount = max(0, $entryFee - $platformFee);

                $hostWallet = Wallet::firstOrCreate(
                    ['user_id' => $thread->creator_id],
                    ['balance' => 0, 'locked_balance' => 0]
                );
                $hostWallet = Wallet::where('id', $hostWallet->id)->lockForUpdate()->first();
                $hostBefore = (float) $hostWallet->balance;
                $hostAfter = $hostBefore + $netAmount;
                $hostWallet->update(['balance' => $hostAfter]);

                WalletTransaction::create([
                    'wallet_id' => $hostWallet->id,
                    'type' => 'run_thread_income',
                    'amount' => $netAmount,
                    'balance_before' => $hostBefore,
                    'balance_after' => $hostAfter,
                    'status' => 'completed',
                    'reference_type' => RunThread::class,
                    'reference_id' => $thread->id,
                    'description' => 'Pemasukan sesi RunConnect (' . Auth::user()->name . '): ' . $thread->title,
                    'metadata' => [
                        'run_thread_id' => $thread->id,
                        'participant_user_id' => $userId,
                        'gross_amount' => $entryFee,
                        'platform_fee' => $platformFee,
                        'net_amount' => $netAmount,
                    ],
                    'processed_at' => now(),
                ]);

                $attrs = [
                    'status' => 'joined',
                    'joined_at' => now(),
                    'paid_amount' => $entryFee,
                    'platform_fee' => $platformFee,
                    'net_amount' => $netAmount,
                    'payment_status' => 'paid',
                    'wallet_transaction_id' => $debitTx->id,
                ];

                if ($existing) {
                    $existing->update($attrs);
                } else {
                    RunThreadParticipant::create(array_merge([
                        'run_thread_id' => $id,
                        'user_id' => $userId,
                    ], $attrs));
                }

                if ($joinedCount + 1 >= $thread->quota) {
                    $thread->update(['status' => 'full']);
                }
            });

            if ($paymentErrorResponse) {
                return $paymentErrorResponse;
            }

            SendRunConnectNotification::dispatch(
                $thread->creator_id,
                'run_connect_paid_join',
                'Peserta Baru Terdaftar',
                Auth::user()->name . ' telah membayar via Dompet RuangLari dan bergabung ke sesi: ' . $thread->title,
                'RunThread',
                $thread->id
            );

            return response()->json([
                'message' => 'Pembayaran via Dompet RuangLari berhasil! Kamu resmi terdaftar di sesi ini.',
                'thread' => $thread->fresh()->load(['creator', 'participants' => function($q) {
                    $q->whereIn('status', ['joined', 'pending'])->with('user');
                }])
            ]);
        }

        if ($existing) {
            if ($existing->status === 'joined') {
                return response()->json(['message' => 'Anda sudah bergabung dengan lari ini.'], 422);
            }
            if ($existing->status === 'pending') {
                return response()->json(['message' => 'Permintaan bergabung Anda sedang diproses oleh host.'], 422);
            }
            // Update back to pending
            $existing->update([
                'status' => 'pending',
                'joined_at' => null
            ]);
        } else {
            RunThreadParticipant::create([
                'run_thread_id' => $id,
                'user_id' => $userId,
                'status' => 'pending',
                'joined_at' => null
            ]);
        }

        // Create join request notification for the thread creator
        if ((int)$thread->creator_id !== (int)$userId) {
            SendRunConnectNotification::dispatch(
                $thread->creator_id,
                'run_connect_request',
                'Permintaan Bergabung',
                Auth::user()->name . ' ingin bergabung ke running thread Anda: ' . $thread->title,
                'RunThread',
                $thread->id
            );
        }

        return response()->json([
            'message' => 'Permintaan bergabung berhasil dikirim ke host!',
            'thread' => $thread->load(['creator', 'participants' => function($q) {
                $q->whereIn('status', ['joined', 'pending'])->with('user');
            }])
        ]);
    }

    /**
     * Leave a running thread.
     */
    public function leaveThread($id)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
        }

        $userId = Auth::id();
        $thread = RunThread::findOrFail($id);

        // Creator cannot leave their own thread, they must cancel/delete it
        if ((int)$thread->creator_id === (int)$userId) {
            return response()->json(['message' => 'Sebagai pembuat thread, Anda tidak bisa keluar. Anda bisa mengubah status lari menjadi batal.'], 422);
        }

        $participant = RunThreadParticipant::where('run_thread_id', $id)
            ->where('user_id', $userId)
            ->whereIn('status', ['joined', 'pending'])
            ->first();

        if (!$participant) {
            return response()->json(['message' => 'Anda belum bergabung atau meminta bergabung dengan lari ini.'], 422);
        }

        if ($participant->payment_status === 'paid') {
            return response()->json(['message' => 'Sesi berbayar tidak bisa dibatalkan mandiri setelah pembayaran. Hubungi host/komunitas untuk bantuan.'], 422);
        }

        $oldStatus = $participant->status;
        $participant->update(['status' => 'left']);

        // Check if thread was full and is now open again
        if ($thread->status === 'full' && $oldStatus === 'joined') {
            $thread->update(['status' => 'open']);
        }

        // Notify host
        if ($oldStatus === 'joined') {
            SendRunConnectNotification::dispatch(
                $thread->creator_id,
                'run_connect_left',
                'Runner Keluar',
                Auth::user()->name . ' telah keluar dari thread lari Anda: ' . $thread->title,
                'RunThread',
                $thread->id
            );
        } else if ($oldStatus === 'pending') {
            SendRunConnectNotification::dispatch(
                $thread->creator_id,
                'run_connect_cancelled_request',
                'Permintaan Dibatalkan',
                Auth::user()->name . ' membatalkan permintaan gabung di thread lari Anda: ' . $thread->title,
                'RunThread',
                $thread->id
            );
        }

        $msg = $oldStatus === 'joined' ? 'Anda berhasil keluar dari program lari.' : 'Permintaan bergabung berhasil dibatalkan.';

        return response()->json([
            'message' => $msg,
            'thread' => $thread->load(['creator', 'participants' => function($q) {
                $q->whereIn('status', ['joined', 'pending'])->with('user');
            }])
        ]);
    }

    /**
     * Toggle check-in status for a participant by session host / community owner.
     */
    public function checkInParticipant(Request $request, $id, $participantId)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $thread = RunThread::with('community:id,owner_user_id')->findOrFail($id);
        $user = Auth::user();
        $isAuthorized = (int) $thread->creator_id === (int) $user->id
            || ($thread->community && (int) $thread->community->owner_user_id === (int) $user->id)
            || $user->role === 'admin';

        if (!$isAuthorized) {
            return response()->json(['message' => 'Anda tidak memiliki akses untuk melakukan check-in sesi ini.'], 403);
        }

        $participant = RunThreadParticipant::where('run_thread_id', $thread->id)
            ->where('id', $participantId)
            ->firstOrFail();

        if ($participant->checked_in_at) {
            $participant->update([
                'checked_in_at' => null,
                'checked_in_by' => null,
            ]);
        } else {
            $participant->update([
                'status' => 'joined',
                'joined_at' => $participant->joined_at ?? now(),
                'checked_in_at' => now(),
                'checked_in_by' => $user->id,
            ]);
        }

        return response()->json([
            'success' => true,
            'checked_in' => (bool) $participant->checked_in_at,
            'checked_in_at' => $participant->checked_in_at?->format('H:i'),
        ]);
    }

    /**
     * Create Midtrans Snap (QRIS & GoPay only) top-up for RunConnect paid session shortfall.
     */
    public function createSnapPayment(Request $request, $id, MidtransService $midtrans)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
        }

        $user = Auth::user();
        $thread = RunThread::with('participants')->findOrFail($id);
        $entryFee = (int) ($thread->entry_fee ?? 0);

        if ($entryFee <= 0 || $thread->status !== 'open') {
            return response()->json(['success' => false, 'message' => 'Sesi tidak tersedia untuk pembayaran.'], 422);
        }

        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0, 'locked_balance' => 0]
        );
        $shortfall = max(0, $entryFee - (int) floor((float) $wallet->balance));

        if ($shortfall === 0) {
            return $this->joinThread($id);
        }

        $payment = $midtrans->createSnapQrisGopayTopup($user, $shortfall, 'Sesi RunConnect: ' . $thread->title);

        if (empty($payment['success'])) {
            return response()->json([
                'success' => false,
                'message' => $payment['message'] ?? 'Gagal membuat transaksi Snap Midtrans.',
            ], 422);
        }

        if (!empty($payment['paid'])) {
            return $this->joinThread($id);
        }

        $snapJsUrl = config('midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';

        return response()->json([
            'success' => true,
            'snap_token' => $payment['snap_token'] ?? null,
            'snap_js_url' => $snapJsUrl,
            'client_key' => config('midtrans.client_key'),
            'topup_id' => $payment['topup_id'],
            'amount' => $payment['amount'],
            'verify_url' => route('api.run-connect.snap-verify', ['id' => $thread->id, 'topup' => $payment['topup_id']]),
        ]);
    }

    /**
     * Verify Midtrans Snap payment and auto-join RunConnect session upon settlement.
     */
    public function verifySnapPayment(Request $request, $id, WalletTopup $topup, MidtransService $midtrans)
    {
        if (!Auth::check() || (int) $topup->user_id !== (int) Auth::id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $sync = $midtrans->syncTopupStatus($topup);

        if (!empty($sync['paid'])) {
            return $this->joinThread($id);
        }

        return response()->json([
            'success' => false,
            'status' => $sync['status'] ?? 'pending',
            'message' => 'Pembayaran belum terkonfirmasi. Silakan selesaikan pembayaran QRIS/GoPay Anda.',
        ], 202);
    }

    /**
     * Report a running thread.
     */
    public function reportThread(Request $request, $id)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
        }

        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:100',
            'description' => 'nullable|string|max:300',
        ]);

        if ($validator->fails()) {
            \Illuminate\Support\Facades\Log::error('RunConnect Validation Failed: ', $validator->errors()->toArray());
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->has('start_date') && $request->has('start_time')) {
            try {
                $startDateTime = \Carbon\Carbon::parse($request->start_date . ' ' . $request->start_time);
                if ($startDateTime->lessThanOrEqualTo(now()->addMinutes(1))) {
                    return response()->json(['errors' => ['start_time' => ['Waktu mulai acara lari harus di masa depan (minimal 1 menit dari sekarang).']]], 422);
                }
            } catch (\Exception $e) {
                // Ignore parse errors, let standard validation handle it
            }
        }

        RunThreadReport::create([
            'run_thread_id' => $id,
            'reporter_id' => Auth::id(),
            'reason' => $request->reason,
            'description' => $request->description,
            'status' => 'pending'
        ]);

        return response()->json(['message' => 'Thread berhasil dilaporkan. Terima kasih atas laporan Anda.']);
    }

    /**
     * Random Match algorithm.
     */
    public function randomMatch(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'latitude' => 'required|numeric',
            'longitude' => 'required|numeric',
            'preferred_distance' => 'nullable|numeric', // target distance in km
            'preferred_pace' => 'nullable|string',      // e.g., '6:00', '5:30'
            'preferred_type' => 'nullable|string',      // e.g., 'Casual Run'
        ]);

        if ($validator->fails()) {
            \Illuminate\Support\Facades\Log::error('RunConnect Validation Failed: ', $validator->errors()->toArray());
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->has('start_date') && $request->has('start_time')) {
            try {
                $startDateTime = \Carbon\Carbon::parse($request->start_date . ' ' . $request->start_time);
                if ($startDateTime->lessThanOrEqualTo(now()->addMinutes(1))) {
                    return response()->json(['errors' => ['start_time' => ['Waktu mulai acara lari harus di masa depan (minimal 1 menit dari sekarang).']]], 422);
                }
            } catch (\Exception $e) {
                // Ignore parse errors, let standard validation handle it
            }
        }

        $lat = (float) $request->latitude;
        $lng = (float) $request->longitude;

        // Fetch open threads within 25km
        $threads = RunThread::with(['creator', 'participants' => function($q) {
            $q->where('status', 'joined')->with('user');
        }])
        ->where('status', 'open')
        ->where('start_date', '>=', now()->toDateString())
        ->closeTo($lat, $lng, 25)
        ->get();

        if ($threads->isEmpty()) {
            return response()->json([
                'message' => 'Tidak menemukan program lari terdekat yang cocok. Coba perlebar radius atau ubah kriteria.',
                'matches' => []
            ]);
        }

        $scoredThreads = $threads->map(function ($thread) use ($lat, $lng, $request) {
            $score = 0;

            // 1. Distance proximity (Max 40 points)
            // Less than 2km = 40 pts, 2-5km = 30 pts, 5-10km = 20 pts, 10-25km = 10 pts
            $distance = $thread->distance ?? 25.0;
            if ($distance <= 2) {
                $score += 40;
            } elseif ($distance <= 5) {
                $score += 30;
            } elseif ($distance <= 10) {
                $score += 20;
            } else {
                $score += 10;
            }

            // 2. Preferred Run Distance Match (Max 25 points)
            if ($request->filled('preferred_distance')) {
                $diff = abs($thread->run_distance_km - (float) $request->preferred_distance);
                if ($diff <= 1) {
                    $score += 25;
                } elseif ($diff <= 3) {
                    $score += 15;
                } elseif ($diff <= 5) {
                    $score += 5;
                }
            } else {
                $score += 15; // default moderate score
            }

            // 3. Preferred Run Type Match (Max 20 points)
            if ($request->filled('preferred_type') && $thread->type === $request->preferred_type) {
                $score += 20;
            } else {
                $score += 10;
            }

            // 4. Time Factor (Max 15 points)
            // If the run is today, give it a higher match score
            if ($thread->start_date->toDateString() === now()->toDateString()) {
                $score += 15;
            } else {
                $score += 8;
            }

            return [
                'thread' => $thread,
                'match_score' => min($score, 100),
                'distance' => round($distance, 1)
            ];
        });

        // Sort by match score descending
        $sorted = $scoredThreads->sortByDesc('match_score')->values()->take(3);

        return response()->json([
            'matches' => $sorted
        ]);
    }

    /**
     * Get chat messages for a thread
     */
    public function getMessages($id)
    {
        $thread = RunThread::findOrFail($id);
        
        // Ensure user is creator OR participant with status is joined
        $isAuthorized = Auth::check() && (
            (int) $thread->creator_id === (int) Auth::id() ||
            $thread->participants()->where('user_id', Auth::id())->where('status', 'joined')->exists()
        );
        if (!$isAuthorized) {
            return response()->json(['message' => 'Unauthorized. Anda harus bergabung dengan status disetujui terlebih dahulu.'], 403);
        }

        $messages = $thread->messages()->with('user:id,name,avatar')->orderBy('created_at', 'asc')->get();
        return response()->json(['messages' => $messages]);
    }

    /**
     * Send a chat message
     */
    public function sendMessage(Request $request, $id)
    {
        $request->validate(['message' => 'required|string|max:1000']);
        $thread = RunThread::findOrFail($id);

        $isAuthorized = Auth::check() && (
            (int) $thread->creator_id === (int) Auth::id() ||
            $thread->participants()->where('user_id', Auth::id())->where('status', 'joined')->exists()
        );
        if (!$isAuthorized) {
            return response()->json(['message' => 'Unauthorized. Anda harus bergabung dengan status disetujui terlebih dahulu.'], 403);
        }

        // Optional: lock chat if thread is passed H+1 (left out for simplicity here, can add later)

        $msg = $thread->messages()->create([
            'user_id' => Auth::id(),
            'message' => $request->message
        ]);

        broadcast(new \App\Events\RunThreadMessageSent($msg));

        // Send notifications to other participants (queued)
        $participantIds = $thread->users()->where('user_id', '!=', Auth::id())->pluck('user_id')->toArray();
        if (!empty($participantIds)) {
            SendRunConnectNotification::dispatch(
                $participantIds,
                'run_connect_message',
                'Pesan Baru',
                '[Chat] ' . Auth::user()->name . ': ' . $request->message,
                'RunThread',
                $thread->id
            );
        }

        return response()->json([
            'message' => 'Message sent',
            'data' => $msg->load('user:id,name,avatar')
        ]);
    }
    /**
     * Generate an AI description for a run thread
     */
    public function generateAiDescription(Request $request, \App\Services\OpenAiService $openAiService)
    {
        $request->validate([
            'title' => 'required|string|max:100',
            'type' => 'nullable|string',
            'distance' => 'nullable|numeric'
        ]);

        $title = $request->input('title');
        $type = $request->input('type', 'Casual Run');
        $distance = $request->input('distance', 0);
        
        $prompt = "Tolong buatkan deskripsi singkat, menarik, dan friendly untuk acara lari bersama (running thread). ";
        $prompt .= "Judul: {$title}. Tipe Lari: {$type}. ";
        if ($distance > 0) {
            $prompt .= "Jarak: {$distance} km. ";
        }
        $prompt .= "Tuliskan maksimal 300 karakter. Gunakan bahasa Indonesia kasual, semangat, mengundang orang ikut. Tidak perlu berlebihan, harus padat dan jelas.";
        
        $system = "Anda adalah asisten AI Ruang Lari yang bertugas menulis deskripsi acara lari yang asyik dan memotivasi. Dilarang menggunakan format markdown rumit, cukup teks biasa dengan enter/paragraf, dan gunakan emoji secukupnya.";
        
        try {
            $description = $openAiService->getAiResponseOrThrow($prompt, $system);
            
            // Clean markdown tags if OpenAI accidentally returns them
            $description = preg_replace('/^```(?:html|text)?\s*/i', '', $description);
            $description = preg_replace('/```$/', '', $description);
            $description = trim($description);
            
            return response()->json(['description' => $description]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Gagal generate AI: ' . $e->getMessage()], 500);
        }
    }


    /**
     * Upload GPX file for a thread (creator only)
     */
    public function uploadGpx(Request $request, $id)
    {
        $request->validate([
            'gpx_file' => 'required|file|max:5120' // max 5MB, removed mimes because gpx mime type varies
        ]);

        $thread = RunThread::findOrFail($id);
        
        if ((int)$thread->creator_id !== (int)Auth::id()) {
            return response()->json(['message' => 'Only the creator can upload GPX.'], 403);
        }

        // Delete old file if exists
        if ($thread->gpx_file_path) {
            $oldPath = str_replace('/storage/', '', $thread->gpx_file_path);
            \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
        }

        $path = $request->file('gpx_file')->store('gpx', 'public');
        $thread->update(['gpx_file_path' => '/storage/' . $path]);

        return response()->json(['message' => 'GPX file uploaded successfully.', 'path' => $thread->gpx_file_path]);
    }

    /**
     * Delete GPX file for a thread (creator only)
     */
    public function deleteGpx(Request $request, $id)
    {
        $thread = RunThread::findOrFail($id);
        
        if ((int)$thread->creator_id !== (int)Auth::id()) {
            return response()->json(['message' => 'Only the creator can delete GPX.'], 403);
        }

        if ($thread->gpx_file_path) {
            $oldPath = str_replace('/storage/', '', $thread->gpx_file_path);
            \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
            $thread->update(['gpx_file_path' => null]);
        }

        return response()->json(['message' => 'GPX file deleted successfully.']);
    }

    /**
     * Rate another user in the thread
     */
    public function rateThread(Request $request, $id)
    {
        $request->validate([
            'reviewee_id' => 'required|exists:users,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:500'
        ]);

        $thread = RunThread::findOrFail($id);
        $reviewerId = Auth::id();

        // Check if both are participants or thread creator
        $isReviewerParticipant = $thread->users()->where('user_id', $reviewerId)->exists() || (int)$thread->creator_id === (int)$reviewerId;
        $isRevieweeParticipant = $thread->users()->where('user_id', $request->reviewee_id)->exists() || (int)$thread->creator_id === (int)$request->reviewee_id;
        
        if (!$isReviewerParticipant || !$isRevieweeParticipant) {
            return response()->json(['message' => 'Both users must be participants of this thread.'], 403);
        }

        if ($reviewerId == $request->reviewee_id) {
            return response()->json(['message' => 'Cannot rate yourself.'], 400);
        }

        // Create or update rating
        UserRating::updateOrCreate(
            ['reviewer_id' => $reviewerId, 'reviewee_id' => $request->reviewee_id, 'run_thread_id' => $id],
            ['rating' => $request->rating, 'comment' => $request->comment]
        );

        // Update target user's aggregate rating
        $targetUser = \App\Models\User::find($request->reviewee_id);
        $avgRating = $targetUser->ratingsReceived()->avg('rating');
        $targetUser->update(['buddy_rating' => $avgRating]);

        return response()->json(['message' => 'Rating submitted successfully.']);
    }

    /**
     * Get recent notifications for authenticated user
     */
    public function getNotifications()
    {
        if (!Auth::check()) {
            return response()->json(['notifications' => []]);
        }

        $viewer = Auth::user();
        $notifications = Notification::where('user_id', $viewer->id)
            ->orderBy('created_at', 'desc')
            ->take(20)
            ->get()
            ->map(function (Notification $n) use ($viewer) {
                $arr = $n->toArray();
                $arr['url'] = $n->resolveUrl($viewer);

                return $arr;
            })
            ->values();

        return response()->json(['notifications' => $notifications]);
    }

    /**
     * Mark all notifications as read
     */
    public function readAllNotifications()
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        Notification::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now()
            ]);

        return response()->json(['message' => 'All notifications marked as read']);
    }

    /**
     * Mark specific notification as read
     */
    public function readNotification($id)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $notification = Notification::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $notification->update([
            'is_read' => true,
            'read_at' => now()
        ]);

        return response()->json(['message' => 'Notification marked as read']);
    }

    /**
     * Update an existing thread (Creator only)
     */
    public function updateThread(Request $request, $id)
    {
        $thread = RunThread::findOrFail($id);

        if ((int)$thread->creator_id !== (int)Auth::id()) {
            return response()->json(['message' => 'Hanya pembuat thread yang dapat mengedit thread ini.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:100',
            'description' => 'nullable|string|max:500',
            'type' => 'required|string|in:Casual Run,Long Run,Speed Session,Recovery Run,Race Prep,Community Run',
            'run_distance_km' => 'required|numeric|min:0.5|max:100',
            'pace_min' => 'nullable|string|max:10',
            'pace_max' => 'nullable|string|max:10',
            'start_date' => 'required|date|after_or_equal:today',
            'start_time' => 'required|string',
            'start_location_name' => 'required|string|max:150',
            'start_latitude' => 'required|numeric|between:-90,90',
            'start_longitude' => 'required|numeric|between:-180,180',
            'route_url' => 'nullable|url|max:255',
            'quota' => 'required|integer|min:2|max:100',
            'entry_fee' => 'nullable|integer|min:0|max:5000000',
            'visibility' => 'required|string|in:public,community',
            'community_id' => 'nullable|integer|exists:communities,id',
            'is_beginner_friendly' => 'boolean',
            'is_women_friendly' => 'boolean',            'is_recurring' => 'boolean',
            'notes' => 'nullable|string|max:500',
            'gpx_file' => 'nullable|file|max:5120',
        ]);

        if ($validator->fails()) {
            \Illuminate\Support\Facades\Log::error('RunConnect Validation Failed: ', $validator->errors()->toArray());
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->has('start_date') && $request->has('start_time')) {
            try {
                $startDateTime = \Carbon\Carbon::parse($request->start_date . ' ' . $request->start_time);
                if ($startDateTime->lessThanOrEqualTo(now()->addMinutes(1))) {
                    return response()->json(['errors' => ['start_time' => ['Waktu mulai acara lari harus di masa depan (minimal 1 menit dari sekarang).']]], 422);
                }
            } catch (\Exception $e) {
                // Ignore parse errors, let standard validation handle it
            }
        }

        $thread->update($validator->validated());

        // Notify other participants about the update (queued)
        $participantIds = $thread->users()->where('user_id', '!=', Auth::id())->pluck('user_id')->toArray();
        if (!empty($participantIds)) {
            SendRunConnectNotification::dispatch(
                $participantIds,
                'run_connect_update',
                'Thread Lari Diperbarui',
                'Detail lari untuk thread "' . $thread->title . '" telah diperbarui oleh host.',
                'RunThread',
                $thread->id
            );
        }

        return response()->json([
            'message' => 'Running thread berhasil diperbarui!',
            'thread' => $thread->load(['creator', 'participants.user'])
        ]);
    }

    /**
     * Delete/cancel a thread (Creator only)
     */
    public function destroyThread($id)
    {
        $thread = RunThread::findOrFail($id);

        if ((int)$thread->creator_id !== (int)Auth::id()) {
            return response()->json(['message' => 'Hanya pembuat thread yang dapat membatalkan thread ini.'], 403);
        }

        // Notify other participants about cancellation before soft deleting (queued)
        $participantIds = $thread->users()->where('user_id', '!=', Auth::id())->pluck('user_id')->toArray();
        if (!empty($participantIds)) {
            SendRunConnectNotification::dispatch(
                $participantIds,
                'run_connect_cancel',
                'Thread Lari Dibatalkan',
                'Running thread "' . $thread->title . '" telah dibatalkan oleh host.',
                'RunThread',
                $thread->id
            );
        }

        // Soft delete thread and participants
        $thread->update(['status' => 'cancelled']);
        $thread->delete();

        return response()->json(['message' => 'Running thread berhasil dibatalkan.']);
    }

    /**
     * Approve a pending participant (Host only)
     */
    public function approveParticipant($threadId, $participantId)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
        }

        $thread = RunThread::findOrFail($threadId);
        
        if ((int)$thread->creator_id !== (int)Auth::id()) {
            return response()->json(['message' => 'Hanya pembuat thread yang dapat menyetujui peserta.'], 403);
        }

        // Get participant
        $participant = RunThreadParticipant::where('run_thread_id', $threadId)
            ->where('id', $participantId)
            ->firstOrFail();

        if ($participant->status === 'joined') {
            return response()->json(['message' => 'Peserta sudah bergabung.'], 422);
        }

        // Check quota
        $joinedCount = $thread->participants->where('status', 'joined')->count();
        if ($joinedCount >= $thread->quota) {
            return response()->json(['message' => 'Kuota lari ini sudah penuh.'], 422);
        }

        $participant->update([
            'status' => 'joined',
            'joined_at' => now()
        ]);

        // If capacity reached, update status to full
        if ($joinedCount + 1 >= $thread->quota) {
            $thread->update(['status' => 'full']);
        }

        // Gamification: Give points to approved user
        $user = $participant->user;
        if ($user) {
            $joinPts = \App\Models\PointRedemption::reward('join_thread');
            if ($joinPts > 0) {
                UserAchievement::create([
                    'user_id' => $user->id,
                    'activity_type' => 'join_thread',
                    'points' => $joinPts,
                    'reference_id' => (string) $threadId,
                ]);
                $user->increment('run_points', $joinPts);
            }
        }

        // Notify participant
        SendRunConnectNotification::dispatch(
            $participant->user_id,
            'run_connect_approved',
            'Permintaan Bergabung Disetujui',
            'Permintaan Anda untuk bergabung ke thread lari "' . $thread->title . '" telah disetujui oleh host.',
            'RunThread',
            $thread->id
        );

        return response()->json([
            'message' => 'Peserta berhasil disetujui!',
            'thread' => $thread->load(['creator', 'participants' => function($q) {
                $q->whereIn('status', ['joined', 'pending'])->with('user');
            }])
        ]);
    }

    /**
     * Reject a pending participant (Host only)
     */
    public function rejectParticipant($threadId, $participantId)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
        }

        $thread = RunThread::findOrFail($threadId);
        
        if ((int)$thread->creator_id !== (int)Auth::id()) {
            return response()->json(['message' => 'Hanya pembuat thread yang dapat menolak peserta.'], 403);
        }

        // Get participant
        $participant = RunThreadParticipant::where('run_thread_id', $threadId)
            ->where('id', $participantId)
            ->firstOrFail();

        if ($participant->status !== 'pending') {
            return response()->json(['message' => 'Peserta tidak dalam status pending.'], 422);
        }

        $participant->update([
            'status' => 'rejected'
        ]);

        // Notify participant
        SendRunConnectNotification::dispatch(
            $participant->user_id,
            'run_connect_rejected',
            'Permintaan Bergabung Ditolak',
            'Permintaan Anda untuk bergabung ke thread lari "' . $thread->title . '" ditolak oleh host.',
            'RunThread',
            $thread->id
        );

        return response()->json([
            'message' => 'Peserta berhasil ditolak.',
            'thread' => $thread->load(['creator', 'participants' => function($q) {
                $q->whereIn('status', ['joined', 'pending'])->with('user');
            }])
        ]);
    }

    /**
     * Get user history (joined and hosted threads)
     */
    public function getHistory(Request $request)
    {
        $userId = Auth::id();
        if (!$userId) return response()->json(['message' => 'Unauthorized'], 401);

        $threads = RunThread::with(['creator', 'participants' => function($q) {
                $q->whereIn('status', ['joined', 'pending'])->with('user');
            }])
            ->where(function($query) use ($userId) {
                $query->where('creator_id', $userId)
                      ->orWhereHas('participants', function($q) use ($userId) {
                          $q->where('user_id', $userId)
                            ->whereIn('status', ['joined', 'pending']);
                      });
            })
            ->orderBy('start_date', 'desc')
            ->orderBy('start_time', 'desc')
            ->paginate(20);

        return response()->json($threads);
    }

    /**
     * Get hosted threads that have pending approvals
     */
    public function getApprovals(Request $request)
    {
        $userId = Auth::id();
        if (!$userId) return response()->json(['message' => 'Unauthorized'], 401);

        $threads = RunThread::with(['creator', 'participants' => function($q) {
                $q->whereIn('status', ['joined', 'pending'])->with('user');
            }])
            ->where('creator_id', $userId)
            ->where('status', 'open') // usually only open threads have pending requests that matter, or exclude cancelled/completed
            ->where('status', '!=', 'cancelled')
            ->where('status', '!=', 'completed')
            ->whereHas('participants', function($q) {
                $q->where('status', 'pending');
            })
            ->orderBy('start_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get(); // we can use get() because approvals should be relatively few active threads

        return response()->json($threads);
    }

    /**
     * Get runner mini-profile for Run Connect
     */
    public function getRunnerProfile($userId)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
        }

        $user = \App\Models\User::select([
            'id', 'name', 'avatar', 'gender', 'date_of_birth',
            'pb_5k', 'pb_10k', 'pb_hm', 'pb_fm',
            'run_points', 'buddy_rating'
        ])->findOrFail($userId);

        // Count threads hosted
        $threadsHosted = RunThread::where('creator_id', $userId)->count();

        // Count threads joined (as participant, not host)
        $threadsJoined = RunThreadParticipant::where('user_id', $userId)
            ->where('status', 'joined')
            ->count();

        $data = $user->toArray();
        $data['threads_hosted'] = $threadsHosted;
        $data['threads_joined'] = $threadsJoined;
        $data['total_threads'] = $threadsHosted + $threadsJoined;

        return response()->json($data);
    }

    /**
     * Get users who have run together with the authenticated user
     */
    public function getRunningBuddies()
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
        }

        $userId = Auth::id();

        // Find threads where the user was a participant or creator
        $threadIds = RunThread::where('creator_id', $userId)
            ->orWhereHas('participants', function($q) use ($userId) {
                $q->where('user_id', $userId)->where('status', 'joined');
            })
            ->pluck('id');

        if ($threadIds->isEmpty()) {
            return response()->json([]);
        }

        // Find other users who joined these threads
        $buddies = \App\Models\User::select('users.id', 'users.name', 'users.avatar', 'users.gender', 'users.run_points', 'users.buddy_rating')
            ->join('run_thread_participants', 'users.id', '=', 'run_thread_participants.user_id')
            ->whereIn('run_thread_participants.run_thread_id', $threadIds)
            ->where('run_thread_participants.status', 'joined')
            ->where('users.id', '!=', $userId)
            ->groupBy('users.id', 'users.name', 'users.avatar', 'users.gender', 'users.run_points', 'users.buddy_rating')
            ->get();

        // Also add creators of those threads if they are not the current user
        $creators = \App\Models\User::select('users.id', 'users.name', 'users.avatar', 'users.gender', 'users.run_points', 'users.buddy_rating')
            ->join('run_threads', 'users.id', '=', 'run_threads.creator_id')
            ->whereIn('run_threads.id', $threadIds)
            ->where('users.id', '!=', $userId)
            ->groupBy('users.id', 'users.name', 'users.avatar', 'users.gender', 'users.run_points', 'users.buddy_rating')
            ->get();

        // Merge and unique
        $merged = $buddies->merge($creators)->unique('id')->values();

        return response()->json($merged);
    }

    /**
     * Upload recap for a completed thread
     */
    public function uploadRecap(Request $request, $id)
    {
        if (!Auth::check()) {
            return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
        }

        $thread = RunThread::findOrFail($id);

        if ((int)$thread->creator_id !== (int)Auth::id()) {
            return response()->json(['message' => 'Hanya host yang dapat mengunggah rekap.'], 403);
        }

        if ($thread->status !== 'completed') {
            return response()->json(['message' => 'Thread belum selesai.'], 422);
        }

        $request->validate([
            'recap_notes' => 'nullable|string|max:1000',
            'recap_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120', // 5MB
        ]);

        if ($request->has('recap_notes')) {
            $thread->recap_notes = $request->recap_notes;
        }

        if ($request->hasFile('recap_image')) {
            $path = $request->file('recap_image')->store('run_threads/recaps', 'public');
            $thread->recap_image_path = 'storage/' . $path;
        }

        $thread->save();

        // Gamification bonus for uploading recap
        if ($request->hasFile('recap_image')) {
            $user = Auth::user();
            $recapPts = \App\Models\PointRedemption::reward('upload_recap');
            if ($recapPts > 0) {
                \App\Models\UserAchievement::firstOrCreate([
                    'user_id' => $user->id,
                    'activity_type' => 'upload_recap',
                    'reference_id' => (string) $thread->id,
                ], [
                    'points' => $recapPts
                ]);
                $user->increment('run_points', $recapPts);
            }
        }

        return response()->json([
            'message' => 'Rekap berhasil disimpan.',
            'thread' => $thread->load(['creator', 'participants' => function($q) {
                $q->whereIn('status', ['joined', 'pending'])->with('user');
            }])
        ]);
    }

    /**
     * Get local community leaderboard
     */
    public function getLeaderboard(Request $request)
    {
        $timeframe = $request->query('timeframe', 'all_time'); // 'weekly', 'monthly', 'all_time'
        
        $query = \App\Models\User::select('id', 'name', 'avatar', 'run_points', 'buddy_rating')
            ->where('run_points', '>', 0);
            
        // For simplicity, we just order by run_points.
        // In a real app with timeframe, we might query UserAchievement within dates and group by user
        if ($timeframe === 'weekly') {
            // Simplified: we would normally join with achievements and sum points in the last 7 days
            // For now, we return the same or add a small fake variation
        }
        
        $leaderboard = $query->orderBy('run_points', 'desc')
            ->orderBy('buddy_rating', 'desc')
            ->limit(50)
            ->get();
            
        return response()->json($leaderboard);
    }
}
