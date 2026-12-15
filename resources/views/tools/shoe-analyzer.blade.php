@extends('layouts.pacerhub', ['supportsLightTheme' => true])

@section('title', 'TreadAI Shoe Analyzer — RuangLari Tools')
@section('meta_description', 'Analisis pola keausan outsole sepatu lari untuk mengestimasi sisa usia midsole, profil pendaratan kaki, risiko cedera, dan rekomendasi sepatu berikutnya.')

@section('content')
<div class="rl27-page min-h-screen pt-0 pb-16">
    <section class="rl27-tool-masthead">
        <div class="rl27-container">
            <nav class="rl27-tool-crumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span>/</span>
                <a href="{{ route('tools.index') }}">Running Tools</a>
                <span>/</span>
                <strong>TreadAI Shoe Analyzer</strong>
            </nav>
            <div class="rl27-tool-masthead-grid">
                <div>
                    <h1>TreadAI <span class="accent">Shoe Analyzer.</span></h1>
                    <p>Foto outsole sepatu lari Anda untuk membaca pola keausan, sisa usia aman midsole, profil pendaratan, risiko cedera, dan rekomendasi sepatu berikutnya.</p>
                </div>
                <div class="rl27-mono text-[11px] text-slate-300">
                    Foto diproses sementara · Tidak disimpan di server
                </div>
            </div>
        </div>
    </section>

    @include('tools.partials.tool-quickbar', ['active' => 'shoe'])

    <div class="rl27-container pt-8">
        <div id="shoe-analyzer-app" class="grid lg:grid-cols-[minmax(0,1.12fr)_minmax(0,0.88fr)] gap-6 items-start">
            <div class="space-y-5">
                <div class="rl27-tool-card relative overflow-hidden">
                    <div class="flex items-center justify-between pb-4 mb-5 border-b border-[var(--rl27-line)]">
                        <div>
                            <p class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">01 / Input Data</p>
                            <h2 class="text-lg md:text-xl font-bold mt-1" style="font-family: var(--rl27-display); color: var(--rl27-text);">Foto Outsole &amp; Jarak Tempuh</h2>
                        </div>
                        <span class="rl27-tool-row-tag">Langkah 1 / 2</span>
                    </div>

                    <div class="space-y-5">
                        <div
                            class="relative border-2 border-dashed rounded-lg px-4 py-8 flex flex-col items-center justify-center cursor-pointer transition"
                            style="background: var(--rl27-card-2); border-color: var(--rl27-line-strong);"
                            :style="dragOver ? 'border-color: var(--rl27-accent-text);' : ''"
                            @dragover.prevent="dragOver = true"
                            @dragleave.prevent="dragOver = false"
                            @drop.prevent="handleDrop"
                            @click="triggerFile"
                        >
                            <p class="text-sm font-bold text-center" style="color: var(--rl27-text);">
                                Tarik &amp; lepas foto outsole sepatu lari Anda
                            </p>
                            <p class="mt-1.5 text-xs text-center max-w-sm" style="color: var(--rl27-secondary);">
                                Ambil tampak bawah sepatu (outsole) dengan pencahayaan merata. Format JPG/PNG, maksimal 10MB.
                            </p>
                            <button
                                type="button"
                                class="rl27-btn rl27-btn-primary mt-4"
                                style="min-height: 40px; padding: 0 18px;"
                            >
                                Pilih Foto dari Galeri
                            </button>
                            <input
                                type="file"
                                accept="image/*"
                                class="hidden"
                                ref="fileInput"
                                @change="handleFileChange"
                            >
                            <p v-if="fileName" class="mt-3 text-xs font-mono truncate max-w-full" style="color: var(--rl27-accent-text);">
                                @{{ fileName }}
                            </p>
                        </div>

                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider mb-1.5" style="color: var(--rl27-secondary);">
                                    Perkiraan Total Jarak Tempuh Sepatu (km)
                                </label>
                                <input
                                    type="number"
                                    min="0"
                                    max="10000"
                                    step="10"
                                    v-model.number="estimatedMileage"
                                    class="rl27-tool-field font-mono"
                                    placeholder="Contoh: 350"
                                >
                                <p class="mt-1.5 text-xs" style="color: var(--rl27-muted);">
                                    Perkiraan kasar sudah cukup untuk membantu mengestimasi sisa nyawa midsole.
                                </p>
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider mb-2" style="color: var(--rl27-secondary);">
                                    Pola Keausan Outsole yang Paling Mirip
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                    <button type="button" class="rl27-tool-choice flex flex-col gap-0.5" :class="wearPattern === 'heel_lateral' ? 'is-selected' : ''" @click="setWearPattern('heel_lateral')">
                                        <span class="text-xs font-bold">Tumit luar lebih habis</span>
                                        <span class="rl27-choice-sub text-[11px]" style="color: var(--rl27-muted);">Jejak cenderung di sisi luar tumit.</span>
                                    </button>
                                    <button type="button" class="rl27-tool-choice flex flex-col gap-0.5" :class="wearPattern === 'heel_medial' ? 'is-selected' : ''" @click="setWearPattern('heel_medial')">
                                        <span class="text-xs font-bold">Tumit dalam lebih habis</span>
                                        <span class="rl27-choice-sub text-[11px]" style="color: var(--rl27-muted);">Jejak berat di sisi dalam tumit.</span>
                                    </button>
                                    <button type="button" class="rl27-tool-choice flex flex-col gap-0.5" :class="wearPattern === 'forefoot_lateral' ? 'is-selected' : ''" @click="setWearPattern('forefoot_lateral')">
                                        <span class="text-xs font-bold">Depan luar lebih habis</span>
                                        <span class="rl27-choice-sub text-[11px]" style="color: var(--rl27-muted);">Bagian luar forefoot menipis duluan.</span>
                                    </button>
                                    <button type="button" class="rl27-tool-choice flex flex-col gap-0.5" :class="wearPattern === 'forefoot_medial' ? 'is-selected' : ''" @click="setWearPattern('forefoot_medial')">
                                        <span class="text-xs font-bold">Depan dalam lebih habis</span>
                                        <span class="rl27-choice-sub text-[11px]" style="color: var(--rl27-muted);">Bagian dalam forefoot lebih terkikis.</span>
                                    </button>
                                    <button type="button" class="rl27-tool-choice flex flex-col gap-0.5" :class="wearPattern === 'midfoot' ? 'is-selected' : ''" @click="setWearPattern('midfoot')">
                                        <span class="text-xs font-bold">Tengah tapak paling habis</span>
                                        <span class="rl27-choice-sub text-[11px]" style="color: var(--rl27-muted);">Keausan fokus di midfoot.</span>
                                    </button>
                                    <button type="button" class="rl27-tool-choice flex flex-col gap-0.5" :class="wearPattern === 'even' ? 'is-selected' : ''" @click="setWearPattern('even')">
                                        <span class="text-xs font-bold">Merata</span>
                                        <span class="rl27-choice-sub text-[11px]" style="color: var(--rl27-muted);">Hampir semua area aus merata.</span>
                                    </button>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider mb-2" style="color: var(--rl27-secondary);">
                                        Simetri Kanan vs Kiri
                                    </label>
                                    <div class="flex flex-wrap gap-2">
                                        <button type="button" class="rl27-tool-choice text-xs font-semibold" style="padding: 8px 12px;" :class="wearSymmetry === 'symmetrical' ? 'is-selected' : ''" @click="setWearSymmetry('symmetrical')">
                                            Relatif seimbang
                                        </button>
                                        <button type="button" class="rl27-tool-choice text-xs font-semibold" style="padding: 8px 12px;" :class="wearSymmetry === 'asymmetrical' ? 'is-selected' : ''" @click="setWearSymmetry('asymmetrical')">
                                            Beda kanan vs kiri
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold uppercase tracking-wider mb-2" style="color: var(--rl27-secondary);">
                                        Area Sering Nyeri (Opsional)
                                    </label>
                                    <div class="flex flex-wrap gap-1.5">
                                        <button type="button" class="rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;" :class="painZones.has('knee') ? 'is-selected' : ''" @click="togglePainZone('knee')">Lutut</button>
                                        <button type="button" class="rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;" :class="painZones.has('shin') ? 'is-selected' : ''" @click="togglePainZone('shin')">Tulang kering</button>
                                        <button type="button" class="rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;" :class="painZones.has('it_band') ? 'is-selected' : ''" @click="togglePainZone('it_band')">IT Band</button>
                                        <button type="button" class="rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;" :class="painZones.has('achilles') ? 'is-selected' : ''" @click="togglePainZone('achilles')">Achilles</button>
                                        <button type="button" class="rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;" :class="painZones.has('plantar') ? 'is-selected' : ''" @click="togglePainZone('plantar')">Telapak kaki</button>
                                        <button type="button" class="rl27-tool-choice text-xs font-semibold" style="padding: 6px 10px;" :class="painZones.has('hip') ? 'is-selected' : ''" @click="togglePainZone('hip')">Pinggul</button>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-2">
                                <button
                                    type="button"
                                    class="rl27-btn rl27-btn-primary w-full disabled:opacity-40 disabled:cursor-not-allowed"
                                    :disabled="!canAnalyze"
                                    @click="startAnalysis"
                                >
                                    <span v-if="phase === 'idle' || phase === 'error'">Analisis Outsole Sekarang</span>
                                    <span v-else-if="phase === 'scanning'">Membaca Pola Keausan...</span>
                                    <span v-else>Analisis Ulang dengan Foto Lain</span>
                                </button>
                            </div>
                        </div>

                        <div v-if="errorMessage" class="text-xs text-rose-500 bg-rose-500/10 border border-rose-500/35 rounded-md px-3.5 py-2.5 font-semibold">
                            @{{ errorMessage }}
                        </div>
                    </div>
                </div>

                {{-- Image Preview Card --}}
                <div class="rl27-tool-card">
                    <div class="flex items-center justify-between mb-3">
                        <p class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">Preview Outsole</p>
                        <span class="rl27-mono text-[10px]" style="color: var(--rl27-muted);">Tampak Bawah</span>
                    </div>
                    <div class="relative flex items-center justify-center rounded-md border border-[var(--rl27-line)] overflow-hidden min-h-[220px]" style="background: var(--rl27-card-2);">
                        <template v-if="imagePreviewUrl">
                            <img :src="imagePreviewUrl" alt="Preview outsole sepatu lari" class="max-h-72 max-w-full object-contain">
                            <div v-if="phase === 'scanning'" class="absolute inset-0 flex flex-col items-center justify-center p-6 text-center" style="background: rgba(16, 23, 19, 0.88);">
                                <div class="w-12 h-12 rounded-md border-2 border-[var(--rl27-hero-accent)] flex items-center justify-center mb-3">
                                    <span class="rl27-mono text-xs font-bold" style="color: var(--rl27-hero-accent);">SCAN</span>
                                </div>
                                <p class="rl27-mono text-xs font-bold" style="color: var(--rl27-hero-accent);">MEMBACA POLA KEAUSAN...</p>
                                <p class="mt-1 text-xs text-slate-300 max-w-xs">
                                    Mengestimasi distribusi beban, pola pendaratan, dan nyawa midsole.
                                </p>
                            </div>
                        </template>
                        <template v-else>
                            <div class="text-center px-6 py-8">
                                <p class="text-sm font-bold" style="color: var(--rl27-text);">Belum ada foto outsole</p>
                                <p class="mt-1 text-xs max-w-xs mx-auto" style="color: var(--rl27-muted);">
                                    Upload foto tampak bawah sepatu lari Anda dengan cahaya jelas untuk melihat preview di sini.
                                </p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Right Results Column --}}
            <div class="space-y-5 rl27-sticky-aside">
                <div class="rl27-tool-card">
                    <div class="flex items-center justify-between pb-4 mb-4 border-b border-[var(--rl27-line)]">
                        <div>
                            <p class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">02 / Ringkasan</p>
                            <h2 class="text-lg font-bold mt-1" style="font-family: var(--rl27-display); color: var(--rl27-text);">Shoe Health &amp; Landing Profile</h2>
                        </div>
                        <div class="text-right">
                            <p class="rl27-mono text-[10px]" style="color: var(--rl27-muted);">Status</p>
                            <p class="text-sm md:text-base font-bold" :class="healthStatusColor">
                                @{{ displayHealthStatus }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between text-xs" style="color: var(--rl27-secondary);">
                                <span>Persentase keausan outsole</span>
                                <span class="font-mono font-bold" style="color: var(--rl27-text);">@{{ wearPercentageLabel }}</span>
                            </div>
                            <div class="w-full h-2.5 rounded-sm overflow-hidden" style="background: var(--rl27-card-2);">
                                <div class="h-2.5 rounded-sm transition-all duration-500" :class="healthBarColor" :style="{ width: wearBarWidth }"></div>
                            </div>
                            <p class="text-xs" style="color: var(--rl27-muted);">
                                Keausan di atas 80% umumnya menandakan midsole mulai kehilangan daya redam benturan.
                            </p>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div class="rl27-tool-panel" style="padding: 14px;">
                                <p class="rl27-mono text-[10px]" style="color: var(--rl27-muted);">Estimasi Jarak</p>
                                <p class="text-base font-bold font-mono mt-1" style="color: var(--rl27-text);">@{{ estimatedMileageLabel }}</p>
                                <p class="mt-1 text-[11px]" style="color: var(--rl27-muted);">Berdasarkan input jarak tempuh.</p>
                            </div>
                            <div class="rl27-tool-panel" style="padding: 14px;">
                                <p class="rl27-mono text-[10px]" style="color: var(--rl27-muted);">Sisa Aman Midsole</p>
                                <p class="text-base font-bold font-mono mt-1" :class="remainingKmColor">@{{ remainingKmLabel }}</p>
                                <p class="mt-1 text-[11px]" style="color: var(--rl27-muted);">Batas sebelum risiko cedera naik.</p>
                            </div>
                        </div>

                        <div class="border-t border-[var(--rl27-line)] pt-4">
                            <p class="rl27-mono text-[10px] mb-2" style="color: var(--rl27-muted);">Landing &amp; Support Profile</p>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="px-2.5 py-1 rounded text-xs font-bold" :class="landingBadgeColor">
                                    @{{ displayBiomechanicsType }}
                                </span>
                                <span class="text-xs" style="color: var(--rl27-secondary);">
                                    Profil pendaratan dari jejak outsole.
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rl27-tool-card space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <p class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">Risk Assessment</p>
                            <h2 class="text-base font-bold mt-1" style="font-family: var(--rl27-display); color: var(--rl27-text);">Peringatan Risiko Cedera</h2>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-xs border font-bold" :class="injuryLevelBadgeColor">
                            <span class="w-1.5 h-1.5 rounded-full" :class="injuryDotColor"></span>
                            <span>@{{ displayInjuryLevel }}</span>
                        </span>
                    </div>

                    <p class="text-xs sm:text-sm leading-relaxed" style="color: var(--rl27-secondary);">
                        @{{ injuryWarning }}
                    </p>

                    <div v-if="injuryList.length" class="space-y-1.5 pt-2 border-t border-[var(--rl27-line)]">
                        <p class="text-xs font-semibold" style="color: var(--rl27-muted);">Cedera yang paling sering muncul pada pola ini:</p>
                        <ul class="text-xs sm:text-sm space-y-1 list-disc list-inside" style="color: var(--rl27-text);">
                            <li v-for="injury in injuryList" :key="injury">@{{ injury }}</li>
                        </ul>
                    </div>
                </div>

                <div class="rl27-tool-card space-y-3">
                    <div>
                        <p class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">Next Gear</p>
                        <h2 class="text-base font-bold mt-1" style="font-family: var(--rl27-display); color: var(--rl27-text);">Kurasi Sepatu Berikutnya</h2>
                    </div>

                    <span class="inline-block px-2.5 py-1 rounded text-xs font-bold border" style="background: var(--rl-accent-soft); color: var(--rl27-accent-text); border-color: var(--rl27-line-strong);">
                        @{{ gearTypeLabel }}
                    </span>

                    <p class="text-xs sm:text-sm leading-relaxed" style="color: var(--rl27-secondary);">
                        @{{ gearReason }}
                    </p>

                    <div v-if="gearExamples.length" class="space-y-2 pt-2 border-t border-[var(--rl27-line)]">
                        <p class="text-xs" style="color: var(--rl27-muted);">Contoh lini sepatu dengan karakter mirip:</p>
                        <div class="flex flex-wrap gap-1.5">
                            <span v-for="model in gearExamples" :key="model" class="rl27-tool-row-tag">
                                @{{ model }}
                            </span>
                        </div>
                    </div>
                </div>

                <div class="rl27-tool-card space-y-2.5">
                    <div>
                        <p class="rl27-mono text-[10px]" style="color: var(--rl27-accent-text);">Coaching</p>
                        <h2 class="text-base font-bold mt-1" style="font-family: var(--rl27-display); color: var(--rl27-text);">Strength &amp; Mobility Focus</h2>
                    </div>

                    <p class="text-xs sm:text-sm leading-relaxed" style="color: var(--rl27-secondary);">
                        @{{ formAdvice }}
                    </p>
                    <p class="text-xs" style="color: var(--rl27-muted);">
                        Lakukan penguatan 2-3 kali seminggu lalu evaluasi pola keausan pada rotasi sepatu berikutnya.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const { createApp, ref, computed, onMounted } = Vue;

            const app = createApp({
                setup() {
                    const fileInput = ref(null);
                    const dragOver = ref(false);
                    const imageFile = ref(null);
                    const imagePreviewUrl = ref(null);
                    const fileName = ref('');
                    const estimatedMileage = ref(null);
                    const wearPattern = ref(null);
                    const wearSymmetry = ref(null);
                    const painZones = ref(new Set());
                    const phase = ref('idle');
                    const errorMessage = ref('');
                    const result = ref(null);
                    const analyzeUrl = @json(route('tools.shoe-analyzer.analyze'));

                    const canAnalyze = computed(() => !!imageFile.value && phase.value !== 'scanning');

                    const wearPercentage = computed(() => {
                        if (!result.value || typeof result.value.wear_percentage !== 'number') {
                            return null;
                        }
                        return Math.max(0, Math.min(100, result.value.wear_percentage));
                    });

                    const wearBarWidth = computed(() => {
                        if (wearPercentage.value === null) {
                            return '0%';
                        }
                        return wearPercentage.value + '%';
                    });

                    const wearPercentageLabel = computed(() => {
                        if (wearPercentage.value === null) {
                            return '--';
                        }
                        return wearPercentage.value + '% aus';
                    });

                    const displayHealthStatus = computed(() => {
                        if (!result.value || !result.value.health_status) {
                            return 'Belum dianalisis';
                        }
                        if (result.value.health_status === 'Healthy') return 'Sehat';
                        if (result.value.health_status === 'Warning') return 'Mendekati batas';
                        if (result.value.health_status === 'Critical') return 'Kritis';
                        return result.value.health_status;
                    });

                    const healthStatusColor = computed(() => {
                        if (!result.value || !result.value.health_status) {
                            return 'text-slate-400';
                        }
                        if (result.value.health_status === 'Healthy') return 'text-rl-accent';
                        if (result.value.health_status === 'Warning') return 'text-yellow-400';
                        if (result.value.health_status === 'Critical') return 'text-red-400';
                        return 'text-slate-400';
                    });

                    const healthBarColor = computed(() => {
                        if (!result.value || !result.value.health_status) {
                            return 'bg-slate-700';
                        }
                        if (result.value.health_status === 'Healthy') return 'bg-lime-400';
                        if (result.value.health_status === 'Warning') return 'bg-yellow-500';
                        if (result.value.health_status === 'Critical') return 'bg-red-500';
                        return 'bg-slate-700';
                    });

                    const estimatedMileageLabel = computed(() => {
                        const inputKm = typeof estimatedMileage.value === 'number' && !Number.isNaN(estimatedMileage.value)
                            ? estimatedMileage.value
                            : null;
                        if (inputKm === null && (!result.value || typeof result.value.estimated_remaining_km !== 'number')) {
                            return '--';
                        }
                        if (inputKm !== null) {
                            return inputKm + ' km';
                        }
                        return '--';
                    });

                    const remainingKm = computed(() => {
                        if (!result.value || typeof result.value.estimated_remaining_km !== 'number') {
                            return null;
                        }
                        return Math.max(0, result.value.estimated_remaining_km);
                    });

                    const remainingKmLabel = computed(() => {
                        if (remainingKm.value === null) {
                            return '--';
                        }
                        if (remainingKm.value === 0) {
                            return '0 km (sudah melewati batas aman)';
                        }
                        return remainingKm.value + ' km';
                    });

                    const remainingKmColor = computed(() => {
                        if (remainingKm.value === null) {
                            return 'text-slate-300';
                        }
                        if (remainingKm.value === 0) {
                            return 'text-red-400';
                        }
                        if (remainingKm.value < 100) {
                            return 'text-yellow-400';
                        }
                        return 'text-rl-accent';
                    });

                    const displayBiomechanicsType = computed(() => {
                        if (!result.value || !result.value.biomechanics_type) {
                            return 'Belum dianalisis';
                        }
                        return result.value.biomechanics_type;
                    });

                    const landingBadgeColor = computed(() => {
                        if (!result.value || !result.value.biomechanics_type) {
                            return 'bg-slate-800 text-slate-300 border border-slate-600';
                        }
                        const type = String(result.value.biomechanics_type).toLowerCase();
                        if (type.includes('overpronation')) {
                            return 'bg-amber-500/15 text-amber-300 border border-amber-400/40';
                        }
                        if (type.includes('supination')) {
                            return 'bg-sky-500/15 text-sky-300 border border-sky-400/40';
                        }
                        return 'bg-rl-surface-2 text-rl-accent border border-rl-border-strong';
                    });

                    const injuryData = computed(() => {
                        return result.value && result.value.injury_risks ? result.value.injury_risks : {};
                    });

                    const displayInjuryLevel = computed(() => {
                        const level = String(injuryData.value.level || '').toLowerCase();
                        if (!level) return 'Belum dianalisis';
                        if (level === 'high') return 'High';
                        if (level === 'medium') return 'Medium';
                        if (level === 'low') return 'Low';
                        return injuryData.value.level;
                    });

                    const injuryLevelBadgeColor = computed(() => {
                        const level = String(injuryData.value.level || '').toLowerCase();
                        if (!level) {
                            return 'border-slate-600 bg-slate-900 text-slate-300';
                        }
                        if (level === 'high') {
                            return 'border-red-500/40 bg-red-500/10 text-red-200';
                        }
                        if (level === 'medium') {
                            return 'border-yellow-500/40 bg-yellow-500/10 text-yellow-200';
                        }
                        return 'border-rl-border-strong bg-rl-surface-2 text-rl-accent';
                    });

                    const injuryDotColor = computed(() => {
                        const level = String(injuryData.value.level || '').toLowerCase();
                        if (level === 'high') return 'bg-red-400';
                        if (level === 'medium') return 'bg-yellow-400';
                        if (level === 'low') return 'bg-lime-400';
                        return 'bg-slate-500';
                    });

                    const injuryWarning = computed(() => {
                        if (injuryData.value.biomechanical_warning) {
                            return injuryData.value.biomechanical_warning;
                        }
                        if (!result.value) {
                            return 'Belum ada analisis. Upload foto outsole dan mulai analisis untuk melihat risiko cedera yang paling mungkin muncul.';
                        }
                        return 'Pola keausan outsole memberikan petunjuk tentang distribusi beban dan arah gaya yang berulang di tubuh kamu. Perubahan kecil di sini bisa mencegah banyak masalah ke depan.';
                    });

                    const injuryList = computed(() => {
                        if (!Array.isArray(injuryData.value.potential_injuries)) {
                            return [];
                        }
                        return injuryData.value.potential_injuries;
                    });

                    const gearData = computed(() => {
                        return result.value && result.value.gear_recommendation ? result.value.gear_recommendation : {};
                    });

                    const gearTypeLabel = computed(() => {
                        if (!gearData.value.type) {
                            return 'Belum dianalisis';
                        }
                        return gearData.value.type;
                    });

                    const gearReason = computed(() => {
                        if (gearData.value.reason) {
                            return gearData.value.reason;
                        }
                        if (!result.value) {
                            return 'Setelah analisis outsole selesai, kamu akan mendapat rekomendasi kategori sepatu yang paling cocok dengan biomekanikmu.';
                        }
                        return '';
                    });

                    const gearExamples = computed(() => {
                        if (!Array.isArray(gearData.value.examples)) {
                            return [];
                        }
                        return gearData.value.examples;
                    });

                    const formAdvice = computed(() => {
                        if (result.value && result.value.form_advice) {
                            return result.value.form_advice;
                        }
                        if (!result.value) {
                            return 'Sepatu hanya alat bantu. Akar masalah pendaratan yang kurang ideal biasanya ada pada kontrol otot dan mobilitas sendi. Setelah analisis outsole selesai, kamu akan mendapat fokus penguatan otot dan mobilitas yang paling relevan dengan pola keausanmu.';
                        }
                        return '';
                    });

                    const wearPatternValue = computed(() => wearPattern.value || '');

                    const wearSymmetryValue = computed(() => wearSymmetry.value || '');

                    const painZonesValue = computed(() => {
                        if (!(painZones.value instanceof Set)) {
                            return '';
                        }
                        return Array.from(painZones.value.values()).join(',');
                    });

                    const setWearPattern = (value) => {
                        wearPattern.value = value;
                    };

                    const setWearSymmetry = (value) => {
                        wearSymmetry.value = value;
                    };

                    const togglePainZone = (zone) => {
                        if (!(painZones.value instanceof Set)) {
                            painZones.value = new Set();
                        }
                        if (painZones.value.has(zone)) {
                            painZones.value.delete(zone);
                        } else {
                            painZones.value.add(zone);
                        }
                        painZones.value = new Set(painZones.value);
                    };

                    const triggerFile = () => {
                        if (fileInput.value) {
                            fileInput.value.click();
                        }
                    };

                    const handleFileChange = (event) => {
                        const files = event.target.files || [];
                        if (!files.length) {
                            return;
                        }
                        setImageFile(files[0]);
                    };

                    const handleDrop = (event) => {
                        dragOver.value = false;
                        const files = event.dataTransfer && event.dataTransfer.files ? event.dataTransfer.files : [];
                        if (!files.length) {
                            return;
                        }
                        setImageFile(files[0]);
                    };

                    const setImageFile = (file) => {
                        errorMessage.value = '';
                        if (!file || !file.type || !file.type.startsWith('image/')) {
                            errorMessage.value = 'File harus berupa gambar (JPG, PNG, atau sejenisnya).';
                            return;
                        }
                        if (file.size > 10 * 1024 * 1024) {
                            errorMessage.value = 'Ukuran file maksimal 10MB.';
                            return;
                        }
                        imageFile.value = file;
                        fileName.value = file.name;
                        if (imagePreviewUrl.value) {
                            URL.revokeObjectURL(imagePreviewUrl.value);
                        }
                        imagePreviewUrl.value = URL.createObjectURL(file);
                        if (phase.value === 'result') {
                            phase.value = 'idle';
                            result.value = null;
                        }
                    };

                    const startAnalysis = () => {
                        if (!imageFile.value || phase.value === 'scanning') {
                            return;
                        }
                        errorMessage.value = '';
                        phase.value = 'scanning';

                        setTimeout(() => {
                            doAnalyze();
                        }, 900);
                    };

                    const doAnalyze = async () => {
                        const formData = new FormData();
                        formData.append('shoe_image', imageFile.value);
                        if (typeof estimatedMileage.value === 'number' && !Number.isNaN(estimatedMileage.value)) {
                            formData.append('estimated_mileage', String(estimatedMileage.value));
                        }
                        if (wearPatternValue.value) {
                            formData.append('wear_pattern', wearPatternValue.value);
                        }
                        if (wearSymmetryValue.value) {
                            formData.append('wear_symmetry', wearSymmetryValue.value);
                        }
                        if (painZonesValue.value) {
                            formData.append('pain_zones', painZonesValue.value);
                        }

                        const tokenMeta = document.querySelector('meta[name="csrf-token"]');
                        const csrf = tokenMeta ? tokenMeta.getAttribute('content') : null;

                        try {
                            const res = await fetch(analyzeUrl, {
                                method: 'POST',
                                headers: csrf ? { 'X-CSRF-TOKEN': csrf } : {},
                                body: formData,
                            });
                            const data = await res.json().catch(() => null);
                            if (!res.ok) {
                                errorMessage.value = (data && (data.message || data.error)) || 'Analisis gagal diproses. Coba ulang dengan foto lain.';
                                phase.value = 'error';
                                return;
                            }
                            result.value = data;
                            phase.value = 'result';
                        } catch (e) {
                            errorMessage.value = 'Terjadi kendala koneksi. Coba ulang beberapa saat lagi.';
                            phase.value = 'error';
                        }
                    };

                    onMounted(() => {
                        const mobileRule = window.matchMedia && window.matchMedia('(max-width: 768px)');
                        if (mobileRule && mobileRule.matches) {
                            estimatedMileage.value = null;
                        }
                    });

                    return {
                        fileInput,
                        dragOver,
                        imagePreviewUrl,
                        fileName,
                        estimatedMileage,
                        wearPattern,
                        wearSymmetry,
                        painZones,
                        phase,
                        errorMessage,
                        result,
                        canAnalyze,
                        wearBarWidth,
                        wearPercentageLabel,
                        displayHealthStatus,
                        healthStatusColor,
                        healthBarColor,
                        estimatedMileageLabel,
                        remainingKmLabel,
                        remainingKmColor,
                        displayBiomechanicsType,
                        landingBadgeColor,
                        injuryList,
                        injuryWarning,
                        displayInjuryLevel,
                        injuryLevelBadgeColor,
                        injuryDotColor,
                        gearTypeLabel,
                        gearReason,
                        gearExamples,
                        formAdvice,
                        setWearPattern,
                        setWearSymmetry,
                        togglePainZone,
                        triggerFile,
                        handleFileChange,
                        handleDrop,
                        startAnalysis,
                    };
                },
            });

            app.mount('#shoe-analyzer-app');
        });
    </script>
@endsection
