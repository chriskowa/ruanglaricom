@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Pengaturan Poin Kontribusi - Admin RuangLari')

@push('styles')
<style>
    .rl-pts-page { background: var(--rl-bg); color: var(--rl-text); font-family: var(--rl-font-body, 'Inter', sans-serif); }
    .rl-pts-heading { font-family: var(--rl-font-heading, 'Inter Tight', 'Sora', sans-serif); letter-spacing: -0.025em; color: var(--rl-text); }
    .rl-pts-card { background: var(--rl-surface); border: 1px solid var(--rl-border); border-radius: 0.5rem; }
    .rl-pts-input { background: var(--rl-surface-2); border: 1px solid var(--rl-border-strong); color: var(--rl-text); border-radius: 0.375rem; font-family: var(--rl-mono, 'JetBrains Mono', monospace); font-variant-numeric: tabular-nums; }
    .rl-pts-input:focus { outline: 2px solid var(--rl-accent); outline-offset: 1px; }
    .rl-pts-muted { color: var(--rl-muted); }
    .rl-pts-sec { color: var(--rl-text-secondary); }
    .rl-pts-btn-primary { background: var(--rl-accent); color: var(--rl-accent-fg); border-radius: 0.375rem; }
    .rl-pts-btn-primary:hover { background: var(--rl-accent-hover); }
    .rl-pts-btn-secondary { background: var(--rl-surface-2); color: var(--rl-text); border: 1px solid var(--rl-border-strong); border-radius: 0.375rem; }
    .rl-pts-btn-secondary:hover { background: var(--rl-surface-hover); }
    .rl-pts-mono { font-family: var(--rl-mono, 'JetBrains Mono', monospace); font-variant-numeric: tabular-nums; }
</style>
@endpush

@section('content')
<main class="rl-pts-page min-h-screen pt-0 pb-16 px-4 sm:px-6 lg:px-8">
    <div class="max-w-4xl mx-auto space-y-6">
        <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-5 border-b" style="border-color: var(--rl-border);">
            <div>
                <h1 class="rl-pts-heading text-2xl font-bold">Pengaturan Poin Kontribusi</h1>
                <p class="text-sm rl-pts-sec mt-1">
                    Atur poin reward kontribusi event, database GPX, aktivitas RunConnect, serta nilai tukar poin ke saldo runner.
                </p>
            </div>
            <form action="{{ route('admin.point.settings.reset') }}" method="POST" onsubmit="return confirm('Kembalikan seluruh nilai poin ke default?');">
                @csrf
                <button type="submit" class="rl-pts-btn-secondary px-3.5 py-2 text-xs font-semibold cursor-pointer">
                    Reset Default
                </button>
            </form>
        </header>

        @if(session('success'))
            <div role="status" class="rl-pts-card px-4 py-3 text-sm" style="border-color: var(--rl-accent);">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div role="alert" class="rounded-md border px-4 py-3 text-sm" style="background:#450a0a; border-color:#dc2626; color:#fecaca;">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="{{ route('admin.point.settings.update') }}" method="POST" class="space-y-6">
            @csrf

            <!-- Kontribusi Data Publik -->
            <section class="rl-pts-card p-5 sm:p-6 space-y-5">
                <div class="pb-3 border-b" style="border-color: var(--rl-border);">
                    <h2 class="rl-pts-heading text-lg font-semibold">Event Lari &amp; Database GPX</h2>
                    <p class="text-xs rl-pts-muted mt-0.5">Poin diberikan saat submission disetujui admin atau lolos verifikasi otomatis. Isi batas harian 0 untuk tanpa batas.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="submit_event" class="block text-xs font-semibold mb-1.5">Poin Kirim Event Lari</label>
                        <input id="submit_event" name="submit_event" type="number" min="0" max="100000" value="{{ old('submit_event', $config['submit_event']) }}" class="rl-pts-input w-full px-3 py-2 text-sm" required>
                        <p class="text-xs rl-pts-muted mt-1">Setara <span class="rl-pts-mono" data-preview="submit_event">Rp {{ number_format($config['submit_event'] * $config['rate_idr'], 0, ',', '.') }}</span></p>
                    </div>
                    <div>
                        <label for="submit_event_daily_limit" class="block text-xs font-semibold mb-1.5">Batas Event Berpoin / Hari</label>
                        <input id="submit_event_daily_limit" name="submit_event_daily_limit" type="number" min="0" max="100" value="{{ old('submit_event_daily_limit', $config['submit_event_daily_limit']) }}" class="rl-pts-input w-full px-3 py-2 text-sm" required>
                        <p class="text-xs rl-pts-muted mt-1">Default: {{ $defaults['submit_event_daily_limit'] }} event/hari (0 = tanpa batas).</p>
                    </div>
                    <div>
                        <label for="submit_gpx" class="block text-xs font-semibold mb-1.5">Poin Upload Database GPX</label>
                        <input id="submit_gpx" name="submit_gpx" type="number" min="0" max="100000" value="{{ old('submit_gpx', $config['submit_gpx']) }}" class="rl-pts-input w-full px-3 py-2 text-sm" required>
                        <p class="text-xs rl-pts-muted mt-1">Setara <span class="rl-pts-mono" data-preview="submit_gpx">Rp {{ number_format($config['submit_gpx'] * $config['rate_idr'], 0, ',', '.') }}</span></p>
                    </div>
                    <div>
                        <label for="submit_gpx_daily_limit" class="block text-xs font-semibold mb-1.5">Batas GPX Berpoin / Hari</label>
                        <input id="submit_gpx_daily_limit" name="submit_gpx_daily_limit" type="number" min="0" max="100" value="{{ old('submit_gpx_daily_limit', $config['submit_gpx_daily_limit']) }}" class="rl-pts-input w-full px-3 py-2 text-sm" required>
                        <p class="text-xs rl-pts-muted mt-1">Default: {{ $defaults['submit_gpx_daily_limit'] }} rute/hari (0 = tanpa batas).</p>
                    </div>
                </div>
            </section>

            <!-- Komunitas & RunConnect -->
            <section class="rl-pts-card p-5 sm:p-6 space-y-5">
                <div class="pb-3 border-b" style="border-color: var(--rl-border);">
                    <h2 class="rl-pts-heading text-lg font-semibold">RunConnect &amp; Jadwal Komunitas</h2>
                    <p class="text-xs rl-pts-muted mt-0.5">Nilai poin untuk aktivitas interaksi dan pembuatan sesi lari bersama.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label for="create_thread" class="block text-xs font-semibold mb-1.5">Buat Thread / Sesi</label>
                        <input id="create_thread" name="create_thread" type="number" min="0" max="100000" value="{{ old('create_thread', $config['create_thread']) }}" class="rl-pts-input w-full px-3 py-2 text-sm" required>
                    </div>
                    <div>
                        <label for="join_thread" class="block text-xs font-semibold mb-1.5">Gabung Thread</label>
                        <input id="join_thread" name="join_thread" type="number" min="0" max="100000" value="{{ old('join_thread', $config['join_thread']) }}" class="rl-pts-input w-full px-3 py-2 text-sm" required>
                    </div>
                    <div>
                        <label for="upload_recap" class="block text-xs font-semibold mb-1.5">Unggah Rekap Sesi</label>
                        <input id="upload_recap" name="upload_recap" type="number" min="0" max="100000" value="{{ old('upload_recap', $config['upload_recap']) }}" class="rl-pts-input w-full px-3 py-2 text-sm" required>
                    </div>
                </div>
            </section>

            <!-- Nilai Tukar -->
            <section class="rl-pts-card p-5 sm:p-6 space-y-5">
                <div class="pb-3 border-b" style="border-color: var(--rl-border);">
                    <h2 class="rl-pts-heading text-lg font-semibold">Nilai Tukar &amp; Penarikan Poin</h2>
                    <p class="text-xs rl-pts-muted mt-0.5">Berlaku untuk konversi poin ke saldo dompet runner di halaman kontribusi.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="rate_idr" class="block text-xs font-semibold mb-1.5">Nilai 1 Poin (Rupiah)</label>
                        <input id="rate_idr" name="rate_idr" type="number" min="1" max="10000" value="{{ old('rate_idr', $config['rate_idr']) }}" class="rl-pts-input w-full px-3 py-2 text-sm" required>
                    </div>
                    <div>
                        <label for="min_redeem" class="block text-xs font-semibold mb-1.5">Minimal Poin untuk Ditukar</label>
                        <input id="min_redeem" name="min_redeem" type="number" min="1" max="1000000" value="{{ old('min_redeem', $config['min_redeem']) }}" class="rl-pts-input w-full px-3 py-2 text-sm" required>
                        <p class="text-xs rl-pts-muted mt-1">Minimal setara <span class="rl-pts-mono" data-preview="min_redeem">Rp {{ number_format($config['min_redeem'] * $config['rate_idr'], 0, ',', '.') }}</span></p>
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" class="rl-pts-btn-primary px-5 py-2.5 text-sm font-semibold cursor-pointer">
                    Simpan Pengaturan Poin
                </button>
            </div>
        </form>
    </div>
</main>

<script>
(() => {
    const rateEl = document.getElementById('rate_idr');
    const formatIdr = n => 'Rp ' + Math.max(0, Math.round(n)).toLocaleString('id-ID');
    function updatePreviews() {
        const rate = Math.max(1, Number(rateEl?.value || 10));
        ['submit_event', 'submit_gpx', 'min_redeem'].forEach(key => {
            const inp = document.getElementById(key);
            const out = document.querySelector('[data-preview="' + key + '"]');
            if (inp && out) out.textContent = formatIdr(Number(inp.value || 0) * rate);
        });
    }
    ['rate_idr', 'submit_event', 'submit_gpx', 'min_redeem'].forEach(id => {
        document.getElementById(id)?.addEventListener('input', updatePreviews);
    });
})();
</script>
@endsection
