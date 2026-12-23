@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Admin Halaman RunLink | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-7xl mx-auto pt-6 space-y-6">
        <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
            Direktori &amp; Moderasi Halaman RunLink
        </h1>

        @include('admin.runlink._nav')

        @if(session('success'))
            <div class="rounded-md bg-slate-900 border border-lime-500/40 px-4 py-3 text-sm text-lime-300">{{ session('success') }}</div>
        @endif

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @foreach(['all' => 'Semua', 'active' => 'Aktif', 'disabled' => 'Dinonaktifkan Admin', 'featured' => 'Featured', 'reported' => 'Ada Laporan'] as $fk => $fl)
                    <a href="{{ route('admin.runlink.pages', ['filter' => $fk, 'q' => $search]) }}"
                       class="px-3 py-1.5 rounded-md text-xs font-semibold border {{ $filter === $fk ? 'bg-lime-400 text-slate-950 border-lime-400' : 'bg-slate-900 text-slate-300 border-slate-800' }}">{{ $fl }}</a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('admin.runlink.pages') }}" class="flex gap-2">
                <input type="hidden" name="filter" value="{{ $filter }}">
                <input name="q" type="text" value="{{ $search }}" placeholder="Cari nama / username..." class="px-3 py-1.5 rounded-md bg-slate-900 border border-slate-800 text-xs text-white">
                <button type="submit" class="px-3 py-1.5 rounded-md bg-slate-800 text-xs font-semibold text-white cursor-pointer">Cari</button>
            </form>
        </div>

        <div class="space-y-3">
            @forelse($pages as $p)
                <article class="rounded-lg bg-slate-900 border {{ $p->admin_disabled ? 'border-rose-800' : 'border-slate-800' }} p-4 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <strong class="text-sm text-white">{{ $p->user?->name ?? '-' }}</strong>
                            <a href="{{ route('runlink.show', $p->user->username) }}" target="_blank" class="font-mono text-xs text-lime-300 hover:underline">{{ '@'.$p->user?->username }}</a>
                            <span class="px-2 py-0.5 rounded text-xs font-mono {{ $p->admin_disabled ? 'bg-rose-950 text-rose-300' : ($p->is_enabled ? 'bg-lime-950 text-lime-300' : 'bg-slate-800 text-slate-400') }}">
                                {{ $p->admin_disabled ? 'Nonaktif (Admin)' : ($p->is_enabled ? 'Aktif' : 'Nonaktif (User)') }}
                            </span>
                            @if($p->is_featured)
                                <span class="px-2 py-0.5 rounded text-xs font-mono bg-amber-950 text-amber-300">Featured</span>
                            @endif
                            @if($p->reports_count > 0)
                                <span class="px-2 py-0.5 rounded text-xs font-mono bg-rose-950 text-rose-300">{{ $p->reports_count }} laporan</span>
                            @endif
                        </div>
                        <div class="text-xs font-mono text-slate-400">{{ number_format($p->view_count) }} views &bull; Tema: {{ $p->theme_preset }}</div>
                        @if($p->admin_disabled_reason)
                            <div class="text-xs text-rose-300">Alasan: {{ $p->admin_disabled_reason }}</div>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('admin.runlink.pages.featured', $p->id) }}">
                            @csrf
                            <button type="submit" class="px-3 py-1.5 rounded-md bg-slate-800 text-xs text-white cursor-pointer">
                                {{ $p->is_featured ? 'Lepas Featured' : 'Jadikan Featured' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.runlink.pages.toggle', $p->id) }}" class="flex items-center gap-2">
                            @csrf
                            @if(!$p->admin_disabled)
                                <input name="reason" type="text" placeholder="Alasan nonaktif..." class="px-2.5 py-1.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white w-44">
                            @endif
                            <button type="submit" class="px-3 py-1.5 rounded-md {{ $p->admin_disabled ? 'bg-lime-400 text-slate-950 font-bold' : 'bg-rose-950 border border-rose-800 text-rose-300 font-semibold' }} text-xs cursor-pointer">
                                {{ $p->admin_disabled ? 'Aktifkan Kembali' : 'Nonaktifkan' }}
                            </button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-8 text-center text-sm text-slate-400">Belum ada halaman RunLink.</div>
            @endforelse
        </div>

        @if($pages->hasPages())
            <div>{{ $pages->links() }}</div>
        @endif
    </div>
</div>
@endsection
