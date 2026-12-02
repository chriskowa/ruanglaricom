<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSettings;
use App\Services\SmtpPoolService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class IntegrationSettingsController extends Controller
{
    public function index(SmtpPoolService $smtpPool)
    {
        $settings = [
            // Integrations
            'google_search_console' => AppSettings::get('google_search_console'),
            'google_analytics' => AppSettings::get('google_analytics'),
            'bing_search_console' => AppSettings::get('bing_search_console'),
            'google_ads_tag' => AppSettings::get('google_ads_tag'),

            // General
            'site_title' => AppSettings::get('site_title', 'Ruang Lari'),
            'site_tagline' => AppSettings::get('site_tagline', 'Platform komunitas lari terbesar di Indonesia'),
            'contact_email' => AppSettings::get('contact_email'),
            'contact_whatsapp' => AppSettings::get('contact_whatsapp'),

            // Social Media
            'social_instagram' => AppSettings::get('social_instagram'),
            'social_tiktok' => AppSettings::get('social_tiktok'),
            'social_facebook' => AppSettings::get('social_facebook'),
            'social_youtube' => AppSettings::get('social_youtube'),

            // Financial
            'platform_fee_percent' => AppSettings::get('platform_fee_percent', 5),
            'default_platform_fee' => AppSettings::get('default_platform_fee', 5000),

            // Moota Payment
            'moota_api_token' => AppSettings::get('moota_api_token'),
            'moota_webhook_secret' => AppSettings::get('moota_webhook_secret'),
            'moota_bank_id' => AppSettings::get('moota_bank_id'),
            'moota_is_active' => AppSettings::get('moota_is_active', false),
            'moota_instructions' => AppSettings::get('moota_instructions'),
            'moota_bank_accounts' => json_decode(AppSettings::get('moota_bank_accounts', '[]'), true) ?: (config('moota.bank_accounts') ?? []),

            // WhatsApp Gateway
            'whatsapp_is_active' => AppSettings::get('whatsapp_is_active', false),
            'whatsapp_app_key' => AppSettings::get('whatsapp_app_key'),
            'whatsapp_auth_key' => AppSettings::get('whatsapp_auth_key'),
            'whatsapp_gateways' => json_decode(AppSettings::get('whatsapp_gateways', '[]'), true) ?: [],

            // Maps & Routing
            'map_provider' => AppSettings::get('map_provider', 'openstreetmap'),
            'map_osm_style' => AppSettings::get('map_osm_style', 'liberty'),
            'mapbox_token' => AppSettings::get('mapbox_token', ''),
            'env_mapbox_configured' => ! empty(config('services.mapbox.token')),

            // Email & Multi-SMTP Pool
            'mail_pool_is_active' => $smtpPool->isActive(),
            'mail_pool_fallback_env' => $smtpPool->shouldFallbackToEnv(),
            'mail_pool_default_from_name' => AppSettings::get('mail_pool_default_from_name', config('mail.from.name', 'Ruang Lari')),
            'mail_pool_default_reply_to' => AppSettings::get('mail_pool_default_reply_to', 'admin@ruanglari.com'),
            'mail_smtp_accounts' => $smtpPool->getPublicAccountsWithStats(),
            'mail_pool_stats' => $smtpPool->getSummaryStats(),
            'env_mail_host' => (string) config('mail.mailers.smtp.host', ''),
            'env_mail_username' => (string) config('mail.mailers.smtp.username', ''),
        ];

        return view('admin.settings.integrations', compact('settings'));
    }

    public function update(Request $request, SmtpPoolService $smtpPool)
    {
        $data = $request->validate([
            // Integrations
            'google_search_console' => 'nullable|string',
            'google_analytics' => 'nullable|string',
            'bing_search_console' => 'nullable|string',
            'google_ads_tag' => 'nullable|string',

            // General
            'site_title' => 'nullable|string|max:255',
            'site_tagline' => 'nullable|string|max:255',
            'contact_email' => 'nullable|email',
            'contact_whatsapp' => 'nullable|string|max:20',

            // Social Media
            'social_instagram' => 'nullable|url',
            'social_tiktok' => 'nullable|url',
            'social_facebook' => 'nullable|url',
            'social_youtube' => 'nullable|url',

            // Financial
            'platform_fee_percent' => 'nullable|numeric|min:0|max:100',
            'default_platform_fee' => 'nullable|numeric|min:0',

            // Moota Payment
            'moota_api_token' => 'nullable|string',
            'moota_webhook_secret' => 'nullable|string',
            'moota_bank_id' => 'nullable|string',
            'moota_is_active' => 'nullable|boolean',
            'moota_instructions' => 'nullable|string',
            'moota_bank_accounts' => 'nullable|string',

            // WhatsApp Gateway
            'whatsapp_is_active' => 'nullable|boolean',
            'whatsapp_app_key' => 'nullable|string',
            'whatsapp_auth_key' => 'nullable|string',
            'whatsapp_gateways' => 'nullable|string',

            // Maps & Routing
            'map_provider' => 'nullable|in:openstreetmap,mapbox',
            'map_osm_style' => 'nullable|in:liberty,bright,positron,dark,fiord,osm',
            'mapbox_token' => 'nullable|string|max:500',

            // Email & Multi-SMTP Pool
            'mail_pool_is_active' => 'nullable|boolean',
            'mail_pool_fallback_env' => 'nullable|boolean',
            'mail_pool_default_from_name' => 'nullable|string|max:120',
            'mail_pool_default_reply_to' => 'nullable|email|max:180',
            'mail_smtp_accounts' => 'nullable|string',
        ]);

        $mailKeys = [
            'mail_pool_is_active',
            'mail_pool_fallback_env',
            'mail_pool_default_from_name',
            'mail_pool_default_reply_to',
            'mail_smtp_accounts',
        ];

        $mailPayload = [];
        foreach ($data as $key => $value) {
            if (in_array($key, $mailKeys, true)) {
                $mailPayload[$key] = $value;
                continue;
            }
            AppSettings::set($key, $value ?? '');
        }

        if (! empty($mailPayload)) {
            $smtpPool->saveSettings($mailPayload);
        }

        $activeTab = trim((string) $request->input('active_tab', ''));
        if ($activeTab !== '' && in_array($activeTab, ['general', 'finance', 'integrations', 'whatsapp', 'email', 'maps'], true)) {
            return redirect()
                ->route('admin.integration.settings', ['tab' => $activeTab])
                ->with('success', 'Settings updated successfully.');
        }

        return back()->with('success', 'Settings updated successfully.');
    }

    public function testMailAccount(Request $request, SmtpPoolService $smtpPool)
    {
        $validated = $request->validate([
            'mode' => 'nullable|in:account,pool',
            'category' => 'nullable|in:transactional,blast',
            'to_email' => 'nullable|email',
            'account' => 'nullable|array',
            'account.id' => 'nullable|string|max:80',
            'account.host' => 'nullable|string|max:255',
            'account.port' => 'nullable|integer|min:1|max:65535',
            'account.encryption' => 'nullable|in:smtps,smtp,none',
            'account.username' => 'nullable|string|max:255',
            'account.password' => 'nullable|string|max:255',
            'account.from_address' => 'nullable|string|max:255',
            'account.from_name' => 'nullable|string|max:120',
            'account.role' => 'nullable|in:all,transactional,blast',
        ]);

        $mode = $validated['mode'] ?? 'account';
        $toEmail = ! empty($validated['to_email']) ? trim((string) $validated['to_email']) : null;

        if ($mode === 'pool') {
            if (! $toEmail) {
                return response()->json([
                    'success' => false,
                    'message' => 'Masukkan alamat email tujuan untuk menguji pengiriman via SMTP Pool.',
                ], 422);
            }

            $category = $validated['category'] ?? SmtpPoolService::ROLE_TRANSACTIONAL;
            $started = microtime(true);

            try {
                SmtpPoolService::withCategory($category, function () use ($toEmail, $category) {
                    Mail::mailer('smtp_pool')->raw(
                        "Halo,\n\nEmail uji coba ini dikirim otomatis melalui Multi-SMTP Pool Ruang Lari.\n"
                        . "Kategori Routing : " . strtoupper($category) . "\n"
                        . "Waktu            : " . now()->format('d M Y H:i:s') . "\n",
                        function ($m) use ($toEmail, $category) {
                            $m->to($toEmail)
                                ->subject('[Ruang Lari] Tes SMTP Pool (' . strtoupper($category) . ')');
                        }
                    );
                });

                $latency = (int) round((microtime(true) - $started) * 1000);

                return response()->json([
                    'success' => true,
                    'message' => "Email uji kategori {$category} berhasil dikirim ke {$toEmail} via SMTP Pool ({$latency} ms).",
                    'latency_ms' => $latency,
                    'accounts' => $smtpPool->getPublicAccountsWithStats(),
                    'stats' => $smtpPool->getSummaryStats(),
                ]);
            } catch (\Throwable $e) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal kirim via SMTP Pool: ' . $e->getMessage(),
                ], 422);
            }
        }

        $accInput = $validated['account'] ?? [];
        $accId = trim((string) ($accInput['id'] ?? ''));

        // Merge with saved account so empty password reuses stored encrypted password
        $savedById = [];
        foreach ($smtpPool->getRawAccounts() as $raw) {
            $savedById[$raw['id']] = $raw;
        }

        $account = [
            'id' => $accId,
            'host' => trim((string) ($accInput['host'] ?? ($savedById[$accId]['host'] ?? ''))),
            'port' => (int) ($accInput['port'] ?? ($savedById[$accId]['port'] ?? 465)),
            'encryption' => (string) ($accInput['encryption'] ?? ($savedById[$accId]['encryption'] ?? 'smtps')),
            'username' => trim((string) ($accInput['username'] ?? ($savedById[$accId]['username'] ?? ''))),
            'password' => (string) ($accInput['password'] ?? ''),
            'password_encrypted' => (string) ($savedById[$accId]['password_encrypted'] ?? ''),
            'from_address' => trim((string) ($accInput['from_address'] ?? ($savedById[$accId]['from_address'] ?? ''))),
            'from_name' => trim((string) ($accInput['from_name'] ?? ($savedById[$accId]['from_name'] ?? ''))),
            'role' => (string) ($accInput['role'] ?? ($savedById[$accId]['role'] ?? 'all')),
        ];

        if ($account['host'] === '' || $account['username'] === '') {
            return response()->json([
                'success' => false,
                'message' => 'Host SMTP dan Username wajib diisi terlebih dahulu.',
            ], 422);
        }

        $result = $smtpPool->testAccount($account, $toEmail);

        return response()->json(array_merge($result, [
            'accounts' => $smtpPool->getPublicAccountsWithStats(),
            'stats' => $smtpPool->getSummaryStats(),
        ]), $result['success'] ? 200 : 422);
    }

    public function resetMailCooldown(Request $request, SmtpPoolService $smtpPool)
    {
        $validated = $request->validate([
            'account_id' => 'required|string|max:80',
        ]);

        $smtpPool->clearCooldown($validated['account_id']);

        return response()->json([
            'success' => true,
            'message' => 'Cooldown dan status error akun berhasil direset.',
            'accounts' => $smtpPool->getPublicAccountsWithStats(),
            'stats' => $smtpPool->getSummaryStats(),
        ]);
    }
}
