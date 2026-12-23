<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            RateLimiter::for('kp-anon-trial', function (Request $r) {
                return Limit::perMinute(60)->by($r->ip());
            });
            RateLimiter::for('kp-asset-upload', function (Request $r) {
                $key = $r->user()?->id ?: $r->ip();
                return Limit::perMinute(30)->by((string) $key);
            });
            RateLimiter::for('kp-pdf-heavy', function (Request $r) {
                $key = $r->user()?->id ?: $r->ip();
                return Limit::perHour(5)->by((string) $key);
            });
            RateLimiter::for('kp-payment', function (Request $r) {
                $key = $r->user()?->id ?: $r->ip();
                return Limit::perMinute(10)->by((string) $key);
            });
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->validateCsrfTokens(except: [
            'events/transactions/webhook',
            'midtrans/webhook',
            'marketplace/webhook',
            'runlink/webhook',
            'pacer-bookings/webhook',
            'wallet/topup/callback',
            'membership/webhook',
            'webhook/moota',
            'api/moota/webhook',
            'webhook/whatsapp',
            'api/tools/race-master/public/*',
            'reports/*/offline-sync',
        ]);

        $middleware->web(prepend: [
            \App\Http\Middleware\RedirectAppToCanonicalDomain::class,
        ]);

        $middleware->web(append: [
            \App\Http\Middleware\SetLocaleFromSession::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\AfterLoginTrialRestore::class,
            \App\Http\Middleware\AddSecurityHeaders::class,
        ]);
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'api.auth' => \App\Http\Middleware\AuthenticateApiToken::class,
            'auth:sanctum' => \App\Http\Middleware\AuthenticateApiToken::class,
            'sanctum' => \App\Http\Middleware\AuthenticateApiToken::class,
            'kp.trial.restore' => \App\Http\Middleware\AfterLoginTrialRestore::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (TokenMismatchException $e, Request $request) {
            $requestToken = $request->header('X-CSRF-TOKEN')
                ?: $request->input('_token')
                ?: $request->header('X-XSRF-TOKEN');

            $sessionToken = null;
            try {
                $sessionToken = $request->session()->token();
            } catch (\Throwable $t) {
                $sessionToken = null;
            }

            $hash = static function (?string $value): ?string {
                if ($value === null || $value === '') {
                    return null;
                }

                return substr(hash('sha256', $value), 0, 12);
            };

            $sessionCookieName = config('session.cookie');
            $sessionCookiePresent = $sessionCookieName ? $request->cookies->has($sessionCookieName) : false;

            \Illuminate\Support\Facades\Log::warning('CSRF TokenMismatch (419)', [
                'path' => $request->path(),
                'method' => $request->method(),
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'referer' => $request->headers->get('referer'),
                'origin' => $request->headers->get('origin'),
                'expects_json' => $request->expectsJson(),
                'session_cookie_name' => $sessionCookieName,
                'session_cookie_present' => $sessionCookiePresent,
                'session_id_hash' => $hash($request->cookies->get($sessionCookieName)),
                'session_token_hash' => $hash($sessionToken),
                'request_token_hash' => $hash($requestToken),
            ]);

            $wantsJson = $request->expectsJson()
                || $request->ajax()
                || $request->wantsJson()
                || $request->header('Accept') === 'application/json'
                || \Illuminate\Support\Str::contains((string) $request->header('Accept'), 'json')
                || $request->header('X-Requested-With') === 'XMLHttpRequest';

            if ($wantsJson) {
                return response()->json([
                    'success' => false,
                    'code' => 'SESSION_EXPIRED',
                    'message' => 'Sesi Anda sudah berakhir. Silakan muat ulang halaman dan coba lagi.',
                ], 419);
            }

            return redirect()
                ->back()
                ->withInput()
                ->withErrors(['error' => 'Sesi Anda sudah berakhir. Silakan muat ulang halaman dan coba lagi.']);
        });
    })->create();
