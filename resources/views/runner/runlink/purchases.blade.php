@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Pembelian Digital RunLink | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-5xl mx-auto pt-6 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-slate-800 pb-5">
            <div>
                <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                    Pembelian Produk Digital
                </h1>
                <p class="text-sm text-slate-300 mt-1">
                    Unduh template, e-book, dan panduan lari yang sudah kamu beli atau klaim gratis lewat RunLink.
                </p>
            </div>
            <a href="{{ route('runlink.edit') }}" class="px-4 py-2 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-800 text-xs font-semibold text-white">
                Kelola RunLink Saya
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

        <div class="space-y-3">
            @forelse($orders as $order)
                <article class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-3" x-data="{ showDispute: false }">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-white">{{ $order->invoice_number }}</span>
                                <span class="px-2 py-0.5 rounded text-xs font-mono border {{ $order->statusBadgeClass() }}">{{ $order->statusLabel() }}</span>
                            </div>
                            <div class="text-base font-semibold text-white truncate">{{ $order->product?->title ?? 'Produk dihapus' }}</div>
                            <div class="text-xs text-slate-400">
                                Kreator: {{ $order->seller?->name ?? '-' }} &bull;
                                <span class="font-mono text-slate-300">
                                    {{ (float) $order->amount > 0 ? 'Rp '.number_format((float) $order->amount, 0, ',', '.') : 'GRATIS' }}
                                </span>
                                &bull; Unduhan: <span class="font-mono">{{ $order->download_count }}/{{ $order->max_downloads }}</span>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if($order->status === 'pending')
                                <a href="{{ route('runlink.orders.pay', $order->id) }}" class="px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs">
                                    Bayar Sekarang
                                </a>
                            @elseif($order->canDownload())
                                <a href="{{ route('runlink.orders.download', $order->id) }}" class="px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs">
                                    Unduh File
                                </a>
                            @endif

                            @if($order->status === 'paid')
                                <button type="button" @click="showDispute = !showDispute" class="px-3 py-2 rounded-md bg-slate-800 text-amber-300 text-xs font-semibold cursor-pointer">
                                    Laporkan Masalah File
                                </button>
                            @endif
                        </div>
                    </div>

                    @if($order->status === 'paid')
                        <form x-show="showDispute" x-cloak method="POST" action="{{ route('runlink.orders.dispute', $order->id) }}" class="pt-3 border-t border-slate-800 space-y-2">
                            @csrf
                            <textarea name="dispute_reason" rows="2" required minlength="10" placeholder="Jelaskan kendala file (rusak, tidak sesuai deskripsi, kosong, dll.)"
                                      class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white"></textarea>
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="showDispute = false" class="px-3 py-1.5 rounded-md bg-slate-800 text-xs text-slate-300 cursor-pointer">Batal</button>
                                <button type="submit" class="px-3.5 py-1.5 rounded-md bg-amber-400 text-slate-950 font-bold text-xs cursor-pointer">Kirim Komplain</button>
                            </div>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-8 text-center text-sm text-slate-400">
                    Belum ada produk digital yang dibeli atau diunduh.
                </div>
            @endforelse
        </div>

        @if($orders->hasPages())
            <div>{{ $orders->links() }}</div>
        @endif

        {{-- Pesanan Layanan & Jasa --}}
        <section class="pt-6 border-t border-slate-800 space-y-4">
            <div>
                <h2 class="text-xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                    Pesanan Layanan &amp; Jasa
                </h2>
                <p class="text-xs text-slate-400 mt-0.5">Pantau progres pengerjaan jasa seperti cuci sepatu, reparasi, fisioterapi, dan lainnya.</p>
            </div>

            @forelse(($serviceOrders ?? collect()) as $so)
                <article class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-3" x-data="{ showSvcDispute: false }">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="space-y-1 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-white">{{ $so->invoice_number }}</span>
                                <span class="px-2 py-0.5 rounded text-xs font-mono border {{ $so->statusBadgeClass() }}">{{ $so->statusLabel() }}</span>
                            </div>
                            <div class="text-base font-semibold text-white">{{ $so->service_title_snapshot }} — {{ $so->package_name_snapshot }} &times; {{ $so->qty }}</div>
                            <div class="text-xs text-slate-400">
                                Penyedia: {{ $so->seller?->name ?? '-' }} &bull;
                                <span class="font-mono text-lime-300">Rp {{ number_format((float) $so->amount, 0, ',', '.') }}</span>
                                @if($so->seller_note)
                                    <span class="block text-slate-300 mt-0.5">Catatan penyedia: {{ $so->seller_note }}</span>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            @if($so->status === 'pending')
                                <a href="{{ route('runlink.service-orders.pay', $so->id) }}" class="px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs">
                                    Bayar Sekarang
                                </a>
                            @elseif($so->status === 'ready')
                                <form method="POST" action="{{ route('runlink.service-orders.complete', $so->id) }}" onsubmit="return confirm('Konfirmasi layanan sudah diterima &amp; cairkan dana ke penyedia?')">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 rounded-md bg-lime-400 hover:bg-lime-300 text-slate-950 font-bold text-xs cursor-pointer">
                                        Konfirmasi Selesai
                                    </button>
                                </form>
                            @endif

                            @if($so->holdsEscrow() && $so->status !== 'disputed')
                                <button type="button" @click="showSvcDispute = !showSvcDispute" class="px-3 py-2 rounded-md bg-slate-800 text-amber-300 text-xs font-semibold cursor-pointer">
                                    Ajukan Komplain
                                </button>
                            @endif
                        </div>
                    </div>

                    @if($so->holdsEscrow() && $so->status !== 'disputed')
                        <form x-show="showSvcDispute" x-cloak method="POST" action="{{ route('runlink.service-orders.dispute', $so->id) }}" class="pt-3 border-t border-slate-800 space-y-2">
                            @csrf
                            <textarea name="dispute_reason" rows="2" required minlength="10" placeholder="Jelaskan kendala layanan (mis. hasil tidak sesuai, keterlambatan tanpa kabar, dll.)"
                                      class="w-full px-3 py-2 rounded-md bg-slate-950 border border-slate-800 text-xs text-white"></textarea>
                            <div class="flex justify-end gap-2">
                                <button type="button" @click="showSvcDispute = false" class="px-3 py-1.5 rounded-md bg-slate-800 text-xs text-slate-300 cursor-pointer">Batal</button>
                                <button type="submit" class="px-3.5 py-1.5 rounded-md bg-amber-400 text-slate-950 font-bold text-xs cursor-pointer">Kirim Komplain</button>
                            </div>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-6 text-center text-xs text-slate-400">
                    Belum ada pesanan layanan/jasa.
                </div>
            @endforelse
        </section>
    </div>
</div>
@endsection
