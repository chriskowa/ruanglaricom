@extends('layouts.pacerhub')
@php($withSidebar = true)

@section('title', 'Coach Dashboard')

@push('styles')
    <script>
        if (typeof tailwind !== 'undefined' && tailwind && tailwind.config) {
            tailwind.config.theme = tailwind.config.theme || {};
            tailwind.config.theme.extend = tailwind.config.theme.extend || {};
            tailwind.config.theme.extend.colors = {
                ...(tailwind.config.theme.extend.colors || {}),
                neon: {
                    DEFAULT: '#ccff00',
                    cyan: '#06b6d4',
                    purple: '#a855f7',
                    green: '#22c55e',
                    yellow: '#eab308',
                }
            };
        }
    </script>
@endpush

@section('content')
<div id="coach-dashboard-app" x-data="commandWorkspace()" class="max-w-5xl mx-auto pt-0 pb-12 px-4 md:px-6 font-sans space-y-10">

    <!-- 1. Greeting & Headline Numbers -->
    <header class="pt-4 pb-7 border-b border-slate-800 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-baseline justify-between gap-3">
            <h1 class="text-2xl sm:text-3xl font-bold text-white tracking-tight" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                {{ $greeting }}, Coach {{ \Illuminate\Support\Str::before(auth()->user()->name, ' ') }}
            </h1>
            <div class="flex items-center gap-3 text-xs">
                <a href="{{ route('coach.programs.create') }}" class="text-slate-300 hover:text-white transition font-medium">+ Buat Program</a>
                <span class="text-slate-700">&middot;</span>
                <a href="{{ route('coach.finance.index') }}" class="text-slate-300 hover:text-white transition font-medium">Keuangan</a>
            </div>
        </div>

        <div class="flex flex-wrap items-baseline gap-x-8 gap-y-2 text-sm sm:text-base text-slate-300 tabular-nums">
            <a href="#workspace-section" @click="activeTab = 'athletes'" class="hover:text-white transition">
                <strong class="font-mono text-white font-bold">{{ (int) ($coachMetrics['active_athletes'] ?? 0) }}</strong> atlet aktif
            </a>
            <a href="#prioritas-section" class="hover:text-white transition">
                <strong class="font-mono font-bold {{ ($attentionCount ?? 0) > 0 ? 'text-amber-300' : 'text-white' }}">{{ (int) ($attentionCount ?? 0) }}</strong> perlu perhatian
            </a>
            <a href="#review-section" class="hover:text-white transition">
                <strong class="font-mono text-white font-bold">{{ (int) ($coachMetrics['needs_review'] ?? 0) }}</strong> menunggu review
            </a>
        </div>
    </header>

    <!-- 2. PRIORITAS HARI INI -->
    <section id="prioritas-section" class="space-y-4">
        <h2 class="text-xs font-mono uppercase tracking-widest text-slate-400">Prioritas Hari Ini</h2>

        @if(empty($priorities ?? []))
            <p class="py-5 text-sm text-slate-400 border-t border-b border-slate-800">
                Semua terpantau. Tidak ada atlet yang memerlukan tindakan segera hari ini.
            </p>
        @else
            <ul class="divide-y divide-slate-800 border-t border-b border-slate-800">
                @foreach($priorities as $p)
                    <li class="py-3.5 flex flex-col sm:flex-row sm:items-center gap-1.5 sm:gap-4 hover:bg-slate-900/50 transition px-1 -mx-1 rounded">
                        <div class="flex items-center gap-3 sm:w-44 shrink-0">
                            <span class="w-4 text-center font-mono font-bold {{ $p['urgent'] ? 'text-amber-400' : 'text-slate-600' }}" aria-hidden="true">{{ $p['urgent'] ? '!' : '' }}</span>
                            <span class="text-sm font-semibold text-white truncate">{{ $p['athlete_name'] }}</span>
                        </div>
                        <span class="text-sm text-slate-300 flex-1 pl-7 sm:pl-0">{{ $p['reason'] }}</span>
                        <a href="{{ $p['url'] }}" class="pl-7 sm:pl-0 text-sm font-medium text-neon hover:underline shrink-0">
                            {{ $p['action_label'] }}
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <!-- 3. LATIHAN HARI INI -->
    <section class="space-y-4">
        <div class="flex items-baseline justify-between gap-4">
            <h2 class="text-xs font-mono uppercase tracking-widest text-slate-400">Latihan Hari Ini</h2>
            <span class="text-xs text-slate-400 tabular-nums font-mono">
                Compliance pekan ini: {{ $coachMetrics['due_to_date'] ? $coachMetrics['compliance_to_date_rate'].'%' : '-' }} ({{ $coachMetrics['done_to_date'] }}/{{ $coachMetrics['due_to_date'] }})
            </span>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 py-5 border-t border-b border-slate-800 text-sm tabular-nums">
            <div>
                <span class="font-mono font-bold text-xl text-white">{{ (int) ($todayWorkoutCounts['easy'] ?? 0) }}</span>
                <span class="ml-1.5 text-slate-300">Easy Run</span>
            </div>
            <div>
                <span class="font-mono font-bold text-xl text-white">{{ (int) ($todayWorkoutCounts['quality'] ?? 0) }}</span>
                <span class="ml-1.5 text-slate-300">Quality</span>
            </div>
            <div>
                <span class="font-mono font-bold text-xl text-white">{{ (int) ($todayWorkoutCounts['long'] ?? 0) }}</span>
                <span class="ml-1.5 text-slate-300">Long Run</span>
            </div>
            <div>
                <span class="font-mono font-bold text-xl text-white">{{ (int) ($todayWorkoutCounts['recovery'] ?? 0) }}</span>
                <span class="ml-1.5 text-slate-300">Recovery</span>
            </div>
        </div>
    </section>

    <!-- 4. REVIEW TERBARU -->
    <section id="review-section" class="space-y-4">
        <h2 class="text-xs font-mono uppercase tracking-widest text-slate-400">Review Terbaru</h2>

        @if(empty($recentReviews ?? []))
            <p class="py-5 text-sm text-slate-400 border-t border-b border-slate-800">
                Belum ada sesi latihan selesai dalam 7 hari terakhir.
            </p>
        @else
            <div class="overflow-x-auto border-t border-b border-slate-800">
                <table class="w-full text-left text-sm border-collapse">
                    <thead>
                        <tr class="text-xs text-slate-400 border-b border-slate-800 font-medium">
                            <th class="py-3 pr-4">Atlet</th>
                            <th class="py-3 px-4">Target</th>
                            <th class="py-3 px-4">Aktual</th>
                            <th class="py-3 px-4">RPE</th>
                            <th class="py-3 pl-4 text-right">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-800 tabular-nums">
                        @foreach($recentReviews as $rev)
                            <tr class="hover:bg-slate-900/50 transition">
                                <td class="py-3 pr-4">
                                    <a href="{{ $rev['url'] }}" class="font-semibold text-white hover:text-neon transition">
                                        {{ $rev['athlete_name'] }}
                                    </a>
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-300">
                                    {{ $rev['target_km'] !== null ? number_format($rev['target_km'], 1, ',', '.') . ' km' : '-' }}
                                </td>
                                <td class="py-3 px-4 font-mono text-white">
                                    {{ $rev['actual_km'] !== null ? number_format($rev['actual_km'], 1, ',', '.') . ' km' : '-' }}
                                </td>
                                <td class="py-3 px-4 font-mono text-slate-200">
                                    {{ $rev['rpe'] !== null ? $rev['rpe'] : '-' }}
                                </td>
                                <td class="py-3 pl-4 text-right">
                                    <a href="{{ $rev['url'] }}" class="text-xs font-semibold
                                        @if($rev['status_key'] === 'attention') text-amber-300
                                        @elseif($rev['status_key'] === 'review') text-neon
                                        @else text-lime-300 @endif hover:underline">
                                        {{ $rev['status_label'] }}
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <!-- 5. Clean Bottom Navigation Strip -->
    <nav class="flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-mono uppercase tracking-widest text-slate-300 pt-1">
        <a href="#kalender-lomba" class="hover:text-white transition">Kalender Lomba{{ !empty($upcomingRaces) ? ' (' . count($upcomingRaces) . ')' : '' }}</a>
        <span class="text-slate-700">&middot;</span>
        <a href="{{ route('coach.athletes.index') }}" class="hover:text-white transition">Progres Atlet</a>
        <span class="text-slate-700">&middot;</span>
        <a href="{{ route('chat.index') }}" class="hover:text-white transition">Pesan{{ ($coachMetrics['unread_chats'] ?? 0) > 0 ? ' (' . (int) $coachMetrics['unread_chats'] . ')' : '' }}</a>
        <span class="text-slate-700">&middot;</span>
        <a href="{{ route('coach.programs.index') }}" class="hover:text-white transition">Program</a>
    </nav>

    @if(!empty($upcomingRaces ?? []))
        <section id="kalender-lomba" class="space-y-3 pt-2 border-t border-slate-800">
            <h2 class="text-xs font-mono uppercase tracking-widest text-slate-400">Kalender Lomba Terdekat</h2>
            <ul class="divide-y divide-slate-800 border-b border-slate-800">
                @foreach($upcomingRaces as $race)
                    <li class="py-2.5 flex items-center justify-between gap-4 text-sm">
                        <div class="min-w-0">
                            <a href="{{ route('coach.athletes.show', $race['enrollment_id']) }}" class="font-medium text-white hover:text-neon transition">
                                {{ $race['runner_name'] }}
                            </a>
                            <span class="text-slate-400 text-xs ml-2">{{ $race['distance_target'] ? $race['distance_target'] . ' · ' : '' }}{{ $race['race_date_label'] }}</span>
                        </div>
                        <span class="font-mono font-semibold text-white text-xs tabular-nums shrink-0">H-{{ $race['days_left'] }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <!-- Athletes & Programs Workspace (Secondary Management Section) -->
    <div id="workspace-section" class="bg-slate-900 border border-slate-800 rounded-lg p-5 sm:p-6 space-y-6">

        <!-- Header & Tabs -->
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-slate-800 pb-4">
            <div>
                <h2 class="text-lg font-semibold text-white">Athletes & Programs</h2>
                <p class="text-xs text-slate-400 mt-0.5">Kelola atlet aktif dan katalog program latihan.</p>
            </div>
            
            <div class="flex items-center gap-1 bg-slate-950 p-1 rounded-md border border-slate-800">
                <button @click="activeTab = 'athletes'" :class="activeTab === 'athletes' ? 'bg-slate-800 text-white font-semibold' : 'text-slate-400 hover:text-white font-medium'" class="px-3.5 py-1.5 rounded-md text-xs transition">
                    Athletes ({{ count($mappedAthletes ?? []) }})
                </button>
                <button @click="activeTab = 'programs'" :class="activeTab === 'programs' ? 'bg-slate-800 text-white font-semibold' : 'text-slate-400 hover:text-white font-medium'" class="px-3.5 py-1.5 rounded-md text-xs transition">
                    Programs ({{ count($mappedPrograms ?? []) }})
                </button>
            </div>
        </div>

        <!-- Tab 1: Athletes Management -->
        <div x-show="activeTab === 'athletes'" class="space-y-4">
            <!-- Search & Filters -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div>
                    <input type="text" x-model="athleteSearch" placeholder="Cari atlet berdasarkan nama atau email..." class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-md text-xs text-white placeholder-slate-400 focus:border-slate-600 outline-none">
                </div>
                <div>
                    <select x-model="athleteProgramFilter" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-md text-xs text-white focus:border-slate-600 outline-none">
                        <option value="">Semua Program</option>
                        @foreach($myPrograms as $p)
                            <option value="{{ $p->id }}">{{ $p->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <select x-model="athleteRiskFilter" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-md text-xs text-white focus:border-slate-600 outline-none">
                        <option value="">Semua Status</option>
                        <option value="risk">Perlu Pemulihan (Risiko)</option>
                        <option value="pantau">Pantau Kelelahan / Beban</option>
                        <option value="needs_review">Perlu Evaluasi</option>
                        <option value="overload">Sesi Kualitas Berlebih (&ge;3/7h)</option>
                    </select>
                </div>
            </div>

            <!-- Athletes Table -->
            <div class="overflow-x-auto rounded-lg border border-slate-800">
                <table class="w-full text-left text-xs border-collapse">
                    <thead>
                        <tr class="bg-slate-950 text-slate-400 text-[10px] font-mono uppercase tracking-wider border-b border-slate-800">
                            <th class="py-3 px-4">Atlet / Kontak</th>
                            <th class="py-3 px-4">Program Latihan</th>
                            <th class="py-3 px-4">Pemulihan</th>
                            <th class="py-3 px-4">Progress Mingguan</th>
                            <th class="py-3 px-4">Target Volume</th>
                            <th class="py-3 px-4 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="text-slate-300 divide-y divide-slate-800/80 font-sans">
                        <template x-for="ath in filteredAthletes" :key="ath.id">
                            <tr class="hover:bg-slate-800/40 transition">
                                <!-- Avatar & Name -->
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-3">
                                        <div class="relative shrink-0">
                                            <template x-if="ath.runner_avatar">
                                                <img :src="ath.runner_avatar" alt="" class="w-8 h-8 rounded-full object-cover border border-slate-700">
                                            </template>
                                            <template x-if="!ath.runner_avatar">
                                                <div class="w-8 h-8 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center text-white font-bold text-xs" x-text="ath.runner_name.substring(0, 1).toUpperCase()"></div>
                                            </template>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="font-medium text-white text-xs flex items-center gap-1.5">
                                                <span class="truncate" x-text="ath.runner_name"></span>
                                                <template x-if="ath.is_risk">
                                                    <span class="px-1.5 py-0.5 bg-red-900 text-red-300 border border-red-800 rounded text-[10px] font-medium">Risk</span>
                                                </template>
                                            </div>
                                            <div class="text-[11px] text-slate-400 font-mono truncate" x-text="ath.runner_email"></div>
                                        </div>
                                    </div>
                                </td>
                                <!-- Program Info -->
                                <td class="py-3 px-4">
                                    <div>
                                        <div class="font-medium text-white text-xs" x-text="ath.program_title"></div>
                                        <div class="flex items-center gap-1.5 mt-0.5">
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-medium uppercase border" :class="{
                                                'bg-lime-950 text-lime-300 border-lime-800': ath.program_difficulty === 'beginner',
                                                'bg-sky-950 text-sky-300 border-sky-800': ath.program_difficulty === 'intermediate',
                                                'bg-slate-800 text-slate-200 border-slate-700': ath.program_difficulty === 'advanced',
                                            }" x-text="ath.program_difficulty"></span>
                                            <span class="text-slate-400 text-[11px]" x-text="'Mulai ' + ath.start_date_formatted"></span>
                                        </div>
                                    </div>
                                </td>
                                <!-- Recovery Status (Honest Source) -->
                                <td class="py-3 px-4">
                                    <div class="space-y-0.5">
                                        <span class="inline-flex px-1.5 py-0.5 rounded text-[10px] font-medium border" :class="{
                                            'bg-red-950 text-red-300 border-red-800': ath.recovery_status === 'perlu_pemulihan',
                                            'bg-amber-950 text-amber-300 border-amber-800': ath.recovery_status === 'pantau',
                                            'bg-lime-950 text-lime-300 border-lime-800': ath.recovery_status === 'normal',
                                            'bg-slate-800 text-slate-300 border-slate-700': ath.recovery_status === 'data_kosong',
                                        }" x-text="ath.recovery_label"></span>
                                        <div class="text-[11px] text-slate-400 max-w-[170px] truncate" :title="ath.recovery_source" x-text="ath.recovery_source"></div>
                                    </div>
                                </td>
                                <!-- Progress Bar -->
                                <td class="py-3 px-4">
                                    <div class="w-32">
                                        <div class="flex justify-between text-[11px] font-mono mb-1 text-slate-400">
                                            <span x-text="ath.current_week ? 'Pekan ' + ath.current_week : 'Belum mulai'"></span>
                                            <span class="font-bold text-white" x-text="ath.progress_pct + '%'"></span>
                                        </div>
                                        <div class="w-full h-1.5 bg-slate-800 rounded-sm overflow-hidden">
                                            <div class="h-full bg-neon transition-all" :style="'width: ' + ath.progress_pct + '%'"></div>
                                        </div>
                                    </div>
                                </td>
                                <!-- Weekly KM Target -->
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-xs font-mono font-medium text-white" x-text="ath.weekly_km_target ? (ath.weekly_km_target + ' km') : '-'"></span>
                                        <button @click="openTargetModal(ath)" class="text-slate-400 hover:text-white transition text-xs" title="Ubah Target">
                                            [Ubah]
                                        </button>
                                    </div>
                                </td>
                                <!-- Actions -->
                                <td class="py-3 px-4 text-right">
                                    <div class="inline-flex gap-1.5">
                                        <button @click="triggerChat(ath.runner_id, ath.runner_name, ath.runner_avatar)" class="px-2.5 py-1 bg-slate-800 border border-slate-700 hover:bg-slate-700 rounded-md text-xs text-slate-200 hover:text-white font-medium transition">
                                            Chat
                                            <template x-if="ath.unread_count > 0">
                                                <span class="ml-1 px-1 rounded bg-red-800 text-red-200 text-[9px]" x-text="ath.unread_count"></span>
                                            </template>
                                        </button>
                                        <a :href="'/coach/athletes/' + ath.id" class="px-2.5 py-1 bg-neon text-dark hover:brightness-110 rounded-md text-xs font-bold transition">
                                            Review
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        </template>
                        <!-- Empty State -->
                        <tr x-show="filteredAthletes.length === 0">
                            <td colspan="6" class="py-8 text-center text-slate-400">
                                Tidak ada atlet yang cocok dengan filter.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tab 2: Programs Management -->
        <div x-show="activeTab === 'programs'" class="space-y-4">
            <!-- Program Search & Actions -->
            <div class="flex flex-col sm:flex-row justify-between items-stretch sm:items-center gap-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 flex-1">
                    <div>
                        <input type="text" x-model="programSearch" placeholder="Cari nama program..." class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-md text-xs text-white placeholder-slate-400 focus:border-slate-600 outline-none">
                    </div>
                    <div>
                        <select x-model="programDifficultyFilter" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 rounded-md text-xs text-white focus:border-slate-600 outline-none">
                            <option value="">Semua Tingkat</option>
                            <option value="beginner">Beginner</option>
                            <option value="intermediate">Intermediate</option>
                            <option value="advanced">Advanced</option>
                        </select>
                    </div>
                </div>
                
                <div class="flex items-center gap-2">
                    <button @click="openImportModal = true" class="px-3.5 py-2 rounded-md bg-slate-800 border border-slate-700 text-slate-200 hover:bg-slate-700 hover:text-white font-medium text-xs transition">
                        Import JSON
                    </button>
                    <a href="{{ route('coach.programs.create') }}" class="px-3.5 py-2 rounded-md bg-neon text-dark font-bold text-xs hover:brightness-110 transition">
                        + Buat Program
                    </a>
                </div>
            </div>

            <!-- Programs Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <template x-for="prog in filteredPrograms" :key="prog.id">
                    <div class="bg-slate-950 border border-slate-800 rounded-lg p-4 flex flex-col justify-between space-y-4">
                        <div>
                            <!-- Top Bar -->
                            <div class="flex justify-between items-center mb-2">
                                <span class="px-2 py-0.5 rounded text-[10px] font-medium uppercase border" :class="{
                                    'bg-lime-950 text-lime-300 border-lime-800': prog.difficulty === 'beginner',
                                    'bg-sky-950 text-sky-300 border-sky-800': prog.difficulty === 'intermediate',
                                    'bg-slate-800 text-slate-200 border-slate-700': prog.difficulty === 'advanced',
                                }" x-text="prog.difficulty"></span>
                                
                                <span class="px-2 py-0.5 rounded text-[10px] font-medium border" :class="prog.is_published ? 'bg-lime-950 text-lime-300 border-lime-800' : 'bg-slate-800 text-slate-400 border-slate-700'" x-text="prog.is_published ? 'Published' : 'Draft'"></span>
                            </div>

                            <!-- Title & Details -->
                            <h3 class="text-sm font-semibold text-white truncate" x-text="prog.title"></h3>
                            <div class="mt-1 flex flex-wrap gap-x-2 text-xs text-slate-400">
                                <span x-text="'Target: ' + prog.distance_target.toUpperCase()"></span>
                                <span>·</span>
                                <span x-text="prog.duration_weeks + ' Minggu'"></span>
                                <span>·</span>
                                <span class="font-medium text-slate-300" x-text="prog.price > 0 ? formatIDR(prog.price) : 'Gratis'"></span>
                            </div>

                            <div class="mt-3 p-2.5 rounded-md bg-slate-900 border border-slate-800 flex items-center justify-between text-xs">
                                <span class="text-slate-400">Peserta Aktif:</span>
                                <span class="font-medium text-white" x-text="prog.enrollments_count + ' Atlet'"></span>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="pt-3 border-t border-slate-800 flex items-center justify-between gap-2">
                            <button @click="togglePublish(prog)" class="px-2.5 py-1.5 rounded-md text-xs font-medium border transition" :class="prog.is_published ? 'bg-slate-900 border-slate-700 text-slate-300 hover:text-white' : 'bg-lime-950 border-lime-800 text-lime-300 hover:bg-lime-900'">
                                <span x-text="prog.is_published ? 'Unpublish' : 'Publish'"></span>
                            </button>
                            <div class="flex items-center gap-1.5">
                                <a :href="'/coach/programs/' + prog.id + '/export-json'" class="px-2 py-1.5 bg-slate-900 border border-slate-700 text-slate-300 hover:text-white rounded-md text-xs font-medium transition" title="Export JSON">
                                    JSON
                                </a>
                                <a :href="'/coach/programs/' + prog.id + '/edit'" class="px-2.5 py-1.5 bg-slate-800 border border-slate-700 text-slate-200 hover:text-white font-medium text-xs rounded-md transition">
                                    Edit
                                </a>
                                <a :href="'/coach/programs/' + prog.id" class="px-2.5 py-1.5 bg-slate-800 border border-slate-700 text-cyan-400 hover:text-cyan-300 font-medium text-xs rounded-md transition">
                                    Lihat
                                </a>
                            </div>
                        </div>
                    </div>
                </template>
                <!-- Empty State -->
                <div x-show="filteredPrograms.length === 0" class="col-span-full py-8 text-center border border-dashed border-slate-800 rounded-lg">
                    <p class="text-xs text-slate-400">Belum ada program latihan yang dibuat.</p>
                </div>
            </div>
        </div>

    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Wallet Card -->
        <div class="bg-slate-900 border border-slate-800 rounded-lg p-5 flex flex-col justify-between">
            <div>
                <span class="text-xs text-slate-400">Wallet Balance</span>
                <h3 class="text-xl font-bold text-white font-mono mt-1">Rp {{ number_format($walletBalance, 0, ',', '.') }}</h3>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-800 text-xs text-slate-400 flex items-center justify-between">
                <span>Available to withdraw</span>
                <a href="{{ route('coach.withdrawals.index') }}" class="text-neon hover:underline font-medium text-xs">Withdraw &rarr;</a>
            </div>
        </div>

        <!-- Total Revenue -->
        <div class="bg-slate-900 border border-slate-800 rounded-lg p-5 flex flex-col justify-between">
            <div>
                <span class="text-xs text-slate-400">Lifetime Revenue</span>
                <h3 class="text-xl font-bold text-white font-mono mt-1">Rp {{ number_format($totalEarnings, 0, ',', '.') }}</h3>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-800 text-xs text-slate-400">
                Total earnings from coaching
            </div>
        </div>

        <!-- My Programs -->
        <div class="bg-slate-900 border border-slate-800 rounded-lg p-5 flex flex-col justify-between">
            <div>
                <span class="text-xs text-slate-400">Created Programs</span>
                <h3 class="text-xl font-bold text-white font-mono mt-1">{{ auth()->user()->programs()->count() }}</h3>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-800 text-xs text-slate-400">
                Programs in marketplace
            </div>
        </div>

        <!-- Total Students -->
        <div class="bg-slate-900 border border-slate-800 rounded-lg p-5 flex flex-col justify-between">
            <div>
                <span class="text-xs text-slate-400">Total Students</span>
                <h3 class="text-xl font-bold text-white font-mono mt-1">{{ \App\Models\ProgramEnrollment::whereHas('program', function($q) { $q->where('coach_id', auth()->id()); })->count() }}</h3>
            </div>
            <div class="mt-3 pt-3 border-t border-slate-800 text-xs text-slate-400">
                Active & completed runners
            </div>
        </div>
    </div>

    <!-- Adjust Weekly Target Modal -->
    <div x-show="targetModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4" x-cloak>
        <div class="absolute inset-0 bg-black/70" @click="targetModalOpen = false"></div>
        <div class="relative bg-slate-900 border border-slate-800 w-full max-w-md rounded-lg p-6 shadow-2xl transition-all" x-show="targetModalOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
            <h3 class="text-base font-bold text-white mb-1">Sesuaikan Target Mingguan</h3>
            <p class="text-xs text-slate-400 mb-4">Ubah volume target mingguan (kilometer) untuk <span class="font-semibold text-white" x-text="targetAthlete?.runner_name"></span>.</p>
            
            <form @submit.prevent="submitWeeklyTarget" class="space-y-4">
                <div>
                    <label class="block text-xs font-mono text-slate-300 mb-1 font-medium">Target Volume (KM)</label>
                    <div class="relative">
                        <input type="number" step="0.1" min="0" max="999.9" x-model="targetValue" class="w-full px-3 py-2 bg-slate-950 border border-slate-800 text-white rounded-md focus:border-slate-600 outline-none font-mono text-sm" placeholder="0.0">
                        <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 font-mono text-xs">KM</span>
                    </div>
                </div>
                
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="targetModalOpen = false" class="flex-1 py-2 border border-slate-700 rounded-md text-slate-300 hover:bg-slate-800 transition font-medium text-xs">Batal</button>
                    <button type="submit" class="flex-1 py-2 bg-neon text-dark rounded-md font-bold text-xs hover:brightness-110 transition flex items-center justify-center gap-1.5">
                        <template x-if="savingTarget">
                            <span class="animate-spin inline-block w-3 h-3 border-2 border-dark border-t-transparent rounded-full mr-1"></span>
                        </template>
                        Simpan Target
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Import JSON Modal -->
    <div x-show="openImportModal" class="fixed inset-0 z-50 flex items-center justify-center p-4" x-cloak>
        <div class="absolute inset-0 bg-black/70" @click="openImportModal = false"></div>
        <div class="relative bg-slate-900 border border-slate-800 w-full max-w-md rounded-lg p-6 shadow-2xl transition-all" x-show="openImportModal" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100">
            <h3 class="text-base font-bold text-white mb-1">Import Program JSON</h3>
            <p class="text-xs text-slate-400 mb-4">Upload file training plan JSON yang valid untuk menambahkan katalog program baru.</p>
            
            <form @submit.prevent="submitJsonImport" enctype="multipart/form-data" class="space-y-4">
                <div>
                    <label class="block text-xs font-mono text-slate-300 mb-1 font-medium">Pilih File JSON</label>
                    <div class="relative border border-dashed border-slate-700 hover:border-slate-500 rounded-md p-6 text-center cursor-pointer transition">
                        <input type="file" accept=".json" @change="handleImportFile" class="absolute inset-0 opacity-0 cursor-pointer">
                        <p class="text-xs font-medium text-slate-300" x-text="importFileName || 'Klik atau drag file JSON ke sini'"></p>
                        <p class="text-[11px] text-slate-400 mt-1 font-mono">Maksimal 2MB (.json)</p>
                    </div>
                </div>
                
                <div class="flex gap-2 pt-2">
                    <button type="button" @click="openImportModal = false" class="flex-1 py-2 border border-slate-700 rounded-md text-slate-300 hover:bg-slate-800 transition font-medium text-xs">Batal</button>
                    <button type="submit" class="flex-1 py-2 bg-neon text-dark rounded-md font-bold text-xs hover:brightness-110 transition flex items-center justify-center gap-1.5" :disabled="!importFile">
                        <template x-if="importing">
                            <span class="animate-spin inline-block w-3 h-3 border-2 border-dark border-t-transparent rounded-full mr-1"></span>
                        </template>
                        Import Program
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('commandWorkspace', () => ({
            activeTab: 'athletes',
            
            // Athletes Data
            athletes: @json($mappedAthletes),

            // Programs Data
            programs: @json($mappedPrograms),

            // Search & Filters state
            athleteSearch: '',
            athleteProgramFilter: '',
            athleteRiskFilter: '',
            
            programSearch: '',
            programDifficultyFilter: '',

            // Calendar Embed Tab State
            selectedCalendarAthleteId: '',
            iframeLoaded: false,

            init() {
                if (this.athletes && this.athletes.length > 0) {
                    this.selectedCalendarAthleteId = this.athletes[0].id;
                }
            },

            // Weekly Target Modal State
            targetModalOpen: false,
            targetAthlete: null,
            targetValue: '',
            savingTarget: false,

            // Import JSON State
            openImportModal: false,
            importFile: null,
            importFileName: '',
            importing: false,

            get filteredAthletes() {
                return this.athletes.filter(ath => {
                    const matchesSearch = ath.runner_name.toLowerCase().includes(this.athleteSearch.toLowerCase()) || 
                                          ath.runner_email.toLowerCase().includes(this.athleteSearch.toLowerCase());
                    const matchesProgram = !this.athleteProgramFilter || String(ath.program_id) === String(this.athleteProgramFilter);
                    let matchesRisk = true;
                    if (this.athleteRiskFilter === 'risk') {
                        matchesRisk = ath.is_risk;
                    } else if (this.athleteRiskFilter === 'pantau') {
                        matchesRisk = ath.recovery_status === 'pantau';
                    } else if (this.athleteRiskFilter === 'needs_review') {
                        matchesRisk = ath.needs_review;
                    } else if (this.athleteRiskFilter === 'overload') {
                        matchesRisk = ath.quality_overload;
                    }
                    return matchesSearch && matchesProgram && matchesRisk;
                });
            },

            get filteredPrograms() {
                return this.programs.filter(prog => {
                    const matchesSearch = prog.title.toLowerCase().includes(this.programSearch.toLowerCase());
                    const matchesDifficulty = !this.programDifficultyFilter || prog.difficulty === this.programDifficultyFilter;
                    return matchesSearch && matchesDifficulty;
                });
            },

            formatIDR(value) {
                return 'Rp ' + new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0 }).format(value);
            },

            triggerChat(runnerId, name, avatar) {
                if (window.openChat) {
                    window.openChat(runnerId, name, avatar);
                } else {
                    window.location.href = `/chat/${runnerId}`;
                }
            },

            togglePublish(prog) {
                const url = prog.is_published ? prog.unpublish_url : prog.publish_url;
                
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    }
                })
                .then(res => {
                    prog.is_published = !prog.is_published;
                    this.showToast(prog.is_published ? 'Program berhasil dipublikasikan.' : 'Program diubah ke draft.');
                })
                .catch(err => {
                    console.error(err);
                    alert('Gagal mengubah status program.');
                });
            },

            openTargetModal(athlete) {
                this.targetAthlete = athlete;
                this.targetValue = athlete.weekly_km_target || '';
                this.targetModalOpen = true;
            },

            submitWeeklyTarget() {
                if (!this.targetAthlete) return;
                this.savingTarget = true;
                
                const url = `/coach/athletes/${this.targetAthlete.id}/update-weekly-target`;
                
                fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        weekly_km_target: this.targetValue
                    })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        this.targetAthlete.weekly_km_target = data.weekly_km_target;
                        const index = this.athletes.findIndex(a => a.id === this.targetAthlete.id);
                        if (index !== -1) {
                            this.athletes[index].weekly_km_target = data.weekly_km_target;
                        }
                        this.targetModalOpen = false;
                        this.showToast('Target mingguan berhasil diperbarui.');
                    } else {
                        alert(data.message || 'Gagal menyimpan target.');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Gagal menyimpan target mingguan.');
                })
                .finally(() => {
                    this.savingTarget = false;
                });
            },

            handleImportFile(e) {
                const files = e.target.files;
                if (files.length > 0) {
                    this.importFile = files[0];
                    this.importFileName = this.importFile.name;
                }
            },

            submitJsonImport() {
                if (!this.importFile) return;
                this.importing = true;
                
                const formData = new FormData();
                formData.append('json_file', this.importFile);
                
                fetch('{{ route("coach.programs.import-and-save") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        this.openImportModal = false;
                        this.importFile = null;
                        this.importFileName = '';
                        this.showToast('Program berhasil diimpor sebagai draft.');
                        
                        this.programs.unshift({
                            id: data.program.id,
                            title: data.program.title,
                            difficulty: data.program.difficulty,
                            distance_target: data.program.distance_target,
                            price: parseFloat(data.program.price),
                            duration_weeks: data.program.duration_weeks,
                            is_published: data.program.is_published,
                            enrollments_count: 0,
                            publish_url: `/coach/programs/${data.program.id}/publish`,
                            unpublish_url: `/coach/programs/${data.program.id}/unpublish`,
                        });
                    } else {
                        alert(data.message || 'Gagal mengimpor program.');
                    }
                })
                .catch(err => {
                    console.error(err);
                    alert('Import gagal. Pastikan format JSON sesuai template.');
                })
                .finally(() => {
                    this.importing = false;
                });
            },

            showToast(message) {
                let toast = document.getElementById('ph-custom-toast');
                if (!toast) {
                    toast = document.createElement('div');
                    toast.id = 'ph-custom-toast';
                    toast.className = 'fixed bottom-5 left-6 z-[100] px-4 py-2.5 bg-slate-900 border border-slate-700 text-white text-xs font-semibold rounded-md shadow-xl flex items-center gap-2 transition-all duration-200 transform translate-y-6 opacity-0';
                    document.body.appendChild(toast);
                }
                toast.textContent = message;
                
                setTimeout(() => {
                    toast.classList.remove('translate-y-6', 'opacity-0');
                }, 50);

                setTimeout(() => {
                    toast.classList.add('translate-y-6', 'opacity-0');
                }, 3000);
            }
        }));
    });
</script>
@endpush
