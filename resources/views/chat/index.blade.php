@extends('layouts.pacerhub')
@php
    $withSidebar = true;
    $hideFooter = true;
@endphp

@section('title', 'Pesan — Ruang Lari')

@section('content')
<div class="chat-shell flex w-full overflow-hidden border-t border-rl-border bg-rl-bg">
    @include('chat.partials.sidebar', ['conversations' => $conversations])

    <div class="hidden md:flex flex-1 flex-col items-center justify-center bg-rl-bg p-8 text-center">
        <div class="max-w-md bg-rl-surface border border-rl-border rounded-lg p-6">
            <h2 class="text-xl font-bold text-rl-text" style="font-family: var(--rl-font-heading, 'Inter Tight', sans-serif);">
                Pilih Percakapan
            </h2>
            <p class="text-sm text-rl-secondary mt-2 leading-relaxed">
                Pilih percakapan di sebelah kiri untuk melanjutkan diskusi dengan atlet, pelatih, atau Coach Ruang Lari.
            </p>
            @if(!empty($aiCoach))
                <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5">
                    <a href="{{ route('chat.show', $aiCoach) }}" class="px-4 min-h-[42px] inline-flex items-center justify-center rounded-md bg-rl-accent text-rl-accent-fg font-bold text-sm hover:brightness-110 transition">
                        Chat Coach Ruang Lari
                    </a>
                    <a href="{{ route('programs.realistic') }}" class="px-4 min-h-[42px] inline-flex items-center justify-center rounded-md bg-rl-surface-2 border border-rl-border text-rl-text font-semibold text-sm hover:bg-rl-surface transition">
                        Buat Program Lari
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

<style>
.chat-shell { height: calc(100dvh - 4rem); }
.chat-scrollbar::-webkit-scrollbar { width: 5px; }
.chat-scrollbar::-webkit-scrollbar-track { background: var(--rl-surface); }
.chat-scrollbar::-webkit-scrollbar-thumb { background: var(--rl-border-strong, var(--rl-border)); border-radius: 3px; }
</style>
@endsection
