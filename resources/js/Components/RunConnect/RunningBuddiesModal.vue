<script setup>
import { ref, watch } from 'vue';
import axios from 'axios';

const props = defineProps({
    isOpen: Boolean
});

const emit = defineEmits(['close', 'invite']);

const buddies = ref([]);
const loading = ref(false);

const fetchBuddies = async () => {
    loading.value = true;
    try {
        const res = await axios.get('/api/run-connect/buddies');
        buddies.value = res.data;
    } catch (err) {
        console.error('Error fetching buddies:', err);
    } finally {
        loading.value = false;
    }
};

watch(() => props.isOpen, (newVal) => {
    if (newVal && buddies.value.length === 0) {
        fetchBuddies();
    }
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
        <div class="bg-rl-surface border border-rl-border w-full sm:w-[450px] sm:rounded-lg rounded-t-lg overflow-hidden flex flex-col max-h-[85vh]">

            <div class="px-5 py-4 border-b border-rl-border flex justify-between items-center bg-rl-surface-2 sticky top-0 z-10">
                <div>
                    <h3 class="text-base font-bold text-rl-text">Teman Pelari</h3>
                    <p class="text-xs text-rl-muted mt-0.5">Pelari yang pernah berlari bersama Anda</p>
                </div>
                <button type="button" @click="emit('close')" class="p-1.5 bg-rl-surface border border-rl-border hover:bg-rl-surface-hover rounded-md text-rl-secondary hover:text-rl-text transition-colors cursor-pointer" aria-label="Tutup">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto">
                <div v-if="loading" class="py-10 text-center text-sm text-rl-muted">Memuat teman pelari...</div>
                <div v-else-if="buddies.length === 0" class="text-center py-10">
                    <p class="text-sm font-semibold text-rl-text mb-1">Belum ada teman pelari</p>
                    <p class="text-xs text-rl-muted">Bergabung dengan sesi lari komunitas untuk menemukan teman lari.</p>
                </div>
                <div v-else class="space-y-2.5">
                    <div v-for="buddy in buddies" :key="buddy.id" class="flex items-center gap-3 p-3 bg-rl-surface-2 rounded-lg border border-rl-border hover:border-rl-border-strong transition-colors">
                        <img :src="getAvatarUrl(buddy)" :alt="buddy.name" class="w-10 h-10 rounded-full object-cover border border-rl-border shrink-0" />
                        <div class="flex-1 min-w-0">
                            <h4 class="text-sm font-bold text-rl-text truncate">{{ buddy.name }}</h4>
                            <div class="flex gap-2 text-xs font-mono tabular-nums text-rl-muted mt-0.5">
                                <span>Rating {{ buddy.buddy_rating ? Number(buddy.buddy_rating).toFixed(1) : '—' }}</span>
                                <span>&bull;</span>
                                <span class="text-rl-text font-semibold">{{ buddy.run_points }} Poin</span>
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="emit('invite', buddy)"
                            class="px-3 py-1.5 bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg rounded-md text-xs font-bold transition-colors cursor-pointer shrink-0"
                        >
                            Ajak Lari
                        </button>
                    </div>
                </div>
            </div>

        </div>
    </div>
</template>
