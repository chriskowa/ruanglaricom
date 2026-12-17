<div id="runner-calendar-app" v-cloak>
    <!-- Notification Toast -->
    <transition name="fade">
        <div v-if="notification" class="fixed top-20 right-4 z-[5000] max-w-sm w-full">
            <div :class="notification.type === 'error' ? 'bg-red-600 border-red-500 text-white' : 'bg-rl-surface border-rl-border text-rl-text'" 
                 class="p-3.5 rounded-md border shadow-lg flex items-start gap-3">
                <i :class="notification.type === 'error' ? 'fa-solid fa-triangle-exclamation text-white' : 'fa-solid fa-circle-check text-rl-accent'" class="text-sm mt-0.5"></i>
                <div class="flex-1 text-sm font-semibold">@{{ notification.message }}</div>
                <button @click="notification = null" class="opacity-70 hover:opacity-100 text-xs" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
            </div>
        </div>
    </transition>

    <div class="min-h-screen pt-0 pb-28 md:pb-10 px-4 md:px-8 font-sans bg-rl-bg text-rl-text">
    <div class="max-w-7xl mx-auto pt-4">
        <div class="flex flex-col md:flex-row justify-between items-end gap-4 mb-6">
            <div>
                <h1 class="text-2xl md:text-3xl font-extrabold text-rl-text tracking-tight leading-none font-display">
                    Training <span class="text-rl-accent">Runner Calendar</span>
                </h1>
                <p class="text-xs text-rl-muted mt-2 font-medium">Jadwal program latihan lari, race, dan pantau progres mingguan Anda</p>
            </div>
            <div class="relative z-[10] isolate pointer-events-auto w-full md:w-auto">
                <div class="grid grid-cols-3 gap-2 md:hidden">
                    <button type="button" @click="openMobileAddSheet" class="w-full px-2.5 py-1.5 rounded-[4px] bg-neon text-dark text-[11px] font-bold shadow shadow-neon/10 active:scale-[0.97] transition flex items-center justify-center gap-1">
                        <span class="text-xs">＋</span>
                        <span>Add</span>
                    </button>
                    <button type="button" @click="syncStrava" :disabled="isSyncingStrava" class="w-full px-2.5 py-1.5 rounded-[4px] bg-[#FC4C02] text-white text-[11px] font-bold shadow shadow-orange-600/10 active:scale-[0.97] transition flex items-center justify-center gap-1 disabled:opacity-70 disabled:cursor-not-allowed">
                        <span v-if="isSyncingStrava" class="animate-spin text-[10px]">⟳</span>
                        <span>Sync</span>
                    </button>
                    <button type="button" @click="showHeaderActions = true" class="w-full px-2.5 py-1.5 rounded-[4px] bg-slate-800/80 border border-slate-700/60 text-slate-300 text-[11px] font-bold active:scale-[0.97] transition flex items-center justify-center gap-1 shadow-sm">
                        <span class="text-xs">⋯</span>
                        <span>More</span>
                    </button>
                </div>

                <div class="hidden md:flex gap-2 flex-wrap justify-end" data-debug="runner-calendar-header-actions">
                    <a href="/buat-program-lari" class="relative z-[5001] no-underline inline-flex items-center px-2.5 py-1.5 rounded-[4px] bg-slate-800 border border-slate-700 text-slate-200 hover:bg-slate-700 transition text-[11px] font-semibold shadow-sm">Generate VDOT</a>
                    <button type="button" @click="openStravaAnalysisModal" class="relative z-[5001] cursor-pointer px-2.5 py-1.5 rounded-[4px] bg-slate-800 border border-slate-700 text-slate-200 hover:bg-slate-700 transition text-[11px] font-semibold shadow-sm flex items-center gap-1.5"><i class="fa-solid fa-bolt text-amber-400"></i> Analisis My Training</button>
                    <button type="button" @click="syncStrava" :disabled="isSyncingStrava" class="relative z-[5001] cursor-pointer px-2.5 py-1.5 rounded-[4px] bg-orange-600 text-white hover:bg-orange-500 transition text-[11px] font-semibold shadow flex items-center gap-1.5 disabled:opacity-70 disabled:cursor-not-allowed">
                        <span v-if="isSyncingStrava" class="animate-spin text-[10px]">⟳</span>
                        Sync Strava
                    </button>
                    @if($isEnrolled40Days)
                    <a href="{{ route('challenge.create') }}" class="relative z-[5001] px-2.5 py-1.5 rounded-[4px] bg-orange-600 text-white font-semibold hover:bg-orange-500 transition text-[11px] shadow">Lapor Aktivitas</a>
                    @endif
                    <a href="{{ route('programs.index') }}" class="relative z-[5001] px-2.5 py-1.5 rounded-[4px] bg-slate-800 border border-slate-700 text-slate-200 hover:bg-slate-700 transition text-[11px] font-semibold shadow-sm">Browse Programs</a>
                    <button type="button" @click="() => { console.log('[RunnerCalendar] Click: Add Custom Workout'); openFormForToday(); }" class="relative z-[5001] cursor-pointer px-2.5 py-1.5 rounded-[4px] bg-neon text-dark font-semibold hover:opacity-90 transition shadow shadow-neon/10 text-[11px]">Add Custom Workout</button>
                    <button type="button" @click="() => { console.log('[RunnerCalendar] Click: Add Race'); openRaceForm(); }" class="relative z-[5001] cursor-pointer px-2.5 py-1.5 rounded-[4px] bg-orange-600 text-white font-semibold hover:bg-orange-500 transition shadow text-[11px]">Add Race</button>
                </div>
            </div>
        </div>

        <div v-if="showMobileAddSheet" class="fixed inset-0 z-[1200] md:hidden">
            <div class="fixed inset-0 bg-black/75" @click="showMobileAddSheet = false"></div>
            <div class="fixed bottom-0 left-0 right-0 rounded-t-lg bg-rl-surface border-t border-rl-border p-4">
                <div class="flex items-center justify-between mb-3">
                    <div class="text-[11px] font-mono text-rl-muted uppercase tracking-widest">Add Activity</div>
                    <button type="button" class="w-7 h-7 rounded bg-rl-surface-2 border border-rl-border text-rl-muted hover:text-rl-text text-xs flex items-center justify-center transition" @click="showMobileAddSheet = false" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="grid grid-cols-1 gap-2">
                    <button type="button" class="w-full px-3 py-2.5 rounded bg-rl-accent text-rl-accent-fg font-bold text-xs flex items-center justify-between" @click="showMobileAddSheet = false; openFormForToday();">
                        <span>Add Custom Workout</span>
                        <span class="opacity-80">›</span>
                    </button>
                    <button type="button" class="w-full px-3 py-2.5 rounded bg-orange-600 text-white font-bold text-xs flex items-center justify-between" @click="showMobileAddSheet = false; openRaceForm();">
                        <span><i class="fa-solid fa-trophy mr-1.5"></i> Add Race Event</span>
                        <span class="opacity-85">›</span>
                    </button>
                </div>
            </div>
        </div>

        <div v-if="showHeaderActions" class="fixed inset-0 z-[1200] md:hidden">
            <div class="fixed inset-0 bg-black/75" @click="showHeaderActions = false"></div>
            <div class="fixed bottom-0 left-0 right-0 rounded-t-lg bg-rl-surface border-t border-rl-border p-4">
                <div class="flex items-center justify-between mb-3">
                    <div class="text-[11px] font-mono text-rl-muted uppercase tracking-widest">More Actions</div>
                    <button type="button" class="w-7 h-7 rounded bg-rl-surface-2 border border-rl-border text-rl-muted hover:text-rl-text text-xs flex items-center justify-center transition" @click="showHeaderActions = false" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="grid grid-cols-1 gap-2">
                    <a href="/buat-program-lari" class="w-full no-underline px-3 py-2.5 rounded bg-rl-surface-2 border border-rl-border text-rl-text font-bold text-xs flex items-center justify-between">
                        <span>Buat Program</span>
                        <span class="text-rl-muted">›</span>
                    </a>
                    <button type="button" class="w-full px-3 py-2.5 rounded bg-rl-surface-2 border border-rl-border text-rl-text font-bold text-xs flex items-center justify-between" @click="showHeaderActions = false; openStravaAnalysisModal();">
                        <span>Analisis Strava</span>
                        <span class="text-rl-muted">›</span>
                    </button>
                    <a href="{{ route('programs.index') }}" class="w-full no-underline px-3 py-2.5 rounded bg-rl-surface-2 border border-rl-border text-rl-text font-bold text-xs flex items-center justify-between">
                        <span>Browse Programs</span>
                        <span class="text-rl-muted">›</span>
                    </a>
                    @if($isEnrolled40Days)
                    <a href="{{ route('challenge.create') }}" class="w-full no-underline px-3 py-2.5 rounded bg-orange-600 text-white font-bold text-xs flex items-center justify-between">
                        <span>Lapor Aktivitas</span>
                        <span class="opacity-85">›</span>
                    </a>
                    @endif
                </div>
            </div>
        </div>

        <!-- Apply Program Modal -->
        <div v-if="showApplyModal" class="fixed inset-0 z-[250] overflow-y-auto flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/75" @click="closeApplyModal"></div>
            <div class="relative z-10 max-w-sm w-full rounded-lg p-5 border border-rl-border shadow-xl bg-rl-surface text-rl-text">
                <div class="flex justify-between items-center mb-4 pb-3 border-b border-rl-border">
                    <h3 class="text-rl-text font-bold text-base font-display">
                        Mulai Program
                    </h3>
                    <button class="w-7 h-7 rounded bg-rl-surface-2 border border-rl-border text-rl-muted hover:text-rl-text text-xs flex items-center justify-center transition" @click="closeApplyModal" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>

                <!-- State 1: Konfirmasi Ganti Program Aktif -->
                <div v-if="showConfirmReplace" class="space-y-4">
                    <div class="p-3.5 rounded-md bg-amber-500/10 border border-amber-500/30 text-xs">
                        <div class="text-[11px] text-amber-600 font-bold uppercase tracking-wider font-mono mb-1">Konfirmasi Ganti Program</div>
                        <p class="text-rl-text text-xs leading-relaxed">
                            Saat ini Anda sedang menjalankan program <strong class="font-bold">@{{ currentActiveProgram?.program?.title || activeConflictTitle }}</strong>.
                        </p>
                        <p class="text-rl-secondary text-xs mt-2 leading-relaxed">
                            Apakah Anda ingin mengganti program aktif dengan <strong class="text-rl-text">@{{ applyTarget?.program?.title }}</strong> mulai tanggal <strong class="text-rl-accent">@{{ applyForm.start_date }}</strong>?
                        </p>
                        <div class="mt-2.5 pt-2 border-t border-amber-500/25 text-[11px] text-rl-muted">
                            Program aktif sebelumnya akan dinonaktifkan dan otomatis disimpan kembali ke Program Bag.
                        </div>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-rl-border">
                        <button type="button" class="px-3.5 py-2 rounded-md bg-rl-surface-2 text-rl-secondary border border-rl-border text-xs font-semibold hover:text-rl-text transition" @click="showConfirmReplace = false">
                            Kembali
                        </button>
                        <button type="button" @click="submitApply('replace')" :disabled="applyLoading" class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition flex items-center gap-1.5 disabled:opacity-70 disabled:cursor-not-allowed">
                            <span v-if="applyLoading" class="animate-spin text-[10px]">⟳</span>
                            <span>Ya, Ganti Program</span>
                        </button>
                    </div>
                </div>

                <!-- State 2: Form Input Mulai Program -->
                <div v-else>
                    <div class="mb-4 space-y-3">
                        <p class="text-rl-muted text-xs leading-relaxed">Aktifkan program dari Program Bag dengan menentukan tanggal mulai latihan.</p>
                        
                        <div class="bg-rl-surface-2 border border-rl-border rounded-md p-3" v-if="applyTarget">
                            <div class="text-[10px] text-rl-accent font-bold uppercase tracking-wider font-mono">Program Pilihan</div>
                            <div class="text-xs font-bold text-rl-text mt-0.5">@{{ applyTarget?.program?.title }}</div>
                        </div>

                        <!-- Notifikasi jika sudah ada program aktif berjalan -->
                        <div v-if="currentActiveProgram" class="p-3 rounded-md bg-amber-500/10 border border-amber-500/30 text-xs">
                            <div class="text-[10px] text-amber-600 font-bold uppercase tracking-wider font-mono mb-1">Ada Program Aktif</div>
                            <p class="text-rl-text text-xs leading-relaxed">
                                Anda sedang menjalankan <strong class="font-bold">@{{ currentActiveProgram?.program?.title }}</strong>.
                            </p>
                            <p class="text-rl-muted text-[11px] mt-1 leading-normal">
                                Mengaktifkan program ini akan menggantikan program aktif lama dan memindahkannya kembali ke Program Bag.
                            </p>
                        </div>
                    </div>

                    <form @submit.prevent="handleApplySubmit" class="space-y-4">
                        <div>
                            <label class="text-xs font-semibold text-rl-secondary block mb-1.5">Tanggal Mulai Program</label>
                            <input type="date" v-model="applyForm.start_date" required class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-xs text-rl-text focus:border-rl-accent focus:outline-none transition">
                        </div>

                        <div class="flex justify-end gap-2 pt-3.5 border-t border-rl-border">
                            <button type="button" class="px-4 py-2 rounded-md bg-rl-surface-2 text-rl-secondary border border-rl-border text-xs font-semibold hover:text-rl-text transition" @click="closeApplyModal">Batal</button>
                            <button type="submit" :disabled="applyLoading" class="px-5 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition flex items-center gap-1.5 disabled:opacity-70 disabled:cursor-not-allowed">
                                <span v-if="applyLoading" class="animate-spin text-[10px]">⟳</span>
                                <span v-if="currentActiveProgram">Ganti &amp; Aktifkan</span>
                                <span v-else>Aktifkan Program</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <transition name="fade">
            <div v-if="showAdaptivePopup"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="adaptive-run-intel-title"
                 aria-describedby="tc-description"
                 tabindex="0"
                 @keydown.escape.prevent.stop="closeAdaptivePopup"
                 class="training-checkin fixed inset-0 z-[9998] flex items-center justify-center p-3 sm:p-4 md:p-6 overflow-hidden">

                <!-- Backdrop Overlay -->
                <div class="tc-backdrop fixed inset-0 bg-black/80 z-[1]"
                     aria-hidden="true"
                     @click="closeAdaptivePopup"></div>

                <!-- Dialog Content -->
                <section class="tc-dialog relative z-[2] w-full max-w-2xl max-h-[90vh] sm:max-h-[86vh] flex flex-col rounded-lg border border-slate-800 shadow-2xl bg-slate-950 text-slate-200 overflow-hidden">
                    <header class="tc-header shrink-0 border-b border-slate-800 px-4 sm:px-5 py-3 bg-slate-900">
                        <div class="tc-heading flex items-start justify-between gap-3">
                            <div>
                                <p class="tc-eyebrow text-[9px] font-bold uppercase tracking-wider text-neon mb-0.5">Catatan mingguan</p>
                                <h2 id="adaptive-run-intel-title" class="text-white font-bold text-sm sm:text-base leading-snug">Bagaimana latihanmu minggu ini?</h2>
                            </div>
                            <button type="button" class="tc-close w-7 h-7 rounded-md bg-slate-800 border border-slate-700 text-slate-300 hover:text-white hover:bg-slate-700 transition flex items-center justify-center text-xs font-bold flex-shrink-0 cursor-pointer focus:outline-none" @click.stop.prevent="closeAdaptivePopup" aria-label="Tutup evaluasi">✕</button>
                        </div>
                        <p id="tc-description" class="tc-muted text-[11px] text-slate-400 mt-1">Isi kondisi terakhir untuk menyesuaikan jadwal berikutnya.</p>
                        <p v-if="adaptiveLoading" class="tc-status text-[11px] text-sky-400 mt-1" role="status">Memuat data latihan…</p>
                        <p v-else-if="adaptiveStatus.recovery_alert?.is_alert" class="tc-alert text-[11px] text-rose-400 mt-1" role="status">Perhatikan pemulihan sebelum menambah latihan.</p>
                        <div v-if="adaptiveStatus.has_active_program" class="tc-program mt-2 pt-2 border-t border-slate-800/80 flex flex-wrap items-center justify-between gap-1.5 text-[11px]">
                            <span class="text-white font-semibold">@{{ adaptiveStatus.program_title || 'Program latihan' }}</span>
                            <span class="tc-muted text-slate-400">@{{ adaptiveStatus.training_phase?.label || 'Build' }} · Minggu @{{ adaptiveStatus.training_phase?.week_current || 1 }}/@{{ adaptiveStatus.training_phase?.week_total || 12 }}</span>
                        </div>
                    </header>

                    <div class="tc-body flex-1 overflow-y-auto overscroll-contain p-4 sm:p-5 space-y-4 bg-slate-950" :aria-busy="adaptiveLoading">
                        <div class="tc-fields space-y-3.5">

                            <!-- 01 Sesi yang selesai -->
                            <div class="tc-group space-y-1.5">
                                <div class="tc-legend text-xs font-bold text-white uppercase tracking-wider flex items-center gap-1.5">
                                    <span class="tc-number text-neon font-mono font-bold">01</span>
                                    <span>Sesi yang selesai</span>
                                </div>
                                <div class="tc-options grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <button type="button"
                                            class="tc-option p-2.5 rounded-md border text-left transition cursor-pointer flex flex-col justify-between select-none"
                                            :class="checkinForm.completion === 'all' ? 'is-selected border-neon bg-slate-900 ring-1 ring-neon text-white' : 'border-slate-800 bg-slate-900/60 text-slate-300 hover:border-slate-700 hover:bg-slate-900'"
                                            :aria-pressed="checkinForm.completion === 'all'"
                                            @click="checkinForm.completion = 'all'">
                                        <span class="tc-option-title flex items-center justify-between text-xs font-bold text-white mb-0.5">
                                            <span>Semua sesi</span>
                                            <span class="tc-mark w-3.5 h-3.5 rounded-full border flex items-center justify-center text-[9px]"
                                                  :class="checkinForm.completion === 'all' ? 'border-neon bg-neon text-slate-950 font-bold' : 'border-slate-700'"
                                                  aria-hidden="true">
                                                <span v-if="checkinForm.completion === 'all'">✓</span>
                                            </span>
                                        </span>
                                        <span class="tc-option-note text-[11px] text-slate-400 leading-snug">Sesuai jadwal minggu ini.</span>
                                    </button>

                                    <button type="button"
                                            class="tc-option p-2.5 rounded-md border text-left transition cursor-pointer flex flex-col justify-between select-none"
                                            :class="checkinForm.completion === 'partial' ? 'is-selected border-neon bg-slate-900 ring-1 ring-neon text-white' : 'border-slate-800 bg-slate-900/60 text-slate-300 hover:border-slate-700 hover:bg-slate-900'"
                                            :aria-pressed="checkinForm.completion === 'partial'"
                                            @click="checkinForm.completion = 'partial'">
                                        <span class="tc-option-title flex items-center justify-between text-xs font-bold text-white mb-0.5">
                                            <span>Sebagian</span>
                                            <span class="tc-mark w-3.5 h-3.5 rounded-full border flex items-center justify-center text-[9px]"
                                                  :class="checkinForm.completion === 'partial' ? 'border-neon bg-neon text-slate-950 font-bold' : 'border-slate-700'"
                                                  aria-hidden="true">
                                                <span v-if="checkinForm.completion === 'partial'">✓</span>
                                            </span>
                                        </span>
                                        <span class="tc-option-note text-[11px] text-slate-400 leading-snug">Ada sesi yang terlewat.</span>
                                    </button>

                                    <button type="button"
                                            class="tc-option p-2.5 rounded-md border text-left transition cursor-pointer flex flex-col justify-between select-none"
                                            :class="checkinForm.completion === 'none' ? 'is-selected border-neon bg-slate-900 ring-1 ring-neon text-white' : 'border-slate-800 bg-slate-900/60 text-slate-300 hover:border-slate-700 hover:bg-slate-900'"
                                            :aria-pressed="checkinForm.completion === 'none'"
                                            @click="checkinForm.completion = 'none'">
                                        <span class="tc-option-title flex items-center justify-between text-xs font-bold text-white mb-0.5">
                                            <span>Belum latihan</span>
                                            <span class="tc-mark w-3.5 h-3.5 rounded-full border flex items-center justify-center text-[9px]"
                                                  :class="checkinForm.completion === 'none' ? 'border-neon bg-neon text-slate-950 font-bold' : 'border-slate-700'"
                                                  aria-hidden="true">
                                                <span v-if="checkinForm.completion === 'none'">✓</span>
                                            </span>
                                        </span>
                                        <span class="tc-option-note text-[11px] text-slate-400 leading-snug">Tidak ada sesi yang selesai.</span>
                                    </button>
                                </div>
                            </div>

                            <!-- 02 Kondisi tubuh saat ini -->
                            <div class="tc-group space-y-1.5">
                                <div class="tc-legend text-xs font-bold text-white uppercase tracking-wider flex items-center gap-1.5">
                                    <span class="tc-number text-neon font-mono font-bold">02</span>
                                    <span>Kondisi tubuh saat ini</span>
                                </div>
                                <div class="tc-options grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <button type="button"
                                            class="tc-option p-2.5 rounded-md border text-left transition cursor-pointer flex flex-col justify-between select-none"
                                            :class="checkinForm.feeling === 'strong' ? 'is-selected border-neon bg-slate-900 ring-1 ring-neon text-white' : 'border-slate-800 bg-slate-900/60 text-slate-300 hover:border-slate-700 hover:bg-slate-900'"
                                            :aria-pressed="checkinForm.feeling === 'strong'"
                                            @click="selectFeeling('strong')">
                                        <span class="tc-option-title flex items-center justify-between text-xs font-bold text-white mb-0.5">
                                            <span>Segar</span>
                                            <span class="tc-mark w-3.5 h-3.5 rounded-full border flex items-center justify-center text-[9px]"
                                                  :class="checkinForm.feeling === 'strong' ? 'border-neon bg-neon text-slate-950 font-bold' : 'border-slate-700'"
                                                  aria-hidden="true">
                                                <span v-if="checkinForm.feeling === 'strong'">✓</span>
                                            </span>
                                        </span>
                                        <span class="tc-option-note text-[11px] text-slate-400 leading-snug">Tenaga terasa cukup.</span>
                                    </button>

                                    <button type="button"
                                            class="tc-option p-2.5 rounded-md border text-left transition cursor-pointer flex flex-col justify-between select-none"
                                            :class="checkinForm.feeling === 'good' ? 'is-selected border-neon bg-slate-900 ring-1 ring-neon text-white' : 'border-slate-800 bg-slate-900/60 text-slate-300 hover:border-slate-700 hover:bg-slate-900'"
                                            :aria-pressed="checkinForm.feeling === 'good'"
                                            @click="selectFeeling('good')">
                                        <span class="tc-option-title flex items-center justify-between text-xs font-bold text-white mb-0.5">
                                            <span>Cukup baik</span>
                                            <span class="tc-mark w-3.5 h-3.5 rounded-full border flex items-center justify-center text-[9px]"
                                                  :class="checkinForm.feeling === 'good' ? 'border-neon bg-neon text-slate-950 font-bold' : 'border-slate-700'"
                                                  aria-hidden="true">
                                                <span v-if="checkinForm.feeling === 'good'">✓</span>
                                            </span>
                                        </span>
                                        <span class="tc-option-note text-[11px] text-slate-400 leading-snug">Lelah ringan setelah latihan.</span>
                                    </button>

                                    <button type="button"
                                            class="tc-option p-2.5 rounded-md border text-left transition cursor-pointer flex flex-col justify-between select-none"
                                            :class="checkinForm.feeling === 'tired' ? 'is-selected border-rose-500 bg-slate-900 ring-1 ring-rose-500 text-white' : 'border-slate-800 bg-slate-900/60 text-slate-300 hover:border-slate-700 hover:bg-slate-900'"
                                            :aria-pressed="checkinForm.feeling === 'tired'"
                                            @click="selectFeeling('tired')">
                                        <span class="tc-option-title flex items-center justify-between text-xs font-bold text-rose-300 mb-0.5">
                                            <span>Lelah atau pegal</span>
                                            <span class="tc-mark w-3.5 h-3.5 rounded-full border flex items-center justify-center text-[9px]"
                                                  :class="checkinForm.feeling === 'tired' ? 'border-rose-500 bg-rose-500 text-slate-950 font-bold' : 'border-slate-700'"
                                                  aria-hidden="true">
                                                <span v-if="checkinForm.feeling === 'tired'">✓</span>
                                            </span>
                                        </span>
                                        <span class="tc-option-note text-[11px] text-slate-400 leading-snug">Butuh lebih banyak istirahat.</span>
                                    </button>
                                </div>
                            </div>

                            <!-- 03 Jarak latihan minggu depan -->
                            <div class="tc-group space-y-1.5">
                                <div class="tc-legend text-xs font-bold text-white uppercase tracking-wider flex items-center gap-1.5">
                                    <span class="tc-number text-neon font-mono font-bold">03</span>
                                    <span>Jarak latihan minggu depan</span>
                                </div>
                                <div class="tc-options grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <button type="button"
                                            class="tc-option p-2.5 rounded-md border text-left transition cursor-pointer flex flex-col justify-between select-none"
                                            :class="checkinForm.volume_goal === 'increase' ? 'is-selected border-rl-accent bg-rl-surface-2 ring-1 ring-rl-accent text-rl-text' : 'border-rl-border bg-rl-surface text-rl-secondary hover:border-rl-border-strong'"
                                            :aria-pressed="checkinForm.volume_goal === 'increase'"
                                            @click="checkinForm.volume_goal = 'increase'">
                                        <span class="tc-option-title flex items-center justify-between text-xs font-bold text-rl-accent mb-0.5">
                                            <span>Tambah</span>
                                            <span class="tc-mark w-3.5 h-3.5 rounded-full border flex items-center justify-center text-[9px]"
                                                  :class="checkinForm.volume_goal === 'increase' ? 'border-rl-accent bg-rl-accent text-rl-accent-fg font-bold' : 'border-rl-border'"
                                                  aria-hidden="true">
                                                <span v-if="checkinForm.volume_goal === 'increase'">✓</span>
                                            </span>
                                        </span>
                                        <span class="tc-option-note text-[11px] text-slate-400 leading-snug">Naik sekitar 5–10%.</span>
                                    </button>

                                    <button type="button"
                                            class="tc-option p-2.5 rounded-md border text-left transition cursor-pointer flex flex-col justify-between select-none"
                                            :class="checkinForm.volume_goal === 'maintain' ? 'is-selected border-neon bg-slate-900 ring-1 ring-neon text-white' : 'border-slate-800 bg-slate-900/60 text-slate-300 hover:border-slate-700 hover:bg-slate-900'"
                                            :aria-pressed="checkinForm.volume_goal === 'maintain'"
                                            @click="checkinForm.volume_goal = 'maintain'">
                                        <span class="tc-option-title flex items-center justify-between text-xs font-bold text-white mb-0.5">
                                            <span>Tetap</span>
                                            <span class="tc-mark w-3.5 h-3.5 rounded-full border flex items-center justify-center text-[9px]"
                                                  :class="checkinForm.volume_goal === 'maintain' ? 'border-neon bg-neon text-slate-950 font-bold' : 'border-slate-700'"
                                                  aria-hidden="true">
                                                <span v-if="checkinForm.volume_goal === 'maintain'">✓</span>
                                            </span>
                                        </span>
                                        <span class="tc-option-note text-[11px] text-slate-400 leading-snug">Ikuti rencana semula.</span>
                                    </button>

                                    <button type="button"
                                            class="tc-option p-2.5 rounded-md border text-left transition cursor-pointer flex flex-col justify-between select-none"
                                            :class="checkinForm.volume_goal === 'decrease' ? 'is-selected border-rose-500 bg-slate-900 ring-1 ring-rose-500 text-white' : 'border-slate-800 bg-slate-900/60 text-slate-300 hover:border-slate-700 hover:bg-slate-900'"
                                            :aria-pressed="checkinForm.volume_goal === 'decrease'"
                                            @click="checkinForm.volume_goal = 'decrease'">
                                        <span class="tc-option-title flex items-center justify-between text-xs font-bold text-rose-300 mb-0.5">
                                            <span>Kurangi</span>
                                            <span class="tc-mark w-3.5 h-3.5 rounded-full border flex items-center justify-center text-[9px]"
                                                  :class="checkinForm.volume_goal === 'decrease' ? 'border-rose-500 bg-rose-500 text-slate-950 font-bold' : 'border-slate-700'"
                                                  aria-hidden="true">
                                                <span v-if="checkinForm.volume_goal === 'decrease'">✓</span>
                                            </span>
                                        </span>
                                        <span class="tc-option-note text-[11px] text-slate-400 leading-snug">Turun sekitar 20%.</span>
                                    </button>
                                </div>
                            </div>

                            <!-- 04 Jadwal besok -->
                            <div class="tc-group space-y-1.5">
                                <div class="tc-legend text-xs font-bold text-white uppercase tracking-wider flex items-center gap-1.5">
                                    <span class="tc-number text-neon font-mono font-bold">04</span>
                                    <span>Jadwal besok</span>
                                </div>
                                <div class="tc-options tc-options-two grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <button type="button"
                                            class="tc-option p-2.5 rounded-md border text-left transition cursor-pointer flex flex-col justify-between select-none"
                                            :class="checkinForm.shift_action === 'none' ? 'is-selected border-neon bg-slate-900 ring-1 ring-neon text-white' : 'border-slate-800 bg-slate-900/60 text-slate-300 hover:border-slate-700 hover:bg-slate-900'"
                                            :aria-pressed="checkinForm.shift_action === 'none'"
                                            @click="checkinForm.shift_action = 'none'">
                                        <span class="tc-option-title flex items-center justify-between text-xs font-bold text-white mb-0.5">
                                            <span>Sesuai jadwal</span>
                                            <span class="tc-mark w-3.5 h-3.5 rounded-full border flex items-center justify-center text-[9px]"
                                                  :class="checkinForm.shift_action === 'none' ? 'border-neon bg-neon text-slate-950 font-bold' : 'border-slate-700'"
                                                  aria-hidden="true">
                                                <span v-if="checkinForm.shift_action === 'none'">✓</span>
                                            </span>
                                        </span>
                                        <span class="tc-option-note text-[11px] text-slate-400 leading-snug">Lanjutkan rencana besok.</span>
                                    </button>

                                    <button type="button"
                                            class="tc-option p-2.5 rounded-md border text-left transition cursor-pointer flex flex-col justify-between select-none"
                                            :class="checkinForm.shift_action === 'shift_tomorrow' ? 'is-selected border-amber-500 bg-slate-900 ring-1 ring-amber-500 text-white' : 'border-slate-800 bg-slate-900/60 text-slate-300 hover:border-slate-700 hover:bg-slate-900'"
                                            :aria-pressed="checkinForm.shift_action === 'shift_tomorrow'"
                                            @click="checkinForm.shift_action = 'shift_tomorrow'">
                                        <span class="tc-option-title flex items-center justify-between text-xs font-bold text-amber-300 mb-0.5">
                                            <span>Pindah ke lusa</span>
                                            <span class="tc-mark w-3.5 h-3.5 rounded-full border flex items-center justify-center text-[9px]"
                                                  :class="checkinForm.shift_action === 'shift_tomorrow' ? 'border-amber-500 bg-amber-500 text-slate-950 font-bold' : 'border-slate-700'"
                                                  aria-hidden="true">
                                                <span v-if="checkinForm.shift_action === 'shift_tomorrow'">✓</span>
                                            </span>
                                        </span>
                                        <span class="tc-option-note text-[11px] text-slate-400 leading-snug">Istirahat besok, geser satu hari.</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Perubahan jadwal Summary -->
                        <section class="tc-summary rounded-md border p-2.5 sm:p-3 space-y-1.5"
                                 :class="[
                                     checkinForm.volume_goal === 'decrease' ? 'border-rose-500/40 bg-rose-500/10' :
                                     checkinForm.volume_goal === 'increase' ? 'border-rl-accent bg-rl-surface-2' :
                                     'border-cyan-500/30 bg-cyan-500/10'
                                 ]"
                                 aria-labelledby="tc-summary-title" aria-live="polite" aria-atomic="true">
                            <div class="flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full flex-shrink-0"
                                      :class="[
                                          checkinForm.volume_goal === 'decrease' ? 'bg-rose-500' :
                                          checkinForm.volume_goal === 'increase' ? 'bg-rl-accent' :
                                          'bg-cyan-500'
                                      ]"></span>
                                <h3 id="tc-summary-title" class="text-xs font-bold text-white uppercase tracking-wider">Perubahan jadwal</h3>
                            </div>
                            <p class="text-[11px] text-slate-300 leading-relaxed pl-3.5" v-if="checkinForm.volume_goal === 'decrease'">
                                Jarak minggu depan berkurang sekitar 20%, dengan fokus pada lari ringan.
                            </p>
                            <p class="text-[11px] text-slate-300 leading-relaxed pl-3.5" v-else-if="checkinForm.volume_goal === 'increase'">
                                Jarak minggu depan bertambah sekitar 5–10%.
                            </p>
                            <p class="text-[11px] text-slate-300 leading-relaxed pl-3.5" v-else>
                                Jarak dan intensitas tetap mengikuti rencana semula.
                            </p>
                            <div v-if="checkinForm.shift_action === 'shift_tomorrow'" class="pt-1.5 mt-1.5 border-t border-slate-800/80 flex items-start gap-1.5 pl-3.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-400 mt-1 flex-shrink-0"></span>
                                <p class="text-[11px] text-amber-200/90 leading-relaxed">
                                    <strong class="font-bold text-amber-300">Proteksi Long Run:</strong> Sesi besok pindah ke lusa. Jadwal long run tetap pada hari semula.
                                </p>
                            </div>
                        </section>

                        <!-- Dasar penyesuaian (Diagnostics accordion) -->
                        <div class="tc-details pt-1">
                            <button type="button" class="tc-details-toggle text-xs text-slate-400 hover:text-slate-200 transition inline-flex items-center gap-1.5 font-medium cursor-pointer focus:outline-none" @click="checkinForm.show_technical = !checkinForm.show_technical" :aria-expanded="!!checkinForm.show_technical" aria-controls="tc-training-details">
                                <svg class="w-3.5 h-3.5 transition-transform duration-200" :class="{ 'rotate-90': checkinForm.show_technical }" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                                <span>Dasar penyesuaian</span>
                            </button>
                            <div id="tc-training-details" v-show="checkinForm.show_technical" class="tc-details-body mt-2.5 space-y-2.5 pt-2.5 border-t border-slate-800">
                                <p class="tc-muted text-[11px] text-slate-400 leading-relaxed">Ringkasan dari sesi tercatat, durasi lari, dan RPE:</p>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-2.5">
                                    <div class="rounded-lg border border-slate-800 bg-slate-900/60 p-2.5 space-y-1">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Kesiapan volume</span>
                                        <strong class="text-xs font-bold text-white block">@{{ adaptiveStatus.readiness_3tier?.title || 'Belum tersedia' }}</strong>
                                        <p class="text-[11px] text-slate-300 leading-relaxed">@{{ adaptiveStatus.readiness_3tier?.volume_recommendation || 'Belum cukup data latihan.' }}</p>
                                    </div>
                                    <div class="rounded-lg border border-slate-800 bg-slate-900/60 p-2.5 space-y-1">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Intensitas</span>
                                        <strong class="text-xs font-bold text-white block">@{{ adaptiveStatus.intensity_decision?.title || 'Belum tersedia' }}</strong>
                                        <p class="text-[11px] text-slate-300 leading-relaxed">@{{ adaptiveStatus.intensity_decision?.description || 'Belum cukup data latihan.' }}</p>
                                    </div>
                                    <div class="rounded-lg border border-slate-800 bg-slate-900/60 p-2.5 space-y-1">
                                        <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Pemulihan</span>
                                        <strong class="text-xs font-bold text-white block">@{{ adaptiveStatus.recovery_alert?.title || 'Belum tersedia' }}</strong>
                                        <p class="text-[11px] text-slate-300 leading-relaxed">@{{ adaptiveStatus.recovery_alert?.recommendation || 'Belum cukup data pemulihan.' }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <footer class="tc-footer shrink-0 border-t border-slate-800 px-4 sm:px-5 py-3 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5 rounded-b-lg bg-slate-900">
                        <p v-if="!adaptiveStatus.has_active_program && !adaptiveStatus.active_enrollment_id && !adaptiveLoading" class="tc-muted text-[11px] text-slate-400 max-w-md leading-relaxed">
                            Belum ada program aktif. <a href="{{ route('programs.index') }}" class="text-neon hover:underline font-bold">Pilih program</a>.
                        </p>
                        <p v-else class="tc-muted text-[11px] text-slate-400 max-w-md leading-relaxed">Perubahan diterapkan setelah disimpan.</p>
                        <div class="tc-actions flex items-center gap-2 shrink-0">
                            <button type="button" class="tc-cancel flex-1 sm:flex-none px-3.5 py-1.5 rounded-md bg-slate-800 border border-slate-700 text-slate-200 hover:text-white hover:bg-slate-700 transition text-xs font-semibold uppercase tracking-wider cursor-pointer focus:outline-none" @click.stop.prevent="closeAdaptivePopup">Batal</button>
                            <button type="button" class="tc-save flex-1 sm:flex-none inline-flex items-center justify-center gap-1.5 px-4 py-1.5 rounded-md bg-neon text-dark font-bold text-xs uppercase tracking-wider hover:bg-lime-300 transition-all shadow shadow-neon/12 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer focus:outline-none" @click.stop.prevent="applyAdaptiveProgram" :disabled="adaptiveApplying || (!adaptiveStatus.has_active_program && !adaptiveStatus.active_enrollment_id)">
                                <svg v-if="adaptiveApplying" class="w-3.5 h-3.5 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                </svg>
                                <span>@{{ adaptiveApplying ? 'Menyimpan…' : 'Simpan perubahan' }}</span>
                            </button>
                        </div>
                    </footer>
                </section>
            </div>
        </transition>

        <!-- Weekly Volume Chart (Hidden per request) -->
        <div class="hidden glass-panel rounded-2xl p-6 mb-6" v-if="weeklyVolume.length > 0">
            <!-- content hidden -->
        </div>

        <!-- Mobile Navigation Tabs (Only visible on mobile) -->
        <div class="block md:hidden mb-4 bg-rl-surface p-1 rounded-md border border-rl-border">
            <div class="flex items-center w-full gap-1">
                <button type="button" 
                        class="flex-1 py-1.5 rounded text-xs font-bold transition-colors flex items-center justify-center gap-1"
                        :class="activeMobileTab === 'calendar' ? 'bg-rl-accent text-rl-accent-fg shadow-sm' : 'bg-rl-surface text-rl-muted hover:text-rl-text'"
                        @click="activeMobileTab = 'calendar'">
                    <span>Jadwal</span>
                </button>
                <button type="button" 
                        class="flex-1 py-1.5 rounded text-xs font-bold transition-colors flex items-center justify-center gap-1"
                        :class="activeMobileTab === 'programs' ? 'bg-rl-accent text-rl-accent-fg shadow-sm' : 'bg-rl-surface text-rl-muted hover:text-rl-text'"
                        @click="activeMobileTab = 'programs'">
                    <span>Program</span>
                </button>
                <button type="button" 
                        class="flex-1 py-1.5 rounded text-xs font-bold transition-colors flex items-center justify-center gap-1"
                        :class="activeMobileTab === 'profile' ? 'bg-rl-accent text-rl-accent-fg shadow-sm' : 'bg-rl-surface text-rl-muted hover:text-rl-text'"
                        @click="activeMobileTab = 'profile'">
                    <span>Training Pace</span>
                </button>
            </div>
        </div>

        <!-- Programs Row (Active & Bag) -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6" :class="activeMobileTab === 'programs' ? 'grid' : 'hidden md:grid'">
            <!-- Active Programs -->
            <div class="glass-panel-orange rounded-lg p-4 md:p-6">
                <h3 class="text-sm font-bold text-rl-text uppercase tracking-wider mb-4 flex items-center gap-2 font-display">
                    <span class="w-2 h-2 rounded-full bg-rl-accent"></span>
                    Active Programs
                </h3>
                <div class="space-y-3" v-if="enrollments.length > 0">
                    <div v-for="en in enrollments" :key="en.id" class="p-4 rounded-lg bg-rl-surface-2 border border-rl-border flex flex-col gap-3">
                        <div>
                            <div class="text-rl-text font-bold">@{{ en.program.title }}</div>
                            <div class="text-xs text-rl-muted font-mono mt-0.5">Start: @{{ formatDate(en.start_date) }} • End: @{{ formatDate(en.end_date) }}</div>
                            <div v-if="en.program && en.program.coach" class="mt-3 flex items-center gap-3">
                                <img :src="en.program.coach.avatar_url || assetProfile" v-on:error="$event.target.src = assetProfile" class="w-9 h-9 rounded-full border border-rl-border object-cover bg-rl-surface" :alt="en.program.coach.name">
                                <div class="flex-1">
                                    <div class="text-rl-text text-sm font-semibold">@{{ en.program.coach.name }}</div>
                                    <div class="flex gap-2 mt-1">
                                        <a :href="runnerUrl + '/' + (en.program.coach.username || en.program.coach.id)" class="text-xs px-2.5 py-1 rounded bg-rl-surface border border-rl-border text-rl-secondary hover:text-rl-text transition">Profile</a>
                                        <a :href="chatUrl + '/' + en.program.coach.id" @click.prevent="chatCoach(en.program.coach)" class="text-xs px-2.5 py-1 rounded bg-rl-accent text-rl-accent-fg font-bold hover:opacity-90 transition">Chat Coach</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="flex gap-2">
                            <button class="px-2.5 py-1.5 rounded bg-rl-surface border border-rl-border text-rl-secondary text-xs font-medium w-full hover:text-rl-text transition" @click="openRescheduleModal(en)">Reschedule</button>
                            <button class="px-2.5 py-1.5 rounded bg-rl-surface border border-rl-border text-rl-secondary text-xs font-medium w-full hover:text-rl-text transition" @click="resetPlan(en.id)">Reset to Bag</button>
                            <button class="px-2.5 py-1.5 rounded bg-red-500/10 text-red-500 border border-red-500/25 text-xs font-medium w-full hover:bg-red-500/20 transition" @click="deleteEnrollment(en.id)">Delete</button>
                        </div>
                    </div>
                </div>
                <div v-else class="text-rl-muted text-xs py-5 border border-dashed border-rl-border rounded-md text-center">No active programs.</div>
            </div>

            <!-- Program Bag -->
            <div class="glass-panel rounded-lg p-4 md:p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-sm font-bold text-rl-text uppercase tracking-wider font-display">Program Bag</h3>
                    <!-- Tabs for Bag -->
                    <div class="flex gap-1.5">
                        <button class="text-xs font-semibold px-2.5 py-1 rounded transition" 
                            :class="bagTab === 'available' ? 'bg-rl-accent text-rl-accent-fg' : 'text-rl-muted hover:text-rl-text bg-rl-surface-2 border border-rl-border'"
                            @click="bagTab = 'available'">Available</button>
                        <button class="text-xs font-semibold px-2.5 py-1 rounded transition" 
                            :class="bagTab === 'cancelled' ? 'bg-rl-accent text-rl-accent-fg' : 'text-rl-muted hover:text-rl-text bg-rl-surface-2 border border-rl-border'"
                            @click="bagTab = 'cancelled'">History</button>
                    </div>
                </div>

                <!-- Available Programs -->
                <div v-if="bagTab === 'available'">
                    <div class="space-y-3" v-if="programBag.length > 0">
                        <div v-for="bg in programBag" :key="bg.id" class="p-3.5 rounded-lg bg-rl-surface-2 border border-rl-border flex flex-col gap-3">
                            <div>
                                <div class="text-rl-text font-bold text-sm">@{{ bg.program.title }}</div>
                                <div class="text-xs text-rl-muted font-mono">Purchased: @{{ formatDate(bg.created_at) }}</div>
                            </div>
                            <div class="flex gap-2">
                                <button class="px-2.5 py-1.5 rounded bg-rl-accent text-rl-accent-fg font-bold text-xs w-full hover:opacity-90 transition" @click="applyProgram(bg.id)">Apply to Calendar</button>
                                <button class="px-2.5 py-1.5 rounded bg-red-500/10 text-red-500 border border-red-500/25 text-xs w-1/3 hover:bg-red-500/20 transition flex items-center justify-center" @click="deleteEnrollment(bg.id)">Hapus</button>
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-rl-muted text-xs py-5 border border-dashed border-rl-border rounded-md text-center">
                        Your bag is empty. <a href="{{ route('programs.index') }}" class="text-rl-accent font-semibold hover:underline">Browse Programs</a>
                    </div>
                </div>

                <!-- Cancelled/History Programs -->
                <div v-if="bagTab === 'cancelled'">
                    <div class="space-y-3" v-if="cancelledPrograms.length > 0">
                        <div v-for="bg in cancelledPrograms" :key="bg.id" class="p-3.5 rounded-lg bg-rl-surface-2 border border-rl-border flex flex-col gap-3 opacity-80">
                            <div>
                                <div class="text-rl-text font-bold text-sm">@{{ bg.program.title }}</div>
                                <div class="text-xs text-rl-muted font-mono">Cancelled: @{{ formatDate(bg.updated_at) }}</div>
                            </div>
                            <div class="flex gap-2">
                                <button class="px-2.5 py-1.5 rounded bg-rl-surface border border-rl-border text-rl-secondary font-bold text-xs w-full hover:text-rl-text transition" @click="restoreProgram(bg.id)">Restore to Bag</button>
                                <button class="px-2.5 py-1.5 rounded bg-red-500/10 text-red-500 border border-red-500/25 text-xs w-full hover:bg-red-500/20 transition flex items-center justify-center" @click="deleteEnrollment(bg.id, true)">Hapus Permanen</button>
                            </div>
                        </div>
                    </div>
                    <div v-else class="text-rl-muted text-xs py-5 border border-dashed border-rl-border rounded-md text-center">Belum ada riwayat program dibatalkan.</div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 space-y-6">
                <!-- Training Profile / Training Pace Card -->
                <div class="glass-panel rounded-lg p-4 sm:p-6 relative overflow-hidden" :class="activeMobileTab === 'profile' ? 'block' : 'hidden lg:block'">
                    <div class="relative z-10">
                        <!-- Header & Action Buttons -->
                        <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3 mb-5">
                            <div>
                                <h3 class="text-rl-text font-bold text-lg tracking-tight font-display">
                                    Training Profile
                                </h3>
                                <p class="text-xs text-rl-muted mt-0.5">Kalkulasi pace berbasis Personal Best (PB) terkini</p>
                            </div>
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <button type="button" @click.stop="syncTraining" class="text-xs bg-rl-surface-2 text-rl-text px-3 py-1.5 rounded border border-rl-border hover:border-rl-accent transition font-semibold" :disabled="syncLoading">
                                    <span v-if="syncLoading" class="animate-spin">⟳</span>
                                    <span v-else>Sync</span>
                                </button>
                                <button type="button" @click.stop="openStravaAnalysisModal" class="text-xs bg-rl-surface-2 text-rl-text px-3 py-1.5 rounded border border-rl-border hover:border-rl-accent transition font-semibold">
                                    Analisis
                                </button>
                                <button type="button" @click.stop="openPbModal" class="text-xs bg-rl-accent text-rl-accent-fg hover:opacity-90 px-3 py-1.5 rounded font-bold transition">
                                    Update PB
                                </button>
                            </div>
                        </div>

                        <!-- VDOT & Weekly Target Metrics (2 Columns on all screens) -->
                        <div class="grid grid-cols-2 gap-2.5 sm:gap-4 mb-5">
                            <!-- VDOT Score Card -->
                            <div class="bg-rl-surface-2 rounded-lg p-3 sm:p-4 border border-rl-border hover:border-rl-accent transition cursor-pointer text-center relative" @click="openVdotModal">
                                <div class="text-[11px] font-mono text-rl-muted uppercase tracking-wider mb-1">VDOT Score</div>
                                <div class="text-2xl sm:text-4xl font-extrabold text-rl-text font-mono tracking-tight">
                                    @{{ trainingProfile.vdot ? Number(trainingProfile.vdot).toFixed(1) : '-' }}
                                </div>
                                <div v-if="trainingProfile.vdot" class="mt-1.5">
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded border border-rl-border bg-rl-surface text-rl-accent inline-block">
                                        <span v-if="trainingProfile.vdot >= 75">Elite</span>
                                        <span v-else-if="trainingProfile.vdot >= 60">Sub-Elite</span>
                                        <span v-else-if="trainingProfile.vdot >= 50">Advanced</span>
                                        <span v-else-if="trainingProfile.vdot >= 40">Intermediate</span>
                                        <span v-else-if="trainingProfile.vdot >= 30">Beginner+</span>
                                        <span v-else>Beginner</span>
                                    </span>
                                </div>
                                <div class="text-[11px] text-rl-muted mt-1">VO2Max ~@{{ trainingProfile.vdot ? Number(trainingProfile.vdot).toFixed(1) : '-' }}</div>
                            </div>

                            <!-- Weekly Target Card -->
                            <div class="bg-rl-surface-2 rounded-lg p-3 sm:p-4 border border-rl-border hover:border-rl-accent transition cursor-pointer text-center relative" @click="openWeeklyTargetModal">
                                <div class="text-[11px] font-mono text-rl-muted uppercase tracking-wider mb-1">Target Mingguan</div>
                                <div class="text-2xl sm:text-4xl font-extrabold text-rl-text font-mono tracking-tight">
                                    @{{ currentTargetDisplay }}<span class="text-xs font-bold text-rl-accent ml-0.5">km</span>
                                </div>
                                <div class="mt-2 flex items-center justify-center gap-1.5">
                                    <span v-if="isWeeklyTargetAuto" class="text-[10px] px-2 py-0.5 rounded bg-rl-surface text-rl-accent font-mono font-bold border border-rl-border">Otomatis Program</span>
                                    <span v-else class="text-[10px] px-2 py-0.5 rounded bg-rl-surface text-rl-secondary font-mono border border-rl-border">Target Kustom</span>
                                </div>
                            </div>
                        </div>

                        <!-- Segmented Sub-Tabs Bar -->
                        <div class="grid grid-cols-3 p-1 bg-rl-surface-2 border border-rl-border rounded-md mb-5 gap-1">
                            <button 
                                type="button"
                                class="py-2 rounded text-xs font-bold transition text-center"
                                :class="profileTab === 'training' ? 'bg-rl-accent text-rl-accent-fg shadow-sm' : 'text-rl-muted hover:text-rl-text'"
                                @click="profileTab = 'training'">
                                Paces
                            </button>
                            <button 
                                type="button"
                                class="py-2 rounded text-xs font-bold transition text-center"
                                :class="profileTab === 'equivalent' ? 'bg-rl-accent text-rl-accent-fg shadow-sm' : 'text-rl-muted hover:text-rl-text'"
                                @click="profileTab = 'equivalent'">
                                Equivalent
                            </button>
                            <button 
                                type="button"
                                class="py-2 rounded text-xs font-bold transition text-center"
                                :class="profileTab === 'track' ? 'bg-rl-accent text-rl-accent-fg shadow-sm' : 'text-rl-muted hover:text-rl-text'"
                                @click="profileTab = 'track'">
                                Track
                            </button>
                        </div>

                        <!-- 1. Training Paces Tab -->
                        <div v-if="profileTab === 'training'" class="space-y-2">
                            <!-- Easy Pace -->
                            <div class="p-3 sm:p-3.5 rounded-lg bg-rl-surface-2 border border-rl-border flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-rl-text font-bold text-xs sm:text-sm" id="pace-easy-label">Easy (E) Pace</div>
                                    <div class="text-[11px] text-rl-muted mt-0.5">Recovery, Long Run &amp; Aerobic Base (&lt; LT1)</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-rl-text font-mono font-bold text-sm sm:text-base whitespace-nowrap" id="pace-easy-value">
                                        <template v-if="trainingProfile?.paces?.E_high && trainingProfile?.paces?.E_low">
                                            @{{ formatPace(trainingProfile.paces.E_high) }} - @{{ formatPace(trainingProfile.paces.E_low) }}
                                        </template>
                                        <template v-else>
                                            @{{ formatPace(trainingProfile.paces?.E) }}
                                        </template>
                                    </div>
                                    <div class="text-[10px] text-rl-muted font-mono">per km</div>
                                </div>
                            </div>

                            <!-- LT1 (Aerobic Threshold) -->
                            <div class="p-3 sm:p-3.5 rounded-lg bg-rl-surface-2 border border-rl-border flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-rl-accent font-bold text-xs sm:text-sm" id="pace-lt1-label">LT1 (Aerobic Threshold)</div>
                                    <div class="text-[11px] text-rl-muted mt-0.5">FatMax, Capillary Density &amp; Sub-Threshold (~2.0 mmol/L)</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-rl-text font-mono font-bold text-sm sm:text-base whitespace-nowrap" id="pace-lt1-value">
                                        @{{ formatPace(trainingProfile.paces?.LT1 || (trainingProfile.paces?.E && trainingProfile.paces?.M ? (Number(trainingProfile.paces.E) + Number(trainingProfile.paces.M)) / 2 : null)) }}
                                    </div>
                                    <div class="text-[10px] text-rl-muted font-mono">per km</div>
                                </div>
                            </div>

                            <!-- Marathon Pace -->
                            <div class="p-3 sm:p-3.5 rounded-lg bg-rl-surface-2 border border-rl-border flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-rl-text font-bold text-xs sm:text-sm flex items-center gap-2" id="pace-marathon-label"><span class="w-2 h-2 rounded-full bg-sky-500 shrink-0"></span>Marathon (M) Pace</div>
                                    <div class="text-[11px] text-rl-muted mt-0.5">Steady Aerobic &amp; Race Pace Stamina</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-rl-text font-mono font-bold text-sm sm:text-base whitespace-nowrap" id="pace-marathon-value">
                                        @{{ formatPace(trainingProfile.paces?.M) }}
                                    </div>
                                    <div class="text-[10px] text-rl-muted font-mono">per km</div>
                                </div>
                            </div>

                            <!-- LT2 / Threshold (T) Pace -->
                            <div class="p-3 sm:p-3.5 rounded-lg bg-rl-surface-2 border border-rl-border flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-rl-text font-bold text-xs sm:text-sm flex items-center gap-2" id="pace-threshold-label"><span class="w-2 h-2 rounded-full bg-amber-500 shrink-0"></span>LT2 / Threshold (T) Pace</div>
                                    <div class="text-[11px] text-rl-muted mt-0.5">Maximal Lactate Steady State / MLSS (~4.0 mmol/L)</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-rl-text font-mono font-bold text-sm sm:text-base whitespace-nowrap" id="pace-threshold-value">
                                        @{{ formatPace(trainingProfile.paces?.LT2 || trainingProfile.paces?.T) }}
                                    </div>
                                    <div class="text-[10px] text-rl-muted font-mono">per km</div>
                                </div>
                            </div>

                            <!-- Interval Pace -->
                            <div class="p-3 sm:p-3.5 rounded-lg bg-rl-surface-2 border border-rl-border flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-rl-text font-bold text-xs sm:text-sm flex items-center gap-2" id="pace-interval-label"><span class="w-2 h-2 rounded-full bg-orange-500 shrink-0"></span>Interval (I) Pace</div>
                                    <div class="text-[11px] text-rl-muted mt-0.5">VO2Max &amp; Aerobic Power Booster (&gt; LT2)</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-rl-text font-mono font-bold text-sm sm:text-base whitespace-nowrap" id="pace-interval-value">
                                        @{{ formatPace(trainingProfile.paces?.I) }}
                                    </div>
                                    <div class="text-[10px] text-rl-muted font-mono">per km</div>
                                </div>
                            </div>

                            <!-- Repetition Pace -->
                            <div class="p-3 sm:p-3.5 rounded-lg bg-rl-surface-2 border border-rl-border flex items-center justify-between gap-3">
                                <div>
                                    <div class="text-rl-text font-bold text-xs sm:text-sm flex items-center gap-2" id="pace-repetition-label"><span class="w-2 h-2 rounded-full bg-rose-500 shrink-0"></span>Repetition (R) Pace</div>
                                    <div class="text-[11px] text-rl-muted mt-0.5">Speed, Running Economy &amp; Mechanics</div>
                                </div>
                                <div class="text-right">
                                    <div class="text-rl-text font-mono font-bold text-sm sm:text-base whitespace-nowrap" id="pace-repetition-value">
                                        @{{ formatPace(trainingProfile.paces?.R) }}
                                    </div>
                                    <div class="text-[10px] text-rl-muted font-mono">per km</div>
                                </div>
                            </div>
                        </div>

                        <!-- 2. Equivalent Race Predictions Tab -->
                        <div v-if="profileTab === 'equivalent'">
                            <div class="grid grid-cols-2 gap-2.5 sm:gap-3">
                                <!-- 5K -->
                                <div class="p-3 sm:p-4 rounded-lg bg-rl-surface-2 border border-rl-border">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-[10px] font-mono font-bold bg-rl-accent text-rl-accent-fg px-1.5 py-0.5 rounded">5K</span>
                                        <span class="text-[10px] font-mono text-rl-muted">Pace</span>
                                    </div>
                                    <div class="text-base sm:text-xl font-mono font-extrabold text-rl-text mt-1 tabular-nums" id="equiv-5k">
                                        @{{ trainingProfile.equivalent_race_times?.['5k']?.time || '-' }}
                                    </div>
                                    <div class="text-[11px] text-rl-secondary font-mono mt-0.5 tabular-nums">
                                        @{{ trainingProfile.equivalent_race_times?.['5k']?.pace || '-' }}
                                    </div>
                                </div>

                                <!-- 10K -->
                                <div class="p-3 sm:p-4 rounded-lg bg-rl-surface-2 border border-rl-border">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-[10px] font-mono font-bold bg-rl-accent text-rl-accent-fg px-1.5 py-0.5 rounded">10K</span>
                                        <span class="text-[10px] font-mono text-rl-muted">Pace</span>
                                    </div>
                                    <div class="text-base sm:text-xl font-mono font-extrabold text-rl-text mt-1 tabular-nums" id="equiv-10k">
                                        @{{ trainingProfile.equivalent_race_times?.['10k']?.time || '-' }}
                                    </div>
                                    <div class="text-[11px] text-rl-secondary font-mono mt-0.5 tabular-nums">
                                        @{{ trainingProfile.equivalent_race_times?.['10k']?.pace || '-' }}
                                    </div>
                                </div>

                                <!-- Half Marathon -->
                                <div class="p-3 sm:p-4 rounded-lg bg-rl-surface-2 border border-rl-border">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-[10px] font-mono font-bold text-rl-text bg-rl-surface border border-rl-border px-1.5 py-0.5 rounded">21.1K (HM)</span>
                                        <span class="text-[10px] font-mono text-rl-muted">Pace</span>
                                    </div>
                                    <div class="text-base sm:text-xl font-mono font-extrabold text-rl-text mt-1 tabular-nums" id="equiv-hm">
                                        @{{ trainingProfile.equivalent_race_times?.['21k']?.time || '-' }}
                                    </div>
                                    <div class="text-[11px] text-rl-secondary font-mono mt-0.5 tabular-nums">
                                        @{{ trainingProfile.equivalent_race_times?.['21k']?.pace || '-' }}
                                    </div>
                                </div>

                                <!-- Full Marathon -->
                                <div class="p-3 sm:p-4 rounded-lg bg-rl-surface-2 border border-rl-border">
                                    <div class="flex items-center justify-between mb-1">
                                        <span class="text-[10px] font-mono font-bold text-rl-text bg-rl-surface border border-rl-border px-1.5 py-0.5 rounded">42.2K (FM)</span>
                                        <span class="text-[10px] font-mono text-rl-muted">Pace</span>
                                    </div>
                                    <div class="text-base sm:text-xl font-mono font-extrabold text-rl-text mt-1 tabular-nums" id="equiv-fm">
                                        @{{ trainingProfile.equivalent_race_times?.['42k']?.time || '-' }}
                                    </div>
                                    <div class="text-[11px] text-rl-secondary font-mono mt-0.5 tabular-nums">
                                        @{{ trainingProfile.equivalent_race_times?.['42k']?.pace || '-' }}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- 3. Track Intervals Tab -->
                        <div v-if="profileTab === 'track'">
                            <div class="overflow-x-auto rounded-lg border border-rl-border bg-rl-surface-2">
                                <table class="w-full text-xs text-left">
                                    <thead>
                                        <tr class="text-[10px] font-mono uppercase bg-rl-surface border-b border-rl-border">
                                            <th class="py-2.5 px-3 text-rl-secondary font-bold">Jarak</th>
                                            <th class="py-2.5 px-2 text-right text-rl-text font-bold">Rep (R)</th>
                                            <th class="py-2.5 px-2 text-right text-rl-text font-bold">Int (I)</th>
                                            <th class="py-2.5 px-3 text-right text-rl-text font-bold">Thr (T)</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-rl-border">
                                        <tr v-for="(times, dist) in trainingProfile.track_times" :key="dist" class="hover:bg-rl-surface transition">
                                            <td class="py-2.5 px-3 font-bold text-rl-text font-mono">@{{ dist }}</td>
                                            <td class="py-2.5 px-2 text-right font-mono tabular-nums">
                                                <div class="text-rl-text font-bold">@{{ times.R }}</div>
                                                <div class="text-[10px] text-rl-muted">@{{ times.pace_R }}/km</div>
                                            </td>
                                            <td class="py-2.5 px-2 text-right font-mono tabular-nums">
                                                <div class="text-rl-text font-bold">@{{ times.I }}</div>
                                                <div class="text-[10px] text-rl-muted">@{{ times.pace_I }}/km</div>
                                            </td>
                                            <td class="py-2.5 px-3 text-right font-mono tabular-nums">
                                                <div class="text-rl-text font-bold">@{{ times.T }}</div>
                                                <div class="text-[10px] text-rl-muted">@{{ times.pace_T }}/km</div>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Weekly Strava Intensity Distribution Bar Chart -->
                <div class="glass-panel rounded-lg p-4 sm:p-5" :class="activeMobileTab === 'profile' ? 'block' : 'hidden lg:block'">
                    <div class="flex items-center justify-between gap-2 mb-3.5">
                        <div>
                            <h3 class="text-sm font-bold text-rl-text font-display">Distribusi Zona Pekan Ini</h3>
                            <p class="text-[11px] text-rl-muted mt-0.5">Otomatis dari aktivitas Strava pekan berjalan</p>
                        </div>
                        <span class="text-xs font-mono font-bold text-rl-text bg-rl-surface-2 border border-rl-border px-2 py-1 rounded tabular-nums">
                            @{{ (trainingProfile.weekly_strava_zones?.total_km ?? 0) }} km
                        </span>
                    </div>

                    <div v-if="(trainingProfile.weekly_strava_zones?.runs_count ?? 0) === 0" class="p-3.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs text-rl-muted">
                        Belum ada aktivitas lari Strava pekan ini. Klik <strong>Sync Strava</strong> di atas untuk memuat data intensitas.
                    </div>

                    <div v-else class="space-y-3">
                        <!-- Easy / Base -->
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-semibold text-rl-text">Easy / Base (&ge; LT1)</span>
                                <span class="font-mono font-bold text-rl-text tabular-nums">
                                    @{{ trainingProfile.weekly_strava_zones.easy_pct }}%
                                    <span class="text-rl-muted font-normal">(@{{ trainingProfile.weekly_strava_zones.easy_km }} km)</span>
                                </span>
                            </div>
                            <div class="w-full h-2.5 bg-rl-surface-2 border border-rl-border rounded-sm overflow-hidden">
                                <div class="h-full bg-rl-accent rounded-sm transition-all duration-300"
                                     :style="{ width: (trainingProfile.weekly_strava_zones.easy_pct || 0) + '%' }"></div>
                            </div>
                        </div>

                        <!-- Moderate / Marathon -->
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-semibold text-rl-text">Moderate / Marathon (LT1&ndash;LT2)</span>
                                <span class="font-mono font-bold text-rl-text tabular-nums">
                                    @{{ trainingProfile.weekly_strava_zones.moderate_pct || 0 }}%
                                    <span class="text-rl-muted font-normal">(@{{ trainingProfile.weekly_strava_zones.moderate_km || 0 }} km)</span>
                                </span>
                            </div>
                            <div class="w-full h-2.5 bg-rl-surface-2 border border-rl-border rounded-sm overflow-hidden">
                                <div class="h-full bg-sky-500 rounded-sm transition-all duration-300"
                                     :style="{ width: (trainingProfile.weekly_strava_zones.moderate_pct || 0) + '%' }"></div>
                            </div>
                        </div>

                        <!-- Tempo / Threshold -->
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-semibold text-rl-text">Tempo / Threshold</span>
                                <span class="font-mono font-bold text-rl-text tabular-nums">
                                    @{{ trainingProfile.weekly_strava_zones.tempo_pct }}%
                                    <span class="text-rl-muted font-normal">(@{{ trainingProfile.weekly_strava_zones.tempo_km }} km)</span>
                                </span>
                            </div>
                            <div class="w-full h-2.5 bg-rl-surface-2 border border-rl-border rounded-sm overflow-hidden">
                                <div class="h-full bg-amber-500 rounded-sm transition-all duration-300"
                                     :style="{ width: (trainingProfile.weekly_strava_zones.tempo_pct || 0) + '%' }"></div>
                            </div>
                        </div>

                        <!-- Speed / Interval -->
                        <div>
                            <div class="flex items-center justify-between text-xs mb-1">
                                <span class="font-semibold text-rl-text">Speed / Interval</span>
                                <span class="font-mono font-bold text-rl-text tabular-nums">
                                    @{{ trainingProfile.weekly_strava_zones.speed_pct }}%
                                    <span class="text-rl-muted font-normal">(@{{ trainingProfile.weekly_strava_zones.speed_km }} km)</span>
                                </span>
                            </div>
                            <div class="w-full h-2.5 bg-rl-surface-2 border border-rl-border rounded-sm overflow-hidden">
                                <div class="h-full bg-rose-500 rounded-sm transition-all duration-300"
                                     :style="{ width: (trainingProfile.weekly_strava_zones.speed_pct || 0) + '%' }"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Buka Akses Lanjutan Program Lari Banner -->
                <div v-if="hasUnpaidGenerator" class="mb-5" :class="activeMobileTab === 'calendar' ? 'block' : 'hidden lg:block'">
                    <!-- Minimized Bar when dismissed -->
                    <div v-if="isUnlockBannerDismissed" class="p-3.5 rounded-lg bg-slate-900 border border-slate-800 flex items-center justify-between gap-3 text-xs shadow-sm">
                        <div class="text-slate-300 truncate">
                            Jadwal aktif di kalender: Minggu 1 s/d @{{ firstLockedWeek - 1 }}. Minggu @{{ firstLockedWeek }}+ belum terbuka.
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <button type="button" @click="isUnlockBannerDismissed = false" class="px-3 py-1.5 rounded-md bg-rl-accent hover:opacity-90 text-rl-accent-fg font-bold text-xs uppercase tracking-wider transition cursor-pointer">
                                Buka Akses
                            </button>
                        </div>
                    </div>

                    <!-- Full Structured Card -->
                    <div v-else class="rounded-lg bg-slate-900 border border-slate-800 p-5 shadow-sm space-y-4">
                        <!-- Header with Title & Dismiss Button -->
                        <div class="flex items-start justify-between gap-4 pb-3 border-b border-slate-800">
                            <div>
                                <h3 class="text-base sm:text-lg font-bold text-white tracking-tight" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                                    Buka Fase Lanjutan Program Lari
                                </h3>
                                <p class="text-xs text-slate-400 mt-0.5">
                                    Jadwal aktif di kalender saat ini mencakup Minggu 1 s/d @{{ firstLockedWeek - 1 }}.
                                </p>
                            </div>
                            <button type="button" 
                                    @click="isUnlockBannerDismissed = true" 
                                    class="text-xs text-slate-400 hover:text-white transition px-2 py-1 rounded hover:bg-slate-800 shrink-0 cursor-pointer"
                                    title="Sembunyikan banner sementara">
                                Tutup ✕
                            </button>
                        </div>

                        <!-- Main Content Grid -->
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                            <!-- Left Info Column -->
                            <div class="lg:col-span-6 space-y-3">
                                <p class="text-xs text-slate-300 leading-relaxed">
                                    Untuk membuka seluruh sesi latihan fase puncak (Minggu @{{ firstLockedWeek }} sampai selesai), berikan kontribusi sukarela pengembangan platform atau masukkan nomor HP/kode yang terdaftar pada event lari.
                                </p>
                                <div class="p-3.5 rounded-md bg-slate-950 border border-slate-800 text-xs text-slate-300 space-y-2">
                                    <div class="text-[10px] font-mono text-slate-400 uppercase tracking-wider font-semibold">Cakupan Akses Penuh:</div>
                                    <div class="space-y-1.5 text-slate-300">
                                        <div>• Seluruh sesi latihan fase Peak & Taper tampil lengkap di kalender</div>
                                        <div>• Panduan target pace personal berbasis VDOT Jack Daniels</div>
                                        <div>• Sinkronisasi otomatis aktivitas Strava ke jadwal latihan</div>
                                    </div>
                                </div>
                            </div>

                            <!-- Right Donation / Promo Controls Column -->
                            <div class="lg:col-span-6 p-4 rounded-md bg-slate-950 border border-slate-800 space-y-3.5">
                                <!-- Preset Nominal Chips -->
                                <div>
                                    <div class="flex items-center justify-between mb-1.5 text-xs">
                                        <span class="font-semibold text-slate-300">Dukungan / Kontribusi Sukarela</span>
                                        <span class="font-mono text-white font-bold text-sm">Rp @{{ (parseInt(donationAmount) || 25000).toLocaleString('id-ID') }}</span>
                                    </div>
                                    <div class="grid grid-cols-3 gap-2 mb-2.5">
                                        <button type="button" 
                                                @click="donationAmount = 15000" 
                                                :class="donationAmount == 15000 ? 'bg-neon text-slate-950 font-bold border-neon' : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700'"
                                                class="py-1.5 px-2 rounded-md border text-xs text-center transition cursor-pointer">
                                            Rp 15.000
                                        </button>
                                        <button type="button" 
                                                @click="donationAmount = 25000" 
                                                :class="donationAmount == 25000 ? 'bg-neon text-slate-950 font-bold border-neon' : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700'"
                                                class="py-1.5 px-2 rounded-md border text-xs text-center transition cursor-pointer">
                                            Rp 25.000 <span class="text-[9px] block opacity-80">Rekomendasi</span>
                                        </button>
                                        <button type="button" 
                                                @click="donationAmount = 50000" 
                                                :class="donationAmount == 50000 ? 'bg-neon text-slate-950 font-bold border-neon' : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700'"
                                                class="py-1.5 px-2 rounded-md border text-xs text-center transition cursor-pointer">
                                            Rp 50.000
                                        </button>
                                    </div>
                                    <input v-model.number="donationAmount" type="range" min="10000" max="250000" step="5000" 
                                           class="w-full h-1.5 bg-slate-800 rounded appearance-none cursor-pointer accent-[#B8FF00]">
                                    <div class="flex justify-between text-[10px] text-slate-500 font-mono mt-1">
                                        <span>Min Rp 10.000</span>
                                        <span>Max Rp 250.000</span>
                                    </div>
                                </div>

                                <!-- Promo Code (No HP Event) -->
                                <div class="pt-2 border-t border-rl-border">
                                    <label class="block text-[11px] font-semibold text-slate-400 mb-1">
                                        Punya Kode Promo atau Terdaftar di Event?
                                    </label>
                                    <div class="flex gap-2">
                                        <input v-model="promoCode" type="text" placeholder="Masukkan Kode / No HP Event" 
                                               class="flex-1 bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-xs text-white focus:outline-none focus:border-slate-500 font-mono"
                                               :class="{'border-slate-600': promoApplied, 'border-rose-500': promoError}">
                                        <button v-if="!promoApplied" 
                                                type="button"
                                                @click="applyPromo" 
                                                :disabled="checkingPromo || !promoCode"
                                                class="px-3.5 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold border border-slate-700 transition cursor-pointer disabled:opacity-50">
                                            @{{ checkingPromo ? 'Cek...' : 'Terapkan' }}
                                        </button>
                                    </div>
                                    <p v-if="promoError" class="text-[11px] text-rose-400 mt-1">@{{ promoError }}</p>
                                    <p v-if="promoApplied" class="text-[11px] text-slate-200 mt-1 font-semibold">Kode promo aktif. Akses fase lanjutan dapat dibuka gratis.</p>
                                </div>

                                <!-- Action Button -->
                                <button type="button"
                                        @click="handleUnlockAction" 
                                        :disabled="donationLoading || checkingPromo" 
                                        class="w-full py-2.5 px-4 rounded-md bg-rl-accent hover:opacity-90 text-rl-accent-fg font-bold text-xs uppercase tracking-wider transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50">
                                    <span v-if="!donationLoading">
                                        @{{ promoApplied ? 'Buka Akses Penuh Sekarang (Gratis)' : 'Buka Akses Penuh (Rp ' + (parseInt(donationAmount) || 25000).toLocaleString('id-ID') + ')' }}
                                    </span>
                                    <span v-else class="flex items-center gap-2">
                                        <svg class="animate-spin h-4 w-4 text-slate-950" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        Memproses Transaksi...
                                    </span>
                                </button>
                                <div class="text-center text-[10px] text-slate-500 font-mono">
                                    Didukung Midtrans Payment Gateway (QRIS, GoPay, Bank Transfer)
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="glass-panel rounded-lg p-4 md:p-6" id="runner-calendar-section" :class="activeMobileTab === 'calendar' ? 'block' : 'hidden lg:block'">
                    <div class="flex flex-wrap sm:flex-nowrap items-center justify-between gap-2.5 mb-4 border-b border-rl-border pb-3">
                        <div class="flex items-center gap-2 shrink-0">                            
                            <span class="text-xs font-bold text-rl-muted uppercase tracking-widest font-mono">Program Aktif</span>
                        </div>
                        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                            <button
                                type="button"
                                v-if="adaptiveStatus.has_active_program || adaptiveStatus._raw"
                                @click.stop.prevent="openAdaptivePopup(true)"
                                class="group relative inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-md text-xs font-semibold transition border shadow-sm shrink-0 cursor-pointer focus:outline-none focus:ring-1 focus:ring-rl-accent"
                                :class="[
                                    adaptiveStatus.recovery_alert?.is_alert
                                        ? 'border-rose-500/50 bg-rose-500/10 text-rose-500 hover:bg-rose-500/20'
                                        : 'border-rl-border bg-rl-surface-2 text-rl-text hover:border-rl-accent'
                                ]"
                                title="Evaluasi & sesuaikan beban latihan Anda"
                            >
                                <span class="inline-block w-2 h-2 rounded-full shrink-0"
                                      :class="adaptiveStatus.recovery_alert?.is_alert ? 'bg-rose-500' : 'bg-rl-accent'"></span>
                                <span>Evaluasi</span>
                                <span v-if="adaptiveStatus.training_phase?.label" class="hidden sm:inline text-[10px] text-rl-muted font-mono font-normal">(@{{ adaptiveStatus.training_phase.label }})</span>
                            </button>

                            <button @click="exportCalendar('image')" 
                                    :disabled="isExporting"
                                    :class="{'opacity-50 cursor-not-allowed': isExporting}"
                                    class="px-2.5 py-1.5 rounded-md bg-rl-surface-2 hover:border-rl-accent text-rl-text border border-rl-border text-xs font-semibold transition inline-flex items-center gap-1.5 shadow-sm shrink-0 cursor-pointer"
                                    title="Unduh Kalender dalam format gambar JPG">
                                <svg v-if="isExporting && exportType === 'image'" class="animate-spin h-3.5 w-3.5 text-rl-accent shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-rl-muted shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <span class="font-mono text-[11px]">JPG</span>
                            </button>

                            <button @click="exportCalendar('pdf')" 
                                    :disabled="isExporting"
                                    :class="{'opacity-50 cursor-not-allowed': isExporting}"
                                    class="px-2.5 py-1.5 rounded-md bg-rl-surface-2 hover:border-rl-accent text-rl-text border border-rl-border text-xs font-semibold transition inline-flex items-center gap-1.5 shadow-sm shrink-0 cursor-pointer"
                                    title="Unduh Kalender dalam format dokumen PDF">
                                <svg v-if="isExporting && exportType === 'pdf'" class="animate-spin h-3.5 w-3.5 text-rl-accent shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <svg v-else xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-rl-muted shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                </svg>
                                <span class="font-mono text-[11px]">PDF</span>
                            </button>
                        </div>
                    </div>

                    <!-- Floating Export Progress Indicator -->
                    <transition enter-active-class="transition ease-out duration-200" enter-from-class="opacity-0 translate-y-2" enter-to-class="opacity-100 translate-y-0" leave-active-class="transition ease-in duration-150" leave-from-class="opacity-100 translate-y-0" leave-to-class="opacity-0 translate-y-2">
                        <div v-if="isExporting" class="fixed bottom-6 right-6 z-50 flex items-center gap-3 px-4 py-3 rounded-lg bg-rl-surface border border-rl-border shadow-xl text-rl-text text-xs font-semibold">
                            <svg class="animate-spin h-4 w-4 text-rl-accent shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <div class="flex flex-col">
                                <span class="font-bold text-rl-text text-[11px] uppercase tracking-wider">Mengekspor Kalender Latihan</span>
                                <span class="text-xs text-rl-muted font-mono">@{{ exportProgressText || 'Sedang memproses...' }}</span>
                            </div>
                        </div>
                    </transition>

                    <!-- Telemetry Progress Bar Pekan Ini -->
                    <div v-if="currentWeekSummary && currentWeekSummary.plannedKm > 0" 
                         class="mb-4 p-3 sm:p-3.5 rounded-lg bg-rl-surface-2 border border-rl-border flex flex-col md:flex-row md:items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-md bg-rl-surface border border-rl-border flex flex-col items-center justify-center text-center shrink-0">
                                <span class="text-[8px] font-mono text-rl-muted uppercase tracking-widest leading-none">PEKAN</span>
                                <span class="text-xs font-black text-rl-accent font-mono leading-tight mt-0.5">@{{ currentWeekSummary.weekNumber || 'W' }}</span>
                            </div>
                            <div>
                                <div class="text-xs font-bold text-rl-text flex items-center gap-2">
                                    <span>Ringkasan Pekan Berjalan</span>
                                    <span class="text-[10px] text-rl-muted font-mono font-normal">(@{{ currentWeekSummary.dateRange }})</span>
                                </div>
                                <div class="text-[11px] text-rl-secondary mt-0.5 flex flex-wrap items-center gap-2 sm:gap-3">
                                    <span>Rencana: <strong class="text-rl-text font-mono">@{{ currentWeekSummary.plannedKm.toFixed(1) }} km</strong> <span class="text-rl-muted text-[10px]">(@{{ currentWeekSummary.sessionCount }} sesi)</span></span>
                                    <span class="text-rl-border hidden sm:inline">•</span>
                                    <span>Selesai: <strong class="text-rl-accent font-mono">@{{ currentWeekSummary.completedKm.toFixed(1) }} km</strong></span>
                                    <span class="text-rl-border hidden sm:inline">•</span>
                                    <span>Sisa: <strong class="text-rl-text font-mono">@{{ currentWeekSummary.remainingKm.toFixed(1) }} km</strong></span>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 w-full md:w-56 shrink-0 pt-2 md:pt-0 border-t md:border-t-0 border-rl-border">
                            <div class="flex-1">
                                <div class="flex justify-between items-center text-[10px] font-mono mb-1">
                                    <span class="text-rl-muted">Target Tercapai</span>
                                    <span class="font-bold text-rl-accent">@{{ currentWeekSummary.percent }}%</span>
                                </div>
                                <div class="w-full h-1.5 bg-rl-surface rounded-sm overflow-hidden border border-rl-border">
                                    <div class="h-full bg-rl-accent transition-all duration-500 rounded-sm" :style="{ width: Math.min(100, currentWeekSummary.percent) + '%' }"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div id="calendar"></div>
                </div>
            </div>

            <div class="space-y-6">
                <!-- Plan List moved to sidebar for better UX -->
                <div class="glass-panel-orange rounded-lg p-4 md:p-6" id="runner-plans-section" :class="activeMobileTab === 'calendar' ? 'block' : 'hidden lg:block'">
                    <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-4 gap-3">
                        <div>
                            <h3 class="text-rl-text font-bold text-lg tracking-tight font-display">Plan List</h3>
                            <p class="text-[11px] text-rl-muted uppercase tracking-wider font-mono">Workout Schedule</p>
                        </div>
                        <div class="flex gap-1.5 overflow-x-auto w-full sm:w-auto pb-1 no-scrollbar">
                            <button v-for="f in ['unfinished', 'all']" :key="f" 
                                    :class="[filter===f?'bg-rl-accent text-rl-accent-fg border-transparent':'bg-rl-surface-2 text-rl-muted border-rl-border hover:text-rl-text']" 
                                    class="px-2.5 py-1 rounded border text-[11px] font-bold uppercase transition" 
                                    @click="setFilter(f)">@{{ f }}</button>
                        </div>
                    </div>
                    
                    <div v-if="plansLoading" class="p-6 text-center text-slate-400">
                        <div class="animate-spin inline-block w-5 h-5 border-2 border-neon border-t-transparent rounded-full mb-2"></div>
                        <p class="text-[10px] uppercase font-mono">Loading plans...</p>
                    </div>
                    <div v-else-if="plans.length === 0" class="p-6 text-center text-slate-500 text-xs italic">No workout plans found.</div>
                    <div v-else class="space-y-3">
                        <div v-for="plan in displayedPlans" :key="plan.id || plan.date+plan.enrollment_id" 
                             class="p-3 rounded-md border flex flex-col gap-2 relative overflow-hidden group hover:border-rl-accent transition"
                             :class="plan.is_locked ? 'bg-rl-surface border-rl-border opacity-90' : 'bg-rl-surface-2 border-rl-border'">
                            
                            <!-- Card Header (Date & Status) separated by divider -->
                            <div class="flex justify-between items-center pb-2 border-b border-rl-border">
                                <div class="flex items-center gap-1.5">
                                    <span class="text-[10px] font-extrabold uppercase tracking-wider" :class="plan.is_locked ? 'text-rl-muted' : 'text-rl-accent'">@{{ dayName(plan.date) }}</span>
                                    <span class="text-[10px] text-rl-muted font-mono">@{{ formatDate(plan.date) }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <button v-if="!plan.is_locked && ((plan.source === 'custom' || plan.workout_id) || (plan.enrollment_id && plan.session_day))"
                                            class="text-[10px] text-rl-muted hover:text-red-500 p-0.5 rounded transition cursor-pointer"
                                            title="Hapus workout ini"
                                            aria-label="Hapus workout"
                                            @click.stop="deleteWorkout(plan)">
                                        <i class="fa-solid fa-xmark"></i>
                                    </button>
                                    <span v-if="plan.is_locked" class="text-[10px] font-mono text-rl-muted font-medium uppercase">Terkunci</span>
                                    <span v-else class="text-[9px] font-bold px-1.5 py-0.5 rounded border uppercase" :class="[plan.status === 'completed' || plan.status === 'imported' ? 'bg-green-500/15 text-green-600 border-green-500/30' : (plan.status === 'started' ? 'bg-amber-500/15 text-amber-600 border-amber-500/30' : 'bg-red-500/15 text-red-500 border-red-500/30')]">
                                        @{{ statusText(plan.status) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Card Body (Activity Content) -->
                            <div class="space-y-1">
                                <h4 class="font-bold text-xs md:text-sm leading-tight transition line-clamp-1 truncate cursor-pointer" 
                                    :class="plan.is_locked ? 'text-rl-secondary hover:text-rl-text' : 'text-rl-text hover:text-rl-accent'"
                                    :title="plan.description ? plan.description.split('\n')[0] : (plan.program_title || 'Workout Session')"
                                    @click="showPlanDetail(plan)">
                                    @{{ plan.description ? truncatePlanDesc(plan.description, 45) : (plan.program_title || 'Workout Session') }}
                                </h4>

                                <div class="flex items-center gap-2">
                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold tracking-wider border bg-rl-surface text-rl-secondary border-rl-border">
                                        @{{ plan.type === 'custom_workout' ? activityLabel(plan.activity_type || 'Custom') : activityLabel(plan.type || 'Workout') }}
                                    </span>
                                    <span class="text-[11px] font-mono text-rl-muted">@{{ plan.distance ? plan.distance + ' km' : (plan.duration || '-') }}</span>
                                </div>
                            </div>

                            <!-- Card Footer Button -->
                            <button v-if="plan.is_locked" class="w-full mt-1.5 py-1.5 rounded bg-rl-surface hover:border-rl-accent text-rl-secondary hover:text-rl-text text-[11px] font-semibold border border-rl-border flex items-center justify-center transition cursor-pointer" @click.stop="showPlanDetail(plan)">
                                Buka Akses Sesi
                            </button>
                            <div v-else-if="plan.status==='pending'" class="grid grid-cols-2 gap-1.5 mt-1">
                                <button class="py-1.5 rounded bg-rl-surface text-rl-secondary text-[10px] font-bold hover:text-rl-text transition border border-rl-border flex items-center justify-center" @click.stop="updateSessionStatus(plan,'started')">
                                    START
                                </button>
                                <button class="py-1.5 rounded bg-rl-accent text-rl-accent-fg text-[10px] font-extrabold hover:opacity-90 transition flex items-center justify-center shadow-sm" @click.stop="updateSessionStatus(plan,'completed')">
                                    FINISH
                                </button>
                            </div>
                        </div>
                        
                        <button v-if="canLoadMore" 
                                class="w-full py-1.5 rounded bg-rl-surface-2 border border-rl-border text-rl-secondary text-[11px] font-bold hover:text-rl-text transition uppercase tracking-wider"
                                @click="loadMorePlans">
                            Load More (@{{ plans.length - displayedPlans.length }} left)
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showDetailModal" class="fixed inset-0 z-[1050] overflow-y-auto flex items-center justify-center p-3 sm:p-4 md:p-6">
            <div class="fixed inset-0 bg-black/75" @click="closeDetail"></div>
            <!-- Dynamic Modal Width & Bounded Height for Smooth Internal Scrolling -->
            <div class="relative z-10 w-full rounded-lg p-0 border border-rl-border overflow-hidden transition-all duration-300 my-auto shadow-2xl bg-rl-surface text-rl-text flex flex-col min-h-0"
                 :style="detail.type === 'strength' ? 'max-width: 680px; width: 100%; max-height: 88vh; height: 88vh;' : ((detail.session?.is_locked || detail.is_locked) ? 'max-width: 720px; width: 100%; max-height: 90vh; height: auto;' : 'max-width: min(94vw, 1200px); width: 100%; max-height: 90vh; height: 90vh;')">
                
                <!-- STRENGTH TRAINING UI -->
                <div v-if="detail.type === 'strength'" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    <!-- Header with Hero Image/Gradient -->
                    <div class="rl-keep-dark relative h-28 bg-slate-900 flex items-end p-4 overflow-hidden">
                        <div class="absolute inset-0 opacity-30 bg-[url('https://images.unsplash.com/photo-1517836357463-d25dfeac3438?auto=format&fit=crop&q=80')] bg-cover bg-center"></div>
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-900/60 to-transparent"></div>
                        
                        <div class="relative z-10 w-full flex justify-between items-end">
                            <div>
                                <div class="flex items-center flex-wrap gap-1.5 mb-1">
                                    <span class="px-1.5 py-0.5 rounded bg-purple-600 text-[10px] text-white uppercase tracking-wide font-bold">Strength</span>
                                    <span class="text-[11px] text-slate-300">@{{ detail.duration || '45 min' }}</span>
                                    <span class="inline-flex items-center gap-1 bg-slate-950/80 border border-slate-800 rounded px-1.5 py-0.5 text-[10px] font-mono font-bold uppercase text-white">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="statusDotClass(detail.status)"></span>
                                        <span :class="statusClass(detail.status)">@{{ statusText(detail.status) }}</span>
                                    </span>
                                </div>
                                <h2 class="text-sm md:text-base font-bold text-white leading-tight font-display">@{{ detailTitle }}</h2>
                            </div>
                            <button class="w-7 h-7 rounded bg-slate-900/80 border border-slate-700 hover:bg-slate-800 flex items-center justify-center text-white transition text-xs" @click="closeDetail" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                    </div>

                    <!-- Body: Scrollable Content -->
                    <div class="flex-1 min-h-0 overflow-y-auto p-4 space-y-4 custom-scrollbar">
                        <!-- Overview Stats -->
                        <div class="grid grid-cols-3 gap-2.5">
                            <div class="bg-slate-800/50 rounded-[6px] p-2.5 border border-slate-700/50">
                                <div class="text-[9px] text-slate-500 uppercase font-mono">Focus</div>
                                <div class="text-xs font-bold text-white">@{{ detail.strength?.category || 'Full Body' }}</div>
                            </div>
                            <div class="bg-slate-800/50 rounded-[6px] p-2.5 border border-slate-700/50">
                                <div class="text-[9px] text-slate-500 uppercase font-mono">Difficulty</div>
                                <div class="text-xs font-bold text-white capitalize">@{{ detail.difficulty || 'Moderate' }}</div>
                            </div>
                            <div class="bg-slate-800/50 rounded-[6px] p-2.5 border border-slate-700/50">
                                <div class="text-[9px] text-slate-500 uppercase font-mono">Exercises</div>
                                <div class="text-xs font-bold text-white">@{{ countExercises(detail) }} Moves</div>
                            </div>
                        </div>

                        <!-- Exercise List (Playlist) -->
                        <div>
                            <h3 class="text-xs font-bold text-white mb-2.5 flex items-center gap-1.5">
                                <i class="fa-solid fa-clipboard-list text-neon mr-1"></i> Workout Plan
                            </h3>
                            <div class="space-y-2">
                                <div v-for="(exercise, idx) in parseStrengthExercises(detail)" :key="idx" 
                                     class="group flex items-center gap-3 p-2.5 rounded-[6px] bg-slate-800/40 border border-slate-700 hover:bg-slate-800 transition cursor-pointer"
                                     @click="previewExercise(exercise)">
                                    <!-- Thumbnail Placeholder / Media Preview -->
                                    <div class="w-12 h-12 rounded-[4px] bg-slate-900 border border-slate-700 flex-shrink-0 overflow-hidden relative">
                                        <template v-if="exercise.media_url">
                                            <video v-if="exercise.media_type === 'video'" :src="exercise.media_url" autoplay loop muted class="w-full h-full object-cover"></video>
                                            <img v-else :src="exercise.media_url" class="w-full h-full object-cover" :alt="exercise.name">
                                        </template>
                                        <div v-else class="absolute inset-0 flex items-center justify-center text-xl group-hover:scale-110 transition" v-html="getExerciseIcon(exercise.name)">
                                        </div>
                                    </div>
                                    
                                    <div class="flex-grow">
                                        <div class="text-xs font-bold text-white">@{{ exercise.name }}</div>
                                        <div class="text-[10px] text-slate-400 mt-0.5">@{{ exercise.sets }} Sets • @{{ exercise.reps }} Reps</div>
                                        <div v-if="exercise.notes" class="text-[9px] text-slate-500 italic mt-0.5">"@{{ exercise.notes }}"</div>
                                    </div>

                                    <div class="w-6 h-6 rounded-[4px] border border-slate-600 flex items-center justify-center text-slate-400 text-xs group-hover:border-brand-500 group-hover:text-brand-400 transition">
                                        <i class="fa-solid fa-play text-[10px]"></i>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Equipment -->
                        <div v-if="detail.strength?.equipment || detail.description?.includes('Equipment')" class="text-[11px] text-slate-400 bg-slate-900/50 p-2.5 rounded-[6px] border border-slate-800">
                            <span class="font-bold text-slate-300 font-mono">EQUIPMENT:</span> @{{ detail.strength?.equipment || 'Dumbbells, Mat' }}
                        </div>

                        <div v-if="showGuidedPlayer" class="rounded-[6px] border border-brand-500/20 bg-slate-900/90 p-3">
                            <div class="flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="text-[9px] font-bold uppercase tracking-widest text-brand-400">Guided Workout</div>
                                    <div class="text-xs font-bold text-white truncate">
                                        @{{ currentExercise ? currentExercise.name : 'Workout' }}
                                    </div>
                                </div>
                                <button type="button" class="px-2.5 py-1.5 rounded-[4px] bg-slate-900 border border-slate-700 text-slate-200 text-[10px] font-bold hover:border-brand-500/40 transition" @click="exitGuidedWorkout">Exit</button>
                            </div>

                            <!-- Media Display Box -->
                            <div v-if="currentExercise && (currentExercise.media_url || currentExercise.instructions)" class="my-2.5 p-2 rounded-lg bg-slate-950/80 border border-slate-800 space-y-2">
                                <div v-if="currentExercise.media_url" class="w-full h-40 rounded-md overflow-hidden bg-black flex items-center justify-center border border-slate-800">
                                    <video v-if="currentExercise.media_type === 'video'" :src="currentExercise.media_url" autoplay loop muted class="w-full h-full object-contain"></video>
                                    <img v-else :src="currentExercise.media_url" class="w-full h-full object-contain" :alt="currentExercise.name">
                                </div>
                                <div v-if="currentExercise.instructions" class="text-[10px] text-slate-300 leading-relaxed bg-slate-900/60 p-2 rounded border border-slate-800">
                                    <span class="font-bold text-brand-400">Panduan Form:</span> @{{ currentExercise.instructions }}
                                </div>
                            </div>

                            <div v-if="!currentExercise" class="mt-2 text-[11px] text-slate-400">Workout plan belum punya exercise.</div>

                            <div v-else class="mt-2.5 grid grid-cols-2 gap-2.5">
                                <div class="bg-slate-900/40 border border-slate-700/60 rounded-[6px] p-2">
                                    <div class="text-[9px] text-slate-500 uppercase font-mono">Progress</div>
                                    <div class="text-xs font-bold text-white">@{{ currentExerciseIndex + 1 }} / @{{ guidedExercises.length }}</div>
                                </div>
                                <div class="bg-slate-900/40 border border-slate-700/60 rounded-[6px] p-2">
                                    <div class="text-[9px] text-slate-500 uppercase font-mono">Timer</div>
                                    <div class="text-xs font-bold text-white">@{{ formatTimer(timerSeconds) }}</div>
                                </div>
                            </div>

                            <div v-if="currentExercise" class="mt-2 text-[10px] text-slate-400">
                                <span>@{{ currentExercise.sets }} sets</span>
                                <span class="text-slate-600 font-mono mx-1.5">•</span>
                                <span>@{{ currentExercise.reps }} reps</span>
                            </div>

                            <div class="mt-3 grid grid-cols-4 gap-1.5">
                                <button type="button" class="py-1.5 rounded bg-rl-surface-2 border border-rl-border text-rl-text text-[11px] font-bold hover:border-rl-accent transition" @click="prevExercise">Prev</button>
                                <button type="button" class="py-1.5 rounded bg-rl-accent text-rl-accent-fg text-[11px] font-bold hover:opacity-90 transition" @click="togglePlay">@{{ isPlaying ? 'Pause' : 'Play' }}</button>
                                <button type="button" class="py-1.5 rounded bg-rl-surface-2 border border-rl-border text-rl-text text-[11px] font-bold hover:border-rl-accent transition" @click="nextExercise">Next</button>
                                <button type="button" class="py-1.5 rounded bg-rl-surface-2 border border-rl-border text-rl-text text-[11px] font-bold hover:border-rl-accent transition" @click="resetTimer">Reset</button>
                            </div>

                            <div class="mt-2 grid grid-cols-2 gap-2">
                                <button type="button" class="py-1.5 rounded bg-rl-surface-2 text-rl-secondary text-[11px] font-bold hover:text-rl-text transition border border-rl-border" @click="stopGuidedWorkout">Stop</button>
                                <button type="button" class="py-1.5 rounded bg-green-600 text-white text-[11px] font-bold hover:opacity-90 transition" @click="finishGuidedWorkout">Finish</button>
                            </div>
                        </div>
                    </div>

                    <!-- Footer: Action -->
                    <div class="p-3 border-t border-rl-border bg-rl-surface">
                        <button v-if="detail.status === 'completed'" type="button" disabled class="w-full py-2.5 rounded-md bg-rl-surface-2 text-rl-muted font-bold text-xs uppercase tracking-wider border border-rl-border">
                            Completed
                        </button>
                        <div v-else class="grid grid-cols-2 gap-2">
                            <button type="button" class="w-full py-2.5 rounded-md bg-rl-surface-2 hover:border-rl-accent text-rl-text font-bold text-xs uppercase tracking-wider border border-rl-border transition flex items-center justify-center"
                                    @click="startGuidedWorkout(detail)">
                                <span>@{{ detail.status === 'started' ? 'Resume Workout' : 'Start Guided' }}</span>
                            </button>
                            <button type="button" class="w-full py-2.5 rounded-md bg-rl-accent hover:opacity-90 text-rl-accent-fg font-extrabold text-xs uppercase tracking-wider shadow-sm transition flex items-center justify-center"
                                    @click="finishGuidedWorkout">
                                <span>Finish Activity</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- STANDARD RUNNING/OTHER UI (Existing) -->
                <div v-else class="flex flex-col flex-1 min-h-0 overflow-hidden">
                    <!-- Locked Session UI -->
                    <div v-if="detail.session?.is_locked || detail.is_locked" class="flex flex-col flex-1 min-h-0 overflow-hidden">
                        <!-- Pinned Modal Header Bar -->
                        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-800 bg-slate-900 shrink-0">
                            <div class="flex items-center gap-2 text-xs">
                                <span class="text-white font-bold">Sesi Fase Lanjutan</span>
                                <span class="text-slate-500">•</span>
                                <span class="text-slate-400 font-mono">Minggu @{{ firstLockedWeek }}+</span>
                                <span v-if="detail.date_formatted || detail.date" class="text-slate-500 font-mono hidden sm:inline">• @{{ detail.date_formatted || formatDate(detail.date) }}</span>
                            </div>
                            <button class="w-8 h-8 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white flex items-center justify-center transition text-sm font-bold shrink-0 ml-2 cursor-pointer" 
                                    @click="closeDetail" 
                                    title="Tutup">
                                ✕
                            </button>
                        </div>

                        <!-- Scrollable Body -->
                        <div class="flex-1 min-h-0 overflow-y-auto p-5 md:p-6 custom-scrollbar space-y-4">
                            <!-- Info Context -->
                            <div class="space-y-1">
                                <h3 class="text-lg font-bold text-white tracking-tight" style="font-family: 'Inter Tight', 'Sora', sans-serif;">
                                    Buka Fase Lanjutan Program Lari
                                </h3>
                                <p class="text-xs text-slate-300 leading-relaxed">
                                    Jadwal aktif di kalender saat ini mencakup <strong class="text-white">Minggu 1 s/d @{{ firstLockedWeek - 1 }}</strong>. Sesi pada tanggal ini berada di fase lanjutan (<strong class="text-white">Minggu @{{ firstLockedWeek }} ke atas</strong>). Buka seluruh sesi tersisa dengan kontribusi sukarela atau kode promo event.
                                </p>
                            </div>

                            <!-- Contribution & Promo Form Box -->
                            <div class="p-4 md:p-5 rounded-md bg-slate-950 border border-slate-800 space-y-3.5">
                                <!-- Preset Nominal Chips & Slider -->
                                <div>
                                    <div class="flex items-center justify-between mb-2 text-xs">
                                        <span class="font-semibold text-slate-300">Dukungan / Kontribusi Sukarela</span>
                                        <span class="font-mono text-white font-bold text-base">
                                            Rp @{{ (parseInt(donationAmount) || 25000).toLocaleString('id-ID') }}
                                        </span>
                                    </div>
                                    
                                    <div class="grid grid-cols-3 gap-2 mb-2.5">
                                        <button type="button" 
                                                @click="donationAmount = 15000" 
                                                :class="donationAmount == 15000 ? 'bg-neon text-slate-950 font-bold border-neon' : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700'"
                                                class="py-2 px-2 rounded-md border text-xs text-center transition cursor-pointer">
                                            Rp 15.000
                                        </button>
                                        <button type="button" 
                                                @click="donationAmount = 25000" 
                                                :class="donationAmount == 25000 ? 'bg-neon text-slate-950 font-bold border-neon' : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700'"
                                                class="py-2 px-2 rounded-md border text-xs text-center transition cursor-pointer">
                                            Rp 25.000 <span class="text-[9px] block opacity-80">Rekomendasi</span>
                                        </button>
                                        <button type="button" 
                                                @click="donationAmount = 50000" 
                                                :class="donationAmount == 50000 ? 'bg-neon text-slate-950 font-bold border-neon' : 'bg-slate-900 text-slate-300 border-slate-800 hover:border-slate-700'"
                                                class="py-2 px-2 rounded-md border text-xs text-center transition cursor-pointer">
                                            Rp 50.000
                                        </button>
                                    </div>

                                    <input v-model.number="donationAmount" type="range" min="10000" max="250000" step="5000" 
                                           class="w-full h-1.5 bg-slate-800 rounded appearance-none cursor-pointer accent-[#B8FF00]">
                                    <div class="flex justify-between text-[10px] text-slate-500 font-mono mt-1">
                                        <span>Min Rp 10.000</span>
                                        <span>Max Rp 250.000</span>
                                    </div>
                                </div>

                                <!-- Promo Code Input -->
                                <div class="pt-3 border-t border-rl-border">
                                    <label class="block text-xs font-semibold text-slate-400 mb-1.5">
                                        Punya Kode Promo atau Terdaftar di Event Lari?
                                    </label>
                                    <div class="flex gap-2">
                                        <input v-model="promoCode" type="text" placeholder="Masukkan Kode / No HP Event" 
                                               class="flex-1 bg-slate-900 border border-slate-700 rounded-md px-3 py-2 text-xs text-white focus:outline-none focus:border-slate-500 font-mono"
                                               :class="{'border-slate-600': promoApplied, 'border-rose-500': promoError}">
                                        <button v-if="!promoApplied" 
                                                type="button"
                                                @click="applyPromo" 
                                                :disabled="checkingPromo || !promoCode"
                                                class="px-4 py-2 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-200 text-xs font-semibold border border-slate-700 transition cursor-pointer disabled:opacity-50">
                                            @{{ checkingPromo ? 'Cek...' : 'Terapkan' }}
                                        </button>
                                    </div>
                                    <p v-if="promoError" class="text-xs text-rose-400 mt-1">@{{ promoError }}</p>
                                    <p v-if="promoApplied" class="text-xs text-slate-200 mt-1 font-semibold">Kode promo aktif. Akses fase lanjutan dapat dibuka gratis.</p>
                                </div>

                                <!-- Action Button -->
                                <button type="button"
                                        @click="handleUnlockAction" 
                                        :disabled="donationLoading || checkingPromo" 
                                        class="w-full py-3 px-4 rounded-md bg-rl-accent hover:opacity-90 text-rl-accent-fg font-bold text-xs uppercase tracking-wider transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-50 shadow-sm">
                                    <span v-if="!donationLoading">
                                        @{{ promoApplied ? 'Buka Akses Penuh Sekarang (Gratis)' : 'Buka Akses Penuh (Rp ' + (parseInt(donationAmount) || 25000).toLocaleString('id-ID') + ')' }}
                                    </span>
                                    <span v-else class="flex items-center gap-2">
                                        <svg class="animate-spin h-4 w-4 text-slate-950" fill="none" viewBox="0 0 24 24">
                                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                        </svg>
                                        Memproses Transaksi...
                                    </span>
                                </button>
                                <div class="text-center text-[10px] text-slate-500 font-mono">
                                    Didukung Midtrans Payment Gateway (QRIS, GoPay, Bank Transfer)
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Active Workout Detail UI (Spacious 2-Columns on lg+) -->
                    <div v-else class="flex flex-col flex-1 min-h-0 overflow-hidden">
                        <!-- Pinned Modal Header Bar -->
                        <div class="flex items-center justify-between px-5 py-3.5 border-b border-slate-800 bg-slate-900 shrink-0">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="px-2.5 py-1 rounded bg-slate-800 border border-slate-700 text-xs font-semibold text-white tracking-wider uppercase font-mono shrink-0">
                                    @{{ activityLabel(detail.type) }}
                                </span>
                                <div class="flex items-center gap-2 bg-slate-950 border border-slate-800 rounded px-2.5 py-1 shrink-0">
                                    <span class="w-2 h-2 rounded-full" :class="statusDotClass(detail.status)"></span>
                                    <span class="text-xs font-mono text-slate-400">Status:</span>
                                    <span class="text-xs font-mono font-bold uppercase" :class="statusClass(detail.status)">@{{ statusText(detail.status) }}</span>
                                </div>
                                <span class="text-xs font-mono text-slate-400 hidden sm:inline-block truncate ml-1">@{{ detail.date_formatted || formatDate(detail.date) }}</span>
                            </div>
                            <button class="w-8 h-8 rounded-md bg-slate-800 hover:bg-slate-700 text-slate-300 hover:text-white flex items-center justify-center transition text-sm font-bold shrink-0 ml-2" @click="closeDetail" title="Tutup">✕</button>
                        </div>

                        <!-- Scrollable Body with Clean Telemetry HUD & 2-Column Blueprint -->
                        <div class="flex-1 min-h-0 overflow-y-auto p-5 md:p-6 custom-scrollbar space-y-5">
                            
                            <!-- Session Title Header -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="text-xs font-mono text-slate-400 uppercase tracking-widest font-semibold">@{{ detailTitle }}</span>
                                    <span class="text-xs font-mono text-slate-400 sm:hidden">@{{ detail.date_formatted || formatDate(detail.date) }}</span>
                                </div>
                                <h2 class="text-xl md:text-2xl font-extrabold text-white tracking-tight leading-snug" style="font-family: 'Inter Tight', 'Sora', sans-serif; letter-spacing: -0.03em;">
                                    @{{ detail.session?.title || detail.workout_structure?.race_name || 'Workout Session' }}
                                </h2>
                            </div>

                            <!-- 4-Stat Athletic Telemetry HUD -->
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                                <!-- Distance -->
                                <div class="p-3.5 rounded-lg bg-slate-950 border border-slate-800">
                                    <div class="text-[10px] text-slate-400 font-mono uppercase tracking-wider font-semibold">Distance</div>
                                    <div class="text-lg md:text-xl font-bold font-mono text-white mt-0.5 tabular-nums">
                                        <template v-if="detail.distance && String(detail.type || '').toLowerCase() !== 'rest' && String(detail.type || '').toLowerCase() !== 'rest_day'">
                                            @{{ detail.distance }} <span class="text-xs text-slate-400 font-normal">km</span>
                                        </template>
                                        <template v-else>
                                            <span class="text-xs text-slate-400 font-normal">Rest Day</span>
                                        </template>
                                    </div>
                                </div>

                                <!-- Target Pace -->
                                <div class="p-3.5 rounded-lg bg-slate-950 border border-slate-800">
                                    <div class="text-[10px] text-slate-400 font-mono uppercase tracking-wider font-semibold">Target Pace</div>
                                    <div class="text-lg md:text-xl font-bold font-mono text-neon mt-0.5 tabular-nums">
                                        @{{ displayPace || '-' }}
                                    </div>
                                </div>

                                <!-- Duration -->
                                <div class="p-3.5 rounded-lg bg-slate-950 border border-slate-800">
                                    <div class="text-[10px] text-slate-400 font-mono uppercase tracking-wider font-semibold">Duration</div>
                                    <div class="text-lg md:text-xl font-bold font-mono text-white mt-0.5 tabular-nums">
                                        @{{ detail.duration || '-' }}
                                    </div>
                                </div>

                                <!-- Intensity / Difficulty -->
                                <div class="p-3.5 rounded-lg bg-slate-950 border border-slate-800">
                                    <div class="text-[10px] text-slate-400 font-mono uppercase tracking-wider font-semibold">Intensity</div>
                                    <div class="text-base md:text-lg font-bold text-white mt-1 capitalize truncate">
                                        @{{ (detail.program_difficulty || detail.difficulty || '').toUpperCase() || 'MODERATE' }}
                                    </div>
                                </div>
                            </div>

                            <!-- 2-COLUMN GRID (Spacious 12-column layout on lg+) -->
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 lg:gap-6 items-start">
                                
                                <!-- LEFT COLUMN: Instruksi, Fisiologi & Langkah Sesi (lg:col-span-7) -->
                                <div class="lg:col-span-7 space-y-5">
                                    <!-- Deskripsi Aktivitas (Clean, High-Contrast Typography, No AI Clichés) -->
                                    <div v-if="detail.description" class="bg-slate-900 border border-slate-800 rounded-lg p-5 shadow-sm space-y-3">
                                        <div class="flex items-center justify-between pb-2.5 border-b border-slate-800">
                                            <h3 class="text-xs font-bold text-white uppercase tracking-wider font-mono">Instruksi & Struktur Latihan</h3>
                                            <span class="text-[11px] text-slate-400 font-mono">Blueprint</span>
                                        </div>
                                        <div class="text-sm text-slate-200 leading-relaxed font-normal whitespace-pre-line">
                                            @{{ detail.description }}
                                        </div>
                                    </div>

                                    <!-- Panduan Khusus Ambang Laktat (LT1 & LT2) -->
                                    <div v-if="sessionLtGuide" class="bg-slate-900 border border-slate-800 rounded-lg p-5 shadow-sm space-y-3.5">
                                        <div class="flex items-center justify-between pb-2.5 border-b border-slate-800">
                                            <div>
                                                <h3 class="text-xs font-bold text-white uppercase tracking-wider font-mono">
                                                    Panduan Ambang Laktat (@{{ sessionLtGuide.isPm ? 'Sore / LT2' : (sessionLtGuide.isAm ? 'Pagi / LT1' : 'LT1 & LT2') }})
                                                </h3>
                                                <span class="text-[10px] text-slate-400 block font-normal mt-0.5">@{{ sessionLtGuide.sessionRole }}</span>
                                            </div>
                                            <span class="text-[10px] px-2 py-0.5 rounded font-mono font-bold uppercase"
                                                  :class="sessionLtGuide.isPm ? 'bg-amber-500/10 text-amber-600 border border-amber-500/30' : 'bg-rl-surface-2 text-rl-accent border border-rl-border'">
                                                @{{ sessionLtGuide.isPm ? 'Target LT2 / T' : 'Target LT1' }}
                                            </span>
                                        </div>

                                        <!-- If PM session: Show LT2 first as PRIMARY target -->
                                        <template v-if="sessionLtGuide.isPm">
                                            <!-- Primary LT2 Target -->
                                            <div v-if="sessionLtGuide.lt2" class="p-3 rounded-md bg-amber-500/10 border border-amber-500/30 space-y-1">
                                                <div class="flex items-center justify-between">
                                                    <div class="text-[10px] text-amber-600 font-mono font-bold uppercase tracking-wider">Target Utama Sesi Sore (LT2 / MLSS)</div>
                                                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-600 font-mono font-bold">Utama</span>
                                                </div>
                                                <div class="text-xs text-rl-text leading-relaxed font-normal">@{{ sessionLtGuide.lt2 }}</div>
                                            </div>
                                            <!-- Reference LT1 -->
                                            <div v-if="sessionLtGuide.lt1" class="p-2.5 rounded-md bg-rl-surface-2 border border-rl-border space-y-1">
                                                <div class="text-[10px] text-rl-muted font-mono uppercase tracking-wider">Referensi Batas Bawah (LT1)</div>
                                                <div class="text-xs text-rl-secondary leading-relaxed font-normal">@{{ sessionLtGuide.lt1 }}</div>
                                            </div>
                                        </template>

                                        <!-- If AM session: Show LT1 first as PRIMARY target -->
                                        <template v-else-if="sessionLtGuide.isAm">
                                            <!-- Primary LT1 Target -->
                                            <div v-if="sessionLtGuide.lt1" class="p-3 rounded-md bg-rl-surface-2 border border-rl-accent space-y-1">
                                                <div class="flex items-center justify-between">
                                                    <div class="text-[10px] text-rl-accent font-mono font-bold uppercase tracking-wider">Target Utama Sesi Pagi (Sub-Threshold / LT1)</div>
                                                    <span class="text-[9px] px-1.5 py-0.5 rounded bg-rl-accent text-rl-accent-fg font-mono font-bold">Utama</span>
                                                </div>
                                                <div class="text-xs text-rl-text leading-relaxed font-normal">@{{ sessionLtGuide.lt1 }}</div>
                                            </div>
                                            <!-- Ceiling LT2 -->
                                            <div v-if="sessionLtGuide.lt2" class="p-2.5 rounded-md bg-rl-surface-2 border border-rl-border space-y-1">
                                                <div class="text-[10px] text-rl-muted font-mono uppercase tracking-wider">Batas Maksimal (Jangan Lewati LT2)</div>
                                                <div class="text-xs text-rl-secondary leading-relaxed font-normal">@{{ sessionLtGuide.lt2 }}</div>
                                            </div>
                                        </template>

                                        <!-- Generic Fallback if not specifically AM or PM -->
                                        <template v-else>
                                            <div v-if="sessionLtGuide.lt1" class="p-3 rounded-md bg-rl-surface-2 border border-rl-border space-y-1">
                                                <div class="text-[10px] text-rl-accent font-mono font-bold uppercase tracking-wider">Batas Ambang LT1 (Aerobic Threshold)</div>
                                                <div class="text-xs text-rl-secondary leading-relaxed font-normal">@{{ sessionLtGuide.lt1 }}</div>
                                            </div>
                                            <div v-if="sessionLtGuide.lt2" class="p-3 rounded-md bg-rl-surface-2 border border-rl-border space-y-1">
                                                <div class="text-[10px] text-amber-600 font-mono font-bold uppercase tracking-wider">Batas Ambang LT2 (Anaerobic / MLSS)</div>
                                                <div class="text-xs text-rl-secondary leading-relaxed font-normal">@{{ sessionLtGuide.lt2 }}</div>
                                            </div>
                                        </template>

                                        <!-- Execution Rule -->
                                        <div v-if="sessionLtGuide.rule" class="p-3 rounded-md bg-slate-950/70 border border-slate-800 space-y-1">
                                            <div class="text-[10px] text-sky-400 font-mono font-bold uppercase tracking-wider">Aturan Eksekusi Laktat</div>
                                            <div class="text-xs text-slate-300 leading-relaxed font-normal">@{{ sessionLtGuide.rule }}</div>
                                        </div>
                                    </div>

                                    <!-- Tujuan & Efek Fisiologis -->
                                    <div v-if="['run', 'easy_run', 'recovery', 'long_run', 'tempo', 'tempo_run', 'sub_threshold', 'threshold', 'lt1', 'lt2', 'interval', 'repetition', 'speed', 'hill', 'hill_repeats', 'strength', 'rest', 'yoga', 'cycling', 'race'].includes(String(detail.type || '').toLowerCase())"
                                         class="bg-slate-900 border border-slate-800 rounded-lg p-5 shadow-sm space-y-3">
                                        <div class="flex items-center justify-between pb-2.5 border-b border-slate-800">
                                            <h3 class="text-xs font-bold text-white uppercase tracking-wider font-mono">Tujuan & Efek Fisiologis</h3>
                                            <span class="text-[11px] text-slate-400 font-mono">Adaptasi</span>
                                        </div>
                                        <div class="space-y-3 text-sm">
                                            <div>
                                                <div class="text-xs font-semibold text-slate-400 font-mono uppercase tracking-wider mb-0.5">Target Sesi Utama</div>
                                                <div class="text-white font-semibold" id="detail-target-dist">@{{ detail.session?.session_name || '-' }}</div>
                                            </div>
                                            <div class="pt-2.5 border-t border-slate-800">
                                                <div class="text-xs font-semibold text-slate-400 font-mono uppercase tracking-wider mb-0.5">Dampak bagi Tubuh</div>
                                                <div class="text-slate-300 leading-relaxed text-xs">@{{ workoutEffectText }}</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Tahapan Sesi Latihan (guidedSteps) -->
                                    <div v-if="guidedSteps.length > 0" class="bg-slate-900 border border-slate-800 rounded-lg p-5 shadow-sm space-y-3">
                                        <div class="flex items-center justify-between pb-2.5 border-b border-slate-800">
                                            <h3 class="text-xs font-bold text-white uppercase tracking-wider font-mono">Tahapan Sesi Latihan</h3>
                                            <div class="text-xs font-mono text-slate-400">@{{ guidedStepsDoneCount }}/@{{ guidedSteps.length }} Selesai</div>
                                        </div>
                                        <!-- Progress Bar -->
                                        <div class="h-1.5 rounded-sm bg-slate-950 border border-slate-800 overflow-hidden">
                                            <div class="h-full bg-neon transition-all duration-300" :style="{ width: guidedStepsProgressPct + '%' }"></div>
                                        </div>
                                        <!-- Interactive Step Checklist -->
                                        <div class="space-y-2 max-h-72 overflow-y-auto custom-scrollbar pr-1">
                                            <button v-for="(step, idx) in guidedSteps" :key="step.id" type="button" 
                                                    class="w-full flex justify-between items-center text-xs p-3 rounded-md border transition text-left"
                                                    :class="guidedStepChecked(step) ? 'bg-rl-surface-2 border-rl-accent' : 'bg-rl-surface border-rl-border hover:border-rl-border-strong'"
                                                    @click="toggleGuidedStep(step)">
                                                <div class="flex items-center gap-3 min-w-0">
                                                    <div class="w-5 h-5 rounded-full border flex items-center justify-center flex-shrink-0 text-xs font-bold transition"
                                                         :class="guidedStepChecked(step) ? 'bg-rl-accent border-rl-accent text-rl-accent-fg' : 'bg-rl-surface-2 border-rl-border text-rl-muted'">
                                                        @{{ guidedStepChecked(step) ? '✓' : '' }}
                                                    </div>
                                                    <div class="min-w-0">
                                                        <div class="flex items-center gap-2">
                                                            <span v-if="step.badge" class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider border"
                                                                  :class="step.badgeClass">@{{ step.badge }}</span>
                                                            <span class="font-bold text-slate-200 truncate">@{{ step.title }}</span>
                                                        </div>
                                                        <div v-if="step.subtitle" class="text-[11px] text-slate-400 truncate mt-0.5">@{{ step.subtitle }}</div>
                                                    </div>
                                                </div>
                                                <div class="text-right flex-shrink-0 pl-3">
                                                    <div v-if="step.valueText" class="text-white font-mono text-xs font-semibold tabular-nums">@{{ step.valueText }}</div>
                                                    <div v-if="step.paceText" class="text-[11px] text-slate-400 font-mono">@{{ step.paceText }}</div>
                                                </div>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Catatan Khusus Pelatih (Notes) -->
                                    <div v-if="detail.notes" class="p-4 bg-amber-950/20 border border-amber-800/60 rounded-lg space-y-1.5">
                                        <div class="text-xs text-amber-400 uppercase font-bold font-mono tracking-wider">Catatan Khusus Pelatih</div>
                                        <div class="text-sm text-slate-200 leading-relaxed font-normal">@{{ detail.notes }}</div>
                                    </div>
                                </div>

                                <!-- RIGHT COLUMN: Eksekusi Latihan, Panduan Pacing & Telemetri (lg:col-span-5) -->
                                <div class="lg:col-span-5 space-y-5">
                                    
                                    <!-- Panel Aksi / Status Laporan Sesi -->
                                    <div v-if="['run', 'easy_run', 'sub_threshold', 'threshold', 'lt1', 'lt2', 'interval', 'tempo', 'tempo_run', 'repetition', 'hill', 'hill_repeats', 'program_session', 'yoga', 'cycling', 'rest', 'race', 'custom_workout'].includes(String(detail.type || '').toLowerCase())"
                                         class="bg-slate-900 border border-slate-800 rounded-lg p-5 shadow-sm space-y-3">
                                        
                                        <!-- Pending state -->
                                        <div v-if="(detail.status === 'pending' || !detail.status) && !showFinishForm" class="space-y-3">
                                            <div class="flex items-center justify-between pb-2.5 border-b border-slate-800">
                                                <h3 class="text-xs font-bold text-white uppercase tracking-wider font-mono">Status & Aksi Latihan</h3>
                                                <span class="text-[11px] text-slate-400 font-mono">Siap Dijalankan</span>
                                            </div>
                                            <div class="grid grid-cols-2 gap-2.5">
                                                <button class="w-full py-2.5 px-3 rounded-md bg-rl-surface-2 hover:border-rl-accent text-rl-text font-bold text-xs border border-rl-border transition uppercase tracking-wider flex items-center justify-center" @click="updateSessionStatus(detail, 'started')">
                                                    Mulai Latihan
                                                </button>
                                                <button class="w-full py-2.5 px-3 rounded-md bg-rl-accent hover:opacity-90 text-rl-accent-fg font-extrabold text-xs transition uppercase tracking-wider shadow-sm flex items-center justify-center" @click="showFinishForm = true">
                                                    Catat Selesai
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Started or Finishing Form state -->
                                        <div v-else-if="detail.status === 'started' || showFinishForm" class="space-y-3">
                                            <div class="flex items-center justify-between pb-2.5 border-b border-rl-border">
                                                <h3 class="text-xs font-bold text-rl-text uppercase tracking-wider font-mono">Lapor Selesai Latihan</h3>
                                                <span class="text-[11px] font-mono font-bold uppercase text-rl-accent">
                                                    @{{ detail.status === 'started' ? 'Sedang Berjalan' : 'Form Laporan' }}
                                                </span>
                                            </div>
                                            <div class="space-y-3 text-xs">
                                                <div>
                                                    <label class="text-xs text-rl-secondary block mb-1 font-semibold">Tautan Aktivitas Strava (Opsional)</label>
                                                    <input type="url" v-model="stravaLinkInput" placeholder="https://www.strava.com/activities/..." class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3.5 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none transition">
                                                </div>
                                                
                                                <!-- RPE & Feeling Input -->
                                                <div class="grid grid-cols-2 gap-2.5">
                                                    <div>
                                                        <label class="text-xs text-rl-secondary block mb-1 font-semibold">RPE Effort (1-10)</label>
                                                        <select v-model="rpeInput" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none transition">
                                                            <option value="">Pilih Skala</option>
                                                            <option value="1">1 - Sangat Ringan</option>
                                                            <option value="3">3 - Ringan / Santai</option>
                                                            <option value="5">5 - Sedang</option>
                                                            <option value="7">7 - Keras (Threshold)</option>
                                                            <option value="9">9 - Sangat Keras</option>
                                                            <option value="10">10 - Maksimal (All-out)</option>
                                                        </select>
                                                    </div>
                                                    <div>
                                                        <label class="text-xs text-rl-secondary block mb-1 font-semibold">Feeling Tubuh</label>
                                                        <select v-model="feelingInput" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none transition">
                                                            <option value="">Pilih Kondisi</option>
                                                            <option value="strong">Bertenaga (Strong)</option>
                                                            <option value="good">Bagus (Good)</option>
                                                            <option value="average">Biasa Saja (Average)</option>
                                                            <option value="weak">Lelah (Weak)</option>
                                                            <option value="terrible">Sakit/Drop (Terrible)</option>
                                                        </select>
                                                    </div>
                                                </div>

                                                <div>
                                                    <label class="text-xs text-rl-secondary block mb-1 font-semibold">Catatan Evaluasi / Keluhan</label>
                                                    <textarea v-model="notesInput" rows="2" placeholder="Bagaimana sesi latihan Anda? Ada kendala atau keluhan otot?" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3.5 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none transition leading-relaxed"></textarea>
                                                </div>

                                                <div class="flex gap-2.5 pt-1">
                                                    <button v-if="detail.status === 'started'" class="w-1/2 py-2.5 rounded-md bg-rl-surface-2 text-rl-secondary font-bold text-xs hover:text-rl-text transition border border-rl-border uppercase tracking-wider" @click="updateSessionStatus(detail, 'pending')">Hentikan</button>
                                                    <button v-else class="w-1/2 py-2.5 rounded-md bg-rl-surface-2 text-rl-secondary font-bold text-xs hover:text-rl-text transition border border-rl-border uppercase tracking-wider" @click="showFinishForm = false">Batal</button>
                                                    <button class="w-1/2 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg font-extrabold text-xs hover:opacity-90 transition uppercase tracking-wider shadow-sm flex items-center justify-center" @click="finishActivityWithLink">Simpan Selesai</button>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Completed state -->
                                        <div v-else-if="detail.status === 'completed'" class="bg-rl-surface-2 border border-rl-border rounded-lg p-4 text-center space-y-1">
                                            <div class="text-xs font-mono text-rl-accent uppercase tracking-wider font-bold">Sesi Selesai</div>
                                            <div class="text-xs text-rl-secondary">Aktivitas tercatat selesai pada @{{ formatDate(detail.completed_at || new Date()) }}</div>
                                        </div>
                                    </div>

                                    <!-- Panduan Teknis Pelatih & Pace Cheat Sheet (Clean Athletic Guidance) -->
                                    <div v-if="['run', 'easy_run', 'recovery', 'long_run', 'tempo', 'tempo_run', 'sub_threshold', 'threshold', 'lt1', 'lt2', 'interval', 'repetition', 'speed', 'hill', 'hill_repeats', 'race'].includes(String(detail.type || '').toLowerCase())"
                                         class="bg-slate-900 border border-slate-800 rounded-lg p-5 shadow-sm space-y-3">
                                        <div class="flex items-center justify-between pb-2.5 border-b border-slate-800">
                                            <h3 class="text-xs font-bold text-white uppercase tracking-wider font-mono">Panduan Teknis Pelatih</h3>
                                            <button v-if="!trainingProfile?.paces?.E && !trainingProfile?.paces?.T && !trainingProfile?.paces?.I" 
                                                    type="button" class="px-2.5 py-1 rounded bg-slate-800 text-slate-200 border border-slate-700 text-[11px] font-bold hover:border-slate-600 transition" @click="openVdotModal">
                                                Set Pace
                                            </button>
                                        </div>

                                        <div class="text-sm text-slate-200 leading-relaxed font-normal">
                                            @{{ aiCoachSummary }}
                                        </div>

                                        <!-- Coaching Cues -->
                                        <div v-if="aiCoachCues.length" class="space-y-2 pt-2 border-t border-slate-800">
                                            <div class="text-xs font-semibold text-slate-400 font-mono uppercase tracking-wider">Fokus Eksekusi (Cues)</div>
                                            <div class="grid grid-cols-1 gap-2">
                                                <div v-for="(c, idx) in aiCoachCues" :key="'cue-' + idx" 
                                                     class="text-xs text-slate-200 bg-slate-950 border border-slate-800 rounded-md p-2.5 leading-relaxed">
                                                    @{{ c }}
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Pace Cheat Sheet -->
                                        <div v-if="trainingProfile?.paces?.E || trainingProfile?.paces?.T || trainingProfile?.paces?.I || trainingProfile?.paces?.R" 
                                             class="space-y-2 pt-2 border-t border-slate-800">
                                            <div class="text-xs font-semibold text-slate-400 font-mono uppercase tracking-wider">Target Pace Personal (VDOT &amp; LT)</div>
                                            <div class="grid grid-cols-2 gap-2">
                                                <div v-if="trainingProfile?.paces?.E" class="rounded-md bg-slate-950 border border-slate-800 p-2.5">
                                                    <div class="text-[10px] text-slate-400 uppercase font-mono">Easy (E) &lt; LT1</div>
                                                    <div class="text-white font-bold font-mono text-xs mt-0.5 tabular-nums">
                                                        <template v-if="trainingProfile?.paces?.E_high && trainingProfile?.paces?.E_low">
                                                            @{{ formatPace(trainingProfile.paces.E_high) }} - @{{ formatPace(trainingProfile.paces.E_low) }}/km
                                                        </template>
                                                        <template v-else>
                                                            @{{ formatPace(trainingProfile.paces.E) }}/km
                                                        </template>
                                                    </div>
                                                </div>
                                                <div v-if="trainingProfile?.paces?.LT1 || (trainingProfile?.paces?.E && trainingProfile?.paces?.M)" class="rounded-md bg-rl-surface-2 border border-rl-border p-2.5">
                                                    <div class="text-[10px] text-rl-accent uppercase font-mono font-bold">LT1 (Aerobic ~2.0 mmol)</div>
                                                    <div class="text-white font-bold font-mono text-xs mt-0.5 tabular-nums">
                                                        @{{ formatPace(trainingProfile.paces?.LT1 || ((Number(trainingProfile.paces.E) + Number(trainingProfile.paces.M)) / 2)) }}/km
                                                    </div>
                                                </div>
                                                <div v-if="trainingProfile?.paces?.M" class="rounded-md bg-slate-950 border border-slate-800 p-2.5">
                                                    <div class="text-[10px] text-sky-400 uppercase font-mono">Marathon (M)</div>
                                                    <div class="text-white font-bold font-mono text-xs mt-0.5 tabular-nums">@{{ formatPace(trainingProfile.paces.M) }}/km</div>
                                                </div>
                                                <div v-if="trainingProfile?.paces?.T || trainingProfile?.paces?.LT2" class="rounded-md bg-slate-950 border border-slate-800 p-2.5">
                                                    <div class="text-[10px] text-amber-400 uppercase font-mono">LT2 / Threshold (T ~4.0 mmol)</div>
                                                    <div class="text-white font-bold font-mono text-xs mt-0.5 tabular-nums">@{{ formatPace(trainingProfile.paces?.LT2 || trainingProfile.paces?.T) }}/km</div>
                                                </div>
                                                <div v-if="trainingProfile?.paces?.I" class="rounded-md bg-slate-950 border border-slate-800 p-2.5">
                                                    <div class="text-[10px] text-orange-400 uppercase font-mono">Interval (I) &gt; LT2</div>
                                                    <div class="text-white font-bold font-mono text-xs mt-0.5 tabular-nums">@{{ formatPace(trainingProfile.paces.I) }}/km</div>
                                                </div>
                                                <div v-if="trainingProfile?.paces?.R" class="rounded-md bg-slate-950 border border-slate-800 p-2.5">
                                                    <div class="text-[10px] text-rose-400 uppercase font-mono">Repetition (R) Speed</div>
                                                    <div class="text-white font-bold font-mono text-xs mt-0.5 tabular-nums">@{{ formatPace(trainingProfile.paces.R) }}/km</div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Data Telemetri & Analisis Strava (Jika Tersedia) -->
                                    <div v-if="stravaDetailsLoading" class="bg-slate-900 border border-slate-800 rounded-lg p-4 text-xs text-slate-300">
                                        Memuat telemetri Strava...
                                    </div>
                                    <div v-else-if="stravaDetailsError" class="bg-red-500/10 border border-red-500/30 rounded-lg p-4 text-xs text-red-500">
                                        @{{ stravaDetailsError }}
                                    </div>
                                    <div v-else-if="detail.strava_metrics" class="space-y-4">
                                        <div class="p-5 rounded-lg bg-slate-900 border border-slate-800 space-y-3">
                                            <div class="flex items-center justify-between pb-2.5 border-b border-slate-800">
                                                <h3 class="text-xs font-bold text-white uppercase tracking-wider font-mono">Telemetri Strava</h3>
                                                <span class="text-[11px] text-slate-400 font-mono">Actual Metrics</span>
                                            </div>
                                            
                                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                                                <div class="flex flex-col items-center justify-center rounded-md bg-slate-950 border border-slate-800 p-2.5 text-center">
                                                    <div class="text-[10px] text-slate-400 uppercase font-mono">Heart Rate</div>
                                                    <div class="text-white font-bold font-mono text-xs mt-0.5 tabular-nums">
                                                        @{{ detail.strava_metrics.average_heartrate ? Math.round(detail.strava_metrics.average_heartrate) : '-' }}
                                                        <span class="text-[10px] text-slate-400 font-normal">avg</span>
                                                    </div>
                                                    <div class="text-[10px] text-slate-400 font-mono">
                                                        max @{{ detail.strava_metrics.max_heartrate ? Math.round(detail.strava_metrics.max_heartrate) : '-' }}
                                                    </div>
                                                </div>
                                                <div class="flex flex-col items-center justify-center rounded-md bg-slate-950 border border-slate-800 p-2.5 text-center">
                                                    <div class="text-[10px] text-slate-400 uppercase font-mono">Cadence</div>
                                                    <div class="text-white font-bold font-mono text-xs mt-0.5 tabular-nums">
                                                        @{{ detail.strava_metrics.average_cadence ? Math.round(detail.strava_metrics.average_cadence) : '-' }}
                                                    </div>
                                                    <div class="text-[10px] text-slate-400 font-mono">spm</div>
                                                </div>
                                                <div class="flex flex-col items-center justify-center rounded-md bg-slate-950 border border-slate-800 p-2.5 text-center">
                                                    <div class="text-[10px] text-slate-400 uppercase font-mono">Avg Pace</div>
                                                    <div class="text-neon font-bold font-mono text-xs mt-0.5 tabular-nums">@{{ detail.strava_metrics.pace ? (detail.strava_metrics.pace + ' /km') : '-' }}</div>
                                                    <div class="text-[10px] text-slate-400">&nbsp;</div>
                                                </div>
                                                <div class="flex flex-col items-center justify-center rounded-md bg-slate-950 border border-slate-800 p-2.5 text-center">
                                                    <div class="text-[10px] text-slate-400 uppercase font-mono">Power</div>
                                                    <div class="text-white font-bold font-mono text-xs mt-0.5 tabular-nums">
                                                        @{{ detail.strava_metrics.average_watts ? Math.round(detail.strava_metrics.average_watts) : '-' }}
                                                    </div>
                                                    <div class="text-[10px] text-slate-400 font-mono">watts</div>
                                                </div>
                                            </div>

                                            <div class="grid grid-cols-3 gap-2 pt-1">
                                                <div class="flex flex-col items-center justify-center rounded-md bg-slate-950 border border-slate-800 p-2 text-center">
                                                    <div class="text-[10px] text-slate-400 uppercase font-mono">Total Time</div>
                                                    <div class="text-white font-bold font-mono text-xs tabular-nums">@{{ detail.strava_metrics.total_time_s ? formatSeconds(detail.strava_metrics.total_time_s) : '-' }}</div>
                                                </div>
                                                <div class="flex flex-col items-center justify-center rounded-md bg-slate-950 border border-slate-800 p-2 text-center">
                                                    <div class="text-[10px] text-slate-400 uppercase font-mono">Moving</div>
                                                    <div class="text-white font-bold font-mono text-xs tabular-nums">@{{ detail.strava_metrics.moving_time_s ? formatSeconds(detail.strava_metrics.moving_time_s) : '-' }}</div>
                                                </div>
                                                <div class="flex flex-col items-center justify-center rounded-md bg-slate-950 border border-slate-800 p-2 text-center">
                                                    <div class="text-[10px] text-slate-400 uppercase font-mono">Paused</div>
                                                    <div class="text-white font-bold font-mono text-xs tabular-nums">@{{ detail.strava_metrics.pause_time_s ? formatSeconds(detail.strava_metrics.pause_time_s) : '-' }}</div>
                                                </div>
                                            </div>

                                            <!-- Pace Distribution -->
                                            <div v-if="detail.strava_pace_zones" class="p-3 rounded-md bg-slate-950 border border-slate-800 space-y-2">
                                                <div class="text-[10px] font-bold text-slate-400 uppercase font-mono tracking-wider">Distribusi Pace</div>
                                                <div class="grid grid-cols-3 gap-2">
                                                    <div class="flex flex-col items-center justify-center rounded bg-slate-900 border border-slate-800 p-2">
                                                        <div class="text-[10px] text-slate-400 font-mono">Easy</div>
                                                        <div class="text-white font-bold font-mono text-xs tabular-nums">@{{ detail.strava_pace_zones.summary.easy }}%</div>
                                                    </div>
                                                    <div class="flex flex-col items-center justify-center rounded bg-slate-900 border border-slate-800 p-2">
                                                        <div class="text-[10px] text-slate-400 font-mono">Tempo</div>
                                                        <div class="text-white font-bold font-mono text-xs tabular-nums">@{{ detail.strava_pace_zones.summary.tempo }}%</div>
                                                    </div>
                                                    <div class="flex flex-col items-center justify-center rounded bg-slate-900 border border-slate-800 p-2">
                                                        <div class="text-[10px] text-slate-400 font-mono">Speed</div>
                                                        <div class="text-white font-bold font-mono text-xs tabular-nums">@{{ detail.strava_pace_zones.summary.speed }}%</div>
                                                    </div>
                                                </div>
                                                <div class="text-[10px] text-slate-400 font-mono text-center pt-1">
                                                    E @{{ detail.strava_pace_zones.zones.E }}% • M @{{ detail.strava_pace_zones.zones.M }}% • T @{{ detail.strava_pace_zones.zones.T }}% • I @{{ detail.strava_pace_zones.zones.I }}% • R @{{ detail.strava_pace_zones.zones.R }}%
                                                </div>
                                            </div>

                                            <!-- HR Distribution -->
                                            <div v-if="detail.strava_hr_zones" class="p-3 rounded-md bg-slate-950 border border-slate-800 space-y-2">
                                                <div class="text-[10px] font-bold text-slate-400 uppercase font-mono tracking-wider">Distribusi Heart Rate</div>
                                                <div class="grid grid-cols-5 gap-1.5">
                                                    <div class="flex flex-col items-center justify-center rounded bg-slate-900 border border-slate-800 p-1.5 text-center">
                                                        <div class="text-[10px] text-slate-400 font-mono">Z1</div>
                                                        <div class="text-white font-bold font-mono text-xs tabular-nums">@{{ detail.strava_hr_zones.Z1 }}%</div>
                                                    </div>
                                                    <div class="flex flex-col items-center justify-center rounded bg-slate-900 border border-slate-800 p-1.5 text-center">
                                                        <div class="text-[10px] text-slate-400 font-mono">Z2</div>
                                                        <div class="text-white font-bold font-mono text-xs tabular-nums">@{{ detail.strava_hr_zones.Z2 }}%</div>
                                                    </div>
                                                    <div class="flex flex-col items-center justify-center rounded bg-slate-900 border border-slate-800 p-1.5 text-center">
                                                        <div class="text-[10px] text-slate-400 font-mono">Z3</div>
                                                        <div class="text-white font-bold font-mono text-xs tabular-nums">@{{ detail.strava_hr_zones.Z3 }}%</div>
                                                    </div>
                                                    <div class="flex flex-col items-center justify-center rounded bg-slate-900 border border-slate-800 p-1.5 text-center">
                                                        <div class="text-[10px] text-slate-400 font-mono">Z4</div>
                                                        <div class="text-white font-bold font-mono text-xs tabular-nums">@{{ detail.strava_hr_zones.Z4 }}%</div>
                                                    </div>
                                                    <div class="flex flex-col items-center justify-center rounded bg-slate-900 border border-slate-800 p-1.5 text-center">
                                                        <div class="text-[10px] text-slate-400 font-mono">Z5</div>
                                                        <div class="text-white font-bold font-mono text-xs tabular-nums">@{{ detail.strava_hr_zones.Z5 }}%</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Analisis Zona Strava -->
                                        <div v-if="detail.strava_zone_analysis || detail.analysis" class="p-5 rounded-lg bg-slate-900 border border-slate-800 space-y-3">
                                            <div v-if="detail.strava_zone_analysis" class="space-y-2">
                                                <div class="text-xs font-bold text-white uppercase font-mono tracking-wider">Analisis Zona & Efek</div>
                                                <div class="text-slate-300 text-xs leading-relaxed">@{{ detail.strava_zone_analysis }}</div>
                                                <div v-if="detail.strava_zone_effect" class="text-xs text-neon font-bold uppercase mt-1">Efek Latihan: <span class="text-white font-medium">@{{ detail.strava_zone_effect }}</span></div>
                                                <div v-if="detail.strava_zone_suggestion" class="pt-2 border-t border-slate-800 text-xs text-amber-400 font-bold uppercase">
                                                    Saran: <span class="text-white font-medium">@{{ detail.strava_zone_suggestion }}</span>
                                                </div>
                                            </div>

                                            <div v-if="detail.analysis" class="space-y-2 pt-2 border-t border-slate-800">
                                                <div class="text-xs font-bold text-white uppercase font-mono tracking-wider">Ringkasan Analisis</div>
                                                <p class="text-slate-300 text-xs leading-relaxed">@{{ detail.analysis }}</p>
                                                <div v-if="detail.suggestion" class="pt-2 border-t border-slate-800">
                                                    <div class="text-xs text-amber-400 font-bold uppercase font-mono">Saran Latihan Berikutnya</div>
                                                    <p class="text-white font-medium text-xs mt-0.5">@{{ detail.suggestion }}</p>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Performance Chart -->
                                        <div v-if="detail.strava_streams && detail.strava_streams.time && detail.strava_streams.time.length > 0" class="p-5 rounded-lg bg-slate-900 border border-slate-800 space-y-3">
                                            <div class="flex items-center justify-between pb-2 border-b border-slate-800">
                                                <h3 class="text-xs font-bold text-white uppercase tracking-wider font-mono">Grafik Performa Sesi</h3>
                                                <button @click="showStravaGraphModal = true" class="p-1.5 bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-white rounded transition text-xs" title="Perbesar Grafik">
                                                    Perbesar
                                                </button>
                                            </div>
                                            <div class="h-44 bg-slate-950 border border-slate-800 rounded-md p-2 relative group">
                                                <canvas id="stravaMetricsChart" class="w-full h-full"></canvas>
                                            </div>
                                        </div>

                                        <!-- Splits List -->
                                        <div v-if="detail.strava_splits && detail.strava_splits.length > 0" class="p-5 rounded-lg bg-slate-900 border border-slate-800 space-y-3">
                                            <div class="text-xs font-bold text-white uppercase font-mono tracking-wider">Splits per Kilometer</div>
                                            <div class="max-h-48 overflow-y-auto custom-scrollbar space-y-1.5 pr-1">
                                                <div v-for="s in detail.strava_splits" :key="s.split" class="flex justify-between items-center text-xs p-2.5 rounded-md bg-slate-950 border border-slate-800">
                                                    <div class="text-slate-200 font-bold font-mono">KM @{{ s.split || '-' }}</div>
                                                    <div class="text-right">
                                                        <div class="text-neon font-mono font-semibold tabular-nums">@{{ s.pace || '-' }}</div>
                                                        <div class="text-[10px] text-slate-400 font-mono">@{{ formatSeconds(s.moving_time_s) }}</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Laps List -->
                                        <div v-if="detail.strava_laps && detail.strava_laps.length > 0" class="p-5 rounded-lg bg-slate-900 border border-slate-800 space-y-3">
                                            <div class="text-xs font-bold text-white uppercase font-mono tracking-wider">Laps Aktivitas</div>
                                            <div class="max-h-48 overflow-y-auto custom-scrollbar space-y-1.5 pr-1">
                                                <div v-for="(l, idx) in detail.strava_laps" :key="idx" class="flex justify-between items-center text-xs p-2.5 rounded-md bg-slate-950 border border-slate-800">
                                                    <div class="min-w-0">
                                                        <div class="text-slate-200 font-bold truncate">@{{ l.name || ('Lap ' + (idx + 1)) }}</div>
                                                        <div class="text-[10px] text-slate-400 font-mono">
                                                            @{{ l.distance_m ? (Math.round(l.distance_m) + ' m') : '-' }} • @{{ formatSeconds(l.moving_time_s) }}
                                                        </div>
                                                    </div>
                                                    <div class="text-right">
                                                        <div class="text-white font-mono font-semibold tabular-nums">@{{ l.pace || '-' }}</div>
                                                        <div class="text-[10px] text-slate-400 font-mono">@{{ l.average_heartrate ? (Math.round(l.average_heartrate) + ' bpm') : '' }}</div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Media Photos -->
                                        <div v-if="detail.strava_media && detail.strava_media.length" class="p-5 rounded-lg bg-slate-900 border border-slate-800 space-y-3">
                                            <div class="text-xs font-bold text-white uppercase font-mono tracking-wider">Foto Aktivitas</div>
                                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                                <a v-for="(m, idx) in detail.strava_media" :key="idx" :href="m" target="_blank" class="block">
                                                    <img :src="m" class="w-full h-24 object-cover rounded-md border border-slate-800 bg-slate-950" loading="lazy">
                                                </a>
                                            </div>
                                        </div>

                                        <div v-if="detail.strava_link" class="text-xs pt-1">
                                            <a :href="detail.strava_link" target="_blank" class="text-neon hover:underline inline-flex items-center gap-1 font-semibold">
                                                <span>Buka Detail di Strava</span>
                                                <span>›</span>
                                            </a>
                                        </div>
                                    </div>

                                    <!-- Feedback Pelatih Manual (Jika Ada) -->
                                    <div v-if="detail.coach_feedback || detail.coach_rating" class="bg-slate-900 rounded-lg p-5 border border-slate-800 shadow-sm space-y-2.5">
                                        <div class="flex items-center justify-between pb-2 border-b border-slate-800">
                                            <h3 class="text-xs font-bold text-white uppercase tracking-wider font-mono">Evaluasi Pelatih</h3>
                                            <div v-if="detail.coach_rating" class="flex text-amber-400 text-xs">
                                                <span v-for="i in 5" :key="i">@{{ i <= detail.coach_rating ? '★' : '☆' }}</span>
                                            </div>
                                        </div>
                                        <div v-if="detail.coach_feedback" class="text-xs text-slate-200 italic leading-relaxed">
                                            "@{{ detail.coach_feedback }}"
                                        </div>
                                    </div>

                                    <!-- Post-Workout Deep Analysis (Strava) -->
                                    <div v-if="detail.source === 'strava' || detail.strava_metrics" class="bg-slate-900 rounded-lg p-5 border border-slate-800 shadow-sm space-y-3">
                                        <div class="flex items-center justify-between pb-2.5 border-b border-slate-800">
                                            <h3 class="text-xs font-bold text-white uppercase tracking-wider font-mono">Analisis Telemetri Sesi</h3>
                                            <button class="px-2.5 py-1 rounded bg-slate-800 text-slate-300 border border-slate-700 text-[11px] font-semibold hover:border-slate-600 transition disabled:opacity-50"
                                                    :disabled="aiAnalysisLoading"
                                                    @click="loadAiWorkoutAnalysis(detail.strava_metrics?.strava_activity_id || detail.strava_activity_id, true)">
                                                @{{ aiAnalysisLoading ? 'Menganalisis...' : 'Refresh Analisis' }}
                                            </button>
                                        </div>

                                        <div v-if="aiAnalysisLoading" class="text-xs text-slate-400">Sedang mengevaluasi telemetri sesi latihan Anda...</div>
                                        <div v-else-if="aiAnalysisError" class="text-xs text-red-300 bg-red-500/10 border border-red-500/20 rounded-md p-3">@{{ aiAnalysisError }}</div>
                                        <div v-else-if="detail.ai_analysis" class="space-y-3 text-xs">
                                            <div v-if="detail.ai_analysis.summary" class="text-slate-200 leading-relaxed">@{{ detail.ai_analysis.summary }}</div>
                                            <div class="text-xs text-slate-300">
                                                <span class="text-slate-400 font-mono">Junk Miles Risk:</span>
                                                <span class="font-bold ml-1 font-mono uppercase" :class="detail.ai_analysis.junk_miles_risk?.level === 'high' ? 'text-red-500' : (detail.ai_analysis.junk_miles_risk?.level === 'medium' ? 'text-amber-600' : 'text-rl-accent')">@{{ detail.ai_analysis.junk_miles_risk?.level || 'unknown' }}</span>
                                            </div>

                                            <div v-if="detail.ai_analysis.what_went_well?.length">
                                                <div class="text-[10px] font-bold text-rl-accent uppercase font-mono tracking-wider mb-1">Pencapaian Positif</div>
                                                <ul class="space-y-1 text-slate-300">
                                                    <li v-for="(item, idx) in detail.ai_analysis.what_went_well" :key="'well-' + idx">• @{{ item }}</li>
                                                </ul>
                                            </div>

                                            <div v-if="detail.ai_analysis.what_to_improve?.length">
                                                <div class="text-[11px] font-bold text-amber-600 uppercase font-mono tracking-wider mb-1">Area Peningkatan</div>
                                                <ul class="space-y-1 text-rl-secondary">
                                                    <li v-for="(item, idx) in detail.ai_analysis.what_to_improve" :key="'improve-' + idx">• @{{ item }}</li>
                                                </ul>
                                            </div>

                                            <div v-if="detail.ai_analysis.next_workout_suggestion?.type || detail.ai_analysis.next_workout_suggestion?.reason" class="rounded-md bg-rl-surface-2 border border-rl-border p-3">
                                                <div class="text-[11px] font-bold text-rl-accent uppercase font-mono tracking-wider mb-1">Rekomendasi Sesi Berikutnya</div>
                                                <div class="text-rl-text font-bold text-xs">@{{ detail.ai_analysis.next_workout_suggestion.type || '-' }}</div>
                                                <div v-if="detail.ai_analysis.next_workout_suggestion.duration" class="text-[11px] text-rl-muted mt-0.5">Durasi: @{{ detail.ai_analysis.next_workout_suggestion.duration }}</div>
                                                <div v-if="detail.ai_analysis.next_workout_suggestion.target" class="text-[11px] text-rl-muted">Target: @{{ detail.ai_analysis.next_workout_suggestion.target }}</div>
                                                <div v-if="detail.ai_analysis.next_workout_suggestion.reason" class="text-xs text-rl-secondary mt-1.5 leading-relaxed">@{{ detail.ai_analysis.next_workout_suggestion.reason }}</div>
                                            </div>

                                            <div v-if="detail.ai_analysis.recovery_advice?.length">
                                                <div class="text-[11px] font-bold text-sky-600 uppercase font-mono tracking-wider mb-1">Saran Pemulihan (Recovery)</div>
                                                <ul class="space-y-1 text-rl-secondary">
                                                    <li v-for="(item, idx) in detail.ai_analysis.recovery_advice" :key="'recovery-' + idx">• @{{ item }}</li>
                                                </ul>
                                            </div>

                                            <div v-if="detail.ai_analysis.risk_flags?.length" class="rounded-md bg-red-500/10 border border-red-500/30 p-3">
                                                <div class="text-[11px] font-bold text-red-500 uppercase font-mono tracking-wider mb-1">Catatan Risiko</div>
                                                <ul class="space-y-1 text-rl-text">
                                                    <li v-for="(item, idx) in detail.ai_analysis.risk_flags" :key="'risk-' + idx">• @{{ item }}</li>
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Pinned Modal Footer Bar -->
                        <div class="p-4 md:px-6 md:py-3.5 border-t border-rl-border bg-rl-surface flex justify-between items-center shrink-0">
                            <button v-if="!detail.session?.is_locked && ((detail.source === 'custom' || detail.workout_id) || (detail.enrollment_id && detail.session_day))" 
                                    class="px-3.5 py-2 rounded-md bg-red-500/10 hover:bg-red-500/20 text-red-500 border border-red-500/30 text-xs font-semibold transition" 
                                    @click="deleteWorkout(detail)">
                                Hapus Sesi
                            </button>
                            <button class="px-5 py-2 rounded-md bg-rl-surface-2 hover:border-rl-accent text-rl-text border border-rl-border text-xs ml-auto font-semibold uppercase tracking-wider transition" 
                                    @click="closeDetail">
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showPbModal" class="fixed inset-0 z-[1100] flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/75" @click="showPbModal = false"></div>
            <div class="relative z-10 w-full max-w-md mx-auto">
                <div class="bg-rl-surface border border-rl-border rounded-lg p-5 sm:p-6 shadow-xl text-rl-text">
                    <div class="flex justify-between items-start mb-4 pb-3 border-b border-rl-border">
                        <div>
                            <h3 class="text-rl-text font-bold text-base font-display">Update Personal Best</h3>
                            <p class="text-xs text-rl-muted mt-0.5">Perbarui catatan PB untuk menghitung ulang VDOT</p>
                        </div>
                        <button class="text-rl-muted hover:text-rl-text w-7 h-7 rounded bg-rl-surface-2 border border-rl-border flex items-center justify-center transition text-xs" @click="showPbModal = false" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                    </div>
                    
                    <form @submit.prevent="updatePb" class="space-y-3">
                        <div>
                            <label class="text-xs font-semibold text-rl-secondary block mb-1">5K (HH:MM:SS)</label>
                            <input type="text" v-model="pbForm.pb_5k" placeholder="00:25:00" pattern="[0-9]{2}:[0-5][0-9]:[0-5][0-9]" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text font-mono text-xs focus:border-rl-accent focus:outline-none transition">
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-rl-secondary block mb-1">10K (HH:MM:SS)</label>
                            <input type="text" v-model="pbForm.pb_10k" placeholder="00:50:00" pattern="[0-9]{2}:[0-5][0-9]:[0-5][0-9]" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text font-mono text-xs focus:border-rl-accent focus:outline-none transition">
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-rl-secondary block mb-1">Half Marathon (HH:MM:SS)</label>
                            <input type="text" v-model="pbForm.pb_hm" placeholder="01:50:00" pattern="[0-9]{2}:[0-5][0-9]:[0-5][0-9]" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text font-mono text-xs focus:border-rl-accent focus:outline-none transition">
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-rl-secondary block mb-1">Full Marathon (HH:MM:SS)</label>
                            <input type="text" v-model="pbForm.pb_fm" placeholder="03:50:00" pattern="[0-9]{2}:[0-5][0-9]:[0-5][0-9]" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text font-mono text-xs focus:border-rl-accent focus:outline-none transition">
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-rl-secondary block mb-1">Balke 15-Min Test (Meters)</label>
                            <input type="number" v-model="pbForm.pb_balke" min="0" placeholder="e.g. 3200" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text font-mono text-xs focus:border-rl-accent focus:outline-none transition">
                        </div>

                        <div class="pt-3.5 border-t border-rl-border flex justify-end gap-2">
                            <button type="button" class="px-3.5 py-2 rounded-md bg-rl-surface-2 text-rl-secondary border border-rl-border text-xs hover:text-rl-text transition uppercase tracking-wider font-bold" @click="showPbModal = false">Batal</button>
                            <button type="submit" :disabled="pbLoading" class="px-5 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-bold hover:opacity-90 transition text-xs disabled:opacity-50 uppercase tracking-wider">
                                @{{ pbLoading ? 'Menyimpan...' : 'Simpan Perubahan' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- LEGACY Generate VDOT Program - DISABLED (diganti redirect ke /buat-program-lari) -->
        <div v-if="false && showVdotModal" class="fixed inset-0 z-[1050] overflow-y-auto">
            <div class="fixed inset-0 bg-black/80"></div>
            <div class="relative z-10 max-w-2xl mx-auto my-10 bg-slate-900 border border-slate-700 rounded-[6px] p-5 shadow-2xl">
                <div class="flex justify-between items-center mb-4 pb-3 border-b border-slate-800">
                    <div>
                        <h3 class="text-white font-bold text-base">Generate VDOT Program</h3>
                        <p class="text-[10px] text-slate-400">Based on Jack Daniels' Running Formula</p>
                    </div>
                    <button class="text-slate-400 hover:text-white" @click="showVdotModal = false">✕</button>
                </div>
                
                <form @submit.prevent="generateVdot" class="space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Personal Info -->
                        <div class="space-y-2">
                            <h4 class="text-neon font-bold text-[10px] uppercase tracking-wider">Profile</h4>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[10px] text-slate-400 block mb-1">Age</label>
                                    <input type="number" v-model="vdotForm.age" required class="w-full bg-slate-950 border border-slate-700 rounded-[4px] px-3 py-2 text-white text-xs">
                                </div>
                                <div>
                                    <label class="text-[10px] text-slate-400 block mb-1">Gender</label>
                                    <select v-model="vdotForm.gender" required class="w-full bg-slate-950 border border-slate-700 rounded-[4px] px-3 py-2 text-white text-xs">
                                        <option value="male">Male</option>
                                        <option value="female">Female</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Current Fitness -->
                        <div class="space-y-2">
                            <h4 class="text-neon font-bold text-[10px] uppercase tracking-wider">Current Fitness</h4>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[10px] text-slate-400 block mb-1">Recent Race Dist.</label>
                                    <select v-model="vdotForm.race_distance" required class="w-full bg-slate-950 border border-slate-700 rounded-[4px] px-3 py-2 text-white text-xs">
                                        <option value="5k">5K</option>
                                        <option value="10k">10K</option>
                                        <option value="21k">Half Marathon</option>
                                        <option value="42k">Marathon</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-[10px] text-slate-400 block mb-1">Recent Time</label>
                                    <input type="text" v-model="vdotForm.race_time" placeholder="00:25:00" required pattern="[0-9]{2}:[0-5][0-9]:[0-5][0-9]" class="w-full bg-slate-950 border border-slate-700 rounded-[4px] px-3 py-2 text-white text-xs">
                                </div>
                            </div>
                            <div>
                                <label class="text-[10px] text-slate-400 block mb-1">Race Date</label>
                                <input type="date" v-model="vdotForm.race_date" required class="w-full bg-slate-950 border border-slate-700 rounded-[4px] px-3 py-2 text-white text-xs">
                            </div>
                        </div>

                        <!-- Training History -->
                        <div class="space-y-2">
                            <h4 class="text-neon font-bold text-[10px] uppercase tracking-wider">Training Volume</h4>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[10px] text-slate-400 block mb-1">Avg Weekly (km)</label>
                                    <input type="number" v-model="vdotForm.weekly_mileage" required class="w-full bg-slate-950 border border-slate-700 rounded-[4px] px-3 py-2 text-white text-xs">
                                </div>
                                <div>
                                    <label class="text-[10px] text-slate-400 block mb-1">Peak Weekly (km)</label>
                                    <input type="number" v-model="vdotForm.peak_mileage" required class="w-full bg-slate-950 border border-slate-700 rounded-[4px] px-3 py-2 text-white text-xs">
                                </div>
                            </div>
                            <div>
                                <label class="text-[10px] text-slate-400 block mb-1">Training Days/Week</label>
                                <select v-model="vdotForm.training_frequency" required class="w-full bg-slate-950 border border-slate-700 rounded-[4px] px-3 py-2 text-white text-xs">
                                    <option value="3">3 Days</option>
                                    <option value="4">4 Days</option>
                                    <option value="5">5 Days</option>
                                    <option value="6">6 Days</option>
                                    <option value="7">7 Days</option>
                                </select>
                            </div>
                        </div>

                        <!-- Goal -->
                        <div class="space-y-2">
                            <h4 class="text-neon font-bold text-[10px] uppercase tracking-wider">Goal</h4>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="text-[10px] text-slate-400 block mb-1">Target Race</label>
                                    <select v-model="vdotForm.goal_distance" required class="w-full bg-slate-950 border border-slate-700 rounded-[4px] px-3 py-2 text-white text-xs">
                                        <option value="5k">5K</option>
                                        <option value="10k">10K</option>
                                        <option value="21k">Half Marathon</option>
                                        <option value="42k">Marathon</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-[10px] text-slate-400 block mb-1">Goal Time (Optional)</label>
                                    <input type="text" v-model="vdotForm.goal_time" placeholder="00:50:00" pattern="[0-9]{2}:[0-5][0-9]:[0-5][0-9]" class="w-full bg-slate-950 border border-slate-700 rounded-[4px] px-3 py-2 text-white text-xs">
                                </div>
                            </div>
                            <div>
                                <label class="text-[10px] text-slate-400 block mb-1">Target Race Date</label>
                                <input type="date" v-model="vdotForm.goal_race_date" required class="w-full bg-slate-950 border border-slate-700 rounded-[4px] px-3 py-2 text-white text-xs">
                                <p class="text-[9px] text-slate-500 mt-1">Recommended: 8-16 weeks from today for optimal results.</p>
                            </div>
                        </div>
                        
                        <!-- AI & Sports Science Options -->
                        <div class="space-y-2 md:col-span-2 border-t border-slate-800 pt-3">
                            <h4 class="text-neon font-bold text-[10px] uppercase tracking-wider">Sports Science & AI settings</h4>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label class="text-[10px] text-slate-400 block mb-1">Runner Level</label>
                                    <select v-model="vdotForm.runner_level" required class="w-full bg-slate-950 border border-slate-700 rounded-[4px] px-3 py-2 text-white text-xs">
                                        <option value="beginner">Beginner (Focus: Base & Consistency)</option>
                                        <option value="intermediate">Intermediate (Focus: Threshold & Endurance)</option>
                                        <option value="advanced">Advanced / Elite (Focus: VO2Max & Speed)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="text-[10px] text-slate-400 block mb-1">Long Run Day</label>
                                    <select v-model="vdotForm.long_run_day" required class="w-full bg-slate-950 border border-slate-700 rounded-[4px] px-3 py-2 text-white text-xs">
                                        <option value="saturday">Saturday</option>
                                        <option value="sunday">Sunday</option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="flex flex-col sm:flex-row gap-4 mt-2">
                                <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-300">
                                    <input type="checkbox" v-model="vdotForm.is_tropical" class="rounded bg-slate-950 border-slate-700 text-purple-600 focus:ring-purple-500">
                                    <span>Tropical Climate Adaptation (+10-15s/km pace offset)</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer text-xs text-slate-300">
                                    <input type="checkbox" v-model="vdotForm.use_ai" class="rounded bg-slate-950 border-slate-700 text-purple-600 focus:ring-purple-500">
                                    <span>Enhance descriptions with AI Coach (OpenAI GPT)</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3.5 border-t border-slate-700 flex justify-end gap-2">
                        <button type="button" class="px-3.5 py-2 rounded-[6px] bg-slate-800 text-slate-300 border border-slate-700 text-xs font-bold uppercase tracking-wider" @click="showVdotModal = false">Cancel</button>
                        <button type="submit" :disabled="vdotLoading" class="px-5 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-bold hover:opacity-90 transition text-xs disabled:opacity-50 uppercase tracking-wider">
                            @{{ vdotLoading ? 'Generating...' : 'Generate Program' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Strava AI Analysis (Strava MCP) Modal -->
        <div v-if="showStravaAnalysisModal" class="fixed inset-0 z-[1050] overflow-y-auto flex items-start sm:items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/75" @click="showStravaAnalysisModal = false"></div>
            <div class="relative z-10 w-full max-w-2xl mx-auto my-auto bg-rl-surface border border-rl-border rounded-lg p-5 sm:p-6 shadow-xl text-rl-text">
                <div class="flex justify-between items-center mb-5 border-b border-rl-border pb-3.5">
                    <h3 class="text-rl-text font-bold text-lg font-display flex items-center gap-2">
                        Strava AI Training Analyzer
                    </h3>
                    <button @click="showStravaAnalysisModal = false" class="w-7 h-7 rounded bg-rl-surface-2 border border-rl-border text-rl-muted hover:text-rl-text text-xs flex items-center justify-center transition" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>

                <!-- Step 1: Input Form -->
                <div v-if="!stravaAnalysisResult && !stravaAnalysisLoading" class="space-y-5">
                    <p class="text-rl-secondary text-sm leading-relaxed">
                        Fitur ini menganalisis data latihan Strava Anda secara mendalam, mengklasifikasikan setiap lari (Easy, Tempo, Interval, Long Run), menghitung distribusi intensitas 80/20, mengestimasi VDOT terbaru, dan mengevaluasi keselarasan latihan Anda.
                    </p>

                    <!-- Strava Connection Status -->
                    <div v-if="stravaStatusLoading" class="flex items-center gap-3 p-3 rounded-md bg-rl-surface-2 border border-rl-border">
                        <div class="w-4 h-4 border-2 border-rl-border border-t-rl-accent rounded-full animate-spin"></div>
                        <span class="text-xs text-rl-muted">Memeriksa koneksi Strava...</span>
                    </div>
                    <div v-else-if="stravaStatus" class="p-3.5 rounded-md border" :class="stravaStatus.strava_connected ? 'bg-green-500/10 border-green-500/30' : 'bg-orange-500/10 border-orange-500/30'">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <div class="w-2 h-2 rounded-full" :class="stravaStatus.strava_connected ? 'bg-green-500' : 'bg-orange-500'"></div>
                                <span class="text-xs font-bold" :class="stravaStatus.strava_connected ? 'text-green-600' : 'text-orange-600'">
                                    @{{ stravaStatus.strava_connected ? 'Strava Terhubung' : 'Strava Belum Terhubung' }}
                                </span>
                            </div>
                            <div v-if="stravaStatus.strava_connected" class="text-[11px] text-rl-muted font-mono">
                                @{{ stravaStatus.total_activities }} aktivitas tersimpan
                            </div>
                        </div>
                        <div v-if="!stravaStatus.strava_connected" class="mt-2.5 flex items-center gap-2 flex-wrap">
                            <button type="button" @click="connectStravaFirst" class="px-3 py-1.5 rounded bg-[#FC4C02] text-white text-xs font-bold hover:opacity-90 transition flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="currentColor"><path d="M15.387 17.944l-2.089-4.116h-3.065L15.387 24l5.15-10.172h-3.066m-7.008-.956l2.62 5.128L13.033.007H6.51L2.5 7.868h4.478"/></svg>
                                Hubungkan Strava
                            </button>
                            <span class="text-[11px] text-rl-muted">Diperlukan untuk mengambil data latihan</span>
                        </div>
                        <div v-else-if="stravaStatus.total_activities === 0" class="mt-2.5 flex items-center gap-2 flex-wrap">
                            <button type="button" @click="syncStravaFirst" :disabled="stravaStatusLoading" class="px-3 py-1.5 rounded bg-[#FC4C02] text-white text-xs font-bold hover:opacity-90 transition flex items-center gap-1.5 disabled:opacity-50">
                                <span v-if="stravaStatusLoading" class="animate-spin">⟳</span>
                                Sync Data Strava Sekarang
                            </button>
                            <span class="text-[11px] text-rl-muted">Belum ada data. Sync dulu untuk mulai analisis.</span>
                        </div>
                    </div>

                    <div>
                        <label class="text-xs font-semibold text-rl-secondary block mb-1.5">Pilih Rentang Waktu Analisis</label>
                        <select v-model="stravaAnalysisRange" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2.5 text-rl-text text-xs focus:border-rl-accent focus:outline-none">
                            <option value="7">7 Hari Terakhir</option>
                            <option value="14">14 Hari Terakhir (Direkomendasikan)</option>
                            <option value="30">30 Hari Terakhir</option>
                            <option value="60">60 Hari Terakhir</option>
                            <option value="90">90 Hari Terakhir (Macro Cycle)</option>
                            <option value="custom">Kustom Rentang Tanggal</option>
                        </select>
                    </div>

                    <div v-if="stravaAnalysisRange === 'custom'" class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="text-xs text-rl-muted block mb-1">Tanggal Mulai</label>
                            <input type="date" v-model="straCustomStartDate" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs">
                        </div>
                        <div>
                            <label class="text-xs text-rl-muted block mb-1">Tanggal Selesai</label>
                            <input type="date" v-model="straCustomEndDate" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs">
                        </div>
                    </div>

                    <div class="pt-3.5 border-t border-rl-border flex justify-end gap-2">
                        <button type="button" class="px-4 py-2 rounded-md bg-rl-surface-2 text-rl-secondary border border-rl-border text-xs font-bold hover:text-rl-text uppercase tracking-wider" @click="showStravaAnalysisModal = false">Batal</button>
                        <button type="button" @click="runStravaAnalysis" :disabled="stravaStatus && !stravaStatus.strava_connected" class="px-5 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-bold hover:opacity-90 transition text-xs flex items-center justify-center gap-2 disabled:opacity-40 disabled:cursor-not-allowed uppercase tracking-wider">
                            Mulai Analisis AI
                        </button>
                    </div>
                </div>

                <!-- Step 2: Loading State -->
                <div v-if="stravaAnalysisLoading" class="py-12 flex flex-col items-center justify-center space-y-4">
                    <div class="relative w-16 h-16">
                        <div class="absolute inset-0 rounded-full border-4 border-rl-border border-t-rl-accent animate-spin"></div>
                        <div class="absolute inset-2 bg-rl-surface-2 rounded-full flex items-center justify-center text-sm"><i class="fa-solid fa-bolt text-rl-accent"></i></div>
                    </div>
                    <p class="text-rl-text font-bold text-sm">AI Coach sedang memproses data latihan Anda...</p>
                    <p class="text-xs text-rl-muted text-center max-w-md">Mengelompokkan lari (Easy, Tempo, Interval, Long Run), mengestimasi VDOT lari Anda, dan mengevaluasi status pemulihan.</p>
                </div>

                <!-- Step 3: Analysis Result View -->
                <div v-if="stravaAnalysisResult && !stravaAnalysisLoading" class="space-y-5">
                    <!-- Stat Summary Cards -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                        <div class="bg-rl-surface-2 p-3 rounded-md border border-rl-border text-center">
                            <div class="text-[10px] uppercase text-rl-muted tracking-wider">Total Lari</div>
                            <div class="text-lg font-bold text-rl-text font-mono mt-1">@{{ stravaAnalysisResult.statistics.total_runs }} sesi</div>
                        </div>
                        <div class="bg-rl-surface-2 p-3 rounded-md border border-rl-border text-center">
                            <div class="text-[10px] uppercase text-rl-muted tracking-wider">Total Jarak</div>
                            <div class="text-lg font-bold text-rl-text font-mono mt-1">@{{ stravaAnalysisResult.statistics.total_distance_km }} km</div>
                        </div>
                        <div class="bg-rl-surface-2 p-3 rounded-md border border-rl-border text-center">
                            <div class="text-[10px] uppercase text-rl-muted tracking-wider">Rata-rata Pace</div>
                            <div class="text-lg font-bold text-rl-text font-mono mt-1">@{{ stravaAnalysisResult.statistics.avg_pace_str }}/km</div>
                        </div>
                        <div class="bg-rl-surface-2 p-3 rounded-md border border-rl-border text-center relative overflow-hidden">
                            <div class="absolute top-0 left-0 right-0 h-0.5 bg-rl-accent"></div>
                            <div class="text-[10px] uppercase text-rl-muted tracking-wider">Estimasi VDOT</div>
                            <div class="text-lg font-bold text-rl-accent font-mono mt-1">@{{ stravaAnalysisResult.estimated_vdot }}</div>
                        </div>
                    </div>

                    <!-- Classification Breakdown -->
                    <div class="bg-rl-surface-2 rounded-md p-3.5 border border-rl-border">
                        <h4 class="text-[10px] font-bold text-rl-muted uppercase tracking-widest mb-3">Workout Classification Breakdown</h4>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center">
                            <div class="p-2.5 rounded bg-rl-surface border border-rl-border">
                                <div class="text-[11px] text-rl-muted font-semibold mb-1">Easy Run</div>
                                <div class="text-base font-bold font-mono text-green-600">@{{ stravaAnalysisResult.classification.easy_run_count }}</div>
                            </div>
                            <div class="p-2.5 rounded bg-rl-surface border border-rl-border">
                                <div class="text-[11px] text-rl-muted font-semibold mb-1">Tempo / Threshold</div>
                                <div class="text-base font-bold font-mono text-amber-600">@{{ stravaAnalysisResult.classification.tempo_count }}</div>
                            </div>
                            <div class="p-2.5 rounded bg-rl-surface border border-rl-border">
                                <div class="text-[11px] text-rl-muted font-semibold mb-1">Interval / Speed</div>
                                <div class="text-base font-bold font-mono text-orange-600">@{{ stravaAnalysisResult.classification.interval_count }}</div>
                            </div>
                            <div class="p-2.5 rounded bg-rl-surface border border-rl-border">
                                <div class="text-[11px] text-rl-muted font-semibold mb-1">Long Run</div>
                                <div class="text-base font-bold font-mono text-blue-600">@{{ stravaAnalysisResult.classification.long_run_count }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Polarized Training Ratio (80/20 Rule) -->
                    <div v-if="stravaAnalysisResult.polarized_ratio" class="bg-rl-surface-2 rounded-md p-3.5 border border-rl-border">
                        <div class="flex justify-between items-center mb-2">
                            <h4 class="text-[10px] font-bold text-rl-muted uppercase tracking-widest">Polarized Training Ratio (80/20)</h4>
                            <span class="text-[11px] text-rl-muted font-semibold">Target: 80% Easy / 20% Hard</span>
                        </div>
                        <div class="h-3 w-full bg-rl-surface rounded-sm overflow-hidden flex border border-rl-border">
                            <div :style="{ width: stravaAnalysisResult.polarized_ratio.easy_pct + '%' }" class="h-full bg-green-600 transition-all duration-500" title="Easy / Long Run Volume"></div>
                            <div :style="{ width: stravaAnalysisResult.polarized_ratio.hard_pct + '%' }" class="h-full bg-orange-500 transition-all duration-500" title="Quality (Tempo / Interval) Volume"></div>
                        </div>
                        <div class="flex justify-between mt-2 text-[11px] font-bold">
                            <span class="text-green-600">@{{ stravaAnalysisResult.polarized_ratio.easy_pct }}% Easy / Long Run</span>
                            <span class="text-orange-600">@{{ stravaAnalysisResult.polarized_ratio.hard_pct }}% Quality</span>
                        </div>
                        <p class="text-[10px] text-rl-muted mt-2">
                            Sains olahraga menyarankan porsi latihan aerobik intensitas rendah (Easy/Long) sebesar ~80% untuk membangun basis aerobik dan meminimalkan risiko cedera.
                        </p>
                    </div>

                    <!-- AI Coach Insights -->
                    <div class="bg-rl-surface-2 border border-rl-border rounded-lg p-4 relative">
                        <h4 class="text-[10px] font-bold text-rl-muted uppercase tracking-widest mb-2 flex items-center gap-1.5">
                            <i class="fa-solid fa-robot text-rl-accent"></i> Coach AI Insights
                        </h4>
                        <div class="text-rl-secondary text-xs leading-relaxed" v-html="parseMarkdown(stravaAnalysisResult.ai_insights)"></div>
                    </div>

                    <!-- Action Steps / CTA -->
                    <div class="pt-4 border-t border-rl-border space-y-3">
                        <div class="text-[10px] text-rl-muted font-bold uppercase tracking-wider">Rekomendasi Langkah Berikutnya:</div>
                        <div class="flex flex-col sm:flex-row gap-3">
                            <button @click="applyAnalysisToGenerator" class="flex-1 px-4 py-2.5 rounded-md bg-rl-accent text-rl-accent-fg font-bold hover:opacity-90 transition text-xs flex items-center justify-center gap-2 uppercase tracking-wider">
                                Generate Program Lari (Autofill)
                            </button>
                            <a href="/marketplace" class="flex-1 px-4 py-2.5 rounded-md bg-rl-surface-2 text-rl-text border border-rl-border text-center font-bold hover:border-rl-accent transition text-xs flex items-center justify-center gap-2 uppercase tracking-wider">
                                Hubungi Personal Coach
                            </a>
                        </div>
                    </div>

                    <div class="flex justify-between items-center pt-2">
                        <button type="button" @click="stravaAnalysisResult = null" class="text-xs text-rl-muted hover:text-rl-text underline">
                            Ulangi Analisis
                        </button>
                        <button type="button" class="text-xs text-rl-muted hover:text-rl-text" @click="showStravaAnalysisModal = false">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Weekly Target Modal -->
        <div v-if="showWeeklyTargetModal" class="fixed inset-0 z-[250] overflow-y-auto flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/75" @click="showWeeklyTargetModal = false"></div>
            <div class="relative z-10 w-full max-w-md mx-auto bg-rl-surface border border-rl-border rounded-lg p-5 shadow-xl text-rl-text">
                <div class="flex justify-between items-center mb-4 pb-3 border-b border-rl-border">
                    <h3 class="text-rl-text font-bold text-base font-display flex items-center gap-2">
                        <span>Pengaturan Target Mingguan</span>
                    </h3>
                    <button @click="showWeeklyTargetModal = false" class="w-7 h-7 rounded bg-rl-surface-2 border border-rl-border text-rl-muted hover:text-rl-text text-xs flex items-center justify-center transition" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>

                <div class="space-y-3.5">
                    <!-- Option 1: Auto Sync from Active Program -->
                    <label class="block p-3.5 rounded-lg border transition cursor-pointer"
                           :class="weeklyTargetForm.mode === 'auto' ? 'bg-rl-surface-2 border-rl-accent' : 'bg-rl-surface border-rl-border hover:border-rl-border-strong'">
                        <div class="flex items-start gap-3">
                            <input type="radio" value="auto" v-model="weeklyTargetForm.mode" class="mt-1">
                            <div class="flex-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-rl-text">Otomatis dari Program Aktif</span>
                                    <span class="text-xs font-mono font-black text-rl-accent">@{{ autoTargetKm }} km</span>
                                </div>
                                <p class="text-[11px] text-rl-muted mt-1 leading-relaxed">
                                    Target jarak mingguan otomatis disinkronkan dari akumulasi volume sesi latihan pekan berjalan.
                                </p>
                            </div>
                        </div>
                    </label>

                    <!-- Option 2: Custom Manual Target -->
                    <label class="block p-3.5 rounded-lg border transition cursor-pointer"
                           :class="weeklyTargetForm.mode === 'manual' ? 'bg-rl-surface-2 border-rl-accent' : 'bg-rl-surface border-rl-border hover:border-rl-border-strong'">
                        <div class="flex items-start gap-3">
                            <input type="radio" value="manual" v-model="weeklyTargetForm.mode" class="mt-1">
                            <div class="flex-1">
                                <span class="text-xs font-bold text-rl-text block">Target Kustom (Manual)</span>
                                <p class="text-[11px] text-rl-muted mt-0.5 leading-relaxed">
                                    Tentukan sendiri batas target jarak lari mingguan Anda secara mandiri.
                                </p>
                                <div v-if="weeklyTargetForm.mode === 'manual'" class="mt-3">
                                    <div class="flex items-center gap-2">
                                        <input type="number" step="0.5" min="1" max="300" v-model.number="weeklyTargetForm.weekly_km_target" 
                                               placeholder="Contoh: 35.0"
                                               class="w-full bg-rl-surface border border-rl-border focus:border-rl-accent rounded-md px-3 py-2 text-rl-text text-xs font-mono font-bold outline-none">
                                        <span class="text-xs font-mono text-rl-secondary font-bold">KM</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-rl-border">
                        <button type="button" class="px-3.5 py-2 rounded-md bg-rl-surface-2 text-rl-secondary border border-rl-border text-xs hover:text-rl-text font-bold" @click="showWeeklyTargetModal = false">Batal</button>
                        <button type="button" @click="updateWeeklyTarget" class="px-5 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-extrabold text-xs hover:opacity-90 transition flex items-center gap-2 cursor-pointer" :disabled="weeklyTargetLoading">
                            <span v-if="weeklyTargetLoading" class="animate-spin">⟳</span>
                            Simpan Target
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ═══════════════════════════════════════════════════════════════ -->
        <!-- PERFORMANCE IMPROVEMENT INSIGHT MODAL                          -->
        <!-- ═══════════════════════════════════════════════════════════════ -->
        <div v-if="showInsightModal && insightData" class="fixed inset-0 z-[1200] overflow-y-auto flex items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/75" @click="showInsightModal = false"></div>
            <div class="relative z-10 w-full max-w-2xl mx-auto">
                <div class="bg-rl-surface border border-rl-border rounded-lg overflow-hidden shadow-xl text-rl-text">

                    <!-- Header -->
                    <div class="px-5 py-4 border-b border-rl-border bg-rl-surface-2">
                        <div class="flex justify-between items-start gap-3">
                            <div>
                                <h3 class="text-rl-text font-bold text-base font-display tracking-tight">
                                    <span v-if="insightType === 'generate'">Program Performance Projection</span>
                                    <span v-else>PB Update — Performance Analysis</span>
                                </h3>
                                <p class="text-rl-muted text-xs mt-0.5">
                                    <span v-if="insightType === 'generate'">Berdasarkan VDOT &amp; Jack Daniels' Running Formula</span>
                                    <span v-else>Perubahan fitness level berdasarkan Personal Best terbaru</span>
                                </p>
                            </div>
                            <button @click="showInsightModal = false; window.location.reload()" class="text-rl-muted hover:text-rl-text w-7 h-7 rounded bg-rl-surface border border-rl-border flex items-center justify-center transition text-xs" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                        </div>
                    </div>

                    <div class="p-5 space-y-5 max-h-[70vh] overflow-y-auto custom-scrollbar">

                        <!-- ── VDOT Comparison Banner ── -->
                        <div class="rounded-md bg-rl-surface-2 border border-rl-border p-4">
                            <div class="grid grid-cols-3 gap-2 items-center">
                                <!-- Current VDOT -->
                                <div class="text-center">
                                    <div class="text-[10px] text-rl-muted uppercase tracking-wider mb-1 leading-tight">
                                        <span v-if="insightType === 'generate'">VDOT Saat Ini</span>
                                        <span v-else>Sebelumnya</span>
                                    </div>
                                    <div class="text-xl sm:text-2xl font-bold text-rl-muted font-mono">
                                        @{{ insightType === 'generate' ? insightData.initial_vdot : insightData.old_vdot }}
                                    </div>
                                </div>

                                <!-- Delta Indicator -->
                                <div class="flex flex-col items-center justify-center">
                                    <div class="px-2.5 py-0.5 rounded text-xs font-bold border font-mono tracking-tight"
                                         :class="insightData.vdot_diff > 0
                                            ? 'bg-green-500/10 text-green-600 border-green-500/30'
                                            : (insightData.vdot_diff < 0
                                                ? 'bg-red-500/10 text-red-500 border-red-500/30'
                                                : 'bg-rl-surface text-rl-muted border-rl-border')">
                                        <span v-text="(insightData.vdot_diff > 0 ? '+' : '') + insightData.vdot_diff"></span>
                                    </div>
                                    <div class="text-[10px] text-rl-muted font-medium uppercase tracking-wider mt-1 whitespace-nowrap text-center">VDOT Delta</div>
                                </div>

                                <!-- Target/New VDOT -->
                                <div class="text-center">
                                    <div class="text-[10px] text-rl-accent uppercase tracking-wider font-bold mb-1 leading-tight">
                                        <span v-if="insightType === 'generate'">Target VDOT</span>
                                        <span v-else>VDOT Baru</span>
                                    </div>
                                    <div class="text-xl sm:text-2xl font-bold text-rl-accent font-mono">
                                        @{{ insightType === 'generate' ? insightData.target_vdot : insightData.new_vdot }}
                                    </div>
                                    <div class="text-[10px] mt-0.5 font-bold font-mono whitespace-nowrap"
                                         :class="insightData.vdot_diff > 0 ? 'text-green-600' : (insightData.vdot_diff < 0 ? 'text-red-500' : 'text-rl-muted')">
                                        @{{ insightData.vdot_diff > 0 ? '+' : '' }}@{{ (insightType === 'generate' ? insightData.vdot_pct : insightData.vdot_pct) || 0 }}% VO2Max
                                    </div>
                                </div>
                            </div>

                            <!-- Duration info for generate type -->
                            <div v-if="insightType === 'generate'" class="mt-3 pt-2.5 border-t border-rl-border text-center">
                                <p class="text-xs text-rl-secondary">
                                    Program <strong class="text-rl-text">@{{ insightData.duration_weeks }} Minggu</strong> untuk
                                    <strong class="text-rl-accent">@{{ insightData.goal_distance?.toUpperCase() }}</strong>
                                    <span v-if="insightData.goal_time_input"> — Goal Time: <strong class="text-rl-text">@{{ insightData.goal_time_input }}</strong></span>
                                </p>
                            </div>
                        </div>

                        <!-- ── Projected Race Time Improvements ── -->
                        <div>
                            <div class="flex items-center gap-2 mb-3">
                                <span class="text-[11px] font-bold text-rl-muted uppercase tracking-wider">
                                    <span v-if="insightType === 'generate'">Proyeksi Waktu Lomba (Setelah Program)</span>
                                    <span v-else>Perubahan Equivalent Race Times</span>
                                </span>
                                <div class="h-px bg-rl-border flex-1"></div>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <template v-if="insightType === 'generate'">
                                    <div v-for="(imp, distKey) in insightData.time_improvements" :key="distKey"
                                         class="bg-rl-surface-2 border rounded-md p-3 relative overflow-hidden transition"
                                         :class="imp.diff_seconds > 0 
                                            ? 'border-green-500/40' 
                                            : 'border-rl-border'">
                                        <div class="absolute top-0 left-0 right-0 h-0.5"
                                             :class="imp.diff_seconds > 0 ? 'bg-rl-accent' : 'bg-rl-border'"></div>
                                        
                                        <div class="text-[10px] text-rl-muted uppercase font-bold tracking-wider mb-1">@{{ imp.label }}</div>
                                        
                                        <div class="flex items-center justify-between gap-2">
                                            <div>
                                                <div class="text-[10px] text-rl-muted font-mono line-through">@{{ imp.current_time }}</div>
                                                <div class="text-xs sm:text-sm font-bold text-rl-text font-mono">@{{ imp.projected_time }}</div>
                                            </div>
                                            <div v-if="imp.improvement_pct > 0" class="text-right">
                                                <div class="text-green-600 font-bold text-xs font-mono leading-none">-@{{ imp.improvement_pct }}%</div>
                                                <div class="text-[9px] text-green-600 font-medium mt-0.5 leading-none whitespace-nowrap">lebih cepat</div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                                <template v-else>
                                    <div v-for="(imp, distKey) in insightData.time_improvements" :key="distKey"
                                         class="bg-rl-surface-2 border rounded-md p-3 relative overflow-hidden transition"
                                         :class="imp.diff_seconds > 0 
                                            ? 'border-green-500/40' 
                                            : (imp.diff_seconds < 0 
                                                ? 'border-red-500/30' 
                                                : 'border-rl-border')">
                                        <div class="absolute top-0 left-0 right-0 h-0.5"
                                             :class="imp.diff_seconds > 0 
                                                ? 'bg-rl-accent' 
                                                : (imp.diff_seconds < 0 
                                                    ? 'bg-red-500' 
                                                    : 'bg-rl-border')"></div>
                                        
                                        <div class="text-[10px] text-rl-muted uppercase font-bold tracking-wider mb-1">@{{ imp.label }}</div>
                                        
                                        <div class="flex items-center justify-between gap-2">
                                            <div>
                                                <div class="text-[10px] text-rl-muted font-mono line-through">@{{ imp.old_time }}</div>
                                                <div class="text-xs sm:text-sm font-bold font-mono" 
                                                     :class="imp.diff_seconds > 0 
                                                        ? 'text-green-600' 
                                                        : (imp.diff_seconds < 0 
                                                            ? 'text-red-500' 
                                                            : 'text-rl-text')">
                                                    @{{ imp.new_time }}
                                                </div>
                                            </div>
                                            
                                            <div class="text-right">
                                                <div class="font-bold text-xs font-mono leading-none" 
                                                     :class="imp.diff_seconds > 0 
                                                        ? 'text-green-600' 
                                                        : (imp.diff_seconds < 0 
                                                            ? 'text-red-500' 
                                                            : 'text-rl-muted')">
                                                    @{{ imp.diff_seconds > 0 ? '-' : (imp.diff_seconds < 0 ? '+' : '') }}@{{ imp.improvement_pct }}%
                                                </div>
                                                <div class="text-[9px] font-medium mt-0.5 leading-none whitespace-nowrap" 
                                                     :class="imp.diff_seconds > 0 
                                                        ? 'text-green-600' 
                                                        : (imp.diff_seconds < 0 
                                                            ? 'text-red-500' 
                                                            : 'text-rl-muted')">
                                                    @{{ imp.diff_seconds > 0 ? 'lebih cepat' : (imp.diff_seconds < 0 ? 'lebih lambat' : 'stabil') }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- ── Pace Rationale (Why these paces lead to improvement) ── -->
                        <div>
                            <div class="flex items-center gap-2 mb-3">
                                <span class="text-[11px] font-bold text-rl-muted uppercase tracking-wider">Kenapa Pace Ini Meningkatkan Performamu?</span>
                                <div class="h-px bg-rl-border flex-1"></div>
                            </div>
                            <div class="space-y-2">
                                <div v-for="(p, idx) in (insightType === 'generate' ? insightData.pace_rationale : insightData.pace_insights)" :key="idx"
                                     class="flex items-start gap-3 p-3 rounded-md bg-rl-surface-2 border border-rl-border">
                                    <div class="w-2 h-2 rounded-full mt-1.5 flex-shrink-0"
                                         :class="{
                                             'bg-green-500': p.color === 'green',
                                             'bg-amber-500': p.color === 'yellow',
                                             'bg-orange-500': p.color === 'orange',
                                             'bg-red-500': p.color === 'red'
                                         }"></div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="text-xs font-bold text-rl-text">@{{ p.type }}</span>
                                            <span v-if="p.pace" class="text-[10px] font-mono bg-rl-surface border border-rl-border px-1.5 py-0.5 rounded text-rl-accent font-bold">@{{ p.pace }}/km</span>
                                            <span class="text-[10px] text-rl-muted ml-auto">@{{ p.contribution }}</span>
                                        </div>
                                        <p class="text-xs text-rl-secondary mt-0.5 leading-relaxed">@{{ p.purpose }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ── Runner Level Badge (for PB update) ── -->
                        <div v-if="insightType === 'pb' && insightData.level" class="flex items-center gap-3 p-3 rounded-md bg-rl-surface-2 border border-rl-border">
                            <div class="text-2xl">@{{ insightData.level.icon }}</div>
                            <div>
                                <div class="text-[10px] text-rl-muted uppercase tracking-wider">Level Baru Kamu</div>
                                <div class="text-base font-bold text-rl-text">@{{ insightData.level.label }}</div>
                                <div class="text-xs text-rl-muted">VDOT @{{ insightData.new_vdot }} (@{{ insightData.change_label }})</div>
                            </div>
                        </div>

                        <!-- ── Key Insight Box ── -->
                        <div class="bg-rl-surface-2 border border-rl-border rounded-md p-3.5">
                            <div class="flex gap-3">
                                <span class="text-rl-accent text-sm flex-shrink-0"><i class="fa-solid fa-lightbulb"></i></span>
                                <div class="text-xs text-rl-secondary leading-relaxed">
                                    <span v-if="insightType === 'generate'">
                                        Program ini dirancang agar pace latihanmu secara bertahap <strong class="text-rl-text">meningkatkan VDOT +@{{ insightData.vdot_diff }}</strong> dalam @{{ insightData.duration_weeks }} minggu.
                                        Setiap sesi Easy Run membangun aerobic base, Threshold memperkuat daya tahan kecepatan, dan Interval mendorong VO2Max.
                                    </span>
                                    <span v-else>
                                        PB-mu yang baru menunjukkan fitness level yang lebih akurat.
                                        <span v-if="insightData.vdot_diff > 0">VDOT naik <strong class="text-rl-accent">+@{{ insightData.vdot_diff }}</strong> — training paces-mu otomatis disesuaikan agar tetap melatih pada intensitas yang tepat.</span>
                                        <span v-else-if="insightData.vdot_diff < 0">VDOT turun @{{ insightData.vdot_diff }} — training paces disesuaikan ke level yang sesuai kondisi saat ini agar kamu tidak overtraining.</span>
                                        <span v-else>VDOT tidak berubah — training paces tetap sama. Pertahankan konsistensi latihan!</span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Footer CTA -->
                    <div class="px-5 py-3 border-t border-rl-border bg-rl-surface-2 flex gap-2 justify-end">
                        <button v-if="insightType === 'generate'"
                                @click="showInsightModal = false; window.location.reload()"
                                class="px-5 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition uppercase tracking-wider">
                            Mulai Latihan!
                        </button>
                        <button v-else
                                @click="showInsightModal = false"
                                class="px-5 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs hover:opacity-90 transition uppercase tracking-wider">
                            Mengerti
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="showFormModal" class="fixed inset-0 z-[1050] overflow-y-auto flex items-start sm:items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/75" @click="closeForm"></div>
            <div class="relative z-10 w-full max-w-lg mx-auto my-auto bg-rl-surface border border-rl-border rounded-lg p-5 shadow-xl text-rl-text">
                <div class="flex justify-between items-center mb-4 pb-3 border-b border-rl-border">
                    <h3 class="text-rl-text font-bold text-base font-display">Add Workout</h3>
                    <button class="w-7 h-7 rounded bg-rl-surface-2 border border-rl-border text-rl-muted hover:text-rl-text flex items-center justify-center text-xs transition" @click="closeForm" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <form @submit.prevent="saveCustomWorkout" class="space-y-3">
                    <input type="hidden" v-model="form.workout_id">
                    <div>
                        <label class="text-xs font-semibold text-rl-secondary block mb-1">Date</label>
                        <input type="date" v-model="form.workout_date" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-rl-secondary block mb-1">Type</label>
                        <select v-model="form.type" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none">
                            <option value="run">Run</option>
                            <option value="easy_run">Easy Run</option>
                            <option value="recovery_run">Recovery Run</option>
                            <option value="long_run">Long Run</option>
                            <option value="long_run_quality">Long Run Quality</option>
                            <option value="interval">Interval</option>
                            <option value="repetition">Repetition</option>
                            <option value="hill_repeats">Hill Repeats (Repetition)</option>
                            <option value="threshold">Threshold</option>
                            <option value="tempo">Tempo</option>
                            <option value="tempo_run">Tempo Run</option>
                            <option value="progression">Progression</option>
                            <option value="marathon_pace">Marathon Pace</option>
                            <option value="race">Race</option>
                            <option value="strength">Strength</option>
                            <option value="yoga">Yoga</option>
                            <option value="cycling">Cycling</option>
                            <option value="rest">Rest</option>
                        </select>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-rl-secondary block mb-1">Difficulty</label>
                        <select v-model="form.difficulty" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none">
                            <option value="easy">Mudah</option>
                            <option value="moderate">Sedang</option>
                            <option value="hard">Sulit</option>
                        </select>
                    </div>
                    <div v-if="form.type !== 'rest'" class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="text-xs font-semibold text-rl-secondary block mb-1">Distance (km)</label>
                            <input type="number" step="0.1" v-model="form.distance" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none">
                        </div>
                        <div>
                            <label class="text-xs font-semibold text-rl-secondary block mb-1">Duration</label>
                            <input type="text" v-model="form.duration" placeholder="00:30:00" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none">
                        </div>
                    </div>
                    
                    <!-- Workout Builder -->
                    <div v-if="form.type !== 'rest'" class="border-t border-rl-border pt-4 mt-4">
                        <label class="text-xs font-semibold text-rl-secondary block mb-2">Workout Builder</label>
                        
                        <div class="space-y-2 mb-3">
                            <div v-for="(step, index) in form.workout_structure" :key="index" class="flex flex-col gap-2 p-2.5 bg-rl-surface-2 rounded-md border border-rl-border">
                                <div class="flex justify-between items-center">
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded bg-rl-surface border border-rl-border text-rl-text">
                                        @{{ activityLabel(step.type) }}
                                    </span>
                                    <div class="flex gap-1.5 text-xs">
                                        <button type="button" class="text-rl-muted hover:text-rl-text" @click="moveStep(index, -1)" v-if="index > 0">↑</button>
                                        <button type="button" class="text-rl-muted hover:text-rl-text" @click="moveStep(index, 1)" v-if="index < form.workout_structure.length - 1">↓</button>
                                        <button type="button" class="text-red-500 hover:text-red-600 ml-2" @click="removeStep(index)"><i class="fa-solid fa-xmark"></i></button>
                                    </div>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <select v-model="step.duration_type" @change="calculateTotalDistance" class="bg-rl-surface border border-rl-border rounded text-xs text-rl-text px-2 py-1">
                                        <option value="distance">Distance</option>
                                        <option value="time">Time</option>
                                    </select>
                                    <div class="flex gap-1 col-span-2">
                                        <input type="number" step="0.1" v-model="step.value" @change="calculateTotalDistance" class="w-full bg-rl-surface border border-rl-border rounded text-xs text-rl-text px-2 py-1" placeholder="Value">
                                        <select v-model="step.unit" @change="calculateTotalDistance" class="w-20 bg-rl-surface border border-rl-border rounded text-xs text-rl-text px-2 py-1">
                                            <option value="km">km</option>
                                            <option value="m">m</option>
                                            <option value="min">min</option>
                                            <option value="sec">sec</option>
                                        </select>
                                    </div>
                                </div>
                                <input type="text" v-model="step.notes" placeholder="Notes (e.g. @ 5:00 pace)" class="w-full bg-rl-surface border border-rl-border rounded text-xs text-rl-text px-2 py-1">
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-1.5">
                            <button type="button" @click="addStep('warmup')" class="px-2.5 py-1 rounded bg-rl-surface-2 text-rl-text border border-rl-border text-[11px] font-semibold hover:border-rl-accent transition">+ Warmup</button>
                            <button type="button" @click="addStep('run')" class="px-2.5 py-1 rounded bg-rl-surface-2 text-rl-text border border-rl-border text-[11px] font-semibold hover:border-rl-accent transition">+ Run</button>
                            <button type="button" @click="addStep('interval')" class="px-2.5 py-1 rounded bg-rl-surface-2 text-rl-text border border-rl-border text-[11px] font-semibold hover:border-rl-accent transition">+ Interval</button>
                            <button type="button" @click="addStep('recovery')" class="px-2.5 py-1 rounded bg-rl-surface-2 text-rl-text border border-rl-border text-[11px] font-semibold hover:border-rl-accent transition">+ Recovery</button>
                            <button type="button" @click="addStep('cool_down')" class="px-2.5 py-1 rounded bg-rl-surface-2 text-rl-text border border-rl-border text-[11px] font-semibold hover:border-rl-accent transition">+ Cool Down</button>
                        </div>
                    </div>

                    <div>
                        <label class="text-xs font-semibold text-rl-secondary block mb-1">Description</label>
                        <textarea v-model="form.description" rows="2" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-rl-border">
                        <button type="button" class="px-3.5 py-2 rounded-md bg-rl-surface-2 text-rl-secondary border border-rl-border text-xs font-bold hover:text-rl-text uppercase tracking-wider" @click="closeForm">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs uppercase tracking-wider hover:opacity-90 transition">Simpan</button>
                    </div>
                </form>
            </div>
        </div>



        <div v-if="showRaceModal" class="fixed inset-0 z-[1050] overflow-y-auto flex items-start sm:items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/75" @click="showRaceModal = false"></div>
            <div class="relative z-10 w-full max-w-lg mx-auto my-auto bg-rl-surface border border-rl-border rounded-lg p-5 shadow-xl text-rl-text">
                <div class="flex justify-between items-center mb-4 pb-3 border-b border-rl-border">
                    <h3 class="text-rl-text font-bold text-base font-display flex items-center gap-2">
                        Add Race Event
                    </h3>
                    <button class="w-7 h-7 rounded bg-rl-surface-2 border border-rl-border text-rl-muted hover:text-rl-text flex items-center justify-center text-xs transition" @click="showRaceModal = false" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <form @submit.prevent="saveRace" class="space-y-3">
                    <div class="mb-3 bg-rl-surface-2 p-3 rounded-md border border-rl-border relative">
                        <label class="text-xs font-semibold text-rl-secondary block mb-1.5">Pilih Event Resmi</label>
                        
                        <!-- Search Input -->
                        <div class="relative">
                            <input 
                                type="text" 
                                v-model="eventSearchQuery"
                                @focus="showEventDropdown = true"
                                placeholder="Cari nama event..."
                                class="w-full bg-rl-surface border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none pl-8"
                            >
                            <span class="absolute left-3 top-2.5 text-rl-muted text-xs"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <button type="button" v-if="eventSearchQuery" @click="eventSearchQuery = ''; showEventDropdown = false" class="absolute right-3 top-2 text-rl-muted hover:text-rl-text text-xs"><i class="fa-solid fa-xmark"></i></button>
                        </div>

                        <!-- Dropdown List -->
                        <div v-if="showEventDropdown && filteredEvents.length > 0" 
                            class="absolute left-0 right-0 mt-2 bg-rl-surface border border-rl-border rounded-md shadow-xl z-50 max-h-60 overflow-y-auto">
                            <ul>
                                <li v-for="event in filteredEvents" :key="event.id"
                                    @click="selectRuangLariEvent(event)"
                                    class="px-3 py-2 hover:bg-rl-surface-2 cursor-pointer border-b border-rl-border last:border-0"
                                >
                                    <div class="text-xs font-bold text-rl-text">@{{ event.name }}</div>
                                    <div class="text-[11px] text-rl-muted flex justify-between mt-1">
                                        <span>@{{ formatDate(event.start_at) }}</span>
                                        <span>@{{ event.location_name }}</span>
                                    </div>
                                </li>
                            </ul>
                        </div>
                        <div v-else-if="showEventDropdown && filteredEvents.length === 0 && !loadingEvents" class="absolute left-0 right-0 mt-2 bg-rl-surface border border-rl-border rounded-md p-3 text-center text-rl-muted text-xs z-50">
                            Event tidak ditemukan.
                        </div>

                        <div v-if="loadingEvents" class="text-[11px] text-rl-accent mt-1">Memuat event...</div>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-rl-secondary block mb-1">Race Name</label>
                        <input type="text" v-model="raceForm.name" required placeholder="e.g. Jakarta Marathon 2025" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-rl-secondary block mb-1">Date</label>
                        <input type="date" v-model="raceForm.date" required class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-rl-secondary block mb-1">Distance</label>
                        <div class="grid grid-cols-4 gap-2 mb-2">
                            <button type="button" @click="setRaceDist(5, '5K')" class="px-2 py-1.5 rounded border text-xs font-bold transition" :class="raceForm.distLabel==='5K' ? 'bg-rl-accent text-rl-accent-fg border-transparent' : 'bg-rl-surface-2 text-rl-secondary border-rl-border hover:text-rl-text'">5K</button>
                            <button type="button" @click="setRaceDist(10, '10K')" class="px-2 py-1.5 rounded border text-xs font-bold transition" :class="raceForm.distLabel==='10K' ? 'bg-rl-accent text-rl-accent-fg border-transparent' : 'bg-rl-surface-2 text-rl-secondary border-rl-border hover:text-rl-text'">10K</button>
                            <button type="button" @click="setRaceDist(21.1, 'HM')" class="px-2 py-1.5 rounded border text-xs font-bold transition" :class="raceForm.distLabel==='HM' ? 'bg-rl-accent text-rl-accent-fg border-transparent' : 'bg-rl-surface-2 text-rl-secondary border-rl-border hover:text-rl-text'">HM</button>
                            <button type="button" @click="setRaceDist(42.2, 'FM')" class="px-2 py-1.5 rounded border text-xs font-bold transition" :class="raceForm.distLabel==='FM' ? 'bg-rl-accent text-rl-accent-fg border-transparent' : 'bg-rl-surface-2 text-rl-secondary border-rl-border hover:text-rl-text'">FM</button>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="number" step="0.01" v-model="raceForm.distance" placeholder="Custom" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none">
                            <span class="text-rl-muted text-xs font-mono">km</span>
                        </div>
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-rl-secondary block mb-1">Goal Time (Optional)</label>
                        <input type="text" v-model="raceForm.goal_time" placeholder="hh:mm:ss" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text font-mono text-xs focus:border-rl-accent focus:outline-none">
                    </div>
                    <div>
                        <label class="text-xs font-semibold text-rl-secondary block mb-1">Notes / Website</label>
                        <textarea v-model="raceForm.notes" rows="2" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none"></textarea>
                    </div>
                    
                    <div class="flex justify-end gap-2 pt-3 border-t border-rl-border">
                        <button type="button" class="px-3.5 py-2 rounded-md bg-rl-surface-2 text-rl-secondary border border-rl-border text-xs font-bold hover:text-rl-text uppercase tracking-wider" @click="showRaceModal = false">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs uppercase tracking-wider hover:opacity-90 transition">Simpan Race</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Reschedule Modal -->
        <div v-if="showRescheduleModal" class="fixed inset-0 z-[250] overflow-y-auto flex items-start sm:items-center justify-center p-4">
            <div class="fixed inset-0 bg-black/75" @click="showRescheduleModal = false"></div>
            <div class="relative z-10 w-full max-w-lg mx-auto my-auto bg-rl-surface border border-rl-border rounded-lg p-5 sm:p-6 shadow-xl text-rl-text">
                <div class="flex justify-between items-center mb-4 pb-3 border-b border-rl-border">
                    <h3 class="text-rl-text font-bold text-base font-display flex items-center gap-2">
                        Reschedule Program
                    </h3>
                    <button class="w-7 h-7 rounded bg-rl-surface-2 border border-rl-border text-rl-muted hover:text-rl-text flex items-center justify-center text-xs transition" @click="showRescheduleModal = false" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>

                <!-- Tabs selection -->
                <div class="grid grid-cols-2 p-1 bg-rl-surface-2 border border-rl-border rounded-md mb-5 gap-1">
                    <button type="button" 
                            class="py-2 rounded text-xs font-bold transition text-center"
                            :class="rescheduleTab === 'standard' ? 'bg-rl-accent text-rl-accent-fg shadow-sm' : 'text-rl-muted hover:text-rl-text'"
                            @click="rescheduleTab = 'standard'">
                        Standard Shift
                    </button>
                    <button type="button" 
                            class="py-2 rounded text-xs font-bold transition text-center"
                            :class="rescheduleTab === 'adaptive' ? 'bg-rl-accent text-rl-accent-fg shadow-sm' : 'text-rl-muted hover:text-rl-text'"
                            @click="rescheduleTab = 'adaptive'">
                        Scientific / Adaptive
                    </button>
                </div>

                <!-- Program Info Header -->
                <div class="bg-rl-surface-2 border border-rl-border rounded-md p-3.5 mb-5 space-y-1">
                    <p class="text-xs text-rl-muted">Program: <span class="font-bold text-rl-text">@{{ rescheduleTarget?.program?.title }}</span></p>
                    <p class="text-xs text-rl-muted" v-if="rescheduleTarget?.current_vdot">VDOT Saat Ini: <span class="font-bold font-mono text-rl-accent">@{{ Number(rescheduleTarget?.current_vdot).toFixed(1) }}</span></p>
                </div>

                <!-- STANDARD TAB -->
                <div v-if="rescheduleTab === 'standard'">
                    <p class="text-rl-secondary text-xs leading-relaxed mb-4">Geser jadwal seluruh program Anda ke tanggal mulai baru. Semua sesi mendatang akan otomatis disesuaikan.</p>
                    <form @submit.prevent="submitReschedule" class="space-y-4">
                        <div>
                            <label class="text-xs font-semibold text-rl-secondary block mb-1.5">Tanggal Mulai Baru</label>
                            <input type="date" v-model="rescheduleForm.new_start_date" required class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none">
                        </div>
                        
                        <div class="flex justify-end gap-2 pt-4 border-t border-rl-border">
                            <button type="button" class="px-3.5 py-2 rounded-md bg-rl-surface-2 text-rl-secondary border border-rl-border text-xs font-bold hover:text-rl-text uppercase tracking-wider" @click="showRescheduleModal = false">Batal</button>
                            <button type="submit" :disabled="rescheduleLoading" class="px-5 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs uppercase tracking-wider flex items-center gap-2 hover:opacity-90 transition disabled:opacity-50">
                                <span v-if="rescheduleLoading" class="animate-spin">⟳</span>
                                <span>Geser Jadwal</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- ADAPTIVE SCIENTIFIC TAB -->
                <div v-if="rescheduleTab === 'adaptive'" class="space-y-4">
                    <p class="text-rl-secondary text-xs leading-relaxed">Reschedule adaptif berdasarkan kondisi fisik Anda. Algoritma akan menghitung kurva detraining VDOT dan protokol pemulihan yang aman.</p>
                    
                    <div class="space-y-3.5">
                        <!-- Alasan Absen -->
                        <div>
                            <label class="text-xs font-semibold text-rl-secondary block mb-1">Alasan Absen / Tidak Latihan</label>
                            <select v-model="adaptiveRescheduleForm.reason" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none">
                                <option value="busy">Kesibukan / Halangan Acara</option>
                                <option value="sick">Sakit / Kurang Fit</option>
                                <option value="injury">Cedera Otot / Sendi</option>
                            </select>
                        </div>

                        <!-- Jumlah Hari Absen -->
                        <div>
                            <label class="text-xs font-semibold text-rl-secondary block mb-1">Jumlah Hari Absen Latihan</label>
                            <div class="flex items-center gap-2">
                                <input type="number" v-model.number="adaptiveRescheduleForm.days_missed" min="0" required class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text font-mono text-xs focus:border-rl-accent focus:outline-none">
                                <span class="text-rl-muted text-xs font-medium">hari</span>
                            </div>
                        </div>

                        <!-- Tanggal Mulai Kembali -->
                        <div>
                            <label class="text-xs font-semibold text-rl-secondary block mb-1">Tanggal Aktif Kembali</label>
                            <input type="date" v-model="adaptiveRescheduleForm.start_date" required class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-rl-accent focus:outline-none">
                        </div>

                        <!-- Opsi Cedera tambahan -->
                        <div v-if="adaptiveRescheduleForm.reason === 'injury'" class="p-3.5 bg-red-500/10 border border-red-500/30 rounded-md space-y-3">
                            <div>
                                <label class="text-xs font-semibold text-red-500 block mb-1">Tingkat Cedera</label>
                                <select v-model="adaptiveRescheduleForm.injury_severity" class="w-full bg-rl-surface border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-red-500 focus:outline-none">
                                    <option value="minor">Ringan (Absen &lt; 7 hari, pemulihan 1 minggu)</option>
                                    <option value="moderate">Sedang/Berat (Absen &gt; 7 hari, pemulihan 2 minggu)</option>
                                </select>
                            </div>
                            <div>
                                <label class="text-xs font-semibold text-red-500 block mb-1">Bagian Tubuh yang Cedera</label>
                                <input type="text" v-model="adaptiveRescheduleForm.body_part" placeholder="Misal: Knee, Ankle, Shin splints" class="w-full bg-rl-surface border border-rl-border rounded-md px-3 py-2 text-rl-text text-xs focus:border-red-500 focus:outline-none">
                            </div>
                        </div>

                        <!-- Catatan tambahan -->
                        <div>
                            <label class="text-xs font-semibold text-rl-secondary block mb-1">Catatan</label>
                            <textarea v-model="adaptiveRescheduleForm.notes" rows="2" placeholder="Bagaimana kondisi fisik Anda sekarang?" class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2 text-xs text-rl-text focus:border-rl-accent focus:outline-none"></textarea>
                        </div>

                        <!-- Action Buttons: Preview & Apply -->
                        <div class="pt-3.5 border-t border-rl-border flex justify-end gap-2">
                            <button type="button" class="px-3.5 py-2 rounded-md bg-rl-surface-2 text-rl-secondary border border-rl-border text-xs font-bold hover:text-rl-text uppercase tracking-wider" @click="showRescheduleModal = false">Batal</button>
                            <button type="button" @click="getAdaptivePreview" :disabled="previewLoading" class="flex-1 py-2 px-4 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs uppercase tracking-wider flex items-center justify-center gap-2 hover:opacity-90 transition disabled:opacity-50">
                                <span v-if="previewLoading" class="animate-spin">⟳</span>
                                <span>Preview Rencana Reschedule</span>
                            </button>
                        </div>
                    </div>

                    <!-- PREVIEW SECTION -->
                    <div v-if="adaptivePreview" class="mt-4 p-4 bg-rl-surface-2 border border-rl-border rounded-md space-y-3">
                        <h4 class="text-rl-text font-bold text-xs border-b border-rl-border pb-2">Hasil Analisis &amp; Jadwal Baru</h4>
                        
                        <div class="grid grid-cols-2 gap-2 text-xs text-rl-secondary">
                            <div>VDOT Baru: <span class="text-rl-accent font-mono font-bold">@{{ Number(adaptivePreview.adjusted_vdot).toFixed(1) }}</span></div>
                            <div v-if="adaptivePreview.adjusted_vdot < (rescheduleTarget?.current_vdot || rescheduleTarget?.program?.vdot)">
                                Penurunan VDOT: <span class="text-red-500 font-mono font-bold">-@{{ Number((rescheduleTarget?.current_vdot || rescheduleTarget?.program?.vdot) - adaptivePreview.adjusted_vdot).toFixed(1) }}</span>
                            </div>
                        </div>

                        <p class="text-[11px] text-rl-muted leading-relaxed">Sistem telah menjadwalkan sesi pemulihan (Easy recovery) dan menyesuaikan beban volume lari agar Anda terhindar dari risiko cedera (batas ACWR 1.3).</p>

                        <!-- Preview Sesi Latihan Baru -->
                        <div class="max-h-40 overflow-y-auto space-y-1.5 border border-rl-border rounded-md p-2 bg-rl-surface">
                            <div v-for="(session, index) in adaptivePreview.sessions" :key="index" class="text-[11px] p-2 rounded bg-rl-surface-2 border border-rl-border flex justify-between items-start gap-2">
                                <div>
                                    <div class="text-rl-text font-bold">@{{ formatDate(session.date) }} - Week @{{ session.week }}</div>
                                    <div class="text-rl-muted">@{{ session.description }}</div>
                                </div>
                                <div class="text-rl-accent font-bold text-right shrink-0">
                                    <div>@{{ session.type }}</div>
                                    <div class="text-rl-muted text-[10px] font-mono" v-if="session.distance > 0">@{{ session.distance }} km</div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" class="px-3.5 py-2 rounded-md bg-rl-surface border border-rl-border text-rl-secondary hover:text-rl-text text-xs font-bold uppercase tracking-wider" @click="showRescheduleModal = false">Batal</button>
                            <button type="button" @click="submitAdaptiveReschedule" :disabled="rescheduleLoading" class="px-5 py-2 rounded-md bg-rl-accent text-rl-accent-fg font-bold text-xs uppercase tracking-wider flex items-center gap-2 hover:opacity-90 transition disabled:opacity-50">
                                <span v-if="rescheduleLoading" class="animate-spin">⟳</span>
                                <span>Terapkan Reschedule</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>


        <!-- Strava Graph Modal -->
        <div v-if="showStravaGraphModal" class="fixed inset-0 z-[1200] flex items-center justify-center p-4 bg-black/80">
            <div class="w-full max-w-5xl h-[80vh] bg-rl-surface border border-rl-border rounded-lg p-5 relative flex flex-col shadow-xl text-rl-text">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-bold text-[#FC4C02] font-display uppercase flex items-center gap-2">
                        <svg role="img" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5"><path d="M15.387 17.944l-2.089-4.116h-3.065L15.387 24l5.15-10.172h-3.066m-7.008-5.599l2.836 5.598h4.172L10.463 0l-7 13.828h4.169"/></svg>
                        Strava Analysis
                    </h3>
                    <button @click="showStravaGraphModal = false" class="w-7 h-7 rounded bg-rl-surface-2 border border-rl-border text-rl-muted hover:text-rl-text flex items-center justify-center text-xs transition" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <div class="flex-grow relative bg-rl-surface-2 rounded-md border border-rl-border p-3">
                    <canvas id="stravaMetricsChartFullscreen" class="w-full h-full"></canvas>
                </div>
            </div>
        </div>

        <div class="fixed bottom-0 left-4 right-4 z-[900] md:hidden pointer-events-none">
            <div class="pointer-events-auto bg-rl-surface border border-rl-border rounded-lg shadow-xl px-2 py-1.5">
                <div class="grid grid-cols-4 gap-1.5">
                    <button type="button" class="py-1.5 rounded text-[11px] font-bold transition flex flex-col items-center justify-center gap-0.5"
                            :class="activeDock === 'today' ? 'bg-rl-accent text-rl-accent-fg' : 'bg-rl-surface-2 text-rl-secondary border border-rl-border'"
                            @click="scrollToSection('today')">
                        <span class="text-xs">•</span>
                        <span>Today</span>
                    </button>
                    <button type="button" class="py-1.5 rounded text-[11px] font-bold transition flex flex-col items-center justify-center gap-0.5"
                            :class="activeDock === 'calendar' ? 'bg-rl-accent text-rl-accent-fg' : 'bg-rl-surface-2 text-rl-secondary border border-rl-border'"
                            @click="scrollToSection('calendar')">
                        <span class="text-xs"><i class="fa-regular fa-calendar"></i></span>
                        <span>Calendar</span>
                    </button>
                    <button type="button" class="py-1.5 rounded bg-rl-accent text-rl-accent-fg text-[11px] font-bold transition flex flex-col items-center justify-center gap-0.5 shadow-sm"
                            @click="openMobileAddSheet">
                        <span class="text-xs">+</span>
                        <span>Add</span>
                    </button>
                    <button type="button" class="py-1.5 rounded bg-rl-surface-2 text-rl-secondary border border-rl-border text-[11px] font-bold transition flex flex-col items-center justify-center gap-0.5"
                            @click="showHeaderActions = true">
                        <span class="text-xs"><i class="fa-solid fa-ellipsis"></i></span>
                        <span>More</span>
                    </button>
                </div>
            </div>
        </div>

    </div>
</div>
</div>
