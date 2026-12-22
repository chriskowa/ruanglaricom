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
                    Pantau cek ketersediaan jadwal, bayar DP atau lunas setelah pacer setuju, lunasi sisa sebelum H-1, dan beri ulasan setelah selesai.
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
                @php
                    $statusEnum = $b->statusEnum();
                    $meta = is_array($b->metadata) ? $b->metadata : [];
                    $payNowAmount = $b->isDpScheme() ? (float) $b->dp_amount : (float) $b->total_amount;
                @endphp
                <article class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-4" x-data="{ showDispute: false, showReview: false }">
                    <div class="flex flex-col md:flex-row md:items-start justify-between gap-4">
                        <div class="min-w-0 space-y-2 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-sm font-bold text-white">{{ $b->invoice_number }}</span>
                                <span class="px-2 py-0.5 rounded text-xs font-mono border {{ $statusEnum->badgeClass() }}">
                                    {{ $statusEnum->label() }}
                                </span>
                                <span class="px-2 py-0.5 rounded text-xs font-mono bg-slate-800 text-slate-200">
                                    {{ $b->isRaceBooking() ? 'Race / Lomba' : 'Sesi Latihan' }}
                                </span>
                                <span class="px-2 py-0.5 rounded text-xs font-mono {{ $b->isFullyPaid() ? 'bg-lime-950 text-lime-300' : ($b->hasBalanceDue() ? 'bg-amber-950 text-amber-300' : 'bg-slate-950 text-slate-300') }}">
                                    {{ $b->paymentStatusLabel() }}
                                </span>
                                @if(in_array($b->status, ['requested', 'paid'], true) && $b->accept_deadline_at)
                                    <span class="text-xs font-mono text-amber-300">
                                        Batas respon pacer {{ $b->accept_deadline_at->diffForHumans() }}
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
                                <span>Jadwal: {{ $b->sessionScheduleLabel() }}</span>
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
                                <div class="text-xs text-slate-300">
                                    Addon:
                                    {{ $b->addons->map(fn ($a) => $a->name.' ('.((float) $a->price > 0 ? 'Rp '.number_format((float) $a->price, 0, ',', '.') : 'Nego / Gratis').')')->implode(', ') }}
                                </div>
                            @endif

                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs font-mono tabular-nums pt-0.5">
                                <span class="text-white font-bold">Total Jasa: Rp {{ number_format((float) $b->total_amount, 0, ',', '.') }}</span>
                                <span class="text-slate-300">Skema: {{ $b->paymentSchemeLabel() }}</span>
                                @if($b->effectivePaidAmount() > 0)
                                    <span class="text-lime-300">Dibayar: Rp {{ number_format($b->effectivePaidAmount(), 0, ',', '.') }}</span>
                                @endif
                                @if($b->hasBalanceDue())
                                    <span class="text-amber-300">
                                        Sisa: Rp {{ number_format($b->effectiveRemainingAmount(), 0, ',', '.') }}
                                        (H-1: {{ $b->balance_due_at ? $b->balance_due_at->format('d M Y, H:i').' WIB' : '-' }})
                                    </span>
                                @endif
                            </div>

                            @if($b->race_slot_status === 'direct_settlement' || $b->travel_accommodation_status === 'direct_settlement')
                                <div class="rounded-md bg-slate-950 border border-slate-800 p-3 text-xs text-slate-300 space-y-1">
                                    <div class="font-semibold text-white">Kesepakatan Langsung dengan Pacer (Di Luar Escrow RuangLari)</div>
                                    @if($b->race_slot_status === 'direct_settlement')
                                        <div>Slot Race: <span class="font-mono text-slate-200">Rp {{ number_format((float) $b->race_slot_amount, 0, ',', '.') }}</span> {{ $b->race_slot_note ? '('.$b->race_slot_note.')' : '' }}</div>
                                    @endif
                                    @if($b->travel_accommodation_status === 'direct_settlement')
                                        <div>Transport &amp; Akomodasi: <span class="font-mono text-slate-200">Rp {{ number_format((float) $b->travel_accommodation_amount, 0, ',', '.') }}</span> {{ $b->travel_accommodation_note ? '('.$b->travel_accommodation_note.')' : '' }}</div>
                                    @endif
                                </div>
                            @endif

                            @if($b->status === 'awaiting_payment' && !empty($meta['price_revised']))
                                <div class="rounded-md bg-amber-950/60 border border-amber-800 p-3 text-xs text-amber-200">
                                    <strong>Pacer menyesuaikan harga jasa:</strong>
                                    dari Rp {{ number_format((float) ($meta['original_total'] ?? $b->total_amount), 0, ',', '.') }}
                                    menjadi <strong>Rp {{ number_format((float) $b->total_amount, 0, ',', '.') }}</strong>.
                                    @if(!empty($meta['quote_note']))
                                        <div class="text-slate-200 mt-1">Catatan pacer: {{ $meta['quote_note'] }}</div>
                                    @endif
                                </div>
                            @elseif($b->status === 'awaiting_payment' && !empty($meta['quote_note']))
                                <div class="rounded-md bg-slate-950 border border-slate-800 p-3 text-xs text-slate-300">
                                    <strong class="text-white">Catatan pacer:</strong> {{ $meta['quote_note'] }}
                                </div>
                            @endif

                            @if($b->isContactUnlocked() && $b->pacer->whatsapp)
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
                            @elseif($b->status === 'requested')
                                <div class="text-xs text-slate-400 pt-1">
                                    Belum ada pembayaran yang dipotong. Setelah pacer mengonfirmasi jadwal &amp; biaya, tombol pembayaran {{ $b->paymentSchemeLabel() }} akan muncul di sini.
                                </div>
                            @elseif($b->status === 'awaiting_payment')
                                <div class="text-xs text-amber-200 pt-1">
                                    Pacer sudah menyetujui jadwal kamu. Selesaikan pembayaran {{ $b->paymentSchemeLabel() }} untuk membuka kontak WhatsApp pacer.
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

                        <div class="flex flex-col gap-2 shrink-0 md:w-56">
                            @if($b->status === 'requested')
                                <form method="POST" action="{{ route('pacer.bookings.cancel', $b->id) }}" onsubmit="return confirm('Batalkan permintaan cek ketersediaan ini?')">
                                    @csrf
                                    <button type="submit" class="w-full py-2 px-4 rounded-md bg-slate-950 border border-slate-800 text-slate-300 hover:text-white text-xs font-medium cursor-pointer">
                                        Batalkan Pengajuan
                                    </button>
                                </form>
                            @endif

                            @if(in_array($b->status, ['awaiting_payment', 'pending'], true))
                                <a href="{{ route('pacer.bookings.pay', $b->id) }}" class="w-full py-2.5 px-4 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs text-center transition">
                                    {{ $b->isDpScheme() ? 'Setujui & Bayar DP' : 'Setujui & Bayar' }}
                                    (Rp {{ number_format($payNowAmount, 0, ',', '.') }})
                                </a>
                                <form method="POST" action="{{ route('pacer.bookings.cancel', $b->id) }}" onsubmit="return confirm('Batalkan booking ini? Belum ada dana yang dipotong.')">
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
                                @if($b->hasBalanceDue())
                                    <a href="{{ route('pacer.bookings.pay-balance', $b->id) }}" class="w-full py-2.5 px-4 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs text-center transition">
                                        Lunasi Sisa (Rp {{ number_format($b->effectiveRemainingAmount(), 0, ',', '.') }})
                                    </a>
                                @else
                                    <form method="POST" action="{{ route('pacer.bookings.complete', $b->id) }}" onsubmit="return confirm('Tandai layanan selesai dan cairkan dana ke pacer?')">
                                        @csrf
                                        <button type="submit" class="w-full py-2.5 px-4 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs transition cursor-pointer">
                                            Tandai Selesai
                                        </button>
                                    </form>
                                @endif

                                @if($b->canBeDisputed())
                                    <button type="button" @click="showDispute = !showDispute" class="w-full py-2 px-4 rounded-md bg-slate-800 hover:bg-slate-700 text-amber-300 text-xs font-semibold transition cursor-pointer">
                                        Ajukan Sengketa
                                    </button>
                                @endif

                                <form method="POST" action="{{ route('pacer.bookings.cancel', $b->id) }}" onsubmit="return confirm('Pembatalan >= 48 jam sebelum sesi kembali 100% dari dana escrow yang dibayar. Pembatalan < 48 jam kembali 50%. Lanjutkan?')">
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
