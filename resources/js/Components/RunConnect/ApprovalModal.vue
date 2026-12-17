<script setup>
import { ref, watch } from 'vue';
import axios from 'axios';

const props = defineProps({
    isOpen: {
        type: Boolean,
        default: false
    }
});
const emit = defineEmits(['close', 'updated']);

const threads = ref([]);
const isLoading = ref(false);

const fetchApprovals = async () => {
    isLoading.value = true;
    try {
        const res = await axios.get('/api/run-connect/approvals');
        threads.value = res.data || [];
    } catch (err) {
        console.error('Error fetching approvals:', err);
    } finally {
        isLoading.value = false;
    }
};

watch(() => props.isOpen, (newVal) => {
    if (newVal) {
        fetchApprovals();
    }
});

const handleApprove = async (thread, participant) => {
    try {
        const res = await axios.post(`/api/run-connect/threads/${thread.id}/approve/${participant.id}`);
        emit('updated', res.data.thread);
        fetchApprovals();
    } catch (err) {
        alert(err.response?.data?.message || 'Error approving.');
    }
};

const handleReject = async (thread, participant) => {
    try {
        const res = await axios.post(`/api/run-connect/threads/${thread.id}/reject/${participant.id}`);
        emit('updated', res.data.thread);
        fetchApprovals();
    } catch (err) {
        alert(err.response?.data?.message || 'Error rejecting.');
    }
};

const getUserAvatar = (user) => {
    if (!user?.avatar) return '/images/profile/17.jpg';
    if (user.avatar.startsWith('http')) return user.avatar;
    let path = user.avatar;
    if (path.startsWith('/')) path = path.substring(1);
    if (path.startsWith('storage/')) return '/' + path;
    return `/storage/${path}`;
};
</script>

<template>
    <div v-if="isOpen" class="fixed inset-0 z-[200] flex items-center justify-center p-4 bg-black/75" @click.self="emit('close')">
        <div class="bg-rl-surface border border-rl-border rounded-lg w-full max-w-md flex flex-col max-h-[85vh] overflow-hidden">
            <!-- Header -->
            <div class="px-5 py-4 border-b border-rl-border flex justify-between items-center bg-rl-surface-2">
                <h3 class="font-bold text-rl-text text-base">Approval Runners</h3>
                <button type="button" @click="emit('close')" class="p-1.5 bg-rl-surface border border-rl-border hover:bg-rl-surface-hover rounded-md text-rl-secondary hover:text-rl-text transition-colors" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Body -->
            <div class="p-5 overflow-y-auto scroll-thin flex-1 bg-rl-bg">
                <div v-if="isLoading" class="py-8 text-center text-rl-muted text-sm font-medium">Memuat data...</div>
                <div v-else-if="threads.length === 0" class="py-10 text-center text-rl-muted">
                    <p class="text-sm font-semibold text-rl-secondary">Belum ada permintaan yang menunggu.</p>
                </div>
                <div v-else class="space-y-4">
                    <div v-for="thread in threads" :key="thread.id" class="bg-rl-surface rounded-lg p-4 border border-rl-border">
                        <h4 class="font-bold text-sm text-rl-text mb-3 pb-2 border-b border-rl-border">Thread: {{ thread.title }}</h4>
                        <div class="space-y-3">
                            <template v-for="participant in thread.participants" :key="participant.id">
                                <div v-if="participant.status === 'pending'" class="flex items-center justify-between gap-3 p-3 bg-rl-surface-2 rounded-md border border-rl-border">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <img :src="getUserAvatar(participant.user)" class="w-10 h-10 rounded-full object-cover border border-rl-border shrink-0" alt="Avatar">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-rl-text truncate">{{ participant.user?.name || 'User' }}</p>
                                            <p class="text-xs font-mono tabular-nums text-rl-muted mt-0.5">{{ new Date(participant.created_at).toLocaleString('id-ID') }}</p>
                                        </div>
                                    </div>
                                    <div class="flex flex-col gap-1.5 shrink-0">
                                        <button type="button" @click="handleApprove(thread, participant)" class="px-3 py-1.5 bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg text-xs font-bold rounded-md transition-colors">Terima</button>
                                        <button type="button" @click="handleReject(thread, participant)" class="px-3 py-1.5 bg-red-950/80 text-red-200 border border-red-800 hover:bg-red-900 text-xs font-semibold rounded-md transition-colors">Tolak</button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
