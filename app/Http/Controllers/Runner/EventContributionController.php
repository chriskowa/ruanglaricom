<?php

namespace App\Http\Controllers\Runner;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\EventSubmission;
use App\Models\MasterGpx;
use App\Models\PointRedemption;
use App\Models\RaceType;
use App\Models\User;
use App\Models\UserAchievement;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\WalletWithdrawal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class EventContributionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));
        $activeTab = in_array($request->query('tab'), ['events', 'points'], true)
            ? (string) $request->query('tab')
            : 'events';

        $baseSubmissions = EventSubmission::query()->where(function ($query) use ($user) {
            $query->where('user_id', $user->id);
            if (! empty($user->email)) {
                $query->orWhere('contributor_email', $user->email);
            }
        });

        $submissionsQuery = (clone $baseSubmissions);
        if (in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $submissionsQuery->where('status', $status);
        }
        if ($search !== '') {
            $submissionsQuery->where(function ($query) use ($search) {
                $query->where('event_name', 'like', '%'.$search.'%')
                    ->orWhere('location_name', 'like', '%'.$search.'%')
                    ->orWhere('city_text', 'like', '%'.$search.'%');
            });
        }

        $submissions = $submissionsQuery
            ->orderByDesc('created_at')
            ->paginate(10, ['*'], 'events_page')
            ->withQueryString();

        $cityNames = City::whereIn('id', $submissions->pluck('city_id')->filter()->unique())
            ->pluck('name', 'id');
        $raceTypeNames = RaceType::whereIn('id', $submissions->pluck('race_type_id')->filter()->unique())
            ->pluck('name', 'id');

        $achievements = UserAchievement::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->paginate(12, ['*'], 'points_page')
            ->withQueryString();

        $eventRefIds = $achievements->where('activity_type', 'submit_event')
            ->pluck('reference_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();
        $gpxRefIds = $achievements->where('activity_type', 'submit_gpx')
            ->pluck('reference_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();
        $redeemRefIds = $achievements->where('activity_type', 'redeem_wallet')
            ->pluck('reference_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->all();

        $achievementEventTitles = ! empty($eventRefIds)
            ? EventSubmission::whereIn('id', $eventRefIds)->pluck('event_name', 'id')
            : collect();
        $achievementGpxItems = ! empty($gpxRefIds)
            ? MasterGpx::whereIn('id', $gpxRefIds)->get(['id', 'title', 'slug'])->keyBy('id')
            : collect();
        $achievementRedemptions = ! empty($redeemRefIds)
            ? PointRedemption::whereIn('id', $redeemRefIds)->get(['id', 'points_used', 'amount_idr'])->keyBy('id')
            : collect();

        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0, 'locked_balance' => 0]
        );
        if (! $user->wallet_id) {
            $user->update(['wallet_id' => $wallet->id]);
        }

        $pointCfg = PointRedemption::config();
        $totalPoints = (int) ($user->run_points ?? 0);
        $rateIdr = $pointCfg['rate_idr'];

        $stats = [
            'total_points' => $totalPoints,
            'points_value_idr' => $totalPoints * $rateIdr,
            'event_total' => (clone $baseSubmissions)->count(),
            'event_approved' => (clone $baseSubmissions)->where('status', 'approved')->count(),
            'event_pending' => (clone $baseSubmissions)->where('status', 'pending')->count(),
            'gpx_total' => MasterGpx::where('user_id', $user->id)->count(),
            'points_from_events' => (int) UserAchievement::where('user_id', $user->id)
                ->where('activity_type', 'submit_event')
                ->sum('points'),
            'points_from_gpx' => (int) UserAchievement::where('user_id', $user->id)
                ->where('activity_type', 'submit_gpx')
                ->sum('points'),
            'redeemed_points' => (int) PointRedemption::where('user_id', $user->id)->sum('points_used'),
            'redeemed_idr' => (float) PointRedemption::where('user_id', $user->id)->sum('amount_idr'),
        ];

        $recentGpx = MasterGpx::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(6)
            ->get(['id', 'title', 'city', 'distance_km', 'is_published', 'slug', 'created_at']);

        $recentWithdrawals = WalletWithdrawal::where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('runner.contributions.index', [
            'submissions' => $submissions,
            'cityNames' => $cityNames,
            'raceTypeNames' => $raceTypeNames,
            'achievements' => $achievements,
            'achievementEventTitles' => $achievementEventTitles,
            'achievementGpxItems' => $achievementGpxItems,
            'achievementRedemptions' => $achievementRedemptions,
            'stats' => $stats,
            'wallet' => $wallet,
            'recentGpx' => $recentGpx,
            'recentWithdrawals' => $recentWithdrawals,
            'rateIdr' => $rateIdr,
            'minRedeemPoints' => $pointCfg['min_redeem'],
            'minWdIdr' => 50000,
            'activeTab' => $activeTab,
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function redeem(Request $request): RedirectResponse
    {
        $pointCfg = PointRedemption::config();
        $minPoints = $pointCfg['min_redeem'];
        $rateIdr = $pointCfg['rate_idr'];

        $validated = $request->validate([
            'points' => ['required', 'integer', 'min:'.$minPoints],
        ], [
            'points.required' => 'Masukkan jumlah poin yang ingin ditukar.',
            'points.integer' => 'Jumlah poin harus berupa angka bulat.',
            'points.min' => 'Minimal penukaran adalah '.$minPoints.' poin (Rp '.number_format($minPoints * $rateIdr, 0, ',', '.').').',
        ]);

        $points = (int) $validated['points'];
        if ($points % 100 !== 0) {
            return redirect()
                ->route('runner.contributions.index', ['tab' => $request->input('tab', 'events')])
                ->with('error', 'Jumlah poin yang ditukar harus kelipatan 100 poin.');
        }

        $user = $request->user();
        $amountIdr = $points * $rateIdr;

        try {
            DB::transaction(function () use ($user, $points, $rateIdr, $amountIdr) {
                $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
                $availablePoints = (int) ($lockedUser->run_points ?? 0);

                if ($availablePoints < $points) {
                    throw new \RuntimeException('Poin tidak mencukupi. Poin aktif Anda saat ini '.$availablePoints.' PTS.');
                }

                $wallet = Wallet::query()->where('user_id', $lockedUser->id)->lockForUpdate()->first();
                if (! $wallet) {
                    $wallet = Wallet::create([
                        'user_id' => $lockedUser->id,
                        'balance' => 0,
                        'locked_balance' => 0,
                    ]);
                    $lockedUser->wallet_id = $wallet->id;
                }

                $lockedUser->run_points = $availablePoints - $points;
                $lockedUser->save();

                $balanceBefore = (float) $wallet->balance;
                $wallet->increment('balance', $amountIdr);
                $balanceAfter = $balanceBefore + $amountIdr;

                $txn = WalletTransaction::create([
                    'wallet_id' => $wallet->id,
                    'type' => 'deposit',
                    'amount' => $amountIdr,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'status' => 'completed',
                    'description' => 'Tukar '.number_format($points, 0, ',', '.').' Poin Runner (Rp '.number_format($amountIdr, 0, ',', '.').')',
                    'processed_at' => now(),
                ]);

                $redemption = PointRedemption::create([
                    'user_id' => $lockedUser->id,
                    'points_used' => $points,
                    'rate_idr' => $rateIdr,
                    'amount_idr' => $amountIdr,
                    'wallet_transaction_id' => $txn->id,
                    'status' => 'completed',
                ]);

                $txn->update([
                    'reference_type' => PointRedemption::class,
                    'reference_id' => $redemption->id,
                    'metadata' => [
                        'source' => 'point_redemption',
                        'points_used' => $points,
                        'rate_idr' => $rateIdr,
                    ],
                ]);

                UserAchievement::create([
                    'user_id' => $lockedUser->id,
                    'activity_type' => 'redeem_wallet',
                    'points' => -$points,
                    'reference_id' => (string) $redemption->id,
                ]);
            });
        } catch (\RuntimeException $e) {
            return redirect()
                ->route('runner.contributions.index', ['tab' => $request->input('tab', 'events')])
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('runner.contributions.index', ['tab' => $request->input('tab', 'events')])
            ->with('success', 'Berhasil menukar '.number_format($points, 0, ',', '.').' Poin menjadi saldo Wallet sebesar Rp '.number_format($amountIdr, 0, ',', '.').'.');
    }

    public function destroy(Request $request, EventSubmission $submission): RedirectResponse
    {
        $user = $request->user();
        $ownsByUser = (int) $submission->user_id === (int) $user->id;
        $ownsByEmail = ! empty($user->email)
            && ! empty($submission->contributor_email)
            && strcasecmp((string) $submission->contributor_email, (string) $user->email) === 0;

        if (! $ownsByUser && ! $ownsByEmail) {
            abort(403, 'Anda tidak memiliki akses untuk membatalkan pengajuan event ini.');
        }

        if ($submission->status !== 'pending') {
            return redirect()
                ->route('runner.contributions.index')
                ->with('error', 'Hanya pengajuan event berstatus menunggu tinjauan yang dapat dibatalkan.');
        }

        DB::transaction(function () use ($submission) {
            $awarded = (int) ($submission->points_awarded ?? 0);
            if ($awarded > 0 && $submission->user_id) {
                $owner = User::find($submission->user_id);
                if ($owner) {
                    $owner->run_points = max(0, (int) ($owner->run_points ?? 0) - $awarded);
                    $owner->save();
                }

                UserAchievement::where('user_id', $submission->user_id)
                    ->where('activity_type', 'submit_event')
                    ->where('reference_id', (string) $submission->id)
                    ->delete();
            }

            if (! empty($submission->banner_path)) {
                Storage::disk('public')->delete($submission->banner_path);
            }

            $submission->delete();
        });

        return redirect()
            ->route('runner.contributions.index')
            ->with('success', 'Pengajuan event dibatalkan dan poin terkait telah disesuaikan.');
    }
}
