<?php

namespace App\Services;

use App\Models\AppSettings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransportFactory;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

class SmtpPoolService
{
    public const ROLE_ALL = 'all';
    public const ROLE_TRANSACTIONAL = 'transactional';
    public const ROLE_BLAST = 'blast';

    /**
     * @var array<int, string>
     */
    protected static array $categoryStack = [];

    /**
     * Execute a mail-sending closure under a specific routing category ('transactional' or 'blast').
     */
    public static function withCategory(string $category, callable $callback): mixed
    {
        self::$categoryStack[] = $category;
        try {
            return $callback();
        } finally {
            array_pop(self::$categoryStack);
        }
    }

    public static function currentCategory(): string
    {
        if (empty(self::$categoryStack)) {
            return self::ROLE_TRANSACTIONAL;
        }

        return (string) end(self::$categoryStack);
    }

    public function isActive(): bool
    {
        $val = AppSettings::get('mail_pool_is_active', '0');

        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    public function shouldFallbackToEnv(): bool
    {
        $val = AppSettings::get('mail_pool_fallback_env', '1');

        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }

    public function getDefaultFromName(): string
    {
        $name = trim((string) AppSettings::get('mail_pool_default_from_name', ''));

        return $name !== '' ? $name : (string) config('mail.from.name', 'Ruang Lari');
    }

    public function getDefaultReplyTo(): ?string
    {
        $replyTo = trim((string) AppSettings::get('mail_pool_default_reply_to', ''));

        return filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? $replyTo : null;
    }

    /**
     * Raw stored accounts (with password_encrypted intact).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getRawAccounts(): array
    {
        $raw = AppSettings::get('mail_smtp_accounts', '[]');
        $decoded = is_string($raw) ? json_decode($raw, true) : $raw;
        if (! is_array($decoded)) {
            return [];
        }

        $normalized = [];
        foreach ($decoded as $item) {
            if (! is_array($item)) {
                continue;
            }
            $id = trim((string) ($item['id'] ?? ''));
            if ($id === '') {
                $id = 'smtp_' . Str::lower(Str::random(8));
            }
            $role = strtolower(trim((string) ($item['role'] ?? self::ROLE_ALL)));
            if (! in_array($role, [self::ROLE_ALL, self::ROLE_TRANSACTIONAL, self::ROLE_BLAST], true)) {
                $role = self::ROLE_ALL;
            }
            $enc = strtolower(trim((string) ($item['encryption'] ?? 'smtps')));
            if (! in_array($enc, ['smtps', 'smtp', 'none'], true)) {
                $enc = ((int) ($item['port'] ?? 465)) === 465 ? 'smtps' : 'smtp';
            }

            $normalized[] = [
                'id' => $id,
                'label' => trim((string) ($item['label'] ?? $item['username'] ?? 'SMTP Account')),
                'role' => $role,
                'host' => trim((string) ($item['host'] ?? '')),
                'port' => max(1, min(65535, (int) ($item['port'] ?? 465))),
                'encryption' => $enc,
                'username' => trim((string) ($item['username'] ?? '')),
                'password_encrypted' => (string) ($item['password_encrypted'] ?? ''),
                'from_address' => trim((string) ($item['from_address'] ?? ($item['username'] ?? ''))),
                'from_name' => trim((string) ($item['from_name'] ?? '')),
                'daily_limit' => max(1, (int) ($item['daily_limit'] ?? 220)),
                'hourly_limit' => max(1, (int) ($item['hourly_limit'] ?? 45)),
                'is_active' => (bool) ($item['is_active'] ?? true),
            ];
        }

        return $normalized;
    }

    /**
     * Public account data safe for Admin UI (never exposes password).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getPublicAccountsWithStats(): array
    {
        $accounts = $this->getRawAccounts();

        return array_map(function (array $acc) {
            $id = $acc['id'];
            $sentToday = $this->getTodaySentCount($id);
            $sentHour = $this->getHourSentCount($id);
            $cooldownUntil = Cache::get($this->cooldownCacheKey($id));
            $lastError = Cache::get($this->errorCacheKey($id));
            $lastUsedAt = Cache::get($this->lastUsedCacheKey($id));

            return [
                'id' => $id,
                'label' => $acc['label'],
                'role' => $acc['role'],
                'host' => $acc['host'],
                'port' => $acc['port'],
                'encryption' => $acc['encryption'],
                'username' => $acc['username'],
                'password' => '',
                'has_password' => $acc['password_encrypted'] !== '',
                'from_address' => $acc['from_address'],
                'from_name' => $acc['from_name'],
                'daily_limit' => $acc['daily_limit'],
                'hourly_limit' => $acc['hourly_limit'],
                'is_active' => $acc['is_active'],
                'sent_today' => $sentToday,
                'sent_this_hour' => $sentHour,
                'daily_remaining' => max(0, $acc['daily_limit'] - $sentToday),
                'hourly_remaining' => max(0, $acc['hourly_limit'] - $sentHour),
                'in_cooldown' => ! empty($cooldownUntil),
                'cooldown_until' => $cooldownUntil ?: null,
                'last_error' => $lastError ?: null,
                'last_used_at' => $lastUsedAt ?: null,
            ];
        }, $accounts);
    }

    /**
     * Aggregate summary stats for Admin UI and dynamic rate limits.
     *
     * @return array<string, int|bool>
     */
    public function getSummaryStats(): array
    {
        $accounts = $this->getPublicAccountsWithStats();
        $activeCount = 0;
        $totalDailyCap = 0;
        $totalHourlyCap = 0;
        $totalSentToday = 0;
        $blastDailyCap = 0;
        $blastHourlyCap = 0;
        $transactionalDailyCap = 0;

        foreach ($accounts as $acc) {
            if (! $acc['is_active']) {
                continue;
            }
            $activeCount++;
            $totalDailyCap += (int) $acc['daily_limit'];
            $totalHourlyCap += (int) $acc['hourly_limit'];
            $totalSentToday += (int) $acc['sent_today'];

            if (in_array($acc['role'], [self::ROLE_BLAST, self::ROLE_ALL], true)) {
                $blastDailyCap += (int) $acc['daily_limit'];
                $blastHourlyCap += (int) $acc['hourly_limit'];
            }
            if (in_array($acc['role'], [self::ROLE_TRANSACTIONAL, self::ROLE_ALL], true)) {
                $transactionalDailyCap += (int) $acc['daily_limit'];
            }
        }

        return [
            'is_active' => $this->isActive(),
            'total_accounts' => count($accounts),
            'active_accounts' => $activeCount,
            'total_daily_cap' => $totalDailyCap,
            'total_hourly_cap' => $totalHourlyCap,
            'total_sent_today' => $totalSentToday,
            'total_remaining_today' => max(0, $totalDailyCap - $totalSentToday),
            'blast_daily_cap' => $blastDailyCap,
            'blast_hourly_cap' => $blastHourlyCap,
            'transactional_daily_cap' => $transactionalDailyCap,
        ];
    }

    /**
     * Dynamic max blast emails/hour respecting active pool capacity.
     */
    public function getRecommendedMaxBlastPerHour(int $defaultMax = 70): int
    {
        if (! $this->isActive()) {
            return $defaultMax;
        }

        $stats = $this->getSummaryStats();
        $blastHourly = (int) ($stats['blast_hourly_cap'] ?? 0);

        return $blastHourly > $defaultMax ? min(300, $blastHourly) : $defaultMax;
    }

    /**
     * Save SMTP Pool settings from Admin Settings, preserving existing encrypted passwords if left blank.
     *
     * @param  array<string, mixed>  $input
     * @return array<int, array<string, mixed>>
     */
    public function saveSettings(array $input): array
    {
        if (array_key_exists('mail_pool_is_active', $input)) {
            AppSettings::set('mail_pool_is_active', ! empty($input['mail_pool_is_active']) ? '1' : '0');
        }
        if (array_key_exists('mail_pool_fallback_env', $input)) {
            AppSettings::set('mail_pool_fallback_env', ! empty($input['mail_pool_fallback_env']) ? '1' : '0');
        }
        if (array_key_exists('mail_pool_default_from_name', $input)) {
            AppSettings::set('mail_pool_default_from_name', trim((string) $input['mail_pool_default_from_name']));
        }
        if (array_key_exists('mail_pool_default_reply_to', $input)) {
            AppSettings::set('mail_pool_default_reply_to', trim((string) $input['mail_pool_default_reply_to']));
        }

        $existingById = [];
        foreach ($this->getRawAccounts() as $ex) {
            $existingById[$ex['id']] = $ex;
        }

        $submitted = $input['mail_smtp_accounts'] ?? [];
        if (is_string($submitted)) {
            $decoded = json_decode($submitted, true);
            $submitted = is_array($decoded) ? $decoded : [];
        }

        $clean = [];
        $seenIds = [];
        foreach ((array) $submitted as $item) {
            if (! is_array($item)) {
                continue;
            }

            $host = trim((string) ($item['host'] ?? ''));
            $username = trim((string) ($item['username'] ?? ''));
            if ($host === '' && $username === '') {
                continue;
            }

            $id = trim((string) ($item['id'] ?? ''));
            if ($id === '' || isset($seenIds[$id])) {
                $id = 'smtp_' . Str::lower(Str::random(8));
            }
            $seenIds[$id] = true;

            $plainPassword = (string) ($item['password'] ?? '');
            $encryptedPassword = '';
            if ($plainPassword !== '') {
                $encryptedPassword = Crypt::encryptString($plainPassword);
            } elseif (! empty($item['password_encrypted'])) {
                $encryptedPassword = (string) $item['password_encrypted'];
            } elseif (isset($existingById[$id]['password_encrypted'])) {
                $encryptedPassword = (string) $existingById[$id]['password_encrypted'];
            }

            $port = max(1, min(65535, (int) ($item['port'] ?? 465)));
            $encryption = strtolower(trim((string) ($item['encryption'] ?? ($port === 465 ? 'smtps' : 'smtp'))));
            if (! in_array($encryption, ['smtps', 'smtp', 'none'], true)) {
                $encryption = $port === 465 ? 'smtps' : 'smtp';
            }

            $role = strtolower(trim((string) ($item['role'] ?? self::ROLE_ALL)));
            if (! in_array($role, [self::ROLE_ALL, self::ROLE_TRANSACTIONAL, self::ROLE_BLAST], true)) {
                $role = self::ROLE_ALL;
            }

            $fromAddress = trim((string) ($item['from_address'] ?? ''));
            if ($fromAddress === '' && filter_var($username, FILTER_VALIDATE_EMAIL)) {
                $fromAddress = $username;
            }

            $clean[] = [
                'id' => $id,
                'label' => trim((string) ($item['label'] ?? '')) ?: $username,
                'role' => $role,
                'host' => $host,
                'port' => $port,
                'encryption' => $encryption,
                'username' => $username,
                'password_encrypted' => $encryptedPassword,
                'from_address' => $fromAddress,
                'from_name' => trim((string) ($item['from_name'] ?? '')),
                'daily_limit' => max(1, min(50000, (int) ($item['daily_limit'] ?? 220))),
                'hourly_limit' => max(1, min(5000, (int) ($item['hourly_limit'] ?? 45))),
                'is_active' => filter_var($item['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        AppSettings::set('mail_smtp_accounts', json_encode($clean));

        return $clean;
    }

    /**
     * Get ordered eligible SMTP accounts for a category, balanced by lowest daily usage ratio.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCandidateAccounts(string $category = self::ROLE_TRANSACTIONAL): array
    {
        $accounts = $this->getRawAccounts();
        $primary = [];
        $spillover = [];

        foreach ($accounts as $acc) {
            if (! $acc['is_active']) {
                continue;
            }
            if ($acc['host'] === '' || $acc['username'] === '') {
                continue;
            }
            if (Cache::has($this->cooldownCacheKey($acc['id']))) {
                continue;
            }

            $sentToday = $this->getTodaySentCount($acc['id']);
            $sentHour = $this->getHourSentCount($acc['id']);
            if ($sentToday >= $acc['daily_limit'] || $sentHour >= $acc['hourly_limit']) {
                continue;
            }

            $acc['_usage_ratio'] = $acc['daily_limit'] > 0 ? ($sentToday / $acc['daily_limit']) : 1.0;
            $acc['_sent_today'] = $sentToday;
            $acc['_last_used_ts'] = (int) Cache::get($this->lastUsedTsCacheKey($acc['id']), 0);

            $role = $acc['role'];
            if ($category === self::ROLE_BLAST) {
                if (in_array($role, [self::ROLE_BLAST, self::ROLE_ALL], true)) {
                    $primary[] = $acc;
                }
            } else {
                // Transactional prefers 'transactional' & 'all', and can spill over to 'blast' if needed
                if (in_array($role, [self::ROLE_TRANSACTIONAL, self::ROLE_ALL], true)) {
                    $primary[] = $acc;
                } else {
                    $spillover[] = $acc;
                }
            }
        }

        $sorter = function (array $a, array $b): int {
            $cmp = $a['_usage_ratio'] <=> $b['_usage_ratio'];
            if ($cmp !== 0) {
                return $cmp;
            }

            return $a['_last_used_ts'] <=> $b['_last_used_ts'];
        };

        usort($primary, $sorter);
        usort($spillover, $sorter);

        return array_merge($primary, $spillover);
    }

    public function decryptPassword(array $account): string
    {
        if (! empty($account['password'])) {
            return (string) $account['password'];
        }
        $enc = (string) ($account['password_encrypted'] ?? '');
        if ($enc === '') {
            return '';
        }

        try {
            return Crypt::decryptString($enc);
        } catch (\Throwable $e) {
            Log::warning('SMTP pool failed to decrypt password for account ' . ($account['username'] ?? $account['id']));

            return '';
        }
    }

    public function buildTransportForAccount(array $account): EsmtpTransport
    {
        $host = trim((string) ($account['host'] ?? ''));
        $port = max(1, min(65535, (int) ($account['port'] ?? 465)));
        $encryption = strtolower(trim((string) ($account['encryption'] ?? ($port === 465 ? 'smtps' : 'smtp'))));
        $username = trim((string) ($account['username'] ?? ''));
        $password = $this->decryptPassword($account);

        $scheme = $encryption === 'smtps' ? 'smtps' : 'smtp';
        $options = [];
        if ($encryption === 'none') {
            $options['auto_tls'] = false;
        }

        $factory = new EsmtpTransportFactory();
        $dsn = new Dsn($scheme, $host, $username, $password, $port, $options);

        /** @var EsmtpTransport $transport */
        $transport = $factory->create($dsn);

        $localDomain = parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST);
        if (is_string($localDomain) && $localDomain !== '') {
            $transport->setLocalDomain($localDomain);
        }

        return $transport;
    }

    public function recordSuccess(string $accountId): void
    {
        $dayKey = $this->dayCacheKey($accountId);
        $hourKey = $this->hourCacheKey($accountId);

        if (! Cache::has($dayKey)) {
            Cache::put($dayKey, 0, now()->addHours(48));
        }
        Cache::increment($dayKey);

        if (! Cache::has($hourKey)) {
            Cache::put($hourKey, 0, now()->addHours(3));
        }
        Cache::increment($hourKey);

        Cache::put($this->lastUsedCacheKey($accountId), now()->format('d M H:i:s'), now()->addDays(2));
        Cache::put($this->lastUsedTsCacheKey($accountId), now()->timestamp, now()->addDays(2));
        Cache::forget($this->cooldownCacheKey($accountId));
        Cache::forget($this->errorCacheKey($accountId));
    }

    public function recordFailure(string $accountId, string $errorMessage, int $cooldownMinutes = 15): void
    {
        $until = now()->addMinutes($cooldownMinutes);
        Cache::put($this->cooldownCacheKey($accountId), $until->format('H:i:s'), $until);
        Cache::put($this->errorCacheKey($accountId), mb_substr(trim($errorMessage), 0, 280), now()->addHours(12));
    }

    public function clearCooldown(string $accountId): void
    {
        Cache::forget($this->cooldownCacheKey($accountId));
        Cache::forget($this->errorCacheKey($accountId));
    }

    /**
     * Test SMTP handshake or send a real test email using a specific account.
     *
     * @return array{success: bool, message: string, latency_ms: int}
     */
    public function testAccount(array $account, ?string $toEmail = null): array
    {
        $started = microtime(true);
        try {
            $transport = $this->buildTransportForAccount($account);
            $fromAddr = trim((string) ($account['from_address'] ?? ''));
            if (! filter_var($fromAddr, FILTER_VALIDATE_EMAIL)) {
                $fromAddr = trim((string) ($account['username'] ?? ''));
            }
            $fromName = trim((string) ($account['from_name'] ?? '')) ?: $this->getDefaultFromName();

            if ($toEmail && filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
                $email = (new Email())
                    ->from(new Address($fromAddr, $fromName))
                    ->to($toEmail)
                    ->subject('[Ruang Lari] Tes SMTP - ' . ($account['username'] ?? 'Account'))
                    ->text(
                        "Halo,\n\n"
                        . "Ini adalah email uji coba dari Pengaturan Multi-SMTP Ruang Lari.\n"
                        . "Akun SMTP : " . ($account['username'] ?? '-') . "\n"
                        . "Server    : " . ($account['host'] ?? '-') . ':' . ($account['port'] ?? '-') . ' (' . strtoupper((string) ($account['encryption'] ?? '')) . ")\n"
                        . "Peran     : " . ($account['role'] ?? 'all') . "\n"
                        . "Waktu     : " . now()->format('d M Y H:i:s') . "\n"
                    );

                $replyTo = $this->getDefaultReplyTo();
                if ($replyTo) {
                    $email->replyTo($replyTo);
                }

                $envelope = new Envelope(new Address($fromAddr), [new Address($toEmail)]);
                $transport->send($email, $envelope);

                if (! empty($account['id'])) {
                    $this->clearCooldown((string) $account['id']);
                }

                $latency = (int) round((microtime(true) - $started) * 1000);

                return [
                    'success' => true,
                    'message' => "Email uji berhasil terkirim ke {$toEmail} via {$fromAddr} ({$latency} ms).",
                    'latency_ms' => $latency,
                ];
            }

            // Connection + auth handshake only (does not send an email)
            $transport->start();
            $transport->stop();

            if (! empty($account['id'])) {
                $this->clearCooldown((string) $account['id']);
            }

            $latency = (int) round((microtime(true) - $started) * 1000);

            return [
                'success' => true,
                'message' => "Autentikasi SMTP berhasil pada {$account['host']}:{$account['port']} sebagai {$account['username']} ({$latency} ms).",
                'latency_ms' => $latency,
            ];
        } catch (\Throwable $e) {
            $latency = (int) round((microtime(true) - $started) * 1000);

            return [
                'success' => false,
                'message' => 'Gagal konek SMTP (' . ($account['username'] ?? '-') . '): ' . $e->getMessage(),
                'latency_ms' => $latency,
            ];
        }
    }

    public function getTodaySentCount(string $accountId): int
    {
        return (int) Cache::get($this->dayCacheKey($accountId), 0);
    }

    public function getHourSentCount(string $accountId): int
    {
        return (int) Cache::get($this->hourCacheKey($accountId), 0);
    }

    protected function dayCacheKey(string $accountId): string
    {
        return 'smtp_pool_day:' . $accountId . ':' . now()->format('Y-m-d');
    }

    protected function hourCacheKey(string $accountId): string
    {
        return 'smtp_pool_hour:' . $accountId . ':' . now()->format('Y-m-d-H');
    }

    protected function cooldownCacheKey(string $accountId): string
    {
        return 'smtp_pool_cooldown:' . $accountId;
    }

    protected function errorCacheKey(string $accountId): string
    {
        return 'smtp_pool_error:' . $accountId;
    }

    protected function lastUsedCacheKey(string $accountId): string
    {
        return 'smtp_pool_last_used:' . $accountId;
    }

    protected function lastUsedTsCacheKey(string $accountId): string
    {
        return 'smtp_pool_last_used_ts:' . $accountId;
    }
}
