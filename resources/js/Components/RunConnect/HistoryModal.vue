<script setup>
import { ref, watch, computed } from 'vue';
import axios from 'axios';

const props = defineProps({
    isOpen: {
        type: Boolean,
        default: false
    },
    user: {
        type: Object,
        default: null
    }
});

const emit = defineEmits(['close', 'edit', 'select']);

const threads = ref([]);
const isLoading = ref(false);

const fetchHistory = async () => {
    isLoading.value = true;
    try {
        const res = await axios.get('/api/run-connect/history');
        threads.value = res.data.data || [];
    } catch (err) {
        console.error('Error fetching history:', err);
    } finally {
        isLoading.value = false;
    }
};

watch(() => props.isOpen, (newVal) => {
    if (newVal) {
        fetchHistory();
    }
});

const activeTab = ref('upcoming');

const upcomingThreads = computed(() => {
    const now = new Date();
    return threads.value.filter(t => {
        if (t.status === 'cancelled' || t.status === 'completed') return false;
        
        const startDate = new Date(t.start_date);
        if (t.start_time) {
            const parts = t.start_time.split(':');
            startDate.setHours(parseInt(parts[0], 10) || 0, parseInt(parts[1], 10) || 0, 0, 0);
        }
        return startDate >= now;
    });
});

const pastThreads = computed(() => {
    const now = new Date();
    return threads.value.filter(t => {
        if (t.status === 'cancelled' || t.status === 'completed') return true;
        
        const startDate = new Date(t.start_date);
        if (t.start_time) {
            const parts = t.start_time.split(':');
            startDate.setHours(parseInt(parts[0], 10) || 0, parseInt(parts[1], 10) || 0, 0, 0);
        }
        return startDate < now;
    });
});

const filteredThreads = computed(() => {
    return activeTab.value === 'upcoming' ? upcomingThreads.value : pastThreads.value;
});

const getStatusBadge = (thread) => {
    switch(thread.status) {
        case 'open': return { text: 'Terbuka', class: 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400' };
        case 'full': return { text: 'Penuh', class: 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400' };
        case 'completed': return { text: 'Selesai', class: 'bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400' };
        case 'cancelled': return { text: 'Batal', class: 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' };
        default: return { text: thread.status, class: 'bg-slate-100 text-slate-700' };
    }
};

const getUserRoleBadge = (thread) => {
    if (!props.user) return null;
    if (thread.creator_id === props.user.id) {
        return { text: 'Host Saya', class: 'bg-blue-500/10 text-blue-600 dark:text-[#ccff00] border-blue-500/20' };
    }
    const participant = (thread.participants || []).find(p => p.user_id === props.user.id);
    if (participant) {
        if (participant.status === 'joined') {
            return { text: 'Joined', class: 'bg-green-500/10 text-green-600 dark:text-green-400 border-green-500/20' };
        }
        if (participant.status === 'pending') {
            return { text: 'Pending', class: 'bg-amber-500/10 text-amber-600 dark:text-amber-400 border-amber-500/20' };
        }
    }
    return null;
};

const formatDate = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short' });
};
</script>

<template>
    <div v-if="isOpen" class="fixed inset-0 z-[200] flex items-center justify-center p-4 bg-black/75" @click.self="emit('close')">
        <div class="bg-rl-surface border border-rl-border rounded-lg w-full max-w-md flex flex-col max-h-[85vh] overflow-hidden">
            <!-- Header -->
            <div class="px-5 py-4 border-b border-rl-border flex justify-between items-center bg-rl-surface-2">
                <h3 class="font-bold text-rl-text text-base">My Threads</h3>
                <button type="button" @click="emit('close')" class="p-1.5 bg-rl-surface border border-rl-border hover:bg-rl-surface-hover rounded-md text-rl-secondary hover:text-rl-text transition-colors" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Tabs -->
            <div class="px-5 py-2.5 bg-rl-surface border-b border-rl-border flex gap-4 select-none">
                <button
                    type="button"
                    @click="activeTab = 'upcoming'"
                    :class="activeTab === 'upcoming' ? 'text-rl-text border-b-2 border-rl-accent font-bold' : 'text-rl-muted border-b-2 border-transparent hover:text-rl-text'"
                    class="pb-1 text-xs transition-colors cursor-pointer"
                >
                    Mendatang ({{ upcomingThreads.length }})
                </button>
                <button
                    type="button"
                    @click="activeTab = 'past'"
                    :class="activeTab === 'past' ? 'text-rl-text border-b-2 border-rl-accent font-bold' : 'text-rl-muted border-b-2 border-transparent hover:text-rl-text'"
                    class="pb-1 text-xs transition-colors cursor-pointer"
                >
                    Riwayat ({{ pastThreads.length }})
                </button>
            </div>

            <!-- Body -->
            <div class="p-5 overflow-y-auto scroll-thin flex-1 bg-rl-bg">
                <div v-if="isLoading" class="py-8 text-center text-rl-muted text-sm font-medium">Memuat data...</div>
                <div v-else-if="filteredThreads.length === 0" class="py-10 text-center text-rl-muted">
                    <p class="text-sm font-semibold text-rl-secondary">Belum ada thread.</p>
                </div>
                <div v-else class="space-y-3">
                    <div
                        v-for="thread in filteredThreads"
                        :key="thread.id"
                        @click="emit('select', thread); emit('close')"
                        class="bg-rl-surface p-4 rounded-lg border border-rl-border flex flex-col gap-2 cursor-pointer hover:border-rl-border-strong transition-colors"
                    >
                        <div class="flex justify-between items-start gap-2">
                            <div class="flex flex-col gap-1 min-w-0">
                                <h4 class="font-bold text-sm text-rl-text leading-tight truncate">{{ thread.title }}</h4>
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <span v-if="getUserRoleBadge(thread)" :class="['px-2 py-0.5 rounded text-xs font-semibold border', getUserRoleBadge(thread).class]">
                                        {{ getUserRoleBadge(thread).text }}
                                    </span>
                                </div>
                            </div>
                            <span :class="['px-2 py-0.5 rounded text-xs font-semibold shrink-0', getStatusBadge(thread).class]">
                                {{ getStatusBadge(thread).text }}
                            </span>
                        </div>
                        <div class="text-xs font-mono tabular-nums text-rl-secondary">
                            {{ formatDate(thread.start_date) }} &bull; {{ thread.start_time.substring(0,5) }}
                        </div>
                        <div class="text-xs text-rl-muted truncate">
                            {{ thread.start_location_name || 'Lokasi tidak ditentukan' }}
                        </div>
                        <div v-if="user && thread.creator_id === user.id" class="mt-2 pt-2.5 border-t border-rl-border flex justify-end">
                            <button type="button" @click.stop="emit('edit', thread); emit('close')" class="px-3 py-1.5 bg-rl-surface-2 hover:bg-rl-surface-hover text-rl-text border border-rl-border rounded-md text-xs font-semibold transition-colors">
                                Edit Thread
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
