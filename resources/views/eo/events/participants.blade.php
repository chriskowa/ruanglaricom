@extends('layouts.pacerhub')

@php
    $withSidebar = true;
@endphp

@section('title', 'Participants - ' . $event->name)

@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Bebas+Neue&family=Montserrat:wght@400;700;800&display=swap" rel="stylesheet">
    <style id="eo-col-visibility-style"></style>
    <script>
        // Apply column visibility immediately to prevent layout flash
        (function() {
            try {
                var saved = localStorage.getItem('eo_participants_cols_v1');
                var def = {
                    participant: true,
                    id_card: false,
                    pic_info: false,
                    notes: false,
                    jersey_size: true,
                    blood_type: false,
                    addons: false,
                    category_bib: true,
                    age_group: false,
                    coupon: false,
                    payment: true,
                    approval: true,
                    pickup: true,
                    actions: true
                };
                var state = saved ? Object.assign({}, def, JSON.parse(saved)) : def;
                var css = '';
                for (var key in state) {
                    if (state[key] === false) {
                        css += '.col-' + key + ' { display: none !important; }\n';
                    }
                }
                var styleEl = document.getElementById('eo-col-visibility-style');
                if (styleEl) styleEl.textContent = css;
            } catch(e) {}
        })();

        if (typeof tailwind !== 'undefined') {
            tailwind.config = tailwind.config || {};
            tailwind.config.theme = tailwind.config.theme || {};
            tailwind.config.theme.extend = tailwind.config.theme.extend || {};
            tailwind.config.theme.extend.colors = {
                ...(tailwind.config.theme.extend.colors || {}),
                neon: {
                    ...((tailwind.config.theme.extend.colors && tailwind.config.theme.extend.colors.neon) || {}),
                    cyan: '#06b6d4',
                    purple: '#a855f7',
                    green: '#22c55e',
                    yellow: '#eab308',
                }
            };
        }
    </script>
@endpush

@section('content')
<div id="eo-participants-app" class="min-h-screen pt-20 pb-10 px-4 md:px-8 relative overflow-hidden font-sans">
    
    <!-- Header -->
    <div class="mb-8 relative z-10 print:hidden" data-aos="fade-up">
        <nav class="flex mb-2" aria-label="Breadcrumb">
            <ol class="inline-flex items-center space-x-1 md:space-x-3">
                <li class="inline-flex items-center">
                    <a href="{{ route('eo.dashboard') }}" class="inline-flex items-center text-sm font-medium text-slate-400 hover:text-white">
                        <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"></path></svg>
                        Dashboard
                    </a>
                </li>
                <li>
                    <div class="flex items-center">
                        <svg class="w-6 h-6 text-slate-600" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path></svg>
                        <a href="{{ route('eo.events.index') }}" class="ml-1 text-sm font-medium text-slate-400 hover:text-white md:ml-2">Master Events</a>
                    </div>
                </li>
                <li>
                    <div class="flex items-center">
                        <svg class="w-6 h-6 text-slate-600" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"></path></svg>
                        <span class="ml-1 text-sm font-medium text-white md:ml-2">Participants</span>
                    </div>
                </li>
            </ol>
        </nav>
        <div class="flex flex-col md:flex-row md:justify-between md:items-end gap-4">
            <div>
                <h1 class="text-3xl md:text-4xl font-black text-white italic tracking-tighter">
                    EVENT <span class="text-yellow-400">PARTICIPANTS</span>
                </h1>
                <p class="text-slate-400 text-lg mt-1">{{ $event->name }}</p>
            </div>
            <div class="w-full md:w-auto">
                <div class="md:hidden grid grid-cols-3 gap-2">
                    <button type="button" onclick="openAddParticipantModal()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center justify-center gap-1.5 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                        Tambah
                    </button>
                    <button type="button" onclick="openImportCsvModal()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center justify-center gap-1.5 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                        Import
                    </button>
                    <button type="button" onclick="openParticipantsActionsModal()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center justify-center gap-1.5 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                        Menu
                    </button>
                </div>

                <div class="hidden md:flex flex-col items-end gap-2">
                    <div class="flex flex-wrap items-center justify-end gap-2">
                        <div class="flex flex-wrap items-center gap-2 rounded-xl bg-slate-900/40 border border-slate-700/60 p-1.5">
                            <a href="{{ route('eo.events.community.index', $event) }}" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center gap-1.5 transition-colors">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" /></svg>
                                Community
                            </a>
                            <button type="button" onclick="copyReportLink()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center gap-1.5 transition-colors">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
                                Copy Report Link
                            </button>
                            <button type="button" onclick="regenerateReportLink(this)" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-amber-950/50 text-amber-300 border border-amber-500/30 font-bold text-xs flex items-center gap-1.5 transition-colors" title="Buat token report link baru dan nonaktifkan link lama">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                Generate Ulang
                            </button>
                            <button type="button" onclick="sendBulkPendingReminder(this)" class="px-2.5 py-1.5 rounded-lg bg-slate-800/60 hover:bg-red-950/40 text-red-400 border border-red-500/30 font-bold text-xs flex items-center gap-1.5 transition-colors" title="Kirim reminder ke peserta pending > 1 hari">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                                Bulk Reminder
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 rounded-xl bg-slate-900/40 border border-slate-700/60 p-1.5">
                            <button type="button" onclick="openAddParticipantModal()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center gap-1.5 transition-colors">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" /></svg>
                                Tambah Peserta
                            </button>
                            <button type="button" onclick="openImportCsvModal()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center gap-1.5 transition-colors">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" /></svg>
                                Import CSV
                            </button>
                            <button type="button" onclick="openQrScanModal()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center gap-1.5 transition-colors">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h3v3H7V7zm7 0h3v3h-3V7zM7 14h3v3H7v-3zm7 0h3v3h-3v-3z" /></svg>
                                Scan QR
                            </button>
                            <a id="exportLink" href="{{ route('eo.events.participants.export', $event) }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}" class="export-link-btn px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center gap-1.5 transition-colors">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                                Export CSV
                            </a>
                            <button type="button" onclick="openBibModal()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center gap-1.5 transition-colors">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                                Print BIB
                            </button>
                            <a href="{{ route('events.bib-check', $event->slug) }}" target="_blank" rel="noopener" class="px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center gap-1.5 transition-colors" title="Buka Layar BIB Check">
                                <svg class="w-3.5 h-3.5 text-slate-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
                                BIB Check
                            </a>
                            <button type="button" onclick="openDoorprizeModal()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center gap-1.5 transition-colors">
                                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v13m0-13V6a2 2 0 112 2h-2zm0 0V5a2 2 0 10-2 2h2zm0 0H4m8 0h8m-8 0a2 2 0 102 2h-2zm0 0a2 2 0 11-2 2h2z" /></svg>
                                Doorprize
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 rounded-xl bg-slate-900/40 border border-red-500/20 p-1.5">
                            <button type="button" onclick="clearParticipants(this, false)" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-red-955/40 text-red-400 border border-red-500/30 font-bold text-xs flex items-center gap-1.5 transition-colors" title="Hapus semua peserta non-paid">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                Clear Non-Paid
                            </button>
                            <button type="button" onclick="clearParticipants(this, true)" class="px-2.5 py-1.5 rounded-lg bg-red-950/60 hover:bg-red-900 text-red-200 border border-red-800 font-bold text-xs flex items-center gap-1.5 transition-colors" title="Hapus semua peserta termasuk paid (berbahaya)">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86c1.54 0 2.5-1.67 1.73-3L13.73 4c-.77-1.33-2.69-1.33-3.46 0L3.34 16c-.77 1.33.19 3 1.73 3z" /></svg>
                                Clear ALL
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <input id="eoReportLink" type="hidden" value="{{ $reportLink }}">

    <!-- Stats Summary -->
    <div class="grid grid-cols-1 md:grid-cols-5 gap-4 mb-8 relative z-10 print:hidden">
        <div class="bg-slate-800/50 backdrop-blur border border-slate-700 rounded-xl p-4">
            <p class="text-slate-400 text-xs font-bold uppercase mb-1">Total Registered</p>
            <h3 id="statTotalRegistered" class="text-2xl font-black text-white">{{ $participants->total() }}</h3>
        </div>
        <div class="bg-green-900/20 backdrop-blur border border-green-500/30 rounded-xl p-4">
            <p class="text-green-400 text-xs font-bold uppercase mb-1">Paid & Confirmed</p>
            <h3 id="statPaidConfirmed" class="text-2xl font-black text-white">{{ \App\Models\Participant::whereHas('transaction', function($q) use ($event) { $q->where('event_id', $event->id)->where('payment_status', 'paid'); })->count() }}</h3>
        </div>
        <div class="bg-blue-900/20 backdrop-blur border border-blue-500/30 rounded-xl p-4">
            <p class="text-blue-400 text-xs font-bold uppercase mb-1">Race Pack Picked Up</p>
            <h3 id="statPickedUp" class="text-2xl font-black text-white">{{ \App\Models\Participant::whereHas('transaction', function($q) use ($event) { $q->where('event_id', $event->id); })->where('is_picked_up', true)->count() }}</h3>
        </div>
        <div class="bg-yellow-900/20 backdrop-blur border border-yellow-500/30 rounded-xl p-4">
            <p class="text-yellow-400 text-xs font-bold uppercase mb-1">Pending Pickup</p>
            <h3 id="statPendingPickup" class="text-2xl font-black text-white">{{ \App\Models\Participant::whereHas('transaction', function($q) use ($event) { $q->where('event_id', $event->id)->where('payment_status', 'paid'); })->where('is_picked_up', false)->count() }}</h3>
        </div>
        <div class="bg-purple-900/20 backdrop-blur border border-purple-500/30 rounded-xl p-4">
            <p class="text-purple-300 text-xs font-bold uppercase mb-1">Kunjungan Halaman</p>
            <h3 class="text-2xl font-black text-white">{{ number_format($eventDetailAnalytics['last30']['unique'] ?? 0) }}</h3>
            <p class="text-xs text-slate-400 mt-1">
                Today: {{ number_format($eventDetailAnalytics['today']['unique'] ?? 0) }} • Views 30d: {{ number_format($eventDetailAnalytics['last30']['views'] ?? 0) }}
            </p>
        </div>
    </div>

    <!-- Financial Summary & Detailed Breakdown -->
    @include('eo.events.partials.financial-summary', [
        'financialBreakdown' => $financialBreakdown,
        'event' => $event,
    ])

    <!-- Sales Report Card -->
    <div class="bg-slate-800 border border-slate-700 rounded-xl p-6 mb-8 relative z-10 print:border-0 print:p-0 print:mb-4">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4 print:hidden">
            <div>
                <h3 class="text-xl font-bold text-white flex items-center gap-2">
                    <svg class="w-5 h-5 text-neon-cyan" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 002 2h2a2 2 0 002-2z" /></svg>
                    Sales Performance Report
                </h3>
                <p class="text-slate-400 text-sm">Real-time slot usage and category breakdown</p>
            </div>
            <div class="flex flex-wrap gap-2">
                 <input type="date" id="reportStartDate" class="bg-slate-900 border border-slate-700 text-white text-sm rounded-lg p-2 focus:ring-neon-cyan focus:border-neon-cyan" placeholder="Start Date">
                 <input type="date" id="reportEndDate" class="bg-slate-900 border border-slate-700 text-white text-sm rounded-lg p-2 focus:ring-neon-cyan focus:border-neon-cyan" placeholder="End Date">
                 <select id="reportTicketType" class="bg-slate-900 border border-slate-700 text-white text-sm rounded-lg p-2 focus:ring-neon-cyan focus:border-neon-cyan">
                     <option value="">All Types</option>
                     <option value="early_bird">Early Bird</option>
                     <option value="regular">Regular</option>
                     <option value="late">Late</option>
                 </select>
                 <button onclick="refreshReport()" class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 p-1.5 rounded-lg transition-colors flex items-center justify-center"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg></button>
                 <button onclick="exportReportCSV()" class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-2.5 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg> Excel
                 </button>
                 <button onclick="window.print()" class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-2.5 py-1.5 rounded-lg text-xs font-bold transition-colors flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg> PDF
                 </button>
            </div>
        </div>

        <!-- Print Header -->
        <div class="hidden print:block mb-6">
            <h1 class="text-2xl font-bold text-black">Event Report: {{ $event->name }}</h1>
            <p class="text-sm text-gray-600">Generated at: {{ now()->format('d M Y H:i') }}</p>
        </div>

        <div id="reportContent" class="grid grid-cols-1 md:grid-cols-2 gap-8 print:grid-cols-2 print:gap-4">
            <!-- Metrics -->
            <div class="space-y-4">
                 <div class="bg-slate-900/50 rounded-lg p-4 border border-slate-700 print:bg-white print:border-gray-300">
                     <h4 class="text-white text-sm font-bold mb-4 border-b border-slate-700 pb-2 print:text-black print:border-gray-300">Slot Utilization</h4>
                     <div class="flex justify-between items-center mb-2">
                         <span class="text-slate-400 text-sm print:text-gray-600">Total Slots</span>
                         <span class="text-white font-bold print:text-black" id="repTotalSlots">{{ $eventReport['total_slots'] }}</span>
                     </div>
                     <div class="flex justify-between items-center mb-2">
                         <span class="text-slate-400 text-sm print:text-gray-600">Sold Slots</span>
                         <span class="text-neon-green font-bold print:text-black" id="repSoldSlots">{{ $eventReport['sold_slots'] }}</span>
                     </div>
                     <div class="flex justify-between items-center mb-2">
                         <span class="text-slate-400 text-sm print:text-gray-600">Pending Slots</span>
                         <span class="text-yellow-400 font-bold print:text-black" id="repPendingSlots">{{ $eventReport['pending_slots'] ?? 0 }}</span>
                     </div>
                     
                     @php 
                        $used = ($eventReport['sold_slots'] + ($eventReport['pending_slots'] ?? 0));
                        $percent = $eventReport['is_unlimited'] ? 0 : ($eventReport['total_slots'] > 0 ? ($used / $eventReport['total_slots'] * 100) : 0);
                     @endphp
                     <div class="w-full bg-slate-700 rounded-full h-2.5 mb-1 print:bg-gray-200">
                        <div id="repProgressBar" class="bg-neon-green h-2.5 rounded-full print:bg-black" style="width: {{ $percent }}%"></div>
                     </div>
                     <div class="flex justify-between text-xs">
                         <span class="text-slate-500 print:text-gray-500">Usage</span>
                         <span class="text-white print:text-black" id="repProgressText">{{ round($percent, 1) }}%</span>
                     </div>
                     
                     <!-- Warning -->
                     <div id="repWarning" class="{{ $eventReport['show_warning'] ? '' : 'hidden' }} mt-3 bg-red-900/30 border border-red-500/50 p-2 rounded text-red-400 text-xs flex items-center gap-2 print:text-red-600 print:border-red-600">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                        Warning: Less than 10% slots remaining!
                     </div>
                 </div>
            </div>

            <div class="space-y-4">
                <div class="bg-slate-900/50 rounded-lg p-4 border border-slate-700 print:bg-white print:border-gray-300">
                    <h4 class="text-white text-sm font-bold mb-4 border-b border-slate-700 pb-2 print:text-black print:border-gray-300">Category Breakdown</h4>
                    <div id="repBreakdown" class="space-y-3">
                        @foreach($eventReport['breakdown'] as $type => $count)
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400 capitalize print:text-gray-600">{{ str_replace('_', ' ', $type) }}</span>
                            <div class="flex items-center gap-3">
                                <div class="w-24 bg-slate-700 rounded-full h-1.5 print:hidden">
                                    <div class="bg-neon-cyan h-1.5 rounded-full" style="width: {{ $eventReport['percentages'][$type] ?? 0 }}%"></div>
                                </div>
                                <span class="text-white font-mono text-sm print:text-black">{{ $count }} ({{ $eventReport['percentages'][$type] ?? 0 }}%)</span>
                            </div>
                        </div>
                        @endforeach
                        <div class="flex items-center justify-between mt-4 pt-2 border-t border-slate-700 border-dashed print:border-gray-300">
                            <span class="text-slate-400 capitalize print:text-gray-600">Coupon Used</span>
                            <span class="text-yellow-400 font-mono text-sm print:text-black">{{ $eventReport['coupon_usage'] }}</span>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-900/50 rounded-lg p-4 border border-slate-700 print:bg-white print:border-gray-300">
                    <h4 class="text-white text-sm font-bold mb-1 border-b border-slate-700 pb-2 print:text-black print:border-gray-300">Jersey Breakdown</h4>
                    <p class="text-slate-500 text-xs mb-3 print:text-gray-500">Terpakai = paid only. Stok = kuota dari master event.</p>
                    @php
                        $jerseyCounts = $eventReport['jersey_sizes_pending_pickup'] ?? ($eventReport['jersey_sizes'] ?? []);
                        $jerseyStockQuotas = $eventReport['jersey_stock_quotas'] ?? [];
                        $jerseySizes = ['XXS','XS','S','M','L','XL','2XL','3XL','4XL','5XL'];
                        // Only show sizes that have data (either used or quota configured)
                        $jerseyActiveSizes = array_filter($jerseySizes, function($s) use ($jerseyCounts, $jerseyStockQuotas) {
                            $used = (int) ($jerseyCounts[$s] ?? $jerseyCounts[strtolower($s)] ?? $jerseyCounts[strtoupper($s)] ?? 0);
                            return $used > 0 || isset($jerseyStockQuotas[$s]);
                        });
                        if (empty($jerseyActiveSizes)) $jerseyActiveSizes = $jerseySizes;
                    @endphp
                    <div class="space-y-2">
                        {{-- Header --}}
                        <div class="grid grid-cols-4 gap-1 text-[10px] font-bold text-slate-500 uppercase tracking-wider px-1 print:text-gray-400">
                            <span>Ukuran</span>
                            <span class="text-right">Stok</span>
                            <span class="text-right">Terpakai</span>
                            <span class="text-right">Sisa</span>
                        </div>
                        @foreach($jerseyActiveSizes as $size)
                            @php
                                $used  = (int) ($jerseyCounts[$size] ?? $jerseyCounts[strtolower($size)] ?? $jerseyCounts[strtoupper($size)] ?? 0);
                                $quota = isset($jerseyStockQuotas[$size]) ? (int) $jerseyStockQuotas[$size] : null;
                                $sisa  = $quota !== null ? max(0, $quota - $used) : null;
                                $pctUsed = ($quota > 0) ? round(($used / $quota) * 100) : null;
                            @endphp
                            <div class="grid grid-cols-4 gap-1 items-center text-sm px-1 py-1 rounded {{ $sisa !== null && $sisa == 0 ? 'bg-red-900/20' : ($sisa !== null && $sisa <= 5 ? 'bg-yellow-900/20' : '') }} print:border-b print:border-gray-200">
                                <span class="text-slate-300 font-bold print:text-black">{{ $size }}</span>
                                <span class="text-right text-slate-400 font-mono print:text-gray-600">{{ $quota !== null ? number_format($quota) : '∞' }}</span>
                                <span class="text-right font-mono font-bold text-white print:text-black" id="repJerseySize_{{ $size }}">{{ $used }}</span>
                                <span class="text-right font-mono font-bold print:text-black {{ $sisa !== null && $sisa == 0 ? 'text-red-400' : ($sisa !== null && $sisa <= 5 ? 'text-yellow-400' : 'text-green-400') }}">
                                    {{ $sisa !== null ? $sisa : '∞' }}
                                </span>
                            </div>
                        @endforeach
                        {{-- Total row --}}
                        @php
                            $totalUsed  = array_sum(array_map(fn($s) => (int)($jerseyCounts[$s] ?? $jerseyCounts[strtolower($s)] ?? $jerseyCounts[strtoupper($s)] ?? 0), $jerseyActiveSizes));
                            $totalQuota = !empty($jerseyStockQuotas) ? array_sum($jerseyStockQuotas) : null;
                            $totalSisa  = $totalQuota !== null ? max(0, $totalQuota - $totalUsed) : null;
                        @endphp
                        <div class="grid grid-cols-4 gap-1 items-center text-sm px-1 pt-2 mt-1 border-t border-slate-700 print:border-gray-300">
                            <span class="text-slate-400 font-bold text-xs uppercase print:text-gray-500">TOTAL</span>
                            <span class="text-right font-mono font-bold text-slate-300 print:text-black">{{ $totalQuota !== null ? number_format($totalQuota) : '∞' }}</span>
                            <span class="text-right font-mono font-bold text-white print:text-black">{{ $totalUsed }}</span>
                            <span class="text-right font-mono font-bold text-green-400 print:text-black">{{ $totalSisa !== null ? $totalSisa : '∞' }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Table -->
    <div class="bg-card/50 backdrop-blur-md border border-slate-700/50 rounded-2xl overflow-hidden relative z-10 print:hidden">
        
        <!-- Filters -->
        <div class="p-4 border-b border-slate-700 bg-slate-900/30">
            <form id="filtersForm" method="GET" action="{{ route('eo.events.participants', $event) }}" class="flex flex-wrap gap-4 items-end">
                <input type="hidden" name="sort_by" id="sortByInput" value="{{ request('sort_by', 'created_at') }}">
                <input type="hidden" name="sort_dir" id="sortDirInput" value="{{ request('sort_dir', 'desc') }}">
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Payment Status</label>
                    <select name="payment_status" class="bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none">
                        <option value="">All Status</option>
                        <option value="pending" {{ request('payment_status') == 'pending' ? 'selected' : '' }}>Pending</option>
                        <option value="paid" {{ request('payment_status') == 'paid' ? 'selected' : '' }}>Paid</option>
                        <option value="failed" {{ request('payment_status') == 'failed' ? 'selected' : '' }}>Failed</option>
                        <option value="expired" {{ request('payment_status') == 'expired' ? 'selected' : '' }}>Expired</option>
                        <option value="cod" {{ request('payment_status') == 'cod' ? 'selected' : '' }}>COD</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Approval Review</label>
                    <select name="approval_status" class="bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none">
                        <option value="">All Approval</option>
                        <option value="approved" {{ request('approval_status') == 'approved' ? 'selected' : '' }}>Approved (Lunas)</option>
                        <option value="awaiting_payment" {{ request('approval_status') == 'awaiting_payment' ? 'selected' : '' }}>Awaiting Payment</option>
                        <option value="pending_approval" {{ request('approval_status') == 'pending_approval' ? 'selected' : '' }}>Perlu Review (Pending)</option>
                        <option value="rejected" {{ request('approval_status') == 'rejected' ? 'selected' : '' }}>Ditolak (Rejected)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Gateway / Source</label>
                    <select name="payment_gateway" class="bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none">
                        <option value="">All Gateways</option>
                        <option value="midtrans" {{ request('payment_gateway') == 'midtrans' ? 'selected' : '' }}>Midtrans</option>
                        <option value="moota" {{ request('payment_gateway') == 'moota' ? 'selected' : '' }}>Moota</option>
                        <option value="cod" {{ request('payment_gateway') == 'cod' ? 'selected' : '' }}>COD</option>
                        <option value="manual" {{ request('payment_gateway') == 'manual' ? 'selected' : '' }}>Input Manual</option>
                        <option value="manual_csv" {{ request('payment_gateway') == 'manual_csv' ? 'selected' : '' }}>Manual CSV</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Pickup Status</label>
                    <select name="is_picked_up" class="bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none">
                        <option value="">All Status</option>
                        <option value="0" {{ request('is_picked_up') === '0' ? 'selected' : '' }}>Not Picked Up</option>
                        <option value="1" {{ request('is_picked_up') === '1' ? 'selected' : '' }}>Picked Up</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Gender</label>
                    <select name="gender" class="bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none">
                        <option value="">All Gender</option>
                        <option value="male" {{ request('gender') === 'male' ? 'selected' : '' }}>Male</option>
                        <option value="female" {{ request('gender') === 'female' ? 'selected' : '' }}>Female</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Category</label>
                    <select name="category_id" class="bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none">
                        <option value="">All Categories</option>
                        @foreach($event->categories as $cat)
                            <option value="{{ $cat->id }}" {{ request('category_id') == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Kupon</label>
                    <select name="coupon_id" class="bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none">
                        <option value="">Semua Kupon</option>
                        <option value="without" {{ request('coupon_id') === 'without' ? 'selected' : '' }}>Tanpa Kupon</option>
                        <option value="with" {{ request('coupon_id') === 'with' ? 'selected' : '' }}>Dengan Kupon (Apa Saja)</option>
                        @foreach($coupons as $coupon)
                            <option value="{{ $coupon->id }}" {{ request('coupon_id') == $coupon->id ? 'selected' : '' }}>{{ $coupon->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Add-on</label>
                    <select name="addon" class="bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none">
                        <option value="">Semua Add-on</option>
                        <option value="with" {{ request('addon') === 'with' ? 'selected' : '' }}>Ada Add-on (Apa Saja)</option>
                        <option value="without" {{ request('addon') === 'without' ? 'selected' : '' }}>Tanpa Add-on</option>
                        @if(!empty($event->addons))
                            @foreach($event->addons as $addon)
                                @php $addonName = is_array($addon) ? ($addon['name'] ?? null) : ($addon->name ?? null); @endphp
                                @if($addonName)
                                    <option value="{{ $addonName }}" {{ request('addon') === $addonName ? 'selected' : '' }}>Hanya: {{ $addonName }}</option>
                                @endif
                            @endforeach
                        @endif
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Jersey Size</label>
                    <select name="jersey_size" class="bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none">
                        <option value="">All Sizes</option>
                        @php
                            $jerseySizeOptions = ['XXS','XS','S','M','L','XL','2XL','3XL','4XL','5XL'];
                        @endphp
                        @foreach($jerseySizeOptions as $jsz)
                            <option value="{{ $jsz }}" {{ request('jersey_size') === $jsz ? 'selected' : '' }}>{{ $jsz }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Age Group</label>
                    <select name="age_group" class="bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none">
                        <option value="">All Groups</option>
                        <option value="Kids 6-12" {{ request('age_group') == 'Kids 6-12' ? 'selected' : '' }}>Kids (6-12)</option>
                        <option value="Pelajar 13-17" {{ request('age_group') == 'Pelajar 13-17' ? 'selected' : '' }}>Pelajar (13-17)</option>
                        <option value="Umum" {{ request('age_group') == 'Umum' ? 'selected' : '' }}>Umum (18-39)</option>
                        <option value="Master" {{ request('age_group') == 'Master' ? 'selected' : '' }}>Master (40-44)</option>
                        <option value="Master 45+" {{ request('age_group') == 'Master 45+' ? 'selected' : '' }}>Master 45+ (45-49)</option>
                        <option value="50+" {{ request('age_group') == '50+' ? 'selected' : '' }}>50+ (&gt;= 50)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Min Age</label>
                    <input type="number" name="min_age" value="{{ request('min_age') }}" placeholder="Min" class="w-20 bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none" min="1" max="150">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Max Age</label>
                    <input type="number" name="max_age" value="{{ request('max_age') }}" placeholder="Max" class="w-20 bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none" min="1" max="150">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">Start Reg Date</label>
                    <input type="date" name="start_date" value="{{ request('start_date') }}" class="bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-400 mb-1">End Reg Date</label>
                    <input type="date" name="end_date" value="{{ request('end_date') }}" class="bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none">
                </div>
                <div class="flex-1 min-w-[200px]">
                    <label class="block text-xs font-medium text-slate-400 mb-1">Search</label>
                    <input type="text" name="search" value="{{ request('search') }}" placeholder="Nama, email, HP, BIB, Category, ID Card" class="w-full bg-slate-800 border border-slate-600 text-white text-sm rounded-lg px-3 py-2 focus:border-yellow-400 focus:outline-none">
                </div>
                <div>
                    <button type="submit" class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold py-1.5 px-3 rounded-lg transition-colors text-xs">
                        Filter
                    </button>
                    <a href="{{ route('eo.events.participants', $event) }}" class="ml-2 text-slate-400 hover:text-white text-sm">Reset</a>
                </div>
            </form>
        </div>

        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3 px-6 pb-2">
            <div class="text-xs text-slate-400">
                Showing
                <span class="font-semibold text-slate-200">
                    <span id="participantsRangeFrom">{{ $participants->firstItem() ?? 0 }}</span>-<span id="participantsRangeTo">{{ $participants->lastItem() ?? 0 }}</span>
                </span>
                of
                <span class="font-semibold text-slate-200" id="participantsTotal">
                    {{ $participants->total() }}
                </span>
                participants
            </div>
            <div class="flex items-center gap-3">
                <!-- Column Customizer Dropdown -->
                <div class="relative inline-block" id="columnSelectorWrapper">
                    <button type="button" id="btnToggleColumnDropdown" onclick="toggleColumnDropdown(event)" class="bg-slate-800 hover:bg-slate-700 border border-slate-600 text-white text-xs rounded-lg px-3 py-1.5 flex items-center gap-1.5 transition-colors focus:border-yellow-400 focus:outline-none">
                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2" />
                        </svg>
                        <span>Kolom (<span id="visibleColsCount">7</span>/14)</span>
                        <svg class="w-3 h-3 text-slate-400 ml-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                    </button>
                    <div id="columnDropdownMenu" class="absolute right-0 mt-2 w-64 bg-slate-900 border border-slate-700 rounded-lg shadow-2xl p-3 hidden z-40 text-xs">
                        <div class="flex items-center justify-between pb-2 mb-2 border-b border-slate-800">
                            <span class="font-bold text-white text-xs">Tampilan Kolom</span>
                            <div class="flex items-center gap-1.5">
                                <button type="button" onclick="setAllColumns(true)" class="text-[11px] text-yellow-400 hover:underline">Semua</button>
                                <span class="text-slate-600">•</span>
                                <button type="button" onclick="resetDefaultColumns()" class="text-[11px] text-slate-400 hover:text-white">Default</button>
                            </div>
                        </div>
                        <div class="max-h-64 overflow-y-auto space-y-1.5 pr-1 custom-scroll" id="columnCheckboxesList">
                            <!-- Populated dynamically via JS -->
                        </div>
                    </div>
                </div>

                <form method="GET" action="{{ route('eo.events.participants', $event) }}" class="flex items-center gap-2 text-xs">
                    <span class="text-slate-400">Show</span>
                    <select name="per_page" class="bg-slate-800 border border-slate-600 text-white text-xs rounded-lg px-2 py-1 focus:border-yellow-400 focus:outline-none" onchange="this.form.submit()">
                        @php
                            $perPage = (int) request('per_page', $participants->perPage());
                        @endphp
                        @foreach([10, 20, 50, 100, 200] as $size)
                            <option value="{{ $size }}" {{ $perPage === $size ? 'selected' : '' }}>{{ $size }}</option>
                        @endforeach
                    </select>
                    <span class="text-slate-400">per page</span>
                    <input type="hidden" name="payment_status" value="{{ request('payment_status') }}">
                    <input type="hidden" name="approval_status" value="{{ request('approval_status') }}">
                    <input type="hidden" name="payment_gateway" value="{{ request('payment_gateway') }}">
                    <input type="hidden" name="is_picked_up" value="{{ request('is_picked_up') }}">
                    <input type="hidden" name="gender" value="{{ request('gender') }}">
                    <input type="hidden" name="category_id" value="{{ request('category_id') }}">
                    <input type="hidden" name="coupon_id" value="{{ request('coupon_id') }}">
                    <input type="hidden" name="addon" value="{{ request('addon') }}">
                    <input type="hidden" name="jersey_size" value="{{ request('jersey_size') }}">
                    <input type="hidden" name="age_group" value="{{ request('age_group') }}">
                    <input type="hidden" name="min_age" value="{{ request('min_age') }}">
                    <input type="hidden" name="max_age" value="{{ request('max_age') }}">
                    <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                    <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                    <input type="hidden" name="search" value="{{ request('search') }}">
                    <input type="hidden" name="sort_by" value="{{ request('sort_by', 'created_at') }}">
                    <input type="hidden" name="sort_dir" value="{{ request('sort_dir', 'desc') }}">
                </form>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-slate-400">
                <thead class="bg-slate-900/50 text-xs uppercase font-bold text-slate-300">
                    <tr>
                        <th class="px-6 py-4 w-12">
                            <input type="checkbox" id="selectAll" class="rounded border-slate-600 bg-slate-800 text-yellow-500 focus:ring-yellow-500/50 cursor-pointer">
                        </th>
                        <th class="px-6 py-4 col-participant">
                            <button type="button" class="inline-flex items-center gap-2 text-slate-300 hover:text-white transition-colors" data-sort-key="name" onclick="setTableSort('name')">
                                Participant
                                <span class="sort-indicator" data-sort-indicator="name"></span>
                            </button>
                        </th>
                        <th class="px-6 py-4 col-id_card">
                            <button type="button" class="inline-flex items-center gap-2 text-slate-300 hover:text-white transition-colors" data-sort-key="id_card" onclick="setTableSort('id_card')">
                                ID Card
                                <span class="sort-indicator" data-sort-indicator="id_card"></span>
                            </button>
                        </th>
                        <th class="px-6 py-4 col-pic_info">PIC Info</th>
                        <th class="px-6 py-4 col-notes">Keterangan</th>
                        <th class="px-6 py-4 col-jersey_size">Jersey Size</th>
                        <th class="px-6 py-4 col-blood_type">Gol. Darah</th>
                        <th class="px-6 py-4 col-addons">Addons</th>
                        <th class="px-6 py-4 col-category_bib">
                            <button type="button" class="inline-flex items-center gap-2 text-slate-300 hover:text-white transition-colors" data-sort-key="bib_number" onclick="setTableSort('bib_number')">
                                Category & BIB
                                <span class="sort-indicator" data-sort-indicator="bib_number"></span>
                            </button>
                        </th>
                        <th class="px-6 py-4 col-age_group">Age Group</th>                        
                        <th class="px-6 py-4 col-coupon">
                            <button type="button" class="inline-flex items-center gap-2 text-slate-300 hover:text-white transition-colors" data-sort-key="coupon_code" onclick="setTableSort('coupon_code')">
                                Kupon
                                <span class="sort-indicator" data-sort-indicator="coupon_code"></span>
                            </button>
                        </th>
                        <th class="px-6 py-4 col-payment">
                            <button type="button" class="inline-flex items-center gap-2 text-slate-300 hover:text-white transition-colors" data-sort-key="payment_status" onclick="setTableSort('payment_status')">
                                Payment
                                <span class="sort-indicator" data-sort-indicator="payment_status"></span>
                            </button>
                        </th>
                        <th class="px-6 py-4 col-approval">Approval</th>
                        <th class="px-6 py-4 col-pickup">
                            <button type="button" class="inline-flex items-center gap-2 text-slate-300 hover:text-white transition-colors" data-sort-key="is_picked_up" onclick="setTableSort('is_picked_up')">
                                Pickup Status
                                <span class="sort-indicator" data-sort-indicator="is_picked_up"></span>
                            </button>
                        </th>
                        <th class="px-6 py-4 text-right col-actions">Actions</th>
                    </tr>
                </thead>
                <tbody id="participantsTableBody" class="divide-y divide-slate-800">
                    @forelse($participants as $participant)
                    <tr class="hover:bg-slate-800/50 transition-colors cursor-pointer"
                        onclick="if(!event.target.closest('button') && !event.target.closest('a') && !event.target.closest('.no-click')) openDetailModalFromRow(this)"
                        data-json="{{ json_encode([
                            'id' => $participant->id,
                            'name' => $participant->name,
                            'gender' => $participant->gender,
                            'gender_label' => ucfirst($participant->gender),
                            'date_of_birth' => $participant->date_of_birth ? $participant->date_of_birth->toDateString() : null,
                            'email' => $participant->email,
                            'phone' => $participant->phone,
                            'id_card' => $participant->id_card,
                            'emergency_contact_name' => $participant->emergency_contact_name,
                            'emergency_contact_number' => $participant->emergency_contact_number,
                            'target_time' => $participant->target_time,
                            'address' => $participant->address,
                            'city' => $participant->city,
                            'province' => $participant->province,
                            'postal_code' => $participant->postal_code,
                            'category' => $participant->category->name ?? '-',
                            'category_quota' => $participant->category->quota ?? 0,
                            'race_category_id' => $participant->race_category_id,
                            'bib_number' => $participant->bib_number,
                            'age_group' => $participant->getAgeGroup($event->start_at),
                            'jersey_size' => $participant->jersey_size,
                            'blood_type' => $participant->blood_type,
                            'strava_url' => $participant->strava_url,
                            'pic_name' => $participant->transaction->pic_data['name'] ?? '-',
                            'pic_phone' => $participant->transaction->pic_data['phone'] ?? '-',
                            'pic_email' => $participant->transaction->pic_data['email'] ?? '-',
                            'transaction_id' => $participant->transaction->id,
                            'public_ref' => $participant->transaction->public_ref ?? ('REG-' . $participant->transaction_id),
                            'transaction_date' => $participant->transaction->created_at ? $participant->transaction->created_at->format('Y-m-d H:i:s') : '-',
                            'payment_method' => $participant->transaction->payment_gateway ?? '-',
                            'payment_status' => $participant->transaction->payment_status ?? 'pending',
                            'is_picked_up' => $participant->is_picked_up,
                            'picked_up_by' => $participant->picked_up_by,
                            'isApproved' => in_array($participant->transaction->payment_status ?? '', ['failed', 'expired']) ? false : (bool)$participant->isApproved,
                            'status' => in_array($participant->transaction->payment_status ?? '', ['failed', 'expired']) ? 'cancelled' : $participant->status,
                            'coupon_id' => $participant->transaction->coupon_id ?? null,
                            'coupon_code' => $participant->transaction->coupon->code ?? null,
                            'addons' => $participant->addons,
                            'photo' => $participant->photo ? asset('storage/' . $participant->photo) : null,
                            'photo_path' => $participant->photo,
                            'notes' => $participant->notes,
                            'unique_code' => $participant->transaction->unique_code ?? null,
                            'final_amount' => (float)($participant->transaction->final_amount ?? $participant->transaction->total_amount ?? 0),
                            'payment_proof' => $participant->transaction->payment_proof ? asset('storage/' . $participant->transaction->payment_proof) : null,
                            'payment_proof_uploaded_at' => $participant->transaction->payment_proof_uploaded_at ? $participant->transaction->payment_proof_uploaded_at->format('d M Y H:i') : null,
                            'proof_notes' => $participant->transaction->proof_notes ?? null,
                        ]) }}">
                        <td class="px-6 py-4" onclick="event.stopPropagation()">
                            <input type="checkbox" class="participant-checkbox rounded border-slate-600 bg-slate-800 text-yellow-500 focus:ring-yellow-500/50 cursor-pointer" value="{{ $participant->id }}">
                        </td>
                        <td class="px-6 py-4 col-participant">
                            <div class="flex items-center gap-2.5">
                                @if($participant->photo)
                                    <img src="{{ asset('storage/' . $participant->photo) }}" alt="Foto" class="w-9 h-9 rounded-lg object-cover border border-slate-700 shrink-0 cursor-pointer hover:opacity-80 transition" onclick="event.stopPropagation(); openPhotoViewer('{{ asset('storage/' . $participant->photo) }}')" title="Klik untuk lihat foto COD">
                                @endif
                                <div class="min-w-0">
                                    <div class="font-medium text-white truncate">{{ $participant->name }}</div>
                                    <div class="text-xs text-slate-500 mb-1">
                                        {{ ucfirst($participant->gender) }} • Reg: {{ $participant->created_at->format('d M') }}
                                    </div>
                                    <div class="text-xs text-slate-400">{{ $participant->email }}</div>
                                    <div class="text-xs text-slate-400">{{ $participant->phone }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-white font-mono text-xs col-id_card">
                            {{ $participant->id_card ?? '-' }}
                        </td>
                        <td class="px-6 py-4 col-pic_info">
                            @php $pic = $participant->transaction->pic_data ?? []; @endphp
                            <div class="text-sm text-white">{{ $pic['name'] ?? '-' }}</div>
                            <div class="text-xs text-slate-400">{{ $pic['phone'] ?? '-' }}</div>
                        </td>
                        <td class="px-6 py-4 text-xs text-slate-300 col-notes">
                            {{ $participant->notes ?? '-' }}
                        </td>
                        <td class="px-6 py-4 col-jersey_size">
                            <span class="inline-flex items-center justify-center w-10 h-10 rounded-lg text-sm font-bold bg-slate-800 border border-slate-600 text-white">
                                {{ $participant->jersey_size ?? '-' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 col-blood_type">
                            <span class="inline-flex items-center justify-center w-10 h-10 rounded-lg text-sm font-bold bg-slate-800 border border-slate-600 text-white">
                                {{ $participant->blood_type ?? '-' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 col-addons">
                            @php $addons = is_array($participant->addons) ? $participant->addons : []; @endphp
                            @if(count($addons) > 0)
                                <div class="flex flex-col gap-1">
                                    @foreach($addons as $a)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-700 text-slate-200 w-fit">
                                            {{ is_array($a) ? ($a['name'] ?? '-') : ($a->name ?? '-') }}: {{ is_array($a) ? ($a['value'] ?? ($a['price'] ?? '-')) : ($a->value ?? ($a->price ?? '-')) }}
                                        </span>
                                    @endforeach
                                </div>
                            @else
                                <span class="text-xs text-slate-500 italic">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 col-category_bib">
                            <div class="flex flex-col gap-1">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-700 text-slate-200 w-fit">
                                    {{ $participant->category->name ?? '-' }}
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-yellow-900/30 text-yellow-400 border border-yellow-500/30 w-fit">
                                    BIB: {{ $participant->bib_number ?? 'N/A' }}
                                </span>
                            </div>
                        </td>
                        <td class="px-6 py-4 col-age_group">
                            <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-700 text-slate-200">
                                {{ $participant->getAgeGroup($event->start_at) }}{{ $participant->date_of_birth ? ' (' . number_format($participant->date_of_birth->floatDiffInYears($event->start_at), 1) . ' thn)' : '' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 col-coupon">
                            @if($participant->transaction->coupon)
                                <div class="text-xs text-yellow-400 font-bold flex items-center gap-1" title="Coupon Used">
                                    <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" /></svg>
                                    {{ $participant->transaction->coupon->code }}
                                </div>
                            @else
                                <span class="text-xs text-slate-500 italic">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 col-payment">
                            @php 
                                $status = $participant->transaction->payment_status ?? 'pending';
                                $gateway = $participant->transaction->payment_gateway ?? '';
                                $uCode = $participant->transaction->unique_code ?? null;
                                $hasProof = !empty($participant->transaction->payment_proof);
                            @endphp
                            <div class="flex flex-col gap-1.5">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <div class="relative inline-block">
                                        <button type="button" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium border"
                                                data-dropdown="payment-{{ $participant->transaction->id }}"
                                                data-status="{{ $status }}"
                                                data-id="{{ $participant->transaction->id }}"
                                                onclick="togglePaymentDropdown(this)">
                                            <span class="status-label">{{ ucfirst($status) }}</span>
                                            <svg class="w-3 h-3 opacity-70" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                        </button>
                                        <div id="payment-{{ $participant->transaction->id }}" class="absolute mt-2 w-36 bg-slate-900 border border-slate-700 rounded-lg shadow-xl hidden z-20">
                                            <button class="w-full text-left px-3 py-2 text-xs hover:bg-slate-800" onclick="updatePaymentStatus('{{ route('eo.events.transactions.payment-status', [$event, $participant->transaction->id]) }}', 'pending', this)">Pending</button>
                                            <button class="w-full text-left px-3 py-2 text-xs hover:bg-slate-800" onclick="updatePaymentStatus('{{ route('eo.events.transactions.payment-status', [$event, $participant->transaction->id]) }}', 'paid', this)">Paid</button>
                                            <button class="w-full text-left px-3 py-2 text-xs hover:bg-slate-800" onclick="updatePaymentStatus('{{ route('eo.events.transactions.payment-status', [$event, $participant->transaction->id]) }}', 'failed', this)">Failed</button>
                                            <button class="w-full text-left px-3 py-2 text-xs hover:bg-slate-800" onclick="updatePaymentStatus('{{ route('eo.events.transactions.payment-status', [$event, $participant->transaction->id]) }}', 'expired', this)">Expired</button>
                                            <button class="w-full text-left px-3 py-2 text-xs hover:bg-slate-800" onclick="updatePaymentStatus('{{ route('eo.events.transactions.payment-status', [$event, $participant->transaction->id]) }}', 'cod', this)">COD</button>
                                        </div>
                                    </div>

                                    @if($gateway === 'manual_transfer' && $uCode)
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-mono font-bold bg-amber-950/80 text-amber-300 border border-amber-600/40" title="Kode Unik Transfer: {{ $uCode }}">
                                            +{{ $uCode }}
                                        </span>
                                    @endif

                                    @if($hasProof)
                                        <button type="button" onclick="event.stopPropagation(); openPhotoViewer('{{ asset('storage/' . $participant->transaction->payment_proof) }}')" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-green-950 text-green-300 border border-green-800 hover:bg-green-900 transition" title="Lihat Bukti Transfer">
                                            <svg class="w-3 h-3 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg> Bukti
                                        </button>
                                    @endif

                                    @if(in_array($status, ['pending', 'expired', 'failed']) && (float) ($participant->transaction->final_amount ?? 0) > 0)
                                        <button type="button" onclick="event.stopPropagation(); openOfflinePaymentForTransaction({{ $participant->transaction->id }})" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-900 text-lime-400 border border-slate-700 hover:border-lime-400 transition cursor-pointer" title="Tampilkan QRIS / Link Midtrans">
                                            QRIS
                                        </button>
                                    @endif
                                </div>

                                @if($gateway === 'manual_transfer')
                                    <div class="text-[10px] text-slate-400 font-mono">
                                        Rp {{ number_format($participant->transaction->final_amount ?? $participant->transaction->total_amount, 0, ',', '.') }}
                                    </div>
                                @endif

                                @if($status == 'pending' && $participant->transaction->created_at->diffInDays(now()) >= 1)
                                    <div class="text-xs text-red-400 font-bold mt-0.5">
                                        Pending > 1 Hari
                                    </div>
                                @endif
                            </div>
                        </td>
                        <td class="px-6 py-4 col-approval" onclick="event.stopPropagation()">
                            @php
                                $payStatus = $participant->transaction->payment_status ?? 'pending';
                                $isPaymentFailed = in_array($payStatus, ['failed', 'expired']);
                                $isPaid = ($payStatus === 'paid');
                            @endphp
                            @if($isPaymentFailed)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold bg-rose-950 text-rose-300 border border-rose-700/60" title="Pembayaran {{ ucfirst($payStatus) }}">
                                    <svg class="w-3.5 h-3.5 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                                    Rejected ({{ ucfirst($payStatus) }})
                                </span>
                            @elseif($participant->status === 'cancelled' || $participant->status === 'rejected')
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold bg-rose-950 text-rose-300 border border-rose-700/60" title="{{ $participant->notes }}">
                                    <svg class="w-3.5 h-3.5 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                                    Rejected
                                </span>
                            @elseif($participant->isApproved && $isPaid)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-bold bg-green-950 text-green-300 border border-green-800">
                                    <svg class="w-3.5 h-3.5 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                    Approved
                                </span>
                            @elseif($participant->isApproved && !$isPaid)
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold bg-amber-950 text-amber-300 border border-amber-700/60" title="Data registrasi disetujui, menunggu pembayaran lunas">
                                    <svg class="w-3.5 h-3.5 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                    Awaiting Payment
                                </span>
                            @else
                                <div class="flex flex-col gap-1.5 items-start">
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-bold bg-amber-950 text-amber-300 border border-amber-700/60">
                                        <svg class="w-3 h-3 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                        Pending Review
                                    </span>
                                    <div class="flex items-center gap-1">
                                        <button type="button" onclick="approveParticipant({{ $participant->id }}, '{{ addslashes($participant->name) }}')" class="px-2 py-1 bg-green-700 hover:bg-green-600 text-white rounded text-[11px] font-bold transition-colors flex items-center gap-1 shadow-sm" title="Setujui & Kirim E-Tiket">
                                            <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                            Approve
                                        </button>
                                        <button type="button" onclick="rejectParticipant({{ $participant->id }}, '{{ addslashes($participant->name) }}')" class="px-1.5 py-1 bg-slate-800 hover:bg-rose-900/60 text-slate-300 hover:text-rose-200 border border-slate-700 rounded text-[11px] font-bold transition-colors shadow-sm" title="Tolak Peserta">
                                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                                        </button>
                                    </div>
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 col-pickup">
                            @if($status == 'paid')
                                <div class="flex flex-col items-start gap-1">
                                    <div class="flex items-center gap-2">
                                        <label class="relative inline-flex items-center cursor-pointer no-click" onclick="event.stopPropagation()">
                                            <input type="checkbox" class="sr-only peer" {{ $participant->is_picked_up ? 'checked' : '' }} onchange="togglePickupQuick({{ $participant->id }}, this, '{{ addslashes($participant->name) }}')">
                                            <div class="relative shrink-0 w-9 h-5 bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-blue-600"></div>
                                        </label>
                                        <button type="button" class="text-xs font-medium no-click hover:underline {{ $participant->is_picked_up ? 'text-blue-400' : 'text-slate-400' }}" onclick="event.stopPropagation(); openPickupModal({{ $participant->id }}, '{{ addslashes($participant->name) }}', {{ $participant->is_picked_up ? 'true' : 'false' }}, '{{ addslashes($participant->picked_up_by ?? '') }}')">
                                            {{ $participant->is_picked_up ? 'Picked Up' : 'Not Picked Up' }} <span class="opacity-50 inline-block ml-0.5">✎</span>
                                        </button>
                                    </div>
                                    @if($participant->is_picked_up && $participant->picked_up_by)
                                        <div class="text-xs text-slate-500 cursor-pointer no-click hover:text-white" onclick="event.stopPropagation(); openPickupModal({{ $participant->id }}, '{{ addslashes($participant->name) }}', true, '{{ addslashes($participant->picked_up_by ?? '') }}')">
                                            By: {{ Str::limit($participant->picked_up_by, 15) }}
                                        </div>
                                    @endif
                                </div>
                            @else
                                <span class="text-xs text-slate-500 italic">Payment required</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right col-actions">
                            <div class="flex items-center justify-end gap-2">
                                @if($status == 'pending' && $participant->transaction->created_at->diffInDays(now()) >= 1)
                                    <button onclick="sendPendingReminder(event, {{ $participant->transaction->id }})" class="p-2 bg-yellow-600/20 text-yellow-400 hover:bg-yellow-600/40 rounded-lg transition-colors" title="Kirim Reminder Pembayaran">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                    </button>
                                @endif
                                <button type="button" onclick="event.stopPropagation(); openEticketModalById({{ $participant->id }})" class="p-2 rounded-lg bg-slate-800 text-yellow-400 hover:bg-slate-700 hover:text-yellow-300 transition-colors" title="Lihat dan Cetak E-Ticket">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" /></svg>
                                </button>
                                <a href="mailto:{{ $participant->email }}" class="p-2 rounded-lg bg-slate-800 text-slate-300 hover:bg-slate-700 hover:text-white transition-colors" title="Email">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                </a>
                                <a href="https://wa.me/{{ preg_replace('/^0/', '62', preg_replace('/[^0-9]/', '', $participant->phone)) }}" target="_blank" class="p-2 rounded-lg bg-slate-800 text-green-400 hover:bg-slate-700 hover:text-green-300 transition-colors" title="WhatsApp">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.536 0 1.52 1.115 2.988 1.264 3.186.149.198 2.19 3.361 5.27 4.69 2.151.928 2.988.94 3.518.865.592-.084 1.758-.717 2.006-1.41.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.381a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                                </a>
                                @if($status != 'paid')
                                <button onclick="deleteParticipant({{ $participant->id }})" class="p-2 rounded-lg bg-slate-800 text-red-400 hover:bg-red-900/50 hover:text-red-300 transition-colors" title="Delete">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="15" class="px-6 py-12 text-center">
                            <p class="text-slate-500">No participants found matching your criteria.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($participants->hasPages())
        <div id="paginationContainer" class="px-6 py-4 border-t border-slate-800 bg-slate-900/30">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="text-xs text-slate-400">
                    Page
                    <span class="font-semibold text-slate-200">{{ $participants->currentPage() }}</span>
                    of
                    <span class="font-semibold text-slate-200">{{ $participants->lastPage() }}</span>
                </div>
                <div class="flex items-center gap-1">
                    <a href="{{ $participants->url(1) }}" data-role="first"
                       class="px-2 py-1 text-xs rounded-md border border-slate-700 text-slate-300 hover:bg-slate-800 {{ $participants->onFirstPage() ? 'opacity-40 cursor-not-allowed pointer-events-none' : '' }}">
                        Awal
                    </a>
                    <a href="{{ $participants->previousPageUrl() ?: $participants->url(1) }}" data-role="prev"
                       class="px-2 py-1 text-xs rounded-md border border-slate-700 text-slate-300 hover:bg-slate-800 {{ $participants->onFirstPage() ? 'opacity-40 cursor-not-allowed pointer-events-none' : '' }}">
                        Sebelumnya
                    </a>

                    @foreach ($participants->getUrlRange(max(1, $participants->currentPage() - 2), min($participants->lastPage(), $participants->currentPage() + 2)) as $page => $url)
                        <a href="{{ $url }}" data-page="{{ $page }}"
                           class="px-3 py-1 text-xs rounded-md border {{ $page == $participants->currentPage() ? 'border-yellow-500 bg-yellow-500 text-black font-bold' : 'border-slate-700 text-slate-300 hover:bg-slate-800' }}">
                            {{ $page }}
                        </a>
                    @endforeach

                    <a href="{{ $participants->nextPageUrl() ?: $participants->url($participants->lastPage()) }}" data-role="next"
                       class="px-2 py-1 text-xs rounded-md border border-slate-700 text-slate-300 hover:bg-slate-800 {{ $participants->currentPage() == $participants->lastPage() ? 'opacity-40 cursor-not-allowed pointer-events-none' : '' }}">
                        Berikutnya
                    </a>
                    <a href="{{ $participants->url($participants->lastPage()) }}" data-role="last"
                       class="px-2 py-1 text-xs rounded-md border border-slate-700 text-slate-300 hover:bg-slate-800 {{ $participants->currentPage() == $participants->lastPage() ? 'opacity-40 cursor-not-allowed pointer-events-none' : '' }}">
                        Akhir
                    </a>
                </div>
            </div>
        </div>
        @endif
        
        <!-- Bulk Action Toolbar -->
        <div id="bulkActionToolbar" class="fixed bottom-5 left-1/2 transform -translate-x-1/2 bg-slate-900 border border-slate-700 rounded-lg shadow-xl px-3.5 py-2 z-50 flex items-center gap-1.5 flex-wrap max-w-[95vw] hidden transition-all duration-200">
            <div class="text-xs font-semibold text-slate-300 pr-2.5 mr-0.5 border-r border-slate-700 flex items-center gap-1.5 whitespace-nowrap">
                <span id="selectedCount" class="font-bold text-white bg-slate-800 px-1.5 py-0.5 rounded border border-slate-700 text-[11px]">0</span>
                <span class="text-slate-400 text-xs">terpilih</span>
            </div>
            <button onclick="bulkApprove(this)" class="px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-green-400 hover:text-green-300 border border-slate-700 hover:border-green-700 text-xs font-medium flex items-center gap-1.5 transition-colors whitespace-nowrap" title="Setujui dan kirim e-tiket">
                <svg class="w-3.5 h-3.5 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                Approve
            </button>
            <button onclick="bulkReject(this)" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-rose-400 hover:text-rose-300 border border-slate-700 hover:border-rose-700/50 text-xs font-medium flex items-center gap-1.5 transition-colors whitespace-nowrap" title="Tolak pendaftaran terpilih">
                <svg class="w-3.5 h-3.5 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                Tolak
            </button>
            <button onclick="bulkRemind()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 text-xs font-medium flex items-center gap-1.5 transition-colors whitespace-nowrap" title="Kirim reminder email pembayaran pending">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                Remind Email
            </button>
            <button onclick="openWaReminderModal()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 text-xs font-medium flex items-center gap-1.5 transition-colors whitespace-nowrap" title="Kirim reminder WhatsApp">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.536 0 1.52 1.115 2.988 1.264 3.186.149.198 2.19 3.361 5.27 4.69 2.151.928 2.988.94 3.518.865.592-.084 1.758-.717 2.006-1.41.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.381a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                Remind WA
            </button>
            <button onclick="bulkResendEmail(this)" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 text-xs font-medium flex items-center gap-1.5 transition-colors whitespace-nowrap" title="Kirim ulang email tiket">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                Resend Tiket
            </button>
            <button onclick="bulkPickedUp(this)" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white border border-slate-700 text-xs font-medium flex items-center gap-1.5 transition-colors whitespace-nowrap" title="Tandai race pack sudah diambil">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                Set Picked Up
            </button>
            <button onclick="bulkDelete()" class="px-2.5 py-1.5 rounded-lg bg-slate-800 hover:bg-red-950/60 text-slate-400 hover:text-red-400 border border-slate-700 hover:border-red-800/50 text-xs font-medium flex items-center gap-1.5 transition-colors whitespace-nowrap" title="Hapus peserta terpilih">
                <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                Hapus
            </button>
        </div>
    </div>
</div>

<style>
    @keyframes scaleUp {
        from { transform: scale(0.95); opacity: 0; }
        to { transform: scale(1); opacity: 1; }
    }
    .animate-scale-up {
        animation: scaleUp 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards;
    }
    @keyframes bounceShort {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-8px); }
    }
    .animate-bounce-short {
        animation: bounceShort 0.6s ease-in-out 2;
    }
    .glow-pink {
        border-color: #ec4899 !important;
        box-shadow: 0 0 20px rgba(236, 72, 153, 0.4);
    }
    .glow-green {
        border-color: #22c55e !important;
        box-shadow: 0 0 25px rgba(34, 197, 94, 0.5);
    }
</style>

<!-- Doorprize Modal -->
<div id="doorprizeModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-950/80 backdrop-blur-md transition-opacity duration-300" onclick="closeDoorprizeModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-3xl bg-slate-900 border border-slate-700/80 text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-4xl p-6 sm:p-8 animate-scale-up">
                
                <!-- Close Button -->
                <button type="button" onclick="closeDoorprizeModal()" class="absolute top-4 right-4 text-slate-400 hover:text-white transition-colors">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <!-- Modal Header -->
                <div class="mb-6">
                    <h3 class="text-2xl font-black text-transparent bg-clip-text bg-gradient-to-r from-pink-500 via-purple-500 to-indigo-500 flex items-center gap-2">
                        🎉 DOORPRIZE RANDOM DRAW
                    </h3>
                    <p class="text-sm text-slate-400 mt-1">Mengundi pemenang secara acak dari semua peserta yang berstatus lunas (Paid) untuk event <strong>{{ $event->name }}</strong>.</p>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- Main Draw Screen (2 Cols) -->
                    <div class="lg:col-span-2 flex flex-col justify-between bg-slate-950/50 rounded-2xl border border-slate-800 p-6 relative overflow-hidden">
                        
                        <!-- Decorative Neon Glows -->
                        <div class="absolute -top-12 -left-12 w-32 h-32 bg-pink-500/10 rounded-full blur-3xl pointer-events-none"></div>
                        <div class="absolute -bottom-12 -right-12 w-32 h-32 bg-indigo-500/10 rounded-full blur-3xl pointer-events-none"></div>

                        <!-- Draw Display Board -->
                        <div class="flex flex-col items-center justify-center min-h-[260px] text-center relative z-10">
                            <!-- Spinning Box -->
                            <div id="doorprizeDrawBoard" class="w-full flex flex-col items-center justify-center p-6 rounded-2xl border border-slate-800 transition-all duration-300">
                                
                                <!-- Placeholder / Init State -->
                                <div id="doorprizePlaceholder" class="text-slate-500 flex flex-col items-center gap-3">
                                    <span class="text-5xl">🎁</span>
                                    <p class="text-sm font-semibold tracking-wide uppercase">Siap untuk memutar doorprize</p>
                                </div>

                                <!-- Live Spin State -->
                                <div id="doorprizeLiveSpin" class="hidden w-full space-y-4">
                                    <div class="text-6xl font-black text-white tracking-widest font-mono select-none" id="liveBib">0000</div>
                                    <div class="text-2xl font-bold text-yellow-400 truncate max-w-full px-4 select-none" id="liveName">---</div>
                                    <div class="text-sm text-slate-500 font-medium" id="liveStatus">Memutar data...</div>
                                </div>

                                <!-- Winner State -->
                                <div id="doorprizeWinner" class="hidden w-full space-y-6">
                                    <div class="inline-flex items-center gap-1.5 px-3 py-1 bg-green-500/20 border border-green-500/30 rounded-full text-xs font-bold text-green-400 uppercase tracking-widest">
                                        ✨ Pemenang Terpilih ✨
                                    </div>
                                    <div class="space-y-2">
                                        <div class="text-5xl font-black text-white tracking-widest font-mono" id="winnerBib">0000</div>
                                        <div class="text-3xl font-black text-transparent bg-clip-text bg-gradient-to-r from-yellow-400 to-amber-300 truncate px-4" id="winnerName">Nama Pemenang</div>
                                    </div>
                                    <div class="h-px bg-slate-800 my-4 w-3/4 mx-auto"></div>
                                    <div class="grid grid-cols-2 gap-4 text-left text-xs bg-slate-900/60 p-4 rounded-xl border border-slate-800">
                                        <div>
                                            <span class="text-slate-500 block mb-0.5">Nomor Telepon</span>
                                            <span class="font-bold text-slate-200 text-sm" id="winnerPhone">0812xxxx</span>
                                        </div>
                                        <div>
                                            <span class="text-slate-500 block mb-0.5">Alamat</span>
                                            <span class="font-bold text-slate-200 text-sm truncate block" id="winnerAddress" title="Alamat">Alamat Lengkap</span>
                                        </div>
                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- Checkbox option and statistics info -->
                        <div class="mt-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-2 px-1">
                            <label class="inline-flex items-center gap-2 text-xs text-slate-400 cursor-pointer hover:text-slate-200 transition">
                                <input type="checkbox" id="doorprizeExcludeWinners" checked class="rounded border-slate-700 bg-slate-900 text-pink-500 focus:ring-pink-500/50 cursor-pointer">
                                Saring pemenang yang sudah terpilih sebelumnya
                            </label>
                            <div class="text-xs text-slate-500">
                                Total Paid: <span id="doorprizeTotalPaid" class="font-bold text-slate-300">-</span>
                            </div>
                        </div>

                        <!-- Action Controls -->
                        <div class="mt-6 flex gap-3 relative z-10">
                            <button type="button" id="btnStartDoorprize" onclick="startDoorprizeDraw()" class="flex-1 py-4 bg-gradient-to-r from-pink-600 to-purple-600 hover:from-pink-500 hover:to-purple-500 text-white rounded-xl font-black text-sm tracking-wider uppercase transition-all duration-300 shadow-lg shadow-pink-600/25 flex items-center justify-center gap-2">
                                <span class="text-base">▶</span> Start Draw
                            </button>
                            <button type="button" id="btnStopDoorprize" onclick="stopDoorprizeDraw()" disabled class="flex-1 py-4 bg-slate-800 text-slate-500 rounded-xl font-black text-sm tracking-wider uppercase transition-all duration-300 cursor-not-allowed flex items-center justify-center gap-2">
                                <span class="text-base">⏹</span> Stop Draw
                            </button>
                        </div>

                    </div>

                    <!-- Winner History Sidebar (1 Col) -->
                    <div class="flex flex-col bg-slate-950/30 rounded-2xl border border-slate-800 p-4 overflow-hidden h-[380px] lg:h-auto">
                        <div class="flex justify-between items-center mb-3">
                            <h4 class="text-xs font-black uppercase text-slate-400 tracking-wider">🏆 History Pemenang</h4>
                            <button type="button" onclick="clearDoorprizeWinners()" class="text-[10px] text-red-400 hover:text-red-300 font-bold hover:underline transition">Reset</button>
                        </div>

                        <!-- Scrollable Winner List -->
                        <div id="doorprizeWinnerList" class="flex-1 overflow-y-auto space-y-2 pr-1 text-left">
                            <div class="text-xs text-slate-500 text-center py-8">Belum ada pemenang yang ditarik.</div>
                        </div>

                        <!-- Export Button -->
                        <button type="button" onclick="exportDoorprizeWinners()" class="mt-3 w-full py-2 bg-slate-800 hover:bg-slate-700 text-slate-200 rounded-lg text-xs font-bold transition flex items-center justify-center gap-1.5 border border-slate-700">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                            Export Pemenang (CSV)
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Print BIB Modal -->
<div id="bibModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true" aria-labelledby="bibModalTitle">
    <div class="fixed inset-0" style="background-color: rgba(2, 6, 23, 0.85);" onclick="closeBibModal()"></div>
    <div class="fixed inset-0 z-10 flex items-center justify-center p-3 sm:p-5 overflow-hidden">
        <div class="relative w-full max-w-6xl flex flex-col overflow-hidden rounded-lg bg-slate-950 border border-slate-800 text-left shadow-xl" style="width: min(94vw, 1320px); height: 90vh; max-height: 90vh;">
            <!-- Modal Header -->
            <div class="px-5 py-3 bg-slate-900 border-b border-slate-800 flex flex-wrap items-center justify-between gap-3 shrink-0">
                <div class="flex flex-wrap items-center gap-3">
                    <h3 id="bibModalTitle" class="text-lg font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                        Desain &amp; Cetak BIB
                    </h3>
                    <span id="bibEligibleCountBadge" class="px-2.5 py-1 rounded bg-slate-800 border border-slate-700 text-slate-200 text-xs font-semibold font-mono">
                        Memuat peserta Paid &amp; Approved...
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <label class="flex items-center gap-2 text-xs text-slate-300">
                        <span class="hidden sm:inline">Filter Kategori Cetak:</span>
                        <select id="bibModalCategoryFilter" onchange="onBibModalCategoryChange()" class="bg-slate-950 border border-slate-700 rounded-md px-2.5 py-1.5 text-xs text-white focus:outline-none focus:border-yellow-500">
                            <option value="">Semua Kategori (Paid &amp; Approved)</option>
                            @foreach($event->categories as $cat)
                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                            @endforeach
                        </select>
                    </label>
                    <a href="{{ route('events.bib-check', $event->slug) }}" target="_blank" rel="noopener" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-slate-200 transition duration-150">
                        Layar BIB Check
                    </a>
                    <button type="button" onclick="closeBibModal()" aria-label="Tutup Desain dan Cetak BIB" class="w-9 h-9 inline-flex items-center justify-center rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 transition duration-150">
                        <svg class="w-5 h-5" aria-hidden="true" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
            </div>

            <!-- Modal Workspace -->
            <div class="flex-1 min-h-0 grid grid-cols-1 lg:grid-cols-12 overflow-y-auto lg:overflow-hidden" style="min-width: 0;">
                <!-- Left Control Rail -->
                <div class="lg:col-span-4 lg:h-full lg:overflow-y-auto p-4 space-y-4 bg-slate-900 border-b lg:border-b-0 lg:border-r border-slate-800" style="min-width: 0;">
                    <!-- 1. Background & Preset -->
                    <div class="bg-slate-950 border border-slate-800 rounded-lg p-3.5 space-y-3">
                        <label for="bibBackgroundImage" class="block text-xs font-bold uppercase tracking-wider text-slate-200">1. Desain Background &amp; Preset</label>
                        <input type="file" id="bibBackgroundImage" accept="image/png, image/jpeg" class="w-full bg-slate-900 border border-slate-700 rounded-md p-2 text-xs text-slate-200 focus:outline-none focus:border-yellow-500">
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" onclick="saveBibPreset()" class="px-3 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-md text-xs font-semibold transition duration-150">
                                Simpan Desain
                            </button>
                            <button type="button" onclick="loadBibPreset()" class="px-3 py-2 bg-slate-800 hover:bg-slate-700 text-white border border-slate-700 rounded-md text-xs font-semibold transition duration-150">
                                Muat Desain
                            </button>
                        </div>
                        <button type="button" onclick="saveBibCheckSettings(this)" class="w-full px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-semibold text-slate-200 transition duration-150">
                            Simpan Desain ke Layar BIB Check
                        </button>
                    </div>

                    <!-- 2. Elemen Teks & QR -->
                    <div class="bg-slate-950 border border-slate-800 rounded-lg p-3.5 space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-200">2. Elemen Teks &amp; QR</span>
                            <label class="inline-flex items-center gap-1.5 text-xs text-slate-300 cursor-pointer">
                                <input type="checkbox" id="bibPreviewData" checked onchange="toggleBibPreview()" class="rounded border-slate-700 bg-slate-900 text-yellow-500 focus:ring-yellow-500/50">
                                <span>Preview Data</span>
                            </label>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" onclick="addBibText('#')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Nomor BIB"># (BIB)</button>
                            <button type="button" onclick="addBibText('[N]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Nama Peserta / Nama di BIB">[N] (Nama)</button>
                            <button type="button" onclick="addBibText('[C]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Kategori Lomba">[C] (Kategori)</button>
                            <button type="button" onclick="addBibText('[G]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Jenis Kelamin (M/F)">[G] (Gender)</button>
                            <button type="button" onclick="addBibText('[B]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Golongan Darah">[B] (Darah)</button>
                            <button type="button" onclick="addBibText('[E#]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="No Darurat">[E#] (No. Darurat)</button>
                            <button type="button" onclick="addBibText('[EN]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Nama Kontak Darurat">[EN] (Nama Darurat)</button>
                            <button type="button" onclick="addBibText('Emergency contact: [EN] - [E#]', 18)" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Emergency contact: [Nama] - [nomor darurat]">[EC] (Emergency Gabung)</button>
                            <button type="button" onclick="addBibText('[GR]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Kelompok Umur">[GR] (Group)</button>
                            <button type="button" onclick="addBibText('[KP]')" class="px-2.5 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md text-xs text-white font-medium transition duration-150" title="Kode Kupon">[KP] (Kupon)</button>
                            <button type="button" onclick="addBibQr()" class="px-2.5 py-1.5 bg-yellow-500 text-slate-950 hover:bg-yellow-400 rounded-md text-xs font-bold transition duration-150" title="QR Code Nomor BIB">[qr] (QR BIB)</button>
                        </div>

                        <!-- Selected Element Inspector -->
                        <div id="bibTextSettings" class="hidden pt-3 border-t border-slate-800 space-y-3">
                            <span class="block text-xs font-bold text-yellow-400">Properti Elemen Terpilih</span>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="text-xs text-slate-300 block mb-1">Ukuran</label>
                                    <input type="number" id="bibFontSize" class="w-full bg-slate-900 border border-slate-700 rounded-md p-1.5 text-xs text-white font-mono">
                                </div>
                                <div>
                                    <label class="text-xs text-slate-300 block mb-1">Warna Teks</label>
                                    <input type="color" id="bibFontColor" class="w-full bg-slate-900 border border-slate-700 rounded-md p-0.5 h-[32px] cursor-pointer">
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="text-xs text-slate-300 block mb-1">Posisi X</label>
                                    <input type="number" id="bibPosX" class="w-full bg-slate-900 border border-slate-700 rounded-md p-1.5 text-xs text-white font-mono">
                                </div>
                                <div>
                                    <label class="text-xs text-slate-300 block mb-1">Posisi Y</label>
                                    <input type="number" id="bibPosY" class="w-full bg-slate-900 border border-slate-700 rounded-md p-1.5 text-xs text-white font-mono">
                                </div>
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Tengahkan Posisi di Kanvas</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <button type="button" id="bibCenterHorizontal" class="bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md py-1.5 px-2 text-xs text-white font-medium transition duration-150">
                                        Tengah Horizontal
                                    </button>
                                    <button type="button" id="bibCenterVertical" class="bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md py-1.5 px-2 text-xs text-white font-medium transition duration-150">
                                        Tengah Vertikal
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Jenis Font</label>
                                <select id="bibFontFamily" class="w-full bg-slate-900 border border-slate-700 rounded-md p-1.5 text-xs text-white">
                                    <option value="Helvetica">Helvetica / Arial</option>
                                    <option value="Times New Roman">Times New Roman</option>
                                    <option value="Courier">Courier</option>
                                    <option value="Montserrat">Montserrat</option>
                                    <option value="Montserrat ExtraBold">Montserrat ExtraBold</option>
                                    <option value="Anton">Anton (Bold)</option>
                                    <option value="Bebas Neue">Bebas Neue</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Perataan Anchor Teks</label>
                                <div class="grid grid-cols-2 gap-2">
                                    <button type="button" id="bibAlignLeft" class="bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md p-1.5 text-xs text-white transition duration-150">Rata Kiri</button>
                                    <button type="button" id="bibAlignCenter" class="bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md p-1.5 text-xs text-white transition duration-150">Rata Tengah</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <button type="button" id="bibFontBold" class="bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md p-1.5 text-xs text-white font-bold transition duration-150">B</button>
                                <button type="button" id="bibFontItalic" class="bg-slate-800 hover:bg-slate-700 border border-slate-700 rounded-md p-1.5 text-xs text-white italic transition duration-150">I</button>
                                <button type="button" onclick="deleteSelectedBibText()" class="bg-rose-950 hover:bg-rose-900 border border-rose-800 rounded-md p-1.5 text-xs text-rose-200 font-semibold transition duration-150">Hapus</button>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Format Nomor & Nama BIB -->
                    <div class="bg-slate-950 border border-slate-800 rounded-lg p-3.5 space-y-2.5">
                        <span class="block text-xs font-bold uppercase tracking-wider text-slate-200">3. Format Nomor &amp; Nama</span>
                        <div>
                            <label class="text-xs text-slate-300 block mb-1">Potong Teks / X Karakter Terakhir</label>
                            <input type="text" id="bibTakeLast" value="4" placeholder="Misal: PAOLORUNFE-2026- atau 4" class="w-full bg-slate-900 border border-slate-700 rounded-md p-2 text-xs text-white disabled:opacity-50">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Prefix Baru</label>
                                <input type="text" id="bibPrefix" placeholder="Misal: 5" class="w-full bg-slate-900 border border-slate-700 rounded-md p-2 text-xs text-white font-mono disabled:opacity-50">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Maks Karakter (0 = Bebas)</label>
                                <input type="number" id="bibMaxNameLength" value="18" min="0" max="255" class="w-full bg-slate-900 border border-slate-700 rounded-md p-2 text-xs text-white font-mono disabled:opacity-50">
                            </div>
                        </div>
                        <div class="space-y-1.5 pt-0.5">
                            <label class="flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                                <input type="checkbox" id="bibAutoFormatNumber" checked onchange="onBibNumberFormatModeChange()" class="rounded border-slate-700 bg-slate-900 text-yellow-500 focus:ring-yellow-500/50">
                                <span>Auto-potong &amp; tambah prefix nomor BIB</span>
                            </label>
                            <label class="flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                                <input type="checkbox" id="bibAutoFormatName" onchange="onBibNameFormatModeChange()" class="rounded border-slate-700 bg-slate-900 text-yellow-500 focus:ring-yellow-500/50">
                                <span>Auto-singkat &amp; batasi karakter nama</span>
                            </label>
                        </div>
                        <p class="text-[11px] text-slate-400">Nonaktifkan untuk mencetak nomor/nama apa adanya. Edit sementara di preview selalu dicetak sesuai input tanpa mengubah database.</p>
                    </div>

                    <!-- 4. Mode Cetak Kustom Tanpa Data -->
                    <div class="bg-slate-950 border border-slate-800 rounded-lg p-3.5 space-y-2.5">
                        <span class="block text-xs font-bold uppercase tracking-wider text-slate-200">4. Cetak Kustom Tanpa Data</span>
                        <label class="inline-flex items-center gap-2 text-xs text-slate-300 cursor-pointer">
                            <input type="checkbox" id="bibCustomRangeMode" onchange="toggleCustomRangeMode()" class="rounded border-slate-700 bg-slate-900 text-yellow-500 focus:ring-yellow-500/50">
                            <span>Aktifkan Mode Rentang Nomor (Range)</span>
                        </label>
                        <div id="bibCustomRangeFields" class="hidden space-y-2 pt-1">
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label class="text-xs text-slate-300 block mb-1">Mulai (From)</label>
                                    <input type="number" id="bibCustomFrom" min="0" placeholder="1" oninput="toggleBibPreview(); syncBibSimTotalFromInputs();" class="w-full bg-slate-900 border border-slate-700 rounded-md p-1.5 text-xs text-white font-mono">
                                </div>
                                <div>
                                    <label class="text-xs text-slate-300 block mb-1">Sampai (To)</label>
                                    <input type="number" id="bibCustomTo" min="0" placeholder="430" oninput="toggleBibPreview(); syncBibSimTotalFromInputs();" class="w-full bg-slate-900 border border-slate-700 rounded-md p-1.5 text-xs text-white font-mono">
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-400">Mencetak urutan angka tanpa data peserta (maks. 5.000 BIB).</p>
                        </div>
                    </div>
                </div>

                <!-- Right Main Studio Workspace -->
                <div class="lg:col-span-8 lg:h-full lg:overflow-y-auto p-4 sm:p-5 space-y-4 bg-slate-950" style="min-width: 0;">
                    <!-- Imposition Percetakan (Directly Above BIB Preview) -->
                    <div class="bg-slate-900 border border-slate-800 rounded-lg p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-200">Imposition Percetakan</span>
                            <label id="bibImpCropMarksWrap" class="hidden items-center gap-2 text-xs text-slate-200 cursor-pointer">
                                <input type="checkbox" id="bibImpCropMarks" checked onchange="onBibImpositionChange()" class="rounded border-slate-700 bg-slate-950 text-yellow-500 focus:ring-yellow-500/50">
                                <span>Sertakan Garis Potong (Crop Marks)</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Mode Imposition</label>
                                <select id="bibImpMode" onchange="onBibImpositionChange()" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white focus:outline-none focus:border-yellow-500">
                                    <option value="single">1. Single (1 BIB / Halaman)</option>
                                    <option value="step-repeat">2. Step &amp; Repeat (Identik / Lembar)</option>
                                    <option value="vdp">3. VDP (Urut Kiri-Kanan per Lembar)</option>
                                    <option value="cut-stack">4. Cut &amp; Stack (Urut Tumpuk Potong)</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Ukuran Kertas</label>
                                <select id="bibImpPaper" onchange="onBibImpositionChange()" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white focus:outline-none focus:border-yellow-500">
                                    <option value="ORIGINAL" id="bibImpPaperOrigOpt">Ukuran Desain Asli</option>
                                    <option value="A3">A3 (420 &times; 297 mm)</option>
                                    <option value="A3+">A3+ (480 &times; 320 mm)</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Orientasi Lembar</label>
                                <select id="bibImpOrientation" onchange="onBibImpositionChange()" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white focus:outline-none focus:border-yellow-500">
                                    <option value="auto">Otomatis Optimal</option>
                                    <option value="L">Landscape</option>
                                    <option value="P">Portrait</option>
                                </select>
                            </div>
                        </div>

                        <div id="bibImpGridFields" class="hidden grid-cols-3 gap-3 pt-1">
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Baris</label>
                                <input type="number" id="bibImpRows" value="2" min="1" max="10" oninput="onBibImpositionChange()" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white font-mono">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Kolom</label>
                                <input type="number" id="bibImpCols" value="2" min="1" max="10" oninput="onBibImpositionChange()" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white font-mono">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Jarak Antar BIB (mm)</label>
                                <input type="number" id="bibImpGap" value="0" min="0" max="30" step="0.5" oninput="onBibImpositionChange()" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white font-mono">
                            </div>
                        </div>

                        <!-- Live Imposition Sheet Simulator -->
                        <div id="bibImpPreviewPanel" class="hidden pt-3 border-t border-slate-800 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p id="bibImpSummaryText" class="text-xs text-slate-200 font-mono">-</p>
                                <div class="flex flex-wrap items-center gap-2">
                                    <label class="text-xs text-slate-300 flex items-center gap-1.5">
                                        <span>Simulasi Total BIB:</span>
                                        <input type="number" id="bibImpSimTotal" value="{{ max(1, (int) ($participants->total() ?? 100)) }}" min="1" max="50000" oninput="onBibSimTotalInput()" class="w-20 bg-slate-950 border border-slate-700 rounded-md px-2 py-1 text-xs text-white font-mono">
                                    </label>
                                    <button type="button" onclick="generateBibPdf(this, false, true)" class="px-3 py-1 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 rounded-md text-xs font-semibold transition duration-150">
                                        Test PDF Lembar #1
                                    </button>
                                </div>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <button type="button" onclick="stepImpPreviewSheet(-1)" class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-white rounded-md text-xs font-semibold border border-slate-700">Lembar Sebelumnya</button>
                                <span id="bibImpSheetIndicator" class="text-xs font-mono font-bold text-yellow-400">Lembar 1 / 1</span>
                                <button type="button" onclick="stepImpPreviewSheet(1)" class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 text-white rounded-md text-xs font-semibold border border-slate-700">Lembar Berikutnya</button>
                            </div>
                            <div id="bibImpSheetGrid" class="grid gap-2 bg-slate-950 border border-slate-800 rounded-md p-2.5"></div>
                        </div>
                    </div>

                    <!-- Navigation & Quick Participant Search -->
                    <div id="bibNormalNavControls" class="flex flex-wrap items-center justify-between gap-3 bg-slate-900 border border-slate-800 rounded-lg p-3">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button type="button" onclick="prevBibParticipant()" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white rounded-md text-xs font-semibold transition duration-150">Sebelumnya</button>
                            <span id="bibParticipantInfo" class="text-xs text-white font-semibold">Memuat peserta...</span>
                            <button type="button" onclick="nextBibParticipant()" class="px-3 py-1.5 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white rounded-md text-xs font-semibold transition duration-150">Berikutnya</button>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <input type="search" id="bibModalSearchInput" oninput="onBibModalQuickSearch(this.value)" placeholder="Cari nama / nomor BIB..." class="w-48 sm:w-56 bg-slate-950 border border-slate-700 rounded-md px-3 py-1.5 text-xs text-white placeholder-slate-400 focus:outline-none focus:border-yellow-500">
                            <button type="button" onclick="generateBibPdf(this, true)" class="whitespace-nowrap px-3 py-1.5 bg-blue-600 hover:bg-blue-500 text-white rounded-md text-xs font-bold transition duration-150">
                                Download Preview Satuan
                            </button>
                        </div>
                    </div>

                    <!-- Maximized BIB Canvas Preview -->
                    <div class="w-full max-w-full bg-slate-900 border border-slate-800 rounded-lg p-3 flex justify-center items-center overflow-x-auto relative" style="min-height: 420px; min-width: 0;" id="bibCanvasContainer">
                        <span id="bibCanvasPlaceholder" class="text-slate-400 text-sm absolute pointer-events-none z-0">Upload gambar background BIB di panel kiri terlebih dahulu</span>
                        <canvas id="bibCanvas" class="z-10"></canvas>
                    </div>

                    <!-- Temporary Print Override Form -->
                    <div id="bibTemporaryFormEditor" class="bg-slate-900 border border-slate-800 rounded-lg p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-800 pb-2">
                            <div class="flex items-center gap-2">
                                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-200">Edit Data Cetak Sementara (Tanpa Ubah Database)</h4>
                                <span id="bibOverrideActiveBadge" class="hidden px-2 py-0.5 rounded bg-amber-950 text-amber-300 text-[11px] font-semibold">Custom Preview Aktif</span>
                            </div>
                            <button type="button" onclick="resetActiveParticipantOverride()" class="text-xs text-rose-400 hover:text-rose-300 underline font-semibold">Reset ke Default</button>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 xl:grid-cols-5 gap-3">
                            <div class="sm:col-span-2">
                                <label class="text-xs text-slate-300 block mb-1">Nama di BIB</label>
                                <input type="text" id="bibEditName" oninput="onBibOverrideChange('name', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Nomor BIB</label>
                                <input type="text" id="bibEditBibNumber" oninput="onBibOverrideChange('bib_number', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white font-mono">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Kategori</label>
                                <input type="text" id="bibEditCategory" oninput="onBibOverrideChange('category', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Gender (M/F)</label>
                                <input type="text" id="bibEditGender" oninput="onBibOverrideChange('gender', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Golongan Darah</label>
                                <input type="text" id="bibEditBloodType" oninput="onBibOverrideChange('blood_type', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Nama Kontak Darurat</label>
                                <input type="text" id="bibEditEmergencyName" oninput="onBibOverrideChange('emergency_contact_name', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">No. Kontak Darurat</label>
                                <input type="text" id="bibEditEmergencyPhone" oninput="onBibOverrideChange('emergency_contact_number', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white font-mono">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Group / Umur</label>
                                <input type="text" id="bibEditAgeGroup" oninput="onBibOverrideChange('age_group', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white">
                            </div>
                            <div>
                                <label class="text-xs text-slate-300 block mb-1">Kode Kupon</label>
                                <input type="text" id="bibEditCouponCode" oninput="onBibOverrideChange('coupon_code', this.value)" class="w-full bg-slate-950 border border-slate-700 rounded-md p-2 text-xs text-white font-mono">
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Modal Footer -->
            <div class="px-5 py-3.5 bg-slate-900 border-t border-slate-800 flex flex-wrap items-center justify-between gap-3 shrink-0">
                <p class="text-xs text-slate-300">
                    Data otomatis difilter khusus peserta berstatus <strong class="text-white">Paid &amp; Approved</strong> (kecuali Mode Rentang Kustom aktif).
                </p>
                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="button" onclick="closeBibModal()" class="px-4 py-2 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white rounded-md text-xs sm:text-sm font-semibold transition duration-150">
                        Tutup
                    </button>
                    <button type="button" onclick="generateBibPdf(this, true)" class="px-4 py-2 bg-blue-600 hover:bg-blue-500 text-white rounded-md text-xs sm:text-sm font-semibold transition duration-150">
                        Download BIB Satuan
                    </button>
                    <button type="button" onclick="generateBibPdf(this)" class="px-5 py-2 bg-yellow-500 hover:bg-yellow-400 text-slate-950 rounded-md text-xs sm:text-sm font-bold transition duration-150">
                        Generate Semua BIB (PDF)
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- WA Reminder Modal -->
<div id="waReminderModal" class="fixed inset-0 z-50 hidden" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" onclick="closeWaReminderModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-slate-800 border border-slate-700 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-xl p-6">
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <h3 class="text-xl font-bold text-white flex items-center gap-2">
                            <svg class="w-6 h-6 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" /></svg>
                            Kirim Kustom WA Reminder
                        </h3>
                        <p class="text-xs text-slate-400 mt-1">Kirim pesan WhatsApp kustom ke peserta terpilih.</p>
                    </div>
                    <button type="button" onclick="closeWaReminderModal()" class="text-slate-400 hover:text-white transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-300 mb-2">Templat Pesan</label>
                        <textarea id="waReminderMessage" rows="8" class="w-full bg-slate-900 border border-slate-700 rounded-xl p-4 text-sm text-slate-200 focus:outline-none focus:border-green-500 transition placeholder-slate-600 font-sans" placeholder="Tulis template pesan Anda di sini..."></textarea>
                    </div>

                    <!-- Placeholders list -->
                    <div class="p-4 bg-slate-900 rounded-xl border border-slate-700/50 space-y-2">
                        <span class="text-xs font-bold text-slate-400 block uppercase tracking-wider">Placeholder yang dapat digunakan:</span>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <span class="text-slate-300"><code class="text-green-400 font-mono bg-slate-950 px-1.5 py-0.5 rounded">{name}</code> : Nama Peserta</span>
                            <span class="text-slate-300"><code class="text-green-400 font-mono bg-slate-950 px-1.5 py-0.5 rounded">{event}</code> : Nama Event</span>
                            <span class="text-slate-300"><code class="text-green-400 font-mono bg-slate-950 px-1.5 py-0.5 rounded">{status}</code> : Status Transaksi</span>
                            <span class="text-slate-300"><code class="text-green-400 font-mono bg-slate-950 px-1.5 py-0.5 rounded">{link}</code> : Link Pembayaran</span>
                        </div>
                    </div>

                    <!-- Default Template suggestion buttons -->
                    <div class="flex flex-wrap gap-2 pt-1">
                        <button type="button" onclick="setWaTemplate('pending')" class="px-3 py-1.5 bg-slate-700 hover:bg-slate-600 text-slate-300 hover:text-white rounded-lg text-xs font-bold transition">
                            Template Pending
                        </button>
                        <button type="button" onclick="setWaTemplate('failed')" class="px-3 py-1.5 bg-slate-700 hover:bg-slate-600 text-slate-300 hover:text-white rounded-lg text-xs font-bold transition">
                            Template Failed
                        </button>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-slate-700/50">
                    <button type="button" onclick="closeWaReminderModal()" class="px-4 py-2 rounded-xl border border-slate-700 hover:bg-slate-800 text-slate-300 text-sm font-bold transition">
                        Batal
                    </button>
                    <button type="button" onclick="sendBulkWaReminder(this)" class="px-5 py-2 rounded-xl bg-green-500 hover:bg-green-400 text-slate-950 font-black text-sm transition flex items-center gap-2">
                        Kirim Reminder
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Resend Email Modal with Custom HTML -->
<div id="resendEmailModal" class="fixed inset-0 hidden" style="z-index: 100;" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" style="z-index: 100;" onclick="closeResendEmailModal()"></div>
    <div class="fixed inset-0 overflow-y-auto" style="z-index: 110;">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-slate-800 border border-slate-700 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-xl p-6">
                <div class="flex justify-between items-start mb-6">
                    <div>
                        <h3 class="text-xl font-bold text-white flex items-center gap-2">
                            <svg class="w-6 h-6 text-blue-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                            Kirim Ulang Tiket / Konfirmasi
                        </h3>
                        <p class="text-xs text-slate-400 mt-1" id="resendEmailModalSubtitle">Kirim ulang email tiket dengan tambahan informasi kustom.</p>
                    </div>
                    <button type="button" onclick="closeResendEmailModal()" class="text-slate-400 hover:text-white transition-colors">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-bold text-slate-300 mb-2">Tambahan Info (HTML didukung)</label>
                        <textarea id="resendEmailCustomHtml" rows="6" class="w-full bg-slate-900 border border-slate-700 rounded-xl p-4 text-sm text-slate-200 focus:outline-none focus:border-blue-500 transition placeholder-slate-600 font-sans" placeholder="Tulis tambahan informasi di sini, misalnya info pengambilan Racepack. Contoh: <br><b>Info Pengambilan Racepack:</b><br>Tanggal: 1-2 Agustus 2026<br>Tempat: Kantor Utama" oninput="updateResendEmailPreview()"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-slate-300 mb-2">Preview Tambahan Info:</label>
                        <div id="resendEmailHtmlPreview" class="w-full min-h-[60px] max-h-[150px] overflow-y-auto p-4 rounded-xl bg-slate-900 border border-slate-700 text-sm text-slate-200 prose prose-invert"></div>
                    </div>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-slate-700/50">
                    <button type="button" onclick="closeResendEmailModal()" class="px-4 py-2 rounded-xl border border-slate-700 hover:bg-slate-800 text-slate-300 text-sm font-bold transition">
                        Batal
                    </button>
                    <button type="button" onclick="executeResendEmail(this)" class="px-5 py-2 rounded-xl bg-blue-500 hover:bg-blue-400 text-white font-black text-sm transition flex items-center gap-2">
                        Kirim Tiket
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Participant Modal -->
<div id="addParticipantModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" onclick="closeAddParticipantModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-slate-800 border border-slate-700 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-2xl">
                <form id="addParticipantForm" method="POST" action="{{ route('eo.events.participants.store', $event) }}">
                    @csrf
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-bold text-white">Tambah Peserta Manual</h3>
                            <button type="button" onclick="closeAddParticipantModal()" class="text-slate-400 hover:text-white">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>

                        <div id="addParticipantAjaxError" class="hidden mb-4 rounded-md border border-rose-700/60 bg-rose-950 p-3 text-sm text-rose-200"></div>

                        @if ($errors->any())
                            <div class="mb-4 rounded-lg border border-red-500/40 bg-red-900/20 p-3 text-sm text-red-200">
                                <div class="font-bold mb-1">Periksa kembali input:</div>
                                <ul class="list-disc pl-5 space-y-1">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="add_name" class="block text-xs font-medium text-slate-300 mb-1">Nama Lengkap</label>
                                <input id="add_name" name="name" value="{{ old('name') }}" required class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="Nama peserta">
                            </div>
                            <div>
                                <label for="add_bib_name" class="block text-xs font-medium text-slate-300 mb-1">Nama di BIB (Opsional)</label>
                                <input id="add_bib_name" name="bib_name" value="{{ old('bib_name') }}" maxlength="30" class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="Kosongkan untuk pakai nama lengkap (maks. 30 karakter)">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Gender</label>
                                <select name="gender" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none">
                                    <option value="">-</option>
                                    <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Email</label>
                                <input name="email" type="email" value="{{ old('email') }}" required class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="email@domain.com">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Nomor Telepon</label>
                                <input name="phone" value="{{ old('phone') }}" required class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="08xxxxxxxxxx">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">ID Card (Opsional)</label>
                                <input name="id_card" value="{{ old('id_card') }}" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="Nomor identitas (opsional)">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-medium text-slate-400 mb-1">Alamat</label>
                                <textarea name="address" required maxlength="500" rows="3" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="Alamat peserta">{{ old('address') }}</textarea>
                            </div>
                            <div>
                                <label for="add_category_id" class="block text-xs font-medium text-slate-300 mb-1">Kategori</label>
                                <select id="add_category_id" name="category_id" required class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-white text-sm focus:border-lime-400 focus:outline-none">
                                    <option value="" data-price="0">Pilih kategori</option>
                                    @foreach($event->categories as $cat)
                                        @php
                                            $catActivePrice = (int) ($cat->price_regular ?? 0);
                                            if ((int) ($cat->price_early ?? 0) > 0 && (!$cat->early_bird_end_at || now()->lte($cat->early_bird_end_at))) {
                                                $catActivePrice = (int) $cat->price_early;
                                            } elseif ($catActivePrice === 0 && (int) ($cat->price_late ?? 0) > 0) {
                                                $catActivePrice = (int) $cat->price_late;
                                            }
                                        @endphp
                                        <option value="{{ $cat->id }}" data-price="{{ $catActivePrice }}" {{ (string) old('category_id') === (string) $cat->id ? 'selected' : '' }}>
                                            {{ $cat->name }} — Rp {{ number_format($catActivePrice, 0, ',', '.') }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <div class="flex justify-between items-center mb-1">
                                    <label class="block text-xs font-medium text-slate-400">BIB Number</label>
                                    <div class="flex gap-2 text-xs">
                                        <button type="button" onclick="document.getElementById('add_bib_number').value='{{ $nextBibNumber }}'" class="text-yellow-500 hover:text-yellow-400 cursor-pointer">Auto</button>
                                        <button type="button" onclick="document.getElementById('add_bib_number').value=''" class="text-slate-500 hover:text-slate-300 cursor-pointer">Clear</button>
                                    </div>
                                </div>
                                <input id="add_bib_number" name="bib_number" value="{{ old('bib_number', $nextBibNumber) }}" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none font-mono text-yellow-400" placeholder="Auto (or manual)">
                            </div>
                            <div>
                                <label for="add_coupon_id" class="block text-xs font-medium text-slate-300 mb-1">Kupon (Opsional)</label>
                                <select id="add_coupon_id" name="coupon_id" class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-white text-sm focus:border-lime-400 focus:outline-none">
                                    <option value="" data-type="" data-value="0">-- Pilih Kupon --</option>
                                    @foreach($coupons as $coupon)
                                        <option value="{{ $coupon->id }}" data-type="{{ $coupon->type }}" data-value="{{ (float) $coupon->value }}" {{ old('coupon_id') == $coupon->id ? 'selected' : '' }}>
                                            {{ $coupon->code }} ({{ $coupon->type == 'percent' ? (float)$coupon->value . '%' : 'Rp ' . number_format($coupon->value, 0, ',', '.') }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Tanggal Lahir</label>
                                <input name="date_of_birth" type="date" value="{{ old('date_of_birth') }}" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Target Time (HH:MM:SS)</label>
                                <input name="target_time" value="{{ old('target_time') }}" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="01:30:00">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Jersey Size</label>
                                <input name="jersey_size" value="{{ old('jersey_size') }}" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="S / M / L / XL">
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Golongan Darah</label>
                                <select name="blood_type" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none">
                                    <option value="">Pilih Golongan Darah</option>
                                    <option value="A" {{ old('blood_type') == 'A' ? 'selected' : '' }}>A</option>
                                    <option value="B" {{ old('blood_type') == 'B' ? 'selected' : '' }}>B</option>
                                    <option value="AB" {{ old('blood_type') == 'AB' ? 'selected' : '' }}>AB</option>
                                    <option value="O" {{ old('blood_type') == 'O' ? 'selected' : '' }}>O</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">Emergency Contact Name</label>
                                <input name="emergency_contact_name" value="{{ old('emergency_contact_name') }}" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-xs font-medium text-slate-400 mb-1">Emergency Contact Number</label>
                                <input name="emergency_contact_number" value="{{ old('emergency_contact_number') }}" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="08xxxxxxxxxx">
                            </div>
                            <!-- Metode Pembayaran Offline / Midtrans QRIS -->
                            <div class="md:col-span-2 border-t border-slate-700 pt-4 mt-1 space-y-3">
                                <div>
                                    <span class="block text-xs font-semibold text-slate-200 uppercase tracking-wider mb-2">Metode Pembayaran</span>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                        <label class="add-pay-option flex items-start gap-3 p-3 rounded-md bg-slate-950 border border-lime-400 cursor-pointer transition" data-pay-card="manual">
                                            <input type="radio" name="payment_mode" value="manual" checked class="mt-0.5 accent-lime-400 cursor-pointer">
                                            <span class="min-w-0">
                                                <span class="block text-sm font-semibold text-white">Manual / Tunai</span>
                                                <span class="block text-xs text-slate-300 mt-0.5">Langsung lunas dan kirim e-ticket sekarang.</span>
                                            </span>
                                        </label>

                                        <label class="add-pay-option flex items-start gap-3 p-3 rounded-md bg-slate-900 border border-slate-700 hover:border-slate-500 cursor-pointer transition" data-pay-card="midtrans_qris">
                                            <input type="radio" name="payment_mode" value="midtrans_qris" class="mt-0.5 accent-lime-400 cursor-pointer">
                                            <span class="min-w-0">
                                                <span class="block text-sm font-semibold text-white">Midtrans QRIS / Online</span>
                                                <span class="block text-xs text-slate-300 mt-0.5">Buat QRIS &amp; link bayar untuk peserta. E-ticket terkirim otomatis saat lunas.</span>
                                            </span>
                                        </label>
                                    </div>
                                </div>

                                <div id="addMidtransFeePreview" class="hidden rounded-md bg-slate-950 border border-slate-800 p-3.5 text-xs space-y-1.5">
                                    <div class="flex items-center justify-between text-slate-300">
                                        <span>Harga Kategori</span>
                                        <span id="previewTicketPrice" class="font-mono text-white">Rp 0</span>
                                    </div>
                                    <div id="previewDiscountRow" class="hidden flex items-center justify-between text-slate-300">
                                        <span>Diskon Kupon</span>
                                        <span id="previewDiscountAmount" class="font-mono text-lime-400">- Rp 0</span>
                                    </div>
                                    <div class="flex items-center justify-between text-slate-300">
                                        <span>Biaya Platform (ke Peserta)</span>
                                        <span id="previewPlatformFee" class="font-mono text-white">Rp {{ number_format((int) ($event->platform_fee ?? 0), 0, ',', '.') }}</span>
                                    </div>
                                    <div class="pt-2 mt-1 border-t border-slate-800 flex items-center justify-between text-sm font-bold">
                                        <span class="text-white">Total Tagihan QRIS</span>
                                        <span id="previewTotalAmount" class="font-mono text-lime-400">Rp 0</span>
                                    </div>
                                    <p id="previewFreeNote" class="hidden text-xs text-amber-300 pt-1">
                                        Nominal Rp 0 (gratis / diskon 100%). Transaksi akan langsung dicatat lunas tanpa Midtrans.
                                    </p>
                                </div>
                            </div>

                            <div class="md:col-span-2 space-y-3 border-t border-slate-700 pt-3 mt-1">
                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="use_queue" name="use_queue" type="checkbox" value="1" class="w-4 h-4 rounded bg-slate-900 border-slate-700 text-yellow-500 focus:ring-yellow-500 focus:ring-offset-slate-800">
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="use_queue" class="font-medium text-white">Kirim Notifikasi via Queue (Background Process)</label>
                                        <p class="text-slate-400 text-xs">Centang jika ingin proses simpan lebih cepat. Email akan dikirim di latar belakang (pastikan worker aktif).</p>
                                    </div>
                                </div>
                                <div class="flex items-start">
                                    <div class="flex items-center h-5">
                                        <input id="send_whatsapp" name="send_whatsapp" type="checkbox" value="1" checked class="w-4 h-4 rounded bg-slate-900 border-slate-700 text-yellow-500 focus:ring-yellow-500 focus:ring-offset-slate-800">
                                    </div>
                                    <div class="ml-3 text-sm">
                                        <label for="send_whatsapp" class="font-medium text-white">Kirim Notifikasi WhatsApp</label>
                                        <p class="text-slate-400 text-xs">Uncheck jika tidak ingin mengirim notifikasi WhatsApp ke peserta.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-slate-900 px-6 py-4 border-t border-slate-800 flex justify-end gap-3">
                        <button type="button" onclick="closeAddParticipantModal()" class="px-4 py-2 rounded-md border border-slate-700 bg-slate-800 text-slate-200 hover:bg-slate-700 text-sm font-semibold cursor-pointer">Batal</button>
                        <button type="submit" id="btnAddParticipantSubmit" class="px-5 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-sm font-bold cursor-pointer transition">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Offline Midtrans QRIS / Snap Payment Modal -->
<div id="offlinePaymentModal" class="fixed inset-0 z-[70] hidden" role="dialog" aria-modal="true" aria-labelledby="opmTitle">
    <div class="fixed inset-0 bg-slate-950/85" onclick="closeOfflinePaymentModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end sm:items-center justify-center p-3 sm:p-4">
            <div class="relative w-full max-w-md rounded-lg bg-slate-900 border border-slate-800 text-left shadow-xl overflow-hidden">
                <!-- Header -->
                <div class="px-5 py-4 border-b border-slate-800 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 id="opmTitle" class="text-base font-bold text-white">Pembayaran Midtrans</h3>
                        <div class="flex items-center gap-2 mt-1 flex-wrap">
                            <span id="opmRef" class="text-xs font-mono text-slate-300">-</span>
                            <span id="opmStatusBadge" class="px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-950 text-amber-300 border border-amber-700">Menunggu Pembayaran</span>
                            <span id="opmSandboxBadge" class="hidden px-2 py-0.5 rounded text-[10px] font-mono font-bold bg-slate-800 text-slate-300">SANDBOX</span>
                        </div>
                    </div>
                    <button type="button" onclick="closeOfflinePaymentModal()" aria-label="Tutup modal pembayaran"
                            class="w-9 h-9 rounded-md bg-slate-950 border border-slate-800 hover:border-slate-600 text-slate-300 hover:text-white flex items-center justify-center transition cursor-pointer shrink-0">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <!-- Body -->
                <div class="p-5 space-y-4 max-h-[75vh] overflow-y-auto">
                    <div id="opmErrorBox" class="hidden rounded-md bg-rose-950 border border-rose-800 p-3 text-xs text-rose-200"></div>

                    <!-- Participant & Total Summary -->
                    <div class="rounded-md bg-slate-950 border border-slate-800 p-4 space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div id="opmParticipantName" class="text-sm font-bold text-white truncate">-</div>
                                <div id="opmParticipantMeta" class="text-xs text-slate-300 truncate mt-0.5">-</div>
                            </div>
                            <span id="opmCategoryName" class="px-2 py-0.5 rounded bg-slate-800 text-xs font-semibold text-slate-200 shrink-0">-</span>
                        </div>

                        <div class="pt-2 border-t border-slate-800 space-y-1 text-xs">
                            <div class="flex justify-between text-slate-300">
                                <span>Harga Tiket</span>
                                <span id="opmBaseAmount" class="font-mono text-white">Rp 0</span>
                            </div>
                            <div id="opmDiscountRow" class="hidden flex justify-between text-slate-300">
                                <span>Diskon Kupon</span>
                                <span id="opmDiscountAmount" class="font-mono text-lime-400">- Rp 0</span>
                            </div>
                            <div class="flex justify-between text-slate-300">
                                <span>Biaya Platform</span>
                                <span id="opmAdminFee" class="font-mono text-white">Rp 0</span>
                            </div>
                            <div class="pt-1.5 border-t border-slate-800 flex items-baseline justify-between">
                                <span class="text-xs font-semibold text-slate-200">Total Tagihan</span>
                                <span id="opmFinalAmount" class="text-xl font-bold font-mono text-lime-400">Rp 0</span>
                            </div>
                        </div>
                    </div>

                    <!-- Paid Success Banner -->
                    <div id="opmPaidBanner" class="hidden rounded-md bg-slate-950 border border-lime-500/60 p-4 text-center space-y-1.5">
                        <div class="text-sm font-bold text-lime-400">Pembayaran Lunas</div>
                        <p class="text-xs text-slate-200 leading-relaxed">Transaksi sudah diverifikasi oleh Midtrans. E-ticket sedang dikirim otomatis ke email dan WhatsApp peserta.</p>
                    </div>

                    <!-- Fallback Notice (shown only when Core API QRIS fell back to Snap) -->
                    <div id="opmFallbackNotice" class="hidden rounded-md bg-slate-950 border border-slate-700 p-3 text-xs text-slate-300 leading-relaxed">
                        Mode <span class="font-semibold text-white">Midtrans Snap Link</span> aktif. Peserta dapat scan QR di bawah atau klik link untuk membayar lewat QRIS, Virtual Account, atau e-wallet.
                    </div>

                    <!-- Scannable QR Box -->
                    <div id="opmQrSection" class="space-y-3">
                        <div class="rounded-md bg-white p-4 flex flex-col items-center justify-center">
                            <img id="opmQrImg" src="" alt="QRIS Pembayaran Midtrans" class="hidden w-56 h-56 object-contain">
                            <div id="opmQrCanvas" class="hidden flex items-center justify-center"></div>
                            <div id="opmQrLoading" class="hidden py-10 text-xs font-semibold text-slate-700">Menyiapkan kode QR...</div>
                        </div>
                        <p id="opmQrHint" class="text-xs text-slate-300 text-center leading-relaxed">
                            Scan QRIS menggunakan GoPay, OVO, DANA, ShopeePay, atau Mobile Banking.
                        </p>
                        <div id="opmExpiryWrap" class="text-center text-xs text-slate-400 font-mono"></div>
                    </div>

                    <!-- Action Buttons -->
                    <div id="opmActionsWrap" class="space-y-2.5 pt-1">
                        <div class="grid grid-cols-2 gap-2.5">
                            <a id="opmBtnWa" href="#" target="_blank" rel="noopener"
                               class="min-h-[42px] px-3 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs flex items-center justify-center text-center transition">
                                Kirim ke WhatsApp
                            </a>
                            <button type="button" id="opmBtnDownload" onclick="downloadOfflineQrImage()"
                                    class="min-h-[42px] px-3 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-white font-semibold text-xs flex items-center justify-center transition cursor-pointer">
                                Download QRIS
                            </button>
                        </div>

                        <div class="grid grid-cols-2 gap-2.5">
                            <button type="button" id="opmBtnCopy" onclick="copyOfflinePaymentLink()"
                                    class="min-h-[40px] px-3 rounded-md bg-slate-950 hover:bg-slate-800 border border-slate-700 text-slate-200 font-semibold text-xs flex items-center justify-center transition cursor-pointer">
                                Salin Link Bayar
                            </button>
                            <button type="button" id="opmBtnSnapPopup" onclick="openOfflineSnapPopup()"
                                    class="hidden min-h-[40px] px-3 rounded-md bg-slate-950 hover:bg-slate-800 border border-lime-500/50 text-lime-400 font-semibold text-xs flex items-center justify-center transition cursor-pointer">
                                Buka Popup Midtrans
                            </button>
                            <button type="button" id="opmBtnSwitchSnap" onclick="regenerateOfflinePayment('snap')"
                                    class="hidden min-h-[40px] px-3 rounded-md bg-slate-950 hover:bg-slate-800 border border-slate-700 text-slate-200 font-semibold text-xs flex items-center justify-center transition cursor-pointer">
                                Link Snap (VA/E-Wallet)
                            </button>
                        </div>

                        <button type="button" id="opmBtnRegenerate" onclick="regenerateOfflinePayment('hybrid')"
                                class="hidden w-full min-h-[42px] px-4 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs flex items-center justify-center transition cursor-pointer">
                            Buat Ulang QRIS Baru
                        </button>
                    </div>
                </div>

                <!-- Footer -->
                <div class="px-5 py-3.5 border-t border-slate-800 bg-slate-950 flex items-center justify-between gap-3">
                    <button type="button" id="opmBtnCheckStatus" onclick="pollOfflinePaymentStatus(true)"
                            class="min-h-[38px] px-3 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-700 text-slate-200 text-xs font-semibold transition cursor-pointer">
                        Cek Status Bayar
                    </button>
                    <button type="button" onclick="closeOfflinePaymentModal()"
                            class="min-h-[38px] px-4 rounded-md bg-slate-800 hover:bg-slate-700 text-white text-xs font-semibold transition cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
<div id="importCsvModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" onclick="closeImportCsvModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-slate-800 border border-slate-700 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-2xl">
                <form id="importCsvForm">
                    <div class="p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-bold text-white">Import Peserta via CSV</h3>
                            <button type="button" onclick="closeImportCsvModal()" class="text-slate-400 hover:text-white">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                            </button>
                        </div>

                        <div class="rounded-xl border border-slate-700 bg-slate-900/40 p-4 text-xs text-slate-300 space-y-2">
                            <div class="font-bold text-white">Kolom CSV</div>
                            <div class="text-slate-400">Wajib: group_key, pic_name, pic_email, pic_phone, name, email, phone, gender, category_id, id_card, address, payment_status. Opsional: coupon_code, city, province, postal_code, emergency_contact_name, emergency_contact_number, date_of_birth, target_time, jersey_size, bib_number.</div>
                            <div class="flex flex-wrap gap-2 pt-2">
                                <a href="{{ route('eo.events.participants.import-template', $event) }}" class="inline-flex items-center gap-2 px-3 py-2 rounded-lg bg-slate-700 hover:bg-slate-600 text-white font-bold">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                                    Download Template
                                </a>
                            </div>
                        </div>

                        <div class="mt-5 space-y-4">
                            <div>
                                <label class="block text-xs font-medium text-slate-400 mb-1">File CSV</label>
                                <input id="importCsvFile" name="file" type="file" accept=".csv,text/csv" required class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm">
                            </div>

                            <div class="space-y-3 border-t border-slate-700 pt-3">
                                <label class="flex items-start gap-3 text-sm text-slate-200">
                                    <input id="importDryRun" type="checkbox" class="mt-1 w-4 h-4 rounded bg-slate-900 border-slate-700 text-yellow-500" checked>
                                    <span>
                                        <span class="font-bold text-white">Dry Run</span>
                                        <div class="text-xs text-slate-400">Validasi CSV tanpa menyimpan data.</div>
                                    </span>
                                </label>
                                <label class="flex items-start gap-3 text-sm text-slate-200">
                                    <input id="importSendPaidEmail" type="checkbox" class="mt-1 w-4 h-4 rounded bg-slate-900 border-slate-700 text-yellow-500" checked>
                                    <span>
                                        <span class="font-bold text-white">Jika Paid, kirim email otomatis</span>
                                        <div class="text-xs text-slate-400">Khusus transaksi berstatus paid.</div>
                                    </span>
                                </label>
                                <label class="flex items-start gap-3 text-sm text-slate-200">
                                    <input id="importUseQueue" type="checkbox" class="mt-1 w-4 h-4 rounded bg-slate-900 border-slate-700 text-yellow-500" checked>
                                    <span>
                                        <span class="font-bold text-white">Proses via Queue</span>
                                        <div class="text-xs text-slate-400">Disarankan agar tidak timeout (pastikan worker aktif).</div>
                                    </span>
                                </label>
                            </div>

                            <div id="importCsvResult" class="hidden rounded-xl border border-slate-700 bg-slate-900/40 p-4 text-sm text-slate-200"></div>
                        </div>
                    </div>
                    <div class="bg-slate-900/50 px-6 py-4 flex justify-end gap-3">
                        <button type="button" onclick="closeImportCsvModal()" class="px-4 py-2 rounded-lg border border-slate-600 text-slate-300 hover:bg-slate-700 text-sm font-bold">Batal</button>
                        <button id="btnImportCsvSubmit" type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-sm font-bold">Proses Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div id="participantsActionsModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 transition-opacity" style="background-color: rgba(2, 6, 23, 0.85);" onclick="closeParticipantsActionsModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative w-full sm:max-w-md transform overflow-hidden rounded-lg bg-slate-900 border border-slate-800 text-left shadow-xl transition-all">
                <div class="px-5 py-3.5 border-b border-slate-800 flex items-center justify-between">
                    <div class="text-white font-semibold text-sm">Menu Aksi Peserta</div>
                    <button type="button" onclick="closeParticipantsActionsModal()" aria-label="Tutup Menu Aksi Peserta" class="text-slate-300 hover:text-white p-1">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>
                
                <div class="p-4 space-y-4 max-h-[75vh] overflow-y-auto">
                    <!-- Manajemen Data -->
                    <div>
                        <div class="text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2 px-1">Manajemen Peserta</div>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" onclick="closeParticipantsActionsModal(); openAddParticipantModal();" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors">
                                + Tambah Peserta
                            </button>
                            <button type="button" onclick="closeParticipantsActionsModal(); openImportCsvModal();" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors">
                                Import CSV
                            </button>
                            <button type="button" onclick="closeParticipantsActionsModal(); openQrScanModal();" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors">
                                Scan QR
                            </button>
                            <a href="{{ route('eo.events.participants.export', $event) }}{{ request()->getQueryString() ? '?' . request()->getQueryString() : '' }}" class="export-link-btn w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors block">
                                Export CSV
                            </a>
                            <button type="button" onclick="closeParticipantsActionsModal(); openBibModal();" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors">
                                Desain &amp; Cetak BIB
                            </button>
                            <a href="{{ route('events.bib-check', $event->slug) }}" target="_blank" rel="noopener" onclick="closeParticipantsActionsModal()" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors block">
                                Layar BIB Check
                            </a>
                            <button type="button" onclick="closeParticipantsActionsModal(); openDoorprizeModal();" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors">
                                Doorprize
                            </button>
                        </div>
                    </div>

                    <!-- Komunikasi & Laporan -->
                    <div class="border-t border-slate-800 pt-3">
                        <div class="text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2 px-1">Komunikasi &amp; Laporan</div>
                        <div class="space-y-2">
                            <a href="{{ route('eo.events.community.index', $event) }}" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors block">
                                Komunitas Event
                            </a>
                            <button type="button" onclick="closeParticipantsActionsModal(); copyReportLink();" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-medium text-left transition-colors">
                                Salin Link Laporan
                            </button>
                            <button type="button" onclick="closeParticipantsActionsModal(); regenerateReportLink(this);" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-amber-300 border border-slate-700 text-xs font-medium text-left transition-colors">
                                Buat Ulang Link Laporan
                            </button>
                            <button type="button" onclick="closeParticipantsActionsModal(); sendBulkPendingReminder(this);" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 hover:text-white border border-slate-700 text-xs font-medium text-left transition-colors">
                                Kirim Pengingat Pending (&gt; 1 Hari)
                            </button>
                        </div>
                    </div>

                    <!-- Pembersihan Data -->
                    <div class="border-t border-slate-800 pt-3">
                        <div class="text-xs font-semibold text-slate-300 uppercase tracking-wider mb-2 px-1">Pembersihan Data</div>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button" onclick="closeParticipantsActionsModal(); clearParticipants(this, false);" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-rose-950 text-slate-200 hover:text-rose-200 border border-slate-700 hover:border-rose-800 text-xs font-medium text-left transition-colors">
                                Hapus Non-Paid
                            </button>
                            <button type="button" onclick="closeParticipantsActionsModal(); clearParticipants(this, true);" class="w-full px-3 py-2 rounded-md bg-slate-800 hover:bg-rose-950 text-rose-300 border border-slate-700 hover:border-rose-800 text-xs font-medium text-left transition-colors">
                                Hapus Semua Peserta
                            </button>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-950 px-4 py-3 flex justify-end border-t border-slate-800">
                    <button type="button" onclick="closeParticipantsActionsModal()" class="px-3.5 py-1.5 rounded-md border border-slate-700 bg-slate-800 text-slate-200 hover:bg-slate-700 text-xs font-semibold">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Pickup Modal -->
<div id="pickupModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-slate-800 border border-slate-700 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
                <form id="pickupForm" method="POST">
                    @csrf
                    <div class="p-6">
                        <h3 class="text-lg font-bold text-white mb-4">Race Pack Pickup</h3>
                        <input type="hidden" name="participant_id" id="participant_id">
                        
                        <div class="mb-4">
                            <label class="block text-xs font-medium text-slate-400 mb-1">Participant Name</label>
                            <input type="text" id="participant_name_display" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm" readonly>
                        </div>

                        <div class="mb-4">
                            <label class="block text-xs font-medium text-slate-400 mb-1">Status</label>
                            <select name="is_picked_up" id="pickup_status" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none">
                                <option value="0">Not Picked Up</option>
                                <option value="1">Picked Up</option>
                            </select>
                        </div>

                        <div id="picked_by_container" class="mb-4 hidden">
                            <label class="block text-xs font-medium text-slate-400 mb-1">Picked Up By (Name)</label>
                            <input type="text" name="picked_up_by" id="picked_up_by" class="w-full bg-slate-900 border border-slate-700 rounded-lg px-3 py-2 text-white text-sm focus:border-yellow-400 focus:outline-none" placeholder="e.g. Self or Delegate Name">
                        </div>
                    </div>
                    <div class="bg-slate-900/50 px-6 py-4 flex justify-end gap-3">
                        <button type="button" onclick="closePickupModal()" class="px-4 py-2 rounded-lg border border-slate-600 text-slate-300 hover:bg-slate-700 text-sm font-bold">Cancel</button>
                        <button type="submit" class="px-4 py-2 rounded-lg bg-yellow-500 hover:bg-yellow-400 text-black text-sm font-bold">Save Status</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- QR Scan Modal -->
<div id="qrScanModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity" onclick="closeQrScanModal()"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">
            <div class="relative transform overflow-hidden rounded-2xl bg-slate-800 border border-slate-700 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-lg font-bold text-white">Scan QR Pickup</h3>
                        <button type="button" onclick="closeQrScanModal()" class="text-slate-400 hover:text-white">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>

                    <div class="rounded-2xl overflow-hidden border border-slate-700 bg-black relative">
                        <video id="qrVideo" class="w-full h-72 object-cover" playsinline muted></video>
                        <div class="absolute inset-0 pointer-events-none">
                            <div class="absolute inset-0 flex items-center justify-center">
                                <div class="w-48 h-48 border-2 border-yellow-400/70 rounded-2xl"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 space-y-2">
                        <div id="qrScanMsg" class="text-sm text-slate-300"></div>
                        <div class="text-xs text-slate-500">Arahkan kamera ke QR dari email tiket (format: TICKET-...)</div>
                    </div>
                </div>
                <div class="bg-slate-900/50 px-6 py-4 flex justify-end gap-3">
                    <button type="button" id="btnQrStart" onclick="startQrScan()" class="px-4 py-2 rounded-lg bg-purple-600 hover:bg-purple-500 text-white text-sm font-bold">Start</button>
                    <button type="button" id="btnQrStop" onclick="stopQrScan()" class="px-4 py-2 rounded-lg bg-slate-700 hover:bg-slate-600 text-white text-sm font-bold">Stop</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Detail Modal -->
<div id="detailModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity"></div>
    <div class="fixed inset-0 z-10 overflow-y-auto">
        <div class="flex min-h-full items-center justify-center p-4 text-center">
            <div class="relative transform overflow-hidden rounded-2xl bg-slate-800 border border-slate-700 text-left shadow-xl transition-all w-full max-w-2xl">
                <!-- Header -->
                <div class="bg-slate-900/50 px-6 py-4 border-b border-slate-700 flex justify-between items-center">
                    <div>
                        <h3 class="text-lg font-bold text-white">Participant Details</h3>
                        <div class="flex flex-wrap items-center gap-2 text-xs text-slate-400 mt-1">
                            <span class="flex items-center gap-1.5">
                                <span>No. Registrasi:</span>
                                <span id="dm_public_ref" class="font-mono font-bold text-yellow-400 select-all cursor-pointer hover:underline" onclick="copyPublicRef()" title="Klik untuk salin No. Registrasi">-</span>
                            </span>
                            <span class="text-slate-600">•</span>
                            <span class="flex items-center gap-1">
                                <span>ID:</span>
                                <span id="dm_participant_id" class="font-mono text-slate-300">-</span>
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" onclick="openEticketModalFromDetail()" class="px-2.5 py-1 rounded-md bg-yellow-500/10 hover:bg-yellow-500/20 text-yellow-400 border border-yellow-500/30 text-xs font-semibold flex items-center gap-1.5 transition-colors" title="Lihat dan Cetak E-Ticket Peserta">
                            <svg class="w-3.5 h-3.5 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" /></svg>
                            E-Ticket
                        </button>
                        <button type="button" id="btn_edit_participant" onclick="toggleEditMode(true)" class="text-blue-400 hover:text-blue-300 text-sm font-medium transition-colors flex items-center">
                            <svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                            Edit
                        </button>
                        <button type="button" onclick="closeDetailModal()" class="text-slate-400 hover:text-white ml-2">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </button>
                    </div>
                </div>
                
                <!-- Notification Area -->
                <div id="edit_notification" class="hidden px-6 pt-4"></div>

                <div class="p-6">
                    <form id="editParticipantForm">
                        <input type="hidden" id="edit_id" name="id">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Personal Info -->
                            <div>
                                <h4 class="text-sm font-bold text-yellow-500 uppercase tracking-wider mb-3">Personal Info</h4>
                                
                                <!-- Photo Verification Box (COD / Biometrics) -->
                                <div id="dm_photo_container" class="mb-4 p-3.5 rounded-xl bg-slate-900/70 border border-slate-700/80">
                                    <div class="flex items-center justify-between gap-2 mb-2.5">
                                        <span class="text-xs font-bold text-slate-300 uppercase tracking-wider flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                            Foto Wajah / Identitas (COD)
                                        </span>
                                        <span id="dm_photo_badge" class="text-[10px] font-bold px-2 py-0.5 rounded bg-slate-800 text-slate-400 border border-slate-700">Tidak Ada Foto</span>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-lg bg-slate-800 border border-slate-700 overflow-hidden flex items-center justify-center shrink-0">
                                            <img id="dm_photo_img" src="" alt="Foto Peserta" class="w-full h-full object-cover hidden cursor-pointer hover:opacity-90 transition" onclick="openPhotoViewer(this.src)" title="Klik untuk perbesar foto">
                                            <div id="dm_photo_empty" class="flex flex-col items-center justify-center text-slate-500 p-2 text-center">
                                                <svg class="w-6 h-6 text-slate-600 mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                                <span class="text-[10px] leading-tight">Tidak Ada Foto</span>
                                            </div>
                                        </div>
                                        <div class="flex-1 min-w-0 space-y-1.5">
                                            <p class="text-xs text-slate-400 leading-relaxed" id="dm_photo_help">
                                                Foto verifikasi peserta saat registrasi (kamera/upload).
                                            </p>
                                            <div class="flex items-center gap-2">
                                                <button type="button" id="dm_photo_view_btn" onclick="openPhotoViewer(document.getElementById('dm_photo_img').src)" class="hidden px-2.5 py-1 rounded bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs font-bold transition flex items-center gap-1">
                                                    <svg class="w-3 h-3 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                    Perbesar Foto
                                                </button>
                                                <a id="dm_photo_link" href="#" target="_blank" rel="noopener noreferrer" class="hidden text-xs text-yellow-400 hover:text-yellow-300 underline font-medium">
                                                    Unduh
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-3">
                                    <!-- Name -->
                                    <div>
                                        <div class="text-xs text-slate-500">Full Name</div>
                                        <div class="view-mode text-white font-medium" id="dm_name"></div>
                                        <input type="text" name="name" id="edit_name" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                    </div>
                                    
                                    <!-- ID Card -->
                                     <div>
                                         <div class="text-xs text-slate-500">ID Card</div>
                                         <div class="view-mode text-white" id="dm_id_card"></div>
                                         <input type="text" name="id_card" id="edit_id_card" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                     </div>

                                    <!-- Gender -->
                                    <div>
                                        <div class="text-xs text-slate-500">Gender</div>
                                        <div class="view-mode text-white capitalize" id="dm_gender"></div>
                                        <select name="gender" id="edit_gender" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                            <option value="male">Male</option>
                                            <option value="female">Female</option>
                                        </select>
                                    </div>
                                    
                                    <!-- DOB -->
                                    <div>
                                        <div class="text-xs text-slate-500">Date of Birth</div>
                                        <div class="view-mode text-white" id="dm_dob"></div>
                                        <input type="date" name="date_of_birth" id="edit_date_of_birth" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                    </div>

                                    <!-- Email -->
                                    <div>
                                        <div class="text-xs text-slate-500">Email</div>
                                        <div class="view-mode text-white" id="dm_email"></div>
                                        <input type="email" name="email" id="edit_email" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                    </div>

                                    <!-- Phone -->
                                     <div>
                                         <div class="text-xs text-slate-500">Phone</div>
                                         <div class="view-mode text-white" id="dm_phone"></div>
                                         <input type="text" name="phone" id="edit_phone" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                     </div>

                                     <!-- Emergency Contact Name -->
                                     <div>
                                         <div class="text-xs text-slate-500">Emergency Contact Name</div>
                                         <div class="view-mode text-white" id="dm_emergency_contact_name"></div>
                                         <input type="text" name="emergency_contact_name" id="edit_emergency_contact_name" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                     </div>

                                     <!-- Emergency Contact Number -->
                                     <div>
                                         <div class="text-xs text-slate-500">Emergency Contact Number (Call)</div>
                                         <div class="view-mode text-white" id="dm_emergency_contact_number"></div>
                                         <input type="text" name="emergency_contact_number" id="edit_emergency_contact_number" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                     </div>

                                     <!-- Emergency Contact Relation -->
                                     <div>
                                         <div class="text-xs text-slate-500">Hubungan Kontak Darurat</div>
                                         <div class="view-mode text-white" id="dm_emergency_contact_relation"></div>
                                         <input type="text" name="emergency_contact_relation" id="edit_emergency_contact_relation" maxlength="50" placeholder="Orang Tua / Pasangan / Saudara" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                     </div>

                                    <!-- Address Info -->
                                    <div class="pt-2 border-t border-slate-700/50 mt-2">
                                        <div class="text-xs text-slate-500 mb-1">Full Address</div>
                                        
                                        <!-- Address -->
                                        <div class="view-mode text-white text-sm mb-1" id="dm_address"></div>
                                        <textarea name="address" id="edit_address" rows="2" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none mb-2 placeholder-slate-500" placeholder="Address"></textarea>
                                        
                                        <!-- City & Province -->
                                        <div class="view-mode text-xs text-slate-400">
                                            <span id="dm_city"></span>, <span id="dm_province"></span> <span id="dm_postal_code"></span>
                                        </div>
                                        <div class="edit-mode hidden grid grid-cols-2 gap-2">
                                            <input type="text" name="city" id="edit_city" placeholder="City" class="w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                            <input type="text" name="province" id="edit_province" placeholder="Province" class="w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                            <input type="text" name="postal_code" id="edit_postal_code" placeholder="Postal Code" class="w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none col-span-2 placeholder-slate-500">
                                        </div>
                                    </div>
                                    
                                    <!-- Attendance Status -->
                                    <div class="pt-2 border-t border-slate-700/50 mt-2">
                                        <div class="flex items-center justify-between mb-1">
                                            <div class="text-xs text-slate-500">Attendance (Race Pack)</div>
                                            <button type="button" id="dm_quick_pickup_toggle_btn" onclick="quickTogglePickupFromModal()" class="view-mode text-[11px] px-2 py-0.5 rounded bg-slate-700 hover:bg-slate-600 text-slate-200 border border-slate-600 transition flex items-center gap-1" title="Ubah status pengambilan race pack secara instan">
                                                <span>Ubah Status</span>
                                            </button>
                                        </div>
                                        <div class="view-mode">
                                            <div id="dm_attendance_badge"></div>
                                            <div id="dm_picked_up_by_text" class="text-xs text-slate-400 mt-1"></div>
                                        </div>
                                        <div class="edit-mode hidden space-y-2">
                                            <select name="is_picked_up" id="edit_is_picked_up" class="w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none" onchange="toggleEditPickedUpByField()">
                                                <option value="0">Not Picked Up</option>
                                                <option value="1">Picked Up</option>
                                            </select>
                                            <div id="edit_picked_up_by_wrapper">
                                                <div class="text-xs text-slate-400 mb-0.5">Diambil Oleh:</div>
                                                <input type="text" name="picked_up_by" id="edit_picked_up_by" placeholder="Nama pengambil race pack" class="w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Keterangan -->
                                    <div class="pt-2 border-t border-slate-700/50 mt-2">
                                        <div class="text-xs text-slate-500">Keterangan</div>
                                        <div class="view-mode text-white text-sm" id="dm_notes" style="white-space: pre-wrap;">-</div>
                                        <textarea name="notes" id="edit_notes" rows="2" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500" placeholder="Keterangan / Catatan"></textarea>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Race Info (Read Only) -->
                            <div>
                                <h4 class="text-sm font-bold text-neon-cyan uppercase tracking-wider mb-3">Race Info</h4>
                                <div class="space-y-3">
                                    <!-- Category -->
                                    <div>
                                        <div class="text-xs text-slate-500">Category</div>
                                        <div class="view-mode text-white font-bold" id="dm_category"></div>
                                        <select name="race_category_id" id="edit_race_category_id" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                            @foreach($event->categories as $cat)
                                                <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <!-- BIB -->
                                    <div>
                                        <div class="text-xs text-slate-500">BIB Number</div>
                                        <div class="view-mode text-white font-mono text-lg text-yellow-400" id="dm_bib"></div>
                                        <input type="text" name="bib_number" id="edit_bib_number" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none font-mono">
                                    </div>
                                    <!-- Nama di BIB -->
                                    <div>
                                        <div class="text-xs text-slate-500">Nama di BIB</div>
                                        <div class="view-mode text-white font-semibold" id="dm_bib_name"></div>
                                        <input type="text" name="bib_name" id="edit_bib_name" maxlength="30" placeholder="Maks. 30 karakter" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                    </div>
                                    <!-- Jersey -->
                                    <div>
                                        <div class="text-xs text-slate-500">Jersey Size</div>
                                        <div class="view-mode text-white inline-flex items-center justify-center w-8 h-8 rounded bg-slate-700 border border-slate-600 font-bold" id="dm_jersey"></div>
                                        <input type="text" name="jersey_size" id="edit_jersey_size" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                    </div>
                                    <!-- Blood Type -->
                                    <div>
                                        <div class="text-xs text-slate-500">Golongan Darah</div>
                                        <div class="view-mode text-white inline-flex items-center justify-center w-8 h-8 rounded bg-slate-700 border border-slate-600 font-bold" id="dm_blood_type"></div>
                                        <select name="blood_type" id="edit_blood_type" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                            <option value="">-</option>
                                            <option value="A">A</option>
                                            <option value="B">B</option>
                                            <option value="AB">AB</option>
                                            <option value="O">O</option>
                                        </select>
                                    </div>
                                    <!-- Riwayat Penyakit -->
                                    <div class="col-span-2">
                                        <div class="text-xs text-slate-500">Riwayat Penyakit / Alergi</div>
                                        <div class="view-mode text-white text-xs whitespace-pre-line" id="dm_medical_history"></div>
                                        <textarea name="medical_history" id="edit_medical_history" rows="2" maxlength="500" placeholder="Tidak ada / Asma / Alergi obat..." class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none"></textarea>
                                    </div>
                                    <!-- Age Group -->
                                    <div><div class="text-xs text-slate-500">Age Group</div><div class="text-white" id="dm_age_group"></div></div>
                                    <!-- Target Time -->
                                    <div>
                                        <div class="text-xs text-slate-500">Target Time</div>
                                        <div class="view-mode text-white font-mono" id="dm_target_time"></div>
                                        <input type="text" name="target_time" id="edit_target_time" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none font-mono" placeholder="HH:MM:SS">
                                    </div>
                                    <!-- Strava Link -->
                                    <div class="col-span-2">
                                        <div class="text-xs text-slate-500">Strava Activity / Link</div>
                                        <div class="view-mode text-white text-xs" id="dm_strava_url"></div>
                                        <input type="url" name="strava_url" id="edit_strava_url" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none" placeholder="https://www.strava.com/activities/...">
                                    </div>
                                </div>

                                <h4 class="text-sm font-bold text-blue-400 uppercase tracking-wider mb-3 mt-6">PIC Info</h4>
                                <div class="space-y-3">
                                    <div>
                                        <div class="text-xs text-slate-500">PIC Name</div>
                                        <div class="view-mode text-white" id="dm_pic_name"></div>
                                        <input type="text" name="pic_name" id="edit_pic_name" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500" placeholder="PIC Name">
                                    </div>
                                    <div>
                                        <div class="text-xs text-slate-500">PIC Phone</div>
                                        <div class="view-mode text-white" id="dm_pic_phone"></div>
                                        <input type="text" name="pic_phone" id="edit_pic_phone" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500" placeholder="PIC Phone">
                                    </div>
                                    <div>
                                        <div class="text-xs text-slate-500">PIC Email</div>
                                        <div class="view-mode text-white" id="dm_pic_email"></div>
                                        <input type="email" name="pic_email" id="edit_pic_email" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none placeholder-slate-500" placeholder="PIC Email">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-6 pt-6 border-t border-slate-700">
                            <h4 class="text-sm font-bold text-slate-300 uppercase tracking-wider mb-3">Status & Transaksi</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="space-y-3">
                                    <div>
                                        <div class="text-xs text-slate-500">No. Registrasi (Invoice)</div>
                                        <div class="view-mode flex items-center gap-2 mt-0.5">
                                            <span class="font-mono font-bold text-yellow-400 text-sm select-all" id="dm_public_ref_trx">-</span>
                                            <button type="button" onclick="copyPublicRef()" class="px-2 py-0.5 rounded bg-slate-700 hover:bg-slate-600 text-slate-300 text-[11px] font-medium transition" title="Salin No. Registrasi">Salin</button>
                                        </div>
                                    </div>
                                    <div><div class="text-xs text-slate-500">Transaction Date</div><div class="text-white" id="dm_trx_date"></div></div>
                                    <div><div class="text-xs text-slate-500">Payment Method</div><div class="text-white uppercase" id="dm_payment_method"></div></div>
                                    <div>
                                        <div class="text-xs text-slate-500">Coupon</div>
                                        <div class="view-mode text-white font-mono" id="dm_coupon"></div>
                                        <select name="coupon_id" id="edit_coupon_id" class="edit-mode hidden w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                            <option value="">-- No Coupon --</option>
                                            @foreach($coupons as $coupon)
                                                <option value="{{ $coupon->id }}">
                                                    {{ $coupon->code }} ({{ $coupon->type == 'percent' ? (float)$coupon->value . '%' : 'Rp ' . number_format($coupon->value, 0, ',', '.') }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div id="dm_manual_transfer_info" class="hidden p-3 rounded-lg bg-amber-950/40 border border-amber-600/30 space-y-1.5 mt-2">
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="text-amber-300 font-semibold">Kode Unik Transfer</span>
                                            <span class="font-mono font-bold text-amber-200 text-sm px-2 py-0.5 rounded bg-amber-900/60 border border-amber-500/30" id="dm_unique_code">-</span>
                                        </div>
                                        <div class="flex items-center justify-between text-xs">
                                            <span class="text-slate-400">Total Tagihan Transfer</span>
                                            <span class="font-mono font-bold text-white text-sm" id="dm_final_amount">-</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="space-y-3">
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <div class="text-xs text-slate-500">Payment Status</div>
                                            <div class="view-mode relative inline-block" id="dm_payment_quick_wrapper">
                                                <button type="button" onclick="toggleModalPaymentQuickDropdown(event)" class="text-[11px] px-2 py-0.5 rounded bg-slate-700 hover:bg-slate-600 text-slate-200 border border-slate-600 transition flex items-center gap-1" title="Ubah status pembayaran langsung">
                                                    <span>Ubah Status</span>
                                                    <svg class="w-3 h-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
                                                </button>
                                                <div id="dm_payment_dropdown" class="absolute right-0 mt-1 w-36 bg-slate-900 border border-slate-700 rounded-lg shadow-xl hidden z-30 py-1">
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-xs hover:bg-slate-800 text-yellow-400" onclick="quickChangePaymentFromModal('pending')">Pending</button>
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-xs hover:bg-slate-800 text-green-400" onclick="quickChangePaymentFromModal('paid')">Paid</button>
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-xs hover:bg-slate-800 text-rose-400" onclick="quickChangePaymentFromModal('failed')">Failed</button>
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-xs hover:bg-slate-800 text-slate-400" onclick="quickChangePaymentFromModal('expired')">Expired</button>
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-xs hover:bg-slate-800 text-blue-400" onclick="quickChangePaymentFromModal('cod')">COD</button>
                                                    <button type="button" class="w-full text-left px-3 py-1.5 text-xs hover:bg-slate-800 text-rose-300" onclick="quickChangePaymentFromModal('cancelled')">Cancelled</button>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="view-mode" id="dm_payment_status"></div>
                                        <div class="edit-mode hidden">
                                            <select name="payment_status" id="edit_payment_status" class="w-full bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-sm focus:border-blue-500 focus:outline-none">
                                                <option value="pending">Pending</option>
                                                <option value="paid">Paid</option>
                                                <option value="failed">Failed</option>
                                                <option value="expired">Expired</option>
                                                <option value="cod">COD</option>
                                                <option value="cancelled">Cancelled</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div><div class="text-xs text-slate-500">Approval Status</div><div id="dm_approval_status"></div></div>
                                    <div>
                                        <div class="flex items-center justify-between mb-1">
                                            <div class="text-xs text-slate-500">Addons</div>
                                            <button type="button" id="toggleEditAddonsJsonBtn" onclick="toggleEditAddonsJson()" class="edit-mode hidden text-[11px] text-slate-400 hover:text-white underline">Mode JSON</button>
                                        </div>
                                        <div id="dm_addons" class="view-mode space-y-1"></div>
                                        @php $eoEventAddons = $event->addons_with_quota ?? []; @endphp
                                        <div id="edit_addons_checklist" class="edit-mode hidden space-y-1.5 mt-1">
                                            @forelse($eoEventAddons as $addon)
                                                @php
                                                    $addonName = $addon['name'] ?? '-';
                                                    $addonPrice = (int) ($addon['price'] ?? 0);
                                                    $hasQuota = isset($addon['quota']) && $addon['quota'] !== null;
                                                    $remaining = $addon['remaining'] ?? null;
                                                @endphp
                                                <label class="flex items-center justify-between gap-2 p-2 rounded bg-slate-800/80 border border-slate-700 hover:border-slate-500 cursor-pointer text-xs">
                                                    <span class="flex items-center gap-2 min-w-0">
                                                        <input type="checkbox"
                                                            class="edit-addon-checkbox w-4 h-4 rounded border-slate-600 bg-slate-900 text-blue-500 focus:ring-blue-500"
                                                            data-name="{{ $addonName }}"
                                                            data-price="{{ $addonPrice }}"
                                                            onchange="syncEditAddonsJsonFromCheckboxes()">
                                                        <span class="text-slate-200 font-medium truncate">{{ $addonName }}</span>
                                                    </span>
                                                    <span class="flex items-center gap-2 shrink-0">
                                                        @if($hasQuota)
                                                            <span class="text-[10px] {{ ($remaining !== null && $remaining <= 0) ? 'text-rose-400' : 'text-slate-400' }}">Sisa: {{ $remaining }}</span>
                                                        @endif
                                                        @if($addonPrice > 0)
                                                            <span class="text-[11px] font-mono text-green-400">+Rp {{ number_format($addonPrice, 0, ',', '.') }}</span>
                                                        @endif
                                                    </span>
                                                </label>
                                            @empty
                                                <div class="text-[11px] text-slate-500 italic">Event ini tidak memiliki daftar add-on.</div>
                                            @endforelse
                                        </div>
                                        <textarea name="addons" id="edit_addons_json" rows="4" class="hidden w-full mt-2 bg-slate-700 border border-slate-600 rounded px-2 py-1 text-white text-xs focus:border-blue-500 focus:outline-none font-mono placeholder-slate-500" placeholder='[{"name":"Jersey Extra","price":0}]'></textarea>
                                    </div>
                                </div>
                            </div>

                            <!-- Bukti Transfer / Pembayaran Section -->
                            <div id="dm_proof_section" class="hidden mt-4 p-3.5 rounded-lg bg-slate-900/90 border border-slate-700">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-xs font-bold text-slate-300 uppercase tracking-wider">Bukti Transfer</span>
                                    <span id="dm_proof_uploaded_at" class="text-[11px] text-slate-400 font-mono"></span>
                                </div>
                                <div class="flex items-start gap-3">
                                    <img id="dm_proof_img" src="" alt="Bukti Transfer" class="w-20 h-20 rounded-md object-cover border border-slate-700 shrink-0 cursor-pointer hover:opacity-80 transition" onclick="openPhotoViewer(this.src)">
                                    <div class="min-w-0 flex-1 space-y-1.5">
                                        <p id="dm_proof_notes" class="text-xs text-slate-300 italic"></p>
                                        <button type="button" onclick="openPhotoViewer(document.getElementById('dm_proof_img').src)" class="text-xs text-green-400 hover:underline flex items-center gap-1 font-semibold">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            Lihat Bukti Resolusi Penuh
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
                
                <!-- Footer -->
                <div class="bg-slate-900 px-6 py-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-800">
                    <div class="view-mode flex items-center gap-2">
                        <button type="button" id="btn_detail_approve" onclick="approveParticipant(currentParticipantData.id, currentParticipantData.name)" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-green-400 hover:text-green-300 border border-slate-700 hover:border-green-700 text-xs font-semibold flex items-center gap-1.5 transition-colors" title="Setujui dan kirim e-tiket">
                            <svg class="w-3.5 h-3.5 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                            Approve
                        </button>
                        <button type="button" id="btn_detail_reject" onclick="rejectParticipant(currentParticipantData.id, currentParticipantData.name)" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-rose-400 hover:text-rose-300 border border-slate-700 hover:border-rose-700/50 text-xs font-semibold flex items-center gap-1.5 transition-colors" title="Tolak pendaftaran peserta">
                            <svg class="w-3.5 h-3.5 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>
                            Tolak
                        </button>
                    </div>
                    <div class="view-mode flex items-center gap-2">
                        <button type="button" id="btn_detail_eticket" onclick="openEticketModalFromDetail()" class="px-3 py-1.5 rounded-lg bg-yellow-500/10 hover:bg-yellow-500/20 text-yellow-400 border border-yellow-500/40 text-xs font-semibold flex items-center gap-1.5 transition-colors" title="Lihat dan Cetak E-Ticket Peserta">
                            <svg class="w-3.5 h-3.5 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" /></svg>
                            E-Ticket
                        </button>
                        <button type="button" id="btn_create_user" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-semibold flex items-center gap-1.5 transition-colors">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" /></svg>
                            Add as User
                        </button>
                        <button type="button" id="btn_resend_email" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-semibold flex items-center gap-1.5 transition-colors">
                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                            Resend Email
                        </button>
                        <button type="button" onclick="closeDetailModal()" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 text-xs font-semibold transition-colors">Tutup</button>
                    </div>
                    <div class="edit-mode hidden flex gap-2 w-full justify-end">
                        <button type="button" onclick="cancelEdit()" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 border border-slate-700 text-xs font-semibold transition-colors">Batal</button>
                        <button type="button" onclick="saveParticipant()" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-green-950 text-green-400 border border-slate-700 hover:border-green-700 text-xs font-semibold transition-colors flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                            Simpan Perubahan
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Photo Fullscreen Viewer Modal -->
<div id="photoViewerModal" class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4 bg-black/90 backdrop-blur-sm" onclick="closePhotoViewer()">
    <div class="relative max-w-2xl max-h-[90vh] flex flex-col items-center" onclick="event.stopPropagation()">
        <div class="w-full flex justify-between items-center pb-2 text-white text-xs font-bold">
            <span class="flex items-center gap-1.5">
                <svg class="w-4 h-4 text-yellow-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" /></svg>
                Foto Wajah / Identitas Peserta
            </span>
            <button type="button" onclick="closePhotoViewer()" class="px-2 py-1 rounded bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-bold transition flex items-center gap-1">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                Tutup
            </button>
        </div>
        <div class="rounded-xl overflow-hidden border border-slate-700 shadow-2xl bg-slate-900 max-h-[80vh] flex items-center justify-center">
            <img id="fullPhotoImg" src="" alt="Foto Peserta" class="max-w-full max-h-[80vh] object-contain">
        </div>
        <div class="mt-3 flex items-center gap-3">
            <a id="fullPhotoDownloadLink" href="#" target="_blank" rel="noopener noreferrer" class="px-3 py-1.5 rounded-lg bg-yellow-500 hover:bg-yellow-400 text-black text-xs font-bold transition flex items-center gap-1.5">
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                Buka di Tab Baru / Download
            </a>
            <button type="button" onclick="closePhotoViewer()" class="px-3 py-1.5 rounded-lg bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-semibold transition">
                Tutup
            </button>
        </div>
    </div>
</div>

<!-- E-Ticket Preview & Print Modal -->
<div id="participantEticketModal" class="fixed inset-0 z-[110] hidden flex items-center justify-center p-4 bg-black/85 backdrop-blur-sm" onclick="closeEticketModal()">
    <div class="relative w-full max-w-2xl bg-slate-900 border border-slate-700 rounded-lg shadow-2xl overflow-hidden flex flex-col" onclick="event.stopPropagation()">
        <!-- Header -->
        <div class="px-5 py-3.5 border-b border-slate-800 bg-slate-950 flex items-center justify-between">
            <div>
                <h3 class="text-sm font-bold text-white uppercase tracking-wider flex items-center gap-2">
                    <span>E-Ticket Peserta</span>
                    <span id="eticketTemplateBadge" class="text-[10px] font-mono px-2 py-0.5 rounded bg-slate-800 text-slate-300 border border-slate-700"></span>
                </h3>
                <div class="text-xs text-slate-400 mt-0.5" id="eticketSubtitle"></div>
            </div>
            <button type="button" onclick="closeEticketModal()" class="w-7 h-7 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white flex items-center justify-center transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
        </div>

        <!-- Content Canvas -->
        <div class="p-5 space-y-3">
            <div class="border border-slate-800 rounded-lg bg-slate-950 p-2 overflow-hidden flex items-center justify-center">
                <canvas id="participantEticketCanvas" width="900" height="450" class="w-full h-auto rounded shadow-inner"></canvas>
            </div>
            <div class="text-[11px] text-slate-400 flex flex-wrap items-center justify-between gap-2">
                <span>E-Ticket resmi dilengkapi QR Code scanner & nomor BIB untuk verifikasi Race Pack Collection.</span>
                <span class="font-mono text-slate-500">Resolusi: 900x450 px</span>
            </div>
        </div>

        <!-- Footer Actions -->
        <div class="px-5 py-3 border-t border-slate-800 bg-slate-950 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <button type="button" id="btnEticketPrint" onclick="printEticketCanvas()" class="px-3.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 text-xs font-semibold flex items-center gap-1.5 transition">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                    Cetak E-Ticket
                </button>
                <button type="button" id="btnEticketDownload" onclick="downloadEticketCanvas()" class="px-3.5 py-1.5 rounded-md bg-yellow-500 hover:bg-yellow-400 text-black text-xs font-bold flex items-center gap-1.5 transition">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                    Unduh PNG
                </button>
            </div>
            <button type="button" onclick="closeEticketModal()" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-300 text-xs font-medium transition">
                Tutup
            </button>
        </div>
    </div>
</div>

<script src="https://unpkg.com/jsqr@1.4.0/dist/jsQR.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
    (function(){
        var form = document.getElementById('filtersForm');
        var tbody = document.getElementById('participantsTableBody');
        var statTotal = document.getElementById('statTotalRegistered');
        var statPaid = document.getElementById('statPaidConfirmed');
        var statPicked = document.getElementById('statPickedUp');
        var statPending = document.getElementById('statPendingPickup');
        var exportLink = document.getElementById('exportLink');
        var pagination = document.getElementById('paginationContainer');
        var baseUrl = form.getAttribute('action');
        var eventId = {{ $event->id }};
        var eoUserName = {!! json_encode(auth()->user()->name ?? '') !!};
        var currentParticipantsPage = 1;
        window.currentParticipantsPage = 1;

        var qrStream = null;
        var qrRunning = false;
        var qrBusy = false;
        var qrLastOkAt = 0;
        var qrLoopTimer = null;
        var qrCanvas = null;
        var qrCtx = null;
        var qrDetector = null;

        function setQrMsg(text, type) {
            var el = document.getElementById('qrScanMsg');
            if (!el) return;
            el.textContent = text || '';
            if (type === 'error') {
                el.className = 'text-sm text-red-300';
            } else if (type === 'success') {
                el.className = 'text-sm text-green-300';
            } else {
                el.className = 'text-sm text-slate-300';
            }
        }

        function getCsrf() {
            var tokenMeta = document.querySelector('meta[name="csrf-token"]');
            return tokenMeta ? tokenMeta.getAttribute('content') : '';
        }

        function parseParticipantIdFromQr(raw) {
            var s = String(raw || '').trim();
            if (!s) return null;

            try {
                if (/^https?:\/\//i.test(s)) {
                    var u = new URL(s);
                    var d = u.searchParams.get('data') || u.searchParams.get('ticket') || u.searchParams.get('q') || '';
                    if (d) s = String(d).trim();
                }
            } catch (e) {}

            var m = s.match(/^TICKET-(\d+)-(\d+)$/);
            if (m && m[1]) return parseInt(m[1], 10);

            m = s.match(/TICKET-(\d+)-/);
            if (m && m[1]) return parseInt(m[1], 10);

            return null;
        }

        function updatePickupByParticipantId(participantId) {
            var csrf = getCsrf();
            var url = `{{ url('/eo/events/' . $event->id . '/participants') }}/${participantId}/status`;
            return fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    is_picked_up: true,
                    picked_up_by: eoUserName || null
                })
            }).then(function(r){ return r.json(); });
        }

        function ensureQrDetector() {
            if (qrDetector) return qrDetector;
            try {
                if (!('BarcodeDetector' in window)) return null;
                qrDetector = new BarcodeDetector({ formats: ['qr_code'] });
                return qrDetector;
            } catch (e) {
                return null;
            }
        }

        function drawVideoToCanvas(video) {
            var w = video.videoWidth;
            var h = video.videoHeight;
            if (!qrCanvas) qrCanvas = document.createElement('canvas');
            if (qrCanvas.width !== w) qrCanvas.width = w;
            if (qrCanvas.height !== h) qrCanvas.height = h;
            if (!qrCtx) qrCtx = qrCanvas.getContext('2d', { willReadFrequently: true });
            qrCtx.drawImage(video, 0, 0, w, h);
            return { w: w, h: h };
        }

        function decodeWithJsQR(video) {
            if (typeof jsQR !== 'function') return null;
            if (!video || !video.videoWidth || !video.videoHeight) return null;
            var dims = drawVideoToCanvas(video);
            try {
                var size = Math.floor(Math.min(dims.w, dims.h) * 0.75);
                var x = Math.floor((dims.w - size) / 2);
                var y = Math.floor((dims.h - size) / 2);
                var img = qrCtx.getImageData(x, y, size, size);
                var code = jsQR(img.data, img.width, img.height, { inversionAttempts: 'attemptBoth' });
                if (code && code.data) return String(code.data).trim();
            } catch (e) {}

            try {
                var full = qrCtx.getImageData(0, 0, dims.w, dims.h);
                var code2 = jsQR(full.data, full.width, full.height, { inversionAttempts: 'attemptBoth' });
                if (code2 && code2.data) return String(code2.data).trim();
            } catch (e) {}

            return null;
        }

        function decodeWithBarcodeDetector(video) {
            var det = ensureQrDetector();
            if (!det) return Promise.resolve(null);
            if (!video || !video.videoWidth || !video.videoHeight) return Promise.resolve(null);
            drawVideoToCanvas(video);
            return det.detect(qrCanvas).then(function(dets){
                if (!dets || !dets.length) return null;
                var v = dets[0].rawValue || '';
                v = String(v).trim();
                return v || null;
            }).catch(function(){ return null; });
        }

        function processQrPayload(payload) {
            var participantId = parseParticipantIdFromQr(payload);
            if (!participantId) {
                setQrMsg('QR tidak dikenali. Pastikan QR dari email tiket.', 'error');
                return Promise.resolve();
            }

            setQrMsg('Memproses pickup…', null);
            return updatePickupByParticipantId(participantId).then(function(res){
                if (res && res.success) {
                    var p = res.participant || null;
                    var name = (p && p.name) ? String(p.name) : '';
                    var bib = (p && p.bib_number) ? String(p.bib_number) : '-';
                    var jersey = (p && p.jersey_size) ? String(p.jersey_size) : '-';
                    var payment = (p && p.payment_status) ? String(p.payment_status).toUpperCase() : 'UNKNOWN';
                    var msg = name ? (`Berhasil pickup: ${name} • BIB ${bib} • Jersey ${jersey} • Payment ${payment}`) : (res.message || ('Berhasil update pickup #' + participantId));
                    setQrMsg(msg, 'success');
                    if (res.jersey_sizes_pending_pickup) {
                        updateJerseyBreakdown(res.jersey_sizes_pending_pickup);
                    }
                    fetchParticipants(currentParticipantsPage || 1);
                    qrLastOkAt = Date.now();
                } else {
                    setQrMsg((res && res.message) ? res.message : 'Gagal update pickup', 'error');
                }
            }).catch(function(){
                setQrMsg('Gagal update pickup (network/server).', 'error');
            });
        }

        function qrLoop() {
            if (!qrRunning) return;
            if (qrBusy) return;
            var video = document.getElementById('qrVideo');
            if (!video || !video.videoWidth) return;

            var now = Date.now();
            if (now - qrLastOkAt < 900) return;

            qrBusy = true;
            decodeWithBarcodeDetector(video).then(function(v){
                if (v) return v;
                return decodeWithJsQR(video);
            }).then(function(val){
                if (!val) return null;
                return processQrPayload(val);
            }).finally(function(){
                qrBusy = false;
            });
        }

        window.openQrScanModal = function() {
            var modal = document.getElementById('qrScanModal');
            if (modal) modal.classList.remove('hidden');
            setQrMsg('', null);
            window.startQrScan();
        };

        window.closeQrScanModal = function() {
            window.stopQrScan();
            var modal = document.getElementById('qrScanModal');
            if (modal) modal.classList.add('hidden');
        };

        window.startQrScan = function() {
            if (qrRunning) return;
            var video = document.getElementById('qrVideo');
            if (!video) return;

            qrRunning = true;
            setQrMsg('Meminta akses kamera…', null);

            navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false })
                .then(function(stream){
                    qrStream = stream;
                    video.srcObject = stream;
                    return video.play();
                })
                .then(function(){
                    setQrMsg('Arahkan kamera ke QR.', null);
                    if (qrLoopTimer) clearInterval(qrLoopTimer);
                    qrLoopTimer = setInterval(qrLoop, 220);
                })
                .catch(function(err){
                    qrRunning = false;
                    setQrMsg('Kamera tidak bisa diakses. Pastikan izin kamera diaktifkan.', 'error');
                    if (err) console.error(err);
                });
        };

        window.stopQrScan = function() {
            qrRunning = false;
            qrBusy = false;
            if (qrLoopTimer) {
                clearInterval(qrLoopTimer);
                qrLoopTimer = null;
            }
            var video = document.getElementById('qrVideo');
            if (video) {
                try { video.pause(); } catch (e) {}
                video.srcObject = null;
            }
            if (qrStream) {
                try {
                    qrStream.getTracks().forEach(function(t){ t.stop(); });
                } catch (e) {}
                qrStream = null;
            }
        };

        function qs(obj) {
            var params = new URLSearchParams();
            Object.keys(obj).forEach(function(k){
                if (obj[k] !== undefined && obj[k] !== null && obj[k] !== '') params.append(k, obj[k]);
            });
            return params.toString();
        }

        function serializeForm() {
            var data = {};
            var els = form.querySelectorAll('input, select');
            els.forEach(function(el){
                if (el.name) data[el.name] = el.value;
            });
            return data;
        }

        var sortByInput = document.getElementById('sortByInput');
        var sortDirInput = document.getElementById('sortDirInput');

        function getSortBy() {
            return sortByInput && sortByInput.value ? sortByInput.value : 'created_at';
        }

        function getSortDir() {
            var v = sortDirInput && sortDirInput.value ? String(sortDirInput.value).toLowerCase() : 'desc';
            return (v === 'asc' || v === 'desc') ? v : 'desc';
        }

        function setSortIndicators() {
            var sortBy = getSortBy();
            var sortDir = getSortDir();

            var indicators = document.querySelectorAll('[data-sort-indicator]');
            indicators.forEach(function (el) {
                var key = el.getAttribute('data-sort-indicator');
                if (key === sortBy) {
                    el.textContent = sortDir === 'asc' ? '▲' : '▼';
                    el.className = 'sort-indicator text-yellow-400 text-xs';
                } else {
                    el.textContent = '';
                    el.className = 'sort-indicator text-slate-500 text-xs';
                }
            });

            var btns = document.querySelectorAll('button[data-sort-key]');
            btns.forEach(function (btn) {
                var key = btn.getAttribute('data-sort-key');
                if (key === sortBy) {
                    btn.classList.add('text-yellow-400');
                    btn.classList.remove('text-slate-300');
                } else {
                    btn.classList.add('text-slate-300');
                    btn.classList.remove('text-yellow-400');
                }
            });
        }

        function phoneToWa(phone) {
            var digits = String(phone || '').replace(/[^0-9]/g, '');
            return digits.replace(/^0/, '62');
        }

        function escapeHtml(s) {
            return String(s == null ? '' : s)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function renderAddonsCell(addonsRaw) {
            var addons = Array.isArray(addonsRaw) ? addonsRaw : [];
            if (!addons.length) {
                return '<span class="text-xs text-slate-500 italic">-</span>';
            }
            return '<div class="flex flex-col gap-1">' + addons.map(function(a){
                var name = (a && (a.name || a['name'])) || '-';
                var value = (a && (a.value || a['value'] || a.price || a['price'])) || '-';
                return '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-700 text-slate-200 w-fit">' +
                    escapeHtml(name) + ': ' + escapeHtml(value) +
                '</span>';
            }).join('') + '</div>';
        }

        function renderRows(items) {
            if (!items || items.length === 0) {
                return '<tr><td colspan="15" class="px-6 py-12 text-center"><p class="text-slate-500">No participants found matching your criteria.</p></td></tr>';
            }
            var html = '';
            items.forEach(function(p){
                var status = p.payment_status || 'pending';
                var pickedBadge = '';
                if (status === 'paid') {
                    var safeName = (p.name || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
                    var safePickedBy = (p.picked_up_by || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
                    
                    pickedBadge = '<div class="flex flex-col items-start gap-1">' +
                        '<div class="flex items-center gap-2">' +
                            '<label class="relative inline-flex items-center cursor-pointer no-click" onclick="event.stopPropagation()">' +
                                '<input type="checkbox" class="sr-only peer" ' + (p.is_picked_up ? 'checked' : '') + ' onchange="togglePickupQuick('+ p.id +', this, \''+ safeName +'\')">' +
                                '<div class="relative shrink-0 w-9 h-5 bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[\'\'] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-blue-600"></div>' +
                            '</label>' +
                            '<button type="button" class="text-xs font-medium no-click hover:underline ' + (p.is_picked_up ? 'text-blue-400' : 'text-slate-400') + '" onclick="event.stopPropagation(); openPickupModal('+ p.id +', \''+ safeName +'\', '+ (p.is_picked_up ? 'true' : 'false') +', \''+ safePickedBy +'\')">' +
                                (p.is_picked_up ? 'Picked Up' : 'Not Picked Up') + ' <span class="opacity-50 inline-block ml-0.5">✎</span>' +
                            '</button>' +
                        '</div>';
                        
                    if (p.is_picked_up && p.picked_up_by) {
                        pickedBadge += '<div class="text-xs text-slate-500 cursor-pointer no-click hover:text-white" onclick="event.stopPropagation(); openPickupModal('+ p.id +', \''+ safeName +'\', true, \''+ safePickedBy +'\')">By: '+ String(p.picked_up_by).substring(0, 15) +'</div>';
                    }
                    pickedBadge += '</div>';
                } else {
                    pickedBadge = '<span class="text-xs text-slate-500 italic">Payment required</span>';
                }
                var paymentBtn = '<button type="button" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium border" data-dropdown="payment-'+ p.transaction_id +'" data-status="'+ status +'" data-id="'+ p.transaction_id +'" onclick="togglePaymentDropdown(this)"><span class="status-label">'+ (status.charAt(0).toUpperCase()+status.slice(1)) +'</span><svg class="w-3 h-3 opacity-70" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg></button>';
                var paymentDd = '<div id="payment-'+ p.transaction_id +'" class="absolute mt-2 w-36 bg-slate-900 border border-slate-700 rounded-lg shadow-xl hidden z-20">'+
                    '<button class="w-full text-left px-3 py-2 text-xs hover:bg-slate-800" onclick="updatePaymentStatus(\''+ p.payment_update_url +'\', \'pending\', this)">Pending</button>'+
                    '<button class="w-full text-left px-3 py-2 text-xs hover:bg-slate-800" onclick="updatePaymentStatus(\''+ p.payment_update_url +'\', \'paid\', this)">Paid</button>'+
                    '<button class="w-full text-left px-3 py-2 text-xs hover:bg-slate-800" onclick="updatePaymentStatus(\''+ p.payment_update_url +'\', \'failed\', this)">Failed</button>'+
                    '<button class="w-full text-left px-3 py-2 text-xs hover:bg-slate-800" onclick="updatePaymentStatus(\''+ p.payment_update_url +'\', \'expired\', this)">Expired</button>'+
                    '<button class="w-full text-left px-3 py-2 text-xs hover:bg-slate-800" onclick="updatePaymentStatus(\''+ p.payment_update_url +'\', \'cod\', this)">COD</button>'+
                '</div>';
                
                var couponHtml = '<span class="text-xs text-slate-500 italic">-</span>';
                if (p.coupon_code) {
                    couponHtml = '<div class="text-xs text-yellow-400 font-bold flex items-center gap-1" title="Coupon Used">' +
                        '<svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" /></svg>' +
                        '<span class="font-mono font-bold">' + p.coupon_code + '</span>' +
                        '</div>';
                }

                var genderLabel = p.gender ? (p.gender.charAt(0).toUpperCase() + p.gender.slice(1)) : '-';
                var regDate = p.created_at ? p.created_at.split(' ').slice(0, 2).join(' ') : '-';
                
                var dataJson = JSON.stringify({
                    id: p.id,
                    name: p.name,
                    gender: p.gender, // Raw value for edit
                    gender_label: genderLabel, // Label for display
                    date_of_birth: p.date_of_birth,
                    email: p.email,
                    phone: p.phone,
                    id_card: p.id_card,
                    emergency_contact_name: p.emergency_contact_name,
                    emergency_contact_number: p.emergency_contact_number,
                    address: p.address,
                    city: p.city,
                    province: p.province,
                    postal_code: p.postal_code,
                    category: p.category,
                    category_quota: p.category_quota,
                    race_category_id: p.race_category_id,
                    target_time: p.target_time,
                    bib_number: p.bib_number,
                    age_group: p.age_group,
                    jersey_size: p.jersey_size,
                    blood_type: p.blood_type,
                    pic_name: p.pic_name,
                    pic_phone: p.pic_phone,
                    pic_email: p.pic_email,
                    transaction_id: p.transaction_id,
                    public_ref: p.public_ref || ('REG-' + (p.transaction_id || p.id)),
                    transaction_date: p.transaction_date,
                    payment_method: p.payment_method,
                    payment_status: p.payment_status,
                    payment_update_url: p.payment_update_url,
                    is_picked_up: p.is_picked_up,
                    picked_up_by: p.picked_up_by,
                    isApproved: (p.payment_status === 'failed' || p.payment_status === 'expired') ? 0 : ((p.isApproved == 1 || p.isApproved === true || p.isApproved === '1') ? 1 : 0),
                    status: (p.payment_status === 'failed' || p.payment_status === 'expired') ? 'cancelled' : p.status,
                    coupon_code: p.coupon_code,
                    coupon_id: p.coupon_id,
                    addons: p.addons,
                    photo: p.photo,
                    photo_path: p.photo_path,
                    notes: p.notes,
                    unique_code: p.unique_code,
                    final_amount: p.final_amount,
                    payment_proof: p.payment_proof,
                    payment_proof_uploaded_at: p.payment_proof_uploaded_at,
                    proof_notes: p.proof_notes
                }).replace(/'/g, "&#39;");

                var approvalBadge = '';
                var isPayFailed = (p.payment_status === 'failed' || p.payment_status === 'expired');
                var isPaid = (p.payment_status === 'paid');
                var isCancelled = (p.status === 'cancelled' || p.status === 'rejected');
                var isApproved = !isPayFailed && (p.isApproved == 1 || p.isApproved === true || p.isApproved === '1');

                if (isPayFailed) {
                    approvalBadge = '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold bg-rose-950 text-rose-300 border border-rose-700/60" title="Pembayaran '+ escapeHtml(p.payment_status || 'failed') +'"><svg class="w-3.5 h-3.5 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>Rejected ('+ (p.payment_status === 'expired' ? 'Expired' : 'Failed') +')</span>';
                } else if (isCancelled) {
                    approvalBadge = '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold bg-rose-950 text-rose-300 border border-rose-700/60" title="'+ escapeHtml(p.notes || '') +'"><svg class="w-3.5 h-3.5 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>Rejected</span>';
                } else if (isApproved && isPaid) {
                    approvalBadge = '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-bold bg-green-950 text-green-300 border border-green-800"><svg class="w-3.5 h-3.5 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>Approved</span>';
                } else if (isApproved && !isPaid) {
                    approvalBadge = '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold bg-amber-950 text-amber-300 border border-amber-700/60" title="Data registrasi disetujui, menunggu pembayaran lunas"><svg class="w-3.5 h-3.5 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>Awaiting Payment</span>';
                } else {
                    approvalBadge = '<div class="flex flex-col gap-1.5 items-start">' +
                        '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-bold bg-amber-950 text-amber-300 border border-amber-700/60"><svg class="w-3 h-3 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>Pending Review</span>' +
                        '<div class="flex items-center gap-1">' +
                            '<button type="button" onclick="approveParticipant('+ p.id +', \''+ safeName +'\')" class="px-2 py-1 bg-green-700 hover:bg-green-600 text-white rounded text-[11px] font-bold transition-colors flex items-center gap-1 shadow-sm" title="Setujui & Kirim E-Tiket"><svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>Approve</button>' +
                            '<button type="button" onclick="rejectParticipant('+ p.id +', \''+ safeName +'\')" class="px-1.5 py-1 bg-slate-800 hover:bg-rose-900/60 text-slate-300 hover:text-rose-200 border border-slate-700 rounded text-[11px] font-bold transition-colors shadow-sm" title="Tolak Peserta"><svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg></button>' +
                        '</div>' +
                    '</div>';
                }

                var photoThumbHtml = p.photo ? '<img src="'+ p.photo +'" alt="Foto" class="w-9 h-9 rounded-lg object-cover border border-slate-700 shrink-0 cursor-pointer hover:opacity-80 transition" onclick="event.stopPropagation(); openPhotoViewer(\''+ p.photo +'\')" title="Klik untuk lihat foto COD">' : '';

                var uniqueCodeBadge = '';
                if (p.payment_method === 'manual_transfer' && p.unique_code) {
                    uniqueCodeBadge = '<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[11px] font-mono font-bold bg-amber-950/80 text-amber-300 border border-amber-600/40" title="Kode Unik Transfer: '+ p.unique_code +'">+' + p.unique_code + '</span>';
                }
                var proofBtn = '';
                if (p.payment_proof) {
                    proofBtn = '<button type="button" onclick="event.stopPropagation(); openPhotoViewer(\''+ p.payment_proof +'\')" class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-green-950 text-green-300 border border-green-800 hover:bg-green-900 transition" title="Lihat Bukti Transfer"><svg class="w-3 h-3 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg> Bukti</button>';
                }
                var qrisBtn = '';
                if ((status === 'pending' || status === 'expired' || status === 'failed') && p.transaction_id && (!p.final_amount || Number(p.final_amount) > 0)) {
                    qrisBtn = '<button type="button" onclick="event.stopPropagation(); openOfflinePaymentForTransaction('+ p.transaction_id +')" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-900 text-lime-400 border border-slate-700 hover:border-lime-400 transition cursor-pointer" title="Tampilkan QRIS / Link Midtrans">QRIS</button>';
                }
                var amountText = '';
                if ((p.payment_method === 'manual_transfer' || p.payment_gateway === 'midtrans') && p.final_amount) {
                    amountText = '<div class="text-[10px] text-slate-400 font-mono">Rp '+ Number(p.final_amount).toLocaleString('id-ID') +'</div>';
                }

                html += '<tr class="hover:bg-slate-800/50 transition-colors cursor-pointer" onclick="if(!event.target.closest(\'button\') && !event.target.closest(\'a\') && !event.target.closest(\'.no-click\')) openDetailModalFromRow(this)" data-json=\''+ dataJson +'\'>'+
                    '<td class="px-6 py-4" onclick="event.stopPropagation()">'+
                        '<input type="checkbox" class="participant-checkbox rounded border-slate-600 bg-slate-800 text-yellow-500 focus:ring-yellow-500/50 cursor-pointer" value="'+ p.id +'">'+
                    '</td>'+
                    '<td class="px-6 py-4 col-participant">'+
                        '<div class="flex items-center gap-2.5">'+
                            photoThumbHtml +
                            '<div class="min-w-0">'+
                                '<div class="font-medium text-white truncate">'+ p.name +'</div>'+
                                '<div class="text-xs text-slate-500 mb-1">'+ genderLabel +' • Reg: '+ regDate +'</div>'+
                                '<div class="text-xs text-slate-400">'+ (p.email || '') +'</div>'+
                                '<div class="text-xs text-slate-400">'+ (p.phone || '') +'</div>'+
                            '</div>'+
                        '</div>'+
                    '</td>'+
                    '<td class="px-6 py-4 text-white font-mono text-xs col-id_card">'+ (p.id_card || '-') +'</td>'+
                    '<td class="px-6 py-4 col-pic_info"><div class="text-sm text-white">'+ (p.pic_name || '-') +'</div><div class="text-xs text-slate-400">'+ (p.pic_phone || '-') +'</div></td>'+
                    '<td class="px-6 py-4 text-xs text-slate-300 col-notes">'+ (p.notes || '-') +'</td>'+
                    '<td class="px-6 py-4 col-jersey_size"><span class="inline-flex items-center justify-center w-10 h-10 rounded-lg text-sm font-bold bg-slate-800 border border-slate-600 text-white">'+ (p.jersey_size || '-') +'</span></td>'+
                    '<td class="px-6 py-4 col-blood_type"><span class="inline-flex items-center justify-center w-10 h-10 rounded-lg text-sm font-bold bg-slate-800 border border-slate-600 text-white">'+ (p.blood_type || '-') +'</span></td>'+
                    '<td class="px-6 py-4 col-addons">'+ renderAddonsCell(p.addons) +'</td>'+
                    '<td class="px-6 py-4 col-category_bib"><div class="flex flex-col gap-1"><span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-700 text-slate-200 w-fit">'+ (p.category || '-') +'</span><span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-yellow-900/30 text-yellow-400 border border-yellow-500/30 w-fit">BIB: '+ (p.bib_number || 'N/A') +'</span></div></td>'+
                    '<td class="px-6 py-4 col-age_group"><span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-700 text-slate-200">'+ (p.age_group || '-') +'</span></td>'+
                    '<td class="px-6 py-4 col-coupon">'+ couponHtml +'</td>'+
                    '<td class="px-6 py-4 col-payment"><div class="flex flex-col gap-1.5"><div class="flex items-center gap-1.5 flex-wrap"><div class="relative inline-block">'+ paymentBtn + paymentDd +'</div>'+ uniqueCodeBadge + proofBtn + qrisBtn +'</div>'+ amountText +'</div></td>'+
                    '<td class="px-6 py-4 col-approval" onclick="event.stopPropagation()">'+ approvalBadge +'</td>'+
                    '<td class="px-6 py-4 col-pickup">'+ pickedBadge +'</td>'+
                    '<td class="px-6 py-4 text-right col-actions"><div class="flex items-center justify-end gap-2">'+
                        '<button type="button" onclick="event.stopPropagation(); openEticketModalById('+ p.id +')" class="p-2 rounded-lg bg-slate-800 text-yellow-400 hover:bg-slate-700 hover:text-yellow-300 transition-colors" title="Lihat dan Cetak E-Ticket"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" /></svg></button>'+
                        '<a href="mailto:'+ (p.email || '') +'" class="p-2 rounded-lg bg-slate-800 text-slate-300 hover:bg-slate-700 hover:text-white transition-colors" title="Email"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg></a>'+
                        '<a href="https://wa.me/'+ phoneToWa(p.phone) +'" target="_blank" class="p-2 rounded-lg bg-slate-800 text-green-400 hover:bg-slate-700 hover:text-green-300 transition-colors" title="WhatsApp"><svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.536 0 1.52 1.115 2.988 1.264 3.186.149.198 2.19 3.361 5.27 4.69 2.151.928 2.988.94 3.518.865.592-.084 1.758-.717 2.006-1.41.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.381a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg></a>'+
                        (status !== 'paid' ? '<button onclick="deleteParticipant('+ p.id +')" class="p-2 rounded-lg bg-slate-800 text-red-400 hover:bg-red-900/50 hover:text-red-300 transition-colors" title="Delete"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg></button>' : '') +
                    '</div></td>'+
                '</tr>';
            });
            return html;
        }

        function updateStats(stats) {
            if (statTotal) statTotal.textContent = stats.total_registered;
            if (statPaid) statPaid.textContent = stats.paid_confirmed;
            if (statPicked) statPicked.textContent = stats.race_pack_picked_up;
            if (statPending) statPending.textContent = stats.pending_pickup;
            if (stats && stats.jersey_sizes_pending_pickup) {
                updateJerseyBreakdown(stats.jersey_sizes_pending_pickup);
            }
        }

        function normalizeJerseySizeKey(size) {
            var s = String(size || '').trim().toUpperCase();
            if (!s) return '';
            if (s === 'XXL') return '2XL';
            if (s === 'XXXL') return '3XL';
            return s;
        }

        function updateJerseyBreakdown(counts) {
            var jersey = counts || {};
            ['XS','S','M','L','XL','2XL','3XL'].forEach(function(size){
                var el = document.getElementById('repJerseySize_' + size);
                if (!el) return;
                var v = jersey[size];
                if (v === undefined || v === null) v = jersey[String(size).toLowerCase()];
                if (v === undefined || v === null) v = jersey[String(size).toUpperCase()];
                if (v === undefined || v === null && size === '2XL') v = jersey['XXL'];
                if (v === undefined || v === null && size === '3XL') v = jersey['XXXL'];
                el.innerText = Number(v || 0);
            });
        }

        function updateExportLink(data) {
            var q = qs(serializeForm());
            var fullUrl = '{{ route('eo.events.participants.export', $event) }}' + (q ? ('?' + q) : '');
            if (exportLink) exportLink.href = fullUrl;
            document.querySelectorAll('.export-link-btn').forEach(function(el) {
                el.href = fullUrl;
            });
        }

        var debounceTimer;
        function debounce(fn, delay) {
            return function(){
                var args = arguments, ctx = this;
                clearTimeout(debounceTimer);
                debounceTimer = setTimeout(function(){ fn.apply(ctx, args); }, delay || 300);
            }
        }

        var rangeFrom = document.getElementById('participantsRangeFrom');
        var rangeTo = document.getElementById('participantsRangeTo');
        var rangeTotal = document.getElementById('participantsTotal');
        var perPageSelect = document.querySelector('select[name="per_page"]');

        function buildQuery(page) {
            var data = serializeForm();
            if (perPageSelect && perPageSelect.value) {
                data.per_page = perPageSelect.value;
            }
            if (page) {
                data.page = page;
            }
            return qs(data);
        }

        function updateRange(meta) {
            if (!meta || !rangeFrom || !rangeTo || !rangeTotal) return;
            var total = Number(meta.total || 0);
            var perPage = Number(meta.per_page || 0);
            var current = Number(meta.current_page || 1);
            if (!total || !perPage) {
                rangeFrom.textContent = '0';
                rangeTo.textContent = '0';
                rangeTotal.textContent = '0';
                return;
            }
            var from = (current - 1) * perPage + 1;
            var to = Math.min(total, current * perPage);
            rangeFrom.textContent = String(from);
            rangeTo.textContent = String(to);
            rangeTotal.textContent = String(total);
        }

        function setDisabled(link, disabled) {
            if (!link) return;
            if (disabled) {
                link.classList.add('opacity-40', 'cursor-not-allowed', 'pointer-events-none');
            } else {
                link.classList.remove('opacity-40', 'cursor-not-allowed', 'pointer-events-none');
            }
        }

        function updatePaginationControls(meta) {
            if (!meta || !pagination) return;
            var current = Number(meta.current_page || 1);
            var last = Number(meta.last_page || 1);

            var html = `
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="text-xs text-slate-400">
                    Page <span class="font-semibold text-slate-200">${current}</span> of <span class="font-semibold text-slate-200">${last}</span>
                </div>
                <div class="flex items-center gap-1">
                    <a href="?page=1" data-role="first" class="px-2 py-1 text-xs rounded-md border border-slate-700 text-slate-300 hover:bg-slate-800 ${current <= 1 ? 'opacity-40 cursor-not-allowed pointer-events-none' : ''}">Awal</a>
                    <a href="?page=${current - 1}" data-role="prev" class="px-2 py-1 text-xs rounded-md border border-slate-700 text-slate-300 hover:bg-slate-800 ${current <= 1 ? 'opacity-40 cursor-not-allowed pointer-events-none' : ''}">Sebelumnya</a>
            `;

            var startPage = Math.max(1, current - 2);
            var endPage = Math.min(last, current + 2);

            for (var i = startPage; i <= endPage; i++) {
                if (i === current) {
                    html += `<a href="?page=${i}" data-page="${i}" class="px-3 py-1 text-xs rounded-md border border-yellow-500 bg-yellow-500 text-black font-bold">${i}</a>`;
                } else {
                    html += `<a href="?page=${i}" data-page="${i}" class="px-3 py-1 text-xs rounded-md border border-slate-700 text-slate-300 hover:bg-slate-800">${i}</a>`;
                }
            }

            html += `
                    <a href="?page=${current + 1}" data-role="next" class="px-2 py-1 text-xs rounded-md border border-slate-700 text-slate-300 hover:bg-slate-800 ${current >= last ? 'opacity-40 cursor-not-allowed pointer-events-none' : ''}">Berikutnya</a>
                    <a href="?page=${last}" data-role="last" class="px-2 py-1 text-xs rounded-md border border-slate-700 text-slate-300 hover:bg-slate-800 ${current >= last ? 'opacity-40 cursor-not-allowed pointer-events-none' : ''}">Akhir</a>
                </div>
            </div>`;
            
            pagination.innerHTML = html;
        }

        function handleResponse(res) {
            if (!res || !res.success) {
                alert('Gagal memuat data');
                return;
            }
            window.currentParticipantsList = res.data || [];
            tbody.innerHTML = renderRows(res.data || []);
            document.querySelectorAll('button[data-dropdown]').forEach(function(btn){
                setStatusButtonStyle(btn, btn.dataset.status || 'pending');
            });
            updateStats(res.stats || {});
            updateExportLink();
            if (res.meta) {
                currentParticipantsPage = Number(res.meta.current_page || 1) || 1;
                window.currentParticipantsPage = currentParticipantsPage;
                updateRange(res.meta);
                updatePaginationControls(res.meta);
            }
        }

        function fetchParticipants(page) {
            var q = buildQuery(page);
            var url = baseUrl + (q ? ('?' + q) : '');
            fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function(r){ return r.json(); })
            .then(function(res){
                handleResponse(res);
            })
            .catch(function(){ alert('Terjadi kesalahan'); });
        }
        window.fetchParticipants = fetchParticipants;

        window.setTableSort = function (key) {
            if (!sortByInput || !sortDirInput) return;
            var cur = getSortBy();
            var dir = getSortDir();
            if (cur === key) {
                dir = dir === 'asc' ? 'desc' : 'asc';
            } else {
                dir = 'asc';
            }
            sortByInput.value = key;
            sortDirInput.value = dir;
            setSortIndicators();
            fetchParticipants(1);
        };

        setSortIndicators();

        form.addEventListener('submit', function(e){ e.preventDefault(); fetchParticipants(1); });
        form.querySelectorAll('select').forEach(function(sel){
            sel.addEventListener('change', function(){ fetchParticipants(1); });
        });
        var searchInput = form.querySelector('input[name="search"]');
        if (searchInput) searchInput.addEventListener('input', debounce(fetchParticipants, 400));

        if (pagination) {
            pagination.addEventListener('click', function(e){
                var a = e.target.closest('a');
                if (!a) return;
                e.preventDefault();
                var href = a.getAttribute('href');
                if (!href) return;
                try {
                    var urlObj = new URL(href, window.location.origin);
                    var page = parseInt(urlObj.searchParams.get('page') || '1', 10);
                    if (!page || page < 1) page = 1;
                    fetchParticipants(page);
                } catch (err) {
                    fetchParticipants();
                }
            });
        }

        // Report Functions
        window.refreshReport = function() {
            var start = document.getElementById('reportStartDate').value;
            var end = document.getElementById('reportEndDate').value;
            var type = document.getElementById('reportTicketType').value;
            
            var btn = document.querySelector('button[onclick="refreshReport()"]');
            var originalContent = btn.innerHTML;
            btn.innerHTML = '<svg class="w-5 h-5 animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6.366 2.634l-.707.707M20 12h-1m-2.634 6.366l-.707-.707M12 20v-1m-6.366-2.634l.707-.707M4 12H3m2.634-6.366l.707-.707" /></svg>';
            btn.disabled = true;

            var params = new URLSearchParams({
                action: 'get_report',
                report_start_date: start,
                report_end_date: end,
                report_ticket_type: type
            });

            fetch(window.location.pathname + '?' + params.toString(), {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                btn.innerHTML = originalContent;
                btn.disabled = false;
                if (data.success && data.report) {
                    updateReportUI(data.report);
                }
            })
            .catch(err => {
                btn.innerHTML = originalContent;
                btn.disabled = false;
                console.error(err);
            });
        };

        function updateReportUI(report) {
            document.getElementById('repTotalSlots').innerText = report.total_slots;
            document.getElementById('repSoldSlots').innerText = report.sold_slots;
            if(document.getElementById('repPendingSlots')) {
                document.getElementById('repPendingSlots').innerText = report.pending_slots || 0;
            }
            
            var used = report.sold_slots + (report.pending_slots || 0);
            var percent = report.is_unlimited ? 0 : (report.total_slots > 0 ? (used / report.total_slots * 100) : 0);
            document.getElementById('repProgressBar').style.width = percent + '%';
            document.getElementById('repProgressText').innerText = percent.toFixed(1) + '%';
            
            var warningEl = document.getElementById('repWarning');
            if (report.show_warning) warningEl.classList.remove('hidden');
            else warningEl.classList.add('hidden');

            var breakdownHtml = '';
            for (var type in report.breakdown) {
                 var count = report.breakdown[type];
                 var p = report.percentages[type] || 0;
                 var label = type.replace('_', ' ');
                 breakdownHtml += `
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400 capitalize print:text-gray-600">${label}</span>
                        <div class="flex items-center gap-3">
                            <div class="w-24 bg-slate-700 rounded-full h-1.5 print:hidden">
                                <div class="bg-neon-cyan h-1.5 rounded-full" style="width: ${p}%"></div>
                            </div>
                            <span class="text-white font-mono text-sm print:text-black">${count} (${p}%)</span>
                        </div>
                    </div>`;
            }
            breakdownHtml += `
                 <div class="flex items-center justify-between mt-4 pt-2 border-t border-slate-700 border-dashed print:border-gray-300">
                    <span class="text-slate-400 capitalize print:text-gray-600">Coupon Used</span>
                    <span class="text-yellow-400 font-mono text-sm print:text-black">${report.coupon_usage}</span>
                </div>`;
            
            document.getElementById('repBreakdown').innerHTML = breakdownHtml;

            var jersey = report.jersey_sizes_pending_pickup || report.jersey_sizes || {};
            ['XS','S','M','L','XL','2XL','3XL'].forEach(function(size){
                var el = document.getElementById('repJerseySize_' + size);
                if (!el) return;
                var v = jersey[size];
                if (v === undefined || v === null) v = jersey[String(size).toLowerCase()];
                if (v === undefined || v === null) v = jersey[String(size).toUpperCase()];
                if (v === undefined || v === null && size === '2XL') v = jersey['XXL'];
                if (v === undefined || v === null && size === '3XL') v = jersey['XXXL'];
                el.innerText = Number(v || 0);
            });
        }

        window.exportReportCSV = function() {
            var rows = [
                ['Event Report', '{{ $event->name }}'],
                ['Generated At', new Date().toLocaleString()],
                ['', ''],
                ['Total Slots', document.getElementById('repTotalSlots').innerText],
                ['Sold Slots', document.getElementById('repSoldSlots').innerText],
                ['Pending Slots', document.getElementById('repPendingSlots') ? document.getElementById('repPendingSlots').innerText : '0'],
                ['Usage %', document.getElementById('repProgressText').innerText],
                ['', ''],
                ['Category Breakdown', '', '']
            ];
            
            var breakdownContainer = document.getElementById('repBreakdown');
            var items = breakdownContainer.querySelectorAll('.flex.items-center.justify-between');
            items.forEach(item => {
                var label = item.querySelector('span:first-child').innerText;
                var valText = item.querySelector('span:last-child').innerText;
                rows.push([label, valText]);
            });
            
            let csvContent = "data:text/csv;charset=utf-8," 
                + rows.map(e => e.join(",")).join("\n");
                
            var encodedUri = encodeURI(csvContent);
            var link = document.createElement("a");
            link.setAttribute("href", encodedUri);
            link.setAttribute("download", "event_report_{{ $event->slug }}.csv");
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        };
    })();

    // Ensure currentParticipantsPage is globally available across all scripts and handlers
    window.currentParticipantsPage = window.currentParticipantsPage || 1;
    var currentParticipantsPage = window.currentParticipantsPage;
    
    /* ==========================================================
       COLUMN CUSTOMIZER ENGINE (LOCALSTORAGE & CSS INJECTION)
       ========================================================== */
    var AVAILABLE_COLUMNS = [
        { key: 'participant', label: 'Peserta (Nama, Telp, Email)', def: true },
        { key: 'id_card', label: 'ID Card / KTP', def: false },
        { key: 'pic_info', label: 'PIC Info', def: false },
        { key: 'notes', label: 'Keterangan', def: false },
        { key: 'jersey_size', label: 'Ukuran Jersey', def: true },
        { key: 'blood_type', label: 'Golongan Darah', def: false },
        { key: 'addons', label: 'Addons', def: false },
        { key: 'category_bib', label: 'Kategori & BIB', def: true },
        { key: 'age_group', label: 'Age Group', def: false },
        { key: 'coupon', label: 'Kupon', def: false },
        { key: 'payment', label: 'Payment Status', def: true },
        { key: 'approval', label: 'Approval Status', def: true },
        { key: 'pickup', label: 'Pickup Status', def: true },
        { key: 'actions', label: 'Aksi (Email, WA, Hapus)', def: true }
    ];

    var STORAGE_KEY_COLS = 'eo_participants_cols_v1';

    function getColumnState() {
        var defState = {};
        AVAILABLE_COLUMNS.forEach(function(col) {
            defState[col.key] = col.def;
        });
        try {
            var raw = localStorage.getItem(STORAGE_KEY_COLS);
            if (raw) {
                return Object.assign({}, defState, JSON.parse(raw));
            }
        } catch(e) {}
        return defState;
    }

    function saveColumnState(state) {
        try {
            localStorage.setItem(STORAGE_KEY_COLS, JSON.stringify(state));
        } catch(e) {}
    }

    function applyColumnVisibility(state) {
        if (!state) state = getColumnState();
        var css = '';
        var visibleCount = 0;
        AVAILABLE_COLUMNS.forEach(function(col) {
            var isVis = state[col.key] !== false;
            if (isVis) {
                visibleCount++;
            } else {
                css += '.col-' + col.key + ' { display: none !important; }\n';
            }
        });

        var styleEl = document.getElementById('eo-col-visibility-style');
        if (!styleEl) {
            styleEl = document.createElement('style');
            styleEl.id = 'eo-col-visibility-style';
            document.head.appendChild(styleEl);
        }
        styleEl.textContent = css;

        var countEl = document.getElementById('visibleColsCount');
        if (countEl) countEl.textContent = visibleCount;
    }

    function renderColumnCheckboxes() {
        var container = document.getElementById('columnCheckboxesList');
        if (!container) return;
        var state = getColumnState();
        var html = '';
        AVAILABLE_COLUMNS.forEach(function(col) {
            var isChecked = state[col.key] !== false;
            html += '<label class="flex items-center gap-2 p-1.5 rounded hover:bg-slate-800 cursor-pointer select-none text-slate-300 hover:text-white">'+
                '<input type="checkbox" class="rounded border-slate-600 bg-slate-800 text-yellow-500 focus:ring-yellow-500/50 cursor-pointer" data-col-key="'+ col.key +'" '+ (isChecked ? 'checked' : '') +' onchange="toggleColumn(\''+ col.key +'\', this.checked)">'+
                '<span class="text-xs truncate">'+ col.label +'</span>'+
                '</label>';
        });
        container.innerHTML = html;
    }

    window.toggleColumn = function(key, isVisible) {
        var state = getColumnState();
        state[key] = !!isVisible;
        saveColumnState(state);
        applyColumnVisibility(state);
    };

    window.resetDefaultColumns = function() {
        var defState = {};
        AVAILABLE_COLUMNS.forEach(function(col) {
            defState[col.key] = col.def;
        });
        saveColumnState(defState);
        applyColumnVisibility(defState);
        renderColumnCheckboxes();
    };

    window.setAllColumns = function(val) {
        var state = {};
        AVAILABLE_COLUMNS.forEach(function(col) {
            state[col.key] = !!val;
        });
        saveColumnState(state);
        applyColumnVisibility(state);
        renderColumnCheckboxes();
    };

    window.toggleColumnDropdown = function(e) {
        if (e) e.stopPropagation();
        var menu = document.getElementById('columnDropdownMenu');
        if (menu) {
            var willOpen = menu.classList.contains('hidden');
            if (willOpen) {
                renderColumnCheckboxes();
                menu.classList.remove('hidden');
            } else {
                menu.classList.add('hidden');
            }
        }
    };

    // Close column dropdown and modal quick dropdowns when clicking outside
    document.addEventListener('click', function(e) {
        var menu = document.getElementById('columnDropdownMenu');
        var btn = document.getElementById('btnToggleColumnDropdown');
        if (menu && !menu.classList.contains('hidden')) {
            if (!menu.contains(e.target) && (!btn || !btn.contains(e.target))) {
                menu.classList.add('hidden');
            }
        }
        var payDd = document.getElementById('dm_payment_dropdown');
        var payWrapper = document.getElementById('dm_payment_quick_wrapper');
        if (payDd && !payDd.classList.contains('hidden')) {
            if (!payWrapper || !payWrapper.contains(e.target)) {
                payDd.classList.add('hidden');
            }
        }
    });

    // Run column visibility setup on load
    applyColumnVisibility();

    // Global variable to store current participant data and row for edit/cancel
    var currentParticipantData = null;
    var currentParticipantRow = null;

    function setStatusButtonStyle(btn, status) {
        var map = {
            paid: {bg:'bg-green-900/30', text:'text-green-400', border:'border-green-500/30'},
            pending: {bg:'bg-yellow-900/30', text:'text-yellow-400', border:'border-yellow-500/30'},
            failed: {bg:'bg-red-900/30', text:'text-red-400', border:'border-red-500/30'},
            expired: {bg:'bg-red-900/30', text:'text-red-400', border:'border-red-500/30'},
            cod: {bg:'bg-blue-900/30', text:'text-blue-400', border:'border-blue-500/30'}
        };
        var cls = map[status] || map['pending'];
        btn.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium border ' + cls.bg + ' ' + cls.text + ' ' + cls.border;
        var label = btn.querySelector('.status-label');
        if (label) label.textContent = status.charAt(0).toUpperCase() + status.slice(1);
        btn.dataset.status = status;
    }

    document.querySelectorAll('button[data-dropdown]').forEach(function(btn){
        setStatusButtonStyle(btn, btn.dataset.status || 'pending');
    });

    function togglePaymentDropdown(btn) {
        var id = btn.getAttribute('data-dropdown');
        var dd = document.getElementById(id);
        if (!dd) return;
        document.querySelectorAll('[id^="payment-"]').forEach(function(el){ if(el !== dd) el.classList.add('hidden'); });
        dd.classList.toggle('hidden');
        document.addEventListener('click', function onDoc(e){
            if (!dd.contains(e.target) && e.target !== btn) {
                dd.classList.add('hidden');
                document.removeEventListener('click', onDoc);
            }
        });
    }

    function updatePaymentStatus(url, status, el) {
        var dd = el.parentElement;
        var btn = dd.previousElementSibling;
        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';
        el.disabled = true;
        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
            body: JSON.stringify({ payment_status: status })
        })
        .then(function(r){ return r.json(); })
        .then(function(res){
            if (res && res.success) {
                setStatusButtonStyle(btn, status);
                dd.classList.add('hidden');
            } else {
                alert(res.message || 'Gagal mengupdate status');
            }
        })
        .catch(function(){ alert('Terjadi kesalahan'); })
        .finally(function(){ el.disabled = false; });
    }

    function openPickupModal(id, name, isPickedUp, pickedBy) {
        document.getElementById('pickupModal').classList.remove('hidden');
        document.getElementById('participant_id').value = id;
        document.getElementById('participant_name_display').value = name;
        document.getElementById('pickup_status').value = isPickedUp ? '1' : '0';
        document.getElementById('picked_up_by').value = pickedBy || '';
        
        const form = document.getElementById('pickupForm');
        form.action = `{{ url('/eo/events/' . $event->id . '/participants') }}/${id}/status`;
        
        togglePickedByField();
    }

    function closePickupModal() {
        document.getElementById('pickupModal').classList.add('hidden');
    }

    window.togglePickupQuick = function(id, checkbox, runnerName) {
        const isPickedUp = checkbox.checked ? 1 : 0;
        const url = `{{ url('/eo/events/' . $event->id . '/participants') }}/${id}/status`;
        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        const csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';
        
        checkbox.disabled = true;
        
        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                is_picked_up: isPickedUp,
                picked_up_by: isPickedUp ? runnerName : ''
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            checkbox.disabled = false;
            if (res && res.success) {
                if (typeof window.currentParticipantData !== 'undefined' && window.currentParticipantData && window.currentParticipantData.id == id) {
                    window.currentParticipantData.is_picked_up = isPickedUp;
                    if (isPickedUp) {
                        window.currentParticipantData.picked_up_by = runnerName;
                    }
                    if (typeof updateModalAttendanceBadge === 'function') {
                        updateModalAttendanceBadge(isPickedUp, isPickedUp ? runnerName : '');
                    }
                }
                var p = (typeof window.currentParticipantsPage !== 'undefined') ? window.currentParticipantsPage : 1;
                if (typeof window.fetchParticipants === 'function') {
                    window.fetchParticipants(p);
                }
            } else {
                checkbox.checked = !isPickedUp;
                alert((res && res.message) ? res.message : 'Gagal update status');
            }
        })
        .catch(function(err) {
            console.error('togglePickupQuick error:', err);
            checkbox.disabled = false;
            checkbox.checked = !isPickedUp;
            alert('Terjadi kesalahan network');
        });
    };

        function populateEditForm() {
            
        if (!currentParticipantData) return;
        
        var d = currentParticipantData;
        console.log('Populating edit form with:', d);
        
        setValue('edit_name', d.name);
        setValue('edit_email', d.email);
        setValue('edit_phone', d.phone);
        setValue('edit_id_card', d.id_card);
        setValue('edit_emergency_contact_name', d.emergency_contact_name);
        setValue('edit_emergency_contact_number', d.emergency_contact_number);
        setValue('edit_emergency_contact_relation', d.emergency_contact_relation);
        setValue('edit_gender', d.gender || 'male');
        setValue('edit_pic_name', d.pic_name);
        setValue('edit_pic_phone', d.pic_phone);
        setValue('edit_pic_email', d.pic_email);
        
        // Handle Date Format for Input (YYYY-MM-DD)
        var dob = d.date_of_birth;
        if (dob && dob.length > 10) dob = dob.substring(0, 10);
        setValue('edit_date_of_birth', dob);
        
        setValue('edit_address', d.address);
        setValue('edit_city', d.city);
        setValue('edit_province', d.province);
        setValue('edit_postal_code', d.postal_code);
        setValue('edit_is_picked_up', (d.is_picked_up == 1 || d.is_picked_up === true || d.is_picked_up === '1') ? '1' : '0');
        setValue('edit_picked_up_by', d.picked_up_by || '');
        setValue('edit_payment_status', d.payment_status || 'pending');
        
        // Explicitly set race category and log it
        var catId = d.race_category_id;
        
        console.log('Setting race category to:', catId);
        setValue('edit_race_category_id', catId);
        
        setValue('edit_bib_number', d.bib_number);
        setValue('edit_bib_name', d.bib_name);
        setValue('edit_jersey_size', d.jersey_size);
        setValue('edit_blood_type', d.blood_type);
        setValue('edit_medical_history', d.medical_history);
        setValue('edit_strava_url', d.strava_url);
        setValue('edit_target_time', d.target_time);

        setValue('edit_coupon_id', d.coupon_id);
        setValue('edit_notes', d.notes);
        var addons = Array.isArray(d.addons) ? d.addons : [];
        populateEditAddonsUI(addons);
        
        toggleEditPickedUpByField();
        togglePickedByField();
    }

    window.toggleEditPickedUpByField = function() {
        var select = document.getElementById('edit_is_picked_up');
        var wrapper = document.getElementById('edit_picked_up_by_wrapper');
        if (select && wrapper) {
            if (select.value === '1') {
                wrapper.classList.remove('hidden');
            } else {
                wrapper.classList.add('hidden');
            }
        }
    };

    window.populateEditAddonsUI = function(addons) {
        var list = Array.isArray(addons) ? addons : [];
        var selectedMap = {};
        list.forEach(function(item) {
            if (item && item.name) {
                selectedMap[String(item.name).trim()] = item;
            }
        });

        var checkboxes = document.querySelectorAll('#edit_addons_checklist .edit-addon-checkbox');
        var matchedNames = {};
        checkboxes.forEach(function(cb) {
            var name = String(cb.getAttribute('data-name') || '').trim();
            if (Object.prototype.hasOwnProperty.call(selectedMap, name)) {
                cb.checked = true;
                matchedNames[name] = true;
            } else {
                cb.checked = false;
            }
        });

        var jsonEl = document.getElementById('edit_addons_json');
        if (jsonEl) {
            jsonEl.value = JSON.stringify(list, null, 2);
            jsonEl.classList.add('hidden');
        }
    };

    window.syncEditAddonsJsonFromCheckboxes = function() {
        var jsonEl = document.getElementById('edit_addons_json');
        var checkboxes = document.querySelectorAll('#edit_addons_checklist .edit-addon-checkbox');
        var knownNames = {};
        var result = [];

        checkboxes.forEach(function(cb) {
            var name = String(cb.getAttribute('data-name') || '').trim();
            var price = parseInt(cb.getAttribute('data-price') || '0', 10) || 0;
            knownNames[name] = true;
            if (cb.checked) {
                result.push({ name: name, price: price });
            }
        });

        if (jsonEl && jsonEl.value.trim()) {
            try {
                var existing = JSON.parse(jsonEl.value.trim());
                if (Array.isArray(existing)) {
                    existing.forEach(function(item) {
                        var itemName = item && item.name ? String(item.name).trim() : '';
                        if (itemName && !knownNames[itemName]) {
                            result.push(item);
                        }
                    });
                }
            } catch (e) {}
        }

        if (jsonEl) {
            jsonEl.value = JSON.stringify(result, null, 2);
        }
    };

    window.toggleEditAddonsJson = function() {
        var jsonEl = document.getElementById('edit_addons_json');
        if (!jsonEl) return;
        jsonEl.classList.toggle('hidden');
    };

    window.collectEditAddonsPayload = function() {
        var jsonEl = document.getElementById('edit_addons_json');
        var isJsonVisible = jsonEl && !jsonEl.classList.contains('hidden');
        if (isJsonVisible) {
            var raw = jsonEl.value.trim();
            if (!raw) return [];
            try {
                return JSON.parse(raw);
            } catch (e) {
                return null;
            }
        }
        window.syncEditAddonsJsonFromCheckboxes();
        var syncedRaw = jsonEl ? jsonEl.value.trim() : '[]';
        try {
            return syncedRaw ? JSON.parse(syncedRaw) : [];
        } catch (e) {
            return null;
        }
    };

    window.updateModalPaymentBadge = function(status) {
        status = String(status || 'pending').toLowerCase();
        var badge = document.getElementById('dm_payment_status');
        if (!badge) return;
        badge.className = 'inline-flex items-center px-2.5 py-1 rounded text-xs font-bold border uppercase';
        if (status === 'paid') {
            badge.className += ' bg-green-950 text-green-300 border-green-800';
        } else if (status === 'pending') {
            badge.className += ' bg-amber-950 text-amber-300 border-amber-700/60';
        } else if (status === 'cod') {
            badge.className += ' bg-blue-950 text-blue-300 border-blue-700/60';
        } else {
            badge.className += ' bg-rose-950 text-rose-300 border-rose-700/60';
        }
        badge.textContent = status;
    };

    window.updateModalAttendanceBadge = function(isPickedUp, pickedUpBy) {
        var attendanceBadge = document.getElementById('dm_attendance_badge');
        var pickedText = document.getElementById('dm_picked_up_by_text');
        var isPicked = (isPickedUp == 1 || isPickedUp === true || isPickedUp === '1');
        if (attendanceBadge) {
            if (isPicked) {
                attendanceBadge.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-bold bg-blue-950 text-blue-300 border border-blue-700/60"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>Picked Up</span>';
            } else {
                attendanceBadge.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded text-xs font-medium bg-slate-800 text-slate-400 border border-slate-700">Not Picked Up</span>';
            }
        }
        if (pickedText) {
            if (isPicked && pickedUpBy) {
                pickedText.textContent = 'Diambil oleh: ' + pickedUpBy;
                pickedText.classList.remove('hidden');
            } else {
                pickedText.textContent = '';
                pickedText.classList.add('hidden');
            }
        }
    };

    window.toggleModalPaymentQuickDropdown = function(e) {
        if (e) e.stopPropagation();
        var dd = document.getElementById('dm_payment_dropdown');
        if (dd) dd.classList.toggle('hidden');
    };

    window.quickChangePaymentFromModal = function(newStatus) {
        if (!currentParticipantData) return;
        var dd = document.getElementById('dm_payment_dropdown');
        if (dd) dd.classList.add('hidden');
        
        var trxId = currentParticipantData.transaction_id;
        if (!trxId) {
            alert('ID Transaksi tidak ditemukan');
            return;
        }
        var url = '{{ url("eo/events/" . $event->id . "/transactions") }}/' + trxId + '/payment-status';
        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';

        fetch(url, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
            body: JSON.stringify({ payment_status: newStatus })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res && res.success) {
                currentParticipantData.payment_status = newStatus;
                if (newStatus === 'failed' || newStatus === 'expired') {
                    currentParticipantData.isApproved = 0;
                    currentParticipantData.status = 'cancelled';
                }
                updateModalPaymentBadge(newStatus);
                if (typeof updateDetailApprovalUI === 'function') {
                    updateDetailApprovalUI(currentParticipantData);
                }
                setValue('edit_payment_status', newStatus);
                var p = (typeof window.currentParticipantsPage !== 'undefined') ? window.currentParticipantsPage : 1;
                if (typeof window.fetchParticipants === 'function') {
                    window.fetchParticipants(p);
                }
            } else {
                alert((res && res.message) ? res.message : 'Gagal merubah payment status');
            }
        })
        .catch(function(err) {
            console.error('quickChangePaymentFromModal error:', err);
            alert('Terjadi kesalahan network');
        });
    };

    window.quickTogglePickupFromModal = function() {
        if (!currentParticipantData) return;
        var currentIsPicked = (currentParticipantData.is_picked_up == 1 || currentParticipantData.is_picked_up === true || currentParticipantData.is_picked_up === '1');
        var newIsPicked = currentIsPicked ? 0 : 1;
        var participantId = currentParticipantData.id;
        var runnerName = currentParticipantData.name || '';
        var pickedBy = newIsPicked ? (currentParticipantData.picked_up_by || runnerName) : '';

        if (newIsPicked) {
            var promptVal = prompt('Masukkan nama pengambil race pack:', pickedBy);
            if (promptVal === null) return;
            pickedBy = promptVal.trim() || runnerName;
        }

        var url = `{{ url('/eo/events/' . $event->id . '/participants') }}/${participantId}/status`;
        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                is_picked_up: newIsPicked,
                picked_up_by: pickedBy
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res && res.success) {
                currentParticipantData.is_picked_up = newIsPicked;
                currentParticipantData.picked_up_by = pickedBy;
                updateModalAttendanceBadge(newIsPicked, pickedBy);
                setValue('edit_is_picked_up', newIsPicked ? '1' : '0');
                setValue('edit_picked_up_by', pickedBy);
                toggleEditPickedUpByField();
                var p = (typeof window.currentParticipantsPage !== 'undefined') ? window.currentParticipantsPage : 1;
                if (typeof window.fetchParticipants === 'function') {
                    window.fetchParticipants(p);
                }
            } else {
                alert((res && res.message) ? res.message : 'Gagal update status pengambilan');
            }
        })
        .catch(function(err) {
            console.error('quickTogglePickupFromModal error:', err);
            alert('Terjadi kesalahan network');
        });
    };

    function setValue(id, val) {
        var el = document.getElementById(id);
        if(el) el.value = (val === null || val === undefined) ? '' : val;
    }

    function formatDateId(dob) {
        if (!dob) return '-';
        try {
            var s = String(dob).trim();
            if (/^\d{4}-\d{2}-\d{2}/.test(s)) s = s.substring(0, 10);
            var parts = s.split('-');
            var date;
            if (parts.length === 3 && parts[0].length === 4) {
                date = new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
            } else {
                date = new Date(s);
            }
            if (isNaN(date.getTime())) return String(dob);
            return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }).format(date);
        } catch (e) {
            return String(dob);
        }
    }

    function cancelEdit() {
        toggleEditMode(false);
        if (currentParticipantData) {
            populateEditForm();
        }
    }

    function toggleEditMode(show) {
        var viewModes = document.querySelectorAll('.view-mode');
        var editModes = document.querySelectorAll('.edit-mode');
        
        if (show) {
            populateEditForm(); // Ensure data is loaded
            viewModes.forEach(el => el.classList.add('hidden'));
            editModes.forEach(el => el.classList.remove('hidden'));
            document.getElementById('btn_edit_participant').classList.add('hidden');
        } else {
            viewModes.forEach(el => el.classList.remove('hidden'));
            editModes.forEach(el => el.classList.add('hidden'));
            document.getElementById('btn_edit_participant').classList.remove('hidden');
            document.getElementById('edit_notification').innerHTML = '';
            document.getElementById('edit_notification').classList.add('hidden');
        }
    }

    function saveParticipant() {
        var id = document.getElementById('edit_id').value;
        if (!id) return;

        var notification = document.getElementById('edit_notification');
        notification.classList.add('hidden');
        notification.innerHTML = '';

        // Collect Form Data
        var formData = {
            name: document.getElementById('edit_name').value.trim(),
            bib_name: document.getElementById('edit_bib_name') ? document.getElementById('edit_bib_name').value.trim() : '',
            email: document.getElementById('edit_email').value.trim(),
            phone: document.getElementById('edit_phone').value.trim(),
            id_card: document.getElementById('edit_id_card').value.trim(),
            emergency_contact_name: document.getElementById('edit_emergency_contact_name').value.trim(),
            emergency_contact_number: document.getElementById('edit_emergency_contact_number').value.trim(),
            emergency_contact_relation: document.getElementById('edit_emergency_contact_relation') ? document.getElementById('edit_emergency_contact_relation').value.trim() : '',
            gender: document.getElementById('edit_gender').value,
            date_of_birth: document.getElementById('edit_date_of_birth').value,
            address: document.getElementById('edit_address').value.trim(),
            city: document.getElementById('edit_city').value.trim(),
            province: document.getElementById('edit_province').value.trim(),
            postal_code: document.getElementById('edit_postal_code').value.trim(),
            is_picked_up: document.getElementById('edit_is_picked_up') ? document.getElementById('edit_is_picked_up').value : '0',
            picked_up_by: document.getElementById('edit_picked_up_by') ? document.getElementById('edit_picked_up_by').value.trim() : '',
            payment_status: document.getElementById('edit_payment_status') ? document.getElementById('edit_payment_status').value : '',
            race_category_id: document.getElementById('edit_race_category_id').value,
            bib_number: document.getElementById('edit_bib_number').value.trim(),
            jersey_size: document.getElementById('edit_jersey_size').value.trim(),
            blood_type: document.getElementById('edit_blood_type').value,
            medical_history: document.getElementById('edit_medical_history') ? document.getElementById('edit_medical_history').value.trim() : '',
            strava_url: document.getElementById('edit_strava_url').value.trim(),
            target_time: document.getElementById('edit_target_time').value.trim(),
            coupon_id: document.getElementById('edit_coupon_id').value,
            pic_name: document.getElementById('edit_pic_name').value.trim(),
            pic_phone: document.getElementById('edit_pic_phone').value.trim(),
            pic_email: document.getElementById('edit_pic_email').value.trim(),
            notes: document.getElementById('edit_notes').value.trim()
        };

        // Client-side Validation
        var errors = [];
        if (!formData.name) errors.push('Nama wajib diisi');
        if (!formData.email) errors.push('Email wajib diisi');
        else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.email)) errors.push('Format email tidak valid');
        
        if (!formData.phone) errors.push('Nomor telepon wajib diisi');
        else if (formData.phone.length < 8) errors.push('Nomor telepon minimal 8 digit');
        
        if (!formData.gender) errors.push('Jenis kelamin wajib dipilih');
        if (!formData.race_category_id) errors.push('Kategori lomba wajib dipilih');

        var addonsPayload = collectEditAddonsPayload();
        if (addonsPayload === null) {
            errors.push('Format Addons JSON tidak valid');
        } else if (!Array.isArray(addonsPayload)) {
            errors.push('Addons harus berupa array JSON');
        } else if (addonsPayload.length > 50) {
            errors.push('Addons maksimal 50 item');
        }
        formData.addons = Array.isArray(addonsPayload) ? addonsPayload : [];

        if (errors.length > 0) {
            notification.className = 'px-6 pt-4 text-sm text-red-400 font-bold';
            notification.innerHTML = '<div class="bg-red-900/30 border border-red-500/30 p-3 rounded-lg"><ul class="list-disc list-inside">' + 
                errors.map(e => '<li>' + e + '</li>').join('') + 
                '</ul></div>';
            notification.classList.remove('hidden');
            return;
        }

        var btn = document.querySelector('button[onclick="saveParticipant()"]');
        var originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<svg class="w-4 h-4 animate-spin mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6.366 2.634l-.707.707M20 12h-1m-2.634 6.366l-.707-.707M12 20v-1m-6.366-2.634l.707-.707M4 12H3m2.634-6.366l.707-.707" /></svg> Saving...';

        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';
        var url = '{{ url("eo/events/" . $event->id . "/participants") }}/' + id;

        fetch(url, {
            method: 'PUT',
            headers: { 
                'X-CSRF-TOKEN': csrf, 
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(formData)
        })
        .then(function(r){ return r.json(); })
        .then(function(res){
            if (res.success) {
                // Update Current Data for Cancel/Restore
                if (currentParticipantData) {
                    Object.assign(currentParticipantData, {
                        name: res.data.name,
                        email: res.data.email,
                        phone: res.data.phone,
                        id_card: res.data.id_card,
                        emergency_contact_name: res.data.emergency_contact_name,
                        emergency_contact_number: res.data.emergency_contact_number,
                        gender: res.data.gender,
                        date_of_birth: res.data.date_of_birth,
                        address: res.data.address,
                        city: res.data.city,
                        province: res.data.province,
                        postal_code: res.data.postal_code,
                        race_category_id: res.data.race_category_id,
                        category: res.data.category_name,
                        bib_number: res.data.bib_number,
                        jersey_size: res.data.jersey_size,
                        blood_type: res.data.blood_type,
                        target_time: res.data.target_time,
                        age_group: res.data.age_group,
                        is_picked_up: res.data.is_picked_up,
                        picked_up_by: res.data.picked_up_by,
                        payment_status: res.data.payment_status || (currentParticipantData ? currentParticipantData.payment_status : 'pending'),
                        coupon_id: res.data.coupon_id,
                        coupon_code: res.data.coupon_code,
                        pic_name: res.data.pic_name,
                        pic_phone: res.data.pic_phone,
                        pic_email: res.data.pic_email,
                        addons: res.data.addons,
                        notes: res.data.notes
                    });
                }

                // Update Row instantly in table view
                if (currentParticipantRow) {
                    var oldData = {};
                    try {
                        oldData = JSON.parse(currentParticipantRow.dataset.json || '{}');
                    } catch(e){}
                    var mergedData = Object.assign({}, oldData, currentParticipantData);
                    currentParticipantRow.dataset.json = JSON.stringify(mergedData);

                    var cells = currentParticipantRow.querySelectorAll('td');
                    if (cells && cells.length >= 13) {
                        var genderLabel = mergedData.gender ? (mergedData.gender.charAt(0).toUpperCase() + mergedData.gender.slice(1)) : '-';
                        var regDate = '';
                        if (mergedData.created_at) {
                            try {
                                var parsedDate = new Date(mergedData.created_at);
                                if (!isNaN(parsedDate.getTime())) {
                                    regDate = new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short' }).format(parsedDate);
                                }
                            } catch(e){}
                        }
                        if (!regDate && oldData.created_at) {
                            regDate = oldData.created_at;
                            if (regDate.length > 10) regDate = regDate.substring(0, 10);
                        }
                        cells[1].innerHTML = '<div class="font-medium text-white">'+ mergedData.name +'</div>'+
                            '<div class="text-xs text-slate-500 mb-1">'+ genderLabel +' • Reg: '+ (regDate || '-') +'</div>'+
                            '<div class="text-xs text-slate-400">'+ (mergedData.email || '') +'</div>'+
                            '<div class="text-xs text-slate-400">'+ (mergedData.phone || '') +'</div>';

                        cells[2].textContent = mergedData.id_card || '-';

                        cells[3].innerHTML = '<div class="text-sm text-white">'+ (mergedData.pic_name || '-') +'</div>'+
                            '<div class="text-xs text-slate-400">'+ (mergedData.pic_phone || '-') +'</div>';

                        cells[4].textContent = mergedData.notes || '-';

                        var jerseyBadge = cells[5].querySelector('span');
                        if (jerseyBadge) {
                            jerseyBadge.textContent = mergedData.jersey_size || '-';
                        }

                        var bloodBadge = cells[6].querySelector('span');
                        if (bloodBadge) {
                            bloodBadge.textContent = mergedData.blood_type || '-';
                        }

                        if (typeof renderAddonsCell === 'function') {
                            cells[7].innerHTML = renderAddonsCell(mergedData.addons);
                        }

                        cells[8].innerHTML = '<div class="flex flex-col gap-1">'+
                            '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-700 text-slate-200 w-fit">'+ (mergedData.category || '-') +'</span>'+
                            '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold bg-yellow-900/30 text-yellow-400 border border-yellow-500/30 w-fit">BIB: '+ (mergedData.bib_number || 'N/A') +'</span>'+
                            '</div>';

                        var ageBadge = cells[9].querySelector('span');
                        if (ageBadge) {
                            ageBadge.textContent = mergedData.age_group || '-';
                        }

                        var couponHtml = '-';
                        if (mergedData.coupon_code) {
                            couponHtml = '<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-green-900/30 text-green-400 border border-green-500/30 font-mono">'+ mergedData.coupon_code +'</span>';
                        }
                        cells[10].innerHTML = couponHtml;

                        var pickedBadge = '';
                        if (mergedData.is_picked_up) {
                            pickedBadge = '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-900/30 text-blue-400 border border-blue-500/30"><svg class="w-3 h-3 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>Picked Up</span>';
                        } else {
                            pickedBadge = '<span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-slate-700 text-slate-400 border border-slate-600">Not Picked Up</span>';
                        }
                        cells[12].innerHTML = pickedBadge;
                    }
                }


                // Update View Mode Data
                document.getElementById('dm_name').textContent = res.data.name;
                document.getElementById('dm_email').textContent = res.data.email;
                document.getElementById('dm_phone').textContent = res.data.phone;
                document.getElementById('dm_id_card').textContent = res.data.id_card || '-';
                document.getElementById('dm_emergency_contact_name').textContent = res.data.emergency_contact_name || '-';
                document.getElementById('dm_emergency_contact_number').textContent = res.data.emergency_contact_number || '-';
                var dmRelEl = document.getElementById('dm_emergency_contact_relation');
                if (dmRelEl) dmRelEl.textContent = res.data.emergency_contact_relation || '-';
                document.getElementById('dm_gender').textContent = res.data.gender ? (res.data.gender.charAt(0).toUpperCase() + res.data.gender.slice(1)) : '-';
                document.getElementById('dm_dob').textContent = formatDateId(res.data.date_of_birth);
                document.getElementById('dm_address').textContent = res.data.address || '-';
                document.getElementById('dm_city').textContent = res.data.city || '-';
                document.getElementById('dm_province').textContent = res.data.province || '-';
                document.getElementById('dm_postal_code').textContent = res.data.postal_code || '';
                
                // Race Info Updates
                document.getElementById('dm_category').textContent = res.data.category_name;
                document.getElementById('dm_bib').textContent = res.data.bib_number || '-';
                var dmBibNameEl = document.getElementById('dm_bib_name');
                if (dmBibNameEl) dmBibNameEl.textContent = res.data.bib_name || '-';
                document.getElementById('dm_jersey').textContent = res.data.jersey_size || '-';
                document.getElementById('dm_blood_type').textContent = res.data.blood_type || '-';
                var dmMedEl = document.getElementById('dm_medical_history');
                if (dmMedEl) dmMedEl.textContent = res.data.medical_history || '-';
                document.getElementById('dm_target_time').textContent = res.data.target_time || '-';
                document.getElementById('dm_age_group').textContent = res.data.age_group || '-';

                document.getElementById('dm_pic_name').textContent = res.data.pic_name || '-';
                document.getElementById('dm_pic_phone').textContent = res.data.pic_phone || '-';
                document.getElementById('dm_pic_email').textContent = res.data.pic_email || '-';
                document.getElementById('dm_notes').textContent = res.data.notes || '-';
                
                // Update Attendance Badge
                updateModalAttendanceBadge(res.data.is_picked_up, res.data.picked_up_by);
                
                // Update Payment Status Badge
                if (res.data.payment_status) {
                    updateModalPaymentBadge(res.data.payment_status);
                    if (res.data.payment_status === 'failed' || res.data.payment_status === 'expired') {
                        currentParticipantData.isApproved = 0;
                        currentParticipantData.status = 'cancelled';
                    }
                    if (typeof updateDetailApprovalUI === 'function') {
                        updateDetailApprovalUI(currentParticipantData);
                    }
                }
                
                // Update Coupon View
                var couponEl = document.getElementById('dm_coupon');
                if (res.data.coupon_code) {
                    couponEl.innerHTML = '<span class="text-yellow-400 font-bold">' + res.data.coupon_code + '</span>';
                } else {
                    couponEl.textContent = '-';
                }

                var addonsContainer = document.getElementById('dm_addons');
                if (res.data.addons && res.data.addons.length > 0) {
                    addonsContainer.innerHTML = res.data.addons.map(function(a){
                        var name = (a && (a.name || a['name'])) || '-';
                        var value = (a && (a.value || a['value'] || a.price || a['price'])) || '-';
                        return '<div class="flex justify-between text-sm"><span class="text-slate-400">'+name+'</span><span class="text-white">'+value+'</span></div>';
                    }).join('');
                } else {
                    addonsContainer.innerHTML = '<div class="text-slate-500 text-sm italic">No additional data</div>';
                }

                // Show Success Message
                notification.className = 'px-6 pt-4 text-sm text-green-400 font-bold';
                notification.innerHTML = '<div class="bg-green-900/30 border border-green-500/30 p-3 rounded-lg flex items-center gap-2"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg> ' + res.message + '</div>';
                notification.classList.remove('hidden');

                // Switch back to view mode after delay
                setTimeout(function(){
                    toggleEditMode(false);
                    // Reload table data
                    fetchParticipants();
                }, 1500);

            } else {
                // Show Error Message
                notification.className = 'px-6 pt-4 text-sm text-red-400 font-bold';
                notification.innerHTML = '<div class="bg-red-900/30 border border-red-500/30 p-3 rounded-lg">' + (res.message || 'Gagal menyimpan perubahan') + '</div>';
                notification.classList.remove('hidden');
            }
        })
        .catch(function(err){ 
            console.error(err);
            notification.className = 'px-6 pt-4 text-sm text-red-400 font-bold';
            notification.innerHTML = '<div class="bg-red-900/30 border border-red-500/30 p-3 rounded-lg">Terjadi kesalahan sistem</div>';
            notification.classList.remove('hidden');
        })
        .finally(function(){
            btn.disabled = false;
            btn.innerHTML = originalText;
        });
    }

    function openDetailModalFromRow(tr) {
        var data = JSON.parse(tr.dataset.json);
        currentParticipantData = data; // Store for cancel restore
        currentParticipantRow = tr;
        
        // Reset Edit Mode
        toggleEditMode(false);
        document.getElementById('edit_notification').classList.add('hidden');
        document.getElementById('edit_id').value = data.id;

        // Populate Registration Number & Participant ID
        var regNo = data.public_ref || ('REG-' + (data.transaction_id || data.id));
        var refEl = document.getElementById('dm_public_ref');
        if (refEl) refEl.textContent = regNo;
        var refTrxEl = document.getElementById('dm_public_ref_trx');
        if (refTrxEl) refTrxEl.textContent = regNo;
        var pIdEl = document.getElementById('dm_participant_id');
        if (pIdEl) pIdEl.textContent = '#' + data.id;

        // Populate Personal Info
        document.getElementById('dm_name').textContent = data.name;
        
        // Populate Photo (COD / Biometrics)
        var photoImg = document.getElementById('dm_photo_img');
        var photoEmpty = document.getElementById('dm_photo_empty');
        var photoLink = document.getElementById('dm_photo_link');
        var photoBadge = document.getElementById('dm_photo_badge');
        var photoHelp = document.getElementById('dm_photo_help');
        var photoViewBtn = document.getElementById('dm_photo_view_btn');

        if (photoImg && photoEmpty) {
            if (data.photo) {
                photoImg.src = data.photo;
                photoImg.classList.remove('hidden');
                photoEmpty.classList.add('hidden');
                if (photoLink) {
                    photoLink.href = data.photo;
                    photoLink.classList.remove('hidden');
                }
                if (photoViewBtn) photoViewBtn.classList.remove('hidden');
                if (photoBadge) {
                    photoBadge.textContent = 'Foto Tersedia';
                    photoBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded bg-green-950 text-green-300 border border-green-800';
                }
                if (photoHelp) photoHelp.textContent = 'Foto verifikasi identitas / COD saat registrasi.';
            } else {
                photoImg.src = '';
                photoImg.classList.add('hidden');
                photoEmpty.classList.remove('hidden');
                if (photoLink) {
                    photoLink.href = '#';
                    photoLink.classList.add('hidden');
                }
                if (photoViewBtn) photoViewBtn.classList.add('hidden');
                if (photoBadge) {
                    photoBadge.textContent = 'Tidak Ada Foto';
                    photoBadge.className = 'text-[10px] font-bold px-2 py-0.5 rounded bg-slate-800 text-slate-400 border border-slate-700';
                }
                if (photoHelp) photoHelp.textContent = 'Peserta tidak mengunggah foto wajah / identitas.';
            }
        }
        
        document.getElementById('dm_id_card').textContent = data.id_card || '-';
        
        document.getElementById('dm_gender').textContent = data.gender_label || (data.gender ? (data.gender.charAt(0).toUpperCase() + data.gender.slice(1)) : '-');
        
        document.getElementById('dm_dob').textContent = formatDateId(data.date_of_birth);
        
        document.getElementById('dm_email').textContent = data.email;
        
        document.getElementById('dm_phone').textContent = data.phone;

        document.getElementById('dm_emergency_contact_name').textContent = data.emergency_contact_name || '-';
        document.getElementById('dm_emergency_contact_number').textContent = data.emergency_contact_number || '-';
        var dmRelOpenEl = document.getElementById('dm_emergency_contact_relation');
        if (dmRelOpenEl) dmRelOpenEl.textContent = data.emergency_contact_relation || '-';
        
        document.getElementById('dm_age_group').textContent = data.age_group || '-';
        document.getElementById('dm_notes').textContent = data.notes || '-';

        // Populate Address Info
        document.getElementById('dm_address').textContent = data.address || '-';
        
        document.getElementById('dm_city').textContent = data.city || '-';
        
        document.getElementById('dm_province').textContent = data.province || '-';
        
        document.getElementById('dm_postal_code').textContent = data.postal_code || '';

        // Attendance / Picked Up Status
        updateModalAttendanceBadge(data.is_picked_up, data.picked_up_by);

        // Populate Race Info
        document.getElementById('dm_category').textContent = data.category;
        
        document.getElementById('dm_bib').textContent = data.bib_number || '-';
        var dmBibNameOpenEl = document.getElementById('dm_bib_name');
        if (dmBibNameOpenEl) dmBibNameOpenEl.textContent = data.bib_name || '-';
        
        document.getElementById('dm_jersey').textContent = data.jersey_size || '-';
        document.getElementById('dm_blood_type').textContent = data.blood_type || '-';
        var dmMedOpenEl = document.getElementById('dm_medical_history');
        if (dmMedOpenEl) dmMedOpenEl.textContent = data.medical_history || '-';
        document.getElementById('dm_target_time').textContent = data.target_time || '-';
        
        var stravaEl = document.getElementById('dm_strava_url');
        if (stravaEl) {
            if (data.strava_url) {
                stravaEl.innerHTML = '<a href="' + data.strava_url + '" target="_blank" rel="noopener noreferrer" class="text-orange-400 hover:text-orange-300 underline break-all flex items-center gap-1.5 font-medium"><i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> ' + data.strava_url + '</a>';
            } else {
                stravaEl.textContent = '-';
            }
        }
        
        // Populate Inputs (Initial)
        populateEditForm();
        
        // Populate PIC Info
        document.getElementById('dm_pic_name').textContent = data.pic_name;
        document.getElementById('dm_pic_phone').textContent = data.pic_phone;
        document.getElementById('dm_pic_email').textContent = data.pic_email;

        // Populate Transaction Info
        document.getElementById('dm_trx_date').textContent = data.transaction_date;
        document.getElementById('dm_payment_method').textContent = data.payment_method;
        
        // Manual Transfer Unique Code & Total Amount
        var manualBox = document.getElementById('dm_manual_transfer_info');
        var uniqueCodeEl = document.getElementById('dm_unique_code');
        var finalAmountEl = document.getElementById('dm_final_amount');
        if (manualBox && uniqueCodeEl && finalAmountEl) {
            if (data.payment_method === 'manual_transfer' || data.unique_code) {
                uniqueCodeEl.textContent = data.unique_code ? ('+' + data.unique_code) : '-';
                finalAmountEl.textContent = data.final_amount ? ('Rp ' + Number(data.final_amount).toLocaleString('id-ID')) : '-';
                manualBox.classList.remove('hidden');
            } else {
                manualBox.classList.add('hidden');
            }
        }

        // Bukti Transfer Section
        var proofSection = document.getElementById('dm_proof_section');
        var proofImg = document.getElementById('dm_proof_img');
        var proofTime = document.getElementById('dm_proof_uploaded_at');
        var proofNotes = document.getElementById('dm_proof_notes');
        if (proofSection && proofImg) {
            if (data.payment_proof) {
                proofImg.src = data.payment_proof;
                if (proofTime) proofTime.textContent = data.payment_proof_uploaded_at ? ('Diunggah: ' + data.payment_proof_uploaded_at) : '';
                if (proofNotes) proofNotes.textContent = data.proof_notes ? ('Catatan: ' + data.proof_notes) : 'Tidak ada catatan tambahan.';
                proofSection.classList.remove('hidden');
            } else {
                proofImg.src = '';
                proofSection.classList.add('hidden');
            }
        }

        var couponEl = document.getElementById('dm_coupon');
        if (data.coupon_code) {
            couponEl.innerHTML = '<span class="text-yellow-400 font-bold">' + data.coupon_code + '</span>';
        } else {
            couponEl.textContent = '-';
        }
        couponEl.parentElement.classList.remove('hidden');
        
        // Payment Status Badge
        updateModalPaymentBadge(data.payment_status);
        var ddPayment = document.getElementById('dm_payment_dropdown');
        if (ddPayment) ddPayment.classList.add('hidden');

        // Populate Addons
        var addonsContainer = document.getElementById('dm_addons');
        if (data.addons && data.addons.length > 0) {
            addonsContainer.innerHTML = data.addons.map(function(a){
                return '<div class="flex justify-between text-sm"><span class="text-slate-400">'+a.name+'</span><span class="text-white">'+(a.value||'-')+'</span></div>';
            }).join('');
        } else {
            addonsContainer.innerHTML = '<div class="text-slate-500 text-sm italic">No additional data</div>';
        }

        // Update Approval UI in Detail Modal
        updateDetailApprovalUI(data);

        // Set participant ID for resend email button
        var btnResend = document.getElementById('btn_resend_email');
        if(btnResend) {
            btnResend.dataset.participantId = data.id;
            btnResend.disabled = false;
            btnResend.innerHTML = '<svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg> Resend Email';
        }

        // Set participant ID for create user button
        var btnCreateUser = document.getElementById('btn_create_user');
        if(btnCreateUser) {
            btnCreateUser.dataset.participantId = data.id;
            btnCreateUser.disabled = false;
        }

        document.getElementById('detailModal').classList.remove('hidden');
    }

    function closeDetailModal() {
        document.getElementById('detailModal').classList.add('hidden');
    }

    function togglePickedByField() {
        const status = document.getElementById('pickup_status').value;
        const container = document.getElementById('picked_by_container');
        const input = document.getElementById('picked_up_by');
        
        if (status === '1') {
            container.classList.remove('hidden');
            input.required = true;
        } else {
            container.classList.add('hidden');
            input.required = false;
        }
    }

    document.getElementById('pickup_status').addEventListener('change', togglePickedByField);

    function deleteParticipant(id) {
        if (!confirm('Apakah anda yakin ingin menghapus peserta ini?')) return;
        
        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';
        var url = '{{ url('eo/events/' . $event->id . '/participants') }}/' + id;
        
        fetch(url, {
            method: 'DELETE',
            headers: { 
                'X-CSRF-TOKEN': csrf, 
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            }
        })
        .then(function(r){ return r.json(); })
        .then(function(res){
            if (res.success) {
                alert(res.message);
                var btn = document.querySelector('#filtersForm button[type="submit"]');
                if(btn) btn.click();
                else window.location.reload();
            } else {
                alert(res.message || 'Gagal menghapus peserta');
            }
        })
        .catch(function(){ alert('Terjadi kesalahan saat menghapus'); });
    }

    function clearParticipants(btn, includePaid) {
        includePaid = !!includePaid;

        let typed;
        if (!includePaid) {
            if (!confirm('Hapus semua peserta non-paid untuk event ini? Peserta dengan transaksi paid tidak akan dihapus.')) return;
        } else {
            if (!confirm('INI SANGAT BERBAHAYA. Ini akan menghapus peserta termasuk yang paid. Lanjut?')) return;
            typed = prompt('Ketik DELETE_ALL untuk konfirmasi menghapus peserta termasuk paid:');
            if (!typed) return;
        }

        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';
        var url = '{{ route('eo.events.participants.clear', $event, false) }}' + (includePaid ? '?include_paid=1' : '');
        var original = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6.366 2.634l-.707.707M20 12h-1m-2.634 6.366l-.707-.707M12 20v-1m-6.366-2.634l.707-.707M4 12H3m2.634-6.366l.707-.707" /></svg> Clearing...';
        }

        fetch(url, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json',
                'Content-Type': 'application/json'
            },
            body: includePaid ? JSON.stringify({ confirm: typed }) : undefined
        })
        .then(function(r){ return r.json(); })
        .then(function(res){
            if (res.success) {
                alert(res.message);
                var submitBtn = document.querySelector('#filtersForm button[type="submit"]');
                if (submitBtn) submitBtn.click();
                else window.location.reload();
            } else {
                alert(res.message || 'Gagal menghapus peserta');
            }
        })
        .catch(function(){ alert('Terjadi kesalahan saat menghapus'); })
        .finally(function(){
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = original;
            }
        });
    }

    function openImportCsvModal() {
        var modal = document.getElementById('importCsvModal');
        if (modal) modal.classList.remove('hidden');
        var resultEl = document.getElementById('importCsvResult');
        if (resultEl) {
            resultEl.classList.add('hidden');
            resultEl.innerHTML = '';
        }
    }

    function closeImportCsvModal() {
        var modal = document.getElementById('importCsvModal');
        if (modal) modal.classList.add('hidden');
    }

    function openParticipantsActionsModal() {
        var modal = document.getElementById('participantsActionsModal');
        if (modal) modal.classList.remove('hidden');
    }

    function closeParticipantsActionsModal() {
        var modal = document.getElementById('participantsActionsModal');
        if (modal) modal.classList.add('hidden');
    }

    window.openImportCsvModal = openImportCsvModal;
    window.closeImportCsvModal = closeImportCsvModal;
    window.openParticipantsActionsModal = openParticipantsActionsModal;
    window.closeParticipantsActionsModal = closeParticipantsActionsModal;

    (function () {
        var form = document.getElementById('importCsvForm');
        if (!form) return;

        form.addEventListener('submit', function (e) {
            e.preventDefault();

            var fileInput = document.getElementById('importCsvFile');
            var btn = document.getElementById('btnImportCsvSubmit');
            var resultEl = document.getElementById('importCsvResult');
            var tokenMeta = document.querySelector('meta[name="csrf-token"]');
            var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';

            var file = fileInput && fileInput.files ? fileInput.files[0] : null;
            if (!file) {
                alert('Pilih file CSV terlebih dahulu.');
                return;
            }

            var original = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<svg class="w-4 h-4 animate-spin mr-2 inline-block" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Memproses...';
            }

            var fd = new FormData();
            fd.append('file', file);
            fd.append('dry_run', document.getElementById('importDryRun') && document.getElementById('importDryRun').checked ? '1' : '0');
            fd.append('send_email_if_paid', document.getElementById('importSendPaidEmail') && document.getElementById('importSendPaidEmail').checked ? '1' : '0');
            fd.append('use_queue', document.getElementById('importUseQueue') && document.getElementById('importUseQueue').checked ? '1' : '0');

            fetch('{{ route('eo.events.participants.import-csv', $event, false) }}', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json'
                },
                body: fd
            })
            .then(function (r) {
                return r.json().catch(function () {
                    return { success: false, message: 'Gagal mengurai respons server.' };
                }).then(function (data) {
                    data.__status = r.status;
                    return data;
                });
            })
            .then(function (data) {
                if (!resultEl) return;
                resultEl.classList.remove('hidden');

                var summary = data.summary || {};
                var lines = [];
                lines.push('<div class="font-bold text-white mb-2">Hasil Import</div>');
                lines.push('<div class="text-xs text-slate-300 space-y-1">');
                lines.push('<div>Rows: <span class="font-bold">'+(typeof summary.rows !== 'undefined' ? summary.rows : '-')+'</span></div>');
                lines.push('<div>Groups: <span class="font-bold">'+(typeof summary.groups !== 'undefined' ? summary.groups : '-')+'</span></div>');
                lines.push('<div>Created Transactions: <span class="font-bold">'+(typeof summary.created_transactions !== 'undefined' ? summary.created_transactions : 0)+'</span></div>');
                lines.push('<div>Created Participants: <span class="font-bold">'+(typeof summary.created_participants !== 'undefined' ? summary.created_participants : 0)+'</span></div>');
                lines.push('<div>Emailed Paid: <span class="font-bold">'+(typeof summary.emailed_paid !== 'undefined' ? summary.emailed_paid : 0)+'</span></div>');
                lines.push('<div>Skipped Existing: <span class="font-bold">'+(typeof summary.skipped_existing !== 'undefined' ? summary.skipped_existing : 0)+'</span></div>');
                lines.push('<div>Errors: <span class="font-bold text-red-300">'+(typeof summary.errors !== 'undefined' ? summary.errors : 0)+'</span></div>');
                lines.push('</div>');

                if (Array.isArray(data.errors) && data.errors.length) {
                    lines.push('<div class="mt-3 text-xs text-red-200 font-bold">Contoh Error (maks 10):</div>');
                    lines.push('<ul class="mt-2 text-xs text-red-200 list-disc pl-5 space-y-1">');
                    data.errors.slice(0, 10).forEach(function (er) {
                        var row = (er && typeof er.row !== 'undefined') ? er.row : '-';
                        var msg = (er && typeof er.message !== 'undefined') ? er.message : 'Error';
                        lines.push('<li>Row '+row+': '+msg+'</li>');
                    });
                    lines.push('</ul>');
                }

                resultEl.innerHTML = lines.join('');

                if (data.success && !data.dry_run) {
                    var submitBtn = document.querySelector('#filtersForm button[type="submit"]');
                    if (submitBtn) submitBtn.click();
                }

                if (!data.success && data.__status === 422 && !data.errors) {
                    alert(data.message || 'Import gagal.');
                }
            })
            .catch(function () {
                alert('Terjadi kesalahan saat import CSV.');
            })
            .finally(function () {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = original;
                }
            });
        });
    })();

    window.openAddParticipantModal = function () {
        var modal = document.getElementById('addParticipantModal');
        if (modal) modal.classList.remove('hidden');
    }

    window.closeAddParticipantModal = function () {
        var modal = document.getElementById('addParticipantModal');
        if (modal) modal.classList.add('hidden');
    }

    window.copyReportLink = function () {
        var input = document.getElementById('eoReportLink');
        var link = input ? input.value : '';
        if (!link) {
            alert('Report link tidak tersedia');
            return;
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(link)
                .then(function () { alert('Report link berhasil dicopy'); })
                .catch(function () { fallbackCopy(link); });
            return;
        }

        fallbackCopy(link);
    }

    window.regenerateReportLink = async function (btn) {
        if (!confirm('Generate ulang Report Link? Link report yang lama akan langsung tidak berlaku.')) {
            return;
        }

        var originalHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Generating...';
        }

        try {
            var res = await fetch('{{ route("eo.events.report-link.regenerate", $event) }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                }
            });
            var data = await res.json();
            if (!res.ok || !data.success || !data.report_link) {
                throw new Error(data.message || 'Gagal generate ulang report link');
            }

            var input = document.getElementById('eoReportLink');
            if (input) {
                input.value = data.report_link;
            }

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(data.report_link).catch(function () {});
            }

            alert(data.message + '\nLink baru sudah disalin ke clipboard.');
        } catch (err) {
            alert(err.message || 'Terjadi kesalahan saat generate ulang report link');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        }
    }

    window.copyPublicRef = function () {
        var ref = (currentParticipantData && currentParticipantData.public_ref)
            ? currentParticipantData.public_ref
            : (document.getElementById('dm_public_ref') ? document.getElementById('dm_public_ref').textContent : '');
        if (!ref || ref === '-') return;

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(ref)
                .then(function () { alert('No. Registrasi berhasil disalin: ' + ref); })
                .catch(function () { fallbackCopy(ref); });
            return;
        }
        fallbackCopy(ref);
    }

    // ========================================================
    // E-Ticket Preview, Canvas Generator, Print & Download
    // ========================================================
    var EVENT_ETICKET_META = {
        name: {!! json_encode($event->name) !!},
        date: {!! json_encode($event->start_at ? $event->start_at->format('d F Y, H:i') : ($event->date_description ?? 'TBA')) !!},
        location: {!! json_encode($event->location_name ?? 'Indonesia') !!},
        template: {!! json_encode($event->template ?: 'modern-dark') !!},
        themeColor: {!! json_encode($event->theme_color ?: '#eab308') !!},
        logo: {!! json_encode($event->logo_image ? asset('storage/' . $event->logo_image) : '') !!}
    };

    var eticketQrCache = {};
    var currentEticketParticipant = null;

    window.openEticketModalFromDetail = function () {
        if (!currentParticipantData) {
            alert('Data peserta tidak tersedia.');
            return;
        }
        window.openEticketModal(currentParticipantData);
    };

    window.openEticketModal = function (p) {
        if (!p) return;
        currentEticketParticipant = p;

        var modal = document.getElementById('participantEticketModal');
        var canvas = document.getElementById('participantEticketCanvas');
        var badge = document.getElementById('eticketTemplateBadge');
        var subtitle = document.getElementById('eticketSubtitle');

        if (badge) {
            badge.textContent = (EVENT_ETICKET_META.template || 'modern-dark').toUpperCase();
        }
        if (subtitle) {
            var bibStr = p.bib_number ? ('BIB: ' + p.bib_number) : 'BIB: BELUM DI-ASSIGN';
            subtitle.textContent = p.name + ' • ' + (p.category || '-') + ' • ' + bibStr;
        }

        if (modal) {
            modal.classList.remove('hidden');
        }

        if (canvas) {
            window.drawEticketOnCanvas(canvas, p);
        }
    };

    window.closeEticketModal = function () {
        var modal = document.getElementById('participantEticketModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    };

    window.drawEticketOnCanvas = function (canvas, p) {
        if (!canvas) return;
        var ctx = canvas.getContext('2d');
        if (!ctx) return;

        var w = canvas.width || 900;
        var h = canvas.height || 450;
        ctx.clearRect(0, 0, w, h);

        var tpl = String(EVENT_ETICKET_META.template || 'modern-dark').toLowerCase();
        var isLight = ['light-clean', 'beach-theme', 'simple-minimal', 'quick-light'].indexOf(tpl) !== -1;
        var isGolden = (tpl === 'golden-run');
        var isBeach = (tpl === 'beach-theme');
        var isPaolo = (tpl === 'paolo-fest' || tpl === 'paolo-fest-dark');
        var themeColor = EVENT_ETICKET_META.themeColor || '#eab308';

        var cfg = {};
        if (isGolden) {
            cfg = {
                bg: '#0d0f14',
                topBar: '#f59e0b',
                border: '#78350f',
                divider: '#b45309',
                cardBg: '#171922',
                cardBorder: '#92400e',
                text: '#ffffff',
                subtext: '#d97706',
                accent: '#fbbf24',
                bibBg: '#f59e0b',
                bibText: '#000000',
                statusText: '#4ade80'
            };
        } else if (isBeach) {
            cfg = {
                bg: '#ffffff',
                topBar: '#0284c7',
                border: '#bae6fd',
                divider: '#38bdf8',
                cardBg: '#f0f9ff',
                cardBorder: '#e0f2fe',
                text: '#0f172a',
                subtext: '#0284c7',
                accent: '#0369a1',
                bibBg: '#0284c7',
                bibText: '#ffffff',
                statusText: '#059669'
            };
        } else if (isLight) {
            var primary = (themeColor && themeColor !== '#eab308') ? themeColor : '#2563eb';
            cfg = {
                bg: '#ffffff',
                topBar: primary,
                border: '#cbd5e1',
                divider: '#94a3b8',
                cardBg: '#f8fafc',
                cardBorder: '#e2e8f0',
                text: '#0f172a',
                subtext: '#64748b',
                accent: primary,
                bibBg: '#0f172a',
                bibText: '#ffffff',
                statusText: '#059669'
            };
        } else if (isPaolo) {
            cfg = {
                bg: '#090d14',
                topBar: '#facc15',
                border: '#1e293b',
                divider: '#334155',
                cardBg: '#111723',
                cardBorder: '#1e293b',
                text: '#ffffff',
                subtext: '#94a3b8',
                accent: '#facc15',
                bibBg: '#facc15',
                bibText: '#000000',
                statusText: '#4ade80'
            };
        } else {
            var accent = themeColor || '#eab308';
            cfg = {
                bg: '#080a0f',
                topBar: accent,
                border: '#1e293b',
                divider: '#334155',
                cardBg: '#101520',
                cardBorder: '#1e293b',
                text: '#ffffff',
                subtext: '#94a3b8',
                accent: accent,
                bibBg: accent,
                bibText: '#000000',
                statusText: '#4ade80'
            };
        }

        // Base canvas & header bar
        ctx.fillStyle = cfg.bg;
        ctx.fillRect(0, 0, w, h);
        ctx.fillStyle = cfg.topBar;
        ctx.fillRect(0, 0, w, 20);

        // Outer border
        ctx.strokeStyle = cfg.border;
        ctx.lineWidth = 2;
        ctx.strokeRect(1, 1, w - 2, h - 2);

        // Perforated Dotted Separator Line
        var cutX = 555;
        ctx.strokeStyle = cfg.divider;
        ctx.setLineDash([8, 6]);
        ctx.beginPath();
        ctx.moveTo(cutX, 32);
        ctx.lineTo(cutX, h - 32);
        ctx.stroke();
        ctx.setLineDash([]);

        function drawFitted(text, x, y, maxWidth, font, color) {
            ctx.font = font;
            ctx.fillStyle = color;
            var s = String(text || '-');
            if (ctx.measureText(s).width <= maxWidth) {
                ctx.fillText(s, x, y);
                return;
            }
            var ell = '...';
            var i = s.length;
            while (i > 0 && ctx.measureText(s.substring(0, i) + ell).width > maxWidth) {
                i--;
            }
            ctx.fillText(s.substring(0, i) + ell, x, y);
        }

        function drawRounded(x, y, width, height, radius, fillColor, strokeColor) {
            ctx.beginPath();
            if (ctx.roundRect) {
                ctx.roundRect(x, y, width, height, radius);
            } else {
                ctx.rect(x, y, width, height);
            }
            if (fillColor) {
                ctx.fillStyle = fillColor;
                ctx.fill();
            }
            if (strokeColor) {
                ctx.strokeStyle = strokeColor;
                ctx.lineWidth = 1;
                ctx.stroke();
            }
        }

        // LEFT SECTION
        var leftX = 35;
        var leftWidth = cutX - leftX - 25; // ~495px

        ctx.fillStyle = cfg.accent;
        ctx.font = '800 11px sans-serif';
        ctx.fillText('OFFICIAL PARTICIPANT E-TICKET', leftX, 54);

        drawFitted(EVENT_ETICKET_META.name.toUpperCase(), leftX, 86, leftWidth, '800 24px "Inter Tight", "Sora", sans-serif', cfg.text);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '600 10px sans-serif';
        ctx.fillText('WAKTU & TANGGAL PELAKSANAAN', leftX, 122);
        drawFitted(EVENT_ETICKET_META.date, leftX, 142, leftWidth, '700 14px sans-serif', cfg.text);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '600 10px sans-serif';
        ctx.fillText('LOKASI VENUE', leftX, 172);
        drawFitted(EVENT_ETICKET_META.location, leftX, 192, leftWidth, '700 14px sans-serif', cfg.text);

        // Participant Box
        var boxY = 214;
        var boxH = 170;
        drawRounded(leftX, boxY, leftWidth, boxH, 8, cfg.cardBg, cfg.cardBorder);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '600 10px sans-serif';
        ctx.fillText('NAMA PESERTA', leftX + 18, boxY + 28);
        drawFitted(p.name, leftX + 18, boxY + 54, leftWidth - 36, '800 20px "Inter Tight", sans-serif', cfg.text);

        var col1X = leftX + 18;
        var col2X = leftX + Math.floor(leftWidth * 0.55);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '600 10px sans-serif';
        ctx.fillText('KATEGORI LOMBA', col1X, boxY + 92);
        drawFitted(p.category || '-', col1X, boxY + 116, leftWidth * 0.5 - 20, '800 16px sans-serif', cfg.accent);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '600 10px sans-serif';
        ctx.fillText('UKURAN JERSEY', col2X, boxY + 92);
        drawFitted(p.jersey_size || '-', col2X, boxY + 116, leftWidth * 0.4 - 20, '800 16px sans-serif', cfg.text);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '600 10px sans-serif';
        ctx.fillText('NO. REGISTRASI:', col1X, boxY + 150);
        drawFitted(p.public_ref || ('REG-' + p.id), col1X + 105, boxY + 150, leftWidth * 0.45, '700 13px "JetBrains Mono", monospace', cfg.text);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '500 11px sans-serif';
        ctx.fillText('Harap bawa e-ticket ini (cetak / smartphone) saat pengambilan Race Pack.', leftX, 422);

        // RIGHT SECTION (Stub)
        var stubX = cutX + 24; // ~579px
        var stubW = w - stubX - 26; // ~295px
        var stubCenterX = stubX + (stubW / 2);

        var statusLabel = (p.payment_status === 'paid' || p.payment_status === 'settlement' || p.isApproved) ? 'CONFIRMED' : String(p.payment_status || 'PENDING').toUpperCase();
        ctx.fillStyle = cfg.statusText;
        ctx.font = '800 15px sans-serif';
        ctx.textAlign = 'left';
        ctx.fillText('• ' + statusLabel, stubX, 54);

        // BIB NUMBER HIGHLIGHT BADGE (Auto-fitted font to prevent cutoff)
        var bibBoxY = 66;
        var bibBoxH = 60;
        drawRounded(stubX, bibBoxY, stubW, bibBoxH, 6, cfg.bibBg, null);

        ctx.fillStyle = cfg.bibText;
        ctx.font = '700 9px sans-serif';
        ctx.fillText('NOMOR BIB (RACE PACK)', stubX + 14, bibBoxY + 18);

        var bibValue = p.bib_number ? String(p.bib_number).trim() : '';
        if (bibValue) {
            ctx.fillStyle = cfg.bibText;
            var maxBibWidth = stubW - 28;
            var bibFontSize = 24;
            ctx.font = '900 ' + bibFontSize + 'px "JetBrains Mono", monospace';
            while (bibFontSize > 10 && ctx.measureText(bibValue).width > maxBibWidth) {
                bibFontSize--;
                ctx.font = '900 ' + bibFontSize + 'px "JetBrains Mono", monospace';
            }
            ctx.fillText(bibValue, stubX + 14, bibBoxY + 47);
        } else {
            ctx.fillStyle = cfg.bibText;
            ctx.font = '800 13px sans-serif';
            ctx.fillText('BELUM DI-ASSIGN (TBD)', stubX + 14, bibBoxY + 45);
        }

        // QR Code Card Container
        var qrCardY = 138;
        var qrCardH = 245;
        drawRounded(stubX, qrCardY, stubW, qrCardH, 8, '#ffffff', '#e2e8f0');

        var qrSize = 138;
        var qrX = stubX + Math.floor((stubW - qrSize) / 2);
        var qrY = qrCardY + 14;

        // Exact same QR format as email: TICKET-{participant_id}-{transaction_id}
        var qrPayload = (p.id && p.transaction_id) 
            ? `TICKET-${p.id}-${p.transaction_id}` 
            : (p.id ? `TICKET-${p.id}-0` : `TICKET-${p.public_ref || '0'}`);
        var qrDrawn = false;

        if (typeof QRCode !== 'undefined') {
            try {
                var qrHolder = document.createElement('div');
                new QRCode(qrHolder, {
                    text: qrPayload,
                    width: qrSize,
                    height: qrSize,
                    correctLevel: QRCode.CorrectLevel.M
                });
                var qrCanvasEl = qrHolder.querySelector('canvas');
                if (qrCanvasEl) {
                    ctx.drawImage(qrCanvasEl, qrX, qrY, qrSize, qrSize);
                    qrDrawn = true;
                }
            } catch (err) {
                console.warn('Local QRCode generator error:', err);
            }
        }

        if (!qrDrawn) {
            var qrUrl = `https://api.qrserver.com/v1/create-qr-code/?size=180x180&margin=3&data=${encodeURIComponent(qrPayload)}`;
            if (eticketQrCache[qrUrl] && eticketQrCache[qrUrl].complete) {
                try {
                    ctx.drawImage(eticketQrCache[qrUrl], qrX, qrY, qrSize, qrSize);
                } catch(e) {}
            } else {
                ctx.fillStyle = '#94a3b8';
                ctx.font = '600 11px sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('MEMUAT QR CODE...', stubCenterX, qrY + 70);
                ctx.textAlign = 'left';

                var qrImg = new Image();
                qrImg.crossOrigin = 'anonymous';
                qrImg.onload = function () {
                    eticketQrCache[qrUrl] = qrImg;
                    if (currentEticketParticipant && currentEticketParticipant.id === p.id) {
                        window.drawEticketOnCanvas(canvas, p);
                    }
                };
                qrImg.onerror = function () {
                    ctx.fillStyle = '#64748b';
                    ctx.font = '700 10px monospace';
                    ctx.textAlign = 'center';
                    ctx.fillText('QR OFFLINE', stubCenterX, qrY + 70);
                    ctx.textAlign = 'left';
                };
                qrImg.src = qrUrl;
            }
        }

        ctx.fillStyle = '#0f172a';
        ctx.font = '700 11px "JetBrains Mono", monospace';
        ctx.textAlign = 'center';
        ctx.fillText(qrPayload, stubCenterX, qrY + qrSize + 22);

        ctx.fillStyle = '#64748b';
        ctx.font = '700 9px sans-serif';
        ctx.fillText('SCAN DI RACE PACK COLLECTION', stubCenterX, qrY + qrSize + 39);

        ctx.fillStyle = '#94a3b8';
        ctx.font = '600 9px "JetBrains Mono", monospace';
        ctx.fillText('ID: #' + p.id + ' • ' + (p.public_ref || '-'), stubCenterX, qrY + qrSize + 57);

        ctx.fillStyle = cfg.subtext;
        ctx.font = '700 10px sans-serif';
        ctx.fillText('TICKET STUB • RUANGLARI', stubCenterX, 422);
        ctx.textAlign = 'left';
    };

    window.printEticketCanvas = function () {
        var canvas = document.getElementById('participantEticketCanvas');
        if (!canvas) return;
        var p = currentEticketParticipant || currentParticipantData || {};
        var pName = (p.name || 'Peserta').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        var pBib = p.bib_number ? ('BIB: ' + p.bib_number) : '';
        var dataUrl = canvas.toDataURL('image/png');

        var printHtml = `
            <!DOCTYPE html>
            <html>
            <head>
                <meta charset="utf-8">
                <title>E-Ticket - ${pName} ${pBib}</title>
                <style>
                    @page { size: landscape; margin: 10mm; }
                    body {
                        margin: 0;
                        padding: 20px;
                        font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
                        display: flex;
                        flex-direction: column;
                        align-items: center;
                        justify-content: center;
                        background: #ffffff;
                    }
                    .ticket-img {
                        max-width: 100%;
                        width: 820px;
                        height: auto;
                        border: 1px solid #cbd5e1;
                        border-radius: 8px;
                        box-shadow: 0 4px 12px rgba(0,0,0,0.08);
                    }
                    .footer-note {
                        margin-top: 14px;
                        font-size: 11px;
                        color: #64748b;
                        text-align: center;
                    }
                </style>
            </head>
            <body>
                <img src="${dataUrl}" class="ticket-img" alt="E-Ticket" />
                <div class="footer-note">E-Ticket Resmi • Harap dibawa saat pengambilan Race Pack / Tiket</div>
            </body>
            </html>
        `;

        var printWin = window.open('', '_blank');
        if (printWin) {
            printWin.document.write(printHtml);
            printWin.document.write('<script>window.onload = function() { window.print(); window.onafterprint = function() { window.close(); }; };<\/script>');
            printWin.document.close();
        } else {
            var iframe = document.getElementById('eticketPrintIframe');
            if (!iframe) {
                iframe = document.createElement('iframe');
                iframe.id = 'eticketPrintIframe';
                iframe.style.position = 'fixed';
                iframe.style.right = '0';
                iframe.style.bottom = '0';
                iframe.style.width = '0';
                iframe.style.height = '0';
                iframe.style.border = '0';
                document.body.appendChild(iframe);
            }
            var doc = iframe.contentWindow.document;
            doc.open();
            doc.write(printHtml);
            doc.close();
            setTimeout(function() {
                iframe.contentWindow.focus();
                iframe.contentWindow.print();
            }, 300);
        }
    };

    window.downloadEticketCanvas = function () {
        var canvas = document.getElementById('participantEticketCanvas');
        if (!canvas) return;
        var p = currentEticketParticipant || currentParticipantData || {};
        var nameSlug = String(p.name || 'peserta').toLowerCase().replace(/[^a-z0-9]/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
        var bibSlug = String(p.bib_number || 'nobib').replace(/[^a-zA-Z0-9]/g, '');
        var filename = `eticket-${bibSlug}-${nameSlug}.png`;

        var link = document.createElement('a');
        link.download = filename;
        link.href = canvas.toDataURL('image/png');
        link.click();
    };

    window.openEticketModalById = function (id) {
        var rows = document.querySelectorAll('#participantsTableBody tr[data-json]');
        for (var i = 0; i < rows.length; i++) {
            try {
                var p = JSON.parse(rows[i].getAttribute('data-json'));
                if (p && String(p.id) === String(id)) {
                    window.openEticketModal(p);
                    return;
                }
            } catch(e) {}
        }
    };

    window.sendPendingReminder = function(e, transactionId) {
        e.preventDefault();
        e.stopPropagation();

        if (!confirm('Kirim reminder pembayaran ke peserta ini via Email & WhatsApp?')) {
            return;
        }

        var btn = e.currentTarget;
        var originalContent = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

        var remindUrlTemplate = {!! json_encode(route('eo.events.transactions.remind-pending', [$event, 'transaction' => '__ID__'], false)) !!};
        var url = remindUrlTemplate.replace('__ID__', transactionId);

        fetch(url, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json().catch(function () {
            return { success: false, message: 'Gagal mengurai respons server.' };
        }))
        .then(data => {
            if (data.success) {
                alert(data.message);
            } else {
                alert('Gagal mengirim reminder: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat mengirim reminder.');
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = originalContent;
        });
    }

    function fallbackCopy(text) {
        var temp = document.createElement('input');
        temp.value = text;
        document.body.appendChild(temp);
        temp.select();
        temp.setSelectionRange(0, 99999);
        try {
            document.execCommand('copy');
            alert('Report link berhasil dicopy');
        } catch (e) {
            alert('Gagal copy. Link: ' + text);
        }
        document.body.removeChild(temp);
    }

    window.sendBulkPendingReminder = function(btn) {
        if (!confirm('Kirim reminder untuk SEMUA peserta dengan pembayaran pending > 1 hari?\n\nSistem hanya akan mengirim ke peserta yang belum menerima reminder dalam 24 jam terakhir.')) {
            return;
        }

        var originalContent = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

        fetch(`{{ route('eo.events.remind-pending.bulk', $event, false) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                window.location.reload();
            } else {
                alert('Gagal mengirim bulk reminder: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Terjadi kesalahan saat mengirim bulk reminder.');
        })
        .finally(() => {
            btn.disabled = false;
            btn.innerHTML = originalContent;
        });
    }

    if ({{ $errors->any() ? 'true' : 'false' }}) {
        window.openAddParticipantModal();
    }

    var btnResendEmail = document.getElementById('btn_resend_email');
    if(btnResendEmail) {
        btnResendEmail.addEventListener('click', function() {
            var btn = this;
            var participantId = btn.dataset.participantId;
            if(!participantId) return;
            var participantName = document.getElementById('dm_name').textContent || '';
            openResendEmailModal('single', participantId, participantName);
        });
    }

    var btnCreateUser = document.getElementById('btn_create_user');
    if(btnCreateUser) {
        btnCreateUser.addEventListener('click', function() {
            var btn = this;
            var participantId = btn.dataset.participantId;
            if(!participantId) return;

            if(!confirm('Apakah Anda yakin ingin mendaftarkan peserta ini sebagai user?')) return;

            var originalContent = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = 'Processing...';

            var tokenMeta = document.querySelector('meta[name="csrf-token"]');
            var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';
            var url = '{{ url('eo/events/' . $event->id . '/participants') }}/' + participantId + '/create-user';

            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json().then(data => ({ status: response.status, body: data })))
            .then(res => {
                if (res.status === 200 && res.body.success) {
                    alert(res.body.message);
                    closeDetailModal();
                    // Reload table or refresh page to reflect changes
                    window.location.reload();
                } else {
                    alert(res.body.message || 'Gagal membuat user.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat memproses permintaan.');
            })
            .finally(() => {
                btn.disabled = false;
                btn.innerHTML = originalContent;
            });
        });
    }

    // Bulk Actions
    const selectAllCheckbox = document.getElementById('selectAll');
    const bulkToolbar = document.getElementById('bulkActionToolbar');
    const selectedCountSpan = document.getElementById('selectedCount');
    const tableBody = document.getElementById('participantsTableBody');

    function updateBulkToolbar() {
        const selected = document.querySelectorAll('.participant-checkbox:checked');
        const count = selected.length;
        if(selectedCountSpan) selectedCountSpan.textContent = count;
        
        if (bulkToolbar) {
            if (count > 0) {
                bulkToolbar.classList.remove('hidden');
            } else {
                bulkToolbar.classList.add('hidden');
            }
        }
    }

    if (selectAllCheckbox) {
        selectAllCheckbox.addEventListener('change', function() {
            const checked = this.checked;
            // Query current checkboxes
            const currentCheckboxes = document.querySelectorAll('.participant-checkbox');
            currentCheckboxes.forEach(cb => {
                cb.checked = checked;
            });
            updateBulkToolbar();
        });
    }

    // Event Delegation for Checkboxes
    if (tableBody) {
        tableBody.addEventListener('change', function(e) {
            if (e.target && e.target.classList.contains('participant-checkbox')) {
                updateBulkToolbar();
            }
        });
        
        // Stop propagation for checkbox clicks
        tableBody.addEventListener('click', function(e) {
            if (e.target && e.target.classList.contains('participant-checkbox')) {
                e.stopPropagation();
            }
        });
    }

    // Initial binding for server-side rendered rows (optional if delegation covers it, 
    // but delegation handles bubbling 'change' events which works for checkboxes)
    
    // Legacy static binding (can be removed if delegation works, but keeping for safety if moved outside tableBody)
    /* 
    const participantCheckboxes = document.querySelectorAll('.participant-checkbox');
    participantCheckboxes.forEach(cb => {
        cb.addEventListener('change', updateBulkToolbar);
        cb.addEventListener('click', function(e) {
            e.stopPropagation();
        });
    });
    */

    function updateDetailApprovalUI(data) {
        var approvalBadge = document.getElementById('dm_approval_status');
        var btnApprove = document.getElementById('btn_detail_approve');
        var btnReject = document.getElementById('btn_detail_reject');
        
        if (!approvalBadge || !data) return;

        var isPaymentFailed = (data.payment_status === 'failed' || data.payment_status === 'expired');
        var isPaid = (data.payment_status === 'paid');
        var isApproved = !isPaymentFailed && (data.isApproved == 1 || data.isApproved === true || data.isApproved === '1');
        var isCancelled = isPaymentFailed || (data.status === 'cancelled' || data.status === 'rejected');

        if (isPaymentFailed) {
            var failLabel = data.payment_status === 'expired' ? 'Expired' : 'Failed';
            approvalBadge.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-xs font-bold bg-rose-950 text-rose-300 border border-rose-700/60"><svg class="w-3 h-3 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>Rejected (' + failLabel + ')</span>';
            if (btnApprove) btnApprove.classList.add('hidden');
            if (btnReject) btnReject.classList.add('hidden');
        } else if (isCancelled) {
            approvalBadge.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-xs font-bold bg-rose-950 text-rose-300 border border-rose-700/60"><svg class="w-3 h-3 text-rose-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" /></svg>Rejected</span>';
            if (btnApprove) btnApprove.classList.remove('hidden');
            if (btnReject) btnReject.classList.add('hidden');
        } else if (isApproved && isPaid) {
            approvalBadge.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-xs font-bold bg-green-950 text-green-300 border border-green-800"><svg class="w-3 h-3 text-green-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>Approved</span>';
            if (btnApprove) btnApprove.classList.add('hidden');
            if (btnReject) btnReject.classList.remove('hidden');
        } else if (isApproved && !isPaid) {
            approvalBadge.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-xs font-bold bg-amber-950 text-amber-300 border border-amber-700/60"><svg class="w-3 h-3 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>Awaiting Payment</span>';
            if (btnApprove) btnApprove.classList.add('hidden');
            if (btnReject) btnReject.classList.remove('hidden');
        } else {
            approvalBadge.innerHTML = '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-xs font-bold bg-amber-950 text-amber-300 border border-amber-700/60"><svg class="w-3 h-3 text-amber-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>Pending Review</span>';
            if (btnApprove) btnApprove.classList.remove('hidden');
            if (btnReject) btnReject.classList.remove('hidden');
        }
    }
    window.updateDetailApprovalUI = updateDetailApprovalUI;

    window.approveParticipant = function(id, name) {
        if (currentParticipantData && currentParticipantData.id == id && (currentParticipantData.payment_status === 'failed' || currentParticipantData.payment_status === 'expired')) {
            alert('Tidak dapat menyetujui peserta dengan status pembayaran gagal atau kedaluwarsa.');
            return;
        }

        if (!confirm(`Setujui pendaftaran ${name || 'peserta'} dan kirim email konfirmasi e-Tiket resmi?`)) return;

        fetch(`{{ url('eo/events/' . $event->id . '/participants') }}/${id}/approve`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                alert(res.message);
                if (currentParticipantData && currentParticipantData.id == id) {
                    currentParticipantData.isApproved = 1;
                    currentParticipantData.status = 'confirmed';
                    updateDetailApprovalUI(currentParticipantData);
                }
                if (typeof fetchParticipants === 'function') {
                    fetchParticipants(currentParticipantsPage || 1);
                } else {
                    window.location.reload();
                }
            } else {
                alert(res.message || 'Gagal menyetujui peserta.');
            }
        })
        .catch(err => {
            console.error(err);
            alert('Terjadi kesalahan saat menyetujui peserta.');
        });
    };

    window.rejectParticipant = function(id, name) {
        const reason = prompt(`Masukkan alasan penolakan pendaftaran untuk ${name || 'peserta'}:`, 'Data kualifikasi / persyaratan tidak sesuai.');
        if (reason === null) return;

        fetch(`{{ url('eo/events/' . $event->id . '/participants') }}/${id}/reject`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ reason: reason })
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                alert(res.message);
                if (currentParticipantData && currentParticipantData.id == id) {
                    currentParticipantData.isApproved = 0;
                    currentParticipantData.status = 'cancelled';
                    updateDetailApprovalUI(currentParticipantData);
                }
                if (typeof fetchParticipants === 'function') {
                    fetchParticipants(currentParticipantsPage || 1);
                } else {
                    window.location.reload();
                }
            } else {
                alert(res.message || 'Gagal menolak peserta.');
            }
        })
        .catch(err => {
            console.error(err);
            alert('Terjadi kesalahan saat menolak peserta.');
        });
    };

    window.bulkApprove = function(btn) {
        const selectedCheckboxes = Array.from(document.querySelectorAll('.participant-checkbox:checked'));
        if (selectedCheckboxes.length === 0) {
            alert('Silakan pilih minimal 1 peserta terlebih dahulu.');
            return;
        }

        let invalidCount = 0;
        const validIds = [];
        selectedCheckboxes.forEach(cb => {
            const tr = cb.closest('tr');
            if (tr && tr.dataset && tr.dataset.json) {
                try {
                    const data = JSON.parse(tr.dataset.json);
                    if (data.payment_status === 'failed' || data.payment_status === 'expired') {
                        invalidCount++;
                        return;
                    }
                } catch(e){}
            }
            validIds.push(cb.value);
        });

        if (invalidCount > 0 && validIds.length === 0) {
            alert('Semua peserta yang dipilih memiliki status pembayaran gagal atau kedaluwarsa, sehingga tidak dapat disetujui.');
            return;
        }

        const confirmMsg = invalidCount > 0
            ? `Terdapat ${invalidCount} peserta dengan pembayaran gagal/kedaluwarsa yang akan dilewati.\n\nSetujui ${validIds.length} peserta yang valid dan kirimkan email konfirmasi e-Tiket resmi?`
            : `Setujui ${validIds.length} peserta terpilih dan kirimkan email konfirmasi e-Tiket resmi?`;

        if (!confirm(confirmMsg)) return;

        const originalText = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = `<svg class="animate-spin h-4 w-4 text-white inline mr-1" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Memproses...`;
        }

        fetch(`{{ route('eo.events.participants.bulk-approve', $event, false) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ participant_ids: validIds })
        })
        .then(r => r.json())
        .then(res => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
            if (res.success) {
                alert(res.message);
                if (typeof fetchParticipants === 'function') {
                    fetchParticipants(currentParticipantsPage || 1);
                } else {
                    window.location.reload();
                }
            } else {
                alert(res.message || 'Gagal menyetujui peserta terpilih.');
            }
        })
        .catch(err => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
            console.error(err);
            alert('Terjadi kesalahan saat menyetujui peserta terpilih.');
        });
    };

    window.bulkReject = function(btn) {
        const selected = Array.from(document.querySelectorAll('.participant-checkbox:checked')).map(cb => cb.value);
        if (selected.length === 0) {
            alert('Silakan pilih minimal 1 peserta terlebih dahulu.');
            return;
        }

        const reason = prompt(`Masukkan alasan penolakan untuk ${selected.length} peserta terpilih:`, 'Data kualifikasi / persyaratan tidak sesuai.');
        if (reason === null) return;

        const originalText = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = `<svg class="animate-spin h-4 w-4 text-white inline mr-1" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Memproses...`;
        }

        fetch(`{{ route('eo.events.participants.bulk-reject', $event, false) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ participant_ids: selected, reason: reason })
        })
        .then(r => r.json())
        .then(res => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
            if (res.success) {
                alert(res.message);
                if (typeof fetchParticipants === 'function') {
                    fetchParticipants(currentParticipantsPage || 1);
                } else {
                    window.location.reload();
                }
            } else {
                alert(res.message || 'Gagal menolak peserta terpilih.');
            }
        })
        .catch(err => {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
            console.error(err);
            alert('Terjadi kesalahan saat menolak peserta terpilih.');
        });
    };

    window.bulkDelete = function() {
        const selected = Array.from(document.querySelectorAll('.participant-checkbox:checked')).map(cb => cb.value);
        if (selected.length === 0) return;

        if (!confirm(`Apakah anda yakin ingin menghapus ${selected.length} peserta terpilih?`)) return;

        fetch(`{{ route('eo.events.participants.bulk-delete', $event, false) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ participant_ids: selected })
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                alert(res.message);
                window.location.reload();
            } else {
                alert(res.message || 'Gagal menghapus peserta');
            }
        })
        .catch(err => {
            console.error(err);
            alert('Terjadi kesalahan saat menghapus');
        });
    };

    window.bulkRemind = function() {
        const selected = Array.from(document.querySelectorAll('.participant-checkbox:checked')).map(cb => cb.value);
        if (selected.length === 0) return;

        if (!confirm(`Kirim reminder untuk ${selected.length} peserta terpilih?\n\nHanya peserta dengan status 'pending' yang akan diproses.`)) return;

        fetch(`{{ route('eo.events.remind-pending.bulk', $event, false) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({ participant_ids: selected })
        })
        .then(r => r.json())
        .then(res => {
            if (res.success) {
                alert(res.message);
                window.location.reload();
            } else {
                alert(res.message || 'Gagal mengirim reminder');
            }
        })
        .catch(err => {
            console.error(err);
            alert('Terjadi kesalahan saat mengirim reminder');
        });
    };

    window.openWaReminderModal = function() {
        const selected = Array.from(document.querySelectorAll('.participant-checkbox:checked')).map(cb => cb.value);
        if (selected.length === 0) {
            alert('Silakan pilih minimal 1 peserta terlebih dahulu.');
            return;
        }
        
        // Default to pending template
        setWaTemplate('pending');
        
        document.getElementById('waReminderModal').classList.remove('hidden');
    };

    window.closeWaReminderModal = function() {
        document.getElementById('waReminderModal').classList.add('hidden');
    };

    window.setWaTemplate = function(type) {
        const textarea = document.getElementById('waReminderMessage');
        if (type === 'pending') {
            textarea.value = `Halo {name},\n\nKami mengingatkan bahwa pendaftaran Anda untuk event *{event}* masih berstatus *{status}*.\n\nMohon segera selesaikan pembayaran melalui link berikut agar tiket Anda aman:\n{link}\n\nTerima kasih! 🏃‍♂️`;
        } else if (type === 'failed') {
            textarea.value = `Halo {name},\n\nKami menginformasikan bahwa pembayaran pendaftaran Anda untuk event *{event}* terdeteksi *{status}* (Gagal/Kedaluwarsa).\n\nSilakan lakukan pendaftaran ulang atau lanjutkan pembayaran di link berikut:\n{link}\n\nJika butuh bantuan hubungi CS kami. Terima kasih!`;
        }
    };

    window.sendBulkWaReminder = function(btn) {
        const selected = Array.from(document.querySelectorAll('.participant-checkbox:checked')).map(cb => cb.value);
        const message = document.getElementById('waReminderMessage').value.trim();
        
        if (selected.length === 0) return;
        if (!message) {
            alert('Pesan reminder tidak boleh kosong.');
            return;
        }

        if (!confirm(`Kirim kustom WhatsApp reminder ke ${selected.length} peserta terpilih?`)) return;

        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<svg class="animate-spin h-5 w-5 text-slate-950 inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Memproses...`;

        fetch(`{{ route('eo.events.remind-whatsapp-custom', $event, false) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                participant_ids: selected,
                message: message
            })
        })
        .then(r => r.json())
        .then(res => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            if (res.success) {
                alert(res.message);
                closeWaReminderModal();
                window.location.reload();
            } else {
                alert(res.message || 'Gagal mengirim reminder');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            console.error(err);
            alert('Terjadi kesalahan saat mengirim reminder');
        });
    };

    window.bulkResendEmail = function(btn) {
        const selected = Array.from(document.querySelectorAll('.participant-checkbox:checked')).map(cb => cb.value);
        if (selected.length === 0) {
            alert('Silakan pilih minimal 1 peserta terlebih dahulu.');
            return;
        }
        openResendEmailModal('bulk', selected, selected.length);
    };

    window.bulkPickedUp = function(btn) {
        const selected = Array.from(document.querySelectorAll('.participant-checkbox:checked')).map(cb => cb.value);
        if (selected.length === 0) {
            alert('Silakan pilih minimal 1 peserta terlebih dahulu.');
            return;
        }

        const pickedUpBy = prompt("Nama pengambil (kosongkan untuk nama Anda / user login saat ini):", "");
        if (pickedUpBy === null) return;

        if (!confirm(`Tandai ${selected.length} peserta terpilih sebagai sudah diambil (Picked Up)?`)) return;

        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<svg class="animate-spin h-5 w-5 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Memproses...`;

        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        const csrf = tokenMeta ? tokenMeta.getAttribute('content') : '{{ csrf_token() }}';

        fetch(`{{ route('eo.events.participants.bulk-status', $event, false) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrf,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                participant_ids: selected,
                is_picked_up: true,
                picked_up_by: pickedUpBy
            })
        })
        .then(r => r.json())
        .then(res => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            if (res.success) {
                alert(res.message);
                window.location.reload();
            } else {
                alert(res.message || 'Gagal memperbarui status pengambilan');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            console.error(err);
            alert('Terjadi kesalahan saat memperbarui status pengambilan');
        });
    };

    window.resendTarget = null;

    window.openResendEmailModal = function(type, data, displayLabel) {
        window.resendTarget = { type: type, data: data };
        const subtitle = document.getElementById('resendEmailModalSubtitle');
        if (subtitle) {
            if (type === 'single') {
                subtitle.textContent = `Kirim ulang email tiket ke peserta: ${displayLabel}`;
            } else {
                subtitle.textContent = `Kirim ulang email tiket ke ${displayLabel} peserta terpilih`;
            }
        }
        document.getElementById('resendEmailCustomHtml').value = '';
        document.getElementById('resendEmailHtmlPreview').innerHTML = '';
        document.getElementById('resendEmailModal').classList.remove('hidden');
    };

    window.closeResendEmailModal = function() {
        document.getElementById('resendEmailModal').classList.add('hidden');
        window.resendTarget = null;
    };

    window.updateResendEmailPreview = function() {
        const val = document.getElementById('resendEmailCustomHtml').value;
        document.getElementById('resendEmailHtmlPreview').innerHTML = val;
    };

    window.executeResendEmail = function(btn) {
        if (!window.resendTarget) return;

        const customHtml = document.getElementById('resendEmailCustomHtml').value;
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<svg class="animate-spin h-5 w-5 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Memproses...`;

        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
        const csrf = tokenMeta ? tokenMeta.getAttribute('content') : '{{ csrf_token() }}';

        if (window.resendTarget.type === 'single') {
            const url = '{{ route("eo.events.participants.resend-email", $event, false) }}';
            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    participant_id: window.resendTarget.data,
                    custom_html: customHtml
                })
            })
            .then(r => r.json())
            .then(res => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                if (res.success) {
                    alert(res.message);
                    closeResendEmailModal();
                    closeDetailModal();
                } else {
                    alert(res.message || 'Gagal mengirim email');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                console.error(err);
                alert('Terjadi kesalahan saat mengirim email');
            });
        } else if (window.resendTarget.type === 'bulk') {
            const url = '{{ route("eo.events.participants.resend-email-bulk", $event, false) }}';
            fetch(url, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({
                    participant_ids: window.resendTarget.data,
                    custom_html: customHtml
                })
            })
            .then(r => r.json())
            .then(res => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                if (res.success) {
                    alert(res.message);
                    closeResendEmailModal();
                    window.location.reload();
                } else {
                    alert(res.message || 'Gagal mengirim email konfirmasi');
                }
            })
            .catch(err => {
                btn.disabled = false;
                btn.innerHTML = originalText;
                console.error(err);
                alert('Terjadi kesalahan saat mengirim email konfirmasi');
            });
        }
    };
</script>

<!-- Fabric JS & QRCode for BIB Canvas -->
<script src="{{ asset('js/kalender-pelari/qrcode.min.js') }}"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
<script>
    let bibCanvas = null;
    let bibImageBase64 = null;
    const eventId = {{ $event->id }};

    function refreshBibCanvasFonts(targetFamily = null) {
        if (!bibCanvas || typeof fabric === 'undefined') return;
        if (fabric.util && fabric.util.clearFabricFontCache) {
            fabric.util.clearFabricFontCache(targetFamily || undefined);
        }
        bibCanvas.getObjects('text').forEach(obj => {
            obj.set({ dirty: true });
            obj.initDimensions();
            obj.setCoords();
        });
        bibCanvas.requestRenderAll();
    }

    function preloadBibFonts() {
        if (!document.fonts || !document.fonts.load) return Promise.resolve();
        const specs = [
            '400 40px "Montserrat"',
            '700 40px "Montserrat"',
            '800 40px "Montserrat"',
            '400 40px "Anton"',
            '400 40px "Bebas Neue"'
        ];
        return Promise.all(specs.map(s => document.fonts.load(s).catch(() => null)))
            .then(() => refreshBibCanvasFonts());
    }

    window.currentParticipantsList = [];
    window.bibOverrides = {};
    window.activeParticipantIndex = 0;

    function getBibOverridesStorageKey() {
        return `bib_overrides_event_${eventId}`;
    }

    function cloneBibOverrides(source) {
        if (!source || typeof source !== 'object' || Array.isArray(source)) {
            return {};
        }
        const cleaned = {};
        Object.entries(source).forEach(([participantId, fields]) => {
            if (fields && typeof fields === 'object' && !Array.isArray(fields) && Object.keys(fields).length > 0) {
                cleaned[String(participantId)] = { ...fields };
            }
        });
        return cleaned;
    }

    function saveBibOverridesToStorage() {
        try {
            const payload = cloneBibOverrides(window.bibOverrides);
            window.bibOverrides = payload;
            localStorage.setItem(getBibOverridesStorageKey(), JSON.stringify(payload));
        } catch (e) {
            console.warn('Gagal menyimpan override data cetak BIB ke penyimpanan lokal:', e);
        }
    }

    function loadBibOverridesFromStorage() {
        try {
            const raw = localStorage.getItem(getBibOverridesStorageKey());
            if (raw === null) return null;
            return cloneBibOverrides(JSON.parse(raw));
        } catch (e) {
            console.warn('Gagal membaca override data cetak BIB dari penyimpanan lokal:', e);
            return null;
        }
    }

    window.bibOverrides = loadBibOverridesFromStorage() || {};

    window.loadBibParticipant = function(index) {
        if (!window.currentParticipantsList || window.currentParticipantsList.length === 0) {
            const infoEl = document.getElementById('bibParticipantInfo');
            if (infoEl) infoEl.textContent = "Tidak ada peserta";
            return;
        }
        
        if (index < 0) index = 0;
        if (index >= window.currentParticipantsList.length) index = window.currentParticipantsList.length - 1;
        
        window.activeParticipantIndex = index;
        const p = window.currentParticipantsList[index];
        if (!p) return;
        
        const infoEl = document.getElementById('bibParticipantInfo');
        if (infoEl) {
            const bibTag = p.bib_number ? ` (#${p.bib_number})` : '';
            infoEl.textContent = `Peserta ${index + 1} dari ${window.currentParticipantsList.length}: ${p.name}${bibTag}`;
        }
        
        const overrides = window.bibOverrides[p.id] || {};
        const overrideBadge = document.getElementById('bibOverrideActiveBadge');
        if (overrideBadge) {
            overrideBadge.classList.toggle('hidden', Object.keys(overrides).length === 0);
        }
        
        const nameInput = document.getElementById('bibEditName');
        if (nameInput) nameInput.value = overrides.name !== undefined ? overrides.name : (p.name || '');
        
        const bibInput = document.getElementById('bibEditBibNumber');
        if (bibInput) bibInput.value = overrides.bib_number !== undefined ? overrides.bib_number : (p.bib_number || '');
        
        const categoryInput = document.getElementById('bibEditCategory');
        if (categoryInput) categoryInput.value = overrides.category !== undefined ? overrides.category : (p.category || '');
        
        const genderInput = document.getElementById('bibEditGender');
        if (genderInput) genderInput.value = overrides.gender !== undefined ? overrides.gender : (p.gender || '');
        
        const bloodInput = document.getElementById('bibEditBloodType');
        if (bloodInput) bloodInput.value = overrides.blood_type !== undefined ? overrides.blood_type : (p.blood_type || '');
        
        const emNameInput = document.getElementById('bibEditEmergencyName');
        if (emNameInput) emNameInput.value = overrides.emergency_contact_name !== undefined ? overrides.emergency_contact_name : (p.emergency_contact_name || '');
        
        const emPhoneInput = document.getElementById('bibEditEmergencyPhone');
        if (emPhoneInput) emPhoneInput.value = overrides.emergency_contact_number !== undefined ? overrides.emergency_contact_number : (p.emergency_contact_number || '');
        
        const ageGroupInput = document.getElementById('bibEditAgeGroup');
        if (ageGroupInput) ageGroupInput.value = overrides.age_group !== undefined ? overrides.age_group : (p.age_group || '');
        
        const couponInput = document.getElementById('bibEditCouponCode');
        if (couponInput) couponInput.value = overrides.coupon_code !== undefined ? overrides.coupon_code : (p.coupon_code || '');
        
        toggleBibPreview();
    };

    window.prevBibParticipant = function() {
        if (window.activeParticipantIndex > 0) {
            window.loadBibParticipant(window.activeParticipantIndex - 1);
        }
    };
    
    window.nextBibParticipant = function() {
        if (window.currentParticipantsList && window.activeParticipantIndex < window.currentParticipantsList.length - 1) {
            window.loadBibParticipant(window.activeParticipantIndex + 1);
        }
    };

    window.onBibOverrideChange = function(field, value) {
        if (!window.currentParticipantsList || window.currentParticipantsList.length === 0) return;
        const p = window.currentParticipantsList[window.activeParticipantIndex];
        if (!p) return;
        
        if (!window.bibOverrides[p.id]) {
            window.bibOverrides[p.id] = {};
        }
        window.bibOverrides[p.id][field] = value;
        saveBibOverridesToStorage();

        const overrideBadge = document.getElementById('bibOverrideActiveBadge');
        if (overrideBadge) {
            overrideBadge.classList.remove('hidden');
        }

        toggleBibPreview();
    };

    window.onBibNumberFormatModeChange = function() {
        const autoChk = document.getElementById('bibAutoFormatNumber');
        const takeLastInput = document.getElementById('bibTakeLast');
        const prefixInput = document.getElementById('bibPrefix');
        const enabled = autoChk ? autoChk.checked : true;
        if (takeLastInput) takeLastInput.disabled = !enabled;
        if (prefixInput) prefixInput.disabled = !enabled;
        updateBibPreviewIfActive();
    };

    window.onBibNameFormatModeChange = function() {
        const autoChk = document.getElementById('bibAutoFormatName');
        const maxLenInput = document.getElementById('bibMaxNameLength');
        if (maxLenInput && autoChk) {
            maxLenInput.disabled = !autoChk.checked;
        }
        updateBibPreviewIfActive();
    };

    window.resetActiveParticipantOverride = function() {
        if (!window.currentParticipantsList || window.currentParticipantsList.length === 0) return;
        const p = window.currentParticipantsList[window.activeParticipantIndex];
        if (!p) return;
        
        if (window.bibOverrides[p.id]) {
            delete window.bibOverrides[p.id];
            saveBibOverridesToStorage();
        }
        
        window.loadBibParticipant(window.activeParticipantIndex);
    };

    window.toggleCustomRangeMode = function() {
        const isCustom = document.getElementById('bibCustomRangeMode').checked;
        const customFields = document.getElementById('bibCustomRangeFields');
        const normalNavControls = document.getElementById('bibNormalNavControls');
        const temporaryFormEditor = document.getElementById('bibTemporaryFormEditor');
        
        if (isCustom) {
            if (customFields) customFields.classList.remove('hidden');
            if (normalNavControls) normalNavControls.classList.add('opacity-50', 'pointer-events-none');
            if (temporaryFormEditor) temporaryFormEditor.classList.add('opacity-50', 'pointer-events-none');
            const infoEl = document.getElementById('bibParticipantInfo');
            if (infoEl) infoEl.textContent = "Mode Cetak Kustom Aktif";
        } else {
            if (customFields) customFields.classList.add('hidden');
            if (normalNavControls) normalNavControls.classList.remove('opacity-50', 'pointer-events-none');
            if (temporaryFormEditor) temporaryFormEditor.classList.remove('opacity-50', 'pointer-events-none');
            window.loadBibParticipant(window.activeParticipantIndex || 0);
        }
        toggleBibPreview();
        if (typeof window.syncBibSimTotalFromInputs === 'function') {
            window.syncBibSimTotalFromInputs();
        }
    };

    /**
     * Generate print imposition mapping for BIB sheets.
     * @param {Object} params - { paperSize: "ORIGINAL|A3|A3+", rows: number, cols: number, mode: "single|step-repeat|vdp|cut-stack", totalBib: number }
     */
    window.generateImpositionMapping = function({
        paperSize = 'A3+',
        rows = 2,
        cols = 2,
        mode = 'single',
        totalBib = 0
    } = {}) {
        const validModes = ['single', 'step-repeat', 'vdp', 'cut-stack'];
        const safeMode = validModes.includes(mode) ? mode : 'single';
        const r = safeMode === 'single' ? 1 : Math.max(1, parseInt(rows, 10) || 1);
        const c = safeMode === 'single' ? 1 : Math.max(1, parseInt(cols, 10) || 1);
        const slotsPerSheet = r * c;
        const total = Math.max(0, parseInt(totalBib, 10) || 0);

        if (total === 0) {
            return { paperSize, rows: r, cols: c, mode: safeMode, totalBib: 0, slotsPerSheet, totalSheets: 0, sheets: [] };
        }

        const sheets = [];
        if (safeMode === 'single' || safeMode === 'step-repeat') {
            for (let n = 1; n <= total; n++) {
                sheets.push({
                    sheet: n,
                    slots: Array(slotsPerSheet).fill(n)
                });
            }
        } else {
            const totalSheets = Math.ceil(total / slotsPerSheet);
            for (let n = 1; n <= totalSheets; n++) {
                const slots = [];
                for (let k = 0; k < slotsPerSheet; k++) {
                    const pos = safeMode === 'cut-stack'
                        ? (n + (k * totalSheets))
                        : ((n - 1) * slotsPerSheet + k + 1);
                    slots.push(pos <= total ? pos : null);
                }
                sheets.push({ sheet: n, slots });
            }
        }

        return {
            paperSize,
            rows: r,
            cols: c,
            mode: safeMode,
            totalBib: total,
            slotsPerSheet,
            totalSheets: sheets.length,
            sheets
        };
    };

    window.bibImpActiveSheetIdx = 0;

    window.getBibImpositionConfig = function() {
        const modeEl = document.getElementById('bibImpMode');
        const paperEl = document.getElementById('bibImpPaper');
        const orientEl = document.getElementById('bibImpOrientation');
        const rowsEl = document.getElementById('bibImpRows');
        const colsEl = document.getElementById('bibImpCols');
        const gapEl = document.getElementById('bibImpGap');
        const cropEl = document.getElementById('bibImpCropMarks');
        const simTotalEl = document.getElementById('bibImpSimTotal');

        const mode = modeEl ? modeEl.value : 'single';
        let paperSize = paperEl ? paperEl.value : 'ORIGINAL';
        if (mode !== 'single' && paperSize === 'ORIGINAL') {
            paperSize = 'A3+';
            if (paperEl) paperEl.value = 'A3+';
        }

        return {
            paperSize: paperSize,
            orientation: orientEl ? orientEl.value : 'auto',
            rows: mode === 'single' ? 1 : Math.max(1, parseInt(rowsEl?.value || '2', 10) || 2),
            cols: mode === 'single' ? 1 : Math.max(1, parseInt(colsEl?.value || '2', 10) || 2),
            mode: mode,
            gapMm: mode === 'single' ? 0 : Math.max(0, parseFloat(gapEl?.value || '0') || 0),
            cropMarks: paperSize !== 'ORIGINAL' ? Boolean(cropEl ? cropEl.checked : true) : false,
            totalBib: Math.max(1, parseInt(simTotalEl?.value || '1', 10) || 1)
        };
    };

    window.syncBibSimTotalFromInputs = function() {
        const simEl = document.getElementById('bibImpSimTotal');
        if (!simEl) return;
        const isCustom = document.getElementById('bibCustomRangeMode')?.checked;
        if (isCustom) {
            const f = parseInt(document.getElementById('bibCustomFrom')?.value || '0', 10);
            const t = parseInt(document.getElementById('bibCustomTo')?.value || '0', 10);
            if (!Number.isNaN(f) && !Number.isNaN(t) && t >= f && t > 0) {
                simEl.value = String((t - f) + 1);
            }
        }
        window.renderBibImpositionPreview();
    };

    window.onBibSimTotalInput = function() {
        window.bibImpActiveSheetIdx = 0;
        window.renderBibImpositionPreview();
    };

    window.stepImpPreviewSheet = function(delta) {
        const cfg = window.getBibImpositionConfig();
        const plan = window.generateImpositionMapping(cfg);
        if (plan.totalSheets <= 0) return;
        let next = window.bibImpActiveSheetIdx + delta;
        if (next < 0) next = plan.totalSheets - 1;
        if (next >= plan.totalSheets) next = 0;
        window.bibImpActiveSheetIdx = next;
        window.renderBibImpositionPreview();
    };

    window.onBibImpositionChange = function() {
        const modeEl = document.getElementById('bibImpMode');
        const paperEl = document.getElementById('bibImpPaper');
        const origOpt = document.getElementById('bibImpPaperOrigOpt');
        const gridFields = document.getElementById('bibImpGridFields');
        const cropWrap = document.getElementById('bibImpCropMarksWrap');

        const mode = modeEl ? modeEl.value : 'single';
        if (origOpt) {
            origOpt.disabled = (mode !== 'single');
        }
        if (mode !== 'single' && paperEl && paperEl.value === 'ORIGINAL') {
            paperEl.value = 'A3+';
        }
        const paper = paperEl ? paperEl.value : 'ORIGINAL';

        if (gridFields) {
            gridFields.classList.toggle('hidden', mode === 'single');
            gridFields.classList.toggle('grid', mode !== 'single');
        }
        if (cropWrap) {
            cropWrap.classList.toggle('hidden', paper === 'ORIGINAL');
            cropWrap.classList.toggle('flex', paper !== 'ORIGINAL');
        }

        window.bibImpActiveSheetIdx = 0;
        window.renderBibImpositionPreview();
    };

    window.renderBibImpositionPreview = function() {
        const panel = document.getElementById('bibImpPreviewPanel');
        const summaryEl = document.getElementById('bibImpSummaryText');
        const indicatorEl = document.getElementById('bibImpSheetIndicator');
        const gridEl = document.getElementById('bibImpSheetGrid');
        if (!panel || !summaryEl || !indicatorEl || !gridEl) return;

        const cfg = window.getBibImpositionConfig();
        const showPanel = cfg.mode !== 'single' || cfg.paperSize !== 'ORIGINAL';
        panel.classList.toggle('hidden', !showPanel);
        if (!showPanel) return;

        const plan = window.generateImpositionMapping(cfg);
        if (window.bibImpActiveSheetIdx >= plan.totalSheets) {
            window.bibImpActiveSheetIdx = Math.max(0, plan.totalSheets - 1);
        }

        // Estimate physical BIB mm on sheet
        let sizeEstText = '';
        if (cfg.paperSize === 'A3' || cfg.paperSize === 'A3+') {
            const [shortMm, longMm] = cfg.paperSize === 'A3+' ? [320, 480] : [297, 420];
            const marginMm = cfg.cropMarks ? 6 : 4;
            const bgImg = bibCanvas && bibCanvas.backgroundImage ? bibCanvas.backgroundImage : null;
            const aspectW = bgImg ? bgImg.width : 200;
            const aspectH = bgImg ? bgImg.height : 150;
            const fitMm = (wMm, hMm) => {
                const avW = Math.max(10, wMm - 2 * marginMm - (plan.cols - 1) * cfg.gapMm);
                const avH = Math.max(10, hMm - 2 * marginMm - (plan.rows - 1) * cfg.gapMm);
                const sc = Math.min(avW / (plan.cols * aspectW), avH / (plan.rows * aspectH));
                return { bibW: Math.round(aspectW * sc), bibH: Math.round(aspectH * sc), area: (aspectW * sc) * (aspectH * sc), sheetLabel: `${wMm}×${hMm} mm` };
            };
            const land = fitMm(longMm, shortMm);
            const port = fitMm(shortMm, longMm);
            const chosen = cfg.orientation === 'L' ? land : (cfg.orientation === 'P' ? port : (port.area > land.area ? port : land));
            sizeEstText = ` • Kertas ${cfg.paperSize} (${chosen.sheetLabel}) • Est. BIB ~${chosen.bibW}×${chosen.bibH} mm`;
        }

        summaryEl.textContent = `Total: ${plan.totalBib} BIB • Layout: ${plan.rows}×${plan.cols} (${plan.slotsPerSheet}-up) • Hasil: ${plan.totalSheets} Lembar${sizeEstText}`;

        const currentSheet = plan.sheets[window.bibImpActiveSheetIdx] || { sheet: 1, slots: [] };
        indicatorEl.textContent = `Lembar ${currentSheet.sheet} / ${plan.totalSheets}`;

        gridEl.style.gridTemplateColumns = `repeat(${plan.cols}, minmax(0, 1fr))`;
        gridEl.innerHTML = currentSheet.slots.map((pos, k) => {
            const r = Math.floor(k / plan.cols) + 1;
            const c = (k % plan.cols) + 1;
            if (pos === null) {
                return `<div class="rounded border border-slate-800 bg-slate-900/40 p-2.5 text-center">
                    <span class="block text-[10px] text-slate-400 font-mono">Slot R${r}C${c}</span>
                    <span class="block text-xs font-mono text-slate-400 mt-0.5">KOSONG</span>
                </div>`;
            }
            return `<div class="rounded border border-slate-700 bg-slate-900 p-2.5 text-center">
                <span class="block text-[10px] text-slate-400 font-mono">Slot #${k + 1} (R${r}C${c})</span>
                <span class="block text-sm font-mono font-bold text-white mt-0.5">Urut #${pos}</span>
            </div>`;
        }).join('');
    };

    function saveBibPreset(quiet = false) {
        if (!bibCanvas) return;
        
        const objects = bibCanvas.getObjects().filter(obj => obj.type === 'text' || obj.isQrCode);
        const textElements = objects.map(obj => {
            if (obj.isQrCode) {
                return {
                    type: 'qr',
                    text: '[qr]',
                    left: obj.left,
                    top: obj.top,
                    size: Math.round(obj.getScaledWidth()),
                    fontSize: Math.round(obj.getScaledWidth()),
                    fill: '#000000',
                    fontFamily: 'Helvetica',
                    originX: obj.originX,
                    originY: obj.originY,
                    angle: obj.angle || 0
                };
            }
            return {
                type: 'text',
                text: obj.originalText || obj.text,
                left: obj.left,
                top: obj.top,
                fontSize: obj.fontSize * obj.scaleX,
                fill: obj.fill,
                fontFamily: obj.fontFamily,
                customFontFamily: obj.customFontFamily,
                fontWeight: obj.fontWeight,
                fontStyle: obj.fontStyle || 'normal',
                originX: obj.originX,
                originY: obj.originY,
                angle: obj.angle
            };
        });

        const savedOverrides = cloneBibOverrides(window.bibOverrides);
        const preset = {
            take_last: document.getElementById('bibTakeLast').value,
            prefix: document.getElementById('bibPrefix').value,
            auto_format_number: document.getElementById('bibAutoFormatNumber')?.checked ?? true,
            max_name_length: document.getElementById('bibMaxNameLength').value,
            auto_format_name: document.getElementById('bibAutoFormatName')?.checked ?? false,
            canvas_width: bibCanvas.width || null,
            imposition: window.getBibImpositionConfig ? window.getBibImpositionConfig() : undefined,
            texts: textElements,
            overrides: savedOverrides
        };

        if (bibImageBase64) {
            preset.image_base64 = bibImageBase64;
        }

        saveBibOverridesToStorage();

        const overrideCount = Object.keys(savedOverrides).length;
        try {
            localStorage.setItem(`bib_preset_event_${eventId}`, JSON.stringify(preset));
            if (!quiet) {
                alert(overrideCount > 0
                    ? `Desain & edit data cetak (${overrideCount} peserta) berhasil disimpan!`
                    : 'Desain berhasil disimpan!');
            }
        } catch (e) {
            if (e.name === 'QuotaExceededError' || e.code === 22) {
                try {
                    delete preset.image_base64;
                    localStorage.setItem(`bib_preset_event_${eventId}`, JSON.stringify(preset));
                    if (!quiet) {
                        alert(overrideCount > 0
                            ? `Desain & edit data cetak (${overrideCount} peserta) berhasil disimpan (tanpa gambar background karena ukuran gambar terlalu besar).`
                            : 'Desain berhasil disimpan (tanpa gambar background karena ukuran gambar terlalu besar).');
                    }
                } catch (err) {
                    if (!quiet) alert('Gagal menyimpan desain: Penyimpanan lokal penuh.');
                }
            } else {
                if (!quiet) alert('Gagal menyimpan desain: ' + e.message);
            }
        }
    }

    function loadBibPreset(quiet = false) {
        if (!bibCanvas) return;
        const dataStr = localStorage.getItem(`bib_preset_event_${eventId}`);
        if (!dataStr) {
            if (!quiet) alert('Belum ada desain yang disimpan untuk event ini.');
            return;
        }

        try {
            const preset = JSON.parse(dataStr);

            const storedOverrides = loadBibOverridesFromStorage();
            if (!quiet && preset.overrides && typeof preset.overrides === 'object') {
                window.bibOverrides = cloneBibOverrides(preset.overrides);
                saveBibOverridesToStorage();
            } else if (storedOverrides !== null) {
                window.bibOverrides = storedOverrides;
            } else if (preset.overrides && typeof preset.overrides === 'object') {
                window.bibOverrides = cloneBibOverrides(preset.overrides);
                saveBibOverridesToStorage();
            }

            if (preset.take_last !== undefined) {
                document.getElementById('bibTakeLast').value = preset.take_last;
            }
            if (preset.prefix !== undefined) {
                document.getElementById('bibPrefix').value = preset.prefix;
            }
            if (preset.max_name_length !== undefined) {
                document.getElementById('bibMaxNameLength').value = preset.max_name_length;
            }
            const autoNumEl = document.getElementById('bibAutoFormatNumber');
            if (autoNumEl) {
                autoNumEl.checked = preset.auto_format_number !== undefined ? Boolean(preset.auto_format_number) : true;
                if (typeof window.onBibNumberFormatModeChange === 'function') {
                    window.onBibNumberFormatModeChange();
                }
            }
            const autoFormatEl = document.getElementById('bibAutoFormatName');
            if (autoFormatEl) {
                autoFormatEl.checked = preset.auto_format_name !== undefined ? Boolean(preset.auto_format_name) : false;
                if (typeof window.onBibNameFormatModeChange === 'function') {
                    window.onBibNameFormatModeChange();
                }
            }
            if (preset.imposition && typeof preset.imposition === 'object') {
                if (preset.imposition.mode && document.getElementById('bibImpMode')) {
                    document.getElementById('bibImpMode').value = preset.imposition.mode;
                }
                if (preset.imposition.paperSize && document.getElementById('bibImpPaper')) {
                    document.getElementById('bibImpPaper').value = preset.imposition.paperSize;
                }
                if (preset.imposition.orientation && document.getElementById('bibImpOrientation')) {
                    document.getElementById('bibImpOrientation').value = preset.imposition.orientation;
                }
                if (preset.imposition.rows && document.getElementById('bibImpRows')) {
                    document.getElementById('bibImpRows').value = preset.imposition.rows;
                }
                if (preset.imposition.cols && document.getElementById('bibImpCols')) {
                    document.getElementById('bibImpCols').value = preset.imposition.cols;
                }
                if (preset.imposition.gapMm !== undefined && document.getElementById('bibImpGap')) {
                    document.getElementById('bibImpGap').value = preset.imposition.gapMm;
                }
                if (preset.imposition.cropMarks !== undefined && document.getElementById('bibImpCropMarks')) {
                    document.getElementById('bibImpCropMarks').checked = Boolean(preset.imposition.cropMarks);
                }
                if (typeof window.onBibImpositionChange === 'function') {
                    window.onBibImpositionChange();
                }
            }

            // Clear existing texts and QR codes
            const existingObjects = bibCanvas.getObjects().filter(obj => obj.type === 'text' || obj.isQrCode);
            existingObjects.forEach(obj => bibCanvas.remove(obj));

            const addPresetTexts = (ratio = 1) => {
                if (!Array.isArray(preset.texts)) return;
                preset.texts.forEach(rawT => {
                    const t = {
                        ...rawT,
                        left: (rawT.left || 0) * ratio,
                        top: (rawT.top || 0) * ratio,
                        fontSize: (rawT.fontSize || 40) * ratio,
                        size: rawT.size ? Math.round(rawT.size * ratio) : undefined
                    };
                    if (t.type === 'qr' || t.text === '[qr]') {
                        addBibQr(t);
                        return;
                    }
                    const text = new fabric.Text(t.text, {
                        left: t.left,
                        top: t.top,
                        fontFamily: t.fontFamily,
                        customFontFamily: t.customFontFamily,
                        fontSize: t.fontSize,
                        fill: t.fill,
                        fontWeight: t.fontWeight,
                        fontStyle: t.fontStyle || 'normal',
                        originX: t.originX || 'center',
                        originY: t.originY || 'center',
                        angle: t.angle || 0,
                        cornerSize: 12,
                        transparentCorners: false
                    });
                    text.originalText = t.text;

                    if (document.getElementById('bibPreviewData').checked) {
                        const prevData = getPreviewData();
                        let txt = t.text;
                        for (const [placeholder, val] of Object.entries(prevData)) {
                            txt = txt.replaceAll(placeholder, val);
                        }
                        text.set({ text: txt });
                    }

                    bibCanvas.add(text);
                });
                bibCanvas.renderAll();
            };

            // Load background image first so canvas width & scaling ratio are exact
            if (preset.image_base64) {
                bibImageBase64 = preset.image_base64;
                fabric.Image.fromURL(preset.image_base64, function(img) {
                    const containerWidth = window.getSafeBibCanvasMaxWidth ? window.getSafeBibCanvasMaxWidth() : 680;
                    let scale = containerWidth / img.width;
                    if (scale > 1) scale = 1;

                    const w = img.width * scale;
                    const h = img.height * scale;

                    bibCanvas.setWidth(w);
                    bibCanvas.setHeight(h);

                    bibCanvas.setBackgroundImage(img, function() {
                        const ratio = (preset.canvas_width && preset.canvas_width > 0) ? (w / preset.canvas_width) : 1;
                        addPresetTexts(ratio);
                        if (typeof window.renderBibImpositionPreview === 'function') {
                            window.renderBibImpositionPreview();
                        }
                    }, {
                        scaleX: scale,
                        scaleY: scale
                    });

                    document.getElementById('bibCanvasPlaceholder').style.display = 'none';
                });
            } else {
                addPresetTexts(1);
                if (!quiet) {
                    alert('Desain dimuat! Harap upload kembali gambar background jika diperlukan.');
                }
            }

            const isCustomModeActive = document.getElementById('bibCustomRangeMode')?.checked;
            if (!isCustomModeActive && Array.isArray(window.currentParticipantsList) && window.currentParticipantsList.length > 0) {
                window.loadBibParticipant(window.activeParticipantIndex || 0);
            }

            bibCanvas.renderAll();
            if (!quiet) alert('Desain berhasil dimuat!');
        } catch (e) {
            console.error("Error loading preset: ", e);
            if (!quiet) alert('Gagal memuat preset: ' + e.message);
        }
    }

    function formatBibName(name, maxLength = 18) {
        if (!name) return '';
        
        // 1. Clean and Title Case
        name = name.trim().toLowerCase().split(/\s+/).map(word => {
            return word.charAt(0).toUpperCase() + word.slice(1);
        }).join(' ');
        
        // 2. Limit to max 2 words in full, abbreviate the rest
        var words = name.split(/\s+/);
        if (words.length > 2) {
            var formattedWords = [words[0], words[1]];
            for (var i = 2; i < words.length; i++) {
                var firstLetter = words[i].charAt(0);
                if (firstLetter) {
                    formattedWords.push(firstLetter + '.');
                }
            }
            name = formattedWords.join(' ');
        }
        
        // 3. Apply maximum character length truncation with smart initial fallback
        if (name.length <= maxLength) {
            return name;
        }
        
        var truncated = name.substring(0, maxLength);
        var nextChar = name.charAt(maxLength);
        if (!nextChar || nextChar === ' ' || truncated.slice(-1) === ' ') {
            return truncated.trim();
        }
        
        var parts = truncated.split(/\s+/);
        if (parts.length > 0) {
            var lastWordIndex = parts.length - 1;
            var lastWord = parts[lastWordIndex];
            
            if (/^[A-Z]\.$/.test(lastWord)) {
                return parts.join(' ');
            }
            
            var originalWords = name.split(/\s+/);
            if (originalWords[lastWordIndex]) {
                var firstLetter = originalWords[lastWordIndex].charAt(0);
                parts[lastWordIndex] = firstLetter + '.';
            } else {
                var firstLetter = lastWord.charAt(0);
                parts[lastWordIndex] = firstLetter + '.';
            }
            return parts.join(' ');
        }
        
        return truncated;
    }

    function getPreviewData() {
        const isCustom = document.getElementById('bibCustomRangeMode') && document.getElementById('bibCustomRangeMode').checked;
        if (isCustom) {
            const customFromVal = document.getElementById('bibCustomFrom').value || '1';
            const autoFormatNumber = document.getElementById('bibAutoFormatNumber')?.checked ?? true;
            const prefixVal = autoFormatNumber ? (document.getElementById('bibPrefix').value || '') : '';
            const paddedTo = document.getElementById('bibCustomTo').value || '1';
            
            const padLength = paddedTo.length;
            const bibNum = prefixVal + String(customFromVal).padStart(padLength, '0');
            
            return {
                '[EC]': 'Emergency contact: - - -',
                '{emergency_contact}': 'Emergency contact: - - -',
                '[E#]': '-',
                '{emergency_contact_number}': '-',
                '[EN]': '-',
                '{emergency_contact_name}': '-',
                '#': bibNum,
                '{bib_number}': bibNum,
                '{full_bib}': bibNum,
                '[N]': '-',
                '{name}': '-',
                '[C]': '-',
                '{category}': '-',
                '[G]': '-',
                '{gender}': '-',
                '[B]': '-',
                '{blood_type}': '-',
                '[GR]': '-',
                '{age_group}': '-',
                '[KP]': '-',
                '{coupon_code}': '-'
            };
        }

        if (window.currentParticipantsList && window.currentParticipantsList.length > 0) {
            const index = window.activeParticipantIndex || 0;
            const data = window.currentParticipantsList[index];
            if (data) {
                const overrides = window.bibOverrides[data.id] || {};
                
                const hasOverrideName = overrides.name !== undefined;
                var rawName = hasOverrideName ? String(overrides.name) : String(data.name || '-');
                rawName = rawName.trim() === '' ? '-' : rawName.trim();
                const autoFormatName = document.getElementById('bibAutoFormatName')?.checked ?? false;
                var maxLen = parseInt(document.getElementById('bibMaxNameLength')?.value || '0', 10) || 0;
                if (rawName !== '-' && !hasOverrideName && autoFormatName && maxLen > 0) {
                    rawName = formatBibName(rawName, maxLen);
                }
                const name = rawName;
                const category = overrides.category !== undefined ? overrides.category : (data.category || '-');
                const blood_type = overrides.blood_type !== undefined ? overrides.blood_type : (data.blood_type || '-');
                const emergency_contact_number = overrides.emergency_contact_number !== undefined ? overrides.emergency_contact_number : (data.emergency_contact_number || '-');
                const emergency_contact_name = overrides.emergency_contact_name !== undefined ? overrides.emergency_contact_name : (data.emergency_contact_name || '-');
                const age_group = overrides.age_group !== undefined ? overrides.age_group : (data.age_group || '-');
                const coupon_code = overrides.coupon_code !== undefined ? overrides.coupon_code : (data.coupon_code || '-');
                
                let genderVal = '-';
                const gender = overrides.gender !== undefined ? overrides.gender : (data.gender || '');
                if (gender) {
                    const g = gender.toLowerCase().trim();
                    if (['male', 'm', 'laki-laki', 'l', 'men', 'man', 'laki - laki'].includes(g)) {
                        genderVal = 'M';
                    } else if (['female', 'f', 'perempuan', 'p', 'women', 'woman'].includes(g)) {
                        genderVal = 'F';
                    } else {
                        genderVal = gender.charAt(0).toUpperCase();
                    }
                }

                const stripVal = (document.getElementById('bibTakeLast').value || '').trim();
                const prefixVal = document.getElementById('bibPrefix').value || '';
                const autoFormatNumber = document.getElementById('bibAutoFormatNumber')?.checked ?? true;
                const hasOverrideBib = overrides.bib_number !== undefined;
                let rawBibNum = hasOverrideBib ? String(overrides.bib_number) : String(data.bib_number || '-');
                rawBibNum = rawBibNum.trim() === '' ? '-' : rawBibNum.trim();
                let bibNum = rawBibNum;
                const categoryQuota = parseInt(overrides.category_quota !== undefined ? overrides.category_quota : (data.category_quota || 0), 10);

                if (bibNum !== '-' && !hasOverrideBib && autoFormatNumber) {
                    if (stripVal !== '' && !/^\d+$/.test(stripVal)) {
                        // Text-strip mode: remove exact substring (e.g. "PAOLORUNFE-2026-")
                        bibNum = bibNum.replaceAll(stripVal, '');
                    } else if (bibNum.includes('-')) {
                        const parts = bibNum.split('-');
                        bibNum = parts[parts.length - 1];
                    }

                    // Apply quota zero-padding before slicing last N characters
                    if (categoryQuota > 0 && /^\d+$/.test(bibNum)) {
                        const padLength = String(categoryQuota).length;
                        bibNum = String(bibNum).padStart(padLength, '0');
                    }

                    if (stripVal !== '' && /^\d+$/.test(stripVal)) {
                        const numChars = parseInt(stripVal, 10);
                        if (numChars > 0) {
                            bibNum = bibNum.slice(-numChars);
                        }
                    }

                    bibNum = bibNum.trim() === '' ? '-' : prefixVal + bibNum;
                }

                const originalBibNum = String(data.bib_number || '').trim();
                const fullBibNum = originalBibNum !== '' ? originalBibNum : rawBibNum;
                const combinedEmergency = `Emergency contact: ${emergency_contact_name} - ${emergency_contact_number}`;

                return {
                    '[EC]': combinedEmergency,
                    '{emergency_contact}': combinedEmergency,
                    '[E#]': emergency_contact_number,
                    '{emergency_contact_number}': emergency_contact_number,
                    '[EN]': emergency_contact_name,
                    '{emergency_contact_name}': emergency_contact_name,
                    '#': bibNum,
                    '{bib_number}': bibNum,
                    '{full_bib}': fullBibNum,
                    '[N]': name,
                    '{name}': name,
                    '[C]': category,
                    '{category}': category,
                    '[G]': genderVal,
                    '{gender}': genderVal,
                    '[B]': blood_type,
                    '{blood_type}': blood_type,
                    '[GR]': age_group,
                    '{age_group}': age_group,
                    '[KP]': coupon_code,
                    '{coupon_code}': coupon_code
                };
            }
        }

        const stripVal = document.getElementById('bibTakeLast').value;
        const prefixVal = document.getElementById('bibPrefix').value || '';
        const autoFormatNumber = document.getElementById('bibAutoFormatNumber')?.checked ?? true;
        let bibNum = '10234';
        if (autoFormatNumber) {
            if (stripVal) {
                if (/^\d+$/.test(stripVal)) {
                    const numChars = parseInt(stripVal, 10);
                    bibNum = bibNum.slice(-numChars);
                } else {
                    bibNum = bibNum.replace(stripVal, '');
                }
            }
            bibNum = prefixVal + bibNum;
        }

        var dummyName = 'BUDI SANTOSO';
        if ((document.getElementById('bibAutoFormatName')?.checked ?? false)) {
            var dummyMaxLen = parseInt(document.getElementById('bibMaxNameLength').value || 18, 10);
            if (dummyMaxLen > 0) {
                dummyName = formatBibName(dummyName, dummyMaxLen);
            }
        }

        return {
            '[EC]': 'Emergency contact: SITI AMINAH - 08123456789',
            '{emergency_contact}': 'Emergency contact: SITI AMINAH - 08123456789',
            '[E#]': '08123456789',
            '{emergency_contact_number}': '08123456789',
            '[EN]': 'SITI AMINAH',
            '{emergency_contact_name}': 'SITI AMINAH',
            '#': bibNum,
            '{bib_number}': bibNum,
            '{full_bib}': '10234',
            '[N]': dummyName,
            '{name}': dummyName,
            '[C]': '10K',
            '{category}': '10K',
            '[G]': 'M',
            '{gender}': 'M',
            '[B]': 'O',
            '{blood_type}': 'O',
            '[GR]': 'Umum',
            '{age_group}': 'Umum',
            '[KP]': 'DISCOUNT10',
            '{coupon_code}': 'DISCOUNT10'
        };
    }

    function toggleBibPreview() {
        if (!bibCanvas) return;
        const isPreview = document.getElementById('bibPreviewData').checked;
        const data = getPreviewData();

        bibCanvas.getObjects('text').forEach(obj => {
            if (isPreview) {
                if (!obj.originalText) {
                    obj.originalText = obj.text;
                }
                let txt = obj.originalText;
                for (const [placeholder, val] of Object.entries(data)) {
                    txt = txt.replaceAll(placeholder, val);
                }
                obj.set({ text: txt });
            } else {
                if (obj.originalText) {
                    obj.set({ text: obj.originalText });
                }
            }
        });
        bibCanvas.getObjects().filter(obj => obj.isQrCode).forEach(obj => {
            const qrValue = isPreview ? String(data['{full_bib}'] || data['#'] || '10234') : '[qr]';
            const newUrl = createQrDataUrl(qrValue);
            const currentScaleX = obj.scaleX;
            const currentScaleY = obj.scaleY;
            obj.setSrc(newUrl, () => {
                obj.set({ scaleX: currentScaleX, scaleY: currentScaleY });
                obj.setCoords();
                bibCanvas.requestRenderAll();
            });
        });
        bibCanvas.renderAll();
    }

    function updateBibPreviewIfActive() {
        const previewCheckbox = document.getElementById('bibPreviewData');
        if (previewCheckbox && previewCheckbox.checked) {
            toggleBibPreview();
        }
    }

    // ==========================================
    // DOORPRIZE DRAW SYSTEM
    // ==========================================
    window.doorprizeParticipants = [];
    window.doorprizeInterval = null;
    window.doorprizeIsSpinning = false;
    window.doorprizeWinners = [];
    const eventIdForStorage = "{{ $event->id }}";

    window.openDoorprizeModal = function() {
        document.getElementById('doorprizeModal').classList.remove('hidden');
        renderDoorprizeWinnersList();
        
        if (window.doorprizeParticipants.length === 0) {
            const btnStart = document.getElementById('btnStartDoorprize');
            const totalPaidEl = document.getElementById('doorprizeTotalPaid');
            if (btnStart) {
                btnStart.disabled = true;
                btnStart.classList.add('opacity-50', 'cursor-not-allowed');
                btnStart.innerHTML = `<span>⏳ Loading Data...</span>`;
            }
            if (totalPaidEl) totalPaidEl.textContent = 'Loading...';
            
            fetch("{{ route('eo.events.participants.doorprize-list', $event) }}")
                .then(response => response.json())
                .then(res => {
                    if (res.success) {
                        window.doorprizeParticipants = res.data || [];
                        if (totalPaidEl) totalPaidEl.textContent = window.doorprizeParticipants.length;
                        
                        if (window.doorprizeParticipants.length > 0) {
                            if (btnStart) {
                                btnStart.disabled = false;
                                btnStart.classList.remove('opacity-50', 'cursor-not-allowed');
                                btnStart.innerHTML = `<span class="text-base">▶</span> Start Draw`;
                            }
                        } else {
                            if (btnStart) {
                                btnStart.innerHTML = `<span>Tidak ada data Paid</span>`;
                            }
                        }
                    } else {
                        alert('Gagal mengambil data peserta: ' + (res.message || 'Error'));
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Gagal mengambil data peserta.');
                });
        } else {
            const totalPaidEl = document.getElementById('doorprizeTotalPaid');
            if (totalPaidEl) totalPaidEl.textContent = window.doorprizeParticipants.length;
        }
    };

    window.closeDoorprizeModal = function() {
        if (window.doorprizeIsSpinning) {
            window.stopDoorprizeDraw();
        }
        document.getElementById('doorprizeModal').classList.add('hidden');
    };

    window.startDoorprizeDraw = function() {
        if (window.doorprizeIsSpinning) return;
        
        let pool = [...window.doorprizeParticipants];
        const excludeWinners = document.getElementById('doorprizeExcludeWinners').checked;
        
        if (excludeWinners) {
            const winnersKeys = getDoorprizeWinnersFromStorage().map(w => w.id);
            pool = pool.filter(p => !winnersKeys.includes(p.id));
        }
        
        if (pool.length === 0) {
            alert('Semua peserta paid sudah terpilih atau kolam undian kosong!');
            return;
        }
        
        window.doorprizeIsSpinning = true;
        
        // UI Adjustments
        document.getElementById('doorprizePlaceholder').classList.add('hidden');
        document.getElementById('doorprizeWinner').classList.add('hidden');
        document.getElementById('doorprizeLiveSpin').classList.remove('hidden');
        
        const board = document.getElementById('doorprizeDrawBoard');
        board.classList.add('glow-pink');
        board.classList.remove('glow-green');
        
        const btnStart = document.getElementById('btnStartDoorprize');
        const btnStop = document.getElementById('btnStopDoorprize');
        
        btnStart.disabled = true;
        btnStart.classList.add('opacity-50', 'cursor-not-allowed');
        
        btnStop.disabled = false;
        btnStop.classList.remove('bg-slate-800', 'text-slate-500', 'cursor-not-allowed');
        btnStop.classList.add('bg-red-600', 'hover:bg-red-500', 'text-white', 'shadow-lg', 'shadow-red-600/20');
        
        const liveBib = document.getElementById('liveBib');
        const liveName = document.getElementById('liveName');
        
        window.doorprizeInterval = setInterval(() => {
            const randIdx = Math.floor(Math.random() * pool.length);
            const candidate = pool[randIdx];
            if (candidate) {
                liveBib.textContent = candidate.bib_number || '0000';
                liveName.textContent = candidate.name || '---';
            }
        }, 50);
    };

    window.stopDoorprizeDraw = function() {
        if (!window.doorprizeIsSpinning) return;
        
        clearInterval(window.doorprizeInterval);
        window.doorprizeIsSpinning = false;
        
        let pool = [...window.doorprizeParticipants];
        const excludeWinners = document.getElementById('doorprizeExcludeWinners').checked;
        if (excludeWinners) {
            const winnersKeys = getDoorprizeWinnersFromStorage().map(w => w.id);
            pool = pool.filter(p => !winnersKeys.includes(p.id));
        }
        
        if (pool.length === 0) {
            alert('Undian tidak valid.');
            return;
        }
        
        const finalWinner = pool[Math.floor(Math.random() * pool.length)];
        
        // Show Winner Detail
        document.getElementById('doorprizeLiveSpin').classList.add('hidden');
        document.getElementById('doorprizeWinner').classList.remove('hidden');
        
        const board = document.getElementById('doorprizeDrawBoard');
        board.classList.remove('glow-pink');
        board.classList.add('glow-green');
        
        document.getElementById('winnerBib').textContent = finalWinner.bib_number || '-';
        document.getElementById('winnerName').textContent = finalWinner.name || '-';
        document.getElementById('winnerPhone').textContent = finalWinner.phone || '-';
        
        const fullAddr = [finalWinner.address, finalWinner.city, finalWinner.province]
            .filter(part => part && part.trim() !== '')
            .join(', ') || '-';
        document.getElementById('winnerAddress').textContent = fullAddr;
        document.getElementById('winnerAddress').setAttribute('title', fullAddr);
        
        // Action Controls Reset
        const btnStart = document.getElementById('btnStartDoorprize');
        const btnStop = document.getElementById('btnStopDoorprize');
        
        btnStart.disabled = false;
        btnStart.classList.remove('opacity-50', 'cursor-not-allowed');
        
        btnStop.disabled = true;
        btnStop.classList.remove('bg-red-600', 'hover:bg-red-500', 'text-white', 'shadow-lg', 'shadow-red-600/20');
        btnStop.classList.add('bg-slate-800', 'text-slate-500', 'cursor-not-allowed');
        
        // Save Winner to Local Storage
        saveWinnerToStorage(finalWinner);
        renderDoorprizeWinnersList();
        
        // Celebration visual pulse
        const winnerBlock = document.getElementById('doorprizeWinner');
        winnerBlock.classList.remove('animate-bounce-short');
        void winnerBlock.offsetWidth; // Trigger reflow
        winnerBlock.classList.add('animate-bounce-short');
    };

    function getDoorprizeWinnersFromStorage() {
        const key = 'doorprize_winners_' + eventIdForStorage;
        const stored = localStorage.getItem(key);
        return stored ? JSON.parse(stored) : [];
    }

    function saveWinnerToStorage(winner) {
        const key = 'doorprize_winners_' + eventIdForStorage;
        const list = getDoorprizeWinnersFromStorage();
        
        // Avoid duplicate entry if same ID somehow gets added
        if (!list.some(w => w.id === winner.id)) {
            list.push({
                id: winner.id,
                bib_number: winner.bib_number || '-',
                name: winner.name || '-',
                phone: winner.phone || '-',
                address: [winner.address, winner.city, winner.province]
                    .filter(part => part && part.trim() !== '')
                    .join(', ') || '-',
                drawn_at: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
            });
            localStorage.setItem(key, JSON.stringify(list));
        }
    }

    window.clearDoorprizeWinners = function() {
        if (confirm('Apakah Anda yakin ingin menghapus semua history pemenang doorprize untuk event ini?')) {
            const key = 'doorprize_winners_' + eventIdForStorage;
            localStorage.removeItem(key);
            renderDoorprizeWinnersList();
        }
    };

    function renderDoorprizeWinnersList() {
        const list = getDoorprizeWinnersFromStorage();
        const container = document.getElementById('doorprizeWinnerList');
        if (!container) return;
        
        if (list.length === 0) {
            container.innerHTML = `<div class="text-xs text-slate-500 text-center py-8">Belum ada pemenang yang ditarik.</div>`;
            return;
        }
        
        let html = '';
        list.slice().reverse().forEach((w, index) => {
            html += `
            <div class="bg-slate-900 border border-slate-800 rounded-xl p-3 flex flex-col gap-1.5 transition hover:border-slate-700">
                <div class="flex justify-between items-center">
                    <span class="text-[10px] bg-pink-500/10 text-pink-400 border border-pink-500/20 px-1.5 py-0.5 rounded font-bold">BIB ${w.bib_number}</span>
                    <span class="text-[10px] text-slate-500 font-medium">${w.drawn_at}</span>
                </div>
                <div class="text-xs font-bold text-slate-200 truncate" title="${w.name}">${w.name}</div>
                <div class="text-[10px] text-slate-400 flex flex-col gap-0.5 mt-0.5 border-t border-slate-800/60 pt-1.5">
                    <span class="truncate">📞 ${w.phone}</span>
                    <span class="truncate" title="${w.address}">📍 ${w.address}</span>
                </div>
            </div>`;
        });
        container.innerHTML = html;
    }

    window.exportDoorprizeWinners = function() {
        const list = getDoorprizeWinnersFromStorage();
        if (list.length === 0) {
            alert('Belum ada pemenang untuk di-export.');
            return;
        }
        
        let csvContent = "data:text/csv;charset=utf-8,";
        csvContent += "No,BIB Number,Name,Phone,Address,Drawn At\n";
        
        list.forEach((w, idx) => {
            const row = [
                idx + 1,
                `"${w.bib_number}"`,
                `"${w.name.replace(/"/g, '""')}"`,
                `"${w.phone}"`,
                `"${w.address.replace(/"/g, '""')}"`,
                `"${w.drawn_at}"`
            ].join(",");
            csvContent += row + "\n";
        });
        
        const encodedUri = encodeURI(csvContent);
        const link = document.createElement("a");
        link.setAttribute("href", encodedUri);
        link.setAttribute("download", "Doorprize_Winners_" + "{{ Str::slug($event->name) }}" + "_" + new Date().toISOString().slice(0,10) + ".csv");
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    };

    window.isBibEligibleParticipant = function(p) {
        if (!p) return false;
        const pay = String(p.payment_status || '').toLowerCase();
        const paidOk = ['paid', 'settlement', 'capture'].includes(pay);
        const approvedOk = Boolean(p.isApproved === true || p.isApproved === 1 || p.isApproved === '1');
        const statusStr = String(p.status || '').toLowerCase();
        return paidOk && approvedOk && statusStr !== 'cancelled' && statusStr !== 'rejected';
    };

    window.fetchBibEligibleParticipants = function(targetParticipantId = null) {
        const badgeEl = document.getElementById('bibEligibleCountBadge');
        const catFilterEl = document.getElementById('bibModalCategoryFilter');
        const categoryId = catFilterEl ? catFilterEl.value : '';
        if (badgeEl) {
            badgeEl.textContent = 'Memuat data Paid & Approved...';
        }

        const url = new URL(`{{ route('eo.events.participants.bib-list', $event) }}`, window.location.origin);
        if (categoryId) {
            url.searchParams.set('category_id', categoryId);
        }

        return fetch(url.toString(), { headers: { 'Accept': 'application/json' } })
            .then(r => r.json())
            .then(res => {
                if (res && res.success && Array.isArray(res.data)) {
                    window.currentParticipantsList = res.data;
                    if (badgeEl) {
                        badgeEl.textContent = `${res.data.length} Peserta Siap Cetak (Paid & Approved)`;
                    }
                    const isCustom = document.getElementById('bibCustomRangeMode')?.checked;
                    const simTotalEl = document.getElementById('bibImpSimTotal');
                    if (!isCustom && simTotalEl) {
                        simTotalEl.value = String(Math.max(1, res.data.length));
                    }
                    let targetIdx = 0;
                    if (targetParticipantId) {
                        const found = res.data.findIndex(item => Number(item.id) === Number(targetParticipantId));
                        if (found !== -1) targetIdx = found;
                    }
                    window.loadBibParticipant(targetIdx);
                    if (typeof window.renderBibImpositionPreview === 'function') {
                        window.renderBibImpositionPreview();
                    }
                }
            })
            .catch(err => {
                console.error('Failed loading BIB participants list:', err);
                if (badgeEl) {
                    badgeEl.textContent = `${window.currentParticipantsList.length} Peserta (Paid & Approved)`;
                }
            });
    };

    window.onBibModalCategoryChange = function() {
        window.activeParticipantIndex = 0;
        window.fetchBibEligibleParticipants();
    };

    window.onBibModalQuickSearch = function(query) {
        const q = String(query || '').trim().toLowerCase();
        if (!q || !window.currentParticipantsList || window.currentParticipantsList.length === 0) return;
        const idx = window.currentParticipantsList.findIndex(p => {
            const ov = (window.bibOverrides && window.bibOverrides[p.id]) ? window.bibOverrides[p.id] : {};
            const nameMatch = (p.name && p.name.toLowerCase().includes(q)) || (p.full_name && p.full_name.toLowerCase().includes(q)) || (ov.name && String(ov.name).toLowerCase().includes(q));
            const bibMatch = (p.bib_number && String(p.bib_number).toLowerCase().includes(q)) || (ov.bib_number && String(ov.bib_number).toLowerCase().includes(q));
            return Boolean(nameMatch || bibMatch);
        });
        if (idx !== -1) {
            window.loadBibParticipant(idx);
        }
    };

    window.getSafeBibCanvasMaxWidth = function() {
        const container = document.getElementById('bibCanvasContainer');
        const rawW = container ? (container.clientWidth - 32) : 680;
        const viewportCap = Math.max(280, Math.floor(window.innerWidth * (window.innerWidth >= 1024 ? 0.56 : 0.84)));
        return Math.max(280, Math.min(rawW > 0 ? rawW : viewportCap, viewportCap, 820));
    };

    function openBibModal(targetParticipantId = null) {
        const storedOverrides = loadBibOverridesFromStorage();
        if (storedOverrides !== null) {
            window.bibOverrides = storedOverrides;
        }

        document.getElementById('bibModal').classList.remove('hidden');
        document.body.style.overflow = 'hidden';
        
        const customModeCheckbox = document.getElementById('bibCustomRangeMode');
        if (customModeCheckbox) {
            customModeCheckbox.checked = false;
            toggleCustomRangeMode();
        }
        
        // Initial quick fallback from DOM filtered strictly to Paid & Approved, then immediately fetch full server list
        const list = [];
        const rows = document.querySelectorAll('#participantsTableBody tr[data-json]');
        rows.forEach(function(row) {
            try {
                const parsed = JSON.parse(row.getAttribute('data-json'));
                if (window.isBibEligibleParticipant(parsed)) {
                    list.push(parsed);
                }
            } catch(e) {
                console.error("Error parsing row json:", e);
            }
        });
        window.currentParticipantsList = list;
        
        if (!bibCanvas) {
            bibCanvas = new fabric.Canvas('bibCanvas', {
                width: window.getSafeBibCanvasMaxWidth(),
                height: 400
            });
            
            bibCanvas.on('selection:created', onBibObjectSelected);
            bibCanvas.on('selection:updated', onBibObjectSelected);
            bibCanvas.on('selection:cleared', onBibObjectCleared);
            bibCanvas.on('object:modified', onBibObjectModified);
            bibCanvas.on('object:moving', onBibObjectMoving);

            const bibTakeLastInput = document.getElementById('bibTakeLast');
            if (bibTakeLastInput) {
                bibTakeLastInput.addEventListener('input', updateBibPreviewIfActive);
            }
            const bibPrefixInput = document.getElementById('bibPrefix');
            if (bibPrefixInput) {
                bibPrefixInput.addEventListener('input', updateBibPreviewIfActive);
            }
            const bibMaxNameLengthInput = document.getElementById('bibMaxNameLength');
            if (bibMaxNameLengthInput) {
                bibMaxNameLengthInput.addEventListener('input', updateBibPreviewIfActive);
            }
            if (typeof window.onBibNumberFormatModeChange === 'function') {
                window.onBibNumberFormatModeChange();
            }
            if (typeof window.onBibNameFormatModeChange === 'function') {
                window.onBibNameFormatModeChange();
            }

            setTimeout(function() {
                loadBibPreset(true);
                window.fetchBibEligibleParticipants(targetParticipantId);
                if (typeof window.onBibImpositionChange === 'function') window.onBibImpositionChange();
                preloadBibFonts();
            }, 100);
        } else {
            window.fetchBibEligibleParticipants(targetParticipantId);
            if (typeof window.onBibImpositionChange === 'function') window.onBibImpositionChange();
            preloadBibFonts();
        }
    }

    function closeBibModal() {
        document.getElementById('bibModal').classList.add('hidden');
        document.body.style.overflow = '';
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('bibModal');
            if (modal && !modal.classList.contains('hidden')) {
                closeBibModal();
            }
        }
    });

    document.getElementById('bibBackgroundImage').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (!file) return;

        const reader = new FileReader();
        reader.onload = function(f) {
            const data = f.target.result;
            bibImageBase64 = data;
            
            fabric.Image.fromURL(data, function(img) {
                const containerWidth = window.getSafeBibCanvasMaxWidth ? window.getSafeBibCanvasMaxWidth() : 680;
                let scale = containerWidth / img.width;
                if (scale > 1) scale = 1;
                
                const w = img.width * scale;
                const h = img.height * scale;
                
                bibCanvas.setWidth(w);
                bibCanvas.setHeight(h);
                
                bibCanvas.setBackgroundImage(img, bibCanvas.renderAll.bind(bibCanvas), {
                    scaleX: scale,
                    scaleY: scale
                });
                
                document.getElementById('bibCanvasPlaceholder').style.display = 'none';
            });
        };
        reader.readAsDataURL(file);
    });

    function addBibText(textValue, initialFontSize = 40) {
        if (!bibCanvas) return;
        const text = new fabric.Text(textValue, {
            left: Math.round(bibCanvas.width / 2),
            top: Math.round(bibCanvas.height / 2),
            fontFamily: 'Helvetica',
            fontSize: initialFontSize,
            fill: '#000000',
            fontWeight: 'bold',
            fontStyle: 'normal',
            originX: 'center',
            originY: 'center',
            textAlign: 'center',
            cornerSize: 12,
            transparentCorners: false
        });
        text.originalText = textValue;

        const previewCheckbox = document.getElementById('bibPreviewData');
        if (previewCheckbox && previewCheckbox.checked) {
            const data = getPreviewData();
            let txt = textValue;
            for (const [placeholder, val] of Object.entries(data)) {
                txt = txt.replaceAll(placeholder, val);
            }
            text.set({ text: txt });
        }

        bibCanvas.add(text);
        bibCanvas.setActiveObject(text);
    }

    function createQrDataUrl(text, size = 200) {
        const tempDiv = document.createElement('div');
        tempDiv.style.position = 'fixed';
        tempDiv.style.left = '-9999px';
        tempDiv.style.top = '-9999px';
        document.body.appendChild(tempDiv);

        new QRCode(tempDiv, {
            text: String(text || '[qr]'),
            width: size,
            height: size,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });

        const qrCanvas = tempDiv.querySelector('canvas');
        const padding = 12;
        const outCanvas = document.createElement('canvas');
        outCanvas.width = size + padding * 2;
        outCanvas.height = size + padding * 2;
        const ctx = outCanvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, outCanvas.width, outCanvas.height);

        if (qrCanvas) {
            ctx.drawImage(qrCanvas, padding, padding, size, size);
        }

        const dataUrl = outCanvas.toDataURL('image/png');
        document.body.removeChild(tempDiv);
        return dataUrl;
    }

    function addBibQr(opts = null) {
        if (!bibCanvas) return;

        const previewCheckbox = document.getElementById('bibPreviewData');
        let qrValue = '[qr]';
        if (previewCheckbox && previewCheckbox.checked) {
            const data = getPreviewData();
            qrValue = String(data['{full_bib}'] || data['#'] || '10234');
        }

        const dataUrl = createQrDataUrl(qrValue);
        fabric.Image.fromURL(dataUrl, function(img) {
            const targetSize = (opts && opts.size) ? parseFloat(opts.size) : 90;
            const scale = targetSize / (img.width || 224);

            img.set({
                left: (opts && opts.left !== undefined) ? opts.left : (bibCanvas.width / 2),
                top: (opts && opts.top !== undefined) ? opts.top : (bibCanvas.height / 2),
                originX: (opts && opts.originX) || 'center',
                originY: (opts && opts.originY) || 'center',
                scaleX: scale,
                scaleY: scale,
                angle: (opts && opts.angle) || 0,
                cornerSize: 12,
                transparentCorners: false,
                lockUniScaling: true
            });
            img.setControlsVisibility({ mt: false, mb: false, ml: false, mr: false });
            img.isQrCode = true;
            img.originalText = '[qr]';

            bibCanvas.add(img);
            if (!opts) {
                bibCanvas.setActiveObject(img);
            }
            bibCanvas.renderAll();
        });
    }

    const textSettingsPanel = document.getElementById('bibTextSettings');
    const fontSizeInput = document.getElementById('bibFontSize');
    const fontColorInput = document.getElementById('bibFontColor');
    const fontBoldBtn = document.getElementById('bibFontBold');
    const fontItalicBtn = document.getElementById('bibFontItalic');
    const fontFamilyInput = document.getElementById('bibFontFamily');
    const alignLeftBtn = document.getElementById('bibAlignLeft');
    const alignCenterBtn = document.getElementById('bibAlignCenter');
    const posXInput = document.getElementById('bibPosX');
    const posYInput = document.getElementById('bibPosY');

    function onBibObjectSelected(e) {
        const obj = e.selected ? e.selected[0] : e.target;
        if (obj && obj.isQrCode) {
            textSettingsPanel.classList.remove('hidden');
            fontSizeInput.value = Math.round(obj.getScaledWidth());
            posXInput.value = Math.round(obj.left);
            posYInput.value = Math.round(obj.top);
            return;
        }
        if (obj && obj.type === 'text') {
            textSettingsPanel.classList.remove('hidden');
            fontSizeInput.value = Math.round(obj.fontSize * obj.scaleX);
            fontColorInput.value = obj.fill;
            posXInput.value = Math.round(obj.left);
            posYInput.value = Math.round(obj.top);
            const displayFont = obj.customFontFamily || obj.fontFamily;
            if (fontFamilyInput.querySelector(`option[value="${displayFont}"]`)) {
                fontFamilyInput.value = displayFont;
            } else if (fontFamilyInput.querySelector(`option[value="${obj.fontFamily}"]`)) {
                fontFamilyInput.value = obj.fontFamily;
            }
            if (obj.fontWeight === 'bold' || obj.fontWeight === 700 || obj.fontWeight === 800) {
                fontBoldBtn.classList.add('bg-slate-700');
            } else {
                fontBoldBtn.classList.remove('bg-slate-700');
            }
            if (obj.fontStyle === 'italic') {
                fontItalicBtn.classList.add('bg-slate-700');
            } else {
                fontItalicBtn.classList.remove('bg-slate-700');
            }
            if (obj.originX === 'left') {
                alignLeftBtn.classList.add('bg-slate-700');
                alignCenterBtn.classList.remove('bg-slate-700');
            } else {
                alignLeftBtn.classList.remove('bg-slate-700');
                alignCenterBtn.classList.add('bg-slate-700');
            }
        }
    }

    function onBibObjectCleared() {
        textSettingsPanel.classList.add('hidden');
    }

    function onBibObjectModified(e) {
        const obj = e.target;
        if (obj && obj.isQrCode) {
            fontSizeInput.value = Math.round(obj.getScaledWidth());
            posXInput.value = Math.round(obj.left);
            posYInput.value = Math.round(obj.top);
            return;
        }
        if (obj && obj.type === 'text') {
            fontSizeInput.value = Math.round(obj.fontSize * obj.scaleX);
            posXInput.value = Math.round(obj.left);
            posYInput.value = Math.round(obj.top);
        }
    }

    function onBibObjectMoving(e) {
        const obj = e.target;
        if (obj && (obj.type === 'text' || obj.isQrCode)) {
            posXInput.value = Math.round(obj.left);
            posYInput.value = Math.round(obj.top);
        }
    }

    fontSizeInput.addEventListener('input', function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && obj.isQrCode) {
            const targetSize = Math.max(20, parseInt(this.value, 10) || 90);
            const scale = targetSize / (obj.width || 224);
            obj.set({ scaleX: scale, scaleY: scale });
            bibCanvas.renderAll();
            return;
        }
        if (obj && obj.type === 'text') {
            obj.set({ fontSize: parseInt(this.value, 10), scaleX: 1, scaleY: 1 });
            bibCanvas.renderAll();
        }
    });

    fontColorInput.addEventListener('input', function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && obj.type === 'text') {
            obj.set({ fill: this.value });
            bibCanvas.renderAll();
        }
    });

    posXInput.addEventListener('input', function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && (obj.type === 'text' || obj.isQrCode)) {
            obj.set({ left: parseFloat(this.value) || 0 });
            bibCanvas.renderAll();
        }
    });

    posYInput.addEventListener('input', function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && (obj.type === 'text' || obj.isQrCode)) {
            obj.set({ top: parseFloat(this.value) || 0 });
            bibCanvas.renderAll();
        }
    });

    fontFamilyInput.addEventListener('change', async function() {
        const obj = bibCanvas.getActiveObject();
        if (!obj || obj.type !== 'text') return;

        const selectedFont = this.value;
        let family = selectedFont;
        let weight = fontBoldBtn.classList.contains('bg-slate-700') ? 'bold' : 'normal';
        let customFamily = selectedFont;

        if (selectedFont === 'Montserrat ExtraBold') {
            family = 'Montserrat';
            weight = 800;
            customFamily = 'Montserrat ExtraBold';
        } else if (selectedFont === 'Anton' || selectedFont === 'Bebas Neue') {
            // Display fonts only have regular (400) weight
            weight = 'normal';
            fontBoldBtn.classList.remove('bg-slate-700');
        }

        const canvasFontFamily = (family === 'Courier') ? 'Courier New' : family;

        obj.set({
            fontFamily: canvasFontFamily,
            fontWeight: weight,
            customFontFamily: customFamily,
            dirty: true
        });

        if (document.fonts && document.fonts.load && ['Montserrat', 'Anton', 'Bebas Neue'].includes(family)) {
            const loadWeight = weight === 'bold' ? '700' : (weight === 800 ? '800' : '400');
            try {
                await document.fonts.load(`${loadWeight} 40px "${family}"`);
            } catch (e) {}
        }

        refreshBibCanvasFonts(canvasFontFamily);
    });

    fontBoldBtn.addEventListener('click', async function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && obj.type === 'text') {
            const isBold = obj.fontWeight === 'bold' || obj.fontWeight === 700 || obj.fontWeight === 800;
            const nextWeight = isBold ? 'normal' : 'bold';
            obj.set({ fontWeight: nextWeight, dirty: true });
            if (isBold) {
                this.classList.remove('bg-slate-700');
            } else {
                this.classList.add('bg-slate-700');
            }
            if (document.fonts && document.fonts.load && obj.fontFamily === 'Montserrat') {
                try {
                    await document.fonts.load(`${nextWeight === 'bold' ? '700' : '400'} 40px "Montserrat"`);
                } catch (e) {}
            }
            refreshBibCanvasFonts(obj.fontFamily);
        }
    });

    fontItalicBtn.addEventListener('click', function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && obj.type === 'text') {
            const isItalic = obj.fontStyle === 'italic';
            obj.set({ fontStyle: isItalic ? 'normal' : 'italic' });
            if (isItalic) {
                this.classList.remove('bg-slate-700');
            } else {
                this.classList.add('bg-slate-700');
            }
            bibCanvas.renderAll();
        }
    });

    alignLeftBtn.addEventListener('click', function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && obj.type === 'text') {
            if (obj.originX !== 'left') {
                const center = obj.getCenterPoint();
                obj.set({ originX: 'left', textAlign: 'left' });
                obj.setPositionByOrigin(center, 'center', 'center');
                bibCanvas.renderAll();
            }
            this.classList.add('bg-slate-700');
            alignCenterBtn.classList.remove('bg-slate-700');
        }
    });

    alignCenterBtn.addEventListener('click', function() {
        const obj = bibCanvas.getActiveObject();
        if (obj && obj.type === 'text') {
            if (obj.originX !== 'center') {
                const center = obj.getCenterPoint();
                obj.set({ originX: 'center', textAlign: 'center' });
                obj.setPositionByOrigin(center, 'center', 'center');
                posXInput.value = Math.round(obj.left);
                posYInput.value = Math.round(obj.top);
                obj.setCoords();
                bibCanvas.renderAll();
            }
            this.classList.add('bg-slate-700');
            alignLeftBtn.classList.remove('bg-slate-700');
        }
    });

    const centerHorizBtn = document.getElementById('bibCenterHorizontal');
    const centerVertBtn = document.getElementById('bibCenterVertical');

    if (centerHorizBtn) {
        centerHorizBtn.addEventListener('click', function() {
            if (!bibCanvas) return;
            const obj = bibCanvas.getActiveObject();
            if (!obj || (obj.type !== 'text' && !obj.isQrCode)) return;

            const centerX = Math.round(bibCanvas.width / 2);
            if (obj.type === 'text') {
                const prevCenterY = obj.getCenterPoint().y;
                obj.set({ originX: 'center', textAlign: 'center', left: centerX });
                if (obj.originY !== 'center') {
                    obj.set({ originY: 'center', top: Math.round(prevCenterY) });
                    posYInput.value = Math.round(obj.top);
                }
                alignCenterBtn.classList.add('bg-slate-700');
                alignLeftBtn.classList.remove('bg-slate-700');
            } else {
                obj.set({ originX: 'center', left: centerX });
            }
            obj.setCoords();
            posXInput.value = Math.round(obj.left);
            bibCanvas.requestRenderAll();
        });
    }

    if (centerVertBtn) {
        centerVertBtn.addEventListener('click', function() {
            if (!bibCanvas) return;
            const obj = bibCanvas.getActiveObject();
            if (!obj || (obj.type !== 'text' && !obj.isQrCode)) return;

            const centerY = Math.round(bibCanvas.height / 2);
            const prevCenterX = obj.getCenterPoint().x;
            if (obj.originX !== 'center' && obj.originX !== 'left') {
                obj.set({ originX: 'center', left: Math.round(prevCenterX) });
            }
            obj.set({ originY: 'center', top: centerY });
            obj.setCoords();
            posXInput.value = Math.round(obj.left);
            posYInput.value = Math.round(obj.top);
            bibCanvas.requestRenderAll();
        });
    }

    function deleteSelectedBibText() {
        const obj = bibCanvas.getActiveObject();
        if (obj) {
            bibCanvas.remove(obj);
            textSettingsPanel.classList.add('hidden');
        }
    }

    async function saveBibCheckSettings(btn) {
        const takeLast = document.getElementById('bibTakeLast').value || '';
        const prefix = document.getElementById('bibPrefix').value || '';
        const maxNameLength = parseInt(document.getElementById('bibMaxNameLength')?.value || '18', 10) || 18;
        const originalText = btn.textContent;
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';

        const payload = {
            take_last: takeLast,
            prefix: prefix,
            max_name_length: maxNameLength,
        };

        if (bibImageBase64 && bibCanvas) {
            payload.image_base64 = bibImageBase64;
            payload.canvas_width = bibCanvas.width;
            payload.canvas_height = bibCanvas.height;
            payload.texts = bibCanvas.getObjects('text').map(obj => ({
                text: obj.originalText || obj.text,
                left: obj.left,
                top: obj.top,
                fontSize: obj.fontSize * obj.scaleX,
                fill: obj.fill,
                fontFamily: obj.customFontFamily || obj.fontFamily,
                fontWeight: obj.fontWeight,
                fontStyle: obj.fontStyle || 'normal',
                originX: obj.originX,
                originY: obj.originY,
                angle: obj.angle || 0
            }));
        }

        try {
            const response = await fetch(@json(route('eo.events.participants.bib-check-settings', $event->id)), {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || ''
                },
                body: JSON.stringify(payload)
            });
            if (response.ok) {
                btn.textContent = 'Tersimpan ke BIB Check';
                setTimeout(() => {
                    btn.textContent = originalText;
                }, 2200);
            } else {
                btn.textContent = 'Gagal menyimpan';
                setTimeout(() => {
                    btn.textContent = originalText;
                }, 2200);
            }
        } catch (e) {
            btn.textContent = 'Gagal menyimpan';
            setTimeout(() => {
                btn.textContent = originalText;
            }, 2200);
        } finally {
            btn.disabled = false;
        }
    }

    function generateBibPdf(btn, isSingle = false, previewFirstSheetOnly = false) {
        if (!bibImageBase64) {
            alert('Silakan upload background gambar BIB terlebih dahulu.');
            return;
        }

        // Auto save preset silently
        saveBibPreset(true);

        const objects = bibCanvas.getObjects().filter(obj => obj.type === 'text' || obj.isQrCode);
        const textElements = objects.map(obj => {
            if (obj.isQrCode) {
                return {
                    type: 'qr',
                    text: '[qr]',
                    left: obj.left,
                    top: obj.top,
                    size: Math.round(obj.getScaledWidth()),
                    fontSize: Math.round(obj.getScaledWidth()),
                    fill: '#000000',
                    fontFamily: 'Helvetica',
                    fontWeight: 'normal',
                    fontStyle: 'normal',
                    originX: obj.originX,
                    originY: obj.originY,
                    angle: obj.angle || 0
                };
            }
            return {
                type: 'text',
                text: obj.originalText || obj.text,
                left: obj.left,
                top: obj.top,
                fontSize: obj.fontSize * obj.scaleX,
                fill: obj.fill,
                fontFamily: obj.customFontFamily || obj.fontFamily,
                fontWeight: obj.fontWeight,
                fontStyle: obj.fontStyle || 'normal',
                originX: obj.originX,
                originY: obj.originY,
                angle: obj.angle
            };
        });

        const impCfg = window.getBibImpositionConfig ? window.getBibImpositionConfig() : {
            paperSize: 'ORIGINAL',
            orientation: 'auto',
            rows: 1,
            cols: 1,
            mode: 'single',
            gapMm: 0,
            cropMarks: false
        };

        const effectiveImposition = isSingle
            ? {
                ...impCfg,
                mode: impCfg.mode === 'step-repeat' ? 'step-repeat' : 'single',
                rows: impCfg.mode === 'step-repeat' ? impCfg.rows : 1,
                cols: impCfg.mode === 'step-repeat' ? impCfg.cols : 1,
                previewFirstSheetOnly: false
            }
            : {
                ...impCfg,
                previewFirstSheetOnly: Boolean(previewFirstSheetOnly)
            };

        const bgScale = bibCanvas.backgroundImage.scaleX;
        const payload = {
            image_base64: bibImageBase64,
            bg_width: bibCanvas.backgroundImage.width,
            bg_height: bibCanvas.backgroundImage.height,
            scale: bgScale,
            texts: textElements,
            take_last: document.getElementById('bibTakeLast').value,
            prefix: document.getElementById('bibPrefix').value,
            auto_format_number: document.getElementById('bibAutoFormatNumber')?.checked ? 1 : 0,
            max_name_length: parseInt(document.getElementById('bibMaxNameLength')?.value || '0', 10) || 0,
            auto_format_name: document.getElementById('bibAutoFormatName')?.checked ? 1 : 0,
            overrides: window.bibOverrides || {},
            imposition: effectiveImposition
        };

        const isCustomMode = document.getElementById('bibCustomRangeMode') && document.getElementById('bibCustomRangeMode').checked;
        if (isCustomMode) {
            const customFromVal = document.getElementById('bibCustomFrom').value;
            if (!customFromVal) {
                alert('Silakan isi nomor BIB mulai dari.');
                return;
            }
            payload.is_custom_range = true;
            payload.custom_from = parseInt(customFromVal, 10);
            
            if (isSingle) {
                payload.custom_to = parseInt(customFromVal, 10);
            } else {
                const customToVal = document.getElementById('bibCustomTo').value;
                if (!customToVal) {
                    alert('Silakan isi nomor BIB sampai dengan.');
                    return;
                }
                payload.custom_to = parseInt(customToVal, 10);
                if (payload.custom_to < payload.custom_from) {
                    alert('Nomor BIB sampai dengan harus lebih besar atau sama dengan mulai dari.');
                    return;
                }
            }
        } else {
            if (isSingle) {
                if (!window.currentParticipantsList || window.currentParticipantsList.length === 0) {
                    alert('Tidak ada data peserta yang aktif.');
                    return;
                }
                const activeParticipant = window.currentParticipantsList[window.activeParticipantIndex];
                if (!activeParticipant) {
                    alert('Peserta aktif tidak ditemukan.');
                    return;
                }
                payload.single_participant_id = activeParticipant.id;
            } else {
                const filtersForm = document.getElementById('filtersForm');
                if (filtersForm) {
                    const formData = new FormData(filtersForm);
                    formData.forEach((value, key) => {
                        if (value !== '' && key !== 'payment_status' && key !== 'approval_status') {
                            payload[key] = value;
                        }
                    });
                }
                const modalCatEl = document.getElementById('bibModalCategoryFilter');
                if (modalCatEl && modalCatEl.value !== '') {
                    payload.category_id = modalCatEl.value;
                }
            }
        }

        const originalText = btn.innerHTML;
        btn.disabled = true;
        const spinnerColor = isSingle ? 'text-white' : 'text-slate-900';
        btn.innerHTML = `<svg class="animate-spin h-5 w-5 ${spinnerColor} inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Memproses PDF...`;

        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '{{ csrf_token() }}';

        fetch(`{{ route('eo.events.participants.print-bib', $event, false) }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrf,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(res => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            if (res.success && res.download_url) {
                const link = document.createElement('a');
                link.href = res.download_url;
                link.download = res.filename || 'BIB.pdf';
                document.body.appendChild(link);
                link.click();
                document.body.removeChild(link);
            } else {
                alert(res.message || 'Gagal menghasilkan PDF');
            }
        })
        .catch(err => {
            btn.disabled = false;
            btn.innerHTML = originalText;
            console.error(err);
            alert('Terjadi kesalahan saat memproses PDF. Jika data sangat besar, coba filter sebagian peserta terlebih dahulu.');
        });
    }

    function initRightClick() {
        var tbody = document.getElementById('participantsTableBody');
        if (tbody) {
            tbody.removeEventListener('contextmenu', handleRowRightClick);
            tbody.addEventListener('contextmenu', handleRowRightClick);
        }
    }
    
    function handleRowRightClick(e) {
        var tr = e.target.closest('tr');
        if (!tr || !tr.hasAttribute('data-json')) return;
        
        e.preventDefault();
        
        try {
            var data = JSON.parse(tr.getAttribute('data-json'));
            if (typeof window.isBibEligibleParticipant === 'function' && !window.isBibEligibleParticipant(data)) {
                alert('Peserta ini belum berstatus Paid & Approved sehingga belum dapat dicetak BIB-nya.');
                return;
            }
            var catFilterEl = document.getElementById('bibModalCategoryFilter');
            if (catFilterEl) catFilterEl.value = '';
            openBibModal(data.id);
        } catch (err) {
            console.error("Right click load failed:", err);
        }
    }
    
    window.openPhotoViewer = function(src) {
        if (!src) return;
        var modal = document.getElementById('photoViewerModal');
        var img = document.getElementById('fullPhotoImg');
        var dl = document.getElementById('fullPhotoDownloadLink');
        if (modal && img) {
            img.src = src;
            if (dl) dl.href = src;
            modal.classList.remove('hidden');
        }
    };

    window.closePhotoViewer = function() {
        var modal = document.getElementById('photoViewerModal');
        var img = document.getElementById('fullPhotoImg');
        if (modal) modal.classList.add('hidden');
        if (img) img.src = '';
    };
    
    initRightClick();
    document.addEventListener('DOMContentLoaded', initRightClick);

    // ====================================================
    // EO OFFLINE REGISTRATION — MIDTRANS HYBRID QRIS / SNAP
    // ====================================================
    (function () {
        var eventPlatformFee = {{ (int) ($event->platform_fee ?? 0) }};
        var csrfToken = '{{ csrf_token() }}';
        var generatePaymentUrlTemplate = @json(route('eo.events.transactions.midtrans-payment', ['event' => $event->slug, 'transaction' => '__TX_ID__']));
        var initialFlashPayload = @json(session('offline_payment_payload'));

        var currentOfflinePayment = null;
        var offlinePollTimer = null;
        var offlineNeedsReloadOnClose = false;
        var loadedSnapScriptUrl = null;

        function formatIdr(amount) {
            return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
        }

        function normalizeWaPhone(phone) {
            var digits = String(phone || '').replace(/\D+/g, '');
            if (!digits) return '';
            if (digits.startsWith('0')) return '62' + digits.slice(1);
            if (!digits.startsWith('62')) return '62' + digits;
            return digits;
        }

        function updateAddParticipantPaymentUi() {
            var checked = document.querySelector('#addParticipantForm input[name="payment_mode"]:checked');
            var mode = checked ? checked.value : 'manual';
            var isMidtrans = (mode === 'midtrans_qris');

            document.querySelectorAll('#addParticipantForm .add-pay-option').forEach(function (card) {
                var cardMode = card.getAttribute('data-pay-card');
                var active = (cardMode === mode);
                card.classList.toggle('border-lime-400', active);
                card.classList.toggle('bg-slate-950', active);
                card.classList.toggle('border-slate-700', !active);
                card.classList.toggle('bg-slate-900', !active);
            });

            var previewBox = document.getElementById('addMidtransFeePreview');
            var submitBtn = document.getElementById('btnAddParticipantSubmit');
            if (previewBox) previewBox.classList.toggle('hidden', !isMidtrans);

            var catSelect = document.getElementById('add_category_id');
            var couponSelect = document.getElementById('add_coupon_id');
            var selectedCatOpt = catSelect ? catSelect.options[catSelect.selectedIndex] : null;
            var basePrice = selectedCatOpt ? Number(selectedCatOpt.getAttribute('data-price') || 0) : 0;

            var discount = 0;
            var selectedCouponOpt = couponSelect ? couponSelect.options[couponSelect.selectedIndex] : null;
            if (selectedCouponOpt && selectedCouponOpt.value) {
                var cType = selectedCouponOpt.getAttribute('data-type') || '';
                var cVal = Number(selectedCouponOpt.getAttribute('data-value') || 0);
                if (cType === 'percent') {
                    discount = Math.round(basePrice * (cVal / 100));
                } else {
                    discount = Math.round(cVal);
                }
                if (discount > basePrice) discount = basePrice;
            }

            var afterDiscount = Math.max(0, basePrice - discount);
            var fee = afterDiscount > 0 ? eventPlatformFee : 0;
            var total = afterDiscount + fee;

            var elBase = document.getElementById('previewTicketPrice');
            var elDiscRow = document.getElementById('previewDiscountRow');
            var elDisc = document.getElementById('previewDiscountAmount');
            var elFee = document.getElementById('previewPlatformFee');
            var elTotal = document.getElementById('previewTotalAmount');
            var elFreeNote = document.getElementById('previewFreeNote');

            if (elBase) elBase.textContent = formatIdr(basePrice);
            if (elDiscRow) elDiscRow.classList.toggle('hidden', discount <= 0);
            if (elDisc) elDisc.textContent = '- ' + formatIdr(discount);
            if (elFee) elFee.textContent = formatIdr(fee);
            if (elTotal) elTotal.textContent = formatIdr(total);
            if (elFreeNote) elFreeNote.classList.toggle('hidden', !(isMidtrans && selectedCatOpt && selectedCatOpt.value && afterDiscount === 0));

            if (submitBtn) {
                if (isMidtrans && afterDiscount > 0) {
                    submitBtn.textContent = 'Simpan & Buat QRIS';
                } else {
                    submitBtn.textContent = 'Simpan';
                }
            }
        }

        function bindAddParticipantForm() {
            var form = document.getElementById('addParticipantForm');
            if (!form) return;

            form.querySelectorAll('input[name="payment_mode"]').forEach(function (radio) {
                radio.addEventListener('change', updateAddParticipantPaymentUi);
            });
            var catSelect = document.getElementById('add_category_id');
            var couponSelect = document.getElementById('add_coupon_id');
            if (catSelect) catSelect.addEventListener('change', updateAddParticipantPaymentUi);
            if (couponSelect) couponSelect.addEventListener('change', updateAddParticipantPaymentUi);

            updateAddParticipantPaymentUi();

            form.addEventListener('submit', function (e) {
                var checked = form.querySelector('input[name="payment_mode"]:checked');
                var mode = checked ? checked.value : 'manual';
                if (mode !== 'midtrans_qris') {
                    return; // Keep default manual form submission intact
                }

                e.preventDefault();
                var errBox = document.getElementById('addParticipantAjaxError');
                var submitBtn = document.getElementById('btnAddParticipantSubmit');
                if (errBox) {
                    errBox.classList.add('hidden');
                    errBox.innerHTML = '';
                }

                var origText = submitBtn ? submitBtn.textContent : 'Simpan & Buat QRIS';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Membuat QRIS...';
                }

                var fd = new FormData(form);

                fetch(form.action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: fd
                })
                .then(function (res) {
                    return res.json().then(function (data) {
                        return { ok: res.ok, status: res.status, data: data };
                    });
                })
                .then(function (result) {
                    if (!result.ok || !result.data.success) {
                        var msgs = [];
                        if (result.data && result.data.errors) {
                            Object.keys(result.data.errors).forEach(function (k) {
                                var list = result.data.errors[k];
                                if (Array.isArray(list)) msgs = msgs.concat(list);
                            });
                        } else if (result.data && result.data.message) {
                            msgs.push(result.data.message);
                        } else {
                            msgs.push('Gagal memproses pendaftaran Midtrans.');
                        }
                        if (errBox) {
                            errBox.innerHTML = '<div class="font-bold mb-1">Periksa kembali:</div><ul class="list-disc pl-5 space-y-0.5">' +
                                msgs.map(function (m) { return '<li>' + String(m).replace(/</g, '&lt;') + '</li>'; }).join('') +
                                '</ul>';
                            errBox.classList.remove('hidden');
                        }
                        return;
                    }

                    form.reset();
                    updateAddParticipantPaymentUi();
                    if (typeof closeAddParticipantModal === 'function') {
                        closeAddParticipantModal();
                    }

                    offlineNeedsReloadOnClose = true;
                    if (result.data.payment) {
                        openOfflinePaymentModal(result.data.payment);
                    } else {
                        window.location.reload();
                    }
                })
                .catch(function (err) {
                    console.error('Offline Midtrans store error:', err);
                    if (errBox) {
                        errBox.textContent = 'Terjadi kesalahan koneksi saat menghubungi server.';
                        errBox.classList.remove('hidden');
                    }
                })
                .finally(function () {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = origText;
                    }
                });
            });
        }

        function stopOfflinePolling() {
            if (offlinePollTimer) {
                clearInterval(offlinePollTimer);
                offlinePollTimer = null;
            }
        }

        function startOfflinePolling() {
            stopOfflinePolling();
            if (!currentOfflinePayment || currentOfflinePayment.payment_status !== 'pending') return;
            offlinePollTimer = setInterval(function () {
                pollOfflinePaymentStatus(false);
            }, 5000);
        }

        function renderOfflineQr(payment) {
            var qrImg = document.getElementById('opmQrImg');
            var qrCanvas = document.getElementById('opmQrCanvas');
            var qrLoading = document.getElementById('opmQrLoading');
            var qrHint = document.getElementById('opmQrHint');

            if (qrLoading) qrLoading.classList.add('hidden');
            if (qrImg) {
                qrImg.classList.add('hidden');
                qrImg.src = '';
            }
            if (qrCanvas) {
                qrCanvas.classList.add('hidden');
                qrCanvas.innerHTML = '';
            }

            if (payment.channel === 'qris') {
                if (qrHint) {
                    qrHint.textContent = 'Scan QRIS menggunakan GoPay, OVO, DANA, ShopeePay, atau Mobile Banking.';
                }
                if (payment.qr_string && typeof QRCode !== 'undefined' && qrCanvas) {
                    qrCanvas.classList.remove('hidden');
                    new QRCode(qrCanvas, {
                        text: payment.qr_string,
                        width: 224,
                        height: 224,
                        colorDark: '#020617',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.M
                    });
                } else if (payment.qr_url && qrImg) {
                    qrImg.src = payment.qr_url;
                    qrImg.classList.remove('hidden');
                }
            } else {
                if (qrHint) {
                    qrHint.textContent = 'Scan QR ini dari HP peserta untuk membuka halaman pembayaran Midtrans (QRIS, Virtual Account, E-Wallet).';
                }
                if (payment.redirect_url && typeof QRCode !== 'undefined' && qrCanvas) {
                    qrCanvas.classList.remove('hidden');
                    new QRCode(qrCanvas, {
                        text: payment.redirect_url,
                        width: 224,
                        height: 224,
                        colorDark: '#020617',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.M
                    });
                }
            }
        }

        function renderOfflinePaymentModal(payment) {
            currentOfflinePayment = payment;

            var elRef = document.getElementById('opmRef');
            var elBadge = document.getElementById('opmStatusBadge');
            var elSandbox = document.getElementById('opmSandboxBadge');
            var elErr = document.getElementById('opmErrorBox');
            var elName = document.getElementById('opmParticipantName');
            var elMeta = document.getElementById('opmParticipantMeta');
            var elCat = document.getElementById('opmCategoryName');
            var elBase = document.getElementById('opmBaseAmount');
            var elDiscRow = document.getElementById('opmDiscountRow');
            var elDisc = document.getElementById('opmDiscountAmount');
            var elFee = document.getElementById('opmAdminFee');
            var elFinal = document.getElementById('opmFinalAmount');
            var elPaidBanner = document.getElementById('opmPaidBanner');
            var elFallbackNotice = document.getElementById('opmFallbackNotice');
            var elQrSection = document.getElementById('opmQrSection');
            var elExpiry = document.getElementById('opmExpiryWrap');
            var elActions = document.getElementById('opmActionsWrap');
            var btnWa = document.getElementById('opmBtnWa');
            var btnSnap = document.getElementById('opmBtnSnapPopup');
            var btnSwitchSnap = document.getElementById('opmBtnSwitchSnap');
            var btnRegen = document.getElementById('opmBtnRegenerate');
            var btnCheck = document.getElementById('opmBtnCheckStatus');

            if (elErr) elErr.classList.add('hidden');
            if (elRef) elRef.textContent = payment.public_ref || ('TX-' + payment.transaction_id);
            if (elSandbox) elSandbox.classList.toggle('hidden', payment.midtrans_mode !== 'sandbox');
            if (elName) elName.textContent = payment.participant_name || '-';
            if (elMeta) elMeta.textContent = [payment.participant_phone, payment.participant_email].filter(Boolean).join(' • ') || '-';
            if (elCat) elCat.textContent = payment.category_name || '-';
            if (elBase) elBase.textContent = formatIdr(payment.total_original);
            if (elDiscRow) elDiscRow.classList.toggle('hidden', !(Number(payment.discount_amount || 0) > 0));
            if (elDisc) elDisc.textContent = '- ' + formatIdr(payment.discount_amount);
            if (elFee) elFee.textContent = formatIdr(payment.admin_fee);
            if (elFinal) elFinal.textContent = formatIdr(payment.final_amount);

            var status = payment.payment_status || 'pending';
            var isPaid = (status === 'paid');
            var isExpiredOrFailed = (status === 'expired' || status === 'failed');

            if (elBadge) {
                if (isPaid) {
                    elBadge.textContent = 'Lunas';
                    elBadge.className = 'px-2 py-0.5 rounded text-[11px] font-bold bg-lime-400 text-slate-950';
                } else if (isExpiredOrFailed) {
                    elBadge.textContent = status === 'expired' ? 'Kedaluwarsa' : 'Gagal';
                    elBadge.className = 'px-2 py-0.5 rounded text-[11px] font-semibold bg-rose-950 text-rose-300 border border-rose-700';
                } else {
                    elBadge.textContent = 'Menunggu Pembayaran';
                    elBadge.className = 'px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-950 text-amber-300 border border-amber-700';
                }
            }

            if (elPaidBanner) elPaidBanner.classList.toggle('hidden', !isPaid);
            if (elQrSection) elQrSection.classList.toggle('hidden', isPaid || isExpiredOrFailed);
            if (elActions) elActions.classList.toggle('hidden', isPaid);
            if (btnCheck) btnCheck.classList.toggle('hidden', isPaid);
            if (elFallbackNotice) elFallbackNotice.classList.toggle('hidden', !(payment.channel === 'snap' && !isPaid && !isExpiredOrFailed));

            if (!isPaid && !isExpiredOrFailed) {
                renderOfflineQr(payment);
                if (elExpiry) {
                    elExpiry.textContent = payment.expiry_time ? ('Berlaku hingga: ' + payment.expiry_time) : '';
                }
            }

            if (btnSnap) btnSnap.classList.toggle('hidden', !(payment.snap_token && !isPaid && !isExpiredOrFailed));
            if (btnSwitchSnap) btnSwitchSnap.classList.toggle('hidden', !(payment.channel === 'qris' && !payment.snap_token && !isPaid && !isExpiredOrFailed));
            if (btnRegen) btnRegen.classList.toggle('hidden', !isExpiredOrFailed);

            if (btnWa) {
                var shareUrl = payment.redirect_url || payment.qr_url || '';
                var waText = 'Halo ' + (payment.participant_name || 'Peserta') + ',\n\n' +
                    'Berikut detail pembayaran registrasi *' + (payment.event_name || 'Event') + '*:\n' +
                    '- Kategori: ' + (payment.category_name || '-') + '\n' +
                    '- Kode Referensi: ' + (payment.public_ref || '-') + '\n' +
                    '- Total Tagihan: *' + formatIdr(payment.final_amount) + '*\n' +
                    (payment.expiry_time ? ('- Berlaku hingga: ' + payment.expiry_time + '\n') : '') +
                    (shareUrl ? ('\nLink Pembayaran / QRIS:\n' + shareUrl + '\n') : '') +
                    '\nSetelah pembayaran berhasil, e-ticket akan otomatis dikirim ke email & WhatsApp Anda. Terima kasih.';

                var waPhone = normalizeWaPhone(payment.participant_phone);
                btnWa.href = waPhone
                    ? ('https://wa.me/' + waPhone + '?text=' + encodeURIComponent(waText))
                    : ('https://wa.me/?text=' + encodeURIComponent(waText));
            }

            if (isPaid) {
                stopOfflinePolling();
                offlineNeedsReloadOnClose = true;
            } else if (!isExpiredOrFailed) {
                startOfflinePolling();
            } else {
                stopOfflinePolling();
            }
        }

        window.openOfflinePaymentModal = function (payment) {
            var modal = document.getElementById('offlinePaymentModal');
            if (!modal || !payment) return;
            renderOfflinePaymentModal(payment);
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        };

        window.closeOfflinePaymentModal = function () {
            stopOfflinePolling();
            var modal = document.getElementById('offlinePaymentModal');
            if (modal) modal.classList.add('hidden');
            document.body.style.overflow = '';
            if (offlineNeedsReloadOnClose) {
                offlineNeedsReloadOnClose = false;
                window.location.reload();
            }
        };

        window.openOfflinePaymentForTransaction = function (transactionId, preferredMode) {
            var modal = document.getElementById('offlinePaymentModal');
            var qrLoading = document.getElementById('opmQrLoading');
            var qrImg = document.getElementById('opmQrImg');
            var qrCanvas = document.getElementById('opmQrCanvas');
            var errBox = document.getElementById('opmErrorBox');

            if (modal) {
                modal.classList.remove('hidden');
                document.body.style.overflow = 'hidden';
            }
            if (errBox) errBox.classList.add('hidden');
            if (qrImg) qrImg.classList.add('hidden');
            if (qrCanvas) { qrCanvas.classList.add('hidden'); qrCanvas.innerHTML = ''; }
            if (qrLoading) qrLoading.classList.remove('hidden');

            var url = generatePaymentUrlTemplate.replace('__TX_ID__', String(transactionId));
            fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    preferred_mode: preferredMode || 'hybrid',
                    force_new: false
                })
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data.success || !data.payment) {
                    if (errBox) {
                        errBox.textContent = (data && data.message) ? data.message : 'Gagal memuat QRIS Midtrans.';
                        errBox.classList.remove('hidden');
                    }
                    if (qrLoading) qrLoading.classList.add('hidden');
                    return;
                }
                renderOfflinePaymentModal(data.payment);
            })
            .catch(function (err) {
                console.error('Load offline Midtrans payment error:', err);
                if (errBox) {
                    errBox.textContent = 'Gagal menghubungi server Midtrans.';
                    errBox.classList.remove('hidden');
                }
                if (qrLoading) qrLoading.classList.add('hidden');
            });
        };

        window.regenerateOfflinePayment = function (preferredMode) {
            if (!currentOfflinePayment || !currentOfflinePayment.generate_url) return;
            stopOfflinePolling();
            var errBox = document.getElementById('opmErrorBox');
            var qrLoading = document.getElementById('opmQrLoading');
            var qrSection = document.getElementById('opmQrSection');
            var qrImg = document.getElementById('opmQrImg');
            var qrCanvas = document.getElementById('opmQrCanvas');

            if (errBox) errBox.classList.add('hidden');
            if (qrSection) qrSection.classList.remove('hidden');
            if (qrImg) qrImg.classList.add('hidden');
            if (qrCanvas) { qrCanvas.classList.add('hidden'); qrCanvas.innerHTML = ''; }
            if (qrLoading) qrLoading.classList.remove('hidden');

            fetch(currentOfflinePayment.generate_url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({
                    preferred_mode: preferredMode || 'hybrid',
                    force_new: true
                })
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (!data.success || !data.payment) {
                    if (errBox) {
                        errBox.textContent = (data && data.message) ? data.message : 'Gagal membuat ulang QRIS.';
                        errBox.classList.remove('hidden');
                    }
                    if (qrLoading) qrLoading.classList.add('hidden');
                    return;
                }
                offlineNeedsReloadOnClose = true;
                renderOfflinePaymentModal(data.payment);
            })
            .catch(function (err) {
                console.error('Regenerate offline Midtrans payment error:', err);
                if (errBox) {
                    errBox.textContent = 'Gagal menghubungi server.';
                    errBox.classList.remove('hidden');
                }
                if (qrLoading) qrLoading.classList.add('hidden');
            });
        };

        window.pollOfflinePaymentStatus = function (isManualClick) {
            if (!currentOfflinePayment || !currentOfflinePayment.status_url) return;
            var btn = document.getElementById('opmBtnCheckStatus');
            if (isManualClick && btn) {
                btn.disabled = true;
                btn.textContent = 'Mengecek...';
            }

            fetch(currentOfflinePayment.status_url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(function (res) { return res.json(); })
            .then(function (data) {
                if (data && data.payment) {
                    var prevStatus = currentOfflinePayment.payment_status;
                    renderOfflinePaymentModal(data.payment);
                    if (data.payment.payment_status === 'paid' && prevStatus !== 'paid') {
                        offlineNeedsReloadOnClose = true;
                    }
                }
            })
            .catch(function (err) {
                console.warn('Poll Midtrans status error:', err);
            })
            .finally(function () {
                if (isManualClick && btn) {
                    btn.disabled = false;
                    btn.textContent = 'Cek Status Bayar';
                }
            });
        };

        window.copyOfflinePaymentLink = function () {
            if (!currentOfflinePayment) return;
            var link = currentOfflinePayment.redirect_url || currentOfflinePayment.qr_url || currentOfflinePayment.qr_string || '';
            if (!link) return;
            var btn = document.getElementById('opmBtnCopy');
            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(link).then(function () {
                    if (btn) {
                        var old = btn.textContent;
                        btn.textContent = 'Tersalin';
                        setTimeout(function () { btn.textContent = old; }, 1800);
                    }
                });
            }
        };

        window.downloadOfflineQrImage = function () {
            if (!currentOfflinePayment) return;
            var filename = 'QRIS-' + (currentOfflinePayment.public_ref || currentOfflinePayment.transaction_id) + '.png';
            var canvas = document.querySelector('#opmQrCanvas canvas');
            if (canvas) {
                var outCanvas = document.createElement('canvas');
                var pad = 24;
                outCanvas.width = canvas.width + pad * 2;
                outCanvas.height = canvas.height + pad * 2;
                var ctx = outCanvas.getContext('2d');
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, outCanvas.width, outCanvas.height);
                ctx.drawImage(canvas, pad, pad);
                var link = document.createElement('a');
                link.download = filename;
                link.href = outCanvas.toDataURL('image/png');
                link.click();
                return;
            }
            if (currentOfflinePayment.qr_url) {
                window.open(currentOfflinePayment.qr_url, '_blank', 'noopener');
            }
        };

        function loadMidtransSnapScript(snapJsUrl, clientKey) {
            return new Promise(function (resolve, reject) {
                if (typeof window.snap !== 'undefined' && loadedSnapScriptUrl === snapJsUrl) {
                    resolve();
                    return;
                }
                var existing = document.querySelector('script[data-eo-midtrans-snap="1"]');
                if (existing) existing.remove();
                var s = document.createElement('script');
                s.src = snapJsUrl;
                s.setAttribute('data-client-key', clientKey || '');
                s.setAttribute('data-eo-midtrans-snap', '1');
                s.onload = function () {
                    loadedSnapScriptUrl = snapJsUrl;
                    resolve();
                };
                s.onerror = reject;
                document.head.appendChild(s);
            });
        }

        window.openOfflineSnapPopup = function () {
            if (!currentOfflinePayment || !currentOfflinePayment.snap_token) return;
            loadMidtransSnapScript(currentOfflinePayment.snap_js_url, currentOfflinePayment.client_key)
                .then(function () {
                    if (typeof window.snap === 'undefined') return;
                    window.snap.pay(currentOfflinePayment.snap_token, {
                        onSuccess: function () { pollOfflinePaymentStatus(true); },
                        onPending: function () { pollOfflinePaymentStatus(false); },
                        onError: function () { pollOfflinePaymentStatus(false); },
                        onClose: function () { pollOfflinePaymentStatus(false); }
                    });
                })
                .catch(function () {
                    if (currentOfflinePayment.redirect_url) {
                        window.open(currentOfflinePayment.redirect_url, '_blank', 'noopener');
                    }
                });
        };

        document.addEventListener('DOMContentLoaded', function () {
            bindAddParticipantForm();
            if (initialFlashPayload && initialFlashPayload.transaction_id) {
                openOfflinePaymentModal(initialFlashPayload);
            }
        });
    })();
</script>
@endsection
