@extends('layouts.pacerhub')

@section('title', 'Status Pendaftaran Pacer | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4">
    <div class="max-w-xl mx-auto pt-10 space-y-6">
        <div class="border-b border-slate-800 pb-5">
            <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                Cek Status Pendaftaran Pacer
            </h1>
            <p class="text-sm text-slate-300 mt-1">
                Masukkan email yang kamu gunakan saat mendaftar menjadi pacer RuangLari.
            </p>
        </div>

        @if(session('success'))
            <div class="rounded-md bg-slate-900 border border-lime-500/40 px-4 py-3 text-sm text-lime-300">{{ session('success') }}</div>
        @endif

        <form method="GET" action="{{ route('pacer.register.status') }}" class="rounded-lg bg-slate-900 border border-slate-800 p-5 flex flex-col sm:flex-row gap-3">
            <input name="email" type="email" value="{{ $email }}" required placeholder="Masukkan email pendaftaran..."
                   class="flex-1 px-3.5 py-2.5 rounded-md bg-slate-950 border border-slate-800 text-sm text-white focus:outline-none focus:border-lime-400">
            <button type="submit" class="px-5 py-2.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-sm transition cursor-pointer">
                Cek Status
            </button>
        </form>

        @if($searched)
            @if($pacer)
                @php $st = $pacer->statusEnum(); @endphp
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-6 space-y-4">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <div class="text-xs text-slate-400">Nama Pendaftar</div>
                            <div class="text-lg font-bold text-white mt-0.5">{{ $pacer->user?->name }}</div>
                        </div>
                        <span class="px-2.5 py-1 rounded text-xs font-mono font-semibold border {{ $st->badgeClass() }}">
                            {{ $st->label() }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-3 text-xs font-mono">
                        <div class="rounded bg-slate-950 border border-slate-800 p-3">
                            <span class="text-slate-400 block">Kategori &amp; Pace</span>
                            <strong class="text-white mt-0.5 block">{{ $pacer->category }} • {{ $pacer->pace }}</strong>
                        </div>
                        <div class="rounded bg-slate-950 border border-slate-800 p-3">
                            <span class="text-slate-400 block">Tanggal Daftar</span>
                            <strong class="text-white mt-0.5 block">{{ $pacer->created_at?->format('d M Y') }}</strong>
                        </div>
                    </div>

                    @if($pacer->isActive())
                        <div class="rounded-md bg-slate-950 border border-lime-800 p-4 text-xs text-lime-200 space-y-2">
                            <p>Selamat! Akun pacer kamu sudah aktif dan tampil di katalog RuangLari. Masuk ke akun untuk mengatur tarif dan addon.</p>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <a href="{{ route('pacer.rates.index') }}" class="px-3.5 py-2 rounded-md bg-lime-400 text-slate-950 font-bold">Atur Tarif Saya</a>
                                <a href="{{ route('pacer.show', $pacer->seo_slug) }}" class="px-3.5 py-2 rounded-md bg-slate-800 text-white font-semibold">Lihat Profil Publik</a>
                            </div>
                        </div>
                    @elseif($pacer->rejection_note)
                        <div class="rounded-md bg-slate-950 border border-rose-900 p-4 text-xs text-rose-200">
                            <strong>Catatan Admin:</strong> {{ $pacer->rejection_note }}
                        </div>
                    @else
                        <div class="rounded-md bg-slate-950 border border-slate-800 p-4 text-xs text-slate-300">
                            Tim admin RuangLari sedang meninjau profil, catatan PB, dan portofolio lomba kamu. Notifikasi otomatis dikirim via email dan WhatsApp begitu status diperbarui.
                        </div>
                    @endif
                </div>
            @else
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-6 text-center text-sm text-slate-300 space-y-3">
                    <p>Tidak ditemukan pendaftaran pacer untuk email <strong class="text-white">{{ $email }}</strong>.</p>
                    <a href="{{ route('pacer.register') }}" class="inline-block px-4 py-2 rounded-md bg-lime-400 text-slate-950 font-bold text-xs">
                        Daftar Jadi Pacer
                    </a>
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
