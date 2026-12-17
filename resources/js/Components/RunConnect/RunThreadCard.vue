<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    thread: {
        type: Object,
        required: true
    },
    user: {
        type: Object,
        default: null
    },
    isJoining: {
        type: Boolean,
        default: false
    },
    theme: {
        type: String,
        default: 'dark'
    }
});

const emit = defineEmits(['select', 'join', 'leave']);

const isUserJoined = computed(() => {
    if (!props.user) return false;
    return (props.thread.participants || []).some(p => p.user_id === props.user.id && p.status === 'joined');
});

const isUserPending = computed(() => {
    if (!props.user) return false;
    return (props.thread.participants || []).some(p => p.user_id === props.user.id && p.status === 'pending');
});

const isCreator = computed(() => {
    if (!props.user) return false;
    return props.thread.creator_id === props.user.id;
});

const joinedCount = computed(() => {
    return (props.thread.participants || []).filter(p => p.status === 'joined').length;
});

const isFull = computed(() => {
    return joinedCount.value >= props.thread.quota;
});

const typeColors = {
    'Casual Run': 'bg-rl-surface-2 text-rl-text border-rl-border',
    'Long Run': 'bg-rl-surface-2 text-rl-text border-rl-border',
    'Speed Session': 'bg-rl-surface-2 text-rl-text border-rl-border',
    'Recovery Run': 'bg-rl-surface-2 text-rl-text border-rl-border',
    'Race Prep': 'bg-rl-surface-2 text-rl-text border-rl-border',
    'Community Run': 'bg-rl-surface-2 text-rl-accent border-rl-border'
};

const formatDate = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short' });
};

const formatTime = (timeString) => {
    if (!timeString) return '';
    return timeString.substring(0, 5);
};

// Countdown timer
const countdownLabel = ref('');
const countdownBadgeClass = ref('');
let countdownTimer = null;

const updateCountdown = () => {
    const t = props.thread;
    if (!t) return;
    const target = new Date(t.start_date);
    if (t.start_time) {
        const parts = t.start_time.split(':');
        target.setHours(parseInt(parts[0], 10) || 0, parseInt(parts[1], 10) || 0, 0, 0);
    }
    const now = new Date();
    const diff = target - now;

    if (diff <= 0) {
        const hoursAgo = Math.floor(Math.abs(diff) / (1000 * 60 * 60));
        if (hoursAgo < 1) {
            countdownLabel.value = 'Berlangsung';
            countdownBadgeClass.value = 'bg-rl-accent text-rl-accent-fg border-transparent';
        } else {
            countdownLabel.value = '';
        }
        return;
    }

    const days = Math.floor(diff / (1000 * 60 * 60 * 24));
    const hours = Math.floor((diff % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));

    if (days > 0) {
        countdownLabel.value = `${days}h ${hours}j lagi`;
        countdownBadgeClass.value = 'bg-rl-surface-2 text-rl-muted border-rl-border';
    } else if (hours > 0) {
        countdownLabel.value = `${hours}j ${minutes}m lagi`;
        countdownBadgeClass.value = 'bg-rl-surface-2 text-rl-text border-rl-border';
    } else if (minutes > 0) {
        countdownLabel.value = `${minutes}m lagi`;
        countdownBadgeClass.value = 'bg-red-500/10 text-red-500 border-red-500/30';
    } else {
        countdownLabel.value = 'Sekarang';
        countdownBadgeClass.value = 'bg-rl-accent text-rl-accent-fg border-transparent';
    }
};

onMounted(() => {
    updateCountdown();
    countdownTimer = setInterval(updateCountdown, 60000); // every 60s
});

onUnmounted(() => {
    if (countdownTimer) clearInterval(countdownTimer);
});

const avatarUrl = computed(() => {
    const creator = props.thread.creator;
    if (!creator) return 'https://avatar.iran.liara.run/public/boy';
    
    if (creator.avatar && !creator.avatar.includes('default-')) {
        if (creator.avatar.startsWith('http')) return creator.avatar;
        if (creator.avatar.startsWith('images/')) return '/' + creator.avatar;
        let path = creator.avatar;
        if (path.startsWith('/')) path = path.substring(1);
        if (path.startsWith('storage/')) return '/' + path;
        return `/storage/${path}`;
    }
    
    if (creator.gender === 'female') {
        return 'https://avatar.iran.liara.run/public/girl?username=' + encodeURIComponent(creator.name);
    }
    return 'https://avatar.iran.liara.run/public/boy?username=' + encodeURIComponent(creator.name);
});
</script>

<template>
    <div
        @click="$emit('select', thread)"
        class="p-4 sm:p-5 rounded-lg border bg-rl-surface border-rl-border hover:border-rl-border-strong transition-colors flex flex-col justify-between cursor-pointer group"
    >
        <div>
            <!-- Header Badges -->
            <div class="flex items-center justify-between gap-2 mb-3">
                <span
                    class="px-2 py-0.5 rounded text-[10px] font-mono font-bold border uppercase tracking-wider"
                    :class="typeColors[thread.type] || 'bg-rl-surface-2 text-rl-secondary border-rl-border'"
                >
                    {{ thread.type }}
                </span>

                <div class="flex items-center gap-1.5 flex-wrap justify-end">
                    <span v-if="countdownLabel"
                        :class="countdownBadgeClass"
                        class="px-1.5 py-0.5 rounded border text-[10px] font-mono font-semibold"
                    >
                        {{ countdownLabel }}
                    </span>
                    <span v-if="thread.distance !== undefined" class="text-xs font-mono font-bold text-rl-accent tabular-nums">
                        {{ Number(thread.distance).toFixed(1) }} km
                    </span>
                    <span v-if="thread.is_beginner_friendly" class="px-1.5 py-0.5 rounded bg-rl-surface-2 text-rl-secondary border border-rl-border text-[10px] font-semibold">
                        Pemula OK
                    </span>
                </div>
            </div>

            <!-- Community & Title -->
            <div v-if="thread.community" class="mb-1">
                <a
                    :href="`/komunitas/${thread.community.slug}`"
                    @click.stop
                    class="inline-flex items-center gap-1.5 text-[11px] font-mono font-bold text-rl-accent hover:underline"
                >
                    <span>{{ thread.community.name }}</span>
                </a>
            </div>
            <h4 class="text-base font-bold text-rl-text leading-snug group-hover:text-rl-accent transition-colors mb-1" style="font-family: var(--rl27-display);">
                {{ thread.title }}
            </h4>
            <p class="text-xs text-rl-muted mb-3.5 flex items-center gap-1">
                <svg class="w-3.5 h-3.5 text-rl-muted shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span class="truncate">{{ thread.start_location_name }}</span>
            </p>

            <!-- Specs Grid -->
            <div class="grid grid-cols-3 gap-2 bg-rl-surface-2 p-2.5 rounded-md border border-rl-border mb-3.5 text-center">
                <div>
                    <p class="text-[10px] font-mono text-rl-muted uppercase tracking-wider">Waktu</p>
                    <p class="text-xs font-bold font-mono text-rl-text mt-0.5 tabular-nums">
                        {{ formatDate(thread.start_date) }} {{ formatTime(thread.start_time) }}
                    </p>
                </div>
                <div>
                    <p class="text-[10px] font-mono text-rl-muted uppercase tracking-wider">Jarak</p>
                    <p class="text-xs font-bold font-mono text-rl-text mt-0.5 tabular-nums">
                        {{ Number(thread.run_distance_km).toFixed(1) }}K
                    </p>
                </div>
                <div>
                    <p class="text-[10px] font-mono text-rl-muted uppercase tracking-wider">Pace</p>
                    <p class="text-xs font-bold font-mono text-rl-text mt-0.5 tabular-nums">
                        {{ thread.pace_min && thread.pace_max ? `${thread.pace_min}-${thread.pace_max}` : 'Bebas' }}
                    </p>
                </div>
            </div>

            <!-- Quota Bar -->
            <div class="mb-3.5">
                <div class="flex items-center justify-between text-xs mb-1">
                    <span class="text-rl-muted">Kuota Terisi</span>
                    <span class="font-bold text-rl-text font-mono tabular-nums">{{ joinedCount }} / {{ thread.quota }}</span>
                </div>
                <div class="w-full bg-rl-surface-2 h-1.5 rounded-sm overflow-hidden">
                    <div
                        class="h-full rounded-sm transition-all duration-300"
                        :class="isFull ? 'bg-red-500' : 'bg-rl-accent'"
                        :style="{ width: `${Math.min(100, (joinedCount / thread.quota) * 100)}%` }"
                    ></div>
                </div>
            </div>
        </div>

        <!-- Footer / Action Area -->
        <div class="flex items-center justify-between pt-3 border-t border-rl-border mt-auto">
            <div class="flex items-center gap-2 min-w-0">
                <img
                    :src="avatarUrl"
                    :alt="thread.creator?.name || 'Host'"
                    class="w-7 h-7 rounded-full border border-rl-border object-cover shrink-0"
                />
                <div class="min-w-0">
                    <p class="text-[10px] text-rl-muted leading-none">Host</p>
                    <p class="text-xs font-semibold text-rl-text truncate max-w-[120px] mt-0.5">{{ thread.creator?.name }}</p>
                </div>
            </div>

            <div @click.stop>
                <template v-if="!user">
                    <a
                        href="/login"
                        class="px-4 py-1.5 bg-rl-accent hover:opacity-90 text-rl-accent-fg text-xs font-bold rounded-md transition block text-center"
                    >
                        Gabung
                    </a>
                </template>
                <template v-else>
                    <button
                        v-if="isCreator"
                        disabled
                        class="px-3 py-1.5 bg-rl-surface-2 text-rl-muted text-xs font-bold rounded-md border border-rl-border cursor-not-allowed"
                    >
                        Host
                    </button>
                    <button
                        v-else-if="isUserJoined && Number(thread.entry_fee || 0) > 0"
                        disabled
                        class="px-3 py-1.5 bg-rl-surface-2 text-rl-accent border border-rl-border text-xs font-bold rounded-md cursor-default"
                    >
                        Lunas
                    </button>
                    <button
                        v-else-if="isUserJoined"
                        @click="$emit('leave', thread.id)"
                        :disabled="isJoining"
                        class="px-3 py-1.5 bg-red-500/10 hover:bg-red-500/20 text-red-500 border border-red-500/30 text-xs font-bold rounded-md transition cursor-pointer disabled:opacity-50"
                    >
                        Terdaftar
                    </button>
                    <button
                        v-else-if="isUserPending"
                        disabled
                        class="px-3 py-1.5 bg-rl-surface-2 text-rl-muted text-xs font-bold rounded-md border border-rl-border cursor-not-allowed"
                    >
                        Pending
                    </button>
                    <button
                        v-else-if="isFull"
                        disabled
                        class="px-3 py-1.5 bg-rl-surface-2 text-rl-muted text-xs font-bold rounded-md border border-rl-border cursor-not-allowed"
                    >
                        Penuh
                    </button>
                    <button
                        v-else
                        @click="$emit('join', thread.id)"
                        :disabled="isJoining"
                        class="px-4 py-1.5 bg-rl-accent hover:opacity-90 text-rl-accent-fg text-xs font-bold rounded-md transition cursor-pointer disabled:opacity-50"
                    >
                        {{ Number(thread.entry_fee || 0) > 0 ? 'Bayar Rp ' + Number(thread.entry_fee).toLocaleString('id-ID') : 'Gabung' }}
                    </button>
                </template>
            </div>
        </div>
    </div>
</template>
