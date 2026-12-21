<div class="agenda-toolbar">
    <h2>Kalender latihan</h2>
    @if($dashboardCalendar ?? false)
        <a href="#runner-program-calendar" class="inline-flex items-center gap-2 min-h-[44px] text-sm font-semibold text-rl-accent">
            Kalender lengkap <span aria-hidden="true">&darr;</span>
        </a>
    @else
        <div class="agenda-switch" role="group" aria-label="Tampilan kalender">
            <button type="button" :aria-pressed="agendaMode" @click="setAgendaMode(true)">Mingguan</button>
            <button type="button" :aria-pressed="!agendaMode" @click="setAgendaMode(false)">Kalender lengkap</button>
        </div>
    @endif
</div>
<div v-if="agendaMode" class="agenda-layout">
    <div class="agenda-summary">
        <div class="agenda-nav">
            <button type="button" aria-label="Minggu sebelumnya" @click="moveAgenda(-1)">&lsaquo;</button>
            <h3 aria-live="polite">@{{ agendaWeek.label }}</h3>
            <button type="button" aria-label="Minggu berikutnya" @click="moveAgenda(1)">&rsaquo;</button>
        </div>
        <template v-if="!agendaError && !agendaLoading">
            <div class="agenda-total">
                <div>
                    <strong>@{{ agendaWeek.km }}</strong> km
                    <div>Jarak terjadwal</div>
                </div>
                <div>
                    <strong>@{{ agendaWeek.completed }}</strong> / @{{ agendaWeek.planned }}
                    <div>Sesi selesai</div>
                </div>
            </div>
            <div class="agenda-chart" v-if="agendaWeek.days.some(day => day.km > 0)" aria-hidden="true">
                <div v-for="day in agendaWeek.days" :key="day.key" :class="{ current: day.today }">
                    <div class="agenda-track"><span :style="{ height: (day.km / agendaWeek.peak * 100) + '%' }"></span></div>
                    @{{ day.name }}
                </div>
            </div>
        </template>
        <div class="agenda-actions">
            <button type="button" @click="moveAgenda(0)">Hari ini</button>
            <button type="button" @click="openWeeklyTargetModal()">Atur target</button>
        </div>
    </div>
    <div class="agenda-list" :aria-busy="agendaLoading">
        <p v-if="agendaLoading" role="status" class="p-5">Memuat jadwal latihan...</p>
        <div v-else-if="agendaError" role="alert" class="p-5">
            Jadwal belum bisa dimuat.
            <button type="button" class="underline" @click="retryAgenda">Coba lagi</button>
        </div>
        <template v-else>
            <div v-for="day in agendaWeek.days" :key="day.key" class="agenda-day" :class="{ current: day.today }">
                <time :datetime="day.key" :aria-current="day.today ? 'date' : null">
                    @{{ day.name }} <strong>@{{ day.number }}</strong>
                </time>
                <div class="min-w-0">
                    <div v-if="day.today" class="agenda-today">Hari ini</div>
                    <button v-for="item in day.items" :key="item.event.id" type="button" class="agenda-session"
                            @click="showEventDetail({ event: item.event })">
                        <span class="min-w-0">
                            <strong>@{{ item.title }}</strong>
                            <small v-if="item.meta">@{{ item.meta }}</small>
                        </span>
                        <span class="agenda-status" :class="{ done: item.done }">@{{ item.status }} &rsaquo;</span>
                    </button>
                    <span v-if="!day.items.length" class="agenda-empty">Tidak ada jadwal</span>
                </div>
                <button type="button" class="agenda-add" :aria-label="'Tambah latihan pada ' + day.key" @click="openForm(day.key)">+</button>
            </div>
        </template>
    </div>
</div>
