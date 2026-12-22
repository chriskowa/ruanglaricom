@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Inbox Permintaan Pacer | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-5xl mx-auto pt-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                    Inbox Permintaan Pacer
                </h1>
                <p class="text-sm text-slate-300 mt-1">
                    Tinjau permintaan cek ketersediaan jadwal maksimal dalam 24 jam. Kamu dapat langsung menyetujui atau menyesuaikan harga jasa &amp; addon foto/video sebelum runner membayar.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('pacer.profile.edit') }}" class="px-3.5 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 text-xs font-bold transition">
                    Edit Profil Pacer
                </a>
                <a href="{{ route('pacer.rates.index') }}" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white transition">
                    Tarif Saya
                </a>
                <a href="{{ route('pacer.earnings.index') }}" class="px-3.5 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white transition">
                    Penghasilan
                </a>
            </div>
        </div>

        @if(session('success'))
            <div class="rounded-md bg-slate-900 border border-lime-500/40 px-4 py-3 text-sm text-lime-300">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-md bg-slate-900 border border-rose-500/40 px-4 py-3 text-sm text-rose-300">{{ session('error') }}</div>
        @endif
        @if($errors->any())
            <div class="rounded-md bg-slate-900 border border-rose-500/40 px-4 py-3 text-xs text-rose-300">
                <ul class="list-disc pl-4 space-y-0.5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="space-y-4">
            @forelse($bookings as $b)
                @php
                    $statusEnum = $b->statusEnum();
                    $meta = is_array($b->metadata) ? $b->metadata : [];
                @endphp
                <article class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-4" x-data="{ showQuoteEdit: {{ !empty($meta['has_negotiable_addon']) && $b->status === 'requested' ? 'true' : 'false' }} }">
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
                                    <span class="px-2 py-0.5 rounded text-xs font-mono bg-amber-950 text-amber-300 border border-amber-800">
                                        Batas respon: {{ $b->accept_deadline_at->diffForHumans() }}
                                    </span>
                                @endif
                            </div>

                            <div class="text-sm text-slate-200">
                                Runner: <strong class="text-white">{{ $b->runner->name ?? '-' }}</strong>
                                @if($b->event_name)
                                    <span class="text-slate-500 mx-1.5">|</span> Sesi: <strong class="text-white">{{ $b->event_name }}</strong>
                                @endif
                            </div>

                            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-300 font-mono">
                                <span>Jadwal: {{ $b->sessionScheduleLabel() }}</span>
                                @if($b->distance)
                                    <span>Jarak: {{ $b->distance }}</span>
                                @endif
                                @if($b->requested_pace || $b->target_pace)
                                    <span>Target Pace: {{ $b->requested_pace ?: $b->target_pace }}</span>
                                @endif
                                @if($b->actual_pace)
                                    <span class="text-lime-300">Pace Real: {{ $b->actual_pace }}</span>
                                @endif
                            </div>

                            @if($b->rate || $b->addons->isNotEmpty())
                                <div class="text-xs text-slate-300 pt-0.5">
                                    Paket: <strong class="text-white">{{ $b->rate?->label ?? 'Layanan Pacing' }}</strong>
                                    @if($b->addons->isNotEmpty())
                                        <span class="text-slate-400">
                                            + Addon: {{ $b->addons->map(fn ($a) => $a->name.' ('.((float) $a->price > 0 ? 'Rp '.number_format((float) $a->price, 0, ',', '.') : 'Nego').')')->implode(', ') }}
                                        </span>
                                    @endif
                                </div>
                            @endif

                            @if($b->meeting_point || $b->notes)
                                @php
                                    $safeNotes = $b->isContactUnlocked()
                                        ? $b->notes
                                        : \App\Models\Pacer::sanitizePublicText($b->notes);
                                @endphp
                                <div class="rounded-md bg-slate-950 border border-slate-800 p-3 text-xs space-y-1">
                                    @if($b->meeting_point)
                                        <div><span class="text-slate-400">Titik Temu:</span> <span class="text-slate-200">{{ $b->meeting_point }}</span></div>
                                    @endif
                                    @if($safeNotes)
                                        <div><span class="text-slate-400">Catatan Runner:</span> <span class="text-slate-300">{{ $safeNotes }}</span></div>
                                    @endif
                                </div>
                            @endif

                            @if($b->race_slot_status === 'direct_settlement' || $b->travel_accommodation_status === 'direct_settlement')
                                <div class="rounded-md bg-slate-950 border border-slate-800 p-3 text-xs text-slate-300 space-y-1">
                                    <div class="font-semibold text-white">Koordinasi Biaya Langsung Runner &amp; Pacer (Di Luar RuangLari)</div>
                                    @if($b->race_slot_status === 'direct_settlement')
                                        <div>Estimasi Slot Race: <span class="font-mono text-slate-200">Rp {{ number_format((float) $b->race_slot_amount, 0, ',', '.') }}</span> {{ $b->race_slot_note ? '('.$b->race_slot_note.')' : '' }}</div>
                                    @endif
                                    @if($b->travel_accommodation_status === 'direct_settlement')
                                        <div>Estimasi Transport &amp; Akomodasi: <span class="font-mono text-slate-200">Rp {{ number_format((float) $b->travel_accommodation_amount, 0, ',', '.') }}</span> {{ $b->travel_accommodation_note ? '('.$b->travel_accommodation_note.')' : '' }}</div>
                                    @endif
                                </div>
                            @endif

                            @if($b->isContactUnlocked() && $b->runner?->phone)
                                <div class="pt-1">
                                    <a href="https://wa.me/{{ preg_replace('/\D/', '', $b->runner->phone) }}" target="_blank" rel="noopener noreferrer"
                                       class="inline-flex items-center px-3 py-1.5 rounded-md bg-slate-950 border border-slate-700 text-xs font-semibold text-lime-300 hover:border-lime-400 transition">
                                        Koordinasi WA Runner
                                    </a>
                                </div>
                            @elseif($b->status === 'requested')
                                <div class="text-xs text-slate-400 pt-1">
                                    Kontak runner terbuka otomatis setelah kamu menyetujui ketersediaan <strong class="text-slate-200">dan</strong> runner menyelesaikan pembayaran {{ $b->paymentSchemeLabel() }}.
                                </div>
                            @elseif($b->status === 'awaiting_payment')
                                <div class="text-xs text-amber-200 pt-1">
                                    Menunggu runner menyetujui &amp; membayar {{ $b->paymentSchemeLabel() }}. Kontak terbuka otomatis begitu pembayaran masuk.
                                </div>
                            @elseif($b->status === 'paid')
                                <div class="text-xs text-slate-400 pt-1">
                                    Kontak koordinasi runner terbuka otomatis setelah kamu menekan <strong class="text-slate-200">Terima Permintaan</strong>.
                                </div>
                            @endif

                            <div class="text-xs font-mono text-slate-300 pt-1 flex flex-wrap gap-x-3 gap-y-1 tabular-nums">
                                <span>Total Jasa: <strong class="text-white">Rp {{ number_format((float) $b->total_amount, 0, ',', '.') }}</strong></span>
                                <span>Skema: <strong class="text-white">{{ $b->paymentSchemeLabel() }}</strong></span>
                                <span>Bersih Pacer: <strong class="text-lime-300">Rp {{ number_format((float) $b->pacer_amount, 0, ',', '.') }}</strong></span>
                                @if($b->effectivePaidAmount() > 0)
                                    <span>Escrow Masuk: <strong class="text-lime-300">Rp {{ number_format($b->escrowAmount(), 0, ',', '.') }}</strong></span>
                                @endif
                            </div>
                        </div>

                        {{-- Action Column --}}
                        <div class="flex flex-col gap-2 shrink-0 md:w-56">
                            @if($b->status === 'requested')
                                <form method="POST" action="{{ route('pacer.bookings.confirm', $b->id) }}">
                                    @csrf
                                    <button type="submit" class="w-full py-2.5 px-4 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs transition cursor-pointer">
                                        Jadwal Tersedia (Setujui)
                                    </button>
                                </form>
                                <button type="button" @click="showQuoteEdit = !showQuoteEdit" class="w-full py-2 px-4 rounded-md bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs transition cursor-pointer">
                                    Sesuaikan Harga / Addon
                                </button>
                                <form method="POST" action="{{ route('pacer.bookings.decline', $b->id) }}" onsubmit="return confirm('Tolak permintaan jadwal ini? Tidak ada dana runner yang dipotong.')">
                                    @csrf
                                    <input type="hidden" name="reason" value="Jadwal pacer tidak tersedia.">
                                    <button type="submit" class="w-full py-2 px-4 rounded-md bg-slate-950 hover:bg-rose-950 border border-slate-800 text-rose-300 font-semibold text-xs transition cursor-pointer">
                                        Tidak Tersedia
                                    </button>
                                </form>
                            @elseif($b->status === 'paid')
                                <form method="POST" action="{{ route('pacer.bookings.confirm', $b->id) }}">
                                    @csrf
                                    <button type="submit" class="w-full py-2.5 px-4 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs transition cursor-pointer">
                                        Terima Permintaan
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('pacer.bookings.decline', $b->id) }}" onsubmit="return confirm('Tolak booking ini? Dana runner akan dikembalikan 100%.')">
                                    @csrf
                                    <input type="hidden" name="reason" value="Jadwal pacer tidak tersedia.">
                                    <button type="submit" class="w-full py-2 px-4 rounded-md bg-slate-950 hover:bg-rose-950 border border-slate-800 text-rose-300 font-semibold text-xs transition cursor-pointer">
                                        Tolak (Refund 100%)
                                    </button>
                                </form>
                            @endif

                            @if($b->isAccepted())
                                <form method="POST" action="{{ route('pacer.bookings.actual-pace', $b->id) }}" class="space-y-1.5">
                                    @csrf
                                    <input name="actual_pace" type="text" value="{{ $b->actual_pace }}" placeholder="Pace real (mis. 5:58/km)" required
                                           class="w-full px-3 py-1.5 rounded-md bg-slate-950 border border-slate-800 text-xs font-mono text-white">
                                    <button type="submit" class="w-full py-2 px-3 rounded-md bg-slate-800 hover:bg-slate-700 text-white font-semibold text-xs transition cursor-pointer">
                                        Simpan Pace Real
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('pacer.bookings.cancel', $b->id) }}" onsubmit="return confirm('Membatalkan setelah menerima akan mengembalikan 100% dana escrow ke runner dan mencatat pelanggaran pada akun pacer. Lanjutkan?')">
                                    @csrf
                                    <input type="hidden" name="reason" value="Pacer membatalkan setelah konfirmasi.">
                                    <button type="submit" class="w-full py-1.5 px-3 rounded-md bg-slate-950 border border-slate-800 text-rose-300 text-xs hover:bg-rose-950 transition cursor-pointer">
                                        Batalkan Booking
                                    </button>
                                </form>
                            @endif

                            @if($b->status === 'disputed')
                                <div class="rounded-md bg-rose-950/60 border border-rose-800 p-2.5 text-xs text-rose-200">
                                    <strong>Sengketa Aktif:</strong> {{ $b->dispute_reason }}
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Inline Quote / Availability Approval Form --}}
                    @if($b->status === 'requested')
                        <form x-show="showQuoteEdit" x-cloak method="POST" action="{{ route('pacer.bookings.confirm', $b->id) }}" class="pt-4 border-t border-slate-800 space-y-3">
                            @csrf
                            <div class="text-xs font-semibold text-lime-300">Tentukan / Sesuaikan Harga Final Sebelum Runner Membayar</div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs text-slate-300 mb-1">Tarif Jasa Pacer (Rp)</label>
                                    <input name="subtotal_amount" type="number" min="{{ \App\Models\PacerRate::MIN_PRICE }}" max="{{ \App\Models\PacerRate::MAX_PRICE }}" step="5000"
                                           value="{{ (int) round((float) $b->subtotal_amount) }}" required
                                           class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs font-mono text-white">
                                </div>
                                @foreach($b->addons as $addon)
                                    <div>
                                        <label class="block text-xs text-slate-300 mb-1">Addon: {{ $addon->name }} (Rp, 0 = gratis)</label>
                                        <input name="addon_prices[{{ $addon->id }}]" type="number" min="0" max="5000000" step="5000"
                                               value="{{ (int) round((float) $addon->price) }}"
                                               class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs font-mono text-white">
                                    </div>
                                @endforeach
                                @if($b->isRaceBooking() && $b->race_slot_status === 'direct_settlement')
                                    <div>
                                        <label class="block text-xs text-slate-300 mb-1">Estimasi Slot Race (langsung, Rp)</label>
                                        <input name="race_slot_amount" type="number" min="0" max="50000000" step="10000"
                                               value="{{ (int) round((float) $b->race_slot_amount) }}"
                                               class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs font-mono text-white">
                                    </div>
                                @endif
                                @if($b->travel_accommodation_status === 'direct_settlement')
                                    <div>
                                        <label class="block text-xs text-slate-300 mb-1">Estimasi Transport &amp; Akomodasi (langsung, Rp)</label>
                                        <input name="travel_accommodation_amount" type="number" min="0" max="50000000" step="10000"
                                               value="{{ (int) round((float) $b->travel_accommodation_amount) }}"
                                               class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs font-mono text-white">
                                    </div>
                                @endif
                            </div>
                            <div>
                                <label class="block text-xs text-slate-300 mb-1">Catatan untuk Runner (opsional)</label>
                                <input name="quote_note" type="text" maxlength="500" placeholder="Contoh: Jadwal aman, biaya foto saya set Rp 50.000 sudah termasuk edit."
                                       class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                            </div>
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="showQuoteEdit = false" class="px-3 py-1.5 rounded-md bg-slate-800 text-xs text-slate-300 cursor-pointer">Tutup</button>
                                <button type="submit" class="px-4 py-1.5 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs cursor-pointer">
                                    Kirim Penawaran &amp; Setujui Jadwal
                                </button>
                            </div>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-8 text-center text-sm text-slate-400">
                    Belum ada permintaan booking masuk.
                </div>
            @endforelse
        </div>

        @if($bookings->hasPages())
            <div>{{ $bookings->links() }}</div>
        @endif
    </div>
</div>
@endsection
