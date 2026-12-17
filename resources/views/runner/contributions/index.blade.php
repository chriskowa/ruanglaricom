@extends('layouts.pacerhub')

@section('title', 'Kelola Event & Poin Saya')

@section('content')
    @php
        $withSidebar = true;
        $user = auth()->user();
        $walletBalance = (float) ($wallet->balance ?? 0);
        $walletLocked = (float) ($wallet->locked_balance ?? 0);
        $wdProgressPct = $minWdIdr > 0 ? min(100, (int) round(($walletBalance / $minWdIdr) * 100)) : 0;
        $hasBankInfo = ! empty($user->bank_name) && ! empty($user->bank_account_name) && ! empty($user->bank_account_number);
        $maxRedeemable = (int) floor($stats['total_points'] / 100) * 100;
    @endphp

    <div class="min-h-screen pt-0 pb-12 px-4 md:px-8">
        <div class="max-w-6xl mx-auto space-y-6">
            {{-- Header --}}
            <div class="flex items-start justify-between gap-4 flex-wrap pt-4">
                <div>
                    <h1 class="text-2xl font-bold text-rl-text" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                        Kelola Event &amp; Poin Saya
                    </h1>
                    <p class="text-sm text-rl-secondary mt-1">
                        Kumpulkan poin dari event dan GPX yang disetujui, tukar ke saldo dompet (1 PTS = Rp {{ number_format($rateIdr, 0, ',', '.') }}), lalu ajukan withdraw ke rekening bank.
                    </p>
                </div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <a href="{{ route('runner.gpx.index') }}" class="px-4 py-2.5 rounded-md bg-rl-surface border border-rl-border text-rl-text font-semibold text-xs hover:border-rl-accent transition">
                        Kelola My GPX
                    </a>
                    <a href="{{ route('events.index') }}?submit=1" class="px-4 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition">
                        + Submit Event (+100 PTS)
                    </a>
                </div>
            </div>

            @if(session('success'))
                <div class="rounded-md bg-rl-surface border border-rl-accent px-4 py-3 text-xs font-semibold text-rl-text flex items-center gap-2">
                    <i class="fas fa-check-circle" style="color: var(--rl-accent);"></i>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error'))
                <div class="rounded-md bg-rose-950 border border-rose-800 px-4 py-3 text-xs font-semibold text-rose-100 flex items-center gap-2">
                    <i class="fas fa-exclamation-circle text-rose-300"></i>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="rounded-md bg-rose-950 border border-rose-800 px-4 py-3 text-xs font-semibold text-rose-100">
                    {{ $errors->first() }}
                </div>
            @endif

            {{-- Summary Stats --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5">
                    <div class="text-xs text-rl-muted">Poin Runner Aktif</div>
                    <div class="text-2xl font-bold font-mono text-rl-text mt-1">{{ number_format($stats['total_points']) }} <span class="text-xs font-semibold text-rl-muted">PTS</span></div>
                    <div class="text-xs text-rl-secondary mt-2">Setara <span class="font-mono font-semibold text-rl-text">Rp {{ number_format($stats['points_value_idr'], 0, ',', '.') }}</span></div>
                </div>
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5">
                    <div class="text-xs text-rl-muted">Event Disubmit</div>
                    <div class="text-2xl font-bold font-mono text-rl-text mt-1">{{ number_format($stats['event_total']) }}</div>
                    <div class="text-xs text-rl-secondary mt-2">
                        {{ $stats['event_approved'] }} disetujui, {{ $stats['event_pending'] }} menunggu
                    </div>
                </div>
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5">
                    <div class="text-xs text-rl-muted">Poin Submit Event</div>
                    <div class="text-2xl font-bold font-mono text-rl-text mt-1">+{{ number_format($stats['points_from_events']) }}</div>
                    <div class="text-xs text-rl-secondary mt-2">+100 PTS (Rp 1.000) per event disetujui</div>
                </div>
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5">
                    <div class="text-xs text-rl-muted">Sudah Ditukar ke Dompet</div>
                    <div class="text-2xl font-bold font-mono text-rl-text mt-1">Rp {{ number_format($stats['redeemed_idr'], 0, ',', '.') }}</div>
                    <div class="text-xs text-rl-secondary mt-2">{{ number_format($stats['redeemed_points']) }} PTS telah dicairkan</div>
                </div>
            </div>

            {{-- Tukar Poin -> Saldo Dompet & Withdraw Panel --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                {{-- Form Tukar Poin --}}
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-semibold text-rl-text" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                                Tukar Poin ke Saldo Dompet
                            </h2>
                            <p class="text-xs text-rl-secondary mt-1">
                                Kurs tetap 1 Poin = Rp {{ number_format($rateIdr, 0, ',', '.') }}. Minimal {{ $minRedeemPoints }} poin (kelipatan 100 PTS).
                            </p>
                        </div>
                        <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-xs font-mono text-rl-text shrink-0">
                            100 PTS = Rp 1.000
                        </span>
                    </div>

                    <form method="POST" action="{{ route('runner.contributions.redeem') }}" class="space-y-3.5" id="redeem-points-form">
                        @csrf
                        <input type="hidden" name="tab" value="{{ $activeTab }}">

                        <div class="flex flex-wrap gap-2">
                            @foreach([100, 500, 1000] as $preset)
                                <button type="button"
                                        data-redeem-preset="{{ $preset }}"
                                        class="redeem-preset-btn px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-mono text-rl-text hover:border-rl-accent transition cursor-pointer {{ $maxRedeemable < $preset ? 'opacity-50' : '' }}">
                                    {{ number_format($preset) }} PTS (Rp {{ number_format($preset * $rateIdr, 0, ',', '.') }})
                                </button>
                            @endforeach
                            @if($maxRedeemable >= $minRedeemPoints)
                                <button type="button"
                                        data-redeem-preset="{{ $maxRedeemable }}"
                                        class="redeem-preset-btn px-3 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition cursor-pointer">
                                    Semua ({{ number_format($maxRedeemable) }} PTS)
                                </button>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                            <div class="sm:col-span-7">
                                <label for="redeem-points-input" class="block text-xs font-semibold text-rl-secondary mb-1.5">
                                    Jumlah Poin yang Ditukar
                                </label>
                                <input id="redeem-points-input"
                                       name="points"
                                       type="number"
                                       min="{{ $minRedeemPoints }}"
                                       step="100"
                                       max="{{ max($minRedeemPoints, $maxRedeemable) }}"
                                       value="{{ old('points', $maxRedeemable >= $minRedeemPoints ? $minRedeemPoints : '') }}"
                                       placeholder="Contoh: 100"
                                       class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2.5 text-sm font-mono text-rl-text focus:outline-none focus:border-rl-accent"
                                       {{ $maxRedeemable < $minRedeemPoints ? 'disabled' : '' }}>
                            </div>
                            <div class="sm:col-span-5">
                                <div class="text-xs text-rl-muted mb-1.5">Nilai Masuk Dompet</div>
                                <div id="redeem-idr-preview" class="rounded-md bg-rl-surface-2 border border-rl-border px-3 py-2.5 text-sm font-mono font-bold text-rl-text">
                                    Rp {{ number_format(($maxRedeemable >= $minRedeemPoints ? (int) old('points', $minRedeemPoints) : 0) * $rateIdr, 0, ',', '.') }}
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-3 pt-1 flex-wrap">
                            <div class="text-xs text-rl-muted">
                                @if($maxRedeemable < $minRedeemPoints)
                                    Butuh minimal {{ $minRedeemPoints }} poin aktif untuk menukar ke dompet.
                                @else
                                    Saldo langsung masuk ke dompet setelah dikonfirmasi.
                                @endif
                            </div>
                            <button type="submit"
                                    class="px-4 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                    {{ $maxRedeemable < $minRedeemPoints ? 'disabled' : '' }}>
                                Tukar ke Saldo Dompet
                            </button>
                        </div>
                    </form>
                </div>

                {{-- Status Dompet & Withdraw --}}
                <div class="rounded-lg bg-rl-surface border border-rl-border p-5 flex flex-col justify-between space-y-4">
                    <div class="space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-semibold text-rl-text" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                                    Saldo Dompet &amp; Withdraw
                                </h2>
                                <p class="text-xs text-rl-secondary mt-1">
                                    Saldo dompet dapat digunakan untuk daftar event, program, atau ditarik (WD) ke rekening bank (min. Rp {{ number_format($minWdIdr, 0, ',', '.') }}).
                                </p>
                            </div>
                            <a href="{{ route('wallet.index') }}" class="text-xs font-semibold underline text-rl-secondary hover:text-rl-text shrink-0">
                                Buka Wallet
                            </a>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="rounded-md bg-rl-surface-2 border border-rl-border p-3">
                                <div class="text-xs text-rl-muted">Saldo Aktif</div>
                                <div class="text-lg font-bold font-mono text-rl-text mt-0.5">Rp {{ number_format($walletBalance, 0, ',', '.') }}</div>
                            </div>
                            <div class="rounded-md bg-rl-surface-2 border border-rl-border p-3">
                                <div class="text-xs text-rl-muted">Pending WD</div>
                                <div class="text-lg font-bold font-mono text-rl-text mt-0.5">Rp {{ number_format($walletLocked, 0, ',', '.') }}</div>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between text-xs mb-1.5">
                                <span class="text-rl-secondary">Target Minimal WD Bank</span>
                                <span class="font-mono text-rl-text">Rp {{ number_format($walletBalance, 0, ',', '.') }} / Rp {{ number_format($minWdIdr, 0, ',', '.') }}</span>
                            </div>
                            <div class="w-full h-2 rounded-sm bg-rl-surface-2 overflow-hidden border border-rl-border">
                                <div class="h-full bg-rl-accent rounded-sm transition-all" style="width: {{ $wdProgressPct }}%;"></div>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-rl-border flex items-center justify-between gap-3 flex-wrap">
                        @if(! $hasBankInfo)
                            <div class="text-xs text-rl-secondary">
                                Lengkapi rekening bank di profil sebelum mengajukan WD.
                            </div>
                            <a href="{{ route('profile.show') }}" class="px-4 py-2 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition">
                                Lengkapi Data Bank
                            </a>
                        @else
                            <div class="text-xs text-rl-secondary">
                                Rekening: <span class="font-semibold text-rl-text">{{ $user->bank_name }}</span> &middot; <span class="font-mono">{{ $user->bank_account_number }}</span>
                            </div>
                            <button type="button"
                                    id="open-quick-wd-modal"
                                    class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                    {{ $walletBalance < $minWdIdr ? 'disabled' : '' }}>
                                Ajukan Withdraw
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            {{-- Tab Switcher --}}
            <div class="flex items-center justify-between gap-4 flex-wrap border-b border-rl-border pb-3">
                <div class="flex items-center gap-2">
                    <a href="{{ route('runner.contributions.index', array_merge(request()->except('points_page'), ['tab' => 'events'])) }}"
                       class="px-4 py-2 rounded-md text-xs font-bold transition {{ $activeTab === 'events' ? 'bg-rl-accent text-rl-accent-fg' : 'bg-rl-surface border border-rl-border text-rl-secondary hover:text-rl-text' }}">
                        Riwayat Event Disubmit ({{ $stats['event_total'] }})
                    </a>
                    <a href="{{ route('runner.contributions.index', array_merge(request()->except('events_page'), ['tab' => 'points'])) }}"
                       class="px-4 py-2 rounded-md text-xs font-bold transition {{ $activeTab === 'points' ? 'bg-rl-accent text-rl-accent-fg' : 'bg-rl-surface border border-rl-border text-rl-secondary hover:text-rl-text' }}">
                        Riwayat Poin, Tukar &amp; GPX
                    </a>
                </div>
                <div class="text-xs text-rl-muted">
                    Poin masuk otomatis saat pengajuan event atau rute GPX disetujui admin.
                </div>
            </div>

            @if($activeTab === 'events')
                {{-- Filter Bar --}}
                <form method="GET" action="{{ route('runner.contributions.index') }}" class="rounded-lg bg-rl-surface border border-rl-border p-4 flex flex-wrap items-center justify-between gap-3">
                    <input type="hidden" name="tab" value="events">
                    <div class="flex items-center gap-2.5 flex-wrap flex-1">
                        <input type="text" name="q" value="{{ $search }}" placeholder="Cari nama event atau lokasi..." class="w-full sm:w-64 bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-xs text-rl-text placeholder-rl-muted focus:outline-none focus:border-rl-accent">
                        <select name="status" class="bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-xs text-rl-text focus:outline-none focus:border-rl-accent">
                            <option value="all" @selected($status === 'all')>Semua Status</option>
                            <option value="pending" @selected($status === 'pending')>Menunggu Tinjauan</option>
                            <option value="approved" @selected($status === 'approved')>Disetujui</option>
                            <option value="rejected" @selected($status === 'rejected')>Ditolak</option>
                        </select>
                        <button type="submit" class="px-4 py-2 rounded-md bg-rl-surface-2 border border-rl-border text-rl-text font-semibold text-xs hover:border-rl-accent transition cursor-pointer">
                            Filter
                        </button>
                        @if($search !== '' || ($status !== '' && $status !== 'all'))
                            <a href="{{ route('runner.contributions.index', ['tab' => 'events']) }}" class="text-xs text-rl-muted hover:text-rl-text underline">
                                Reset
                            </a>
                        @endif
                    </div>
                </form>

                {{-- Submitted Events List --}}
                <div class="rounded-lg bg-rl-surface border border-rl-border overflow-hidden">
                    @if($submissions->isEmpty())
                        <div class="p-8 text-center space-y-3">
                            <div class="text-base font-semibold text-rl-text">Belum ada event yang Anda ajukan</div>
                            <p class="text-xs text-rl-secondary max-w-md mx-auto">
                                Bagikan jadwal event lari dari komunitas atau kota Anda ke Jadwal Lari Nasional tanpa OTP dan dapatkan +100 Poin (senilai Rp 1.000) setelah disetujui admin.
                            </p>
                            <div class="pt-1">
                                <a href="{{ route('events.index') }}?submit=1" class="inline-block px-4 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs">
                                    + Submit Event Pertama
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="border-b border-rl-border bg-rl-surface-2 text-xs text-rl-muted">
                                        <th class="py-3 px-4 font-semibold">Nama Event</th>
                                        <th class="py-3 px-4 font-semibold">Tanggal &amp; Lokasi</th>
                                        <th class="py-3 px-4 font-semibold">Status</th>
                                        <th class="py-3 px-4 font-semibold">Poin</th>
                                        <th class="py-3 px-4 font-semibold text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-rl-border text-sm">
                                    @foreach($submissions as $item)
                                        @php
                                            $cityLabel = $cityNames[$item->city_id] ?? $item->city_text ?? '-';
                                            $typeLabel = $raceTypeNames[$item->race_type_id] ?? null;
                                            $statusMap = [
                                                'pending' => ['label' => 'Menunggu', 'cls' => 'bg-amber-950 text-amber-200 border border-amber-800'],
                                                'approved' => ['label' => 'Disetujui', 'cls' => 'bg-rl-accent text-rl-accent-fg font-bold'],
                                                'rejected' => ['label' => 'Ditolak', 'cls' => 'bg-rose-950 text-rose-200 border border-rose-800'],
                                            ];
                                            $badge = $statusMap[$item->status] ?? ['label' => ucfirst((string) $item->status), 'cls' => 'bg-rl-surface-2 text-rl-secondary'];
                                        @endphp
                                        <tr class="hover:bg-rl-surface-2/60 transition">
                                            <td class="py-3.5 px-4 align-top">
                                                <div class="font-semibold text-rl-text">{{ $item->event_name }}</div>
                                                <div class="text-xs text-rl-muted mt-0.5">
                                                    Dikirim {{ $item->created_at?->format('d M Y H:i') }}
                                                    @if($typeLabel)
                                                        &middot; {{ $typeLabel }}
                                                    @endif
                                                </div>
                                                @if(!empty($item->review_note))
                                                    <div class="mt-1.5 rounded bg-rl-surface-2 border border-rl-border px-2.5 py-1.5 text-xs text-rl-secondary">
                                                        Catatan Admin: {{ $item->review_note }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="py-3.5 px-4 align-top">
                                                <div class="text-xs font-mono text-rl-text">
                                                    {{ $item->event_date?->format('d M Y') ?? '-' }}
                                                    @if($item->start_time)
                                                        ({{ \Illuminate\Support\Str::limit($item->start_time, 5, '') }})
                                                    @endif
                                                </div>
                                                <div class="text-xs text-rl-secondary mt-0.5">{{ $item->location_name }}</div>
                                                <div class="text-xs text-rl-muted">{{ $cityLabel }}</div>
                                            </td>
                                            <td class="py-3.5 px-4 align-top">
                                                <span class="inline-block px-2 py-0.5 rounded text-xs {{ $badge['cls'] }}">
                                                    {{ $badge['label'] }}
                                                </span>
                                            </td>
                                            <td class="py-3.5 px-4 align-top">
                                                @if((int) $item->points_awarded > 0)
                                                    <div class="font-mono text-xs font-bold text-rl-text">+{{ (int) $item->points_awarded }} PTS</div>
                                                    <div class="text-[11px] font-mono text-rl-muted">Rp {{ number_format((int) $item->points_awarded * $rateIdr, 0, ',', '.') }}</div>
                                                @elseif($item->status === 'pending')
                                                    <div class="font-mono text-xs text-rl-secondary">Estimasi +100 PTS</div>
                                                    <div class="text-[11px] text-rl-muted">Cair saat disetujui</div>
                                                @else
                                                    <span class="font-mono text-xs text-rl-muted">0 PTS</span>
                                                @endif
                                            </td>
                                            <td class="py-3.5 px-4 align-top text-right">
                                                <div class="inline-flex items-center gap-2">
                                                    @if(!empty($item->registration_link))
                                                        <a href="{{ $item->registration_link }}" target="_blank" rel="noopener" class="px-2.5 py-1.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-text hover:border-rl-accent transition">
                                                            Tautan
                                                        </a>
                                                    @endif
                                                    @if($item->status === 'pending')
                                                        <form method="POST" action="{{ route('runner.contributions.destroy', $item->id) }}" onsubmit="return confirm('Batalkan pengajuan event ini?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="px-2.5 py-1.5 rounded-md bg-rose-950 border border-rose-800 text-xs text-rose-100 hover:bg-rose-900 transition cursor-pointer">
                                                                Batalkan
                                                            </button>
                                                        </form>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @if($submissions->hasPages())
                            <div class="p-4 border-t border-rl-border">
                                {{ $submissions->links() }}
                            </div>
                        @endif
                    @endif
                </div>
            @else
                {{-- Tab: Riwayat Poin, Tukar & GPX --}}
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <div class="lg:col-span-2 rounded-lg bg-rl-surface border border-rl-border overflow-hidden">
                        <div class="px-5 py-4 border-b border-rl-border flex items-center justify-between gap-2">
                            <h2 class="text-base font-semibold text-rl-text" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                                Buku Kas Poin Runner
                            </h2>
                            <span class="text-xs font-mono text-rl-muted">Saldo {{ number_format($stats['total_points']) }} PTS</span>
                        </div>

                        @if($achievements->isEmpty())
                            <div class="p-8 text-center space-y-2">
                                <div class="text-sm font-semibold text-rl-text">Belum ada riwayat poin tercatat</div>
                                <p class="text-xs text-rl-secondary">
                                    Submit event lari baru atau unggah rute GPX untuk mulai mengumpulkan poin runner.
                                </p>
                            </div>
                        @else
                            <div class="divide-y divide-rl-border">
                                @foreach($achievements as $log)
                                    @php
                                        $activityLabels = [
                                            'submit_event' => 'Submit Event Lari',
                                            'submit_gpx' => 'Unggah Database GPX',
                                            'redeem_wallet' => 'Tukar Poin ke Dompet',
                                        ];
                                        $label = $activityLabels[$log->activity_type] ?? ucwords(str_replace('_', ' ', (string) $log->activity_type));
                                        $detailTitle = null;
                                        $detailUrl = null;
                                        if ($log->activity_type === 'submit_event' && $log->reference_id) {
                                            $detailTitle = $achievementEventTitles[(int) $log->reference_id] ?? null;
                                        } elseif ($log->activity_type === 'submit_gpx' && $log->reference_id) {
                                            $gpxItem = $achievementGpxItems[(int) $log->reference_id] ?? null;
                                            if ($gpxItem) {
                                                $detailTitle = $gpxItem->title;
                                                $detailUrl = route('gpx.show', $gpxItem->slug);
                                            }
                                        } elseif ($log->activity_type === 'redeem_wallet' && $log->reference_id) {
                                            $redeemItem = $achievementRedemptions[(int) $log->reference_id] ?? null;
                                            if ($redeemItem) {
                                                $detailTitle = 'Saldo masuk ke dompet: Rp '.number_format((float) $redeemItem->amount_idr, 0, ',', '.');
                                                $detailUrl = route('wallet.index');
                                            }
                                        }
                                        $ptsVal = (int) $log->points;
                                    @endphp
                                    <div class="px-5 py-3.5 flex items-center justify-between gap-4">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text">
                                                    {{ $label }}
                                                </span>
                                                <span class="text-xs text-rl-muted font-mono">
                                                    {{ $log->created_at?->format('d M Y, H:i') }}
                                                </span>
                                            </div>
                                            @if($detailTitle)
                                                <div class="text-xs text-rl-secondary mt-1 truncate">
                                                    @if($detailUrl)
                                                        <a href="{{ $detailUrl }}" class="underline hover:text-rl-text">{{ $detailTitle }}</a>
                                                    @else
                                                        {{ $detailTitle }}
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                        <div class="font-mono text-sm font-bold shrink-0 {{ $ptsVal < 0 ? 'text-rl-secondary' : 'text-rl-text' }}">
                                            {{ $ptsVal > 0 ? '+' : '' }}{{ number_format($ptsVal) }} PTS
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            @if($achievements->hasPages())
                                <div class="p-4 border-t border-rl-border">
                                    {{ $achievements->links() }}
                                </div>
                            @endif
                        @endif
                    </div>

                    {{-- Side Panel: Kontribusi GPX & Status WD --}}
                    <div class="space-y-5 self-start">
                        @if($recentWithdrawals->isNotEmpty())
                            <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-3">
                                <div class="flex items-center justify-between gap-2">
                                    <h2 class="text-base font-semibold text-rl-text" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                                        Permintaan WD Terakhir
                                    </h2>
                                    <a href="{{ route('wallet.index') }}" class="text-xs font-semibold underline text-rl-secondary hover:text-rl-text">
                                        Detail
                                    </a>
                                </div>
                                <div class="space-y-2">
                                    @foreach($recentWithdrawals as $wd)
                                        <div class="rounded-md bg-rl-surface-2 border border-rl-border p-3 flex items-center justify-between gap-2">
                                            <div>
                                                <div class="text-xs font-mono font-bold text-rl-text">Rp {{ number_format((float) $wd->amount, 0, ',', '.') }}</div>
                                                <div class="text-[11px] text-rl-muted">{{ $wd->created_at?->format('d M Y H:i') }}</div>
                                            </div>
                                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold bg-rl-surface border border-rl-border text-rl-text">
                                                {{ ucfirst($wd->status) }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="rounded-lg bg-rl-surface border border-rl-border p-5 space-y-4">
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="text-base font-semibold text-rl-text" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                                    Rute GPX Saya
                                </h2>
                                <a href="{{ route('runner.gpx.index') }}" class="text-xs font-semibold underline text-rl-secondary hover:text-rl-text">
                                    Lihat Semua
                                </a>
                            </div>

                            @if($recentGpx->isEmpty())
                                <p class="text-xs text-rl-secondary">
                                    Belum ada file GPX yang Anda unggah. Unggah rute lari untuk mendapatkan +10 PTS setelah disetujui.
                                </p>
                            @else
                                <div class="space-y-2.5">
                                    @foreach($recentGpx as $gpx)
                                        <a href="{{ route('gpx.show', $gpx->slug) }}" class="block rounded-md bg-rl-surface-2 border border-rl-border p-3 hover:border-rl-accent transition">
                                            <div class="text-xs font-semibold text-rl-text truncate">{{ $gpx->title }}</div>
                                            <div class="text-xs text-rl-muted mt-0.5 flex items-center justify-between gap-2">
                                                <span>{{ $gpx->city ?: 'Indonesia' }}</span>
                                                <span class="font-mono">{{ number_format((float) ($gpx->distance_km ?? 0), 1) }} km</span>
                                            </div>
                                        </a>
                                    @endforeach
                                </div>
                            @endif

                            <div class="pt-2 border-t border-rl-border flex flex-col gap-2">
                                <a href="{{ route('gpx.index') }}" class="w-full text-center px-3 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs">
                                    + Unggah GPX Baru (+10 PTS)
                                </a>
                                <a href="{{ route('events.index') }}?submit=1" class="w-full text-center px-3 py-2 rounded-md bg-rl-surface-2 border border-rl-border text-rl-text font-semibold text-xs hover:border-rl-accent transition">
                                    + Submit Event Baru (+100 PTS)
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Modal Withdraw Cepat --}}
    @if($hasBankInfo)
        <div id="quick-wd-modal" role="dialog" aria-modal="true" aria-labelledby="quick-wd-title" class="hidden fixed inset-0 z-[1950] flex items-center justify-center p-4 bg-slate-950/85">
            <div class="w-full max-w-md rounded-lg bg-rl-surface border border-rl-border p-6 space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-rl-border pb-3">
                    <div>
                        <h3 id="quick-wd-title" class="text-base font-semibold text-rl-text" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                            Ajukan Withdraw Saldo Dompet
                        </h3>
                        <p class="text-xs text-rl-secondary mt-0.5">
                            Transfer ke {{ $user->bank_name }} ({{ $user->bank_account_number }} a.n. {{ $user->bank_account_name }}).
                        </p>
                    </div>
                    <button type="button" id="close-quick-wd-modal" class="w-8 h-8 rounded-md bg-rl-surface-2 text-rl-text font-bold cursor-pointer">&times;</button>
                </div>

                <div id="quick-wd-alert" class="hidden rounded-md px-3 py-2.5 text-xs border"></div>

                <form id="quick-wd-form" class="space-y-4">
                    <div>
                        <label for="quick-wd-amount" class="block text-xs font-semibold text-rl-secondary mb-1.5">
                            Nominal Withdraw (Min. Rp {{ number_format($minWdIdr, 0, ',', '.') }})
                        </label>
                        <input id="quick-wd-amount"
                               name="amount"
                               type="number"
                               min="{{ $minWdIdr }}"
                               max="{{ (int) floor($walletBalance) }}"
                               value="{{ $walletBalance >= $minWdIdr ? (int) floor($walletBalance) : $minWdIdr }}"
                               required
                               class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2.5 text-sm font-mono text-rl-text focus:outline-none focus:border-rl-accent">
                        <div class="text-xs text-rl-muted mt-1">
                            Saldo tersedia: Rp {{ number_format($walletBalance, 0, ',', '.') }}. Admin akan menerima notifikasi otomatis untuk memproses transfer.
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-rl-border">
                        <button type="button" id="cancel-quick-wd-modal" class="px-4 py-2 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text cursor-pointer">
                            Batal
                        </button>
                        <button type="submit" id="submit-quick-wd-btn" class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold cursor-pointer">
                            Kirim Permintaan WD
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
<script>
(function () {
    const rateIdr = {{ (int) $rateIdr }};
    const pointsInput = document.getElementById('redeem-points-input');
    const previewEl = document.getElementById('redeem-idr-preview');

    function updatePreview() {
        if (!pointsInput || !previewEl) return;
        const val = Math.max(0, parseInt(pointsInput.value || '0', 10));
        previewEl.textContent = 'Rp ' + (val * rateIdr).toLocaleString('id-ID');
    }

    pointsInput?.addEventListener('input', updatePreview);
    document.querySelectorAll('.redeem-preset-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!pointsInput || pointsInput.disabled) return;
            pointsInput.value = btn.getAttribute('data-redeem-preset') || '';
            updatePreview();
        });
    });

    const wdModal = document.getElementById('quick-wd-modal');
    const wdAlert = document.getElementById('quick-wd-alert');
    const openWd = () => {
        if (!wdModal) return;
        if (wdAlert) wdAlert.classList.add('hidden');
        wdModal.classList.remove('hidden');
    };
    const closeWd = () => {
        if (!wdModal) return;
        wdModal.classList.add('hidden');
    };
    document.getElementById('open-quick-wd-modal')?.addEventListener('click', openWd);
    document.getElementById('close-quick-wd-modal')?.addEventListener('click', closeWd);
    document.getElementById('cancel-quick-wd-modal')?.addEventListener('click', closeWd);

    document.getElementById('quick-wd-form')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const btn = document.getElementById('submit-quick-wd-btn');
        const amount = document.getElementById('quick-wd-amount')?.value;
        btn.disabled = true;
        btn.textContent = 'Mengirim...';
        try {
            const resp = await fetch(@json(route('wallet.withdraw')), {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
                },
                body: new URLSearchParams({ amount: amount || '' })
            });
            const data = await resp.json();
            if (resp.ok && data.success) {
                if (wdAlert) {
                    wdAlert.textContent = data.message || 'Permintaan withdraw berhasil dikirim.';
                    wdAlert.className = 'rounded-md px-3 py-2.5 text-xs border bg-rl-surface-2 border-rl-accent text-rl-text';
                }
                setTimeout(() => window.location.reload(), 900);
            } else {
                const msg = data?.errors ? Object.values(data.errors).flat()[0] : (data?.message || 'Gagal mengajukan withdraw.');
                if (wdAlert) {
                    wdAlert.textContent = msg;
                    wdAlert.className = 'rounded-md px-3 py-2.5 text-xs border bg-rose-950 border-rose-800 text-rose-100';
                }
                btn.disabled = false;
                btn.textContent = 'Kirim Permintaan WD';
            }
        } catch (err) {
            if (wdAlert) {
                wdAlert.textContent = 'Terjadi gangguan jaringan.';
                wdAlert.className = 'rounded-md px-3 py-2.5 text-xs border bg-rose-950 border-rose-800 text-rose-100';
            }
            btn.disabled = false;
            btn.textContent = 'Kirim Permintaan WD';
        }
    });
})();
</script>
@endpush
