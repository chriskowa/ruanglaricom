@extends('layouts.pacerhub')
@php $withSidebar = true; @endphp

@section('title', 'Moderasi Layanan & Jasa RunLink | RuangLari')

@section('content')
<div class="min-h-screen bg-slate-950 text-slate-200 pt-0 pb-16 px-4 md:px-8">
    <div class="max-w-7xl mx-auto pt-6 space-y-6">
        <h1 class="text-2xl font-bold text-white" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
            Moderasi Layanan &amp; Jasa RunLink
        </h1>

        @include('admin.runlink._nav')

        @if(session('success'))
            <div class="rounded-md bg-slate-900 border border-lime-500/40 px-4 py-3 text-sm text-lime-300">{{ session('success') }}</div>
        @endif

        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @foreach(['all' => 'Semua', 'pending' => 'Menunggu Review', 'approved' => 'Tayang', 'suspended' => 'Ditangguhkan', 'rejected' => 'Ditolak'] as $sk => $sl)
                    <a href="{{ route('admin.runlink.services', ['status' => $sk, 'q' => $search]) }}"
                       class="px-3 py-1.5 rounded-md text-xs font-semibold border {{ $status === $sk ? 'bg-lime-400 text-slate-950 border-lime-400' : 'bg-slate-900 text-slate-300 border-slate-800' }}">{{ $sl }}</a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('admin.runlink.services') }}" class="flex gap-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <input name="q" type="text" value="{{ $search }}" placeholder="Cari layanan / penyedia..." class="px-3 py-1.5 rounded-md bg-slate-900 border border-slate-800 text-xs text-white">
                <button type="submit" class="px-3 py-1.5 rounded-md bg-slate-800 text-xs font-semibold text-white cursor-pointer">Cari</button>
            </form>
        </div>

        <div class="space-y-3">
            @forelse($services as $s)
                @php $modMeta = is_array($s->moderation_meta) ? $s->moderation_meta : []; @endphp
                <article class="rounded-lg bg-slate-900 border border-slate-800 p-5 flex flex-col lg:flex-row lg:items-start justify-between gap-4">
                    <div class="space-y-1.5 min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <strong class="text-base text-white">{{ $s->title }}</strong>
                            <span class="px-2 py-0.5 rounded text-xs font-mono border {{ $s->moderationBadgeClass() }}">{{ $s->moderationLabel() }}</span>
                            @if($s->is_featured)
                                <span class="px-2 py-0.5 rounded text-xs font-mono bg-amber-950 text-amber-300">Featured</span>
                            @endif
                        </div>
                        <div class="text-xs text-slate-300">
                            Penyedia: <strong class="text-white">{{ $s->seller?->name ?? '-' }}</strong> ({{ '@'.$s->seller?->username }})
                            &bull; {{ $s->categoryLabel() }} &bull; {{ $s->serviceModeLabel() }}{{ $s->service_area ? ' ('.$s->service_area.')' : '' }}
                        </div>
                        <div class="flex flex-wrap gap-1.5 text-xs pt-0.5">
                            @foreach($s->packages as $pkg)
                                <span class="px-2 py-0.5 rounded bg-slate-950 border border-slate-800 text-slate-200 font-mono">
                                    {{ $pkg->name }}: Rp {{ number_format((int) round((float) $pkg->price), 0, ',', '.') }}
                                </span>
                            @endforeach
                        </div>
                        @if($s->moderation_note || !empty($modMeta['layer']))
                            <div class="rounded-md bg-slate-950 border border-slate-800 p-2.5 text-xs space-y-0.5">
                                <div class="font-mono text-slate-400">Filter: {{ $modMeta['layer'] ?? '-' }}{{ isset($modMeta['model']) ? ' ('.$modMeta['model'].')' : '' }}</div>
                                @if($s->moderation_note)
                                    <div class="text-amber-300">{{ $s->moderation_note }}</div>
                                @endif
                            </div>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('admin.runlink.services.moderate', $s->id) }}" class="lg:w-64 shrink-0 space-y-2">
                        @csrf
                        <input name="note" type="text" placeholder="Catatan moderasi (opsional)" class="w-full px-3 py-1.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-white">
                        <div class="grid grid-cols-3 gap-1.5">
                            <button type="submit" name="action" value="approved" class="py-1.5 rounded bg-lime-400 text-slate-950 font-bold text-xs cursor-pointer">Tayang</button>
                            <button type="submit" name="action" value="suspended" class="py-1.5 rounded bg-amber-950 border border-amber-800 text-amber-300 font-semibold text-xs cursor-pointer">Suspend</button>
                            <button type="submit" name="action" value="rejected" class="py-1.5 rounded bg-rose-950 border border-rose-800 text-rose-300 font-semibold text-xs cursor-pointer">Tolak</button>
                        </div>
                        <button type="submit" name="action" value="toggle_featured" class="w-full py-1.5 rounded bg-slate-950 border border-slate-800 text-slate-300 text-xs cursor-pointer">
                            {{ $s->is_featured ? 'Lepas Featured' : 'Tandai Featured' }}
                        </button>
                    </form>
                </article>
            @empty
                <div class="rounded-lg bg-slate-900 border border-slate-800 p-8 text-center text-sm text-slate-400">Tidak ada layanan pada filter ini.</div>
            @endforelse
        </div>

        @if($services->hasPages())
            <div>{{ $services->links() }}</div>
        @endif
    </div>
</div>
@endsection
