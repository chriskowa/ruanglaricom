@extends('layouts.pacerhub')
@php($withSidebar = true)

@section('title', 'Platform Settings')

@section('content')
<div class="min-h-screen pt-20 pb-10 px-4 md:px-8 font-sans text-slate-200" x-data="{ 
    activeTab: (new URLSearchParams(window.location.search)).get('tab') || 'general',
    bankAccounts: {{ json_encode($settings['moota_bank_accounts'] ?? []) }},
    whatsappGateways: {{ json_encode($settings['whatsapp_gateways'] ?? []) }},
    smtpAccounts: {{ json_encode($settings['mail_smtp_accounts'] ?? []) }},
    smtpStats: {{ json_encode($settings['mail_pool_stats'] ?? []) }},
    smtpTestEmail: {{ json_encode(auth()->user()->email ?? 'admin@ruanglari.com') }},
    smtpTestCategory: 'transactional',
    smtpTestingId: null,
    smtpTestAlert: null,
    addAccount() {
        this.bankAccounts.push({ bank_type: 'bca', name: '', account_number: '', bank_id: '' });
    },
    removeAccount(index) {
        this.bankAccounts.splice(index, 1);
    },
    addGateway() {
        this.whatsappGateways.push({
            name: 'Device ' + (this.whatsappGateways.length + 1),
            category: 'all',
            app_key: '',
            auth_key: '',
            is_active: true
        });
    },
    removeGateway(index) {
        this.whatsappGateways.splice(index, 1);
    },
    addSmtpAccount() {
        const nextNum = this.smtpAccounts.length + 1;
        this.smtpAccounts.push({
            id: 'smtp_' + Date.now() + '_' + nextNum,
            label: 'SMTP Account #' + nextNum,
            role: 'blast',
            host: 'mx6.mailspace.id',
            port: 465,
            encryption: 'smtps',
            username: '',
            password: '',
            has_password: false,
            from_address: '',
            from_name: 'Ruang Lari',
            daily_limit: 220,
            hourly_limit: 45,
            is_active: true,
            sent_today: 0,
            sent_this_hour: 0,
            daily_remaining: 220,
            hourly_remaining: 45,
            in_cooldown: false,
            cooldown_until: null,
            last_error: null,
            last_used_at: null
        });
    },
    removeSmtpAccount(index) {
        this.smtpAccounts.splice(index, 1);
    },
    serializeSmtpAccounts() {
        return JSON.stringify(this.smtpAccounts.map(a => ({
            id: a.id || '',
            label: a.label || '',
            role: a.role || 'all',
            host: a.host || '',
            port: Number(a.port) || 465,
            encryption: a.encryption || 'smtps',
            username: a.username || '',
            password: a.password || '',
            from_address: a.from_address || a.username || '',
            from_name: a.from_name || '',
            daily_limit: Number(a.daily_limit) || 220,
            hourly_limit: Number(a.hourly_limit) || 45,
            is_active: !!a.is_active
        })));
    },
    mergeSmtpStats(updatedAccounts, updatedStats) {
        if (updatedStats) this.smtpStats = updatedStats;
        if (!Array.isArray(updatedAccounts)) return;
        const map = {};
        updatedAccounts.forEach(u => { map[u.id] = u; });
        this.smtpAccounts.forEach(a => {
            const u = map[a.id];
            if (!u) return;
            a.sent_today = u.sent_today;
            a.sent_this_hour = u.sent_this_hour;
            a.daily_remaining = u.daily_remaining;
            a.hourly_remaining = u.hourly_remaining;
            a.in_cooldown = u.in_cooldown;
            a.cooldown_until = u.cooldown_until;
            a.last_error = u.last_error;
            a.last_used_at = u.last_used_at;
        });
    },
    async testSmtpAccount(acc, sendEmail) {
        const key = (acc.id || acc.username || 'acc') + (sendEmail ? '_send' : '_auth');
        this.smtpTestingId = key;
        this.smtpTestAlert = null;
        try {
            const res = await fetch('{{ route('admin.integration.settings.mail-test') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    mode: 'account',
                    to_email: sendEmail ? (this.smtpTestEmail || '') : null,
                    account: {
                        id: acc.id || '',
                        host: acc.host || '',
                        port: Number(acc.port) || 465,
                        encryption: acc.encryption || 'smtps',
                        username: acc.username || '',
                        password: acc.password || '',
                        from_address: acc.from_address || acc.username || '',
                        from_name: acc.from_name || '',
                        role: acc.role || 'all'
                    }
                })
            });
            const data = await res.json();
            this.smtpTestAlert = { ok: !!data.success, text: data.message || (data.success ? 'Berhasil.' : 'Gagal menguji SMTP.') };
            this.mergeSmtpStats(data.accounts, data.stats);
        } catch (e) {
            this.smtpTestAlert = { ok: false, text: 'Kesalahan jaringan: ' + (e.message || 'Gagal menghubungi server.') };
        } finally {
            this.smtpTestingId = null;
        }
    },
    async testSmtpPool() {
        this.smtpTestingId = 'pool';
        this.smtpTestAlert = null;
        try {
            const res = await fetch('{{ route('admin.integration.settings.mail-test') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}'
                },
                body: JSON.stringify({
                    mode: 'pool',
                    category: this.smtpTestCategory,
                    to_email: this.smtpTestEmail || ''
                })
            });
            const data = await res.json();
            this.smtpTestAlert = { ok: !!data.success, text: data.message || (data.success ? 'Berhasil.' : 'Gagal mengirim via pool.') };
            this.mergeSmtpStats(data.accounts, data.stats);
        } catch (e) {
            this.smtpTestAlert = { ok: false, text: 'Kesalahan jaringan: ' + (e.message || 'Gagal menghubungi server.') };
        } finally {
            this.smtpTestingId = null;
        }
    },
    async resetSmtpCooldown(acc) {
        if (!acc.id) return;
        this.smtpTestingId = acc.id + '_reset';
        try {
            const res = await fetch('{{ route('admin.integration.settings.mail-reset-cooldown') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}'
                },
                body: JSON.stringify({ account_id: acc.id })
            });
            const data = await res.json();
            this.smtpTestAlert = { ok: !!data.success, text: data.message || 'Cooldown direset.' };
            this.mergeSmtpStats(data.accounts, data.stats);
        } catch (e) {
            this.smtpTestAlert = { ok: false, text: 'Gagal mereset cooldown.' };
        } finally {
            this.smtpTestingId = null;
        }
    }
}">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-8 gap-4">
        <div>
            <h1 class="text-3xl font-black italic tracking-tighter text-white">PLATFORM <span class="text-primary">SETTINGS</span></h1>
            <p class="text-slate-400 mt-1">Manage general configuration, financials, and integrations.</p>
        </div>
        <nav class="flex" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-3">
                <li class="inline-flex items-center">
                    <a href="#" class="inline-flex items-center text-sm font-medium text-slate-400 hover:text-primary">Admin</a>
                </li>
                <li>
                    <div class="flex items-center">
                        <svg class="w-3 h-3 text-slate-500 mx-1" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 6 10">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m1 9 4-4-4-4"/>
                        </svg>
                        <span class="ml-1 text-sm font-medium text-white md:ml-2">Settings</span>
                    </div>
                </li>
            </ol>
        </nav>
    </div>

    <!-- Tabs Navigation -->
    <div class="flex flex-wrap gap-2 mb-8 border-b border-slate-800 pb-1">
        <button @click="activeTab = 'general'" 
            :class="activeTab === 'general' ? 'border-primary text-primary' : 'border-transparent text-slate-400 hover:text-slate-200 hover:border-slate-700'"
            class="px-6 py-3 border-b-2 font-bold text-sm tracking-wide transition-colors">
            GENERAL & SOCIALS
        </button>
        <button @click="activeTab = 'finance'" 
            :class="activeTab === 'finance' ? 'border-primary text-primary' : 'border-transparent text-slate-400 hover:text-slate-200 hover:border-slate-700'"
            class="px-6 py-3 border-b-2 font-bold text-sm tracking-wide transition-colors">
            FINANCE
        </button>
        <button @click="activeTab = 'integrations'" 
            :class="activeTab === 'integrations' ? 'border-primary text-primary' : 'border-transparent text-slate-400 hover:text-slate-200 hover:border-slate-700'"
            class="px-6 py-3 border-b-2 font-bold text-sm tracking-wide transition-colors">
            INTEGRATIONS (SEO/ADS)
        </button>
        <button @click="activeTab = 'whatsapp'" 
            :class="activeTab === 'whatsapp' ? 'border-primary text-primary' : 'border-transparent text-slate-400 hover:text-slate-200 hover:border-slate-700'"
            class="px-6 py-3 border-b-2 font-bold text-sm tracking-wide transition-colors">
            WHATSAPP GATEWAY
        </button>
        <button @click="activeTab = 'email'" 
            :class="activeTab === 'email' ? 'border-primary text-primary' : 'border-transparent text-slate-400 hover:text-slate-200 hover:border-slate-700'"
            class="px-6 py-3 border-b-2 font-bold text-sm tracking-wide transition-colors">
            EMAIL &amp; SMTP
        </button>
        <button @click="activeTab = 'maps'" 
            :class="activeTab === 'maps' ? 'border-primary text-primary' : 'border-transparent text-slate-400 hover:text-slate-200 hover:border-slate-700'"
            class="px-6 py-3 border-b-2 font-bold text-sm tracking-wide transition-colors">
            MAPS & RUTE
        </button>
    </div>

    <!-- Content -->
    <div class="max-w-4xl">
        <div class="bg-slate-900 border border-slate-800 rounded-2xl p-6 md:p-8 shadow-xl relative overflow-hidden">
            <!-- Neon Glow Effect -->
            <div class="absolute top-0 right-0 w-64 h-64 bg-primary/5 rounded-full blur-3xl -mr-32 -mt-32 pointer-events-none"></div>

            @if (session('success'))
                <div class="mb-6 p-4 rounded-xl bg-green-500/10 border border-green-500/20 text-green-400 flex items-center gap-3">
                    <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            <form action="{{ route('admin.integration.settings.update') }}" method="POST">
                @csrf
                <input type="hidden" name="active_tab" :value="activeTab">
                
                <!-- General Tab -->
                <div x-show="activeTab === 'general'" class="space-y-6">
                    <div class="flex items-center gap-3 mb-8 border-b border-slate-800 pb-4">
                        <div class="p-2 bg-slate-800 rounded-lg text-primary">
                            <i class="flaticon-381-internet text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-white">General Information</h2>
                    </div>

                    <div class="grid md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-300 uppercase tracking-wider">Site Title</label>
                            <input type="text" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                name="site_title" value="{{ $settings['site_title'] }}">
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-300 uppercase tracking-wider">Tagline</label>
                            <input type="text" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                name="site_tagline" value="{{ $settings['site_tagline'] }}">
                        </div>
                    </div>

                    <div class="grid md:grid-cols-2 gap-6 pt-4 border-t border-slate-800/50">
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-300 uppercase tracking-wider">Contact Email</label>
                            <input type="email" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                name="contact_email" value="{{ $settings['contact_email'] }}">
                        </div>
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-300 uppercase tracking-wider">WhatsApp Number</label>
                            <input type="text" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                name="contact_whatsapp" placeholder="628123456789" value="{{ $settings['contact_whatsapp'] }}">
                        </div>
                    </div>

                    <div class="space-y-4 pt-4 border-t border-slate-800/50">
                        <h3 class="text-sm font-bold text-slate-500 uppercase tracking-wider mb-2">Social Media Links</h3>
                        
                        <div class="grid md:grid-cols-2 gap-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-slate-800 flex items-center justify-center text-pink-500"><i class="fab fa-instagram"></i></div>
                                <input type="url" class="flex-1 bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-slate-200 text-sm focus:outline-none focus:border-primary transition" 
                                    name="social_instagram" placeholder="https://instagram.com/..." value="{{ $settings['social_instagram'] }}">
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-slate-800 flex items-center justify-center text-white"><i class="fab fa-tiktok"></i></div>
                                <input type="url" class="flex-1 bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-slate-200 text-sm focus:outline-none focus:border-primary transition" 
                                    name="social_tiktok" placeholder="https://tiktok.com/@..." value="{{ $settings['social_tiktok'] }}">
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-slate-800 flex items-center justify-center text-blue-500"><i class="fab fa-facebook-f"></i></div>
                                <input type="url" class="flex-1 bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-slate-200 text-sm focus:outline-none focus:border-primary transition" 
                                    name="social_facebook" placeholder="https://facebook.com/..." value="{{ $settings['social_facebook'] }}">
                            </div>
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg bg-slate-800 flex items-center justify-center text-red-500"><i class="fab fa-youtube"></i></div>
                                <input type="url" class="flex-1 bg-slate-950 border border-slate-700 rounded-xl px-4 py-2 text-slate-200 text-sm focus:outline-none focus:border-primary transition" 
                                    name="social_youtube" placeholder="https://youtube.com/..." value="{{ $settings['social_youtube'] }}">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Finance Tab -->
                <div x-show="activeTab === 'finance'" class="space-y-6" style="display: none;">
                    <div class="flex items-center gap-3 mb-8 border-b border-slate-800 pb-4">
                        <div class="p-2 bg-slate-800 rounded-lg text-primary">
                            <i class="flaticon-381-controls-3 text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-white">Financial Configuration</h2>
                    </div>

                    <div class="grid md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-300 uppercase tracking-wider">Platform Fee (%)</label>
                            <div class="relative">
                                <input type="number" step="0.01" class="w-full bg-slate-950 border border-slate-700 rounded-xl pl-4 pr-12 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                    name="platform_fee_percent" value="{{ $settings['platform_fee_percent'] }}">
                                <div class="absolute inset-y-0 right-0 flex items-center pr-4 pointer-events-none">
                                    <span class="text-slate-500 font-bold">%</span>
                                </div>
                            </div>
                            <p class="text-xs text-slate-500">Persentase potongan admin untuk setiap transaksi marketplace/event.</p>
                        </div>

                        <div class="space-y-2">
                            <label class="text-sm font-bold text-slate-300 uppercase tracking-wider">Default Platform Fee Event (Rp)</label>
                            <div class="relative">
                                <span class="absolute left-3 top-3 text-slate-500 font-bold">Rp</span>
                                <input type="number" class="w-full bg-slate-950 border border-slate-700 rounded-xl pl-10 pr-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                    name="default_platform_fee" value="{{ $settings['default_platform_fee'] ?? 5000 }}">
                            </div>
                            <p class="text-xs text-slate-500">Biaya platform fee per tiket peserta yang otomatis berlaku pada event buatan EO.</p>
                        </div>
                    </div>

                    <!-- Moota Integration -->
                    <div class="pt-8 mt-8 border-t border-slate-800">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="p-2 bg-slate-800 rounded-lg text-green-400">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            </div>
                            <h3 class="text-lg font-bold text-white">Moota Payment Integration</h3>
                        </div>

                        <div class="space-y-6">
                            <div class="flex items-center gap-4">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="hidden" name="moota_is_active" value="0">
                                    <input type="checkbox" name="moota_is_active" value="1" class="sr-only peer" {{ $settings['moota_is_active'] ? 'checked' : '' }}>
                                    <div class="w-11 h-6 bg-slate-700 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-green-800 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600"></div>
                                    <span class="ml-3 text-sm font-medium text-slate-300">Enable Moota Payment</span>
                                </label>
                            </div>

                            <div class="grid md:grid-cols-2 gap-6">
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-slate-300 uppercase tracking-wider">API Token</label>
                                    <input type="password" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                        name="moota_api_token" value="{{ $settings['moota_api_token'] }}" placeholder="Enter Moota API Token">
                                </div>
                                <div class="space-y-2">
                                    <label class="text-sm font-bold text-slate-300 uppercase tracking-wider">Webhook Secret</label>
                                    <input type="text" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                        name="moota_webhook_secret" value="{{ $settings['moota_webhook_secret'] }}" placeholder="Random Secret String">
                                </div>
                            </div>
                            
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-slate-300 uppercase tracking-wider">Bank ID (Optional)</label>
                                <input type="text" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                    name="moota_bank_id" value="{{ $settings['moota_bank_id'] }}" placeholder="Specific Bank ID from Moota">
                                <p class="text-xs text-slate-500">Leave empty to accept all banks connected to Moota.</p>
                            </div>

                            <div class="space-y-2">
                                <label class="text-sm font-bold text-slate-300 uppercase tracking-wider">Payment Instructions</label>
                                <textarea rows="4" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                    name="moota_instructions" placeholder="Silakan transfer ke rekening BCA 1234567890 a.n PT Ruang Lari...">{{ $settings['moota_instructions'] }}</textarea>
                            </div>

                            <!-- Moota Bank Accounts Editor -->
                            <div class="space-y-4 pt-4 border-t border-slate-800/50">
                                <div class="flex justify-between items-center">
                                    <div>
                                        <label class="text-sm font-bold text-slate-300 uppercase tracking-wider block">Moota Bank Accounts</label>
                                        <span class="text-xs text-slate-500">Add the bank accounts where users should transfer funds.</span>
                                    </div>
                                    <button type="button" @click="addAccount()" class="bg-primary/10 hover:bg-primary/20 text-primary border border-primary/20 hover:border-primary/40 font-bold py-1.5 px-4 rounded-xl text-xs transition flex items-center gap-2">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                        Add Bank Account
                                    </button>
                                </div>

                                <input type="hidden" name="moota_bank_accounts" :value="JSON.stringify(bankAccounts)">

                                <div class="space-y-3">
                                    <template x-for="(acc, index) in bankAccounts" :key="index">
                                        <div class="bg-slate-950/40 border border-slate-800 rounded-xl p-4 relative group space-y-3">
                                            <button type="button" @click="removeAccount(index)" class="absolute top-4 right-4 text-slate-500 hover:text-red-400 transition" title="Remove Account">
                                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                            </button>

                                            <div class="grid md:grid-cols-4 gap-4">
                                                <div class="space-y-1">
                                                    <label class="text-xs font-bold text-slate-400 uppercase tracking-wider">Bank Type</label>
                                                    <select class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-sm text-slate-200 focus:outline-none focus:border-primary transition" 
                                                        x-model="acc.bank_type">
                                                        <option value="bca">BCA</option>
                                                        <option value="mandiri">Mandiri</option>
                                                        <option value="bni">BNI</option>
                                                        <option value="bri">BRI</option>
                                                        <option value="cimb">CIMB Niaga</option>
                                                        <option value="permata">Permata</option>
                                                        <option value="other">Other / E-Wallet</option>
                                                    </select>
                                                </div>

                                                <div class="space-y-1 md:col-span-2">
                                                    <label class="text-xs font-bold text-slate-400 uppercase tracking-wider">Account Number</label>
                                                    <input type="text" placeholder="e.g. 3312233671" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-sm text-slate-200 focus:outline-none focus:border-primary transition" 
                                                        x-model="acc.account_number" required>
                                                </div>

                                                <div class="space-y-1">
                                                    <label class="text-xs font-bold text-slate-400 uppercase tracking-wider">Bank ID (Dashboard)</label>
                                                    <input type="text" placeholder="e.g. bpPkB9d4WB2" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-sm text-slate-200 focus:outline-none focus:border-primary transition" 
                                                        x-model="acc.bank_id">
                                                </div>
                                            </div>

                                            <div class="space-y-1">
                                                <label class="text-xs font-bold text-slate-400 uppercase tracking-wider">Account Name</label>
                                                <input type="text" placeholder="e.g. PT RUANG LARI" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-sm text-slate-200 focus:outline-none focus:border-primary transition" 
                                                    x-model="acc.name" required>
                                            </div>
                                        </div>
                                    </template>

                                    <template x-if="bankAccounts.length === 0">
                                        <div class="p-6 bg-slate-950/20 rounded-xl border border-dashed border-slate-800 text-center text-slate-500 text-sm">
                                            No bank accounts added. Click "Add Bank Account" to configure bank details for Moota payments.
                                        </div>
                                    </template>
                                </div>
                            </div>
                            
                            <div class="p-4 bg-slate-800/50 rounded-xl border border-slate-700/50">
                                <p class="text-sm text-slate-400">Webhook URL: <code class="text-primary">{{ url('/api/moota/webhook') }}</code></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Integrations Tab -->
                <div x-show="activeTab === 'integrations'" class="space-y-6" style="display: none;">
                    <div class="flex items-center gap-3 mb-8 border-b border-slate-800 pb-4">
                        <div class="p-2 bg-slate-800 rounded-lg text-primary">
                            <i class="flaticon-381-settings-2 text-xl"></i>
                        </div>
                        <h2 class="text-xl font-bold text-white">Tracking & SEO Integrations</h2>
                    </div>

                    <div class="grid md:grid-cols-3 gap-4 md:gap-8 items-start">
                        <label class="text-sm font-bold text-slate-300 uppercase tracking-wider pt-2">Google Analytics<br><span class="text-xs font-normal text-slate-500 normal-case">(Measurement ID)</span></label>
                        <div class="md:col-span-2 space-y-2">
                            <input type="text" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                name="google_analytics" placeholder="G-XXXXXXXXXX" value="{{ $settings['google_analytics'] }}">
                            <p class="text-xs text-slate-500">Enter your GA4 Measurement ID.</p>
                        </div>
                    </div>

                    <div class="grid md:grid-cols-3 gap-4 md:gap-8 items-start border-t border-slate-800/50 pt-6">
                        <label class="text-sm font-bold text-slate-300 uppercase tracking-wider pt-2">Google Search Console</label>
                        <div class="md:col-span-2 space-y-2">
                            <input type="text" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                name="google_search_console" placeholder="HTML Tag Content" value="{{ $settings['google_search_console'] }}">
                            <p class="text-xs text-slate-500">Enter only the <code class="bg-slate-800 px-1 py-0.5 rounded text-primary">content</code> value of the meta tag named <code class="text-slate-400">google-site-verification</code>.</p>
                        </div>
                    </div>

                    <div class="grid md:grid-cols-3 gap-4 md:gap-8 items-start border-t border-slate-800/50 pt-6">
                        <label class="text-sm font-bold text-slate-300 uppercase tracking-wider pt-2">Bing Search Console</label>
                        <div class="md:col-span-2 space-y-2">
                            <input type="text" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                name="bing_search_console" placeholder="HTML Tag Content" value="{{ $settings['bing_search_console'] }}">
                            <p class="text-xs text-slate-500">Enter only the <code class="bg-slate-800 px-1 py-0.5 rounded text-primary">content</code> value of the meta tag named <code class="text-slate-400">msvalidate.01</code>.</p>
                        </div>
                    </div>

                     <div class="grid md:grid-cols-3 gap-4 md:gap-8 items-start border-t border-slate-800/50 pt-6">
                        <label class="text-sm font-bold text-slate-300 uppercase tracking-wider pt-2">Google Ads<br><span class="text-xs font-normal text-slate-500 normal-case">(Conversion ID)</span></label>
                        <div class="md:col-span-2 space-y-2">
                            <input type="text" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                name="google_ads_tag" placeholder="AW-XXXXXXXXXX" value="{{ $settings['google_ads_tag'] }}">
                            <p class="text-xs text-slate-500">Enter your Google Ads Conversion ID.</p>
                        </div>
                    </div>
                </div>

                <!-- WhatsApp Tab -->
                <div x-show="activeTab === 'whatsapp'" class="space-y-6" style="display: none;">
                    <div class="flex items-center gap-3 mb-8 border-b border-slate-800 pb-4">
                        <div class="p-2 bg-slate-800 rounded-lg text-primary">
                            <svg class="w-6 h-6 text-primary" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.536 0 1.52 1.115 2.988 1.264 3.186.149.198 2.19 3.361 5.27 4.69 2.151.928 2.988.94 3.518.865.592-.084 1.758-.717 2.006-1.41.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.381a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                        </div>
                        <h2 class="text-xl font-bold text-white">WhatsApp Gateway Settings</h2>
                    </div>

                    <div class="space-y-6">
                        <div class="flex items-center gap-4">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="hidden" name="whatsapp_is_active" value="0">
                                <input type="checkbox" name="whatsapp_is_active" value="1" class="sr-only peer" {{ $settings['whatsapp_is_active'] ? 'checked' : '' }}>
                                <div class="w-11 h-6 bg-slate-700 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-green-800 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-600"></div>
                                <span class="ml-3 text-sm font-medium text-slate-300">Enable WhatsApp Gateway</span>
                            </label>
                        </div>

                        <div class="grid md:grid-cols-2 gap-6">
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-slate-300 uppercase tracking-wider">Default App Key (Fallback)</label>
                                <input type="password" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                    name="whatsapp_app_key" value="{{ $settings['whatsapp_app_key'] }}" placeholder="Enter WhatsApp App Key">
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-bold text-slate-300 uppercase tracking-wider">Default Auth Key (Fallback)</label>
                                <input type="password" class="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-3 text-slate-200 focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-slate-600" 
                                    name="whatsapp_auth_key" value="{{ $settings['whatsapp_auth_key'] }}" placeholder="Enter WhatsApp Auth Key">
                            </div>
                        </div>

                        <!-- Multi-Device WhatsApp Gateways Editor -->
                        <div class="space-y-4 pt-6 border-t border-slate-800">
                            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                                <div>
                                    <label class="text-sm font-bold text-slate-300 uppercase tracking-wider block">Multi-Device Gateways (Multi App Key & Auth Key)</label>
                                    <span class="text-xs text-slate-500">Daftarkan beberapa nomor WA dengan peran spesifik agar pengiriman terpisah & aman dari keblokir.</span>
                                </div>
                                <button type="button" @click="addGateway()" class="bg-primary/10 hover:bg-primary/20 text-primary border border-primary/20 hover:border-primary/40 font-bold py-2 px-4 rounded-xl text-xs transition flex items-center gap-2">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/></svg>
                                    Add WhatsApp Gateway
                                </button>
                            </div>

                            <input type="hidden" name="whatsapp_gateways" :value="JSON.stringify(whatsappGateways)">

                            <div class="space-y-3">
                                <template x-for="(gw, index) in whatsappGateways" :key="index">
                                    <div class="bg-slate-950/60 border border-slate-800 rounded-xl p-4 relative group space-y-3">
                                        <button type="button" @click="removeGateway(index)" class="absolute top-4 right-4 text-slate-500 hover:text-red-400 transition" title="Remove Gateway">
                                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>

                                        <div class="grid md:grid-cols-4 gap-4">
                                            <div class="space-y-1">
                                                <label class="text-xs font-bold text-slate-400 uppercase tracking-wider">Nama Device / Nomor</label>
                                                <input type="text" placeholder="e.g. Nomor WA OTP" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-sm text-slate-200 focus:outline-none focus:border-primary transition" 
                                                    x-model="gw.name" required>
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-xs font-bold text-slate-400 uppercase tracking-wider">Peran / Kategori</label>
                                                <select class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-sm text-slate-200 focus:outline-none focus:border-primary transition" 
                                                    x-model="gw.category">
                                                    <option value="all">Semua / Rotasi (All)</option>
                                                    <option value="otp">Khusus OTP & Auth</option>
                                                    <option value="reminder">Khusus Pengingat Latihan</option>
                                                    <option value="transactional">Khusus Transaksi Order</option>
                                                    <option value="broadcast">Khusus Broadcast Admin</option>
                                                </select>
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-xs font-bold text-slate-400 uppercase tracking-wider">App Key</label>
                                                <input type="password" placeholder="Enter App Key" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-sm text-slate-200 focus:outline-none focus:border-primary transition" 
                                                    x-model="gw.app_key" required>
                                            </div>
                                            <div class="space-y-1">
                                                <label class="text-xs font-bold text-slate-400 uppercase tracking-wider">Auth Key</label>
                                                <input type="password" placeholder="Enter Auth Key" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-sm text-slate-200 focus:outline-none focus:border-primary transition" 
                                                    x-model="gw.auth_key" required>
                                            </div>
                                        </div>

                                        <div class="flex items-center justify-between pt-2 border-t border-slate-800/40">
                                            <label class="inline-flex items-center cursor-pointer">
                                                <input type="checkbox" x-model="gw.is_active" class="sr-only peer">
                                                <div class="w-9 h-5 bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-green-600 relative"></div>
                                                <span class="ml-2.5 text-xs font-bold" :class="gw.is_active ? 'text-green-400' : 'text-slate-500'" x-text="gw.is_active ? 'Status: Aktif' : 'Status: Non-Aktif'"></span>
                                            </label>
                                        </div>
                                    </div>
                                </template>

                                <template x-if="whatsappGateways.length === 0">
                                    <div class="p-6 bg-slate-950/20 rounded-xl border border-dashed border-slate-800 text-center text-slate-500 text-sm">
                                        Belum ada nomor/device WA Gateway terdaftar. Klik "Add WhatsApp Gateway" untuk menambah multi-device.
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="p-4 bg-slate-800/50 rounded-xl border border-slate-700/50 text-slate-400 text-xs leading-relaxed space-y-1">
                            <span class="font-bold text-white block mb-1">Catatan Multi-Gateway:</span>
                            <p>• Menggunakan provider gateway <a href="https://wa.jituproperty.com/" target="_blank" class="text-primary hover:underline font-semibold">Jitu Property</a>.</p>
                            <p>• <strong>Kategori Khas</strong>: Sistem akan memprioritaskan gateway sesuai kategori (misal: OTP memakai gateway OTP). Jika ada beberapa gateway untuk kategori yang sama, sistem melakukan <em>Load Balancing (Rotasi Bergantian)</em> secara otomatis.</p>
                            <p>• <strong>Failover Otomatis</strong>: Jika satu gateway gagal/koneksi terputus, sistem akan otomatis menguji pengiriman dengan gateway aktif lainnya.</p>
                        </div>
                    </div>
                </div>

                <!-- Email & Multi-SMTP Pool Tab -->
                <div x-show="activeTab === 'email'" class="space-y-6" style="display: none;">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-800">
                        <div>
                            <h2 class="text-xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">Email &amp; Multi-SMTP Pool</h2>
                            <p class="text-xs text-slate-300 mt-1">Kelola banyak akun SMTP langsung dari Admin tanpa ubah file .env. Sistem otomatis membagi beban, menyamakan alamat From, dan failover jika limit tercapai.</p>
                        </div>
                        <span class="px-2.5 py-1 rounded text-xs font-mono font-semibold border shrink-0"
                            :class="smtpStats.is_active ? 'bg-lime-950/60 text-lime-300 border-lime-500/40' : 'bg-slate-800 text-slate-300 border-slate-700'"
                            x-text="smtpStats.is_active ? 'POOL AKTIF' : 'MODE .ENV DEFAULT'"></span>
                    </div>

                    <!-- Live Capacity Summary -->
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
                        <div class="p-4 rounded-lg bg-slate-950 border border-slate-800">
                            <div class="text-xs text-slate-400">Akun Aktif</div>
                            <div class="mt-1 text-lg font-mono font-bold text-white">
                                <span x-text="smtpStats.active_accounts ?? 0"></span>
                                <span class="text-xs text-slate-400 font-normal">/ <span x-text="smtpStats.total_accounts ?? 0"></span></span>
                            </div>
                        </div>
                        <div class="p-4 rounded-lg bg-slate-950 border border-slate-800">
                            <div class="text-xs text-slate-400">Terkirim Hari Ini</div>
                            <div class="mt-1 text-lg font-mono font-bold text-lime-300">
                                <span x-text="smtpStats.total_sent_today ?? 0"></span>
                                <span class="text-xs text-slate-400 font-normal">/ <span x-text="smtpStats.total_daily_cap ?? 0"></span></span>
                            </div>
                        </div>
                        <div class="p-4 rounded-lg bg-slate-950 border border-slate-800">
                            <div class="text-xs text-slate-400">Kapasitas Blast / Hari</div>
                            <div class="mt-1 text-lg font-mono font-bold text-white" x-text="(smtpStats.blast_daily_cap ?? 0).toLocaleString('id-ID')"></div>
                            <div class="text-[11px] font-mono text-slate-400 mt-0.5"><span x-text="smtpStats.blast_hourly_cap ?? 0"></span> email/jam</div>
                        </div>
                        <div class="p-4 rounded-lg bg-slate-950 border border-slate-800">
                            <div class="text-xs text-slate-400">Transaksional / Hari</div>
                            <div class="mt-1 text-lg font-mono font-bold text-white" x-text="(smtpStats.transactional_daily_cap ?? 0).toLocaleString('id-ID')"></div>
                            <div class="text-[11px] text-slate-400 mt-0.5">+ spillover otomatis</div>
                        </div>
                    </div>

                    <!-- Master Toggles & Default Headers -->
                    <div class="p-5 rounded-lg bg-slate-950 border border-slate-800 space-y-5">
                        <div class="grid md:grid-cols-2 gap-4">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="hidden" name="mail_pool_is_active" value="0">
                                <input type="checkbox" name="mail_pool_is_active" value="1" class="mt-1 h-4 w-4 rounded border-slate-700 bg-slate-900 text-lime-400 focus:ring-lime-400" {{ !empty($settings['mail_pool_is_active']) ? 'checked' : '' }}>
                                <span>
                                    <span class="block text-sm font-semibold text-white">Aktifkan Multi-SMTP Pool</span>
                                    <span class="block text-xs text-slate-300 mt-0.5">Override default mailer `.env` agar semua email aplikasi otomatis dikirim melalui daftar akun SMTP di bawah.</span>
                                </span>
                            </label>

                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="hidden" name="mail_pool_fallback_env" value="0">
                                <input type="checkbox" name="mail_pool_fallback_env" value="1" class="mt-1 h-4 w-4 rounded border-slate-700 bg-slate-900 text-lime-400 focus:ring-lime-400" {{ !empty($settings['mail_pool_fallback_env']) ? 'checked' : '' }}>
                                <span>
                                    <span class="block text-sm font-semibold text-white">Fallback ke SMTP `.env` (DomaiNesia)</span>
                                    <span class="block text-xs text-slate-300 mt-0.5">
                                        Jika semua akun pool penuh atau cooldown, alihkan ke SMTP `.env`
                                        @if(!empty($settings['env_mail_host']))
                                            (<span class="font-mono text-slate-200">{{ $settings['env_mail_host'] }}</span>).
                                        @else
                                            (jika terkonfigurasi).
                                        @endif
                                    </span>
                                </span>
                            </label>
                        </div>

                        <div class="grid md:grid-cols-2 gap-4 pt-4 border-t border-slate-800">
                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-slate-200">Default Nama Pengirim (From Name)</label>
                                <input type="text" name="mail_pool_default_from_name" value="{{ $settings['mail_pool_default_from_name'] ?? 'Ruang Lari' }}"
                                    placeholder="Ruang Lari"
                                    class="w-full bg-slate-900 border border-slate-700 rounded-md px-3.5 py-2.5 text-sm text-white placeholder-slate-400 focus:outline-none focus:border-lime-400">
                            </div>
                            <div class="space-y-1.5">
                                <label class="block text-xs font-semibold text-slate-200">Default Reply-To Address</label>
                                <input type="email" name="mail_pool_default_reply_to" value="{{ $settings['mail_pool_default_reply_to'] ?? 'admin@ruanglari.com' }}"
                                    placeholder="admin@ruanglari.com"
                                    class="w-full bg-slate-900 border border-slate-700 rounded-md px-3.5 py-2.5 text-sm font-mono text-white placeholder-slate-400 focus:outline-none focus:border-lime-400">
                                <p class="text-xs text-slate-400">Balasan peserta dari akun `noreply1..4` otomatis diarahkan ke alamat ini.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Test Alert Banner -->
                    <template x-if="smtpTestAlert">
                        <div class="p-3.5 rounded-md border text-xs font-medium flex items-start justify-between gap-3"
                            :class="smtpTestAlert.ok ? 'bg-lime-950/50 border-lime-500/40 text-lime-200' : 'bg-rose-950/50 border-rose-500/40 text-rose-200'">
                            <span x-text="smtpTestAlert.text"></span>
                            <button type="button" @click="smtpTestAlert = null" class="text-slate-300 hover:text-white shrink-0 font-bold">Tutup</button>
                        </div>
                    </template>

                    <!-- Quick Test Send Bar -->
                    <div class="p-4 rounded-lg bg-slate-950 border border-slate-800 flex flex-col md:flex-row md:items-end gap-3">
                        <div class="flex-1 space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-200">Email Tujuan Uji Coba (Test Send)</label>
                            <input type="email" x-model="smtpTestEmail" placeholder="email-kamu@gmail.com"
                                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3.5 py-2 text-sm font-mono text-white placeholder-slate-400 focus:outline-none focus:border-lime-400">
                        </div>
                        <div class="w-full md:w-44 space-y-1.5">
                            <label class="block text-xs font-semibold text-slate-200">Kategori Uji Pool</label>
                            <select x-model="smtpTestCategory"
                                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-sm text-white focus:outline-none focus:border-lime-400">
                                <option value="transactional">Transaksional</option>
                                <option value="blast">Blast / Reminder</option>
                            </select>
                        </div>
                        <button type="button" @click="testSmtpPool()" :disabled="smtpTestingId !== null"
                            class="px-4 py-2 rounded-md bg-slate-800 hover:bg-slate-700 disabled:opacity-50 text-white border border-slate-700 text-xs font-semibold transition shrink-0">
                            <span x-text="smtpTestingId === 'pool' ? 'Mengirim...' : 'Test Kirim via Pool'"></span>
                        </button>
                    </div>

                    <!-- Multi-SMTP Accounts Repeater -->
                    <div class="space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-semibold text-white">Daftar Akun SMTP</h3>
                                <p class="text-xs text-slate-300 mt-0.5">Password disimpan terenkripsi di database. Kosongkan kolom password saat edit jika tidak ingin mengganti password lama.</p>
                            </div>
                            <button type="button" @click="addSmtpAccount()"
                                class="px-3.5 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold transition shrink-0">
                                + Tambah Akun SMTP
                            </button>
                        </div>

                        <input type="hidden" name="mail_smtp_accounts" :value="serializeSmtpAccounts()">

                        <div class="space-y-3.5">
                            <template x-for="(acc, idx) in smtpAccounts" :key="acc.id || idx">
                                <div class="p-4 rounded-lg bg-slate-950 border border-slate-800 space-y-4">
                                    <!-- Card Top Status Bar -->
                                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-slate-800">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-bold text-white font-mono" x-text="acc.username || acc.label || ('Akun #' + (idx + 1))"></span>
                                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold"
                                                :class="acc.role === 'transactional' ? 'bg-sky-950/60 text-sky-300' : (acc.role === 'blast' ? 'bg-amber-950/60 text-amber-300' : 'bg-slate-800 text-slate-200')"
                                                x-text="acc.role === 'transactional' ? 'Transaksional' : (acc.role === 'blast' ? 'Blast / Reminder' : 'Semua / Rotasi')"></span>
                                            <template x-if="acc.in_cooldown">
                                                <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-rose-950/60 text-rose-300" x-text="'Cooldown s/d ' + acc.cooldown_until"></span>
                                            </template>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-xs font-mono text-slate-300">
                                                Hari ini: <strong class="text-lime-300" x-text="acc.sent_today ?? 0"></strong>/<span x-text="acc.daily_limit"></span>
                                                · Jam ini: <strong class="text-white" x-text="acc.sent_this_hour ?? 0"></strong>/<span x-text="acc.hourly_limit"></span>
                                            </span>
                                            <template x-if="acc.last_used_at">
                                                <span class="text-[11px] font-mono text-slate-400" x-text="'Last: ' + acc.last_used_at"></span>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Last Error Notice if Any -->
                                    <template x-if="acc.last_error">
                                        <div class="p-2.5 rounded-md bg-rose-950/40 border border-rose-500/30 text-xs text-rose-200 flex items-center justify-between gap-2">
                                            <span class="break-all" x-text="'Error terakhir: ' + acc.last_error"></span>
                                            <button type="button" @click="resetSmtpCooldown(acc)" class="px-2 py-1 rounded bg-slate-900 hover:bg-slate-800 text-slate-200 text-[11px] font-semibold shrink-0">Reset</button>
                                        </div>
                                    </template>

                                    <!-- Row 1: Identity & Role -->
                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                                        <div class="md:col-span-4 space-y-1">
                                            <label class="block text-xs font-semibold text-slate-300">Label Akun</label>
                                            <input type="text" x-model="acc.label" placeholder="e.g. Noreply 1 (Blast)"
                                                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-sm text-white focus:outline-none focus:border-lime-400">
                                        </div>
                                        <div class="md:col-span-4 space-y-1">
                                            <label class="block text-xs font-semibold text-slate-300">Peran Routing</label>
                                            <select x-model="acc.role"
                                                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-sm text-white focus:outline-none focus:border-lime-400">
                                                <option value="transactional">Transaksional (E-Ticket, OTP, Order)</option>
                                                <option value="blast">Blast &amp; Racepack Reminder</option>
                                                <option value="all">Semua / Rotasi Umum</option>
                                            </select>
                                        </div>
                                        <div class="md:col-span-2 space-y-1">
                                            <label class="block text-xs font-semibold text-slate-300">Batas / Hari</label>
                                            <input type="number" min="1" max="50000" x-model.number="acc.daily_limit"
                                                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                                        </div>
                                        <div class="md:col-span-2 space-y-1">
                                            <label class="block text-xs font-semibold text-slate-300">Batas / Jam</label>
                                            <input type="number" min="1" max="5000" x-model.number="acc.hourly_limit"
                                                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                                        </div>
                                    </div>

                                    <!-- Row 2: Server & Auth -->
                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                                        <div class="md:col-span-4 space-y-1">
                                            <label class="block text-xs font-semibold text-slate-300">Outgoing SMTP Host</label>
                                            <input type="text" x-model="acc.host" placeholder="mx6.mailspace.id"
                                                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                                        </div>
                                        <div class="md:col-span-2 space-y-1">
                                            <label class="block text-xs font-semibold text-slate-300">Port</label>
                                            <input type="number" min="1" max="65535" x-model.number="acc.port" placeholder="465"
                                                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                                        </div>
                                        <div class="md:col-span-3 space-y-1">
                                            <label class="block text-xs font-semibold text-slate-300">Enkripsi</label>
                                            <select x-model="acc.encryption"
                                                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-sm text-white focus:outline-none focus:border-lime-400">
                                                <option value="smtps">SSL / SMTPS (Port 465)</option>
                                                <option value="smtp">TLS / STARTTLS (Port 587)</option>
                                                <option value="none">Tanpa Enkripsi (Port 25)</option>
                                            </select>
                                        </div>
                                        <div class="md:col-span-3 space-y-1">
                                            <label class="block text-xs font-semibold text-slate-300">From Name (Opsional)</label>
                                            <input type="text" x-model="acc.from_name" placeholder="Ruang Lari"
                                                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-sm text-white focus:outline-none focus:border-lime-400">
                                        </div>
                                    </div>

                                    <!-- Row 3: Credentials & From Address -->
                                    <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
                                        <div class="md:col-span-4 space-y-1">
                                            <label class="block text-xs font-semibold text-slate-300">Username / Email Login</label>
                                            <input type="text" x-model="acc.username" @input="if (!acc.from_address) acc.from_address = acc.username" placeholder="noreply1@ruanglari.com"
                                                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                                        </div>
                                        <div class="md:col-span-4 space-y-1">
                                            <label class="block text-xs font-semibold text-slate-300">
                                                Password SMTP
                                                <span x-show="acc.has_password" class="text-[11px] font-normal text-lime-300 ml-1">(tersimpan)</span>
                                            </label>
                                            <input type="password" x-model="acc.password" autocomplete="new-password"
                                                :placeholder="acc.has_password ? 'Kosongkan jika tidak diganti' : 'Masukkan password SMTP'"
                                                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-sm font-mono text-white placeholder-slate-400 focus:outline-none focus:border-lime-400">
                                        </div>
                                        <div class="md:col-span-4 space-y-1">
                                            <label class="block text-xs font-semibold text-slate-300">From Address</label>
                                            <input type="email" x-model="acc.from_address" placeholder="noreply1@ruanglari.com"
                                                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-sm font-mono text-white focus:outline-none focus:border-lime-400">
                                        </div>
                                    </div>

                                    <!-- Card Footer Actions -->
                                    <div class="flex flex-wrap items-center justify-between gap-3 pt-3 border-t border-slate-800">
                                        <label class="inline-flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" x-model="acc.is_active" class="h-4 w-4 rounded border-slate-700 bg-slate-900 text-lime-400 focus:ring-lime-400">
                                            <span class="text-xs font-semibold" :class="acc.is_active ? 'text-lime-300' : 'text-slate-400'" x-text="acc.is_active ? 'Aktif digunakan' : 'Non-aktif (dijeda)'"></span>
                                        </label>

                                        <div class="flex flex-wrap items-center gap-2">
                                            <button type="button" @click="testSmtpAccount(acc, false)" :disabled="smtpTestingId !== null"
                                                class="px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 disabled:opacity-50 text-slate-200 border border-slate-700 text-xs font-semibold transition">
                                                <span x-text="smtpTestingId === ((acc.id || acc.username || 'acc') + '_auth') ? 'Menguji...' : 'Tes Login'"></span>
                                            </button>
                                            <button type="button" @click="testSmtpAccount(acc, true)" :disabled="smtpTestingId !== null"
                                                class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 disabled:opacity-50 text-white border border-slate-700 text-xs font-semibold transition">
                                                <span x-text="smtpTestingId === ((acc.id || acc.username || 'acc') + '_send') ? 'Mengirim...' : 'Kirim Email Uji'"></span>
                                            </button>
                                            <button type="button" @click="removeSmtpAccount(idx)"
                                                class="px-2.5 py-1.5 rounded-md bg-slate-900 hover:bg-rose-950/60 text-rose-400 border border-slate-800 text-xs font-semibold transition">
                                                Hapus
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <template x-if="smtpAccounts.length === 0">
                                <div class="p-6 rounded-lg bg-slate-950 border border-dashed border-slate-800 text-center text-slate-300 text-sm">
                                    Belum ada akun SMTP terdaftar. Klik "+ Tambah Akun SMTP" untuk mulai konfigurasi.
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="p-4 rounded-lg bg-slate-950 border border-slate-800 text-slate-300 text-xs leading-relaxed space-y-1.5">
                        <span class="font-semibold text-white block">Cara Kerja Rotasi &amp; Keamanan Multi-SMTP:</span>
                        <p>1. Akun dengan peran <strong class="text-white">Transaksional</strong> diprioritaskan untuk E-Ticket, OTP, Invoice, dan Reset Password. Jika kuota harian habis, otomatis spillover ke akun aktif lainnya agar email penting tetap terkirim.</p>
                        <p>2. Akun dengan peran <strong class="text-white">Blast &amp; Racepack Reminder</strong> otomatis dirotasi merata (least-used) sehingga beban 250 email/hari/user terbagi rapi dan tidak pernah mengganggu jalur transaksional.</p>
                        <p>3. Setiap pengiriman otomatis menyamakan header <code class="font-mono text-slate-200">From</code> dengan akun SMTP yang dipilih agar lolos SPF/DKIM, serta memasang <code class="font-mono text-slate-200">Reply-To</code> ke alamat default.</p>
                    </div>
                </div>

                <!-- Maps & Routing Tab -->
                <div x-show="activeTab === 'maps'" class="space-y-6" x-data="{ mapProvider: '{{ $settings['map_provider'] ?? 'openstreetmap' }}' }">
                    <div class="flex items-center gap-3 mb-6 border-b border-slate-800 pb-4">
                        <h2 class="text-xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">Pengaturan Peta &amp; Navigasi Rute</h2>
                    </div>

                    <div class="grid md:grid-cols-2 gap-6">
                        <div class="space-y-2">
                            <label for="map_provider" class="block text-sm font-semibold text-slate-200">Provider Peta Utama</label>
                            <select id="map_provider" name="map_provider" x-model="mapProvider"
                                class="w-full bg-slate-950 border border-slate-700 rounded-md px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-primary">
                                <option value="openstreetmap">OpenFreeMap / OpenStreetMap (Gratis Komersial, Tanpa Token)</option>
                                <option value="mapbox">Mapbox (Menggunakan Access Token)</option>
                            </select>
                            <p class="text-xs text-slate-300">Mode OpenFreeMap / OpenStreetMap gratis untuk penggunaan komersial, memakai vector tile OpenFreeMap serta routing OSRM dan pencarian Nominatim.</p>
                        </div>

                        <div class="space-y-2">
                            <label for="map_osm_style" class="block text-sm font-semibold text-slate-200">Gaya Peta OpenFreeMap / OSM Default</label>
                            <select id="map_osm_style" name="map_osm_style"
                                class="w-full bg-slate-950 border border-slate-700 rounded-md px-3.5 py-2.5 text-sm text-white focus:outline-none focus:border-primary">
                                <option value="liberty" @selected(($settings['map_osm_style'] ?? 'liberty') === 'liberty')>OpenFreeMap Liberty (Tajam &amp; Detail - Default)</option>
                                <option value="bright" @selected(($settings['map_osm_style'] ?? 'liberty') === 'bright')>OpenFreeMap Bright (Cerah &amp; Bersih)</option>
                                <option value="positron" @selected(($settings['map_osm_style'] ?? 'liberty') === 'positron')>OpenFreeMap Positron (Minimalis Terang)</option>
                                <option value="dark" @selected(($settings['map_osm_style'] ?? 'liberty') === 'dark')>OpenFreeMap Dark (Mode Gelap)</option>
                                <option value="fiord" @selected(($settings['map_osm_style'] ?? 'liberty') === 'fiord')>OpenFreeMap Fiord (Dark Blue Modern)</option>
                                <option value="osm" @selected(($settings['map_osm_style'] ?? 'liberty') === 'osm')>OpenStreetMap Standard Raster (tile.openstreetmap.org)</option>
                            </select>
                            <p class="text-xs text-slate-300">Berlaku sebagai tampilan utama peta di seluruh halaman.</p>
                        </div>
                    </div>

                    <div class="space-y-2 pt-4 border-t border-slate-800">
                        <label for="mapbox_token" class="block text-sm font-semibold text-slate-200">Mapbox Access Token (Opsional)</label>
                        <input id="mapbox_token" type="text" name="mapbox_token" value="{{ $settings['mapbox_token'] ?? '' }}"
                            placeholder="pk.eyJ1Ijoi..."
                            class="w-full bg-slate-950 border border-slate-700 rounded-md px-3.5 py-2.5 text-sm font-mono text-white placeholder-slate-400 focus:outline-none focus:border-primary">
                        <p class="text-xs text-slate-300">
                            @if(!empty($settings['env_mapbox_configured']))
                                Fallback token dari konfigurasi server (`.env`) tersedia dan akan dipakai hanya jika Provider Peta disetel ke Mapbox serta kolom ini dikosongkan.
                            @else
                                Tidak ada token di `.env`. Isi kolom ini jika ingin beralih kembali ke Mapbox di masa mendatang.
                            @endif
                        </p>
                    </div>

                    <div class="p-4 bg-slate-950 rounded-lg border border-slate-800 text-slate-200 text-xs leading-relaxed space-y-1.5">
                        <span class="font-semibold text-white block">Halaman yang Mengikuti Pengaturan Ini:</span>
                        <p class="text-slate-300">Buat Rute Lari, Database GPX (Explorer &amp; Detail), Pace Pro, Peta Aktivitas, Prediksi Event, Live Run, Explorer Kalender Event, dan Run Connect.</p>
                    </div>
                </div>

                <div class="flex justify-end pt-8 border-t border-slate-800 mt-8">
                    <button type="submit" class="bg-primary hover:bg-lime-400 text-slate-900 font-bold py-3 px-8 rounded-xl transition transform hover:scale-[1.02] active:scale-[0.98] shadow-lg shadow-primary/20">
                        Save All Changes
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
