<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MasterGpx;
use App\Models\Notification;
use App\Models\Program;
use App\Models\ProgramEnrollment;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the users.
     */
    public function index(Request $request)
    {
        $tab = $request->input('tab', 'all');
        if (! in_array($tab, ['all', 'top_active'], true)) {
            $tab = 'all';
        }

        $defaultSort = $tab === 'top_active' ? 'score' : 'latest';
        $sort = $request->input('sort', $defaultSort);
        $allowedSorts = ['latest', 'score', 'points', 'gpx_published', 'gpx_total', 'wallet_balance', 'wallet_tx', 'wallet_volume', 'strava'];
        if (! in_array($sort, $allowedSorts, true)) {
            $sort = $defaultSort;
        }

        $roleFilter = $request->input('role', $tab === 'top_active' ? 'non_admin' : 'all');

        $period = $request->input('period', 'all');
        if (! in_array($period, ['all', '7d', '30d', 'month'], true)) {
            $period = 'all';
        }

        $since = match ($period) {
            '7d' => now()->subDays(7),
            '30d' => now()->subDays(30),
            'month' => now()->startOfMonth(),
            default => null,
        };

        $walletTxAgg = DB::table('wallet_transactions as wt')
            ->join('wallets as wt_w', 'wt_w.id', '=', 'wt.wallet_id')
            ->where('wt.status', 'completed')
            ->when($since, fn ($q) => $q->whereRaw('COALESCE(wt.processed_at, wt.created_at) >= ?', [$since]))
            ->groupBy('wt_w.user_id')
            ->selectRaw('wt_w.user_id, COUNT(*) as wallet_tx_count, COALESCE(SUM(wt.amount), 0) as wallet_tx_volume');

        $stravaAgg = DB::table('strava_activities')
            ->when($since, fn ($q) => $q->whereRaw('COALESCE(start_date, created_at) >= ?', [$since]))
            ->groupBy('user_id')
            ->selectRaw('user_id, COUNT(*) as strava_count, COALESCE(SUM(distance_m), 0) as strava_distance_m');

        $userActivityAgg = DB::table('user_activities')
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->groupBy('user_id')
            ->selectRaw('user_id, COUNT(*) as user_activity_count');

        $programAgg = DB::table('program_enrollments')
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->groupBy('runner_id')
            ->selectRaw('runner_id as user_id, COUNT(*) as program_count');

        $gpxAgg = DB::table('master_gpxes')
            ->whereNotNull('user_id')
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->groupBy('user_id')
            ->selectRaw('user_id, COUNT(*) as gpx_count, SUM(CASE WHEN is_published = 1 THEN 1 ELSE 0 END) as gpx_published_count, SUM(CASE WHEN is_published = 0 THEN 1 ELSE 0 END) as gpx_pending_count, COALESCE(SUM(distance_km), 0) as gpx_total_km');

        $challengeAgg = DB::table('challenge_participants')
            ->when($since, fn ($q) => $q->where('created_at', '>=', $since))
            ->groupBy('user_id')
            ->selectRaw('user_id, COUNT(*) as challenge_count');

        $query = User::query()
            ->with('runlinkPage')
            ->leftJoin('wallets as w', 'w.user_id', '=', 'users.id')
            ->leftJoinSub($walletTxAgg, 'wt_agg', fn ($join) => $join->on('wt_agg.user_id', '=', 'users.id'))
            ->leftJoinSub($stravaAgg, 'sa_agg', fn ($join) => $join->on('sa_agg.user_id', '=', 'users.id'))
            ->leftJoinSub($userActivityAgg, 'ua_agg', fn ($join) => $join->on('ua_agg.user_id', '=', 'users.id'))
            ->leftJoinSub($programAgg, 'pe_agg', fn ($join) => $join->on('pe_agg.user_id', '=', 'users.id'))
            ->leftJoinSub($gpxAgg, 'gpx_agg', fn ($join) => $join->on('gpx_agg.user_id', '=', 'users.id'))
            ->leftJoinSub($challengeAgg, 'cp_agg', fn ($join) => $join->on('cp_agg.user_id', '=', 'users.id'));

        // Search
        if ($request->filled('q')) {
            $q = trim((string) $request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('users.name', 'like', "%{$q}%")
                    ->orWhere('users.email', 'like', "%{$q}%")
                    ->orWhere('users.username', 'like', "%{$q}%");
            });
        }

        // Filter by Role
        if ($roleFilter === 'non_admin') {
            $query->where('users.role', '!=', 'admin');
        } elseif ($roleFilter && $roleFilter !== 'all') {
            $query->where('users.role', $roleFilter);
        }

        // Filter by Status
        if ($request->filled('status') && $request->status !== 'all') {
            if ($request->status === 'active') {
                $query->where('users.is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('users.is_active', false);
            }
        }

        $query->with('latestOtpToken')
            ->select([
                'users.id',
                'users.name',
                'users.username',
                'users.email',
                'users.phone',
                'users.role',
                'users.is_active',
                'users.is_receive_wa',
                'users.is_wa_whitelisted',
                'users.wa_subscription_expires_at',
                'users.avatar',
                'users.gender',
                'users.run_points',
                'users.created_at',
            ])
            ->selectRaw('COALESCE(w.balance, 0) as wallet_balance')
            ->selectRaw('COALESCE(wt_agg.wallet_tx_count, 0) as wallet_tx_count')
            ->selectRaw('COALESCE(wt_agg.wallet_tx_volume, 0) as wallet_tx_volume')
            ->selectRaw('COALESCE(sa_agg.strava_count, 0) as strava_count')
            ->selectRaw('COALESCE(sa_agg.strava_distance_m, 0) as strava_distance_m')
            ->selectRaw('COALESCE(ua_agg.user_activity_count, 0) as user_activity_count')
            ->selectRaw('COALESCE(pe_agg.program_count, 0) as program_count')
            ->selectRaw('COALESCE(gpx_agg.gpx_count, 0) as gpx_count')
            ->selectRaw('COALESCE(gpx_agg.gpx_published_count, 0) as gpx_published_count')
            ->selectRaw('COALESCE(gpx_agg.gpx_pending_count, 0) as gpx_pending_count')
            ->selectRaw('COALESCE(gpx_agg.gpx_total_km, 0) as gpx_total_km')
            ->selectRaw('COALESCE(cp_agg.challenge_count, 0) as challenge_count')
            ->selectRaw('(
                COALESCE(users.run_points, 0)
                + (COALESCE(wt_agg.wallet_tx_count, 0) * 25)
                + FLOOR(COALESCE(wt_agg.wallet_tx_volume, 0) / 50000)
                + FLOOR(COALESCE(w.balance, 0) / 50000)
                + (COALESCE(sa_agg.strava_count, 0) * 10)
                + (COALESCE(ua_agg.user_activity_count, 0) * 10)
                + (COALESCE(pe_agg.program_count, 0) * 20)
                + (COALESCE(gpx_agg.gpx_published_count, 0) * 25)
                + (COALESCE(gpx_agg.gpx_pending_count, 0) * 5)
                + (COALESCE(cp_agg.challenge_count, 0) * 30)
            ) as activity_score');

        match ($sort) {
            'score' => $query->orderByDesc('activity_score')->orderByDesc('users.run_points')->orderByDesc('wallet_balance'),
            'points' => $query->orderByDesc('users.run_points')->orderByDesc('gpx_published_count')->orderByDesc('activity_score'),
            'gpx_published' => $query->orderByDesc('gpx_published_count')->orderByDesc('users.run_points')->orderByDesc('gpx_total_km'),
            'gpx_total' => $query->orderByDesc('gpx_count')->orderByDesc('gpx_published_count')->orderByDesc('users.run_points'),
            'wallet_balance' => $query->orderByDesc('wallet_balance')->orderByDesc('wallet_tx_volume'),
            'wallet_tx' => $query->orderByDesc('wallet_tx_count')->orderByDesc('wallet_tx_volume'),
            'wallet_volume' => $query->orderByDesc('wallet_tx_volume')->orderByDesc('wallet_tx_count'),
            'strava' => $query->orderByDesc('strava_count')->orderByDesc('strava_distance_m'),
            default => $query->latest('users.created_at'),
        };

        $topThree = $tab === 'top_active'
            ? (clone $query)->limit(3)->get()
            : collect();

        $perPage = $tab === 'top_active' ? 15 : 10;
        $users = $query->paginate($perPage)->withQueryString();

        if ($request->ajax()) {
            return view('admin.users.partials.table', compact('users', 'tab', 'sort', 'period', 'topThree', 'roleFilter'))->render();
        }

        $stats = [
            'total' => User::count(),
            'runners' => User::where('role', 'runner')->count(),
            'coaches' => User::where('role', 'coach')->count(),
            'active' => User::where('is_active', true)->count(),
            'wa_active' => User::where('is_receive_wa', true)->count(),
            'with_points' => User::where('run_points', '>', 0)->count(),
            'gpx_contributors' => MasterGpx::whereNotNull('user_id')->distinct('user_id')->count('user_id'),
            'total_wallet_balance' => (float) Wallet::sum('balance'),
        ];

        $programs = Program::select('id', 'title')->where('is_active', true)->get();

        return view('admin.users.index', compact('users', 'stats', 'programs', 'tab', 'sort', 'period', 'topThree', 'roleFilter'));
    }

    /**
     * Get user transactions.
     */
    public function transactions(User $user)
    {
        return response()->json([
            'transactions' => $user->wallet
                ? $user->wallet->transactions()->latest()->limit(5)->get()
                : [],
        ]);
    }

    /**
     * Store a newly created user in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => 'required|string|max:255|unique:users',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|string|in:admin,coach,runner,eo',
            'program_id' => 'nullable|exists:programs,id',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        // Create Wallet
        Wallet::create([
            'user_id' => $user->id,
            'balance' => 0,
            'locked_balance' => 0,
        ]);

        // Enroll in Program if selected
        if (! empty($validated['program_id']) && $validated['role'] === 'runner') {
            ProgramEnrollment::create([
                'program_id' => $validated['program_id'],
                'runner_id' => $user->id,
                'start_date' => now(),
                'end_date' => now()->addWeeks(12), // Default duration, should fetch from program
                'status' => 'active',
                'payment_status' => 'paid', // Admin added, assumed paid or free
            ]);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'User created successfully.',
                'user' => $user,
            ], 201);
        }

        return back()->with('success', 'User created successfully.');
    }

    /**
     * Adjust user wallet balance.
     */
    public function adjustWallet(Request $request, User $user)
    {
        $validated = $request->validate([
            'type' => 'required|in:deposit,withdraw',
            'amount' => 'required|numeric|min:1',
            'description' => 'required|string|max:255',
        ]);

        $wallet = $user->wallet ?? Wallet::create([
            'user_id' => $user->id,
            'balance' => 0,
            'locked_balance' => 0,
        ]);

        $balanceBefore = $wallet->balance;

        if ($validated['type'] === 'deposit') {
            $wallet->increment('balance', $validated['amount']);
        } else {
            if ($wallet->balance < $validated['amount']) {
                return back()->with('error', 'Insufficient wallet balance.');
            }
            $wallet->decrement('balance', $validated['amount']);
        }

        $balanceAfter = $wallet->balance;

        // Create Transaction Record
        WalletTransaction::create([
            'wallet_id' => $wallet->id,
            'type' => $validated['type'], // deposit or withdraw
            'amount' => $validated['amount'],
            'balance_before' => $balanceBefore,
            'balance_after' => $balanceAfter,
            'status' => 'completed',
            'description' => $validated['description'].' (Admin Adjustment)',
            'processed_at' => now(),
        ]);

        return back()->with('success', 'Wallet balance updated successfully.');
    }

    /**
     * Grant prize/reward (wallet balance and/or Run Points) to an active user.
     */
    public function grantReward(Request $request, User $user)
    {
        $validated = $request->validate([
            'wallet_amount' => 'nullable|numeric|min:0|max:100000000',
            'points' => 'nullable|integer|min:0|max:1000000',
            'note' => 'required|string|max:200',
            'send_notification' => 'nullable|boolean',
        ]);

        $walletAmount = round((float) ($validated['wallet_amount'] ?? 0), 2);
        $points = (int) ($validated['points'] ?? 0);

        if ($walletAmount <= 0 && $points <= 0) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Isi nominal hadiah dompet atau Run Points lebih dari 0.',
                ], 422);
            }

            return back()->with('error', 'Isi nominal hadiah dompet atau Run Points lebih dari 0.');
        }

        $note = trim((string) $validated['note']);
        $sendNotification = $request->boolean('send_notification', true);

        $result = DB::transaction(function () use ($user, $walletAmount, $points, $note, $sendNotification) {
            $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $walletBalanceAfter = (float) ($lockedUser->wallet?->balance ?? 0);

            if ($walletAmount > 0) {
                $wallet = Wallet::where('user_id', $lockedUser->id)->lockForUpdate()->first();
                if (! $wallet) {
                    $wallet = Wallet::create([
                        'user_id' => $lockedUser->id,
                        'balance' => 0,
                        'locked_balance' => 0,
                    ]);
                    $wallet = Wallet::whereKey($wallet->id)->lockForUpdate()->firstOrFail();
                }

                $balanceBefore = (float) $wallet->balance;
                $wallet->increment('balance', $walletAmount);
                $wallet->refresh();
                $walletBalanceAfter = (float) $wallet->balance;

                WalletTransaction::create([
                    'wallet_id' => $wallet->id,
                    'type' => 'deposit',
                    'amount' => $walletAmount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $walletBalanceAfter,
                    'status' => 'completed',
                    'reference_type' => User::class,
                    'reference_id' => Auth::id(),
                    'description' => 'Hadiah Admin: '.$note,
                    'metadata' => [
                        'source' => 'admin_reward',
                        'granted_by' => Auth::id(),
                    ],
                    'processed_at' => now(),
                ]);
            }

            if ($points > 0) {
                $lockedUser->addPoints($points);
                $lockedUser->refresh();
            }

            $rewardParts = [];
            if ($walletAmount > 0) {
                $rewardParts[] = 'Saldo Dompet Rp '.number_format($walletAmount, 0, ',', '.');
            }
            if ($points > 0) {
                $rewardParts[] = number_format($points, 0, ',', '.').' Run Points';
            }

            $summaryText = implode(' dan ', $rewardParts);

            if ($sendNotification) {
                Notification::create([
                    'user_id' => $lockedUser->id,
                    'type' => 'admin_reward',
                    'title' => 'Selamat! Kamu Mendapat Hadiah dari RuangLari',
                    'message' => "Kamu menerima {$summaryText}. Catatan: {$note}",
                    'reference_type' => User::class,
                    'reference_id' => Auth::id(),
                    'is_read' => false,
                ]);
            }

            return [
                'user_id' => $lockedUser->id,
                'name' => $lockedUser->name,
                'wallet_balance' => $walletBalanceAfter,
                'run_points' => (int) $lockedUser->run_points,
                'summary' => $summaryText,
            ];
        });

        $message = "Hadiah ({$result['summary']}) berhasil dikirim ke {$result['name']}.";

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => $result,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Display the specified user.
     */
    public function show(User $user)
    {
        if (request()->wantsJson()) {
            return response()->json($user->load('wallet'));
        }

        return view('admin.users.show', compact('user'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['nullable', 'string', 'max:255', Rule::unique('users')->ignore($user->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'role' => 'required|string|in:admin,coach,runner,eo',
            'is_active' => 'boolean',
            'gender' => 'nullable|string|in:male,female',
            'date_of_birth' => 'nullable|date',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:500',

            // PBs
            'pb_5k' => 'nullable|string', // Assuming time string or simple text
            'pb_10k' => 'nullable|string',
            'pb_hm' => 'nullable|string',
            'pb_fm' => 'nullable|string',

            // Socials
            'strava_url' => 'nullable|url',
            'instagram_url' => 'nullable|url',
            'facebook_url' => 'nullable|url',
            'tiktok_url' => 'nullable|url',

            // Bank
            'bank_name' => 'nullable|string|max:100',
            'bank_account_name' => 'nullable|string|max:100',
            'bank_account_number' => 'nullable|string|max:50',

            // Files
            'avatar' => 'nullable|image|max:2048', // 2MB
            'banner' => 'nullable|image|max:4096', // 4MB
        ]);

        // Handle File Uploads
        if ($request->hasFile('avatar')) {
            // Delete old avatar if exists and not default
            if ($user->avatar && Storage::exists('public/'.$user->avatar)) {
                // Storage::delete('public/' . $user->avatar); // Optional: keep history or delete
            }
            $path = $request->file('avatar')->store('avatars', 'public');
            $validated['avatar'] = $path; // Store relative path or URL depending on setup. Usually path.
        }

        if ($request->hasFile('banner')) {
            if ($user->banner && Storage::exists('public/'.$user->banner)) {
                // Storage::delete('public/' . $user->banner);
            }
            $path = $request->file('banner')->store('banners', 'public');
            $validated['banner'] = $path;
        }

        // Handle Password Update
        if ($request->filled('password')) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        // Handle boolean checkbox for is_active if not sent (html checkbox behavior)
        if (! $request->has('is_active')) {
            // If checkbox is unchecked, it sends nothing.
            // But usually we want to explicit set it.
            // If we use a hidden input before checkbox, we get 0.
            // Let's assume the form handles this or we default to existing if not present?
            // Actually, 'boolean' validation handles "on", "1", true.
            // If missing, we might not want to update it OR assume false.
            // For safety, let's only update if present in request or use default behavior.
            // If the form sends '0' for unchecked, it's fine.
            // If strictly API, missing means no change?
            // Let's rely on $request->all() containing it or not.
            // A common pattern is $request->merge(['is_active' => $request->has('is_active')]);
            // But wait, validation runs before.
        }

        // Fix is_active from checkbox (often "on" or missing)
        // If it's a checkbox in the form:
        $validated['is_active'] = $request->boolean('is_active');

        // Handle Bank Account JSON
        if ($request->hasAny(['bank_name', 'bank_account_name', 'bank_account_number'])) {
            $currentBank = $user->bank_account ?? [];
            $validated['bank_account'] = [
                'bank_name' => $validated['bank_name'] ?? $currentBank['bank_name'] ?? null,
                'account_name' => $validated['bank_account_name'] ?? $currentBank['account_name'] ?? null,
                'account_number' => $validated['bank_account_number'] ?? $currentBank['account_number'] ?? null,
            ];
            // Remove individual fields so they don't clutter or cause issues if model doesn't expect them
            unset($validated['bank_name'], $validated['bank_account_name'], $validated['bank_account_number']);
        }

        $user->update($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => 'User profile updated successfully.',
                'user' => $user->fresh()->load('wallet'),
            ]);
        }

        return back()->with('success', 'User profile updated successfully.');
    }

    /**
     * Toggle user active status.
     */
    public function toggleStatus(User $user)
    {
        // Prevent disabling self
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot disable your own account.');
        }

        $wasInactive = ! $user->is_active;
        $user->is_active = ! $user->is_active;
        $user->save();

        if ($wasInactive && $user->is_active && $user->role === 'eo') {
            $loginUrl = route('login');
            try {
                \App\Models\Notification::create([
                    'user_id' => $user->id,
                    'type' => 'eo_approved',
                    'title' => 'Akun Event Organizer Disetujui',
                    'message' => 'Selamat! Akun Event Organizer Anda telah diverifikasi dan diaktifkan oleh tim Admin RuangLari.',
                    'reference_type' => User::class,
                    'reference_id' => $user->id,
                    'is_read' => false,
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Failed creating EO approval notification: '.$e->getMessage());
            }

            if (! empty($user->email)) {
                try {
                    $body = "Halo {$user->name},\n\n"
                        ."Kabar baik! Pendaftaran akun Event Organizer Anda di RuangLari telah diverifikasi dan disetujui oleh tim Admin.\n\n"
                        ."Anda kini dapat masuk ke Dashboard EO untuk mulai membuat dan mengelola event lari:\n{$loginUrl}\n\n"
                        ."Salam hangat,\nTim RuangLari";
                    \Illuminate\Support\Facades\Mail::raw($body, function ($message) use ($user) {
                        $message->to($user->email)
                            ->subject('[RuangLari] Akun Event Organizer Anda Telah Disetujui');
                    });
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('Failed sending EO approval email: '.$e->getMessage());
                }
            }

            if (! empty($user->phone)) {
                try {
                    $waMsg = "*[RuangLari] Akun Event Organizer Disetujui*\n\n"
                        ."Halo *{$user->name}*, pendaftaran akun Event Organizer Anda telah diverifikasi dan aktif.\n\n"
                        ."Silakan login ke Dashboard EO di:\n{$loginUrl}";
                    \App\Helpers\WhatsApp::send($user->phone, $waMsg);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error('Failed sending EO approval WhatsApp: '.$e->getMessage());
                }
            }
        }

        $status = $user->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "User {$user->name} has been {$status}.");
    }

    /**
     * Disable WhatsApp notifications for all users.
     */
    public function disableAllWaNotify(Request $request)
    {
        $updatedCount = User::where('is_receive_wa', true)->update(['is_receive_wa' => false]);

        $message = "Berhasil menonaktifkan notifikasi WhatsApp untuk {$updatedCount} pengguna.";

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'updated_count' => $updatedCount,
                'message' => $message,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Toggle WhatsApp notification opt-in for the user.
     */
    public function toggleWaNotify(Request $request, User $user)
    {
        $user->is_receive_wa = ! $user->is_receive_wa;
        $user->save();

        $status = $user->is_receive_wa ? 'enabled' : 'disabled';

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'is_receive_wa' => (bool) $user->is_receive_wa,
                'message' => "WhatsApp notifications for {$user->name} have been {$status}.",
            ]);
        }

        return back()->with('success', "WhatsApp notifications for {$user->name} have been {$status}.");
    }

    /**
     * Toggle WhatsApp Whitelist (free VIP / manual mark access) for the user.
     */
    public function toggleWaWhitelist(Request $request, User $user)
    {
        $user->is_wa_whitelisted = ! $user->is_wa_whitelisted;
        if ($user->is_wa_whitelisted) {
            $user->is_receive_wa = true;
        }
        $user->save();

        $status = $user->is_wa_whitelisted ? 'diberikan akses gratis (whitelisted)' : 'dihapus dari whitelist';

        if ($request->ajax()) {
            return response()->json([
                'success' => true,
                'is_wa_whitelisted' => (bool) $user->is_wa_whitelisted,
                'is_receive_wa' => (bool) $user->is_receive_wa,
                'has_active_subscription' => $user->hasActiveWaSubscription(),
                'message' => "WhatsApp whitelist untuk {$user->name} telah {$status}.",
            ]);
        }

        return back()->with('success', "WhatsApp whitelist untuk {$user->name} telah {$status}.");
    }

    /**
     * Send a custom WhatsApp message to the user.
     */
    public function sendWhatsApp(Request $request, User $user)
    {
        $validated = $request->validate([
            'message' => 'required|string',
        ]);

        if (!$user->phone) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak memiliki nomor telepon terdaftar.',
                ], 200);
            }
            return back()->with('error', 'User tidak memiliki nomor telepon terdaftar.');
        }

        try {
            \App\Helpers\WhatsApp::send($user->phone, $validated['message'], 'broadcast');

            if ($request->ajax()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Pesan WhatsApp berhasil dikirim.',
                ]);
            }
            return back()->with('success', 'Pesan WhatsApp berhasil dikirim.');
        } catch (\Exception $e) {
            if ($request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal mengirim WhatsApp: ' . $e->getMessage(),
                ], 200);
            }
            return back()->with('error', 'Gagal mengirim WhatsApp: ' . $e->getMessage());
        }
    }

    /**
     * Login as the selected user.
     */
    public function impersonate(User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You are already logged in as yourself.');
        }

        // Optional: Guard against impersonating other admins if needed, but usually allowed for super admin
        // if ($user->isAdmin()) { ... }

        Auth::login($user);

        return redirect()->route('home')->with('success', "You are now logged in as {$user->name}");
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy(Request $request, User $user)
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($user->isAdmin() && User::query()->where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'You cannot delete the last admin account.');
        }

        try {
            DB::transaction(function () use ($user) {
                $paths = collect([$user->avatar, $user->banner])
                    ->filter()
                    ->map(fn ($p) => preg_replace('/^(\/)?storage\//', '', (string) $p))
                    ->filter()
                    ->values()
                    ->all();

                foreach ($paths as $path) {
                    if (Storage::disk('public')->exists($path)) {
                        Storage::disk('public')->delete($path);
                    }
                }

                $user->delete();
            });
        } catch (QueryException $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal menghapus user karena masih digunakan data lain.',
                ], 409);
            }

            return back()->with('error', 'Gagal menghapus user karena masih digunakan data lain.');
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
            ]);
        }

        return back()->with('success', 'User deleted successfully.');
    }

    /**
     * Generate a temporary signed login URL for the user.
     */
    public function generateLoginToken(Request $request, User $user)
    {
        $roleDashboards = [
            'admin' => route('admin.dashboard'),
            'eo' => route('eo.dashboard'),
            'coach' => route('coach.dashboard'),
            'runner' => route('runner.dashboard'),
        ];
        $targetUrl = $roleDashboards[$user->role] ?? route('runner.dashboard');

        // Generate signed URL valid for 30 days
        $loginUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'login.token',
            now()->addDays(30),
            [
                'user' => $user->id,
                'redirect' => $targetUrl,
            ]
        );

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'user_name' => $user->name,
                'login_url' => $loginUrl,
                'message' => 'Link login token berhasil dibuat.'
            ]);
        }

        return back()->with('success', 'Link login token untuk ' . $user->name . ': ' . $loginUrl);
    }

    /**
     * Enable or disable a user's RunLink public page from Manage User.
     */
    public function toggleRunLink(Request $request, User $user)
    {
        $page = \App\Models\RunLinkPage::getOrCreateForUser($user);
        $disable = ! $page->admin_disabled;
        $reason = trim((string) $request->input('reason', ''));

        $page->update([
            'admin_disabled' => $disable,
            'admin_disabled_reason' => $disable ? ($reason ?: 'Dinonaktifkan oleh admin dari Manage User.') : null,
            'admin_disabled_at' => $disable ? now() : null,
            'admin_disabled_by' => $disable ? Auth::id() : null,
        ]);
        \App\Models\RunLinkPage::forgetSubdomainMapCache();
        \App\Http\Controllers\RunLinkPublicController::forgetPublicCache($user->username);

        try {
            Notification::create([
                'user_id' => $user->id,
                'type' => 'runlink_moderation',
                'title' => $disable ? 'RunLink Dinonaktifkan Admin' : 'RunLink Diaktifkan Kembali',
                'message' => $disable
                    ? 'Halaman RunLink kamu dinonaktifkan sementara oleh admin. Alasan: '.($reason ?: 'Tinjauan kebijakan RuangLari.')
                    : 'Halaman RunLink kamu sudah aktif kembali dan dapat diakses publik.',
                'reference_type' => \App\Models\RunLinkPage::class,
                'reference_id' => $page->id,
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            // Non-blocking notification
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'admin_disabled' => $disable,
                'message' => $disable ? 'RunLink user dinonaktifkan.' : 'RunLink user diaktifkan kembali.',
            ]);
        }

        return back()->with('success', $disable ? 'RunLink '.$user->name.' dinonaktifkan.' : 'RunLink '.$user->name.' diaktifkan kembali.');
    }
}
