@extends('layouts.pacerhub')

@php
    $withSidebar = true;
@endphp

@section('title', 'Participants - ' . $event->name)


@include('eo.events.partials.participants.styles')

@section('content')
<div id="eo-participants-app" class="min-h-screen pt-0 pb-10 px-4 md:px-8 relative overflow-hidden">
    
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
                <h1 class="text-2xl sm:text-3xl font-bold text-rl-text">
                    Event <span>Participants</span>
                </h1>
                <p class="text-rl-secondary text-sm sm:text-base mt-1">{{ $event->name }}</p>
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
                            <button type="button" onclick="openRacepackReminderModal('unpicked_paid')" class="px-2.5 py-1.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs flex items-center gap-1.5 transition-colors" title="Kirim reminder email jadwal & lokasi race pack secara bertahap">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                                Reminder Racepack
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
                            <button type="button" onclick="openStaticExportModal()" class="px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-lime-300 border border-slate-700 font-bold text-xs flex items-center gap-1.5 transition-colors" title="Generate HTML Statis + JSON (Report & BIB Check) tanpa beban PHP/Database">
                                HTML Statis
                            </button>
                            <label class="px-2.5 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-bold text-xs flex items-center gap-1.5 cursor-pointer transition-colors" title="Tampilkan section Podium &amp; E-Certificate di halaman publik event">
                                <input type="checkbox" class="accent-lime-400" {{ app(\App\Services\EventCertificateService::class)->isPodiumSectionEnabled($event) ? 'checked' : '' }} onchange="window.rlTogglePodiumVisibility(this)">
                                Podium Web
                            </label>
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
            <div class="flex flex-wrap items-center gap-2">
                 @php
                     $activeReportStart = request('report_start_date', request('start_date'));
                     $activeReportEnd = request('report_end_date', request('end_date'));
                 @endphp
                 <div class="flex items-center gap-1.5">
                     <input type="date" id="reportStartDate" value="{{ $activeReportStart }}" aria-label="Tanggal mulai" title="Tanggal mulai pendaftaran" class="bg-slate-900 border border-slate-700 text-white text-sm rounded-md px-2.5 py-1.5 focus:ring-neon-cyan focus:border-neon-cyan">
                     <span class="text-slate-400 text-xs">s/d</span>
                     <input type="date" id="reportEndDate" value="{{ $activeReportEnd }}" aria-label="Tanggal selesai" title="Tanggal selesai pendaftaran" class="bg-slate-900 border border-slate-700 text-white text-sm rounded-md px-2.5 py-1.5 focus:ring-neon-cyan focus:border-neon-cyan">
                 </div>
                 <select id="reportTicketType" aria-label="Tipe tiket" class="bg-slate-900 border border-slate-700 text-white text-sm rounded-md px-2.5 py-1.5 focus:ring-neon-cyan focus:border-neon-cyan">
                     <option value="">All Types</option>
                     <option value="early_bird" {{ request('report_ticket_type') === 'early_bird' ? 'selected' : '' }}>Early Bird</option>
                     <option value="regular" {{ request('report_ticket_type') === 'regular' ? 'selected' : '' }}>Regular</option>
                     <option value="late" {{ request('report_ticket_type') === 'late' ? 'selected' : '' }}>Late</option>
                 </select>
                 <button type="button" id="btnResetReportDates" onclick="resetDateRangeFilters()" class="{{ ($activeReportStart || $activeReportEnd) ? '' : 'hidden' }} bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-2.5 py-1.5 rounded-md text-xs font-semibold transition-colors">
                     Reset Tanggal
                 </button>
                 <button type="button" onclick="refreshReport()" title="Muat ulang laporan" class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 p-2 rounded-md transition-colors flex items-center justify-center"><svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg></button>
                 <button type="button" onclick="exportReportCSV()" class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-2.5 py-1.5 rounded-md text-xs font-bold transition-colors flex items-center gap-1">
                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg> Excel
                 </button>
                 <button type="button" onclick="window.print()" class="bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 px-2.5 py-1.5 rounded-md text-xs font-bold transition-colors flex items-center gap-1">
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

                 @php
                     $repPay = $eventReport['payment_summary'] ?? [
                         'midtrans_valid' => 0,
                         'midtrans_non_settled' => 0,
                         'moota' => 0,
                         'offline' => 0,
                         'offline_transfer' => 0,
                         'offline_manual' => 0,
                         'offline_csv' => 0,
                         'offline_cod' => 0,
                         'coupon' => (int) ($eventReport['coupon_usage'] ?? 0),
                         'free' => 0,
                     ];
                     $offlineParts = [];
                     if (($repPay['offline_transfer'] ?? 0) > 0) $offlineParts[] = 'Transfer: ' . number_format($repPay['offline_transfer']);
                     if (($repPay['offline_manual'] ?? 0) > 0) $offlineParts[] = 'Manual: ' . number_format($repPay['offline_manual']);
                     if (($repPay['offline_csv'] ?? 0) > 0) $offlineParts[] = 'CSV: ' . number_format($repPay['offline_csv']);
                     if (($repPay['offline_cod'] ?? 0) > 0) $offlineParts[] = 'COD: ' . number_format($repPay['offline_cod']);
                 @endphp
                 <div class="bg-slate-900 rounded-lg p-4 border border-slate-800 print:bg-white print:border-gray-300">
                     <h4 class="text-white text-sm font-bold mb-3 border-b border-slate-800 pb-2 print:text-black print:border-gray-300">Ringkasan Sumber Pembayaran (Lunas)</h4>
                     <div class="space-y-2.5 text-sm">
                         <div class="flex items-center justify-between gap-2">
                             <span class="text-slate-200 print:text-gray-700">Midtrans Terbayar Valid (Settlement)</span>
                             <span id="repPayMidtransValid" class="font-mono tabular-nums font-bold text-lime-400 print:text-black">{{ number_format($repPay['midtrans_valid'] ?? 0) }} org</span>
                         </div>
                         <div class="flex items-center justify-between gap-2">
                             <span class="text-slate-200 print:text-gray-700">Midtrans Non-Settlement / Manual</span>
                             <span id="repPayMidtransNonSettled" class="font-mono tabular-nums font-bold {{ ($repPay['midtrans_non_settled'] ?? 0) > 0 ? 'text-amber-300' : 'text-slate-200' }} print:text-black">{{ number_format($repPay['midtrans_non_settled'] ?? 0) }} org</span>
                         </div>
                         @if(($repPay['moota'] ?? 0) > 0)
                             <div id="repPayMootaRow" class="flex items-center justify-between gap-2">
                                 <span class="text-slate-200 print:text-gray-700">Moota (Mutasi Bank)</span>
                                 <span id="repPayMoota" class="font-mono tabular-nums font-bold text-white print:text-black">{{ number_format($repPay['moota'] ?? 0) }} org</span>
                             </div>
                         @else
                             <div id="repPayMootaRow" class="hidden flex items-center justify-between gap-2">
                                 <span class="text-slate-200 print:text-gray-700">Moota (Mutasi Bank)</span>
                                 <span id="repPayMoota" class="font-mono tabular-nums font-bold text-white print:text-black">0 org</span>
                             </div>
                         @endif
                         <div class="flex items-start justify-between gap-2">
                             <div>
                                 <span class="text-slate-200 print:text-gray-700">Bayar Offline / Manual</span>
                                 <div id="repPayOfflineDetail" class="text-xs text-slate-400 font-mono mt-0.5 print:text-gray-500">{{ implode(' • ', $offlineParts) }}</div>
                             </div>
                             <span id="repPayOffline" class="font-mono tabular-nums font-bold text-white shrink-0 print:text-black">{{ number_format($repPay['offline'] ?? 0) }} org</span>
                         </div>
                         <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-800 print:border-gray-300">
                             <span class="text-slate-200 print:text-gray-700">Pakai Kupon (Lunas)</span>
                             <span id="repPayCoupon" class="font-mono tabular-nums font-bold text-yellow-400 print:text-black">{{ number_format($repPay['coupon'] ?? 0) }} org</span>
                         </div>
                         <div class="flex items-center justify-between gap-2">
                             <span class="text-slate-300 text-xs print:text-gray-600">Gratis / Kupon 100% (Rp 0)</span>
                             <span id="repPayFree" class="font-mono tabular-nums text-xs font-semibold text-slate-200 print:text-black">{{ number_format($repPay['free'] ?? 0) }} org</span>
                         </div>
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
                            <span class="text-slate-400 print:text-gray-600">Kupon Terpakai</span>
                            <span class="text-yellow-400 font-mono text-xs sm:text-sm print:text-black">{{ number_format((int) ($eventReport['coupon_totals']['participants_count'] ?? $eventReport['coupon_usage'] ?? 0)) }} peserta &middot; {{ number_format((int) ($eventReport['coupon_totals']['total_transactions'] ?? 0)) }} tx</span>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-900 rounded-lg p-4 border border-slate-800 print:bg-white print:border-gray-300">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1 border-b border-slate-800 pb-2 print:border-gray-300">
                        <h4 class="text-white text-sm font-bold print:text-black">Jersey Breakdown</h4>
                        <span id="repJerseyFilterBadge" class="{{ ($activeReportStart || $activeReportEnd) ? '' : 'hidden' }} text-xs font-mono px-2 py-0.5 rounded bg-slate-800 text-yellow-400 print:bg-gray-100 print:text-black">
                            @if($activeReportStart && $activeReportEnd)
                                {{ $activeReportStart }} s/d {{ $activeReportEnd }}
                            @elseif($activeReportStart)
                                Mulai {{ $activeReportStart }}
                            @elseif($activeReportEnd)
                                Sampai {{ $activeReportEnd }}
                            @endif
                        </span>
                    </div>
                    <p class="text-slate-300 text-xs mb-3 print:text-gray-500">Terpakai = paid only (mengikuti filter aktif). Stok = kuota dari master event.</p>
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
                        <div class="grid grid-cols-4 gap-1 text-[10px] font-bold text-slate-400 uppercase tracking-wider px-1 print:text-gray-400">
                            <span>Ukuran</span>
                            <span class="text-right">Stok</span>
                            <span class="text-right">Terpakai</span>
                            <span class="text-right">Sisa</span>
                        </div>
                        <div id="repJerseyBreakdownBody" class="space-y-1.5">
                        @foreach($jerseyActiveSizes as $size)
                            @php
                                $used  = (int) ($jerseyCounts[$size] ?? $jerseyCounts[strtolower($size)] ?? $jerseyCounts[strtoupper($size)] ?? 0);
                                $quota = isset($jerseyStockQuotas[$size]) ? (int) $jerseyStockQuotas[$size] : null;
                                $sisa  = $quota !== null ? max(0, $quota - $used) : null;
                            @endphp
                            <div class="grid grid-cols-4 gap-1 items-center text-sm px-1 py-1 rounded {{ $sisa !== null && $sisa == 0 ? 'bg-red-900/20' : ($sisa !== null && $sisa <= 5 ? 'bg-yellow-900/20' : '') }} print:border-b print:border-gray-200">
                                <span class="text-slate-200 font-bold print:text-black">{{ $size }}</span>
                                <span class="text-right text-slate-300 font-mono tabular-nums print:text-gray-600">{{ $quota !== null ? number_format($quota) : '∞' }}</span>
                                <span class="text-right font-mono tabular-nums font-bold text-white print:text-black" id="repJerseySize_{{ $size }}">{{ $used }}</span>
                                <span class="text-right font-mono tabular-nums font-bold print:text-black {{ $sisa !== null && $sisa == 0 ? 'text-red-400' : ($sisa !== null && $sisa <= 5 ? 'text-yellow-400' : 'text-green-400') }}">
                                    {{ $sisa !== null ? $sisa : '∞' }}
                                </span>
                            </div>
                        @endforeach
                        </div>
                        {{-- Total row --}}
                        @php
                            $totalUsed  = array_sum(array_map(fn($s) => (int)($jerseyCounts[$s] ?? $jerseyCounts[strtolower($s)] ?? $jerseyCounts[strtoupper($s)] ?? 0), $jerseyActiveSizes));
                            $totalQuota = !empty($jerseyStockQuotas) ? array_sum($jerseyStockQuotas) : null;
                            $totalSisa  = $totalQuota !== null ? max(0, $totalQuota - $totalUsed) : null;
                        @endphp
                        <div class="grid grid-cols-4 gap-1 items-center text-sm px-1 pt-2 mt-1 border-t border-slate-700 print:border-gray-300">
                            <span class="text-slate-300 font-bold text-xs uppercase print:text-gray-500">TOTAL</span>
                            <span id="repJerseyTotalQuota" class="text-right font-mono tabular-nums font-bold text-slate-200 print:text-black">{{ $totalQuota !== null ? number_format($totalQuota) : '∞' }}</span>
                            <span id="repJerseyTotalUsed" class="text-right font-mono tabular-nums font-bold text-white print:text-black">{{ $totalUsed }}</span>
                            <span id="repJerseyTotalSisa" class="text-right font-mono tabular-nums font-bold text-green-400 print:text-black">{{ $totalSisa !== null ? $totalSisa : '∞' }}</span>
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
                        <option value="midtrans" {{ request('payment_gateway') == 'midtrans' ? 'selected' : '' }}>Midtrans (Semua)</option>
                        <option value="midtrans_settled" {{ request('payment_gateway') == 'midtrans_settled' ? 'selected' : '' }}>Midtrans Otomatis (Settlement)</option>
                        <option value="midtrans_manual" {{ request('payment_gateway') == 'midtrans_manual' ? 'selected' : '' }}>Midtrans Manual / Non-Settlement</option>
                        <option value="moota" {{ request('payment_gateway') == 'moota' ? 'selected' : '' }}>Moota</option>
                        <option value="manual_transfer" {{ request('payment_gateway') == 'manual_transfer' ? 'selected' : '' }}>Transfer Bank Manual</option>
                        <option value="manual" {{ request('payment_gateway') == 'manual' ? 'selected' : '' }}>Input Manual (EO/Admin)</option>
                        <option value="manual_csv" {{ request('payment_gateway') == 'manual_csv' ? 'selected' : '' }}>Manual CSV</option>
                        <option value="cod" {{ request('payment_gateway') == 'cod' ? 'selected' : '' }}>COD</option>
                        <option value="free" {{ request('payment_gateway') == 'free' ? 'selected' : '' }}>Gratis / Kupon 100%</option>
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
                    <label for="filterStartDate" class="block text-xs font-medium text-slate-300 mb-1">Start Reg Date</label>
                    <input type="date" id="filterStartDate" name="start_date" value="{{ request('start_date', request('report_start_date')) }}" class="bg-slate-800 border border-slate-600 text-white text-sm rounded-md px-3 py-2 focus:border-yellow-400 focus:outline-none">
                </div>
                <div>
                    <label for="filterEndDate" class="block text-xs font-medium text-slate-300 mb-1">End Reg Date</label>
                    <input type="date" id="filterEndDate" name="end_date" value="{{ request('end_date', request('report_end_date')) }}" class="bg-slate-800 border border-slate-600 text-white text-sm rounded-md px-3 py-2 focus:border-yellow-400 focus:outline-none">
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
                            'payment_method' => $participant->transaction->payment_channel ?: ($participant->transaction->payment_gateway ?? '-'),
                            'payment_gateway' => $participant->transaction->payment_gateway ?? '',
                            'payment_channel' => $participant->transaction->payment_channel ?? '',
                            'midtrans_order_id' => $participant->transaction->midtrans_order_id ?? '',
                            'midtrans_mode' => $participant->transaction->midtrans_mode ?? 'production',
                            'midtrans_transaction_status' => $participant->transaction->midtrans_transaction_status ?? '',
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
                                        <button type="button" onclick="event.stopPropagation(); openOfflinePaymentForTransaction({{ $participant->transaction->id }})" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-900 text-lime-400 border border-slate-700 hover:border-lime-400 transition cursor-pointer" title="Buat / Tampilkan Link Bayar atau QRIS Midtrans">
                                            Bayar / QRIS
                                        </button>
                                    @endif
                                </div>

                                @php
                                    $payChannel = trim((string) ($participant->transaction->payment_channel ?? ''));
                                    $mtOrderId = trim((string) ($participant->transaction->midtrans_order_id ?? ''));
                                    $mtMode = strtolower(trim((string) ($participant->transaction->midtrans_mode ?? 'production')));
                                    $mtStatus = strtolower(trim((string) ($participant->transaction->midtrans_transaction_status ?? '')));
                                    $finalAmt = (float) ($participant->transaction->final_amount ?? 0);
                                    $isMtSandbox = ($mtMode === 'sandbox') || str_starts_with($mtOrderId, 'EVENT-SBX-') || str_starts_with($mtOrderId, 'TEST-');
                                    $isMtSettled = $gateway === 'midtrans' && $finalAmt > 0 && !$isMtSandbox && $mtOrderId !== '' && in_array($mtStatus, ['settlement', 'capture'], true);
                                    $gatewayLabels = [
                                        'midtrans' => 'Midtrans',
                                        'moota' => 'Moota',
                                        'manual_transfer' => 'Transfer Manual',
                                        'manual' => 'Input Manual',
                                        'manual_csv' => 'Manual CSV',
                                        'cod' => 'COD',
                                        'free' => 'Gratis',
                                    ];
                                    $gwLabel = $gatewayLabels[strtolower($gateway)] ?? ($gateway ? strtoupper(str_replace('_', ' ', $gateway)) : '-');
                                @endphp
                                <div class="flex items-center gap-1 flex-wrap">
                                    @if($gateway === 'midtrans' && $finalAmt > 0)
                                        @if($isMtSettled)
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-lime-950 text-lime-300 border border-lime-800" title="Terverifikasi Midtrans ({{ strtoupper($mtStatus) }})">
                                                MIDTRANS · VALID
                                            </span>
                                        @elseif($status === 'paid')
                                            @php
                                                $unverifiedText = $isMtSandbox
                                                    ? 'MIDTRANS · SANDBOX'
                                                    : ($mtOrderId === ''
                                                        ? 'MIDTRANS · MANUAL (NO ORDER ID)'
                                                        : ($mtStatus !== ''
                                                            ? 'MIDTRANS · ' . strtoupper($mtStatus) . ' (MANUAL)'
                                                            : 'MIDTRANS · BELUM VALID'));
                                            @endphp
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-950 text-amber-300 border border-amber-700" title="Berstatus Paid lokal, tapi belum terkonfirmasi Settlement di Midtrans. Klik baris untuk Cek Midtrans atau ubah Metode Pembayaran.">
                                                {{ $unverifiedText }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-800 text-slate-300 border border-slate-700">
                                                MIDTRANS{{ $mtStatus !== '' ? ' · ' . strtoupper($mtStatus) : '' }}
                                            </span>
                                        @endif
                                    @elseif($gwLabel !== '-')
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-800 text-slate-300 border border-slate-700 uppercase">
                                            {{ $gwLabel }}
                                        </span>
                                    @endif
                                    @if($payChannel !== '' && strtolower($payChannel) !== strtolower($gateway))
                                        <span class="text-[10px] text-slate-300 font-mono uppercase">
                                            {{ str_replace('_', ' ', $payChannel) }}
                                        </span>
                                    @endif
                                </div>

                                <div class="text-xs font-mono tabular-nums whitespace-nowrap {{ $finalAmt > 0 ? 'font-semibold text-white' : 'text-slate-300' }}" title="Nominal transaksi">
                                    Rp {{ number_format($finalAmt, 0, ',', '.') }}
                                </div>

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
                                <button type="button" onclick="event.stopPropagation(); window.rlOpenPodiumModal({ id: {{ $participant->id }}, name: {{ Js::from($participant->name) }}, bib: {{ Js::from($participant->bib_number ?? '') }}, category: {{ Js::from($participant->category?->name ?? 'Umum') }}, position: {{ $participant->podium_position ? (int) $participant->podium_position : 'null' }}, group: {{ Js::from($participant->podium_group ?? '') }}, label: {{ Js::from($participant->podium_label ?? '') }}, time: {{ Js::from($participant->formatted_result_time ?? '') }} })" class="px-2 py-1.5 rounded-md text-xs font-semibold transition-colors {{ $participant->podium_position ? 'bg-lime-400 text-slate-950 hover:bg-lime-300' : 'bg-slate-800 text-slate-200 hover:bg-slate-700' }}" title="Verifikasi Status Juara (1-10 Besar)">
                                    {{ $participant->podium_position ? 'J'.$participant->podium_position : 'Juara' }}
                                </button>
                                <button type="button" onclick="event.stopPropagation(); openEticketModalById({{ $participant->id }})" class="p-2 rounded-lg bg-slate-800 text-yellow-400 hover:bg-slate-700 hover:text-yellow-300 transition-colors" title="Lihat dan Cetak E-Ticket">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" /></svg>
                                </button>
                                <button type="button" onclick="event.stopPropagation(); duplicateParticipant({{ $participant->id }}, '{{ addslashes($participant->name) }}')" class="p-2 rounded-md bg-slate-800 text-slate-200 hover:bg-slate-700 hover:text-white transition-colors" title="Duplikat Peserta (BIB Baru)">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg>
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
            <button onclick="openRacepackReminderModal('selected')" class="px-2.5 py-1.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold flex items-center gap-1.5 transition-colors whitespace-nowrap" title="Kirim reminder race pack ke peserta terpilih secara bertahap">
                Reminder Racepack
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


@include('eo.events.partials.participants.detail-modal')
@include('eo.events.partials.participants.eticket-modal')
@include('eo.events.partials.participants.utility-modals')
@include('eo.events.partials.participants.doorprize-modal')
@include('eo.events.partials.participants.bib-studio')
@include('eo.events.partials.participants.offline-registration')
@include('eo.events.partials.participants.racepack-reminder-modal')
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
                    payment_gateway: p.payment_gateway || '',
                    payment_channel: p.payment_channel || '',
                    midtrans_order_id: p.midtrans_order_id || '',
                    midtrans_mode: p.midtrans_mode || 'production',
                    midtrans_transaction_status: p.midtrans_transaction_status || '',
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
                    qrisBtn = '<button type="button" onclick="event.stopPropagation(); openOfflinePaymentForTransaction('+ p.transaction_id +')" class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold bg-slate-900 text-lime-400 border border-slate-700 hover:border-lime-400 transition cursor-pointer" title="Buat / Tampilkan Link Bayar atau QRIS Midtrans">Bayar / QRIS</button>';
                }
                var gwKey = String(p.payment_gateway || '').toLowerCase().trim();
                var mtOrder = String(p.midtrans_order_id || '').trim();
                var mtMode = String(p.midtrans_mode || 'production').toLowerCase().trim();
                var mtSt = String(p.midtrans_transaction_status || '').toLowerCase().trim();
                var finalAmtVal = Number(p.final_amount || 0);
                var isMtSbx = (mtMode === 'sandbox') || mtOrder.indexOf('EVENT-SBX-') === 0 || mtOrder.indexOf('TEST-') === 0;
                var isMtValid = (gwKey === 'midtrans' && finalAmtVal > 0 && !isMtSbx && mtOrder !== '' && (mtSt === 'settlement' || mtSt === 'capture'));
                var gwLabels = {
                    midtrans: 'Midtrans',
                    moota: 'Moota',
                    manual_transfer: 'Transfer Manual',
                    manual: 'Input Manual',
                    manual_csv: 'Manual CSV',
                    cod: 'COD',
                    free: 'Gratis'
                };
                var gwBadge = '';
                if (gwKey === 'midtrans' && finalAmtVal > 0) {
                    if (isMtValid) {
                        gwBadge = '<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-lime-950 text-lime-300 border border-lime-800" title="Terverifikasi Midtrans ('+ mtSt.toUpperCase() +')">MIDTRANS · VALID</span>';
                    } else if (status === 'paid') {
                        var unvTxt = isMtSbx
                            ? 'MIDTRANS · SANDBOX'
                            : (mtOrder === ''
                                ? 'MIDTRANS · MANUAL (NO ORDER ID)'
                                : (mtSt !== '' ? 'MIDTRANS · ' + mtSt.toUpperCase() + ' (MANUAL)' : 'MIDTRANS · BELUM VALID'));
                        gwBadge = '<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-bold bg-amber-950 text-amber-300 border border-amber-700" title="Paid lokal tapi belum Settlement di Midtrans. Klik baris untuk Cek Midtrans atau ubah Metode Pembayaran.">'+ unvTxt +'</span>';
                    } else {
                        gwBadge = '<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-800 text-slate-300 border border-slate-700">MIDTRANS'+ (mtSt ? ' · ' + mtSt.toUpperCase() : '') +'</span>';
                    }
                } else if (gwKey) {
                    gwBadge = '<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-mono font-semibold bg-slate-800 text-slate-300 border border-slate-700 uppercase">'+ (gwLabels[gwKey] || gwKey.replace(/_/g, ' ')) +'</span>';
                }
                var payChan = String(p.payment_channel || '').trim();
                var channelExtra = (payChan && payChan.toLowerCase() !== gwKey)
                    ? '<span class="text-[10px] text-slate-300 font-mono uppercase">'+ payChan.replace(/_/g, ' ') +'</span>'
                    : '';
                var channelText = (gwBadge || channelExtra)
                    ? '<div class="flex items-center gap-1 flex-wrap">'+ gwBadge + channelExtra +'</div>'
                    : '';
                var amountText = '<div class="text-xs font-mono tabular-nums whitespace-nowrap '+ (finalAmtVal > 0 ? 'font-semibold text-white' : 'text-slate-300') +'" title="Nominal transaksi">Rp '+ Math.round(finalAmtVal).toLocaleString('id-ID') +'</div>';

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
                    '<td class="px-6 py-4 col-payment"><div class="flex flex-col gap-1.5"><div class="flex items-center gap-1.5 flex-wrap"><div class="relative inline-block">'+ paymentBtn + paymentDd +'</div>'+ uniqueCodeBadge + proofBtn + qrisBtn +'</div>'+ channelText + amountText +'</div></td>'+
                    '<td class="px-6 py-4 col-approval" onclick="event.stopPropagation()">'+ approvalBadge +'</td>'+
                    '<td class="px-6 py-4 col-pickup">'+ pickedBadge +'</td>'+
                    '<td class="px-6 py-4 text-right col-actions"><div class="flex items-center justify-end gap-2">'+
                        '<button type="button" onclick="event.stopPropagation(); openEticketModalById('+ p.id +')" class="p-2 rounded-lg bg-slate-800 text-yellow-400 hover:bg-slate-700 hover:text-yellow-300 transition-colors" title="Lihat dan Cetak E-Ticket"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 5v2m0 4v2m0 4v2M5 5a2 2 0 00-2 2v3a2 2 0 110 4v3a2 2 0 002 2h14a2 2 0 002-2v-3a2 2 0 110-4V7a2 2 0 00-2-2H5z" /></svg></button>'+
                        '<button type="button" onclick="event.stopPropagation(); duplicateParticipant('+ p.id +', \''+ String(p.name || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'") +'\')" class="p-2 rounded-md bg-slate-800 text-slate-200 hover:bg-slate-700 hover:text-white transition-colors" title="Duplikat Peserta (BIB Baru)"><svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" /></svg></button>'+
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

        var jerseyStockQuotas = @json($eventReport['jersey_stock_quotas'] ?? []);
        var ALL_JERSEY_SIZES = ['XXS','XS','S','M','L','XL','2XL','3XL','4XL','5XL'];

        function getJerseyCountForSize(jersey, size) {
            var v = jersey[size];
            if (v === undefined || v === null) v = jersey[String(size).toLowerCase()];
            if (v === undefined || v === null) v = jersey[String(size).toUpperCase()];
            if ((v === undefined || v === null) && size === '2XL') v = jersey['XXL'];
            if ((v === undefined || v === null) && size === '3XL') v = jersey['XXXL'];
            return Number(v || 0);
        }

        function updateJerseyFilterBadge() {
            var badge = document.getElementById('repJerseyFilterBadge');
            var resetBtn = document.getElementById('btnResetReportDates');
            var startVal = (document.getElementById('filterStartDate')?.value || document.getElementById('reportStartDate')?.value || '').trim();
            var endVal = (document.getElementById('filterEndDate')?.value || document.getElementById('reportEndDate')?.value || '').trim();
            if (resetBtn) {
                resetBtn.classList.toggle('hidden', !(startVal || endVal));
            }
            if (!badge) return;
            var hasOtherFilter = hasNonDateTableFilters();
            var label = '';
            if (startVal && endVal) {
                label = startVal + ' s/d ' + endVal;
            } else if (startVal) {
                label = 'Mulai ' + startVal;
            } else if (endVal) {
                label = 'Sampai ' + endVal;
            }
            if (hasOtherFilter) {
                label = label ? (label + ' + Filter') : 'Filter Peserta Aktif';
            }
            if (label) {
                badge.textContent = label;
                badge.classList.remove('hidden');
            } else {
                badge.textContent = '';
                badge.classList.add('hidden');
            }
        }

        function hasNonDateTableFilters() {
            var data = serializeForm();
            var nonDateKeys = ['payment_status', 'approval_status', 'payment_gateway', 'is_picked_up', 'gender', 'category_id', 'coupon_id', 'addon', 'jersey_size', 'age_group', 'min_age', 'max_age', 'search'];
            return nonDateKeys.some(function(k) {
                return data[k] !== undefined && data[k] !== null && String(data[k]).trim() !== '';
            });
        }

        function updateJerseyBreakdown(counts, quotasOverride) {
            var jersey = counts || {};
            if (quotasOverride && typeof quotasOverride === 'object') {
                jerseyStockQuotas = quotasOverride;
            }
            var quotas = jerseyStockQuotas || {};
            var bodyEl = document.getElementById('repJerseyBreakdownBody');

            var activeSizes = ALL_JERSEY_SIZES.filter(function(size) {
                return getJerseyCountForSize(jersey, size) > 0 || (quotas[size] !== undefined && quotas[size] !== null);
            });
            if (activeSizes.length === 0) {
                activeSizes = ALL_JERSEY_SIZES.slice();
            }

            var totalUsed = 0;
            var hasAnyQuota = Object.keys(quotas).length > 0;
            var totalQuota = 0;
            if (hasAnyQuota) {
                Object.keys(quotas).forEach(function(k) {
                    totalQuota += Number(quotas[k] || 0);
                });
            }

            if (bodyEl) {
                var rowsHtml = '';
                activeSizes.forEach(function(size) {
                    var used = getJerseyCountForSize(jersey, size);
                    totalUsed += used;
                    var hasQuota = quotas[size] !== undefined && quotas[size] !== null;
                    var quota = hasQuota ? Number(quotas[size]) : null;
                    var sisa = hasQuota ? Math.max(0, quota - used) : null;
                    var rowBg = (sisa !== null && sisa === 0)
                        ? 'bg-red-900/20'
                        : ((sisa !== null && sisa <= 5) ? 'bg-yellow-900/20' : '');
                    var sisaColor = (sisa !== null && sisa === 0)
                        ? 'text-red-400'
                        : ((sisa !== null && sisa <= 5) ? 'text-yellow-400' : 'text-green-400');

                    rowsHtml += '<div class="grid grid-cols-4 gap-1 items-center text-sm px-1 py-1 rounded ' + rowBg + ' print:border-b print:border-gray-200">'
                        + '<span class="text-slate-200 font-bold print:text-black">' + size + '</span>'
                        + '<span class="text-right text-slate-300 font-mono tabular-nums print:text-gray-600">' + (hasQuota ? quota.toLocaleString('id-ID') : '∞') + '</span>'
                        + '<span class="text-right font-mono tabular-nums font-bold text-white print:text-black" id="repJerseySize_' + size + '">' + used + '</span>'
                        + '<span class="text-right font-mono tabular-nums font-bold print:text-black ' + sisaColor + '">' + (sisa !== null ? sisa : '∞') + '</span>'
                        + '</div>';
                });
                bodyEl.innerHTML = rowsHtml;
            } else {
                ALL_JERSEY_SIZES.forEach(function(size) {
                    var used = getJerseyCountForSize(jersey, size);
                    totalUsed += used;
                    var el = document.getElementById('repJerseySize_' + size);
                    if (el) el.innerText = used;
                });
            }

            var totalQuotaEl = document.getElementById('repJerseyTotalQuota');
            var totalUsedEl = document.getElementById('repJerseyTotalUsed');
            var totalSisaEl = document.getElementById('repJerseyTotalSisa');
            if (totalQuotaEl) totalQuotaEl.textContent = hasAnyQuota ? totalQuota.toLocaleString('id-ID') : '∞';
            if (totalUsedEl) totalUsedEl.textContent = String(totalUsed);
            if (totalSisaEl) totalSisaEl.textContent = hasAnyQuota ? String(Math.max(0, totalQuota - totalUsed)) : '∞';

            updateJerseyFilterBadge();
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
            try {
                window.history.replaceState(null, '', url);
            } catch (e) {}
            fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function(r){ return r.json(); })
            .then(function(res){
                handleResponse(res);
            })
            .catch(function(){ alert('Terjadi kesalahan'); });
        }
        window.fetchParticipants = fetchParticipants;

        function syncDateInputsFromTableToReport() {
            var fStart = document.getElementById('filterStartDate');
            var fEnd = document.getElementById('filterEndDate');
            var rStart = document.getElementById('reportStartDate');
            var rEnd = document.getElementById('reportEndDate');
            if (fStart && rStart) rStart.value = fStart.value || '';
            if (fEnd && rEnd) rEnd.value = fEnd.value || '';
            updateJerseyFilterBadge();
        }

        function syncDateInputsFromReportToTable() {
            var fStart = document.getElementById('filterStartDate');
            var fEnd = document.getElementById('filterEndDate');
            var rStart = document.getElementById('reportStartDate');
            var rEnd = document.getElementById('reportEndDate');
            if (fStart && rStart) fStart.value = rStart.value || '';
            if (fEnd && rEnd) fEnd.value = rEnd.value || '';
            updateJerseyFilterBadge();
        }

        window.resetDateRangeFilters = function() {
            var ids = ['reportStartDate', 'reportEndDate', 'filterStartDate', 'filterEndDate'];
            ids.forEach(function(id) {
                var el = document.getElementById(id);
                if (el) el.value = '';
            });
            updateJerseyFilterBadge();
            refreshReport();
            fetchParticipants(1);
        };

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

        form.addEventListener('submit', function(e){
            e.preventDefault();
            syncDateInputsFromTableToReport();
            fetchParticipants(1);
            refreshReport({ skipJersey: hasNonDateTableFilters() });
        });
        form.querySelectorAll('select').forEach(function(sel){
            sel.addEventListener('change', function(){ fetchParticipants(1); });
        });
        form.querySelectorAll('input[type="date"]').forEach(function(dateInput){
            dateInput.addEventListener('change', function(){
                syncDateInputsFromTableToReport();
                fetchParticipants(1);
                refreshReport({ skipJersey: hasNonDateTableFilters() });
            });
        });
        form.querySelectorAll('input[name="min_age"], input[name="max_age"]').forEach(function(numInput){
            numInput.addEventListener('input', debounce(function(){ fetchParticipants(1); }, 400));
        });
        var searchInput = form.querySelector('input[name="search"]');
        if (searchInput) searchInput.addEventListener('input', debounce(function(){ fetchParticipants(1); }, 400));

        ['reportStartDate', 'reportEndDate'].forEach(function(id) {
            var el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('change', function() {
                syncDateInputsFromReportToTable();
                fetchParticipants(1);
                refreshReport({ skipJersey: hasNonDateTableFilters() });
            });
        });
        var reportTicketTypeEl = document.getElementById('reportTicketType');
        if (reportTicketTypeEl) {
            reportTicketTypeEl.addEventListener('change', function() {
                refreshReport({ skipJersey: false });
            });
        }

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
        window.refreshReport = function(options) {
            options = options || {};
            var start = document.getElementById('reportStartDate').value;
            var end = document.getElementById('reportEndDate').value;
            var type = document.getElementById('reportTicketType').value;
            
            var btn = document.querySelector('button[onclick="refreshReport()"]');
            var originalContent = btn ? btn.innerHTML : '';
            if (btn) {
                btn.innerHTML = '<svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6.366 2.634l-.707.707M20 12h-1m-2.634 6.366l-.707-.707M12 20v-1m-6.366-2.634l.707-.707M4 12H3m2.634-6.366l.707-.707" /></svg>';
                btn.disabled = true;
            }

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
                if (btn) {
                    btn.innerHTML = originalContent;
                    btn.disabled = false;
                }
                if (data.success && data.report) {
                    updateReportUI(data.report, options);
                }
            })
            .catch(err => {
                if (btn) {
                    btn.innerHTML = originalContent;
                    btn.disabled = false;
                }
                console.error(err);
            });
        };

        function updateReportUI(report, options) {
            options = options || {};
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

            if (report.payment_summary) {
                var ps = report.payment_summary;
                var fmtOrg = function(n) { return Number(n || 0).toLocaleString('id-ID') + ' org'; };
                var elMv = document.getElementById('repPayMidtransValid');
                if (elMv) elMv.innerText = fmtOrg(ps.midtrans_valid);
                var elMn = document.getElementById('repPayMidtransNonSettled');
                if (elMn) elMn.innerText = fmtOrg(ps.midtrans_non_settled);
                var elMootaRow = document.getElementById('repPayMootaRow');
                var elMoota = document.getElementById('repPayMoota');
                if (elMoota) elMoota.innerText = fmtOrg(ps.moota);
                if (elMootaRow) elMootaRow.classList.toggle('hidden', !(ps.moota > 0));
                var elOff = document.getElementById('repPayOffline');
                if (elOff) elOff.innerText = fmtOrg(ps.offline);
                var elOffDet = document.getElementById('repPayOfflineDetail');
                if (elOffDet) {
                    var parts = [];
                    if (ps.offline_transfer > 0) parts.push('Transfer: ' + Number(ps.offline_transfer).toLocaleString('id-ID'));
                    if (ps.offline_manual > 0) parts.push('Manual: ' + Number(ps.offline_manual).toLocaleString('id-ID'));
                    if (ps.offline_csv > 0) parts.push('CSV: ' + Number(ps.offline_csv).toLocaleString('id-ID'));
                    if (ps.offline_cod > 0) parts.push('COD: ' + Number(ps.offline_cod).toLocaleString('id-ID'));
                    elOffDet.innerText = parts.join(' • ');
                }
                var elCpn = document.getElementById('repPayCoupon');
                if (elCpn) elCpn.innerText = fmtOrg(ps.coupon);
                var elFree = document.getElementById('repPayFree');
                if (elFree) elFree.innerText = fmtOrg(ps.free);
            }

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
            var cpnParticipants = (report.coupon_totals && typeof report.coupon_totals.participants_count !== 'undefined')
                ? Number(report.coupon_totals.participants_count)
                : Number(report.coupon_usage || 0);
            var cpnTx = (report.coupon_totals && typeof report.coupon_totals.total_transactions !== 'undefined')
                ? Number(report.coupon_totals.total_transactions)
                : 0;
            breakdownHtml += `
                 <div class="flex items-center justify-between mt-4 pt-2 border-t border-slate-700 border-dashed print:border-gray-300">
                    <span class="text-slate-400 print:text-gray-600">Kupon Terpakai</span>
                    <span class="text-yellow-400 font-mono text-xs sm:text-sm print:text-black">${cpnParticipants.toLocaleString('id-ID')} peserta &middot; ${cpnTx.toLocaleString('id-ID')} tx</span>
                </div>`;
            
            document.getElementById('repBreakdown').innerHTML = breakdownHtml;

            if (!options.skipJersey) {
                var jersey = report.jersey_sizes_pending_pickup || report.jersey_sizes || {};
                updateJerseyBreakdown(jersey, report.jersey_stock_quotas);
            } else {
                updateJerseyFilterBadge();
            }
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


    function duplicateParticipant(id, name) {
        @php
            $dupRegRules = $event->getRegistrationRules();
            $dupUniqueLabels = [];
            if (!empty($dupRegRules['unique_id_card'])) $dupUniqueLabels[] = 'NIK';
            if (!empty($dupRegRules['unique_phone'])) $dupUniqueLabels[] = 'No. HP';
            if (!empty($dupRegRules['unique_email'])) $dupUniqueLabels[] = 'Email';
            $dupUniqueNote = !empty($dupUniqueLabels)
                ? ' Aturan unik event aktif (' . implode(', ', $dupUniqueLabels) . '), sehingga kolom tersebut dan nomor BIB akan otomatis dibuat unik.'
                : ' Data peserta akan diduplikasi dengan nomor BIB baru yang unik.';
        @endphp
        var uniqueNote = @json($dupUniqueNote);

        if (!confirm('Duplikat peserta "' + (name || ('#' + id)) + '"?' + uniqueNote)) return;

        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        var csrf = tokenMeta ? tokenMeta.getAttribute('content') : '';
        var url = '{{ url('eo/events/' . $event->id . '/participants') }}/' + id + '/duplicate';

        fetch(url, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': csrf,
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(function(r){ return r.json().then(function(data){ return { ok: r.ok, data: data }; }); })
        .then(function(res){
            if (res.ok && res.data && res.data.success) {
                alert(res.data.message || 'Peserta berhasil diduplikasi.');
                var btn = document.querySelector('#filtersForm button[type="submit"]');
                if (btn) btn.click();
                else window.location.reload();
            } else {
                alert((res.data && res.data.message) ? res.data.message : 'Gagal menduplikasi peserta.');
            }
        })
        .catch(function(){ alert('Terjadi kesalahan saat menduplikasi peserta.'); });
    }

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

</script>
@include('events.partials.podium-verify-modal', [
    'podiumEndpointBase' => route('eo.events.participants.podium', ['event' => $event->id, 'participant' => '__PARTICIPANT_ID__']),
    'podiumVisibilityUrl' => route('eo.events.podium.visibility', ['event' => $event->id]),
    'podiumEnabled' => app(\App\Services\EventCertificateService::class)->isPodiumSectionEnabled($event),
])
@endsection
