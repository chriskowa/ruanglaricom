<script setup>
import { ref, watch } from 'vue';
import axios from 'axios';

const props = defineProps({
    isOpen: Boolean
});

const emit = defineEmits(['close']);

const leaderboard = ref([]);
const loading = ref(false);
const timeframe = ref('all_time'); // 'weekly', 'monthly', 'all_time'

const fetchLeaderboard = async () => {
    loading.value = true;
    try {
        const res = await axios.get('/api/run-connect/leaderboard', { params: { timeframe: timeframe.value } });
        leaderboard.value = res.data;
    } catch (err) {
        console.error('Error fetching leaderboard:', err);
    } finally {
        loading.value = false;
    }
};

watch(() => props.isOpen, (newVal) => {
    if (newVal && leaderboard.value.length === 0) {
        fetchLeaderboard();
    }
});

watch(timeframe, () => {
    fetchLeaderboard();
});

const getAvatarUrl = (user) => {
    if (!user) return 'https://avatar.iran.liara.run/public/boy';
    if (user.avatar && !user.avatar.includes('default-')) {
        if (user.avatar.startsWith('http')) return user.avatar;
        if (user.avatar.startsWith('images/')) return '/' + user.avatar;
        let path = user.avatar;
        if (path.startsWith('/')) path = path.substring(1);
        if (path.startsWith('storage/')) return '/' + path;
        return `/storage/${path}`;
    }
    if (user.gender === 'female') {
        return 'https://avatar.iran.liara.run/public/girl?username=' + encodeURIComponent(user.name);
    }
    return 'https://avatar.iran.liara.run/public/boy?username=' + encodeURIComponent(user.name);
};
</script>

<template>
    <div v-if="isOpen" class="fixed inset-0 z-[200] flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/75" @click.self="emit('close')">
        <div class="bg-rl-surface border border-rl-border w-full sm:w-[500px] sm:rounded-lg rounded-t-lg overflow-hidden flex flex-col max-h-[85vh]">

            <div class="px-5 py-4 border-b border-rl-border flex justify-between items-center bg-rl-surface-2 sticky top-0 z-10">
                <div>
                    <h3 class="text-base font-bold text-rl-text">Leaderboard</h3>
                    <p class="text-xs text-rl-muted mt-0.5">Top Runner Komunitas Lokal</p>
                </div>
                <button type="button" @click="emit('close')" class="p-1.5 bg-rl-surface border border-rl-border hover:bg-rl-surface-hover rounded-md text-rl-secondary hover:text-rl-text transition-colors cursor-pointer" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Timeframe Filter -->
            <div class="px-5 pt-4">
                <div class="flex p-1 bg-rl-surface-2 border border-rl-border rounded-md gap-1">
                    <button type="button" @click="timeframe = 'weekly'" :class="timeframe === 'weekly' ? 'bg-rl-accent text-rl-accent-fg font-bold' : 'text-rl-secondary hover:text-rl-text font-medium'" class="flex-1 py-1.5 rounded text-xs transition-colors">Mingguan</button>
                    <button type="button" @click="timeframe = 'monthly'" :class="timeframe === 'monthly' ? 'bg-rl-accent text-rl-accent-fg font-bold' : 'text-rl-secondary hover:text-rl-text font-medium'" class="flex-1 py-1.5 rounded text-xs transition-colors">Bulanan</button>
                    <button type="button" @click="timeframe = 'all_time'" :class="timeframe === 'all_time' ? 'bg-rl-accent text-rl-accent-fg font-bold' : 'text-rl-secondary hover:text-rl-text font-medium'" class="flex-1 py-1.5 rounded text-xs transition-colors">Semua Waktu</button>
                </div>
            </div>

            <div class="p-5 overflow-y-auto">
                <div v-if="loading" class="py-10 text-center text-sm text-rl-muted">Memuat leaderboard...</div>
                <div v-else-if="leaderboard.length === 0" class="text-center py-10">
                    <p class="text-sm font-semibold text-rl-secondary">Belum ada data leaderboard.</p>
                </div>
                <div v-else class="space-y-2.5">
                    <div v-for="(runner, index) in leaderboard" :key="runner.id" class="flex items-center gap-3 p-3 bg-rl-surface-2 rounded-lg border border-rl-border transition-colors hover:border-rl-border-strong">

                        <!-- Rank Badge -->
                        <div class="flex-shrink-0 w-7 h-7 rounded-md flex items-center justify-center font-mono font-bold text-xs"
                            :class="index === 0 ? 'bg-rl-accent text-rl-accent-fg' : 'bg-rl-surface border border-rl-border text-rl-text'"
                        >
                            #{{ index + 1 }}
                        </div>

                        <!-- Avatar -->
                        <img :src="getAvatarUrl(runner)" :alt="runner.name" class="w-10 h-10 rounded-full object-cover border border-rl-border shrink-0" />

                        <!-- Info -->
                        <div class="flex-1 min-w-0">
                            <h4 class="text-sm font-bold text-rl-text truncate">
                                {{ runner.name }}
                            </h4>
                            <div class="text-xs font-mono tabular-nums text-rl-muted mt-0.5">
                                Rating: {{ runner.buddy_rating ? Number(runner.buddy_rating).toFixed(1) : '—' }}
                            </div>
                        </div>

                        <!-- Points -->
                        <div class="text-right shrink-0">
                            <div class="text-base font-mono tabular-nums font-bold text-rl-text leading-none">{{ runner.run_points }}</div>
                            <div class="text-xs text-rl-muted mt-1">Poin</div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>
</template>
