@extends('layouts.pacerhub', ['supportsLightTheme' => true])

@section('title', 'Community Feed | RuangLari')

@push('styles')
<style>
    .rl-feed-page {
        color: var(--rl-text);
        font-family: var(--rl-font-body, 'Inter', system-ui, sans-serif);
    }

    .rl-feed-page h1,
    .rl-feed-page h2,
    .rl-feed-page h3,
    .rl-feed-page h4 {
        font-family: var(--rl-font-heading, 'Inter Tight', sans-serif);
        letter-spacing: -0.03em;
    }

    .rl-feed-page .rl-mono {
        font-family: var(--rl-mono, 'JetBrains Mono', monospace);
        font-variant-numeric: tabular-nums;
    }

    .rl-feed-page .no-scrollbar::-webkit-scrollbar {
        display: none;
    }
    .rl-feed-page .no-scrollbar {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
</style>
@endpush

@php
    $resolveAvatar = function ($avatar) {
        if (!$avatar) {
            return asset('images/profile/17.jpg');
        }
        if (str_starts_with($avatar, 'http')) {
            return $avatar;
        }
        if (str_starts_with($avatar, '/storage')) {
            return asset(ltrim($avatar, '/'));
        }
        return asset('storage/' . ltrim($avatar, '/'));
    };

    $me = auth()->user();
    $myAvatar = $resolveAvatar($me->avatar);
    $firstName = explode(' ', trim($me->name ?? 'Runner'))[0];
@endphp

@section('content')
<div class="rl-feed-page min-h-screen bg-rl-bg pt-0 pb-16 px-4 sm:px-6 lg:px-8">
    <div class="max-w-7xl mx-auto">

        <!-- Page Header -->
        <header class="pb-5 mb-6 border-b border-rl-border">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-rl-text">Community Feed</h1>
                    <p class="text-sm text-rl-secondary mt-1">
                        Bagikan cerita di balik setiap kilometer dan terhubung dengan pelari lain.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('run-connect.index') }}" class="px-3.5 py-2 rounded-md bg-rl-surface border border-rl-border hover:bg-rl-surface-2 text-xs font-semibold text-rl-text transition-colors">
                        Run Connect
                    </a>
                    <a href="{{ route('users.index') }}" class="px-3.5 py-2 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-xs font-bold text-rl-accent-fg transition-colors">
                        Explore Runners
                    </a>
                </div>
            </div>
        </header>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

            <!-- Left Rail: Profile & Space Navigation -->
            <aside class="hidden lg:block lg:col-span-3 space-y-5 sticky top-20">
                <div class="bg-rl-surface border border-rl-border rounded-lg overflow-hidden">
                    <div class="h-14 bg-rl-surface-2 border-b border-rl-border"></div>
                    <div class="px-5 pb-5 -mt-8 text-center">
                        <img src="{{ $myAvatar }}"
                             alt="{{ $me->name }}"
                             class="w-16 h-16 rounded-full object-cover border-2 border-rl-border bg-rl-surface mx-auto mb-3">
                        <h2 class="text-base font-bold text-rl-text truncate">{{ $me->name }}</h2>
                        <p class="text-xs text-rl-muted capitalize mt-0.5">{{ $me->role ?? 'Runner' }}</p>

                        <div class="grid grid-cols-3 gap-2 border-y border-rl-border py-3 my-4">
                            <div>
                                <span id="my-posts-count" class="rl-mono block text-base font-bold text-rl-text">{{ number_format($stats['posts'] ?? 0) }}</span>
                                <span class="text-xs text-rl-muted">Posts</span>
                            </div>
                            <div>
                                <span class="rl-mono block text-base font-bold text-rl-text">{{ number_format($stats['followers'] ?? 0) }}</span>
                                <span class="text-xs text-rl-muted">Followers</span>
                            </div>
                            <div>
                                <span id="my-following-count" class="rl-mono block text-base font-bold text-rl-text">{{ number_format($stats['following'] ?? 0) }}</span>
                                <span class="text-xs text-rl-muted">Following</span>
                            </div>
                        </div>

                        <a href="{{ route('profile.show') }}" class="block w-full py-2 bg-rl-surface-2 hover:bg-rl-surface-hover border border-rl-border text-rl-text text-xs font-semibold rounded-md transition-colors">
                            Lihat Profil
                        </a>
                    </div>
                </div>

                <nav class="bg-rl-surface border border-rl-border rounded-lg p-4 space-y-1" aria-label="Navigasi Ruang Lari">
                    <div class="px-2.5 pb-2 text-xs font-semibold text-rl-muted">Ruang Komunitas</div>
                    <a href="{{ route('feed.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold">
                        <span>Home Feed</span>
                        <span>&rarr;</span>
                    </a>
                    <a href="{{ route('users.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md text-xs font-medium text-rl-secondary hover:text-rl-text hover:bg-rl-surface-2 transition-colors">
                        <span>Explore Runners</span>
                        <span class="text-rl-muted">&rarr;</span>
                    </a>
                    <a href="{{ route('run-connect.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md text-xs font-medium text-rl-secondary hover:text-rl-text hover:bg-rl-surface-2 transition-colors">
                        <span>Cari Teman Lari</span>
                        <span class="text-rl-muted">&rarr;</span>
                    </a>
                    <a href="{{ route('community.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md text-xs font-medium text-rl-secondary hover:text-rl-text hover:bg-rl-surface-2 transition-colors">
                        <span>Komunitas Lari</span>
                        <span class="text-rl-muted">&rarr;</span>
                    </a>
                    <a href="{{ route('events.index') }}" class="flex items-center justify-between px-3 py-2 rounded-md text-xs font-medium text-rl-secondary hover:text-rl-text hover:bg-rl-surface-2 transition-colors">
                        <span>Jadwal Lari</span>
                        <span class="text-rl-muted">&rarr;</span>
                    </a>
                </nav>
            </aside>

            <!-- Center Column: Composer & Feed -->
            <main class="lg:col-span-6 space-y-5">

                @if(session('success'))
                    <div class="px-4 py-3 rounded-md bg-rl-surface border border-rl-border-strong text-sm font-medium text-rl-text">
                        {{ session('success') }}
                    </div>
                @endif

                <!-- Create Post -->
                <div class="bg-rl-surface border border-rl-border rounded-lg p-5">
                    <form action="{{ route('feed.store') }}" method="POST" enctype="multipart/form-data" id="post-form">
                        @csrf
                        <div class="flex items-start gap-3.5 mb-3.5">
                            <img src="{{ $myAvatar }}"
                                 alt="{{ $me->name }}"
                                 class="w-10 h-10 rounded-full object-cover border border-rl-border shrink-0">
                            <div class="flex-1 min-w-0">
                                <label for="post-content-input" class="sr-only">Bagikan cerita lari Anda</label>
                                <textarea id="post-content-input"
                                          name="content"
                                          rows="2"
                                          class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3.5 py-2.5 text-sm text-rl-text placeholder-rl-muted focus:border-rl-accent focus:outline-none resize-none transition-colors"
                                          placeholder="Ada cerita dari kilometer hari ini, {{ $firstName }}?"
                                          required></textarea>
                            </div>
                        </div>

                        <!-- Image Preview -->
                        <div id="image-preview" class="grid grid-cols-2 sm:grid-cols-4 gap-2 mb-3.5 empty:hidden"></div>

                        <div class="flex items-center justify-between pt-3 border-t border-rl-border">
                            <label class="cursor-pointer inline-flex items-center gap-2 px-3 py-1.5 rounded-md bg-rl-surface-2 hover:bg-rl-surface-hover border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text transition-colors">
                                <input type="file" name="images[]" id="post-images" class="hidden" accept="image/*" multiple>
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span>Tambah Foto</span>
                            </label>

                            <button type="submit" class="px-5 py-2 bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg font-bold rounded-md text-xs transition-colors">
                                Bagikan Post
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Feed Posts -->
                <div id="posts-container" class="space-y-5">
                    @forelse($posts as $post)
                    @php
                        $authorAvatar = $resolveAvatar($post->user->avatar ?? null);
                        $isLiked = $post->isLikedBy($me);
                    @endphp
                    <article class="bg-rl-surface border border-rl-border rounded-lg overflow-hidden" id="post-{{ $post->id }}">
                        <!-- Post Header -->
                        <div class="p-4 sm:px-5 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <a href="{{ route('runner.profile.show', $post->user->username ?: $post->user->id) }}" class="shrink-0">
                                    <img src="{{ $authorAvatar }}"
                                         alt="{{ $post->user->name }}"
                                         class="w-10 h-10 rounded-full object-cover border border-rl-border">
                                </a>
                                <div class="min-w-0">
                                    <h3 class="font-bold text-rl-text text-sm truncate">
                                        <a href="{{ route('runner.profile.show', $post->user->username ?: $post->user->id) }}" class="hover:underline">
                                            {{ $post->user->name }}
                                        </a>
                                    </h3>
                                    <p class="rl-mono text-xs text-rl-muted">{{ $post->created_at->diffForHumans() }}</p>
                                </div>
                            </div>

                            @if($post->user_id === $me->id || $me->role === 'admin')
                            <div class="relative group shrink-0">
                                <button type="button" class="p-1.5 rounded-md text-rl-muted hover:text-rl-text hover:bg-rl-surface-2 transition-colors" aria-label="Opsi posting">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z" />
                                    </svg>
                                </button>
                                <div class="absolute right-0 mt-1 w-32 bg-rl-surface border border-rl-border-strong rounded-md shadow-sm hidden group-hover:block z-20">
                                    <form action="{{ route('feed.destroy', $post) }}" method="POST" class="delete-post-form" data-post-id="{{ $post->id }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="w-full text-left px-3 py-2 text-xs font-semibold text-red-500 hover:bg-rl-surface-2 rounded-md transition-colors">
                                            Hapus Post
                                        </button>
                                    </form>
                                </div>
                            </div>
                            @endif
                        </div>

                        <!-- Content -->
                        <div class="px-4 sm:px-5 pb-3">
                            <p class="text-rl-text text-sm leading-relaxed whitespace-pre-wrap">{{ $post->content }}</p>
                        </div>

                        <!-- Images -->
                        @if($post->images && count($post->images) > 0)
                        <div class="bg-rl-surface-2 border-y border-rl-border {{ count($post->images) > 1 ? 'grid grid-cols-2 gap-1' : '' }}">
                            @foreach($post->images as $image)
                                <img src="{{ asset('storage/' . $image) }}"
                                     class="w-full h-full object-cover {{ count($post->images) === 1 ? 'max-h-[420px]' : 'aspect-square' }}"
                                     alt="Foto aktivitas {{ $post->user->name }}"
                                     loading="lazy">
                            @endforeach
                        </div>
                        @endif

                        <!-- Actions -->
                        <div class="px-4 sm:px-5 py-3 flex items-center gap-6 border-t border-rl-border">
                            <button type="button"
                                    class="inline-flex items-center gap-2 text-xs font-semibold transition-colors like-btn {{ $isLiked ? 'text-red-500' : 'text-rl-secondary hover:text-rl-text' }}"
                                    data-post-id="{{ $post->id }}">
                                <svg class="w-4 h-4 {{ $isLiked ? 'fill-current' : 'fill-none' }}" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                                </svg>
                                <span class="rl-mono likes-count">{{ $post->likes_count }}</span>
                                <span>Suka</span>
                            </button>

                            <button type="button"
                                    class="inline-flex items-center gap-2 text-xs font-semibold text-rl-secondary hover:text-rl-text transition-colors comment-toggle-btn"
                                    data-post-id="{{ $post->id }}">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                </svg>
                                <span class="rl-mono comments-count">{{ $post->comments_count }}</span>
                                <span>Komentar</span>
                            </button>
                        </div>

                        <!-- Comments Section -->
                        <div class="hidden bg-rl-surface-2 border-t border-rl-border" id="comments-{{ $post->id }}">
                            <div class="p-4 sm:px-5 space-y-3">
                                <div class="comment-list space-y-3">
                                    @foreach($post->comments as $comment)
                                    <div class="flex items-start gap-2.5">
                                        <img src="{{ $resolveAvatar($comment->user->avatar ?? null) }}"
                                             alt="{{ $comment->user->name }}"
                                             class="w-7 h-7 rounded-full object-cover border border-rl-border shrink-0 mt-0.5">
                                        <div class="flex-1 bg-rl-surface border border-rl-border rounded-lg px-3.5 py-2">
                                            <div class="flex items-center justify-between gap-2 mb-0.5">
                                                <span class="font-semibold text-rl-text text-xs">{{ $comment->user->name }}</span>
                                                <span class="rl-mono text-xs text-rl-muted">{{ $comment->created_at->diffForHumans() }}</span>
                                            </div>
                                            <p class="text-xs sm:text-sm text-rl-secondary leading-relaxed">{{ $comment->comment }}</p>
                                        </div>
                                    </div>
                                    @endforeach
                                </div>

                                <!-- Add Comment -->
                                <form action="{{ route('feed.comment', $post) }}" method="POST" class="comment-form flex items-center gap-2.5 pt-1" data-post-id="{{ $post->id }}">
                                    @csrf
                                    <img src="{{ $myAvatar }}"
                                         alt="{{ $me->name }}"
                                         class="w-7 h-7 rounded-full object-cover border border-rl-border shrink-0">
                                    <input type="text"
                                           name="comment"
                                           class="flex-1 min-w-0 bg-rl-surface border border-rl-border rounded-md px-3 py-2 text-xs sm:text-sm text-rl-text placeholder-rl-muted focus:border-rl-accent focus:outline-none"
                                           placeholder="Tulis komentar..."
                                           required>
                                    <button type="submit" class="px-3.5 py-2 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg font-bold text-xs transition-colors shrink-0">
                                        Kirim
                                    </button>
                                </form>
                            </div>
                        </div>
                    </article>
                    @empty
                    <div class="bg-rl-surface border border-rl-border rounded-lg p-8 text-center">
                        <h3 class="text-base font-bold text-rl-text mb-1.5">Belum ada postingan di feed</h3>
                        <p class="text-sm text-rl-secondary max-w-md mx-auto">
                            Bagikan cerita latihan pertamamu di atas atau ikuti pelari lain untuk melihat aktivitas mereka di sini.
                        </p>
                        <a href="{{ route('users.index') }}" class="mt-4 inline-block px-4 py-2 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg text-xs font-bold transition-colors">
                            Temukan Pelari
                        </a>
                    </div>
                    @endforelse
                </div>

                @if($posts->hasPages())
                <div class="py-4 flex justify-center">
                    {{ $posts->links() }}
                </div>
                @endif
            </main>

            <!-- Right Rail: Suggestions & Real Upcoming Events -->
            <aside class="hidden lg:block lg:col-span-3 space-y-5 sticky top-20">
                <div class="bg-rl-surface border border-rl-border rounded-lg p-5">
                    <h3 class="text-sm font-bold text-rl-text mb-4 pb-2.5 border-b border-rl-border">Rekomendasi Pelari</h3>
                    <div class="space-y-3.5">
                        @forelse($suggestions as $user)
                        <div class="flex items-center justify-between gap-2.5">
                            <a href="{{ route('runner.profile.show', $user->username ?: $user->id) }}" class="flex items-center gap-2.5 min-w-0 group">
                                <img src="{{ $resolveAvatar($user->avatar ?? null) }}"
                                     alt="{{ $user->name }}"
                                     class="w-9 h-9 rounded-full object-cover border border-rl-border shrink-0">
                                <div class="min-w-0">
                                    <div class="font-semibold text-rl-text text-xs truncate group-hover:underline">{{ $user->name }}</div>
                                    <div class="text-xs text-rl-muted capitalize">{{ $user->role }}</div>
                                </div>
                            </a>
                            <form action="{{ route('follow', $user) }}" method="POST" class="follow-form shrink-0">
                                @csrf
                                <button type="submit" class="px-2.5 py-1.5 rounded-md bg-rl-surface-2 hover:bg-rl-accent hover:text-rl-accent-fg border border-rl-border text-rl-text text-xs font-semibold transition-colors">
                                    + Ikuti
                                </button>
                            </form>
                        </div>
                        @empty
                        <p class="text-xs text-rl-muted">Belum ada rekomendasi baru.</p>
                        @endforelse
                    </div>

                    <div class="mt-5 pt-3.5 border-t border-rl-border">
                        <a href="{{ route('users.index') }}" class="text-xs font-semibold text-rl-text hover:underline">
                            Lihat semua pelari &rarr;
                        </a>
                    </div>
                </div>

                @if(!empty($upcomingEvents) && $upcomingEvents->count() > 0)
                <div class="bg-rl-surface border border-rl-border rounded-lg p-5">
                    <h3 class="text-sm font-bold text-rl-text mb-4 pb-2.5 border-b border-rl-border">Event Mendatang</h3>
                    <div class="space-y-3.5">
                        @foreach($upcomingEvents as $ev)
                        <a href="{{ $ev->public_url }}" class="block group">
                            <div class="rl-mono text-xs text-rl-muted">
                                {{ $ev->start_at ? $ev->start_at->translatedFormat('d M Y') : 'Segera' }}
                            </div>
                            <div class="text-xs font-semibold text-rl-text group-hover:underline mt-0.5 line-clamp-2">
                                {{ $ev->name }}
                            </div>
                        </a>
                        @endforeach
                    </div>
                    <div class="mt-5 pt-3.5 border-t border-rl-border">
                        <a href="{{ route('events.index') }}" class="text-xs font-semibold text-rl-text hover:underline">
                            Buka Jadwal Lari &rarr;
                        </a>
                    </div>
                </div>
                @endif
            </aside>

        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function() {
        const csrfToken = '{{ csrf_token() }}';
        const myAvatar = @json($myAvatar);
        const postsContainer = document.getElementById('posts-container');

        function escapeHtml(str) {
            return String(str ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        function adjustCounter(id, delta) {
            const el = document.getElementById(id);
            if (!el) return;
            const current = parseInt(el.textContent.replace(/[^0-9]/g, ''), 10) || 0;
            el.textContent = Math.max(0, current + delta).toLocaleString('en-US');
        }

        function renderPostCard(post) {
            const imagesHtml = (post.images && post.images.length)
                ? `<div class="bg-rl-surface-2 border-y border-rl-border ${post.images.length > 1 ? 'grid grid-cols-2 gap-1' : ''}">
                    ${post.images.map(src => `<img src="${escapeHtml(src)}" class="w-full h-full object-cover ${post.images.length === 1 ? 'max-h-[420px]' : 'aspect-square'}" alt="Foto aktivitas ${escapeHtml(post.user.name)}" loading="lazy">`).join('')}
                   </div>`
                : '';

            return `
            <article class="bg-rl-surface border border-rl-border rounded-lg overflow-hidden" id="post-${post.id}">
                <div class="p-4 sm:px-5 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <a href="${escapeHtml(post.user.profile_url)}" class="shrink-0">
                            <img src="${escapeHtml(post.user.avatar_url)}" alt="${escapeHtml(post.user.name)}" class="w-10 h-10 rounded-full object-cover border border-rl-border">
                        </a>
                        <div class="min-w-0">
                            <h3 class="font-bold text-rl-text text-sm truncate">
                                <a href="${escapeHtml(post.user.profile_url)}" class="hover:underline">${escapeHtml(post.user.name)}</a>
                            </h3>
                            <p class="rl-mono text-xs text-rl-muted">${escapeHtml(post.created_human)}</p>
                        </div>
                    </div>
                    <div class="relative group shrink-0">
                        <button type="button" class="p-1.5 rounded-md text-rl-muted hover:text-rl-text hover:bg-rl-surface-2 transition-colors" aria-label="Opsi posting">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z" />
                            </svg>
                        </button>
                        <div class="absolute right-0 mt-1 w-32 bg-rl-surface border border-rl-border-strong rounded-md shadow-sm hidden group-hover:block z-20">
                            <form action="${escapeHtml(post.destroy_url)}" method="POST" class="delete-post-form" data-post-id="${post.id}">
                                <input type="hidden" name="_token" value="${csrfToken}">
                                <input type="hidden" name="_method" value="DELETE">
                                <button type="submit" class="w-full text-left px-3 py-2 text-xs font-semibold text-red-500 hover:bg-rl-surface-2 rounded-md transition-colors">
                                    Hapus Post
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="px-4 sm:px-5 pb-3">
                    <p class="text-rl-text text-sm leading-relaxed whitespace-pre-wrap">${escapeHtml(post.content)}</p>
                </div>
                ${imagesHtml}
                <div class="px-4 sm:px-5 py-3 flex items-center gap-6 border-t border-rl-border">
                    <button type="button" class="inline-flex items-center gap-2 text-xs font-semibold transition-colors like-btn text-rl-secondary hover:text-rl-text" data-post-id="${post.id}">
                        <svg class="w-4 h-4 fill-none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                        </svg>
                        <span class="rl-mono likes-count">0</span>
                        <span>Suka</span>
                    </button>
                    <button type="button" class="inline-flex items-center gap-2 text-xs font-semibold text-rl-secondary hover:text-rl-text transition-colors comment-toggle-btn" data-post-id="${post.id}">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                        </svg>
                        <span class="rl-mono comments-count">0</span>
                        <span>Komentar</span>
                    </button>
                </div>
                <div class="hidden bg-rl-surface-2 border-t border-rl-border" id="comments-${post.id}">
                    <div class="p-4 sm:px-5 space-y-3">
                        <div class="comment-list space-y-3"></div>
                        <form action="${escapeHtml(post.comment_url)}" method="POST" class="comment-form flex items-center gap-2.5 pt-1" data-post-id="${post.id}">
                            <input type="hidden" name="_token" value="${csrfToken}">
                            <img src="${escapeHtml(myAvatar)}" alt="" class="w-7 h-7 rounded-full object-cover border border-rl-border shrink-0">
                            <input type="text" name="comment" class="flex-1 min-w-0 bg-rl-surface border border-rl-border rounded-md px-3 py-2 text-xs sm:text-sm text-rl-text placeholder-rl-muted focus:border-rl-accent focus:outline-none" placeholder="Tulis komentar..." required>
                            <button type="submit" class="px-3.5 py-2 rounded-md bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg font-bold text-xs transition-colors shrink-0">Kirim</button>
                        </form>
                    </div>
                </div>
            </article>`;
        }

        const postImagesInput = document.getElementById('post-images');
        if (postImagesInput) {
            postImagesInput.addEventListener('change', function(e) {
                const preview = document.getElementById('image-preview');
                preview.innerHTML = '';

                Array.from(e.target.files).slice(0, 4).forEach(file => {
                    const reader = new FileReader();
                    reader.onload = function(ev) {
                        const div = document.createElement('div');
                        div.className = 'relative aspect-square rounded-lg overflow-hidden border border-rl-border bg-rl-surface-2';
                        div.innerHTML = `<img src="${ev.target.result}" class="w-full h-full object-cover" alt="Preview foto">`;
                        preview.appendChild(div);
                    };
                    reader.readAsDataURL(file);
                });
            });
        }

        const postForm = document.getElementById('post-form');
        if (postForm && postsContainer) {
            postForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                const submitBtn = postForm.querySelector('button[type="submit"]');
                const originalText = submitBtn ? submitBtn.textContent : '';
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Mengirim...';
                }

                try {
                    const res = await fetch(postForm.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                        body: new FormData(postForm),
                    });
                    const data = await res.json();
                    if (res.ok && data.success && data.post) {
                        const emptyCard = postsContainer.querySelector('.text-center');
                        if (emptyCard && emptyCard.closest('div') && !emptyCard.closest('article')) {
                            emptyCard.remove();
                        }
                        postsContainer.insertAdjacentHTML('afterbegin', renderPostCard(data.post));
                        postForm.reset();
                        const preview = document.getElementById('image-preview');
                        if (preview) preview.innerHTML = '';
                        adjustCounter('my-posts-count', 1);
                    }
                } catch (err) {
                    console.error('Post error:', err);
                } finally {
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.textContent = originalText;
                    }
                }
            });
        }

        if (postsContainer) {
            postsContainer.addEventListener('click', function(e) {
                const toggleBtn = e.target.closest('.comment-toggle-btn');
                if (toggleBtn) {
                    const box = document.getElementById(`comments-${toggleBtn.dataset.postId}`);
                    if (box) box.classList.toggle('hidden');
                    return;
                }

                const likeBtn = e.target.closest('.like-btn');
                if (likeBtn) {
                    const postId = likeBtn.dataset.postId;
                    const isLiked = likeBtn.classList.contains('text-red-500');
                    const icon = likeBtn.querySelector('svg');
                    const countSpan = likeBtn.querySelector('.likes-count');

                    likeBtn.classList.toggle('text-red-500');
                    likeBtn.classList.toggle('text-rl-secondary', isLiked);
                    if (isLiked) {
                        icon.classList.remove('fill-current');
                        icon.classList.add('fill-none');
                        countSpan.textContent = Math.max(0, parseInt(countSpan.textContent, 10) - 1);
                    } else {
                        icon.classList.add('fill-current');
                        icon.classList.remove('fill-none');
                        countSpan.textContent = parseInt(countSpan.textContent, 10) + 1;
                    }

                    fetch(isLiked ? `/feed/${postId}/unlike` : `/feed/${postId}/like`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                        },
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (typeof data.likes_count !== 'undefined') {
                            countSpan.textContent = data.likes_count;
                        }
                    })
                    .catch(() => {
                        likeBtn.classList.toggle('text-red-500');
                        likeBtn.classList.toggle('text-rl-secondary', !isLiked);
                    });
                }
            });

            postsContainer.addEventListener('submit', async function(e) {
                const commentForm = e.target.closest('.comment-form');
                if (commentForm) {
                    e.preventDefault();
                    const postId = commentForm.dataset.postId;
                    const input = commentForm.querySelector('input[name="comment"]');
                    const btn = commentForm.querySelector('button[type="submit"]');
                    const text = input ? input.value.trim() : '';
                    if (!text) return;

                    if (btn) btn.disabled = true;
                    try {
                        const res = await fetch(commentForm.action, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                            },
                            body: JSON.stringify({ comment: text }),
                        });
                        const data = await res.json();
                        if (res.ok && data.success && data.comment) {
                            const list = document.querySelector(`#comments-${postId} .comment-list`);
                            if (list) {
                                list.insertAdjacentHTML('beforeend', `
                                    <div class="flex items-start gap-2.5">
                                        <img src="${escapeHtml(data.comment.user.avatar_url)}" alt="${escapeHtml(data.comment.user.name)}" class="w-7 h-7 rounded-full object-cover border border-rl-border shrink-0 mt-0.5">
                                        <div class="flex-1 bg-rl-surface border border-rl-border rounded-lg px-3.5 py-2">
                                            <div class="flex items-center justify-between gap-2 mb-0.5">
                                                <span class="font-semibold text-rl-text text-xs">${escapeHtml(data.comment.user.name)}</span>
                                                <span class="rl-mono text-xs text-rl-muted">${escapeHtml(data.comment.created_human)}</span>
                                            </div>
                                            <p class="text-xs sm:text-sm text-rl-secondary leading-relaxed">${escapeHtml(data.comment.comment)}</p>
                                        </div>
                                    </div>
                                `);
                            }
                            const countEl = document.querySelector(`#post-${postId} .comments-count`);
                            if (countEl && typeof data.comments_count !== 'undefined') {
                                countEl.textContent = data.comments_count;
                            }
                            if (input) input.value = '';
                        }
                    } finally {
                        if (btn) btn.disabled = false;
                    }
                    return;
                }

                const deleteForm = e.target.closest('.delete-post-form');
                if (deleteForm) {
                    e.preventDefault();
                    if (!confirm('Hapus postingan ini?')) return;
                    const postId = deleteForm.dataset.postId;
                    try {
                        const res = await fetch(deleteForm.action, {
                            method: 'POST',
                            headers: {
                                'X-CSRF-TOKEN': csrfToken,
                                'Accept': 'application/json',
                            },
                            body: new FormData(deleteForm),
                        });
                        if (res.ok) {
                            const article = document.getElementById(`post-${postId}`);
                            if (article) article.remove();
                            adjustCounter('my-posts-count', -1);
                        }
                    } catch (err) {
                        console.error('Delete error:', err);
                    }
                }
            });
        }

        document.querySelectorAll('.follow-form').forEach(form => {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                const btn = form.querySelector('button[type="submit"]');
                if (!btn || btn.disabled) return;
                btn.disabled = true;
                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': csrfToken,
                            'Accept': 'application/json',
                        },
                    });
                    if (res.ok) {
                        btn.textContent = 'Mengikuti';
                        btn.classList.remove('hover:bg-rl-accent', 'hover:text-rl-accent-fg');
                        btn.classList.add('opacity-70', 'cursor-default');
                        adjustCounter('my-following-count', 1);
                    } else {
                        btn.disabled = false;
                    }
                } catch {
                    btn.disabled = false;
                }
            });
        });
    })();
</script>
@endpush
