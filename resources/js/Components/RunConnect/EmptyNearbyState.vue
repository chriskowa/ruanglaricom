<script setup>
const props = defineProps({
    hasFilters: {
        type: Boolean,
        default: false
    },
    theme: {
        type: String,
        default: 'dark'
    }
});

const emit = defineEmits(['reset-filters', 'create-click']);
</script>

<template>
    <div class="bg-rl-surface border border-rl-border rounded-lg p-7 text-center space-y-4">
        <div class="space-y-1.5">
            <h4 class="text-sm font-bold text-rl-text">Belum Ada Sesi Lari di Area Ini</h4>
            <p class="text-xs text-rl-muted max-w-xs mx-auto leading-relaxed">
                <span v-if="hasFilters">
                    Tidak ada sesi yang cocok dengan filter aktif. Reset filter untuk melihat semua sesi terdekat.
                </span>
                <span v-else>
                    Belum ada pelari atau komunitas yang menjadwalkan lari di radius ini. Jadilah yang pertama membuat sesi lari.
                </span>
            </p>
        </div>

        <div class="pt-1">
            <button 
                v-if="hasFilters"
                @click="$emit('reset-filters')"
                class="px-4 py-2 bg-rl-accent hover:opacity-90 text-rl-accent-fg text-xs font-bold rounded-md transition cursor-pointer"
            >
                Reset Semua Filter
            </button>
            <button 
                v-else
                @click="$emit('create-click')"
                class="px-4 py-2 bg-rl-accent hover:opacity-90 text-rl-accent-fg text-xs font-bold rounded-md transition cursor-pointer"
            >
                + Buat Sesi Lari
            </button>
        </div>
    </div>
</template>
