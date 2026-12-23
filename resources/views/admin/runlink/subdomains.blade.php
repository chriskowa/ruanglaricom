@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Approval Subdomain RunLink | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-7xl mx-auto pt-6 space-y-6">
        <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
            Approval Subdomain Event, Komunitas &amp; RunLink
        </h1>

        @include('admin.runlink._nav')

        @if(session('success'))
            <div class="rounded-md bg-slate-900 border border-lime-500/40 px-4 py-3 text-sm text-lime-300">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="rounded-md bg-slate-900 border border-rose-500/40 px-4 py-3 text-sm text-rose-300">{{ session('error') }}</div>
        @endif

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @foreach(['pending' => 'Menunggu Approval', 'approved' => 'Aktif', 'rejected' => 'Ditolak', 'revoked' => 'Dicabut', 'all' => 'Semua'] as $sk => $sl)
                    <a href="{{ route('admin.runlink.subdomains', ['status' => $sk, 'q' => $search]) }}"
                       class="px-3 py-1.5 rounded-md text-xs font-semibold border {{ $status === $sk ? 'bg-lime-400 text-slate-950 border-lime-400' : 'bg-slate-900 text-slate-300 border-slate-800' }}">{{ $sl }}</a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('admin.runlink.subdomains') }}" class="flex gap-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <input name="q" type="text" value="{{ $search }}" placeholder="Cari subdomain / user..." class="px-3 py-1.5 rounded-md bg-slate-900 border border-slate-800 text-xs text-white">
                <button type="submit" class="px-3 py-1.5 rounded-md bg-slate-800 text-xs font-semibold text-white cursor-pointer">Cari</button>
            </form>
        </div>

        <section class="space-y-3">
            <h2 class="text-lg font-semibold text-white">Subdomain Event EO ({{ ($eventPages ?? collect())->count() }})</h2>
            @forelse(($eventPages ?? collect()) as $ev)
                <article class="rounded-lg bg-slate-900 border border-slate-800 p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-base font-bold text-lime-300">{{ $ev->custom_subdomain }}.ruanglari.com</span>
                            <span class="px-2 py-0.5 rounded text-xs font-mono border bg-slate-800 text-slate-200 border-slate-700">Event EO</span>
                            <span class="px-2 py-0.5 rounded text-xs font-mono border {{ $ev->subdomainBadgeClass() }}">{{ $ev->subdomainStatusLabel() }}</span>
                        </div>
                        <div class="text-xs text-slate-300">
                            Event: <strong class="text-white">{{ $ev->name }}</strong>
                            ({{ '/event/'.$ev->slug }})
                            @if($ev->city)
                                &bull; {{ $ev->city->name }}
                            @endif
                            &bull; EO: {{ $ev->user?->name ?? '-' }}
                            &bull; Diajukan: {{ $ev->subdomain_requested_at ? $ev->subdomain_requested_at->format('d M Y H:i') : '-' }}
                        </div>
                        @if($ev->subdomain_note)
                            <div class="text-xs text-amber-300">Catatan: {{ $ev->subdomain_note }}</div>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('admin.runlink.subdomains.event.handle', $ev->id) }}" class="flex flex-wrap items-center gap-2 shrink-0">
                        @csrf
                        <input name="note" type="text" maxlength="255" placeholder="Alasan / catatan..." class="px-3 py-1.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white w-48">
                        @if($ev->subdomain_status !== 'approved')
                            <button type="submit" name="action" value="approved" class="px-3 py-1.5 rounded-md bg-lime-400 text-slate-950 font-bold text-xs cursor-pointer">Setujui &amp; Aktifkan</button>
                        @endif
                        @if($ev->subdomain_status === 'pending')
                            <button type="submit" name="action" value="rejected" class="px-3 py-1.5 rounded-md bg-rose-950 border border-rose-800 text-rose-300 font-semibold text-xs cursor-pointer">Tolak</button>
                        @elseif($ev->subdomain_status === 'approved')
                            <button type="submit" name="action" value="revoked" onclick="return confirm('Cabut subdomain event ini?')" class="px-3 py-1.5 rounded-md bg-rose-950 border border-rose-800 text-rose-300 font-semibold text-xs cursor-pointer">Cabut</button>
                        @endif
                    </form>
                </article>
            @empty
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-6 text-center text-sm text-slate-400">
                    Tidak ada pengajuan subdomain event pada status ini.
                </div>
            @endforelse
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-semibold text-white">Subdomain Komunitas ({{ $communityPages->count() }})</h2>
            @forelse($communityPages as $c)
                <article class="rounded-lg bg-slate-900 border border-slate-800 p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-base font-bold text-lime-300">{{ $c->custom_subdomain }}.ruanglari.com</span>
                            <span class="px-2 py-0.5 rounded text-xs font-mono border bg-slate-800 text-slate-200 border-slate-700">Komunitas</span>
                            <span class="px-2 py-0.5 rounded text-xs font-mono border {{ $c->subdomainBadgeClass() }}">{{ $c->subdomainStatusLabel() }}</span>
                        </div>
                        <div class="text-xs text-slate-300">
                            Komunitas: <strong class="text-white">{{ $c->name }}</strong>
                            ({{ '/komunitas/'.$c->slug }})
                            @if($c->city)
                                &bull; {{ $c->city->name }}
                            @endif
                            &bull; Pengelola: {{ $c->owner?->name ?? '-' }}
                            &bull; Diajukan: {{ $c->subdomain_requested_at ? $c->subdomain_requested_at->format('d M Y H:i') : '-' }}
                        </div>
                        @if($c->subdomain_note)
                            <div class="text-xs text-amber-300">Catatan: {{ $c->subdomain_note }}</div>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('admin.runlink.subdomains.community.handle', $c->id) }}" class="flex flex-wrap items-center gap-2 shrink-0">
                        @csrf
                        <input name="note" type="text" maxlength="255" placeholder="Alasan / catatan..." class="px-3 py-1.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white w-48">
                        @if($c->subdomain_status !== 'approved')
                            <button type="submit" name="action" value="approved" class="px-3 py-1.5 rounded-md bg-lime-400 text-slate-950 font-bold text-xs cursor-pointer">Setujui &amp; Aktifkan</button>
                        @endif
                        @if($c->subdomain_status === 'pending')
                            <button type="submit" name="action" value="rejected" class="px-3 py-1.5 rounded-md bg-rose-950 border border-rose-800 text-rose-300 font-semibold text-xs cursor-pointer">Tolak</button>
                        @elseif($c->subdomain_status === 'approved')
                            <button type="submit" name="action" value="revoked" onclick="return confirm('Cabut subdomain komunitas ini?')" class="px-3 py-1.5 rounded-md bg-rose-950 border border-rose-800 text-rose-300 font-semibold text-xs cursor-pointer">Cabut</button>
                        @endif
                    </form>
                </article>
            @empty
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-6 text-center text-sm text-slate-400">
                    Tidak ada pengajuan subdomain komunitas pada status ini.
                </div>
            @endforelse
        </section>

        <section class="space-y-3">
            <h2 class="text-lg font-semibold text-white">Subdomain Pribadi RunLink ({{ $pages->total() }})</h2>
            @forelse($pages as $p)
                <article class="rounded-lg bg-slate-900 border border-slate-800 p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1.5 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-mono text-base font-bold text-lime-300">{{ $p->custom_subdomain }}.ruanglari.com</span>
                            <span class="px-2 py-0.5 rounded text-xs font-mono border {{ $p->subdomainBadgeClass() }}">{{ $p->subdomainStatusLabel() }}</span>
                        </div>
                        <div class="text-xs text-slate-300">
                            Pemilik: <strong class="text-white">{{ $p->user?->name ?? '-' }}</strong>
                            ({{ '@'.($p->user?->username ?? '-') }})
                            &bull; Role: {{ ucfirst($p->user?->role ?? 'runner') }}
                            &bull; Diajukan: {{ $p->subdomain_requested_at ? $p->subdomain_requested_at->format('d M Y H:i') : '-' }}
                        </div>
                        @if($p->subdomain_note)
                            <div class="text-xs text-amber-300">Catatan: {{ $p->subdomain_note }}</div>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('admin.runlink.subdomains.handle', $p->id) }}" class="flex flex-wrap items-center gap-2 shrink-0">
                        @csrf
                        <input name="note" type="text" maxlength="255" placeholder="Alasan / catatan..." class="px-3 py-1.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white w-48">
                        @if($p->subdomain_status !== 'approved')
                            <button type="submit" name="action" value="approved" class="px-3 py-1.5 rounded-md bg-lime-400 text-slate-950 font-bold text-xs cursor-pointer">Setujui &amp; Aktifkan</button>
                        @endif
                        @if($p->subdomain_status === 'pending')
                            <button type="submit" name="action" value="rejected" class="px-3 py-1.5 rounded-md bg-rose-950 border border-rose-800 text-rose-300 font-semibold text-xs cursor-pointer">Tolak</button>
                        @elseif($p->subdomain_status === 'approved')
                            <button type="submit" name="action" value="revoked" onclick="return confirm('Cabut subdomain ini?')" class="px-3 py-1.5 rounded-md bg-rose-950 border border-rose-800 text-rose-300 font-semibold text-xs cursor-pointer">Cabut</button>
                        @endif
                    </form>
                </article>
            @empty
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-6 text-center text-sm text-slate-400">
                    Tidak ada pengajuan subdomain RunLink pada status ini.
                </div>
            @endforelse
        </section>

        @if($pages->hasPages())
            <div>{{ $pages->links() }}</div>
        @endif

        <section class="rounded-lg bg-slate-900 border border-slate-800 p-5 space-y-2.5">
            <div class="text-xs font-semibold text-white">Subdomain Reserved (Otomatis Diblokir dari Pengajuan User)</div>
            <p class="text-xs text-slate-400">Termasuk seluruh DNS infrastruktur RuangLari di Cloudflare (`app`, `chris`, `mail`, `mailserver`, `ftp`, `rsend`, `send`, `www`, dll.).</p>
            <div class="flex flex-wrap gap-1.5 pt-1">
                @foreach($reserved as $r)
                    <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-800 font-mono text-xs text-slate-300">{{ $r }}</span>
                @endforeach
            </div>
        </section>
    </div>
</div>
@endsection
