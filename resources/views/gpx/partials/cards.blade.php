<!-- GPX Cards Grid & Pagination Partial -->
@if($items->count() > 0)
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
        @foreach($items as $item)
            @php
                $rType = in_array($item->route_type, ['road', 'trail', 'track'], true) ? $item->route_type : 'road';
                $typeBadgeClass = match ($rType) {
                    'trail' => 'bg-orange-950 border-orange-800 text-orange-300',
                    'track' => 'bg-sky-950 border-sky-800 text-sky-300',
                    default => 'bg-slate-950 border-slate-800 text-lime-300',
                };
            @endphp
            <article class="rl27-surface-card rl27-surface-card--hover group p-4 flex flex-col justify-between">
                <div>
                    <!-- SVG Route Thumbnail (Styled per Route Type: Road / Trail / Track) -->
                    <a href="{{ route('gpx.show', $item->slug ?: $item->id) }}" class="block relative mb-3.5 rounded-md overflow-hidden border border-rl-border aspect-[16/9] gpx-svg-grid gpx-svg-grid--{{ $rType }}">
                        <svg id="gpx-svg-{{ $item->id }}"
                             class="gpx-route-svg w-full h-full p-3 transition-transform duration-300 group-hover:scale-[1.02]"
                             viewBox="0 0 320 180"
                             data-route-type="{{ $rType }}"
                             data-coords="{{ json_encode($item->coordinates_json ?? []) }}">
                        </svg>

                        <span class="absolute top-2.5 left-2.5 z-10 px-2 py-0.5 rounded border text-[10px] font-bold uppercase font-mono {{ $typeBadgeClass }}">
                            {{ $item->route_type_label }}
                        </span>

                        @if(isset($item->user_distance_km))
                            <span class="absolute top-2.5 right-2.5 z-10 px-2 py-0.5 rounded bg-slate-950 border border-slate-800 text-[10px] font-semibold text-white font-mono tabular-nums">
                                {{ number_format($item->user_distance_km, 1) }} km
                            </span>
                        @endif
                    </a>

                    <!-- Meta: City & Contributor -->
                    <div class="flex items-center justify-between gap-2 text-xs text-rl-muted mb-1.5">
                        <span class="truncate font-medium text-rl-secondary">{{ $item->city ?: 'Indonesia' }}</span>
                        <div class="flex items-center gap-2 shrink-0 max-w-[58%]">
                            <span class="truncate">oleh {{ $item->user?->name ?? 'RuangLari' }}</span>
                            <button type="button"
                                    onclick="openSuggestTitleModal({{ $item->id }}, '{{ addslashes($item->title) }}', '{{ addslashes($item->city ?? 'Indonesia') }}')"
                                    class="hover:underline text-rl-muted hover:text-rl-text transition cursor-pointer shrink-0"
                                    title="Sarankan Nama Rute">
                                &middot; Saran Nama
                            </button>
                        </div>
                    </div>

                    <!-- Title -->
                    <h2 class="text-base font-bold text-rl-text leading-snug line-clamp-1 mb-3" style="font-family: var(--rl27-display);">
                        <a href="{{ route('gpx.show', $item->slug ?: $item->id) }}" class="hover:underline">
                            {{ $item->title }}
                        </a>
                    </h2>

                    <!-- Metric Stats -->
                    <div class="grid grid-cols-3 gap-2 text-center mb-3">
                        <div class="bg-rl-surface-2 p-2.5 rounded-md border border-rl-border">
                            <div class="text-[10px] rl27-mono text-rl-muted">Jarak</div>
                            <div class="text-xs font-bold text-rl-text mt-0.5 font-mono tabular-nums">
                                {{ $item->distance_km ? number_format($item->distance_km, 2) . ' km' : '-' }}
                            </div>
                        </div>
                        <div class="bg-rl-surface-2 p-2.5 rounded-md border border-rl-border">
                            <div class="text-[10px] rl27-mono text-rl-muted">Elev Gain</div>
                            <div class="text-xs font-bold text-rl-text mt-0.5 font-mono tabular-nums">
                                +{{ round($item->elevation_gain_m ?? 0) }} m
                            </div>
                        </div>
                        <div class="bg-rl-surface-2 p-2.5 rounded-md border border-rl-border">
                            <div class="text-[10px] rl27-mono text-rl-muted">Elev Loss</div>
                            <div class="text-xs font-bold text-rl-text mt-0.5 font-mono tabular-nums">
                                -{{ round($item->elevation_loss_m ?? 0) }} m
                            </div>
                        </div>
                    </div>

                    @if($item->notes)
                        <p class="text-xs text-rl-secondary line-clamp-2 mb-3 bg-rl-surface-2 p-2.5 rounded-md border border-rl-border leading-relaxed">
                            {{ $item->notes }}
                        </p>
                    @endif
                </div>

                <!-- Footer Card Actions -->
                @php
                    $isLiked = (bool) ($item->is_liked ?? false);
                    $isSaved = (bool) ($item->is_saved ?? false);
                    $likesCount = (int) ($item->likes_count ?? 0);
                @endphp
                <div class="pt-3 border-t border-rl-border flex items-center justify-between gap-2">
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button type="button"
                                data-gpx-like-btn="{{ $item->id }}"
                                data-url="{{ route('gpx.like', $item->id) }}"
                                data-active="{{ $isLiked ? '1' : '0' }}"
                                aria-pressed="{{ $isLiked ? 'true' : 'false' }}"
                                title="{{ $isLiked ? 'Hapus dari Favorit' : 'Favoritkan Rute' }}"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md border text-xs font-semibold transition cursor-pointer {{ $isLiked ? 'bg-rose-950 border-rose-800 text-rose-200' : 'bg-rl-surface-2 border-rl-border text-rl-secondary hover:text-rl-text hover:border-rl-accent' }}">
                            <i class="{{ $isLiked ? 'fa-solid text-rose-400' : 'fa-regular' }} fa-heart text-[11px]" data-like-icon></i>
                            <span class="font-mono tabular-nums" data-like-count>{{ $likesCount }}</span>
                        </button>

                        <button type="button"
                                data-gpx-save-btn="{{ $item->id }}"
                                data-url="{{ route('gpx.save', $item->id) }}"
                                data-active="{{ $isSaved ? '1' : '0' }}"
                                aria-pressed="{{ $isSaved ? 'true' : 'false' }}"
                                title="{{ $isSaved ? 'Tersimpan di Saved Routes' : 'Simpan ke Saved Routes' }}"
                                class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-md border text-xs font-semibold transition cursor-pointer {{ $isSaved ? 'bg-rl-accent border-rl-accent text-rl-accent-fg' : 'bg-rl-surface-2 border-rl-border text-rl-secondary hover:text-rl-text hover:border-rl-accent' }}">
                            <i class="{{ $isSaved ? 'fa-solid' : 'fa-regular' }} fa-bookmark text-[11px]" data-save-icon></i>
                            <span data-save-label>{{ $isSaved ? 'Tersimpan' : 'Simpan' }}</span>
                        </button>
                    </div>

                    <div class="flex items-center gap-1.5 shrink-0">
                        <a href="{{ route('gpx.show', $item->slug ?: $item->id) }}" class="rl27-btn rl27-btn-outline !min-h-[34px] !px-2.5 !text-xs">
                            Detail
                        </a>
                        <a href="{{ route('gpx.download', $item) }}" class="rl27-btn rl27-btn-primary !min-h-[34px] !px-3 !text-xs">
                            Unduh
                        </a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>

    <div class="mt-8 gpx-pagination-wrap">
        {{ $items->links() }}
    </div>
@else
    <div class="rl27-surface-card p-10 text-center max-w-lg mx-auto">
        <h3 class="text-base font-bold text-rl-text" style="font-family: var(--rl27-display);">Belum Ada Rute yang Sesuai</h3>
        <p class="text-rl-secondary text-xs mt-1.5 leading-relaxed">
            Coba sesuaikan kata kunci pencarian, pilihan kota, atau filter jarak untuk menemukan rute lainnya.
        </p>
        <div class="mt-5">
            <button type="button" id="btn-reset-empty-filters" class="rl27-btn rl27-btn-outline !min-h-[38px] !text-xs">
                Reset Semua Filter
            </button>
        </div>
    </div>
@endif
