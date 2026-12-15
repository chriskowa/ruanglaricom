@if($coaches->count() > 0)
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @foreach($coaches as $coach)
            @php
                $programDistances = $coach->programs->pluck('distance_target')->filter()->unique()->map(function($dt) {
                    $dt = strtolower($dt);
                    if (in_array($dt, ['21k', 'hm', 'half_marathon'])) return 'Half Marathon';
                    if (in_array($dt, ['42k', 'fm', 'marathon'])) return 'Marathon Prep';
                    if ($dt === '5k') return '5K / Fun Run';
                    if ($dt === '10k') return '10K Endurance';
                    return ucfirst($dt);
                });

                $specialties = $programDistances->take(3)->values();
                if ($specialties->isEmpty()) {
                    $specialties = collect(['Running Technique', 'Beginner Running', 'Endurance']);
                }

                $yearsExp = max(2, (int) now()->diffInYears($coach->created_at ?? now()->subYears(2)) + 2);
                $availability = $coach->city_id ? 'Offline & Online' : 'Online Coaching';
                $isVerified = !empty($coach->bank_verified_at) || !empty($coach->email_verified_at) || ($coach->membership_status === 'active');

                $programList = $coach->programs->map(function($p) {
                    return [
                        'title' => $p->title,
                        'slug' => $p->slug,
                        'url' => route('programs.show', $p->slug),
                        'distance' => strtoupper($p->distance_target ?: 'General'),
                        'price' => $p->price > 0 ? 'Rp ' . number_format($p->price, 0, ',', '.') : 'Gratis',
                    ];
                });
            @endphp

            <article class="coach-card rl27-surface-card rl27-surface-card--hover p-5 sm:p-6 flex flex-col justify-between group"
                     data-coach-id="{{ $coach->id }}"
                     data-coach-name="{{ e($coach->name) }}"
                     data-coach-city="{{ e($coach->city->name ?? 'Indonesia') }}"
                     data-coach-experience="{{ $yearsExp }} tahun"
                     data-coach-availability="{{ $availability }}"
                     data-coach-bio="{{ e($coach->bio ?? 'Pelatih lari terstruktur berfokus pada efisiensi gerak, manajemen pace, dan pencegahan cedera.') }}"
                     data-coach-avatar="{{ $coach->avatar_url }}"
                     data-coach-verified="{{ $isVerified ? '1' : '0' }}"
                     data-coach-profile-url="{{ route('runner.profile.show', $coach->username ?: $coach->id) }}"
                     data-coach-programs="{{ e(json_encode($programList)) }}">

                <div>
                    {{-- Header: Avatar, Name, Verified, Location, Bookmark --}}
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div class="flex items-start gap-3.5 min-w-0">
                            <div class="relative shrink-0">
                                <img src="{{ $coach->avatar_url }}"
                                     alt="{{ $coach->name }}"
                                     onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name={{ urlencode($coach->name) }}&background=101713&color=d5ff58&bold=true&size=256';"
                                     class="w-14 h-14 sm:w-16 sm:h-16 rounded-full object-cover border border-[var(--rl27-line-strong)]"
                                     style="background: var(--rl27-card-2);"
                                     loading="lazy">
                                @if($isVerified)
                                    <span class="rl27-badge-verified absolute -bottom-1 -right-1 w-5 h-5 rounded-full flex items-center justify-center" title="Profil Terverifikasi">
                                        <svg class="w-3 h-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                        </svg>
                                    </span>
                                @endif
                            </div>

                            <div class="min-w-0">
                                <h3 class="text-base font-bold truncate" style="font-family: var(--rl27-display); color: var(--rl27-text); letter-spacing: -0.02em;">
                                    <a href="{{ route('runner.profile.show', $coach->username ?: $coach->id) }}" class="hover:underline">
                                        {{ $coach->name }}
                                    </a>
                                </h3>

                                <p class="rl27-mono text-[10px] font-bold mt-0.5" style="color: var(--rl27-accent-text);">
                                    Running Coach
                                </p>

                                <p class="text-xs mt-1 truncate" style="color: var(--rl27-muted);">
                                    <span>{{ $coach->city->name ?? 'Indonesia' }}</span>
                                    @if($coach->city && $coach->city->province)
                                        <span class="hidden sm:inline">, {{ $coach->city->province->name }}</span>
                                    @endif
                                </p>
                            </div>
                        </div>

                        {{-- Bookmark Action --}}
                        <button type="button"
                                onclick="toggleBookmark({{ $coach->id }}, this)"
                                aria-label="Simpan Coach"
                                class="bookmark-btn p-1.5 rounded-md border border-transparent hover:border-[var(--rl27-line)] transition-colors shrink-0 cursor-pointer"
                                style="color: var(--rl27-muted);"
                                data-coach-id="{{ $coach->id }}">
                            <svg class="w-5 h-5 bookmark-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z" />
                            </svg>
                        </button>
                    </div>

                    {{-- Telemetry Strip (Experience & Availability) --}}
                    <div class="rl27-surface-sub py-2.5 px-3 flex items-center justify-between text-xs mb-3.5">
                        <div class="flex items-center gap-1.5" style="color: var(--rl27-secondary);">
                            <span class="font-mono font-bold" style="color: var(--rl27-text);">{{ $yearsExp }}</span>
                            <span>th pengalaman</span>
                        </div>
                        <span class="rl27-tag-status {{ $coach->city_id ? 'rl27-tag-status--accent' : '' }}">
                            {{ $availability }}
                        </span>
                    </div>

                    {{-- Specializations --}}
                    <div class="mb-3.5">
                        <span class="block rl27-mono text-[10px] mb-1.5" style="color: var(--rl27-muted);">Spesialisasi</span>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($specialties as $tag)
                                <span class="rl27-tool-row-tag">{{ $tag }}</span>
                            @endforeach
                        </div>
                    </div>

                    {{-- Bio Snippet --}}
                    @if(!empty($coach->bio))
                        <p class="text-xs line-clamp-2 leading-relaxed mb-3" style="color: var(--rl27-secondary);">
                            {{ Str::limit($coach->bio, 110) }}
                        </p>
                    @endif

                    {{-- Interactive Program Accordion --}}
                    @if($coach->programs->count() > 0)
                        <div class="mt-2 mb-3 pt-2.5 border-t border-[var(--rl27-line)]">
                            <button type="button"
                                    onclick="toggleCardPrograms({{ $coach->id }})"
                                    class="w-full flex items-center justify-between text-xs font-bold py-1 cursor-pointer bg-transparent border-0"
                                    style="color: var(--rl27-text);">
                                <span class="flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 rounded-full" style="background: var(--rl27-accent-text);"></span>
                                    <span>{{ $coach->programs->count() }} Program Latihan</span>
                                </span>
                                <svg id="program-chevron-{{ $coach->id }}" class="w-4 h-4 transform transition-transform duration-200" style="color: var(--rl27-muted);" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>

                            <div id="card-programs-{{ $coach->id }}" class="hidden mt-2 space-y-1.5 rl27-surface-sub p-2.5">
                                @foreach($coach->programs->take(3) as $program)
                                    <a href="{{ route('programs.show', $program->slug) }}"
                                       class="flex items-center justify-between text-xs p-2 rounded border border-[var(--rl27-line)] hover:border-[var(--rl27-accent-text)] transition-colors"
                                       style="background: var(--rl27-card); color: var(--rl27-text);">
                                        <span class="font-semibold truncate pr-2">{{ $program->title }}</span>
                                        <span class="font-mono text-[10px] shrink-0 font-bold" style="color: var(--rl27-accent-text);">{{ strtoupper($program->distance_target ?: 'Lari') }}</span>
                                    </a>
                                @endforeach
                                @if($coach->programs->count() > 3)
                                    <a href="{{ route('runner.profile.show', $coach->username ?: $coach->id) }}" class="block text-center text-[11px] font-bold hover:underline pt-1" style="color: var(--rl27-accent-text);">
                                        +{{ $coach->programs->count() - 3 }} program lainnya
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Footer CTAs --}}
                <div class="pt-3.5 mt-auto border-t border-[var(--rl27-line)] flex items-center gap-2">
                    <button type="button"
                            onclick="openCoachPreview({{ $coach->id }})"
                            class="rl27-btn rl27-btn-outline flex-1"
                            style="min-height: 38px; padding: 0 12px; font-size: 12px;">
                        Pratinjau
                    </button>
                    <a href="{{ route('runner.profile.show', $coach->username ?: $coach->id) }}"
                       class="rl27-btn rl27-btn-primary flex-1"
                       style="min-height: 38px; padding: 0 12px; font-size: 12px;">
                        Lihat Profil
                    </a>
                </div>
            </article>
        @endforeach
    </div>

    <div class="mt-10 pagination-container flex justify-center">
        {{ $coaches->links('pagination::tailwind') }}
    </div>
@else
    <div class="rl27-tool-card text-center max-w-xl mx-auto py-12">
        <h3 class="text-lg font-bold mb-2" style="font-family: var(--rl27-display); color: var(--rl27-text);">
            Tidak Ada Coach yang Sesuai
        </h3>
        <p class="text-sm mb-6 leading-relaxed" style="color: var(--rl27-secondary);">
            Belum ada pelatih lari yang cocok dengan kombinasi filter atau kata kunci saat ini. Coba sesuaikan kota atau reset filter pencarian.
        </p>
        <button type="button" onclick="resetFilters()" class="rl27-btn rl27-btn-primary">
            Reset Filter
        </button>
    </div>
@endif
