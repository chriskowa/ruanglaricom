@extends('layouts.pacerhub', ['supportsLightTheme' => true])

@section('title', 'Notifikasi - RuangLari')

@section('content')
@php
    $categories = [
        'all' => 'Semua Kategori',
        'training' => 'Latihan',
        'event' => 'Event',
        'community' => 'Komunitas',
        'transaction' => 'Transaksi',
        'system' => 'Sistem',
    ];
@endphp

<div class="min-h-screen pt-0 pb-16 px-4 md:px-8 font-sans" style="background: var(--rl-bg); color: var(--rl-text);">
    <div class="max-w-4xl mx-auto pt-6 space-y-5">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 pb-5" style="border-bottom: 1px solid var(--rl-border);">
            <div>
                <h1 class="text-2xl font-bold" style="font-family: var(--rl-font-heading, 'Inter Tight', 'Sora', sans-serif); letter-spacing: -0.03em; color: var(--rl-text);">
                    Notifikasi
                </h1>
                <p class="text-sm mt-1" style="color: var(--rl-text-secondary);">
                    @if($unreadCount > 0)
                        <span class="font-mono font-bold" style="color: var(--rl-accent);">{{ $unreadCount }}</span> notifikasi belum dibaca. Klik item untuk langsung menuju halaman terkait.
                    @else
                        Semua notifikasi sudah dibaca. Riwayat pembaruan tetap tersimpan di sini.
                    @endif
                </p>
            </div>

            @if($unreadCount > 0)
                <form method="POST" action="{{ route('notifications.read-all') }}">
                    @csrf
                    <button type="submit"
                            class="px-4 py-2 rounded-md text-xs font-bold transition cursor-pointer"
                            style="background: var(--rl-accent); color: var(--rl-accent-fg);">
                        Tandai semua dibaca
                    </button>
                </form>
            @endif
        </div>

        @if(session('success'))
            <div class="p-3.5 rounded-md text-sm font-medium"
                 style="background: var(--rl-surface); border: 1px solid var(--rl-accent); color: var(--rl-text);">
                {{ session('success') }}
            </div>
        @endif

        {{-- Tabs & Category Filters --}}
        <div class="space-y-3">
            <div class="flex items-center gap-2">
                <a href="{{ route('notifications.index', ['tab' => 'all', 'category' => $category]) }}"
                   class="px-3.5 py-2 rounded-md text-xs font-semibold transition"
                   style="{{ $tab === 'all' ? 'background: var(--rl-accent); color: var(--rl-accent-fg);' : 'background: var(--rl-surface); color: var(--rl-text-secondary); border: 1px solid var(--rl-border);' }}">
                    Semua
                </a>
                <a href="{{ route('notifications.index', ['tab' => 'unread', 'category' => $category]) }}"
                   class="px-3.5 py-2 rounded-md text-xs font-semibold transition"
                   style="{{ $tab === 'unread' ? 'background: var(--rl-accent); color: var(--rl-accent-fg);' : 'background: var(--rl-surface); color: var(--rl-text-secondary); border: 1px solid var(--rl-border);' }}">
                    Belum Dibaca ({{ $unreadCount }})
                </a>
            </div>

            <div class="flex flex-wrap gap-2">
                @foreach($categories as $key => $label)
                    <a href="{{ route('notifications.index', ['tab' => $tab, 'category' => $key]) }}"
                       class="px-3 py-1.5 rounded text-xs font-semibold transition"
                       style="{{ $category === $key ? 'background: var(--rl-surface-2); color: var(--rl-text); border: 1px solid var(--rl-accent);' : 'background: var(--rl-surface); color: var(--rl-muted); border: 1px solid var(--rl-border);' }}">
                        {{ $label }}
                    </a>
                @endforeach
            </div>
        </div>

        {{-- Notification List --}}
        <div class="rounded-lg overflow-hidden" style="background: var(--rl-surface); border: 1px solid var(--rl-border);">
            @if($notifications->count() === 0)
                <div class="p-10 text-center space-y-3">
                    <p class="text-sm font-semibold" style="color: var(--rl-text);">Belum ada notifikasi pada filter ini.</p>
                    <p class="text-xs" style="color: var(--rl-muted);">
                        Coba tampilkan semua kategori atau periksa kembali saat ada pembaruan latihan, event, atau komunitas.
                    </p>
                    @if($tab !== 'all' || $category !== 'all')
                        <a href="{{ route('notifications.index') }}"
                           class="inline-block px-4 py-2 rounded-md text-xs font-semibold"
                           style="background: var(--rl-surface-2); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                            Lihat semua notifikasi
                        </a>
                    @endif
                </div>
            @else
                <div>
                    @foreach($notifications as $notif)
                        @php
                            $targetUrl = $notif->resolveUrl($viewer);
                            $isUnread = ! $notif->is_read;
                        @endphp
                        <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-start justify-between gap-3 transition"
                             style="border-bottom: 1px solid var(--rl-border); background: {{ $isUnread ? 'var(--rl-surface-2)' : 'var(--rl-surface)' }};">
                            <form method="POST" action="{{ route('notifications.read', $notif->id) }}" class="flex-1 min-w-0">
                                @csrf
                                <button type="submit" class="w-full text-left flex items-start gap-3 cursor-pointer bg-transparent border-0 p-0">
                                    <span class="mt-1.5 w-2 h-2 rounded-sm shrink-0"
                                          style="background: {{ $isUnread ? 'var(--rl-accent)' : 'var(--rl-border-strong)' }};"
                                          aria-hidden="true"></span>
                                    <span class="min-w-0 flex-1 space-y-1">
                                        <span class="flex flex-wrap items-center gap-2">
                                            <span class="px-2 py-0.5 rounded text-[11px] font-semibold"
                                                  style="background: var(--rl-bg); color: var(--rl-text-secondary); border: 1px solid var(--rl-border);">
                                                {{ $notif->categoryLabel() }}
                                            </span>
                                            <span class="text-sm {{ $isUnread ? 'font-bold' : 'font-semibold' }}" style="color: var(--rl-text);">
                                                {{ $notif->title ?: 'Notifikasi' }}
                                            </span>
                                        </span>
                                        @if($notif->message)
                                            <span class="block text-sm leading-relaxed" style="color: var(--rl-text-secondary);">
                                                {{ $notif->message }}
                                            </span>
                                        @endif
                                        <span class="block text-xs font-mono" style="color: var(--rl-muted);">
                                            {{ $notif->created_at?->diffForHumans() }}
                                            · {{ $notif->created_at?->format('d M Y, H:i') }}
                                        </span>
                                    </span>
                                </button>
                            </form>

                            <div class="flex items-center gap-2 shrink-0 pl-5 sm:pl-0">
                                @if($isUnread)
                                    <form method="POST" action="{{ route('notifications.read', $notif->id) }}">
                                        @csrf
                                        <button type="submit"
                                                class="px-3 py-1.5 rounded-md text-xs font-semibold cursor-pointer"
                                                style="background: var(--rl-bg); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                                            Buka
                                        </button>
                                    </form>
                                @else
                                    <a href="{{ $targetUrl }}"
                                       class="px-3 py-1.5 rounded-md text-xs font-semibold"
                                       style="background: var(--rl-bg); color: var(--rl-text-secondary); border: 1px solid var(--rl-border);">
                                        Buka
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        @if($notifications->hasPages())
            <div class="pt-2">
                {{ $notifications->links() }}
            </div>
        @endif

    </div>
</div>
@endsection
