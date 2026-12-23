@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Laporan Penyalahgunaan RunLink | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-7xl mx-auto pt-6 space-y-6">
        <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
            Laporan Penyalahgunaan RunLink
        </h1>

        @include('admin.runlink._nav')

        @if(session('success'))
            <div class="rounded-md bg-slate-900 border border-lime-500/40 px-4 py-3 text-sm text-lime-300">{{ session('success') }}</div>
        @endif

        <div class="flex flex-wrap gap-2">
            @foreach(['open' => 'Terbuka', 'reviewing' => 'Ditinjau', 'resolved' => 'Selesai', 'dismissed' => 'Ditolak'] as $sk => $sl)
                <a href="{{ route('admin.runlink.reports', ['status' => $sk]) }}"
                   class="px-3 py-1.5 rounded-md text-xs font-semibold border {{ $status === $sk ? 'bg-lime-400 text-slate-950 border-lime-400' : 'bg-slate-900 text-slate-300 border-slate-800' }}">{{ $sl }}</a>
            @endforeach
        </div>

        <div class="space-y-3">
            @forelse($reports as $r)
                <article class="rounded-lg bg-slate-900 border border-slate-800 p-4 space-y-3">
                    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                        <div class="space-y-1 text-xs">
                            <div class="font-bold text-sm text-white">{{ $r->reasonLabel() }}</div>
                            <div class="text-slate-400">
                                Halaman: <span class="font-mono text-lime-300">{{ '@'.($r->page?->user?->username ?? '-') }}</span>
                                @if($r->product)
                                    &bull; Produk: <strong class="text-white">{{ $r->product->title }}</strong>
                                @endif
                                &bull; Pelapor: {{ $r->reporter?->name ?? 'Anonim' }}
                            </div>
                            @if($r->details)
                                <div class="text-slate-200 pt-1">{{ $r->details }}</div>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('admin.runlink.reports.handle', $r->id) }}" class="flex flex-wrap items-center gap-2 shrink-0">
                            @csrf
                            <input name="resolution_note" type="text" placeholder="Catatan tindakan..." class="px-3 py-1.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                            <button type="submit" name="status" value="resolved" class="px-3 py-1.5 rounded-md bg-lime-400 text-slate-950 font-bold text-xs cursor-pointer">Tandai Selesai</button>
                            <button type="submit" name="status" value="dismissed" class="px-3 py-1.5 rounded-md bg-slate-800 text-slate-200 text-xs cursor-pointer">Abaikan</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-8 text-center text-sm text-slate-400">Tidak ada laporan pada status ini.</div>
            @endforelse
        </div>

        @if($reports->hasPages())
            <div>{{ $reports->links() }}</div>
        @endif
    </div>
</div>
@endsection
