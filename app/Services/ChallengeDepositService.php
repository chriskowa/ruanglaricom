<?php

namespace App\Services;

use App\Mail\ChallengeNotificationMail;
use App\Models\Challenge;
use App\Models\ChallengeParticipant;
use App\Models\Notification;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class ChallengeDepositService
{
    public function getOrCreateWallet(User $user): Wallet
    {
        $wallet = Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 0, 'locked_balance' => 0]
        );

        if ((int) ($user->wallet_id ?? 0) !== (int) $wallet->id) {
            $user->forceFill(['wallet_id' => $wallet->id])->saveQuietly();
        }

        return $wallet;
    }

    /**
     * Atomically deduct challenge deposit from runner wallet and create participation.
     *
     * @return array{ok: bool, code?: string, message?: string, participant?: ChallengeParticipant, shortfall?: int, balance?: int, required?: int}
     */
    public function joinWithDeposit(Challenge $challenge, User $user): array
    {
        if (! $challenge->can_join) {
            return [
                'ok' => false,
                'code' => 'join_closed',
                'message' => 'Pendaftaran challenge ini sudah ditutup.',
            ];
        }

        $depositRequired = max(0, (int) $challenge->deposit_amount);

        // Pre-ensure wallet row exists outside lock to avoid gap-lock contention
        $walletSeed = $this->getOrCreateWallet($user);

        $result = DB::transaction(function () use ($challenge, $user, $walletSeed, $depositRequired) {
            $lockedChallenge = Challenge::whereKey($challenge->id)->lockForUpdate()->firstOrFail();

            if (! $lockedChallenge->can_join) {
                return [
                    'ok' => false,
                    'code' => 'join_closed',
                    'message' => 'Pendaftaran challenge ini sudah ditutup.',
                ];
            }

            $existing = ChallengeParticipant::query()
                ->where('challenge_id', $lockedChallenge->id)
                ->where('user_id', $user->id)
                ->first();

            if ($existing) {
                return [
                    'ok' => false,
                    'code' => 'already_joined',
                    'message' => 'Kamu sudah terdaftar di challenge ini.',
                    'participant' => $existing,
                ];
            }

            $wallet = Wallet::whereKey($walletSeed->id)->lockForUpdate()->firstOrFail();
            $currentBalance = (float) $wallet->balance;

            if ($depositRequired > 0 && $currentBalance < $depositRequired) {
                $shortfall = (int) ceil($depositRequired - $currentBalance);

                return [
                    'ok' => false,
                    'code' => 'insufficient_balance',
                    'message' => 'Saldo dompet belum mencukupi untuk deposit challenge.',
                    'balance' => (int) floor($currentBalance),
                    'required' => $depositRequired,
                    'shortfall' => $shortfall,
                ];
            }

            $initialStatus = $lockedChallenge->effective_status === Challenge::STATUS_ACTIVE
                ? ChallengeParticipant::STATUS_IN_PROGRESS
                : ChallengeParticipant::STATUS_REGISTERED;

            $participant = ChallengeParticipant::create([
                'challenge_id' => $lockedChallenge->id,
                'user_id' => $user->id,
                'joined_at' => now(),
                'status' => $initialStatus,
                'deposit_amount_paid' => $depositRequired,
                'deposit_status' => ChallengeParticipant::DEPOSIT_HELD,
                'progress_value' => 0,
            ]);

            if ($depositRequired > 0) {
                $balanceBefore = $currentBalance;
                $balanceAfter = $balanceBefore - $depositRequired;

                $wallet->balance = $balanceAfter;
                $wallet->locked_balance = (float) $wallet->locked_balance + $depositRequired;
                $wallet->save();

                WalletTransaction::create([
                    'wallet_id' => $wallet->id,
                    'type' => 'withdraw',
                    'amount' => $depositRequired,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'status' => 'completed',
                    'reference_type' => ChallengeParticipant::class,
                    'reference_id' => $participant->id,
                    'description' => 'Deposit Challenge: '.$lockedChallenge->title,
                    'metadata' => [
                        'kind' => 'challenge_deposit_hold',
                        'challenge_id' => $lockedChallenge->id,
                        'challenge_slug' => $lockedChallenge->slug,
                    ],
                    'processed_at' => now(),
                ]);
            }

            $lockedChallenge->increment('participants_count');

            return [
                'ok' => true,
                'participant' => $participant,
            ];
        });

        if (! empty($result['ok']) && ! empty($result['participant'])) {
            $this->invalidateChallengeCache($challenge);
            $this->notifyParticipant($result['participant'], 'joined');
        }

        return $result;
    }

    /**
     * Idempotent atomic refund of held challenge deposit back to runner wallet.
     */
    public function refundDeposit(ChallengeParticipant $participant, ?int $adminId = null, bool $isAutomatic = false): bool
    {
        $refunded = DB::transaction(function () use ($participant, $adminId, $isAutomatic) {
            $locked = ChallengeParticipant::whereKey($participant->id)
                ->with(['challenge', 'user'])
                ->lockForUpdate()
                ->first();

            if (! $locked || $locked->status === ChallengeParticipant::STATUS_DISQUALIFIED) {
                return false;
            }

            if ($locked->deposit_status !== ChallengeParticipant::DEPOSIT_HELD) {
                return false;
            }

            $amount = (int) $locked->deposit_amount_paid;
            $now = now();

            if ($amount > 0 && $locked->user) {
                $walletSeed = $this->getOrCreateWallet($locked->user);
                $wallet = Wallet::whereKey($walletSeed->id)->lockForUpdate()->firstOrFail();

                $balanceBefore = (float) $wallet->balance;
                $balanceAfter = $balanceBefore + $amount;

                $wallet->balance = $balanceAfter;
                $wallet->locked_balance = max(0, (float) $wallet->locked_balance - $amount);
                $wallet->save();

                WalletTransaction::create([
                    'wallet_id' => $wallet->id,
                    'type' => 'refund',
                    'amount' => $amount,
                    'balance_before' => $balanceBefore,
                    'balance_after' => $balanceAfter,
                    'status' => 'completed',
                    'reference_type' => ChallengeParticipant::class,
                    'reference_id' => $locked->id,
                    'description' => 'Refund Deposit Challenge: '.($locked->challenge?->title ?? '#'.$locked->challenge_id),
                    'metadata' => [
                        'kind' => 'challenge_deposit_refund',
                        'challenge_id' => $locked->challenge_id,
                        'mode' => $isAutomatic ? 'automatic' : 'manual',
                        'admin_id' => $adminId,
                    ],
                    'processed_at' => $now,
                ]);
            }

            $locked->deposit_status = ChallengeParticipant::DEPOSIT_REFUNDED;
            $locked->deposit_refunded_at = $now;
            if ($locked->status !== ChallengeParticipant::STATUS_COMPLETED) {
                $locked->status = ChallengeParticipant::STATUS_COMPLETED;
            }
            if ($adminId) {
                $locked->verified_by = $adminId;
            }
            if (! $locked->verified_at) {
                $locked->verified_at = $now;
            }
            $locked->save();

            return true;
        });

        if ($refunded) {
            $participant->refresh();
            if ($participant->challenge) {
                $this->invalidateChallengeCache($participant->challenge);
            }
            $this->notifyParticipant($participant, 'refunded');
        }

        return $refunded;
    }

    /**
     * Disqualify participant and forfeit held deposit (locked_balance released without returning to balance).
     */
    public function forfeitDeposit(ChallengeParticipant $participant, int $adminId, ?string $reason = null): bool
    {
        $updated = DB::transaction(function () use ($participant, $adminId, $reason) {
            $locked = ChallengeParticipant::whereKey($participant->id)
                ->with(['challenge', 'user'])
                ->lockForUpdate()
                ->first();

            if (! $locked) {
                return false;
            }

            $amount = (int) $locked->deposit_amount_paid;
            if ($locked->deposit_status === ChallengeParticipant::DEPOSIT_HELD && $amount > 0 && $locked->user) {
                $wallet = Wallet::where('user_id', $locked->user_id)->lockForUpdate()->first();
                if ($wallet) {
                    $wallet->locked_balance = max(0, (float) $wallet->locked_balance - $amount);
                    $wallet->save();
                }
            }

            $locked->status = ChallengeParticipant::STATUS_DISQUALIFIED;
            if ($locked->deposit_status === ChallengeParticipant::DEPOSIT_HELD) {
                $locked->deposit_status = ChallengeParticipant::DEPOSIT_FORFEITED;
            }
            $locked->verified_by = $adminId;
            $locked->verified_at = now();
            $locked->disqualified_reason = $reason ? trim($reason) : 'Pelanggaran aturan challenge.';
            $locked->final_rank = null;
            $locked->save();

            return true;
        });

        if ($updated) {
            $participant->refresh();
            if ($participant->challenge) {
                $this->invalidateChallengeCache($participant->challenge);
            }
            $this->notifyParticipant($participant, 'disqualified');
        }

        return $updated;
    }

    public function notifyParticipant(ChallengeParticipant $participant, string $eventType): void
    {
        $participant->loadMissing(['challenge', 'user']);
        $user = $participant->user;
        $challenge = $participant->challenge;
        if (! $user || ! $challenge) {
            return;
        }

        $depositFmt = 'Rp'.number_format((int) $participant->deposit_amount_paid, 0, ',', '.');
        $startFmt = $challenge->start_date ? $challenge->start_date->timezone('Asia/Jakarta')->format('d M Y H:i').' WIB' : '-';

        [$title, $message] = match ($eventType) {
            'joined' => [
                'Berhasil Join Challenge: '.$challenge->title,
                "Kamu resmi terdaftar di {$challenge->title}. Mulai {$startFmt}. Deposit {$depositFmt} ditahan aman dan dikembalikan 100% setelah selesai & terverifikasi.",
            ],
            'started' => [
                'Challenge Dimulai: '.$challenge->title,
                "Periode {$challenge->title} resmi dimulai. Pastikan akun Strava kamu terhubung agar aktivitas lari tercatat otomatis.",
            ],
            'finished' => [
                'Challenge Selesai: '.$challenge->title,
                "Periode {$challenge->title} telah berakhir. Cek hasil akhir, peringkat, dan status refund deposit di halaman detail challenge.",
            ],
            'refunded' => [
                'Deposit Challenge Dikembalikan: '.$depositFmt,
                "Selamat! Aktivitas kamu di {$challenge->title} terverifikasi selesai. Deposit {$depositFmt} sudah dikembalikan ke saldo dompet Ruang Lari.",
            ],
            'disqualified' => [
                'Status Diskualifikasi: '.$challenge->title,
                "Partisipasi kamu di {$challenge->title} didiskualifikasi (".($participant->disqualified_reason ?: 'pelanggaran aturan').') dan deposit dinyatakan hangus.',
            ],
            default => [
                'Update Challenge: '.$challenge->title,
                "Ada pembaruan terbaru pada challenge {$challenge->title}.",
            ],
        };

        try {
            Notification::create([
                'user_id' => $user->id,
                'type' => 'challenge_'.$eventType,
                'title' => $title,
                'message' => $message,
                'reference_type' => Challenge::class,
                'reference_id' => $challenge->id,
                'is_read' => false,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed creating in-app challenge notification', [
                'participant_id' => $participant->id,
                'event_type' => $eventType,
                'error' => $e->getMessage(),
            ]);
        }

        if (! empty($user->email)) {
            try {
                Mail::to($user->email)->queue(new ChallengeNotificationMail($challenge, $participant, $eventType, $title, $message));
            } catch (\Throwable $e) {
                Log::warning('Failed queuing challenge notification email', [
                    'participant_id' => $participant->id,
                    'event_type' => $eventType,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    public function invalidateChallengeCache(Challenge $challenge): void
    {
        Cache::forget("challenge:leaderboard:top10:{$challenge->id}");
        Cache::forget("challenge:metrics:{$challenge->id}");
        Cache::forget("challenge:detail:{$challenge->slug}");
        Cache::forget('challenges:listing:default');
        Cache::forget('challenge:home:stats');
    }
}
