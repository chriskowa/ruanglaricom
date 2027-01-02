@php
    $recentNotifs = auth()->check()
        ? auth()->user()->notifications()->orderByDesc('created_at')->take(5)->get()
        : collect();
@endphp
<div class="p-3">
    <div class="flex items-center justify-between mb-2">
        <h4 class="text-sm font-bold text-rl-text">Notifikasi</h4>
        @auth
        <form method="POST" action="{{ route('notifications.read-all') }}">
            @csrf
            <button type="submit" class="text-xs text-rl-accent hover:underline cursor-pointer bg-transparent border-0 p-0">
                Tandai semua dibaca
            </button>
        </form>
        @endauth
    </div>
    <div class="space-y-2 max-h-64 overflow-y-auto">
        @forelse($recentNotifs as $n)
            <a href="{{ $n->resolveUrl(auth()->user()) }}" class="block px-3 py-2 rounded-md hover:bg-rl-surface-2">
                <div class="flex items-center gap-2">
                    <span class="w-2 h-2 rounded-sm shrink-0" style="background: {{ $n->is_read ? 'var(--rl-border-strong)' : 'var(--rl-accent)' }};"></span>
                    <span class="text-sm text-rl-text font-medium truncate">{{ $n->title ?: 'Notifikasi' }}</span>
                </div>
                <span class="block text-xs text-rl-muted mt-0.5">{{ $n->created_at?->diffForHumans() }}</span>
            </a>
        @empty
            <p class="px-3 py-4 text-xs text-rl-muted text-center">Belum ada notifikasi.</p>
        @endforelse
    </div>
    <div class="mt-3">
        <a href="{{ route('notifications.index') }}" class="block w-full text-center px-3 py-2 rounded-md bg-rl-surface-2 text-rl-text hover:bg-rl-surface-hover text-xs font-semibold">
            Lihat Semua Notifikasi
        </a>
    </div>
</div>
