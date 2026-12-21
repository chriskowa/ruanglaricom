<aside class="{{ isset($activeUserId) ? 'hidden md:flex md:w-80 lg:w-96' : 'flex w-full md:w-80 lg:w-96' }} border-r border-rl-border flex-col bg-rl-surface shrink-0 min-h-0" id="chat-sidebar">
    <!-- Header Sidebar -->
    <div class="h-16 px-4 border-b border-rl-border flex items-center justify-between gap-3 shrink-0">
        <div class="flex items-center gap-2.5 min-w-0">
            <h1 class="text-lg font-bold text-rl-text tracking-tight truncate" style="font-family: var(--rl-font-heading, 'Inter Tight', sans-serif);">Pesan</h1>
            <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-xs text-rl-secondary font-mono tabular-nums">{{ $conversations->count() }}</span>
        </div>
        @if(auth()->user()?->isRunner())
            <a href="{{ route('runner.dashboard') }}" class="text-xs font-semibold text-rl-secondary hover:text-rl-text transition whitespace-nowrap">
                Dashboard &rarr;
            </a>
        @elseif(auth()->user()?->isCoach())
            <a href="{{ route('coach.dashboard') }}" class="text-xs font-semibold text-rl-secondary hover:text-rl-text transition whitespace-nowrap">
                Dashboard &rarr;
            </a>
        @endif
    </div>

    <!-- Search -->
    <div class="p-3 border-b border-rl-border shrink-0">
        <div class="relative">
            <input
                type="text"
                id="chat-sidebar-search"
                placeholder="Cari nama atau pesan..."
                class="w-full min-h-[40px] bg-rl-bg border border-rl-border rounded-md pl-3.5 pr-9 text-sm text-rl-text placeholder-rl-muted focus:outline-none focus:border-rl-accent transition-colors"
            >
            <svg class="w-4 h-4 text-rl-muted absolute right-3 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
        </div>
    </div>

    <!-- Conversation List -->
    <div class="flex-1 overflow-y-auto chat-scrollbar divide-y divide-rl-border" id="conversations-list">
        @forelse($conversations as $item)
            @php
                $otherUser = $item['user'];
                $lastMessage = $item['last_message'];
                $unreadCount = (int) ($item['unread_count'] ?? 0);
                $isAiCoach = (bool) ($item['is_ai_coach'] ?? false);
                $isActive = isset($activeUserId) && (int) $otherUser->id === (int) $activeUserId;
            @endphp
            <a href="{{ route('chat.show', $otherUser) }}"
               class="chat-conv-item block px-4 py-3.5 transition-colors {{ $isActive ? 'bg-rl-surface-2 border-l-2 border-l-rl-accent' : 'hover:bg-rl-surface-2' }}">
                <div class="flex items-start gap-3">
                    <div class="relative shrink-0">
                        <img src="{{ $otherUser->avatar_url }}"
                             class="w-10 h-10 rounded-full object-cover border {{ $isActive ? 'border-rl-accent' : 'border-rl-border' }}"
                             alt="{{ $otherUser->name }}">
                        @if($isAiCoach)
                            <span class="absolute -bottom-0.5 -right-0.5 bg-rl-accent text-rl-accent-fg text-[10px] font-bold px-1 rounded">AI</span>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2 mb-0.5">
                            <h2 class="chat-conv-name text-sm font-semibold text-rl-text truncate">
                                {{ $otherUser->name }}
                            </h2>
                            <span class="text-[11px] text-rl-muted font-mono shrink-0 tabular-nums">
                                {{ $lastMessage ? $lastMessage->created_at->diffForHumans(null, true, true) : 'Online' }}
                            </span>
                        </div>
                        <p class="chat-conv-preview text-xs truncate {{ $unreadCount > 0 ? 'font-semibold text-rl-text' : 'text-rl-secondary' }}">
                            @if($lastMessage)
                                @if((int) $lastMessage->sender_id === (int) auth()->id())
                                    <span class="text-rl-muted">Anda:</span>
                                @endif
                                {{ \Illuminate\Support\Str::limit(strip_tags($lastMessage->message), 48) }}
                            @else
                                <span class="text-rl-secondary">Siap membantu program lari Anda</span>
                            @endif
                        </p>
                    </div>
                    @if($unreadCount > 0)
                        <span class="shrink-0 self-center px-2 py-0.5 rounded bg-rl-accent text-rl-accent-fg text-xs font-bold font-mono tabular-nums">
                            {{ $unreadCount }}
                        </span>
                    @endif
                </div>
            </a>
        @empty
            <div class="p-8 text-center text-rl-muted text-sm">
                Belum ada percakapan.
            </div>
        @endforelse
    </div>
</aside>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('chat-sidebar-search');
        const list = document.getElementById('conversations-list');
        if (!searchInput || !list) return;

        searchInput.addEventListener('input', function(e) {
            const term = (e.target.value || '').trim().toLowerCase();
            list.querySelectorAll('.chat-conv-item').forEach(function(item) {
                const name = (item.querySelector('.chat-conv-name')?.textContent || '').toLowerCase();
                const preview = (item.querySelector('.chat-conv-preview')?.textContent || '').toLowerCase();
                item.style.display = (name.includes(term) || preview.includes(term)) ? 'block' : 'none';
            });
        });
    });
</script>
