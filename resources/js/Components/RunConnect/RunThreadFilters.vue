<script setup>
import { ref } from 'vue';

const props = defineProps({
    filters: {
        type: Object,
        required: true
    },
    theme: {
        type: String,
        default: 'dark'
    }
});

const emit = defineEmits(['update:filters', 'change']);

const isCollapsed = ref(true);

const toggleCollapse = () => {
    isCollapsed.value = !isCollapsed.value;
};

const updateFilter = (key, value) => {
    const updated = { ...props.filters, [key]: value };
    emit('update:filters', updated);
    emit('change', updated);
};

const resetAll = () => {
    const defaulted = {
        radius: 5,
        type: '',
        distance_filter: '',
        pace_filter: '',
        start_time_filter: '',
        slot_available: false,
        beginner_friendly: false,
        women_friendly: false,
        host_gender: '',
        host_age_range: ''
    };
    emit('update:filters', defaulted);
    emit('change', defaulted);
};

const runTypes = [
    'Casual Run',
    'Long Run',
    'Speed Session',
    'Recovery Run',
    'Race Prep',
    'Community Run'
];

const radiuses = [1, 3, 5, 10, 25];
const times = [
    { label: 'Sekarang', value: 'now' },
    { label: 'Hari Ini', value: 'today' },
    { label: 'Malam Ini', value: 'tonight' },
    { label: 'Besok Pagi', value: 'tomorrow_morning' },
    { label: 'Weekend', value: 'weekend' }
];

const distances = [
    { label: '3-5K', value: '3_5' },
    { label: '5-10K', value: '5_10' },
    { label: '10-15K', value: '10_15' },
    { label: '15K+', value: '15_plus' }
];

const paces = [
    { label: 'Relaxed', value: 'relaxed' },
    { label: '7:00+', value: '7_plus' },
    { label: '6:00-7:00', value: '6_7' },
    { label: '5:00-6:00', value: '5_6' },
    { label: 'Sub 5:00', value: 'sub_5' }
];
</script>

<template>
    <div class="bg-rl-surface border border-rl-border rounded-lg p-3.5 sm:p-4 mb-4 transition-colors duration-200 space-y-3">
        <!-- Always-Visible Quick Filter Strip -->
        <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 gap-2 flex-1">
                <select
                    :value="filters.radius"
                    @change="updateFilter('radius', Number($event.target.value))"
                    aria-label="Filter Radius"
                    class="h-9 px-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-medium text-rl-text focus:outline-none focus:border-rl-accent"
                >
                    <option v-for="r in radiuses" :key="r" :value="r">Radius {{ r }} km</option>
                </select>

                <select
                    :value="filters.type"
                    @change="updateFilter('type', $event.target.value)"
                    aria-label="Filter Jenis Lari"
                    class="h-9 px-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-medium text-rl-text focus:outline-none focus:border-rl-accent"
                >
                    <option value="">Semua Jenis Lari</option>
                    <option v-for="t in runTypes" :key="t" :value="t">{{ t }}</option>
                </select>

                <select
                    :value="filters.distance_filter"
                    @change="updateFilter('distance_filter', $event.target.value)"
                    aria-label="Filter Jarak"
                    class="h-9 px-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-medium text-rl-text focus:outline-none focus:border-rl-accent"
                >
                    <option value="">Semua Jarak</option>
                    <option v-for="d in distances" :key="d.value" :value="d.value">{{ d.label }}</option>
                </select>

                <select
                    :value="filters.pace_filter"
                    @change="updateFilter('pace_filter', $event.target.value)"
                    aria-label="Filter Pace"
                    class="h-9 px-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-medium text-rl-text focus:outline-none focus:border-rl-accent"
                >
                    <option value="">Semua Pace</option>
                    <option v-for="p in paces" :key="p.value" :value="p.value">{{ p.label }}</option>
                </select>

                <select
                    :value="filters.start_time_filter"
                    @change="updateFilter('start_time_filter', $event.target.value)"
                    aria-label="Filter Waktu"
                    class="h-9 px-2.5 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-medium text-rl-text focus:outline-none focus:border-rl-accent col-span-2 sm:col-span-1"
                >
                    <option value="">Semua Waktu</option>
                    <option v-for="tm in times" :key="tm.value" :value="tm.value">{{ tm.label }}</option>
                </select>
            </div>

            <div class="flex items-center justify-end gap-2 shrink-0">
                <button
                    type="button"
                    @click="resetAll"
                    class="h-9 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-muted hover:text-rl-text transition cursor-pointer"
                >
                    Reset
                </button>
                <button
                    type="button"
                    @click="toggleCollapse"
                    class="h-9 px-3 rounded-md bg-rl-surface-2 border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition cursor-pointer inline-flex items-center gap-1.5"
                >
                    <span>{{ isCollapsed ? 'Filter Lainnya' : 'Tutup Filter' }}</span>
                    <svg
                        class="w-3.5 h-3.5 transform transition-transform duration-200"
                        :class="{ 'rotate-180': !isCollapsed }"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        aria-hidden="true"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Advanced Filter Fields -->
        <div v-show="!isCollapsed" class="pt-3 border-t border-rl-border space-y-4">
            <!-- Radius -->
            <div>
                <label class="block text-xs font-medium text-rl-muted mb-2">Radius Jarak (km)</label>
                <div class="flex gap-2 flex-wrap">
                    <button
                        v-for="r in radiuses"
                        :key="r"
                        type="button"
                        @click="updateFilter('radius', r)"
                        :class="filters.radius === r
                            ? 'bg-rl-accent text-rl-accent-fg border-transparent font-bold'
                            : 'bg-rl-surface-2 text-rl-secondary hover:text-rl-text border-rl-border font-medium'"
                        class="px-3 py-1.5 rounded-md border text-xs font-mono tabular-nums transition-colors duration-150 cursor-pointer"
                    >
                        {{ r }} km
                    </button>
                </div>
            </div>

            <!-- Start Time -->
            <div>
                <label class="block text-xs font-medium text-rl-muted mb-2">Waktu Start</label>
                <div class="flex gap-2 flex-wrap">
                    <button
                        v-for="t in times"
                        :key="t.value"
                        type="button"
                        @click="updateFilter('start_time_filter', filters.start_time_filter === t.value ? '' : t.value)"
                        :class="filters.start_time_filter === t.value
                            ? 'bg-rl-accent text-rl-accent-fg border-transparent font-bold'
                            : 'bg-rl-surface-2 text-rl-secondary hover:text-rl-text border-rl-border font-medium'"
                        class="px-3 py-1.5 rounded-md border text-xs transition-colors duration-150 cursor-pointer"
                    >
                        {{ t.label }}
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Distance Target -->
                <div>
                    <label class="block text-xs font-medium text-rl-muted mb-2">Jarak Lari</label>
                    <div class="flex gap-2 flex-wrap">
                        <button
                            v-for="d in distances"
                            :key="d.value"
                            type="button"
                            @click="updateFilter('distance_filter', filters.distance_filter === d.value ? '' : d.value)"
                            :class="filters.distance_filter === d.value
                                ? 'bg-rl-accent text-rl-accent-fg border-transparent font-bold'
                                : 'bg-rl-surface-2 text-rl-secondary hover:text-rl-text border-rl-border font-medium'"
                            class="px-3 py-1.5 rounded-md border text-xs font-mono tabular-nums transition-colors duration-150 cursor-pointer"
                        >
                            {{ d.label }}
                        </button>
                    </div>
                </div>

                <!-- Pace Target -->
                <div>
                    <label class="block text-xs font-medium text-rl-muted mb-2">Pace Target</label>
                    <div class="flex gap-2 flex-wrap">
                        <button
                            v-for="p in paces"
                            :key="p.value"
                            type="button"
                            @click="updateFilter('pace_filter', filters.pace_filter === p.value ? '' : p.value)"
                            :class="filters.pace_filter === p.value
                                ? 'bg-rl-accent text-rl-accent-fg border-transparent font-bold'
                                : 'bg-rl-surface-2 text-rl-secondary hover:text-rl-text border-rl-border font-medium'"
                            class="px-3 py-1.5 rounded-md border text-xs font-mono tabular-nums transition-colors duration-150 cursor-pointer"
                        >
                            {{ p.label }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Run Type -->
            <div>
                <label for="rc-filter-type" class="block text-xs font-medium text-rl-muted mb-2">Tipe Lari</label>
                <select
                    id="rc-filter-type"
                    :value="filters.type"
                    @change="updateFilter('type', $event.target.value)"
                    class="w-full bg-rl-surface-2 border border-rl-border text-rl-text rounded-md px-3 py-2 text-xs outline-none focus:ring-2 focus:ring-rl-accent"
                >
                    <option value="">Semua Tipe Lari</option>
                    <option v-for="type in runTypes" :key="type" :value="type">{{ type }}</option>
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pb-1">
                <!-- Gender Host -->
                <div>
                    <label class="block text-xs font-medium text-rl-muted mb-2">Gender Host</label>
                    <div class="flex gap-2 flex-wrap">
                        <button
                            v-for="g in [
                                { label: 'Semua', value: '' },
                                { label: 'Pria', value: 'male' },
                                { label: 'Wanita', value: 'female' }
                            ]"
                            :key="g.value"
                            type="button"
                            @click="updateFilter('host_gender', g.value)"
                            :class="filters.host_gender === g.value
                                ? 'bg-rl-accent text-rl-accent-fg border-transparent font-bold'
                                : 'bg-rl-surface-2 text-rl-secondary hover:text-rl-text border-rl-border font-medium'"
                            class="px-3 py-1.5 rounded-md border text-xs transition-colors duration-150 cursor-pointer"
                        >
                            {{ g.label }}
                        </button>
                    </div>
                </div>

                <!-- Rentang Umur Host -->
                <div>
                    <label class="block text-xs font-medium text-rl-muted mb-2">Umur Host</label>
                    <div class="flex gap-2 flex-wrap">
                        <button
                            v-for="age in [
                                { label: 'Semua', value: '' },
                                { label: '< 20', value: 'under_20' },
                                { label: '20-30', value: '20_30' },
                                { label: '30-40', value: '30_40' },
                                { label: '40+', value: 'above_40' }
                            ]"
                            :key="age.value"
                            type="button"
                            @click="updateFilter('host_age_range', age.value)"
                            :class="filters.host_age_range === age.value
                                ? 'bg-rl-accent text-rl-accent-fg border-transparent font-bold'
                                : 'bg-rl-surface-2 text-rl-secondary hover:text-rl-text border-rl-border font-medium'"
                            class="px-3 py-1.5 rounded-md border text-xs font-mono tabular-nums transition-colors duration-150 cursor-pointer"
                        >
                            {{ age.label }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Custom switches/toggles -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-rl-border">
                <label class="flex items-center gap-2 cursor-pointer text-xs font-medium text-rl-secondary hover:text-rl-text">
                    <input
                        type="checkbox"
                        :checked="filters.slot_available"
                        @change="updateFilter('slot_available', !filters.slot_available)"
                        class="w-4 h-4 rounded bg-rl-surface-2 border-rl-border accent-lime-400 focus:ring-0"
                    />
                    <span>Hanya Kuota Tersedia</span>
                </label>

                <label class="flex items-center gap-2 cursor-pointer text-xs font-medium text-rl-secondary hover:text-rl-text">
                    <input
                        type="checkbox"
                        :checked="filters.beginner_friendly"
                        @change="updateFilter('beginner_friendly', !filters.beginner_friendly)"
                        class="w-4 h-4 rounded bg-rl-surface-2 border-rl-border accent-lime-400 focus:ring-0"
                    />
                    <span>Ramah Pemula</span>
                </label>

                <label class="flex items-center gap-2 cursor-pointer text-xs font-medium text-rl-secondary hover:text-rl-text">
                    <input
                        type="checkbox"
                        :checked="filters.women_friendly"
                        @change="updateFilter('women_friendly', !filters.women_friendly)"
                        class="w-4 h-4 rounded bg-rl-surface-2 border-rl-border accent-lime-400 focus:ring-0"
                    />
                    <span>Ramah Pelari Wanita</span>
                </label>
            </div>
        </div>
    </div>
</template>
