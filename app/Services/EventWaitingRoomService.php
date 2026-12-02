<?php

namespace App\Services;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;

class EventWaitingRoomService
{
    /**
     * How long an admitted user keeps an active slot without heartbeat (seconds).
     */
    private const ACTIVE_TTL_SECONDS = 420; // 7 minutes

    /**
     * Waiting tab is considered abandoned if it stops polling beyond this threshold (seconds).
     */
    private const QUEUE_HEARTBEAT_TIMEOUT_SECONDS = 120;

    /**
     * Safety expiry on Redis ZSET keys so idle events clean up automatically.
     */
    private const KEY_EXPIRE_SECONDS = 7200; // 2 hours

    public function cookieName(int $eventId): string
    {
        return 'rl_wr_' . $eventId;
    }

    public function resolveToken(Request $request, int $eventId): string
    {
        $cookie = trim((string) $request->cookie($this->cookieName($eventId), ''));
        if ($cookie !== '' && preg_match('/^[a-zA-Z0-9_-]{16,64}$/', $cookie)) {
            return $cookie;
        }

        return Str::random(32);
    }

    public function isEnabled(Event $event): bool
    {
        $rules = $event->getRegistrationRules();

        return ! empty($rules['waiting_room_enabled']);
    }

    public function getMaxActive(Event $event): int
    {
        $rules = $event->getRegistrationRules();

        return max(5, min(5000, (int) ($rules['waiting_room_max_active'] ?? 50)));
    }

    /**
     * Determine whether this request should bypass the waiting room gate.
     */
    public function shouldBypass(Request $request, Event $event): bool
    {
        if (! $this->isEnabled($event)) {
            return true;
        }

        // Let payment/approval callbacks always see their result immediately
        $paymentParam = strtolower((string) $request->query('payment', ''));
        if (in_array($paymentParam, ['success', 'approval_pending', 'cod_pending', 'pending', 'failed', 'expired'], true)) {
            return true;
        }

        // Bypass for logged-in admin or the event owner (EO) without touching session on stateless routes
        $user = $request->hasSession() ? $request->user() : null;
        if ($user) {
            if (($user->role ?? null) === 'admin' || (int) $user->id === (int) $event->user_id) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check slot availability or enqueue the visitor in FIFO Redis ZSET.
     * Fails open (allows entry) if Redis is unavailable so registration is never blocked by infra errors.
     *
     * @return array{allowed: bool, bypassed: bool, token: string, position: int, queue_size: int, active_count: int, max_active: int, estimated_minutes: int}
     */
    public function checkOrEnter(Event $event, string $token): array
    {
        return $this->checkOrEnterByEventId((int) $event->id, $this->getMaxActive($event), $token);
    }

    /**
     * Stateless Redis check using minimal event metadata (avoids loading full Event model on polling).
     *
     * @return array{allowed: bool, bypassed: bool, token: string, position: int, queue_size: int, active_count: int, max_active: int, estimated_minutes: int}
     */
    public function checkOrEnterByEventId(int $eventId, int $maxActive, string $token): array
    {
        $maxActive = max(5, min(5000, $maxActive));

        try {
            $redis = Redis::connection('default');
            $now = time();
            $nowMicro = microtime(true);

            $activeKey = $this->activeKey($eventId);
            $queueKey = $this->queueKey($eventId);
            $seenKey = $this->seenKey($eventId);
            $pruneLockKey = $this->pruneLockKey($eventId);

            // 1 & 2. Prune expired active slots & abandoned waiting tabs at most once every 3s globally
            if ($redis->command('SETNX', [$pruneLockKey, '1'])) {
                $redis->command('EXPIRE', [$pruneLockKey, 3]);
                $redis->command('ZREMRANGEBYSCORE', [$activeKey, '-inf', (string) $now]);

                $staleTokens = $redis->command('ZRANGEBYSCORE', [$seenKey, '-inf', (string) ($now - self::QUEUE_HEARTBEAT_TIMEOUT_SECONDS)]);
                if (is_array($staleTokens) && ! empty($staleTokens)) {
                    $redis->command('ZREM', array_merge([$queueKey], $staleTokens));
                    $redis->command('ZREM', array_merge([$seenKey], $staleTokens));
                }
            }

            // 3. If token is already admitted (and not expired), refresh its active TTL and allow immediately
            $existingActiveScore = $redis->command('ZSCORE', [$activeKey, $token]);
            if ($existingActiveScore !== null && $existingActiveScore !== false && (float) $existingActiveScore > $now) {
                $redis->command('ZADD', [$activeKey, (string) ($now + self::ACTIVE_TTL_SECONDS), $token]);
                $redis->command('EXPIRE', [$activeKey, self::KEY_EXPIRE_SECONDS]);

                $activeCount = (int) $redis->command('ZCARD', [$activeKey]);
                $queueSize = (int) $redis->command('ZCARD', [$queueKey]);

                return [
                    'allowed' => true,
                    'bypassed' => false,
                    'token' => $token,
                    'position' => 0,
                    'queue_size' => $queueSize,
                    'active_count' => $activeCount,
                    'max_active' => $maxActive,
                    'estimated_minutes' => 0,
                ];
            }

            // 4. Check free active slots & FIFO queue priority
            $activeCount = (int) $redis->command('ZCARD', [$activeKey]);
            $freeSlots = max(0, $maxActive - $activeCount);

            $existingRank = $redis->command('ZRANK', [$queueKey, $token]);
            $queueSize = (int) $redis->command('ZCARD', [$queueKey]);

            $aheadCount = ($existingRank !== null && $existingRank !== false)
                ? (int) $existingRank
                : $queueSize;

            if ($freeSlots > 0 && $aheadCount < $freeSlots) {
                // Promote into active slot
                $redis->command('ZADD', [$activeKey, (string) ($now + self::ACTIVE_TTL_SECONDS), $token]);
                $redis->command('ZREM', [$queueKey, $token]);
                $redis->command('ZREM', [$seenKey, $token]);
                $redis->command('EXPIRE', [$activeKey, self::KEY_EXPIRE_SECONDS]);

                return [
                    'allowed' => true,
                    'bypassed' => false,
                    'token' => $token,
                    'position' => 0,
                    'queue_size' => max(0, $queueSize - ($existingRank !== null && $existingRank !== false ? 1 : 0)),
                    'active_count' => $activeCount + 1,
                    'max_active' => $maxActive,
                    'estimated_minutes' => 0,
                ];
            }

            // 5. Enqueue (preserving original join timestamp if already queued)
            if ($existingRank === null || $existingRank === false) {
                $redis->command('ZADD', [$queueKey, sprintf('%.6f', $nowMicro), $token]);
            }
            $redis->command('ZADD', [$seenKey, (string) $now, $token]);
            $redis->command('EXPIRE', [$queueKey, self::KEY_EXPIRE_SECONDS]);
            $redis->command('EXPIRE', [$seenKey, self::KEY_EXPIRE_SECONDS]);

            $rank = $redis->command('ZRANK', [$queueKey, $token]);
            $position = ($rank !== null && $rank !== false) ? ((int) $rank + 1) : ($queueSize + 1);
            $newQueueSize = (int) $redis->command('ZCARD', [$queueKey]);

            // Rough conservative wait estimate (~25% of active slots finish per minute)
            $throughputPerMin = max(5, (int) round($maxActive * 0.25));
            $estimatedMinutes = max(1, (int) ceil($position / $throughputPerMin));

            return [
                'allowed' => false,
                'bypassed' => false,
                'token' => $token,
                'position' => $position,
                'queue_size' => $newQueueSize,
                'active_count' => $activeCount,
                'max_active' => $maxActive,
                'estimated_minutes' => $estimatedMinutes,
            ];
        } catch (\Throwable $e) {
            Log::warning('EventWaitingRoomService Redis unavailable, failing open', [
                'event_id' => $eventId,
                'error' => $e->getMessage(),
            ]);

            return [
                'allowed' => true,
                'bypassed' => true,
                'token' => $token,
                'position' => 0,
                'queue_size' => 0,
                'active_count' => 0,
                'max_active' => $maxActive,
                'estimated_minutes' => 0,
            ];
        }
    }

    /**
     * Immediately free a user's active slot (e.g. right after submitting registration)
     * so the next person in the queue can enter immediately.
     */
    public function releaseSlot(int $eventId, ?string $token): void
    {
        if (! $token) {
            return;
        }

        try {
            $redis = Redis::connection('default');
            $redis->command('ZREM', [$this->activeKey($eventId), $token]);
            $redis->command('ZREM', [$this->queueKey($eventId), $token]);
            $redis->command('ZREM', [$this->seenKey($eventId), $token]);
        } catch (\Throwable $e) {
            // Non-blocking
        }
    }

    /**
     * Verify whether a POST /register request holds an active waiting-room slot (or can be admitted).
     */
    public function verifySubmitAccess(Request $request, Event $event): bool
    {
        if (! $this->isEnabled($event)) {
            return true;
        }

        $user = $request->user();
        if ($user && (($user->role ?? null) === 'admin' || (int) $user->id === (int) $event->user_id)) {
            return true;
        }

        $token = $this->resolveToken($request, $event->id);
        $state = $this->checkOrEnter($event, $token);

        return ! empty($state['allowed']);
    }

    private function activeKey(int $eventId): string
    {
        return "wr:event:{$eventId}:active";
    }

    private function queueKey(int $eventId): string
    {
        return "wr:event:{$eventId}:queue";
    }

    private function seenKey(int $eventId): string
    {
        return "wr:event:{$eventId}:queue_seen";
    }

    private function pruneLockKey(int $eventId): string
    {
        return "wr:event:{$eventId}:prune_lock";
    }
}
