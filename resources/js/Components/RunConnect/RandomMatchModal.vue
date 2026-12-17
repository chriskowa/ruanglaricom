<script setup>
import { ref, reactive } from 'vue';
import axios from 'axios';

const props = defineProps({
    isOpen: {
        type: Boolean,
        required: true
    },
    userLocation: {
        type: Object,
        required: true
    },
    theme: {
        type: String,
        default: 'dark'
    }
});

const emit = defineEmits(['close', 'select-thread']);

const loading = ref(false);
const searched = ref(false);
const matches = ref([]);

const form = reactive({
    preferred_distance: 5,
    preferred_pace: '6:00',
    preferred_type: 'Casual Run'
});

const runTypes = [
    'Casual Run',
    'Long Run',
    'Speed Session',
    'Recovery Run',
    'Race Prep',
    'Community Run'
];

const paces = ['4:00', '4:30', '5:00', '5:30', '6:00', '6:30', '7:00', '7:30', '8:00', 'Bebas'];

const searchMatches = async () => {
    loading.value = true;
    searched.value = true;
    matches.value = [];

    try {
        const res = await axios.get('/api/run-connect/random-match', {
            params: {
                latitude: props.userLocation.lat,
                longitude: props.userLocation.lng,
                preferred_distance: form.preferred_distance,
                preferred_pace: form.preferred_pace === 'Bebas' ? null : form.preferred_pace,
                preferred_type: form.preferred_type
            }
        });
        matches.value = res.data.matches || [];
    } catch (err) {
        alert(err.response?.data?.message || 'Gagal mencari jodoh lari. Silakan coba lagi.');
    } finally {
        loading.value = false;
    }
};

const resetModal = () => {
    searched.value = false;
    matches.value = [];
    form.preferred_distance = 5;
    form.preferred_pace = '6:00';
    form.preferred_type = 'Casual Run';
};
</script>

<template>
    <div
        v-if="isOpen"
        class="fixed inset-0 z-[200] flex items-center justify-center p-4 bg-black/75"
        @click.self="$emit('close'); resetModal()"
    >
        <div class="bg-rl-surface border border-rl-border rounded-lg overflow-hidden flex flex-col w-full max-w-md max-h-[90vh]">

            <!-- Header -->
            <div class="px-5 py-4 border-b border-rl-border flex justify-between items-center bg-rl-surface-2">
                <h3 class="text-base font-bold text-rl-text">Match Buddy</h3>
                <button
                    type="button"
                    @click="$emit('close'); resetModal()"
                    class="text-rl-secondary hover:text-rl-text p-1.5 rounded-md bg-rl-surface border border-rl-border hover:bg-rl-surface-hover transition-colors cursor-pointer"
                    aria-label="Tutup"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Content -->
            <div class="p-5 overflow-y-auto flex-grow space-y-4 text-rl-text">

                <!-- Initial Form -->
                <div v-if="!searched" class="space-y-4">
                    <p class="text-xs text-rl-secondary leading-relaxed">
                        Masukkan preferensi lari Anda. Kami akan mencocokkan Anda dengan sesi lari terdekat yang paling sesuai secara instan.
                    </p>

                    <div>
                        <label for="rc-match-dist" class="block text-xs font-semibold text-rl-secondary mb-1.5">Target Jarak Lari (km)</label>
                        <input
                            id="rc-match-dist"
                            v-model="form.preferred_distance"
                            type="number"
                            step="0.5"
                            min="1"
                            class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2.5 text-sm font-mono tabular-nums text-rl-text outline-none focus:border-rl-accent"
                        />
                    </div>

                    <div>
                        <label for="rc-match-pace" class="block text-xs font-semibold text-rl-secondary mb-1.5">Target Pace Rata-rata</label>
                        <select
                            id="rc-match-pace"
                            v-model="form.preferred_pace"
                            class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2.5 text-sm font-mono text-rl-text outline-none focus:border-rl-accent"
                        >
                            <option v-for="p in paces" :key="p" :value="p">{{ p }}</option>
                        </select>
                    </div>

                    <div>
                        <label for="rc-match-type" class="block text-xs font-semibold text-rl-secondary mb-1.5">Tipe Lari yang Diinginkan</label>
                        <select
                            id="rc-match-type"
                            v-model="form.preferred_type"
                            class="w-full bg-rl-surface-2 border border-rl-border rounded-md px-3 py-2.5 text-sm text-rl-text outline-none focus:border-rl-accent"
                        >
                            <option v-for="type in runTypes" :key="type" :value="type">{{ type }}</option>
                        </select>
                    </div>

                    <button
                        type="button"
                        @click="searchMatches"
                        class="w-full py-2.5 bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg font-bold rounded-md text-sm transition-colors cursor-pointer"
                    >
                        Cari Sesi Lari &rarr;
                    </button>
                </div>

                <!-- Searching state -->
                <div v-else-if="loading" class="py-10 text-center space-y-2">
                    <p class="text-sm font-bold text-rl-text">Mencocokkan preferensi...</p>
                    <p class="text-xs text-rl-muted">Mencari thread dalam radius 25 km.</p>
                </div>

                <!-- Matches results list -->
                <div v-else class="space-y-4">
                    <div class="flex justify-between items-center">
                        <h4 class="text-xs font-semibold text-rl-muted">Rekomendasi Teratas</h4>
                        <button
                            type="button"
                            @click="searched = false"
                            class="text-xs font-semibold text-rl-text hover:underline cursor-pointer"
                        >
                            Ubah Preferensi
                        </button>
                    </div>

                    <div v-if="matches.length > 0" class="space-y-3">
                        <div
                            v-for="match in matches"
                            :key="match.thread.id"
                            class="bg-rl-surface-2 p-4 border border-rl-border rounded-lg flex flex-col justify-between hover:border-rl-border-strong transition-colors"
                        >
                            <div class="flex justify-between items-start gap-2 mb-2.5">
                                <div class="min-w-0">
                                    <span class="px-2 py-0.5 rounded bg-rl-accent text-rl-accent-fg text-xs font-mono font-bold">
                                        {{ match.match_score }}% Match
                                    </span>
                                    <h5 class="text-sm font-bold text-rl-text mt-2 truncate">{{ match.thread.title }}</h5>
                                </div>
                                <span class="text-xs font-mono tabular-nums font-semibold text-rl-text shrink-0">
                                    {{ Number(match.distance).toFixed(1) }} km
                                </span>
                            </div>

                            <div class="grid grid-cols-3 gap-2 text-xs text-rl-muted bg-rl-surface p-2.5 rounded-md border border-rl-border mb-3 font-mono tabular-nums">
                                <div>Tgl: <strong class="text-rl-text">{{ match.thread.start_date.substring(5,10) }}</strong></div>
                                <div>Jam: <strong class="text-rl-text">{{ match.thread.start_time.substring(0,5) }}</strong></div>
                                <div>Jarak: <strong class="text-rl-text">{{ Number(match.thread.run_distance_km).toFixed(1) }}K</strong></div>
                            </div>

                            <button
                                type="button"
                                @click="$emit('select-thread', match.thread); $emit('close'); resetModal()"
                                class="w-full py-2 bg-rl-surface hover:bg-rl-accent text-rl-text hover:text-rl-accent-fg border border-rl-border font-semibold rounded-md transition-colors text-xs cursor-pointer text-center"
                            >
                                Lihat Thread
                            </button>
                        </div>
                    </div>

                    <div v-else class="text-center py-8">
                        <p class="text-sm font-semibold text-rl-secondary">Tidak menemukan thread yang cocok.</p>
                        <p class="text-xs text-rl-muted mt-1">Coba sesuaikan preferensi Anda.</p>
                    </div>
                </div>

            </div>
        </div>
    </div>
</template>
