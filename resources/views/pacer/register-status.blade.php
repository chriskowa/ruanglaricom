@extends('layouts.pacerhub', [
    'skipHeavyAssets' => true,
    'skipLoader' => true,
    'supportsLightTheme' => true,
])

@section('title', 'Status Pendaftaran Pacer | RuangLari')

@section('content')
<div class="rl27-page min-h-screen pt-0">
    <header class="rl27-detail-hero rl-keep-dark">
        <div class="rl27-container space-y-4">
            <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-[11px] rl27-mono text-slate-300">
                <a href="{{ url('/') }}" class="hover:underline" style="color: var(--rl27-hero-accent);">Beranda</a>
                <span>/</span>
                <a href="{{ route('pacer.index') }}" class="hover:underline" style="color: var(--rl27-hero-accent);">Cari Pacer</a>
                <span>/</span>
                <span class="text-white">Status Pendaftaran</span>
            </nav>
            <h1>Status Pendaftaran<br><em>Pacer Resmi.</em></h1>
            <p class="rl27-hero-desc">Masukkan email yang kamu gunakan saat mendaftar menjadi pacer RuangLari.</p>
        </div>
    </header>

    <section class="rl27-section">
        <div class="rl27-container max-w-2xl space-y-6">
            @if(session('success'))
                <div class="rounded-md bg-rl-surface border border-rl-accent px-4 py-3 text-sm text-rl-text">{{ session('success') }}</div>
            @endif

            <form method="GET" action="{{ route('pacer.register.status') }}" class="rl27-surface-card p-5 flex flex-col sm:flex-row gap-3">
                <input name="email" type="email" value="{{ $email }}" required placeholder="Masukkan email pendaftaran..."
                       class="rl27-tool-field !min-h-[44px] flex-1">
                <button type="submit" class="rl27-btn rl27-btn-primary !min-h-[44px] !px-5 !text-xs shrink-0">
                    Cek Status <span class="rl27-arrow">&rarr;</span>
                </button>
            </form>

            @if($searched)
                @if($pacer)
                    @php $st = $pacer->statusEnum(); @endphp
                    <div class="rl27-surface-card p-6 space-y-4">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <div class="text-xs text-rl-muted">Nama Pendaftar</div>
                                <div class="text-lg font-bold text-rl-text mt-0.5" style="font-family: var(--rl27-display);">{{ $pacer->user?->name }}</div>
                            </div>
                            <span class="rl27-tag-status">
                                {{ $st->label() }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs font-mono">
                            <div class="rounded-md bg-rl-surface-2 border border-rl-border p-3.5">
                                <span class="text-rl-muted block">Kategori &amp; Range Pace</span>
                                <strong class="text-rl-text mt-1 block">{{ $pacer->category }} &middot; {{ $pacer->pace_range }} /km</strong>
                            </div>
                            <div class="rounded-md bg-rl-surface-2 border border-rl-border p-3.5">
                                <span class="text-rl-muted block">Tanggal Daftar</span>
                                <strong class="text-rl-text mt-1 block">{{ $pacer->created_at?->format('d M Y') }}</strong>
                            </div>
                        </div>

                        @if($pacer->isActive())
                            <div class="rounded-md bg-rl-surface-2 border border-rl-accent p-4 text-xs text-rl-text space-y-3">
                                <p>Selamat! Akun pacer kamu sudah aktif dan tampil di katalog RuangLari. Masuk ke akun untuk mengatur tarif dan addon.</p>
                                <div class="flex flex-wrap gap-2 pt-1">
                                    <a href="{{ route('pacer.rates.index') }}" class="rl27-btn rl27-btn-primary !min-h-[38px] !text-xs">Atur Tarif Saya</a>
                                    <a href="{{ route('pacer.show', $pacer->seo_slug) }}" class="rl27-btn rl27-btn-outline !min-h-[38px] !text-xs">Lihat Profil Publik</a>
                                </div>
                            </div>
                        @elseif($pacer->rejection_note)
                            <div class="rounded-md bg-rose-500/15 border border-rose-500/40 p-4 text-xs text-rose-400">
                                <strong>Catatan Admin:</strong> {{ $pacer->rejection_note }}
                            </div>
                        @else
                            <div class="rounded-md bg-rl-surface-2 border border-rl-border p-4 text-xs text-rl-secondary">
                                Tim admin RuangLari sedang meninjau profil, catatan PB, dan portofolio lomba kamu. Notifikasi otomatis dikirim via email dan WhatsApp begitu status diperbarui.
                            </div>
                        @endif
                    </div>
                @else
                    <div class="rl27-surface-card p-6 text-center text-sm text-rl-secondary space-y-4">
                        <p>Tidak ditemukan pendaftaran pacer untuk email <strong class="text-rl-text">{{ $email }}</strong>.</p>
                        <a href="{{ route('pacer.register') }}" class="rl27-btn rl27-btn-primary !min-h-[40px] !text-xs">
                            Daftar Jadi Pacer
                        </a>
                    </div>
                @endif
            @endif
        </div>
    </section>
</div>
@endsection
