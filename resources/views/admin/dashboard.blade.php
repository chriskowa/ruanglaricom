@extends('layouts.pacerhub')
@php($withSidebar = true)

@section('title', 'Admin Dashboard')

@section('content')
<div id="admin-dashboard-app" class="min-h-screen pt-6 pb-10 px-4 md:px-8 relative overflow-hidden font-sans">
    
    @if (session('success'))
        <div class="mb-6 p-4 rounded-md bg-rl-surface border border-rl-accent text-rl-text flex items-center gap-3 relative z-10">
            <svg class="w-5 h-5 flex-shrink-0 text-rl-accent" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Hero Section -->
    <div class="mb-8 pb-5 border-b border-rl-border relative z-10">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
            <div>
                <p class="text-rl-accent font-mono text-xs tracking-widest uppercase mb-1">System Administration</p>
                <h1 class="text-2xl md:text-3xl font-bold text-rl-text tracking-tight">
                    {{ strtoupper(auth()->user()->name) }}
                </h1>
            </div>
            <div class="flex flex-wrap gap-2.5">
                <a href="{{ route('admin.theme.settings') }}" class="px-4 py-2.5 rounded-md bg-rl-surface border border-rl-border text-rl-text hover:border-rl-accent transition-colors font-semibold text-xs flex items-center gap-2">
                    Theme &amp; Tampilan
                </a>
                <a href="{{ route('admin.users.index') }}" class="px-4 py-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-rl-text hover:border-rl-accent transition-colors font-semibold text-xs flex items-center gap-2">
                    Manage Users
                </a>
                <a href="{{ route('admin.transactions.index') }}" class="px-4 py-2.5 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg font-bold transition-colors text-xs flex items-center gap-2">
                    Transactions
                </a>
            </div>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-4 mb-8 relative z-10">
        
        <!-- Total Users -->
        <div class="bg-rl-surface border border-rl-border rounded-lg p-5 hover:border-rl-accent transition-colors group">
            <div class="flex justify-between items-start mb-3">
                <div class="w-9 h-9 rounded-md bg-rl-surface-2 flex items-center justify-center text-rl-muted group-hover:text-rl-accent transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                </div>
                <span class="text-[11px] font-mono text-rl-muted uppercase">Total Users</span>
            </div>
            <h3 class="text-2xl font-bold font-mono text-rl-text tabular-nums">{{ \App\Models\User::count() }}</h3>
            <div class="mt-1.5 text-xs text-rl-secondary font-medium">Active Accounts</div>
        </div>

        <!-- Total Programs -->
        <div class="bg-rl-surface border border-rl-border rounded-lg p-5 hover:border-rl-accent transition-colors group">
            <div class="flex justify-between items-start mb-3">
                <div class="w-9 h-9 rounded-md bg-rl-surface-2 flex items-center justify-center text-rl-muted group-hover:text-rl-accent transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                </div>
                <span class="text-[11px] font-mono text-rl-muted uppercase">Programs</span>
            </div>
            <h3 class="text-2xl font-bold font-mono text-rl-text tabular-nums">{{ \App\Models\Program::count() }}</h3>
            <div class="mt-1.5 text-xs text-rl-secondary font-medium">Training Plans</div>
        </div>

        <!-- Total Events -->
        <div class="bg-rl-surface border border-rl-border rounded-lg p-5 hover:border-rl-accent transition-colors group">
            <div class="flex justify-between items-start mb-3">
                <div class="w-9 h-9 rounded-md bg-rl-surface-2 flex items-center justify-center text-rl-muted group-hover:text-rl-accent transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                </div>
                <span class="text-[11px] font-mono text-rl-muted uppercase">Events</span>
            </div>
            <h3 class="text-2xl font-bold font-mono text-rl-text tabular-nums">{{ \App\Models\Event::count() }}</h3>
            <div class="mt-1.5 text-xs text-rl-secondary font-medium">Races Organized</div>
        </div>

        <!-- System Status -->
        <div class="bg-rl-surface border border-rl-border rounded-lg p-5 hover:border-rl-accent transition-colors group">
            <div class="flex justify-between items-start mb-3">
                <div class="w-9 h-9 rounded-md bg-rl-surface-2 flex items-center justify-center text-rl-muted group-hover:text-green-500 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01" /></svg>
                </div>
                <span class="text-[11px] font-mono text-rl-muted uppercase">System Status</span>
            </div>
            <h3 class="text-2xl font-bold text-rl-text">Online</h3>
            <div class="mt-1.5 text-xs text-green-500 font-semibold">All services operational</div>
        </div>

        <!-- WhatsApp Gateway Status Card -->
        @php($waActive = (bool) \App\Models\AppSettings::get('whatsapp_is_active', false))
        <div onclick="openWhatsappSettingsModal()" class="bg-rl-surface border border-rl-border rounded-lg p-5 hover:border-rl-accent transition-colors group cursor-pointer">
            <div class="flex justify-between items-start mb-3">
                <div class="w-9 h-9 rounded-md bg-rl-surface-2 flex items-center justify-center text-rl-muted group-hover:text-green-500 transition-colors">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946C.06 5.348 5.397.01 12.008.01c3.202.001 6.212 1.253 8.477 3.52 2.262 2.268 3.51 5.28 3.507 8.483-.006 6.66-5.344 11.997-11.957 11.997a11.903 11.903 0 01-5.688-1.448L.057 24zm6.305-1.655a9.882 9.882 0 005.683 1.449h.005c5.46 0 9.902-4.443 9.907-9.908.002-2.65-1.03-5.14-2.898-7.01C17.19 5.006 14.7 3.972 12.05 3.972c-5.462 0-9.904 4.443-9.909 9.909-.001 2.09.547 4.12 1.588 5.925l-.235-.382-3.742.983.998-3.648-.214-.361a9.824 9.824 0 01-1.378-5.03c.004-4.887 3.51-8.91 8.413-9.81z"/>
                    </svg>
                </div>
                <span class="text-[11px] font-mono text-rl-muted uppercase">WhatsApp Gateway</span>
            </div>
            <h3 class="text-2xl font-bold {{ $waActive ? 'text-green-500' : 'text-rl-muted' }}">
                {{ $waActive ? 'Active' : 'Disabled' }}
            </h3>
            <div class="mt-1.5 text-xs {{ $waActive ? 'text-green-500' : 'text-rl-muted' }} font-semibold">
                {{ $waActive ? 'Click to configure' : 'Click to enable' }}
            </div>
        </div>
    </div>

    <!-- Admin Tools -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        
        <!-- Quick Actions -->
        <div class="lg:col-span-2 bg-rl-surface border border-rl-border rounded-lg p-6">
            <h3 class="text-lg font-semibold text-rl-text mb-5">Administrative Tools</h3>
            <div class="grid grid-cols-2 md:grid-cols-3 gap-3.5">
                <a href="{{ route('admin.users.index') }}" class="p-4 rounded-md bg-rl-surface-2 border border-rl-border hover:border-rl-accent transition-colors group text-center">
                    <div class="w-10 h-10 rounded-md bg-rl-surface text-rl-accent flex items-center justify-center mx-auto mb-2.5">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                    </div>
                    <span class="text-sm font-semibold text-rl-text">User Management</span>
                </a>
                <a href="{{ route('admin.transactions.index') }}" class="p-4 rounded-md bg-rl-surface-2 border border-rl-border hover:border-rl-accent transition-colors group text-center">
                    <div class="w-10 h-10 rounded-md bg-rl-surface text-rl-accent flex items-center justify-center mx-auto mb-2.5">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                    </div>
                    <span class="text-sm font-semibold text-rl-text">Transactions</span>
                </a>
                <a href="{{ route('admin.races.index') }}" class="p-4 rounded-md bg-rl-surface-2 border border-rl-border hover:border-rl-accent transition-colors group text-center">
                    <div class="w-10 h-10 rounded-md bg-rl-surface text-rl-accent flex items-center justify-center mx-auto mb-2.5">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.384-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" /></svg>
                    </div>
                    <span class="text-sm font-semibold text-rl-text">Race Master</span>
                </a>
                <a href="{{ route('admin.pacers.index') }}" class="p-4 rounded-md bg-rl-surface-2 border border-rl-border hover:border-rl-accent transition-colors group text-center">
                    <div class="w-10 h-10 rounded-md bg-rl-surface text-rl-accent flex items-center justify-center mx-auto mb-2.5">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                    </div>
                    <span class="text-sm font-semibold text-rl-text">Verifikasi Pacer</span>
                </a>
                <a href="{{ route('admin.pacer-bookings.index') }}" class="p-4 rounded-md bg-rl-surface-2 border border-rl-border hover:border-rl-accent transition-colors group text-center">
                    <div class="w-10 h-10 rounded-md bg-rl-surface text-rl-accent flex items-center justify-center mx-auto mb-2.5">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" /></svg>
                    </div>
                    <span class="text-sm font-semibold text-rl-text">Transaksi Pacer</span>
                </a>
                <a href="{{ route('admin.theme.settings') }}" class="p-4 rounded-md bg-rl-surface-2 border border-rl-border hover:border-rl-accent transition-colors group text-center">
                    <div class="w-10 h-10 rounded-md bg-rl-surface text-rl-accent flex items-center justify-center mx-auto mb-2.5">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" /></svg>
                    </div>
                    <span class="text-sm font-semibold text-rl-text">Theme &amp; Tampilan</span>
                </a>
            </div>
        </div>

        <!-- System Logs -->
        <div class="space-y-6">
            <div class="bg-rl-surface border border-rl-border rounded-lg p-6">
                <h3 class="text-sm font-bold text-rl-text uppercase tracking-wider mb-4 border-b border-rl-border pb-2">Recent Logs</h3>
                <div class="space-y-4">
                    <div class="flex items-start gap-3">
                        <div class="w-2 h-2 rounded-full bg-green-500 mt-1.5 shrink-0"></div>
                        <div>
                            <p class="text-xs text-rl-secondary">System backup completed successfully.</p>
                            <p class="text-[10px] text-rl-muted">2 mins ago</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="w-2 h-2 rounded-full bg-yellow-500 mt-1.5 shrink-0"></div>
                        <div>
                            <p class="text-xs text-rl-secondary">High traffic detected on API endpoint.</p>
                            <p class="text-[10px] text-rl-muted">15 mins ago</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div class="w-2 h-2 rounded-full bg-blue-500 mt-1.5 shrink-0"></div>
                        <div>
                            <p class="text-xs text-rl-secondary">System status healthy &amp; theme cache active.</p>
                            <p class="text-[10px] text-rl-muted">1 hour ago</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- WhatsApp Gateway Settings Modal -->
<div id="whatsapp-settings-modal" class="fixed inset-0 z-50 hidden">
    <div class="absolute inset-0 bg-black/75" onclick="closeWhatsappSettingsModal()"></div>
    <div class="fixed inset-0 flex items-center justify-center p-4">
        <div class="relative w-full max-w-md bg-rl-surface border border-rl-border rounded-lg p-6 shadow-xl overflow-hidden">
            <div class="flex justify-between items-start mb-5">
                <div>
                    <h3 class="text-lg font-bold text-rl-text tracking-tight flex items-center gap-2">
                        WHATSAPP GATEWAY
                    </h3>
                    <p class="text-xs text-rl-muted mt-1">Configure your WhatsApp Jitu Property keys.</p>
                </div>
                <button type="button" onclick="closeWhatsappSettingsModal()" class="text-rl-muted hover:text-rl-text transition-colors cursor-pointer">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <form action="{{ route('admin.integration.settings.update') }}" method="POST" class="space-y-4">
                @csrf
                <div class="flex items-center justify-between p-4 bg-rl-surface-2 border border-rl-border rounded-md">
                    <div>
                        <span class="text-sm font-bold text-rl-text block">Status Integrasi</span>
                        <span class="text-[11px] text-rl-muted">Aktifkan pengiriman pesan WhatsApp</span>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="hidden" name="whatsapp_is_active" value="0">
                        <input type="checkbox" name="whatsapp_is_active" value="1" class="sr-only peer" {{ \App\Models\AppSettings::get('whatsapp_is_active', false) ? 'checked' : '' }}>
                        <div class="w-11 h-6 bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-green-500"></div>
                    </label>
                </div>

                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-rl-secondary uppercase tracking-wider">App Key</label>
                    <input type="password" class="w-full bg-rl-bg border border-rl-border rounded-md px-3.5 py-2.5 text-sm text-rl-text focus:outline-none focus:border-rl-accent transition" 
                        name="whatsapp_app_key" value="{{ \App\Models\AppSettings::get('whatsapp_app_key') }}" placeholder="App Key Jitu Property">
                </div>

                <div class="space-y-1.5">
                    <label class="text-xs font-semibold text-rl-secondary uppercase tracking-wider">Auth Key</label>
                    <input type="password" class="w-full bg-rl-bg border border-rl-border rounded-md px-3.5 py-2.5 text-sm text-rl-text focus:outline-none focus:border-rl-accent transition" 
                        name="whatsapp_auth_key" value="{{ \App\Models\AppSettings::get('whatsapp_auth_key') }}" placeholder="Auth Key Jitu Property">
                </div>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" onclick="closeWhatsappSettingsModal()" class="px-4 py-2 rounded-md border border-rl-border hover:bg-rl-surface-2 text-rl-secondary text-sm font-semibold transition cursor-pointer">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg font-bold text-sm transition cursor-pointer">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function openWhatsappSettingsModal() {
    const modal = document.getElementById('whatsapp-settings-modal');
    modal.classList.remove('hidden');
}

function closeWhatsappSettingsModal() {
    const modal = document.getElementById('whatsapp-settings-modal');
    modal.classList.add('hidden');
}
</script>
@endsection
