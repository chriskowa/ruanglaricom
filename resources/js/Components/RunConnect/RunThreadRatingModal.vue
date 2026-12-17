<script setup>
import { ref, computed } from 'vue';
import axios from 'axios';

const props = defineProps({
    thread: Object,
    user: Object,
});

const emit = defineEmits(['close', 'rated']);

const participants = computed(() => {
    return (props.thread?.participants || []).filter(p => p.user_id != props.user.id && p.status === 'joined');
});

const ratings = ref({});
const isSubmitting = ref(false);

const setRating = (userId, star) => {
    if (!ratings.value[userId]) {
        ratings.value[userId] = { rating: 0, comment: '' };
    }
    ratings.value[userId].rating = star;
};

const submitRatings = async () => {
    isSubmitting.value = true;
    try {
        const ratingEntries = Object.keys(ratings.value).filter(userId => ratings.value[userId].rating > 0);
        
        if (ratingEntries.length === 0) {
            alert('Silakan beri rating minimal 1 peserta.');
            isSubmitting.value = false;
            return;
        }

        for (const userId of ratingEntries) {
            await axios.post(`/api/run-connect/threads/${props.thread.id}/rate`, {
                reviewee_id: parseInt(userId),
                rating: ratings.value[userId].rating,
                comment: ratings.value[userId].comment || ''
            });
        }
        
        alert('Terima kasih atas ulasan Anda!');
        emit('rated');
        emit('close');
    } catch (err) {
        console.error('Error submitting ratings:', err);
        const msg = err.response?.data?.message || err.response?.data?.errors || 'Gagal mengirim ulasan. Silakan coba lagi.';
        alert(typeof msg === 'object' ? JSON.stringify(msg) : msg);
    } finally {
        isSubmitting.value = false;
    }
};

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
    <div class="fixed inset-0 z-[200] flex items-center justify-center p-4 bg-black/75" @click.self="$emit('close')">
        <div class="bg-rl-surface rounded-lg w-full max-w-md p-6 border border-rl-border">
            <h3 class="text-lg font-bold text-rl-text mb-1 text-center">Beri Penilaian</h3>
            <p class="text-xs text-rl-secondary text-center mb-5">Bagaimana pengalaman lari Anda bersama teman-teman ini?</p>

            <div class="space-y-3.5 max-h-[50vh] overflow-y-auto no-scrollbar mb-6">
                <div v-for="p in participants" :key="p.user_id" class="bg-rl-surface-2 p-4 rounded-lg border border-rl-border">
                    <div class="flex items-center gap-3 mb-3">
                        <img :src="getAvatarUrl(p.user)" :alt="p.user.name" class="w-10 h-10 rounded-full object-cover border border-rl-border" />
                        <div>
                            <h4 class="font-bold text-sm text-rl-text">{{ p.user.name }}</h4>
                        </div>
                    </div>

                    <div class="flex items-center gap-1.5 mb-3">
                        <button
                            v-for="star in 5"
                            :key="star"
                            type="button"
                            @click="setRating(p.user_id, star)"
                            class="px-2 py-1 rounded text-sm font-mono font-bold border transition-colors cursor-pointer"
                            :class="ratings[p.user_id]?.rating >= star ? 'bg-rl-accent text-rl-accent-fg border-transparent' : 'bg-rl-surface text-rl-muted border-rl-border'"
                        >
                            {{ star }}
                        </button>
                    </div>

                    <input
                        v-if="ratings[p.user_id]?.rating > 0"
                        v-model="ratings[p.user_id].comment"
                        type="text"
                        placeholder="Komentar singkat (opsional)"
                        class="w-full text-xs bg-rl-surface border border-rl-border rounded-md px-3 py-2 text-rl-text placeholder-rl-muted outline-none focus:border-rl-accent"
                    />
                </div>
            </div>

            <div class="flex gap-2.5">
                <button
                    type="button"
                    @click="$emit('close')"
                    class="flex-1 py-2.5 bg-rl-surface-2 hover:bg-rl-surface-hover border border-rl-border text-rl-text rounded-md font-semibold text-xs transition-colors cursor-pointer"
                >
                    Nanti Saja
                </button>
                <button
                    type="button"
                    @click="submitRatings"
                    :disabled="isSubmitting"
                    class="flex-1 py-2.5 bg-rl-accent hover:bg-rl-accent-hover text-rl-accent-fg rounded-md font-bold text-xs transition-colors disabled:opacity-50 cursor-pointer"
                >
                    {{ isSubmitting ? 'Mengirim...' : 'Kirim Ulasan' }}
                </button>
            </div>
        </div>
    </div>
</template>
