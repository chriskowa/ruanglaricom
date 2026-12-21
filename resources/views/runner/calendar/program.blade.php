<section id="runner-program-calendar" aria-labelledby="program-calendar-title"
         class="glass-panel min-w-0 rounded-lg p-4 md:p-6"
         @if($dashboardCalendar ?? false)
             :class="activeMobileTab === 'programs' ? 'hidden lg:block' : 'block'"
         @else
             v-show="!agendaMode"
         @endif>
    <div class="flex flex-wrap items-center justify-between gap-2.5 mb-4 border-b border-rl-border pb-3">
        <div class="flex items-center gap-2 shrink-0">
            <h3 id="program-calendar-title" class="text-sm font-bold text-rl-text font-display">{{ ($dashboardCalendar ?? false) ? 'Kalender program' : 'Kalender latihan' }}</h3>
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
</section>
