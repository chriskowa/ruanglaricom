<script setup>
import { ref, onMounted, computed } from 'vue';
import axios from 'axios';

const props = defineProps({
    user: {
        type: Object,
        required: true
    }
});

const emit = defineEmits(['close']);

const profile = ref(null);
const loading = ref(true);
const error = ref(false);

const fetchProfile = async () => {
    loading.value = true;
    error.value = false;
    try {
        const res = await axios.get(`/api/run-connect/runner/${props.user.id}/profile`);
        profile.value = res.data;
    } catch (err) {
        console.error('Error fetching runner profile:', err);
        error.value = true;
    } finally {
        loading.value = false;
    }
};

onMounted(fetchProfile);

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

const calculateAge = (dob) => {
    if (!dob) return null;
    const birth = new Date(dob);
    const today = new Date();
    let age = today.getFullYear() - birth.getFullYear();
    const m = today.getMonth() - birth.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) {
        age--;
    }
    return age;
};

const ratingStars = computed(() => {
    if (!profile.value?.buddy_rating) return 0;
    return Math.round(Number(profile.value.buddy_rating) * 2) / 2; // round to 0.5
});

const genderLabel = computed(() => {
    if (!profile.value?.gender) return null;
    return profile.value.gender === 'female' ? 'Perempuan' : 'Laki-laki';
});
</script>

<template>
    <div
        class="fixed inset-0 z-[250] flex items-center justify-center p-4 bg-black/75"
        @click.self="emit('close')"
    >
        <div class="bg-rl-surface rounded-lg w-full max-w-sm border border-rl-border overflow-hidden">

            <!-- Loading State -->
            <div v-if="loading" class="p-8 text-center">
                <p class="text-xs text-rl-muted font-medium">Memuat profil runner...</p>
            </div>

            <!-- Error State -->
            <div v-else-if="error" class="p-8 text-center">
                <p class="text-xs text-rl-secondary font-medium mb-3">Gagal memuat profil.</p>
                <button type="button" @click="emit('close')" class="px-4 py-1.5 bg-rl-surface-2 border border-rl-border text-rl-text rounded-md text-xs font-semibold cursor-pointer hover:bg-rl-surface-hover transition-colors">Tutup</button>
            </div>

            <!-- Profile Content -->
            <template v-else-if="profile">
                <div class="relative h-16 bg-rl-surface-2 border-b border-rl-border">
                    <button
                        type="button"
                        @click="emit('close')"
                        class="absolute top-3 right-3 p-1.5 bg-rl-surface border border-rl-border hover:bg-rl-surface-hover rounded-md text-rl-secondary hover:text-rl-text transition-colors cursor-pointer"
                        aria-label="Tutup"
                    >
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Avatar + Name -->
                <div class="px-5 -mt-8 relative z-10">
                    <div class="flex items-end gap-3">
                        <img
                            :src="getAvatarUrl(profile)"
                            :alt="profile.name"
                            class="w-16 h-16 rounded-full border-2 border-rl-border bg-rl-surface object-cover"
                        />
                        <div class="pb-1">
                            <h3 class="text-base font-bold text-rl-text leading-tight">{{ profile.name }}</h3>
                            <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                <span v-if="genderLabel" class="text-xs px-1.5 py-0.5 rounded bg-rl-surface-2 text-rl-secondary font-medium border border-rl-border">
                                    {{ genderLabel }}
                                </span>
                                <span v-if="calculateAge(profile.date_of_birth)" class="text-xs px-1.5 py-0.5 rounded bg-rl-surface-2 text-rl-secondary font-medium border border-rl-border">
                                    {{ calculateAge(profile.date_of_birth) }} thn
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Stats Grid -->
                <div class="px-5 py-4">
                    <div class="grid grid-cols-3 gap-2 mb-4">
                        <div class="bg-rl-surface-2 p-2.5 rounded-md border border-rl-border text-center">
                            <p class="text-xs text-rl-muted mb-0.5">Poin</p>
                            <p class="text-sm font-mono tabular-nums font-bold text-rl-text">{{ profile.run_points || 0 }}</p>
                        </div>
                        <div class="bg-rl-surface-2 p-2.5 rounded-md border border-rl-border text-center">
                            <p class="text-xs text-rl-muted mb-0.5">Rating</p>
                            <p class="text-sm font-mono tabular-nums font-bold text-rl-text">
                                {{ profile.buddy_rating ? Number(profile.buddy_rating).toFixed(1) : '—' }}
                            </p>
                        </div>
                        <div class="bg-rl-surface-2 p-2.5 rounded-md border border-rl-border text-center">
                            <p class="text-xs text-rl-muted mb-0.5">Thread</p>
                            <p class="text-sm font-mono tabular-nums font-bold text-rl-text">{{ profile.total_threads || 0 }}</p>
                        </div>
                    </div>

                    <!-- PB Records -->
                    <div v-if="profile.pb_5k || profile.pb_10k || profile.pb_hm || profile.pb_fm" class="mb-4">
                        <h4 class="text-xs font-semibold text-rl-muted mb-2">Personal Best</h4>
                        <div class="flex flex-wrap gap-1.5 font-mono tabular-nums">
                            <span v-if="profile.pb_5k" class="px-2.5 py-1 bg-rl-surface-2 text-rl-text border border-rl-border rounded text-xs font-semibold">
                                5K: {{ profile.pb_5k }}
                            </span>
                            <span v-if="profile.pb_10k" class="px-2.5 py-1 bg-rl-surface-2 text-rl-text border border-rl-border rounded text-xs font-semibold">
                                10K: {{ profile.pb_10k }}
                            </span>
                            <span v-if="profile.pb_hm" class="px-2.5 py-1 bg-rl-surface-2 text-rl-text border border-rl-border rounded text-xs font-semibold">
                                HM: {{ profile.pb_hm }}
                            </span>
                            <span v-if="profile.pb_fm" class="px-2.5 py-1 bg-rl-surface-2 text-rl-text border border-rl-border rounded text-xs font-semibold">
                                FM: {{ profile.pb_fm }}
                            </span>
                        </div>
                    </div>

                    <!-- Thread Breakdown -->
                    <div class="grid grid-cols-2 gap-2">
                        <div class="bg-rl-surface-2 p-2.5 rounded-md border border-rl-border">
                            <p class="text-xs text-rl-muted mb-0.5">Thread Hosted</p>
                            <p class="text-sm font-mono tabular-nums font-bold text-rl-text">{{ profile.threads_hosted || 0 }}</p>
                        </div>
                        <div class="bg-rl-surface-2 p-2.5 rounded-md border border-rl-border">
                            <p class="text-xs text-rl-muted mb-0.5">Thread Joined</p>
                            <p class="text-sm font-mono tabular-nums font-bold text-rl-text">{{ profile.threads_joined || 0 }}</p>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</template>
