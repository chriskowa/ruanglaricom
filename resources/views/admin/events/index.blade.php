@extends('layouts.pacerhub')
@php($withSidebar = true)

@section('title', 'Event Management')

@section('content')
<div class="min-h-screen pt-0 pb-12 px-4 md:px-6 font-sans" style="background: var(--rl-bg); color: var(--rl-text);">
    <div class="max-w-7xl mx-auto pt-5 space-y-4">

        <!-- Header Bar -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4" style="border-bottom: 1px solid var(--rl-border);">
            <div class="min-w-0">
                <h1 class="text-2xl font-bold leading-tight" style="font-family: var(--rl-font-heading, 'Inter Tight', 'Sora', sans-serif); letter-spacing: -0.03em; color: var(--rl-text);">
                    Event Management
                </h1>
                <p class="text-sm mt-0.5" style="color: var(--rl-muted);">
                    Kelola semua event dari seluruh EO dan sumber sinkronisasi.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('admin.events.create') }}"
                   class="inline-flex items-center justify-center px-4 py-2 rounded-md text-sm font-bold whitespace-nowrap transition"
                   style="background: var(--rl-accent); color: var(--rl-accent-fg);">
                    + Event Baru
                </a>
                <a href="{{ route('admin.events.import') }}"
                   class="inline-flex items-center justify-center px-3.5 py-2 rounded-md text-sm font-semibold whitespace-nowrap transition"
                   style="background: var(--rl-surface); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                    Import CSV
                </a>
            </div>
        </div>

        <!-- Sync & Maintenance Toolbar (wraps cleanly, zero overflow) -->
        <div class="rounded-lg p-3.5 flex flex-wrap items-center justify-between gap-2.5" style="background: var(--rl-surface); border: 1px solid var(--rl-border);">
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-semibold uppercase tracking-wide mr-1" style="color: var(--rl-muted);">Sumber Sync:</span>
                <form action="{{ route('admin.events.sync') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center justify-center px-3 py-1.5 rounded-md text-xs font-semibold whitespace-nowrap cursor-pointer transition"
                            style="background: var(--rl-surface-2); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                        Sync JadwalLari.id
                    </button>
                </form>
                <a href="{{ route('admin.events.schedules-run') }}"
                   class="inline-flex items-center justify-center px-3 py-1.5 rounded-md text-xs font-semibold whitespace-nowrap transition"
                   style="background: var(--rl-surface-2); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                    Schedules.run
                </a>
                <a href="{{ route('admin.events.indonesia-marathon') }}"
                   class="inline-flex items-center justify-center px-3 py-1.5 rounded-md text-xs font-semibold whitespace-nowrap transition"
                   style="background: var(--rl-surface-2); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                    IndonesiaMarathon
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.events.reports.index') }}"
                   class="inline-flex items-center justify-center px-3 py-1.5 rounded-md text-xs font-semibold whitespace-nowrap transition"
                   style="background: var(--rl-surface-2); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                    Laporan Event @if(($pendingEventReportsCount ?? 0) > 0)<span class="ml-1.5 px-1.5 py-0.5 rounded bg-rose-600 text-white font-mono text-[10px]">{{ $pendingEventReportsCount }}</span>@endif
                </a>
                @if(($draftNeedsRewriteCount ?? 0) > 0)
                    <form action="{{ route('admin.events.rewrite-drafts') }}" method="POST" class="inline">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center justify-center px-3 py-1.5 rounded-md text-xs font-semibold whitespace-nowrap cursor-pointer transition"
                                style="background: var(--rl-surface-2); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                            Rewrite GPT (5/{{ number_format($draftNeedsRewriteCount) }})
                        </button>
                    </form>
                @endif
                @if(($draftCount ?? 0) > 0)
                    <form action="{{ route('admin.events.destroy-drafts') }}"
                          method="POST"
                          class="inline"
                          onsubmit="return confirm('Hapus semua {{ number_format($draftCount) }} event berstatus draft? Event yang sudah memiliki transaksi atau peserta akan otomatis dilewati. Tindakan ini tidak bisa dibatalkan.');">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="inline-flex items-center justify-center px-3 py-1.5 rounded-md text-xs font-bold whitespace-nowrap cursor-pointer transition bg-rose-700 hover:bg-rose-600 text-white border-0">
                            Hapus Draft ({{ number_format($draftCount) }})
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Filter Panel -->
        <form action="{{ route('admin.events.index') }}"
              method="GET"
              class="rounded-lg p-3.5"
              style="background: var(--rl-surface); border: 1px solid var(--rl-border);">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-center">
                <div class="sm:col-span-2 lg:col-span-3">
                    <input type="text"
                           name="search"
                           value="{{ $search ?? '' }}"
                           placeholder="Cari event, lokasi, atau EO..."
                           class="w-full px-3 py-2 rounded-md text-sm focus:outline-none"
                           style="background: var(--rl-bg); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                </div>
                <div class="lg:col-span-2">
                    <select name="status" class="w-full px-3 py-2 rounded-md text-sm focus:outline-none" style="background: var(--rl-bg); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                        <option value="">Semua status</option>
                        <option value="draft" {{ ($status ?? '') === 'draft' ? 'selected' : '' }}>Draft</option>
                        <option value="published" {{ ($status ?? '') === 'published' ? 'selected' : '' }}>Published</option>
                        <option value="archived" {{ ($status ?? '') === 'archived' ? 'selected' : '' }}>Archived</option>
                    </select>
                </div>
                <div class="lg:col-span-1">
                    <select name="featured" class="w-full px-2.5 py-2 rounded-md text-sm focus:outline-none" style="background: var(--rl-bg); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                        <option value="">Featured</option>
                        <option value="1" {{ ($featured ?? '') === '1' ? 'selected' : '' }}>Ya</option>
                        <option value="0" {{ ($featured ?? '') === '0' ? 'selected' : '' }}>Tidak</option>
                    </select>
                </div>
                <div class="lg:col-span-1">
                    <select name="active" class="w-full px-2.5 py-2 rounded-md text-sm focus:outline-none" style="background: var(--rl-bg); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                        <option value="">Aktif</option>
                        <option value="1" {{ ($active ?? '') === '1' ? 'selected' : '' }}>Aktif</option>
                        <option value="0" {{ ($active ?? '') === '0' ? 'selected' : '' }}>Non-aktif</option>
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <select name="eo_id" class="w-full px-3 py-2 rounded-md text-sm focus:outline-none" style="background: var(--rl-bg); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                        <option value="">Semua EO</option>
                        @foreach(($eventOrganizers ?? []) as $eo)
                            <option value="{{ $eo->id }}" {{ (string)($eoId ?? '') === (string)$eo->id ? 'selected' : '' }}>{{ $eo->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="lg:col-span-2">
                    <select name="sort" class="w-full px-3 py-2 rounded-md text-sm focus:outline-none" style="background: var(--rl-bg); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                        <option value="created_at_desc" {{ ($sort ?? 'created_at_desc') === 'created_at_desc' ? 'selected' : '' }}>Terbaru ditambah</option>
                        <option value="created_at_asc" {{ ($sort ?? '') === 'created_at_asc' ? 'selected' : '' }}>Terlama ditambah</option>
                        <option value="start_at_desc" {{ ($sort ?? '') === 'start_at_desc' ? 'selected' : '' }}>Tanggal terbaru</option>
                        <option value="start_at_asc" {{ ($sort ?? '') === 'start_at_asc' ? 'selected' : '' }}>Tanggal terlama</option>
                        <option value="name_asc" {{ ($sort ?? '') === 'name_asc' ? 'selected' : '' }}>Nama A-Z</option>
                        <option value="name_desc" {{ ($sort ?? '') === 'name_desc' ? 'selected' : '' }}>Nama Z-A</option>
                    </select>
                </div>
                <div class="lg:col-span-1 flex items-center gap-1.5">
                    <button type="submit"
                            class="w-full px-3 py-2 rounded-md text-sm font-semibold cursor-pointer transition"
                            style="background: var(--rl-surface-2); color: var(--rl-text); border: 1px solid var(--rl-border-strong);">
                        Filter
                    </button>
                </div>
            </div>
        </form>

        @if(session('success'))
            <div class="rounded-md px-4 py-3 text-sm font-medium" style="background: var(--rl-surface); color: var(--rl-text); border: 1px solid var(--rl-accent);">
                {{ session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="rounded-md px-4 py-3 text-sm font-medium bg-rose-950 border border-rose-500 text-rose-100">
                {{ session('error') }}
            </div>
        @endif

        <!-- Events Table -->
        <div class="rounded-lg overflow-hidden" style="background: var(--rl-surface); border: 1px solid var(--rl-border);" id="events-table-container">
            @include('admin.events.partials.table')
        </div>
    </div>

    <div id="ph-toast" class="fixed bottom-6 left-1/2 -translate-x-1/2 z-[60] hidden">
        <div id="ph-toast-inner" class="px-4 py-3 rounded-md text-sm font-medium" style="background: var(--rl-surface-2); color: var(--rl-text); border: 1px solid var(--rl-border-strong);"></div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.querySelector('input[name="search"]');
        const statusSelect = document.querySelector('select[name="status"]');
        const featuredSelect = document.querySelector('select[name="featured"]');
        const activeSelect = document.querySelector('select[name="active"]');
        const eoSelect = document.querySelector('select[name="eo_id"]');
        const sortSelect = document.querySelector('select[name="sort"]');
        const tableContainer = document.getElementById('events-table-container');
        const form = document.querySelector('form[action="{{ route('admin.events.index') }}"]');
        const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

        const toast = document.getElementById('ph-toast');
        const toastInner = document.getElementById('ph-toast-inner');

        let timeout = null;

        // Prevent default form submission
        form.addEventListener('submit', function(e) {
            e.preventDefault();
            fetchEvents();
        });

        // Search with debounce
        searchInput.addEventListener('keyup', function() {
            clearTimeout(timeout);
            timeout = setTimeout(function() {
                fetchEvents();
            }, 500);
        });

        // Sort change
        sortSelect.addEventListener('change', function() {
            fetchEvents();
        });

        statusSelect.addEventListener('change', function() {
            fetchEvents();
        });

        featuredSelect.addEventListener('change', function() {
            fetchEvents();
        });

        activeSelect.addEventListener('change', function() {
            fetchEvents();
        });

        eoSelect.addEventListener('change', function() {
            fetchEvents();
        });

        // Pagination clicks
        tableContainer.addEventListener('click', function(e) {
            if (e.target.tagName === 'A' || e.target.closest('a')) {
                const link = e.target.tagName === 'A' ? e.target : e.target.closest('a');
                if (link && link.href && !link.href.includes('javascript')) {
                    // Check if it's a pagination link (supports Bootstrap & Laravel Tailwind pagination)
                    if (link.closest('.pagination') || link.closest('nav[aria-label*="Pagination"]') || link.rel === 'next' || link.rel === 'prev' || /[?&]page=\d+/.test(link.href)) {
                        e.preventDefault();
                        fetchEvents(link.href);
                    }
                }
            }
        });

        tableContainer.addEventListener('click', function(e) {
            const button = e.target.closest('button[data-action]');
            if (!button) return;
            e.preventDefault();

            const action = button.dataset.action;
            const url = button.dataset.url;
            const lockVersion = button.dataset.lockVersion;
            const statusValue = button.dataset.status;

            if (action === 'delete') {
                const ok = confirm('Hapus event ini?');
                if (!ok) return;
            }

            const body = new URLSearchParams();
            if (lockVersion !== undefined) body.set('lock_version', lockVersion);
            if (statusValue) body.set('status', statusValue);

            let method = 'POST';
            if (action === 'delete') {
                method = 'DELETE';
            }

            const originalHtml = button.innerHTML;
            button.disabled = true;
            if (action === 'set-status' && statusValue === 'published') {
                button.textContent = 'Memproses...';
            }

            fetch(url, {
                method,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrfToken,
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: method === 'DELETE' ? null : body.toString(),
            })
            .then(async (response) => {
                const data = await response.json().catch(() => ({}));
                if (!response.ok) {
                    throw { status: response.status, data };
                }
                return data;
            })
            .then((data) => {
                showToast(data.message || 'Berhasil', true);
                fetchEvents(window.location.href);
            })
            .catch((err) => {
                const msg = err?.data?.message || 'Terjadi kesalahan.';
                showToast(msg, false);
                fetchEvents(window.location.href);
            })
            .finally(() => {
                button.disabled = false;
                button.innerHTML = originalHtml;
            });
        });

        function fetchEvents(url = null) {
            // Show loading state (optional)
            tableContainer.style.opacity = '0.5';

            const currentUrl = url || "{{ route('admin.events.index') }}";
            const params = new URLSearchParams(url ? new URL(url).search : '');
            
            // If not a direct pagination link, update params from inputs
            if (!url) {
                if (searchInput.value) params.set('search', searchInput.value);
                if (sortSelect.value) params.set('sort', sortSelect.value);
                if (statusSelect.value) params.set('status', statusSelect.value);
                if (featuredSelect.value !== '') params.set('featured', featuredSelect.value);
                if (activeSelect.value !== '') params.set('active', activeSelect.value);
                if (eoSelect.value) params.set('eo_id', eoSelect.value);
            } else {
                // Ensure search/sort are persisted if paginating
                if (searchInput.value && !params.has('search')) params.set('search', searchInput.value);
                if (sortSelect.value && !params.has('sort')) params.set('sort', sortSelect.value);
                if (statusSelect.value && !params.has('status')) params.set('status', statusSelect.value);
                if (featuredSelect.value !== '' && !params.has('featured')) params.set('featured', featuredSelect.value);
                if (activeSelect.value !== '' && !params.has('active')) params.set('active', activeSelect.value);
                if (eoSelect.value && !params.has('eo_id')) params.set('eo_id', eoSelect.value);
            }

            const fetchUrl = `${currentUrl.split('?')[0]}?${params.toString()}`;

            fetch(fetchUrl, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.text())
            .then(html => {
                tableContainer.innerHTML = html;
                tableContainer.style.opacity = '1';
                
                // Update URL browser history
                window.history.pushState({}, '', fetchUrl);
            })
            .catch(error => {
                console.error('Error:', error);
                tableContainer.style.opacity = '1';
            });
        }

        function showToast(message, ok) {
            toastInner.textContent = message;
            toastInner.className = ok
                ? 'px-4 py-3 rounded-md border border-lime-400 bg-slate-900 text-white text-sm font-medium'
                : 'px-4 py-3 rounded-md border border-rose-500 bg-rose-950 text-rose-100 text-sm font-medium';
            toast.classList.remove('hidden');
            clearTimeout(toast._t);
            toast._t = setTimeout(() => toast.classList.add('hidden'), 4000);
        }
    });
</script>
@endsection
