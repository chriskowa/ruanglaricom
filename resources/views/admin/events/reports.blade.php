@extends('layouts.pacerhub')
@php
    $withSidebar = true;
    $tabs = [
        'all' => 'Semua',
        'pending' => 'Menunggu',
        'resolved' => 'Ditindaklanjuti',
        'dismissed' => 'Ditutup',
    ];
@endphp

@section('title', 'Laporan Event - Admin')

@section('content')
<div class="min-h-screen pt-0 pb-12 px-4 md:px-6 font-sans" style="background: var(--rl-bg); color: var(--rl-text);">
    <div class="max-w-7xl mx-auto pt-5 space-y-5">

        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 pb-4" style="border-bottom: 1px solid var(--rl-border);">
            <div>
                <h1 class="text-2xl font-bold" style="font-family: var(--rl-font-heading, 'Inter Tight', 'Sora', sans-serif); letter-spacing: -0.03em; color: var(--rl-text);">
                    Laporan Koreksi &amp; Info Event
                </h1>
                <p class="text-sm mt-1" style="color: var(--rl-muted);">
                    Tinjau laporan tanggal berubah, lokasi salah, link daftar mati, duplikat, atau indikasi penipuan dari pengunjung.
                </p>
            </div>
            <a href="{{ route('admin.events.index') }}"
               class="inline-flex items-center justify-center px-4 py-2 rounded-md text-sm font-semibold shrink-0"
               style="background: var(--rl-surface); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                Kembali ke Event Management
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-md px-4 py-3 text-sm font-medium" style="background: var(--rl-surface); color: var(--rl-text); border: 1px solid var(--rl-accent);">
                {{ session('success') }}
            </div>
        @endif

        @if(!$tableReady)
            <div class="p-5 rounded-lg text-sm" style="background: var(--rl-surface); border: 1px solid #f59e0b; color: var(--rl-text);">
                Tabel <code>running_event_reports</code> belum tersedia. Jalankan <code>php artisan migrate</code> terlebih dahulu.
            </div>
        @else
            <div class="flex flex-wrap gap-2">
                @foreach($tabs as $key => $label)
                    <a href="{{ route('admin.events.reports.index', ['status' => $key]) }}"
                       class="px-3.5 py-2 rounded-md text-xs font-semibold transition"
                       style="{{ $status === $key ? 'background: var(--rl-accent); color: var(--rl-accent-fg);' : 'background: var(--rl-surface); color: var(--rl-text-secondary); border: 1px solid var(--rl-border);' }}">
                        {{ $label }} <span class="font-mono ml-1">({{ $counts[$key] ?? 0 }})</span>
                    </a>
                @endforeach
            </div>

            <div class="rounded-lg overflow-hidden" style="background: var(--rl-surface); border: 1px solid var(--rl-border);">
                @if($reports->count() === 0)
                    <div class="p-10 text-center text-sm" style="color: var(--rl-muted);">
                        Belum ada laporan event pada filter ini.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm">
                            <thead style="background: var(--rl-surface-2); color: var(--rl-muted);" class="text-xs uppercase">
                                <tr>
                                    <th class="px-4 py-3 font-semibold">Event</th>
                                    <th class="px-4 py-3 font-semibold">Alasan &amp; Keterangan</th>
                                    <th class="px-4 py-3 font-semibold">Pelapor</th>
                                    <th class="px-4 py-3 font-semibold">Tindak Lanjut</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($reports as $report)
                                    <tr class="align-top" style="border-top: 1px solid var(--rl-border);">
                                        <td class="px-4 py-4" style="min-width: 220px;">
                                            @if($report->event)
                                                <a href="{{ route('admin.events.edit', $report->event->id) }}"
                                                   class="font-semibold hover:underline block"
                                                   style="color: var(--rl-text);">
                                                    {{ $report->event->name }}
                                                </a>
                                                <div class="text-xs font-mono mt-0.5" style="color: var(--rl-muted);">
                                                    {{ $report->event->start_at?->format('d M Y H:i') }} · {{ ucfirst($report->event->status) }}
                                                </div>
                                                @if($report->event->slug)
                                                    <a href="{{ route('running-event.detail', $report->event->slug) }}"
                                                       target="_blank"
                                                       rel="noopener noreferrer"
                                                       class="text-xs font-semibold hover:underline mt-1 inline-block"
                                                       style="color: var(--rl-text-secondary);">
                                                        Lihat halaman publik &rarr;
                                                    </a>
                                                @endif
                                            @else
                                                <span style="color: var(--rl-muted);">Event sudah dihapus</span>
                                            @endif
                                        </td>

                                        <td class="px-4 py-4" style="min-width: 240px;">
                                            <span class="inline-block px-2 py-0.5 rounded text-xs font-semibold" style="background: var(--rl-surface-2); color: var(--rl-text); border: 1px solid var(--rl-border);">
                                                {{ $report->reason_label }}
                                            </span>
                                            <p class="text-xs mt-2 leading-relaxed whitespace-pre-line" style="color: var(--rl-text-secondary);">{{ $report->details }}</p>
                                            <div class="text-xs font-mono mt-2" style="color: var(--rl-muted);">
                                                {{ $report->created_at?->format('d M Y, H:i') }}
                                            </div>
                                        </td>

                                        <td class="px-4 py-4 text-xs" style="min-width: 160px; color: var(--rl-text-secondary);">
                                            <div class="font-semibold" style="color: var(--rl-text);">{{ optional($report->reporter)->name ?: 'Pengunjung Tamu' }}</div>
                                            @if($report->reporter_contact)
                                                <div class="font-mono mt-1 break-all">{{ $report->reporter_contact }}</div>
                                            @endif
                                            @if($report->ip_address)
                                                <div class="font-mono mt-1" style="color: var(--rl-muted);">IP: {{ $report->ip_address }}</div>
                                            @endif
                                        </td>

                                        <td class="px-4 py-4" style="min-width: 240px;">
                                            <span class="inline-block px-2 py-0.5 rounded text-xs font-bold"
                                                  style="{{ $report->status === 'resolved' ? 'background: var(--rl-accent); color: var(--rl-accent-fg);' : 'background: var(--rl-surface-2); color: var(--rl-text); border: 1px solid var(--rl-border-strong);' }}">
                                                {{ $report->status_label }}
                                            </span>

                                            <form method="POST" action="{{ route('admin.events.reports.status', $report->id) }}" class="mt-3 space-y-2">
                                                @csrf
                                                <select name="status" class="w-full rounded-md text-xs px-2.5 py-2" style="background: var(--rl-bg); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                                                    @foreach(\App\Models\RunningEventReport::STATUSES as $val => $lbl)
                                                        <option value="{{ $val }}" @selected($report->status === $val)>{{ $lbl }}</option>
                                                    @endforeach
                                                </select>
                                                <textarea name="admin_note" rows="2" placeholder="Catatan admin (opsional)" class="w-full rounded-md text-xs px-2.5 py-2" style="background: var(--rl-bg); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">{{ $report->admin_note }}</textarea>
                                                <label class="flex items-center gap-2 text-xs" style="color: var(--rl-text-secondary);">
                                                    <input type="checkbox" name="unpublish_event" value="1" class="rounded">
                                                    <span>Kembalikan event ke Draft</span>
                                                </label>
                                                <button type="submit" class="w-full px-3 py-2 rounded-md text-xs font-bold cursor-pointer" style="background: var(--rl-accent); color: var(--rl-accent-fg);">
                                                    Simpan Status
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if($reports->hasPages())
                        <div class="p-4" style="border-top: 1px solid var(--rl-border);">
                            {{ $reports->links() }}
                        </div>
                    @endif
                @endif
            </div>
        @endif
    </div>
</div>
@endsection
