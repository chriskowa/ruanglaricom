@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Booking Pacer Saya | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-5xl mx-auto pt-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                    Booking Pacer Saya
                </h1>
                <p class="text-sm text-slate-300 mt-1">
                    Pantau status pesanan pacer, tandai selesai setelah lomba, ajukan sengketa dalam 3 hari bila tidak sesuai, atau berikan ulasan.
                </p>
            </div>
            <a href="{{ route('pacer.index') }}" class="px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold transition shrink-0">
                Cari Pacer Lainnya
            </a>
        </div>

        @if(session('success'))
            <div class="rounded-md bg-slate-900 border border-lime-500/40 px-4 py-3 text-sm text-lime-300">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-md bg-slate-900 border border-rose-500/40 px-4 py-3 text-sm text-rose-300">{{ session('error') }}</div>
        @endif
        @if(session('info'))
            <div class="rounded-md bg-slate-900 border border-sky-500/40 px-4 py-3 text-sm text-sky-300">{{ session('info') }}</div>
        @endif

        <div class="space-y-4">
            @forelse($bookings as $b)
                @php $statusEnum = $b->statusEnum(); @endphp
                <article class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-4" x-data="{ showDispute: false, showReview: false }">
                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                        <div class="min-w-0 space-y-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-sm font-bold text-white">{{ $b->invoice_number }}</span>
                                <span class="px-2 py-0.5 rounded text-xs font-mono border {{ $statusEnum->badgeClass() }}">
                                    {{ $statusEnum->label() }}
                                </span>
                                @if($b->status === 'paid' && $b->accept_deadline_at)
                                    <span class="text-xs font-mono text-amber-300">
                                        Menunggu konfirmasi pacer (batas {{ $b->accept_deadline_at->diffForHumans() }})
                                    </span>
                                @endif
                            </div>

                            <div class="text-sm text-slate-200">
                                Pacer: <a href="{{ route('pacer.show', $b->pacer->seo_slug) }}" class="font-bold text-white hover:text-lime-300">{{ $b->pacer->user->name ?? '-' }}</a>
                                @if($b->event_name)
                                    <span class="text-slate-500 mx-1.5">|</span> {{ $b->event_name }}
                                @endif
                            </div>

                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs font-mono text-slate-300">
                                @if($b->race_date)
                                    <span>Tanggal: {{ $b->race_date->format('d M Y') }}</span>
                                @endif
                                @if($b->distance)
                                    <span>Jarak: {{ $b->distance }}</span>
                                @endif
                                @if($b->requested_pace || $b->target_pace)
                                    <span>Target: {{ $b->requested_pace ?: $b->target_pace }}</span>
                                @endif
                                @if($b->actual_pace)
                                    <span class="text-lime-300">Pace Real: {{ $b->actual_pace }}</span>
                                @endif
                            </div>

                            @if($b->addons->isNotEmpty())
                                <div class="text-xs text-slate-400">
                                    Addon: {{ $b->addons->pluck('name')->implode(', ') }}
                                </div>
                            @endif

                            <div class="text-sm font-mono font-bold text-white tabular-nums">
                                Total: Rp {{ number_format((float) $b->total_amount, 0, ',', '.') }}
                            </div>

                            @if($b->isAccepted() && $b->pacer->whatsapp)
                                <div class="pt-1 flex flex-wrap items-center gap-2">
                                    <a href="https://wa.me/{{ preg_replace('/\D/', '', $b->pacer->whatsapp) }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center px-3 py-1.5 rounded-md bg-slate-950 border border-slate-700 text-xs font-semibold text-lime-300 hover:border-lime-400 transition">
                                        Koordinasi WhatsApp Pacer
                                    </a>
                                    <a href="https://wa.me/{{ \App\Models\Pacer::adminWhatsappNumber() }}?text={{ urlencode('Halo Admin RuangLari, saya butuh bantuan terkait booking ' . $b->invoice_number) }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center px-3 py-1.5 rounded-md bg-slate-950 border border-slate-800 text-xs font-medium text-slate-300 hover:text-white transition">
                                        Bantuan Admin
                                    </a>
                                </div>
                            @elseif($b->status === 'paid')
                                <div class="text-xs text-slate-400 pt-1">
                                    Kontak koordinasi pacer akan aktif di sini setelah pacer menyetujui pesanan kamu (maks. 24 jam).
                                </div>
                            @endif

                            @if($b->status === 'disputed')
                                <div class="rounded-md bg-rose-950/60 border border-rose-800 p-3 text-xs text-rose-200">
                                    <strong>Sengketa sedang ditinjau admin:</strong> {{ $b->dispute_reason }}
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-col gap-2 shrink-0 md:w-52">
                            @if($b->status === 'pending')
                                <a href="{{ route('pacer.bookings.pay', $b->id) }}" class="w-full py-2.5 px-4 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs text-center transition">
                                    Bayar Sekarang
                                </a>
                                <form method="POST" action="{{ route('pacer.bookings.cancel', $b->id) }}" onsubmit="return confirm('Batalkan booking ini?')">
                                    @csrf
                                    <button type="submit" class="w-full py-2 px-4 rounded-md bg-slate-950 border border-slate-800 text-slate-300 hover:text-white text-xs font-medium cursor-pointer">
                                        Batalkan
                                    </button>
                                </form>
                            @endif

                            @if($b->status === 'paid')
                                <form method="POST" action="{{ route('pacer.bookings.cancel', $b->id) }}" onsubmit="return confirm('Batalkan booking sebelum pacer menerima? Dana dikembalikan 100% ke dompet RuangLari.')">
                                    @csrf
                                    <button type="submit" class="w-full py-2 px-4 rounded-md bg-slate-950 border border-slate-800 text-rose-300 hover:bg-rose-950 text-xs font-semibold cursor-pointer">
                                        Batalkan (Refund 100%)
                                    </button>
                                </form>
                            @endif

                            @if($b->isAccepted())
                                <form method="POST" action="{{ route('pacer.bookings.complete', $b->id) }}" onsubmit="return confirm('Tandai layanan selesai dan cairkan dana ke pacer?')">
                                    @csrf
                                    <button type="submit" class="w-full py-2.5 px-4 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs transition cursor-pointer">
                                        Tandai Selesai
                                    </button>
                                </form>

                                @if($b->canBeDisputed())
                                    <button type="button" @click="showDispute = !showDispute" class="w-full py-2 px-4 rounded-md bg-slate-800 hover:bg-slate-700 text-amber-300 text-xs font-semibold transition cursor-pointer">
                                        Ajukan Sengketa
                                    </button>
                                @endif

                                <form method="POST" action="{{ route('pacer.bookings.cancel', $b->id) }}" onsubmit="return confirm('Pembatalan > 48 jam sebelum lomba kembali 100%. Pembatalan < 48 jam kembali 50%. Lanjutkan?')">
                                    @csrf
                                    <button type="submit" class="w-full py-1.5 px-4 rounded-md bg-slate-950 border border-slate-800 text-slate-400 hover:text-rose-300 text-xs transition cursor-pointer">
                                        Batalkan Booking
                                    </button>
                                </form>
                            @endif

                            @if($b->canBeReviewed())
                                <button type="button" @click="showReview = !showReview" class="w-full py-2.5 px-4 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs transition cursor-pointer">
                                    Tulis Ulasan &amp; Rating
                                </button>
                            @elseif($b->review)
                                <div class="rounded-md bg-slate-950 border border-slate-800 p-2.5 text-xs text-slate-300 text-center">
                                    Rating kamu: <strong class="text-lime-300 font-mono">{{ $b->review->rating }}/5</strong>
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Inline Dispute Form --}}
                    @if($b->canBeDisputed())
                        <form x-show="showDispute" x-cloak method="POST" action="{{ route('pacer.bookings.dispute', $b->id) }}" class="pt-4 border-t border-slate-800 space-y-3">
                            @csrf
                            <div class="text-xs font-semibold text-amber-300">Ajukan Sengketa Layanan (Dana ditahan sampai keputusan admin)</div>
                            <textarea name="dispute_reason" rows="3" required minlength="10" placeholder="Jelaskan ketidaksesuaian (mis. pacer tidak hadir, pace jauh dari kesepakatan, atau tidak ada support drink)"
                                      class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-amber-400"></textarea>
                            <input name="dispute_evidence_url" type="url" placeholder="Tautan bukti GPS Strava / tangkapan layar (opsional)"
                                   class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-amber-400">
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="showDispute = false" class="px-3 py-1.5 rounded-md bg-slate-800 text-xs text-slate-300 cursor-pointer">Batal</button>
                                <button type="submit" class="px-4 py-1.5 rounded-md bg-amber-400 text-slate-950 font-bold text-xs cursor-pointer">Kirim Sengketa</button>
                            </div>
                        </form>
                    @endif

                    {{-- Inline Review Form --}}
                    @if($b->canBeReviewed())
                        <form x-show="showReview" x-cloak method="POST" action="{{ route('pacer.bookings.review', $b->id) }}" class="pt-4 border-t border-slate-800 space-y-3">
                            @csrf
                            <div class="text-xs font-semibold text-lime-300">Berikan Ulasan untuk {{ $b->pacer->user->name }}</div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-xs text-slate-400 mb-1">Rating Keseluruhan (1-5)</label>
                                    <select name="rating" required class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                                        <option value="5">5 - Sangat Memuaskan</option>
                                        <option value="4">4 - Bagus</option>
                                        <option value="3">3 - Cukup</option>
                                        <option value="2">2 - Kurang</option>
                                        <option value="1">1 - Buruk</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs text-slate-400 mb-1">Akurasi Pace (1-5)</label>
                                    <select name="pace_accuracy" class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                                        <option value="5">5 - Sangat Akurat</option>
                                        <option value="4">4 - Akurat</option>
                                        <option value="3">3 - Cukup</option>
                                        <option value="2">2 - Melenceng</option>
                                        <option value="1">1 - Tidak Sesuai</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs text-slate-400 mb-1">Support Drink (1-5)</label>
                                    <select name="drink_support_rating" class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                                        <option value="5">5 - Selalu Siap</option>
                                        <option value="4">4 - Baik</option>
                                        <option value="3">3 - Cukup</option>
                                        <option value="2">2 - Kurang</option>
                                        <option value="1">1 - Tidak Ada</option>
                                    </select>
                                </div>
                            </div>
                            <textarea name="comment" rows="3" placeholder="Bagikan pengalaman kamu berlari bersama pacer ini..."
                                      class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white focus:outline-none focus:border-lime-400"></textarea>
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="showReview = false" class="px-3 py-1.5 rounded-md bg-slate-800 text-xs text-slate-300 cursor-pointer">Batal</button>
                                <button type="submit" class="px-4 py-1.5 rounded-md bg-lime-400 text-slate-950 font-bold text-xs cursor-pointer">Kirim Ulasan</button>
                            </div>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-8 text-center text-sm text-slate-400">
                    Belum ada booking pacer. Temukan pacer terverifikasi di Direktori Pacers.
                </div>
            @endforelse
        </div>

        @if($bookings->hasPages())
            <div>{{ $bookings->links() }}</div>
        @endif
    </div>
</div>
@endsection
