<!-- Macro / Micro Planning Matrix (National Coach Spreadsheet Format) -->
<section class="glass-panel rounded-lg p-5 sm:p-6 space-y-5" aria-labelledby="planning-matrix-heading">
    <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4 border-b border-slate-800 pb-4">
        <div>
            <h2 id="planning-matrix-heading" class="text-lg font-semibold text-white">Planning Matrix (Macro / Micro Cycle)</h2>
            <p class="text-xs text-slate-300 mt-0.5">
                Rancang volume mingguan dan progres kecepatan (VCR m/s &amp; pace) untuk seluruh siklus dalam satu tabel. Klik nomor pekan untuk lompat ke jadwal kalender.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="applyMatrixPreset('12w')" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-medium text-slate-200 transition">
                Preset 12W
            </button>
            <button type="button" @click="applyMatrixPreset('16w')" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-medium text-slate-200 transition">
                Preset 16W
            </button>
            <button type="button" @click="applyMatrixPreset('3to1')" class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-medium text-slate-200 transition">
                Kurva 3:1 Deload
            </button>
            <button type="button" @click="syncMatrixWeeks" class="px-3 py-1.5 rounded-md bg-slate-900 hover:bg-slate-800 border border-slate-700 text-xs font-medium text-neon transition">
                Sesuaikan @{{ form.duration_weeks }}W
            </button>
            <button type="button" @click="generateWeekSkeleton" class="px-3 py-1.5 rounded-md bg-neon text-slate-950 hover:bg-white text-xs font-bold transition">
                Isi Kerangka W@{{ currentWeek }}
            </button>
            @if(isset($program) && $program->id)
                <a href="{{ route('coach.programs.print-sheet', $program->id) }}" target="_blank" rel="noopener"
                    class="px-3 py-1.5 rounded-md bg-slate-800 hover:bg-slate-700 border border-slate-700 text-xs font-medium text-white transition">
                    Cetak Sheet
                </a>
            @else
                <span class="px-3 py-1.5 rounded-md bg-slate-900 border border-slate-800 text-xs text-slate-400 cursor-not-allowed" title="Simpan program terlebih dahulu untuk mencetak sheet">
                    Cetak Sheet
                </span>
            @endif
        </div>
    </div>

    <!-- Top Test 1 / Target / Achieve / Max Vol Row -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
        <!-- Test 1 -->
        <div class="bg-slate-950 border border-slate-800 rounded-md p-3.5 space-y-2">
            <div class="flex items-center justify-between gap-2">
                <label class="text-xs font-semibold text-white">Test 1 (Baseline)</label>
                <select v-model="matrix.test_type" class="bg-slate-900 border border-slate-700 rounded px-2 py-0.5 text-[11px] text-white outline-none">
                    <option value="cooper12">Cooper 12' (m)</option>
                    <option value="balke15">Balke 15' (m)</option>
                    <option value="5k">5K (waktu)</option>
                    <option value="10k">10K (waktu)</option>
                    <option value="21k">21K (waktu)</option>
                    <option value="42k">42K (waktu)</option>
                </select>
            </div>
            <input
                type="text"
                v-model="matrix.test_value"
                :placeholder="isMatrixDistanceTest ? 'mis. 2800' : 'mis. 00:20:00'"
                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-1.5 text-sm font-mono text-white outline-none focus:border-slate-500"
            >
            <div class="flex items-center justify-between text-[11px] text-slate-300 font-mono tabular-nums">
                <span>VCR: <strong class="text-white">@{{ matrixTestVcr ? matrixTestVcr.toFixed(2) + ' m/s' : '-' }}</strong></span>
                <span>Pace: <strong class="text-white">@{{ matrixTestVcr ? vcrToPace(matrixTestVcr) : '-' }}</strong></span>
            </div>
        </div>

        <!-- Target -->
        <div class="bg-slate-950 border border-slate-800 rounded-md p-3.5 space-y-2">
            <label class="text-xs font-semibold text-white block">Target</label>
            <input
                type="text"
                v-model="matrix.target_value"
                :placeholder="isMatrixDistanceTest ? 'mis. 3050' : 'mis. 00:19:24'"
                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-1.5 text-sm font-mono text-white outline-none focus:border-slate-500"
            >
            <div class="flex items-center justify-between text-[11px] text-slate-300 font-mono tabular-nums">
                <span>VCR: <strong class="text-neon">@{{ matrixTargetVcr ? matrixTargetVcr.toFixed(2) + ' m/s' : '-' }}</strong></span>
                <span>Delta: <strong class="text-white">@{{ matrixVcrDeltaLabel }}</strong></span>
            </div>
        </div>

        <!-- Max Volume -->
        <div class="bg-slate-950 border border-slate-800 rounded-md p-3.5 space-y-2">
            <label class="text-xs font-semibold text-white block">Max. Vol (km / pekan)</label>
            <input
                type="number"
                min="5"
                max="300"
                step="1"
                v-model.number="matrix.max_volume"
                placeholder="mis. 50"
                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-1.5 text-sm font-mono text-white outline-none focus:border-slate-500"
            >
            <div class="flex items-center justify-between text-[11px] text-slate-300 font-mono tabular-nums">
                <span>Total Rencana:</span>
                <strong class="text-white">@{{ matrixTotalPlannedKm }} km</strong>
            </div>
        </div>

        <!-- Achieve (Real Result Optional) -->
        <div class="bg-slate-950 border border-slate-800 rounded-md p-3.5 space-y-2">
            <label class="text-xs font-semibold text-white block">Achieve (Opsional)</label>
            <input
                type="text"
                v-model="matrix.achieve_value"
                :placeholder="isMatrixDistanceTest ? 'Hasil tes terbaru' : 'Waktu aktual'"
                class="w-full bg-slate-900 border border-slate-700 rounded-md px-3 py-1.5 text-sm font-mono text-white outline-none focus:border-slate-500"
            >
            <div class="flex items-center justify-between text-[11px] text-slate-300 font-mono tabular-nums">
                <span>VCR Aktual:</span>
                <strong class="text-white">@{{ matrixAchieveVcr ? matrixAchieveVcr.toFixed(2) + ' m/s' : 'Belum diisi' }}</strong>
            </div>
        </div>
    </div>

    <!-- Macro / Micro Spreadsheet Grid -->
    <div class="overflow-x-auto rounded-lg border border-slate-800">
        <table class="w-full border-collapse text-xs font-mono tabular-nums">
            <thead>
                <tr class="bg-slate-950 border-b border-slate-800">
                    <th class="text-left px-3 py-2 text-[11px] font-sans font-semibold text-slate-300 uppercase sticky left-0 bg-slate-950 border-r border-slate-800 min-w-[110px]">FASE</th>
                    <th v-for="w in matrix.weeks" :key="'ph-' + w.week"
                        class="px-2 py-2 text-center border-r border-slate-800 last:border-r-0 min-w-[68px]"
                        :class="phaseHeaderClass(w.phase)">
                        <select v-model="w.phase" class="bg-transparent text-[10px] font-sans font-bold uppercase text-center outline-none cursor-pointer w-full">
                            <option value="BASE" class="bg-slate-900 text-white">BASE</option>
                            <option value="BUILD" class="bg-slate-900 text-white">BUILD</option>
                            <option value="PEAK" class="bg-slate-900 text-white">PEAK</option>
                            <option value="TAP" class="bg-slate-900 text-white">TAP</option>
                        </select>
                    </th>
                </tr>
                <tr class="bg-slate-950 border-b border-slate-800 text-slate-300">
                    <th class="text-left px-3 py-1.5 text-[11px] font-sans font-semibold uppercase sticky left-0 bg-slate-950 border-r border-slate-800">MACRO</th>
                    <td v-for="w in matrix.weeks" :key="'mc-' + w.week" class="px-2 py-1.5 text-center border-r border-slate-800 last:border-r-0 text-slate-200 font-semibold">
                        @{{ phaseMacroNumber(w.phase) }}
                    </td>
                </tr>
                <tr class="bg-slate-900 border-b border-slate-800">
                    <th class="text-left px-3 py-1.5 text-[11px] font-sans font-semibold text-white uppercase sticky left-0 bg-slate-900 border-r border-slate-800">MICRO</th>
                    <td v-for="w in matrix.weeks" :key="'wk-' + w.week" class="p-1 text-center border-r border-slate-800 last:border-r-0">
                        <button type="button" @click="currentWeek = w.week"
                            class="w-full py-1 rounded text-xs font-bold transition"
                            :class="currentWeek === w.week ? 'bg-neon text-slate-950' : 'text-slate-200 hover:bg-slate-800'">
                            W@{{ w.week }}
                        </button>
                    </td>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-800">
                <!-- % Max Vol -->
                <tr class="bg-slate-900/60">
                    <th class="text-left px-3 py-2 text-[11px] font-sans font-semibold text-slate-200 sticky left-0 bg-slate-900 border-r border-slate-800">% MAX VOL</th>
                    <td v-for="w in matrix.weeks" :key="'pct-' + w.week" class="p-1 border-r border-slate-800 last:border-r-0">
                        <div class="flex items-center justify-center bg-slate-950 border border-slate-800 rounded px-1">
                            <input type="number" min="0" max="130" step="1" v-model.number="w.pct"
                                class="w-10 bg-transparent text-center text-white text-xs py-1 outline-none">
                            <span class="text-[10px] text-slate-400">%</span>
                        </div>
                    </td>
                </tr>
                <!-- Target Volume (KM) -->
                <tr class="bg-slate-950/60">
                    <th class="text-left px-3 py-2 text-[11px] font-sans font-semibold text-slate-200 sticky left-0 bg-slate-950 border-r border-slate-800">VOLUME (km)</th>
                    <td v-for="w in matrix.weeks" :key="'vol-' + w.week" class="px-2 py-2 text-center border-r border-slate-800 last:border-r-0 font-semibold text-white">
                        @{{ calcWeekTargetKm(w) }}
                    </td>
                </tr>
                <!-- VCR Progression -->
                <tr class="bg-slate-900/60">
                    <th class="text-left px-3 py-2 text-[11px] font-sans font-semibold text-slate-200 sticky left-0 bg-slate-900 border-r border-slate-800">VCR STEP</th>
                    <td v-for="(w, idx) in matrix.weeks" :key="'vcr-' + w.week" class="px-2 py-2 text-center border-r border-slate-800 last:border-r-0 text-slate-200">
                        <span v-if="matrixTestVcr || matrixTargetVcr">@{{ calcWeekVcr(idx) }}</span>
                        <span v-else class="text-slate-400">-</span>
                    </td>
                </tr>
                <!-- Scheduled KM in Calendar -->
                <tr class="bg-slate-950/60">
                    <th class="text-left px-3 py-2 text-[11px] font-sans font-semibold text-slate-200 sticky left-0 bg-slate-950 border-r border-slate-800">TERISI (km)</th>
                    <td v-for="w in matrix.weeks" :key="'act-' + w.week" class="px-2 py-2 text-center border-r border-slate-800 last:border-r-0 font-semibold"
                        :class="weekFillClass(w)">
                        @{{ getWeekScheduledKm(w.week) }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Active Week Summary (Distribution %) & Quick Copy Range -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 pt-1">
        <!-- Distribution Breakdown for Active Week -->
        <div class="lg:col-span-2 bg-slate-950 border border-slate-800 rounded-md p-4 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="text-xs font-semibold text-white">
                    Ringkasan Distribusi Pekan @{{ currentWeek }}
                    <span class="text-slate-400 font-normal ml-1">(@{{ activeWeekPhase }})</span>
                </div>
                <div class="text-xs font-mono tabular-nums" :class="activeWeekSummary.qualityPct > 20 ? 'text-amber-300 font-semibold' : 'text-slate-300'">
                    Total: <strong class="text-white">@{{ activeWeekSummary.totalKm }} km</strong>
                    <span v-if="activeWeekTargetKm > 0"> / @{{ activeWeekTargetKm }} km</span>
                    <span v-if="activeWeekSummary.qualityPct > 20" class="ml-2">(Kualitas @{{ activeWeekSummary.qualityPct }}% &gt; 20%)</span>
                </div>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-2 text-center text-xs font-mono tabular-nums">
                <div class="bg-slate-900 border border-slate-800 rounded p-2">
                    <div class="text-[10px] font-sans font-semibold text-slate-300">RR</div>
                    <div class="text-white font-bold mt-0.5">@{{ activeWeekSummary.buckets.RR.pct }}%</div>
                    <div class="text-[10px] text-slate-400">@{{ activeWeekSummary.buckets.RR.km }} km</div>
                </div>
                <div class="bg-slate-900 border border-slate-800 rounded p-2">
                    <div class="text-[10px] font-sans font-semibold text-slate-300">EN (Easy)</div>
                    <div class="text-white font-bold mt-0.5">@{{ activeWeekSummary.buckets.EN.pct }}%</div>
                    <div class="text-[10px] text-slate-400">@{{ activeWeekSummary.buckets.EN.km }} km</div>
                </div>
                <div class="bg-slate-900 border border-slate-800 rounded p-2">
                    <div class="text-[10px] font-sans font-semibold text-slate-300">LR</div>
                    <div class="text-white font-bold mt-0.5">@{{ activeWeekSummary.buckets.LR.pct }}%</div>
                    <div class="text-[10px] text-slate-400">@{{ activeWeekSummary.buckets.LR.km }} km</div>
                </div>
                <div class="bg-slate-900 border border-slate-800 rounded p-2">
                    <div class="text-[10px] font-sans font-semibold text-slate-300">TH (Tempo)</div>
                    <div class="text-white font-bold mt-0.5">@{{ activeWeekSummary.buckets.TH.pct }}%</div>
                    <div class="text-[10px] text-slate-400">@{{ activeWeekSummary.buckets.TH.km }} km</div>
                </div>
                <div class="bg-slate-900 border border-slate-800 rounded p-2">
                    <div class="text-[10px] font-sans font-semibold text-slate-300">SP (Speed)</div>
                    <div class="text-white font-bold mt-0.5">@{{ activeWeekSummary.buckets.SP.pct }}%</div>
                    <div class="text-[10px] text-slate-400">@{{ activeWeekSummary.buckets.SP.km }} km</div>
                </div>
                <div class="bg-slate-900 border border-slate-800 rounded p-2">
                    <div class="text-[10px] font-sans font-semibold text-slate-300">WU + CD</div>
                    <div class="text-white font-bold mt-0.5">@{{ activeWeekSummary.buckets.WUCD.pct }}%</div>
                    <div class="text-[10px] text-slate-400">@{{ activeWeekSummary.buckets.WUCD.km }} km</div>
                </div>
                <div class="bg-slate-900 border border-slate-800 rounded p-2">
                    <div class="text-[10px] font-sans font-semibold text-slate-300">ST (Sesi)</div>
                    <div class="text-white font-bold mt-0.5">@{{ activeWeekSummary.strengthCount }}</div>
                    <div class="text-[10px] text-slate-400">kekuatan</div>
                </div>
            </div>
        </div>

        <!-- Copy Week to Range (Quick Coaching Workflow) -->
        <div class="bg-slate-950 border border-slate-800 rounded-md p-4 flex flex-col justify-between gap-3">
            <div>
                <div class="text-xs font-semibold text-white">Duplikat Pola Pekan</div>
                <p class="text-[11px] text-slate-400 mt-0.5">Salin seluruh sesi Pekan @{{ currentWeek }} ke rentang pekan lain sekaligus.</p>
            </div>
            <div class="flex items-center gap-2 text-xs">
                <span class="text-slate-300">Ke W</span>
                <input type="number" min="1" :max="form.duration_weeks" v-model.number="copyTargetFrom"
                    class="w-14 bg-slate-900 border border-slate-700 rounded px-2 py-1 text-white font-mono text-center outline-none">
                <span class="text-slate-300">s/d W</span>
                <input type="number" min="1" :max="form.duration_weeks" v-model.number="copyTargetTo"
                    class="w-14 bg-slate-900 border border-slate-700 rounded px-2 py-1 text-white font-mono text-center outline-none">
                <button type="button" @click="copyWeekToRange" class="px-3 py-1.5 rounded-md bg-neon text-slate-950 font-bold text-xs hover:bg-white transition shrink-0">
                    Salin
                </button>
            </div>
        </div>
    </div>
</section>
