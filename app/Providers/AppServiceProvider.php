<?php

namespace App\Providers;

use App\Mail\Transport\SmtpPoolTransport;
use App\Models\KalenderPelari\CalendarProject;
use App\Models\Program;
use App\Policies\CalendarProjectPolicy;
use App\Policies\ProgramPolicy;
use App\Services\SmtpPoolService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    protected $policies = [
        Program::class => ProgramPolicy::class,
        CalendarProject::class => CalendarProjectPolicy::class,
    ];

    public function register(): void
    {
    }

    public function boot(): void
    {
        Gate::policy(Program::class, ProgramPolicy::class);
        Gate::policy(CalendarProject::class, CalendarProjectPolicy::class);

        $this->enforceCanonicalUrl();

        // Register Admin-managed Multi-SMTP Pool transport
        Mail::extend('smtp_pool', function () {
            return new SmtpPoolTransport(app(SmtpPoolService::class));
        });

        // Load Moota Bank Accounts & Multi-SMTP Pool dynamically from database settings
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('app_settings')) {
                $accounts = \App\Models\AppSettings::get('moota_bank_accounts');
                if ($accounts) {
                    $decoded = json_decode($accounts, true);
                    if (is_array($decoded) && !empty($decoded)) {
                        config(['moota.bank_accounts' => $decoded]);
                    }
                }

                $mailPoolActive = filter_var(\App\Models\AppSettings::get('mail_pool_is_active', '0'), FILTER_VALIDATE_BOOLEAN);
                if ($mailPoolActive) {
                    config([
                        'mail.mailers.smtp_pool' => ['transport' => 'smtp_pool'],
                        'mail.default' => 'smtp_pool',
                    ]);
                    $defaultFromName = trim((string) \App\Models\AppSettings::get('mail_pool_default_from_name', ''));
                    if ($defaultFromName !== '') {
                        config(['mail.from.name' => $defaultFromName]);
                    }
                }
            }
        } catch (\Exception $e) {
            // Avoid failing if database is not migrated/available during setup or console commands
        }
    }

    private function enforceCanonicalUrl(): void
    {
        if (app()->runningInConsole()) {
            return;
        }

        $request = request();
        $host = $request->getHost();
        if (!$host) {
            return;
        }

        $isRuangLariProd = str_ends_with($host, 'ruanglari.com') || str_ends_with($host, 'ruanglari.id');
        if (!$isRuangLariProd) {
            return;
        }

        $canonicalHost = str_ends_with($host, '.id') ? 'ruanglari.id' : 'ruanglari.com';
        $subdomain = str_replace(['.ruanglari.com', '.ruanglari.id'], '', $host);
        $allowed = (array) config('app.allowed_subdomains', []);
        if (in_array($subdomain, $allowed, true)) {
            $canonicalHost = $host;
        }

        $isSecure = $request->isSecure()
            || $request->headers->get('X-Forwarded-Proto') === 'https'
            || $request->headers->get('X-Forwarded-Ssl') === 'on';
        $scheme = $isSecure ? 'https' : 'http';
        $root = $scheme . '://' . $canonicalHost;

        URL::forceRootUrl($root);
        if ($isSecure) {
            URL::forceScheme('https');
        }
    }
}
