@extends('layouts.pacerhub')
@php
    $withSidebar = true;
@endphp

@section('title', 'Master Workout Templates')

@push('styles')
<style>
    /* High-contrast workout type & intensity badges for both Dark and Light/Editorial themes */
    .mw-badge {
        display: inline-flex;
        align-items: center;
        padding: 0.2rem 0.5rem;
        border-radius: 0.25rem;
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        border-width: 1px;
        border-style: solid;
    }
    .mw-type-easy_run  { background: #14532d; color: #f0fdf4; border-color: #166534; }
    .mw-type-long_run  { background: #0c4a6e; color: #f0f9ff; border-color: #075985; }
    .mw-type-tempo     { background: #78350f; color: #fffbeb; border-color: #92400e; }
    .mw-type-interval  { background: #881337; color: #fff1f2; border-color: #9f1239; }
    .mw-type-strength  { background: #4c1d95; color: #f5f3ff; border-color: #5b21b6; }
    .mw-type-rest      { background: #1e293b; color: #f1f5f9; border-color: #334155; }
    .mw-btn-delete     { background: #881337; color: #fff1f2; border-color: #9f1239; }
    .mw-btn-delete:hover { background: #9f1239; }

    .mw-int-high   { color: #fda4af; }
    .mw-int-medium { color: #fcd34d; }
    .mw-int-low    { color: #bef264; }

    [data-rl-mode="light"] .mw-type-easy_run  { background: #dcfce7; color: #14532d; border-color: #86efac; }
    [data-rl-mode="light"] .mw-type-long_run  { background: #e0f2fe; color: #0c4a6e; border-color: #7dd3fc; }
    [data-rl-mode="light"] .mw-type-tempo     { background: #fef3c7; color: #78350f; border-color: #fcd34d; }
    [data-rl-mode="light"] .mw-type-interval  { background: #ffe4e6; color: #881337; border-color: #fda4af; }
    [data-rl-mode="light"] .mw-type-strength  { background: #ede9fe; color: #4c1d95; border-color: #c4b5fd; }
    [data-rl-mode="light"] .mw-type-rest      { background: #e2e8f0; color: #0f172a; border-color: #94a3b8; }
    [data-rl-mode="light"] .mw-btn-delete     { background: #ffe4e6; color: #881337; border-color: #fda4af; }
    [data-rl-mode="light"] .mw-btn-delete:hover { background: #fecdd3; }

    [data-rl-mode="light"] .mw-int-high   { color: #9f1239; }
    [data-rl-mode="light"] .mw-int-medium { color: #92400e; }
    [data-rl-mode="light"] .mw-int-low    { color: #365314; }
</style>
@endpush

@section('content')
<main class="min-h-screen pt-0 pb-10 px-4 md:px-8 font-sans">
    <div class="max-w-7xl mx-auto space-y-6">
        
        <!-- Header -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-slate-800 pb-6">
            <div>
                <p class="text-xs text-slate-400 mb-1">Library & Modul Latihan</p>
                <h1 class="text-2xl font-bold text-white">Master Workout Templates</h1>
                <p class="text-xs text-slate-300 mt-1">Kelola template sesi lari untuk mempermudah penyusunan program latihan.</p>
            </div>
            <a href="{{ route('coach.master-workouts.create') }}" class="px-4 py-2 bg-neon text-dark font-bold text-xs rounded-md hover:brightness-110 transition">
                + Buat Template Baru
            </a>
        </div>

        @if(session('success'))
            <div class="p-3.5 rounded-md bg-lime-950 border border-lime-800 text-lime-200 text-xs font-medium">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            @forelse($workouts as $workout)
            @php
                $badgeClass = match ($workout->type) {
                    'easy_run' => 'mw-type-easy_run',
                    'long_run' => 'mw-type-long_run',
                    'tempo' => 'mw-type-tempo',
                    'interval' => 'mw-type-interval',
                    'strength' => 'mw-type-strength',
                    default => 'mw-type-rest',
                };
                $intClass = match ($workout->intensity) {
                    'high' => 'mw-int-high',
                    'medium' => 'mw-int-medium',
                    default => 'mw-int-low',
                };
            @endphp
            <div class="bg-slate-900 rounded-lg p-5 border border-slate-800 hover:border-slate-700 transition flex flex-col justify-between space-y-4">
                <div>
                    <div class="flex justify-between items-center gap-2 mb-2.5">
                        <span class="mw-badge {{ $badgeClass }}">
                            {{ str_replace('_', ' ', $workout->type) }}
                        </span>
                        
                        <div class="flex items-center gap-1.5 text-xs shrink-0">
                            <a href="{{ route('coach.master-workouts.edit', $workout->id) }}" class="px-2.5 py-1 rounded bg-slate-800 border border-slate-700 text-slate-200 hover:text-white font-medium transition">
                                Edit
                            </a>
                            <form action="{{ route('coach.master-workouts.destroy', $workout->id) }}" method="POST" onsubmit="return confirm('Hapus template ini?');" class="inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded border font-medium transition mw-btn-delete">
                                    Hapus
                                </button>
                            </form>
                        </div>
                    </div>

                    <h3 class="text-sm font-semibold text-white mb-1.5">{{ $workout->title }}</h3>
                    <p class="text-slate-300 text-xs line-clamp-2 leading-relaxed">{{ $workout->description }}</p>
                </div>

                <div class="flex items-center justify-between text-xs text-slate-300 border-t border-slate-800 pt-3">
                    <div class="flex items-center gap-3 font-mono tabular-nums">
                        @if($workout->default_distance > 0)
                            <span class="font-semibold text-white">{{ $workout->default_distance }} km</span>
                        @endif
                        
                        @if($workout->default_duration)
                            <span class="text-slate-300">{{ $workout->default_duration }}</span>
                        @endif
                    </div>

                    <div class="capitalize text-[11px] font-bold {{ $intClass }}">
                        {{ $workout->intensity }} Intensity
                    </div>
                </div>
            </div>
            @empty
            <div class="col-span-full text-center py-12 bg-slate-900 rounded-lg border border-dashed border-slate-800">
                <h3 class="text-white font-semibold text-sm mb-1">Belum Ada Template Workout</h3>
                <p class="text-slate-300 text-xs mb-4">Buat template sesi latihan pertama untuk mempercepat penyusunan silabus.</p>
                <a href="{{ route('coach.master-workouts.create') }}" class="inline-block px-4 py-2 bg-neon text-dark font-bold rounded-md hover:brightness-110 transition text-xs">
                    + Buat Template Pertama
                </a>
            </div>
            @endforelse
        </div>
    </div>
</main>
@endsection
