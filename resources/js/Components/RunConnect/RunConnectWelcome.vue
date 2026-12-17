<script setup>
import { ref, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    theme: {
        type: String,
        default: 'dark'
    },
    auth: {
        type: Object,
        default: () => ({ user: null })
    },
    cachedLocation: {
        type: Object,
        default: null
    }
});

const emit = defineEmits(['location-selected', 'permission-denied', 'open-login']);

const loading = ref(false);

// Preset cities fallback
const cities = [
    { name: 'Jakarta (GBK)', lat: -6.2183, lng: 106.8025 },
    { name: 'Malang (Kayutangan)', lat: -7.9786, lng: 112.6318 },
    { name: 'Jogja', lat: -7.7926, lng: 110.3658 },
    { name: 'Bandung (Saparua)', lat: -6.9079, lng: 107.6186 },
    { name: 'Surabaya (Kertajaya)', lat: -7.2759, lng: 112.7663 },
    { name: 'Bali (Bajra Sandhi)', lat: -8.6723, lng: 115.2341 }
];

const selectCity = (city) => {
    emit('location-selected', {
        lat: city.lat,
        lng: city.lng,
        name: city.name
    });
};

// Slider Data
const slides = [
    {
        icon: 'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z M15 11a3 3 0 11-6 0 3 3 0 016 0z',
        title: 'Temukan Buddy Lari',
        desc: 'Cari teman atau grup lari di sekitar lokasi Anda secara real-time.'
    },
    {
        icon: 'M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7',
        title: 'Eksplorasi Rute GPX',
        desc: 'Bagikan dan ikuti rute lari interaktif dengan format GPX.'
    },
    {
        icon: 'M17 8h2a2 2 0 012 2v6a2 2 0 01-2 2h-2v4l-4-4H9a1.994 1.994 0 01-1.414-.586m0 0L11 14h4a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2v4l.586-.586z',
        title: 'Obrolan Komunitas',
        desc: 'Diskusi langsung dengan pelari lain dalam satu grup secara langsung.'
    }
];

const activeSlide = ref(0);
let slideInterval = null;

onMounted(() => {
    slideInterval = setInterval(() => {
        activeSlide.value = (activeSlide.value + 1) % slides.length;
    }, 4000);
});

onUnmounted(() => {
    if (slideInterval) clearInterval(slideInterval);
});

const getIpLocation = () => {
    loading.value = true;
    fetch('https://ipapi.co/json/')
        .then(res => res.json())
        .then(data => {
            loading.value = false;
            if (data && data.latitude && data.longitude) {
                emit('location-selected', {
                    lat: data.latitude,
                    lng: data.longitude,
                    name: `IP: ${data.city || 'Lokasi Anda'}`
                });
            } else {
                throw new Error('invalid_data');
            }
        })
        .catch(err => {
            console.error('IP Geolocation failed:', err);
            loading.value = false;
            emit('permission-denied');
        });
};

const handleStartExploration = () => {
    if (props.cachedLocation) {
        // Automatically skip if we already have location cached
        emit('location-selected', props.cachedLocation);
        return;
    }

    loading.value = true;
    if (!navigator.geolocation) {
        getIpLocation();
        return;
    }

    navigator.geolocation.getCurrentPosition(
        (position) => {
            loading.value = false;
            emit('location-selected', {
                lat: position.coords.latitude,
                lng: position.coords.longitude,
                name: 'Lokasi Anda saat ini'
            });
        },
        (error) => {
            console.warn("Geolocation error, falling back to IP:", error);
            getIpLocation();
        },
        { enableHighAccuracy: false, timeout: 5000, maximumAge: 0 }
    );
};
</script>

<template>
    <div class="bg-rl-surface border border-rl-border shadow-xl rounded-lg p-6 sm:p-7 w-full space-y-5 text-rl-text">
        <div class="border-b border-rl-border pb-4">
            <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-rl-accent">
                {{ auth.user ? 'Aktifkan Radar Lokasi' : 'Akses Run Connect' }}
            </div>
            <h2 class="text-lg sm:text-xl font-bold text-rl-text mt-1" style="font-family: var(--rl27-display);">
                {{ slides[activeSlide].title }}
            </h2>
            <p class="text-xs sm:text-sm text-rl-muted mt-1 leading-relaxed">
                {{ slides[activeSlide].desc }}
            </p>
        </div>

        <!-- Call to Action Area -->
        <div class="space-y-3">
            <template v-if="!auth.user">
                <div class="grid grid-cols-2 gap-3">
                    <button
                        @click="emit('open-login')"
                        class="w-full bg-rl-accent hover:opacity-90 text-rl-accent-fg text-xs font-bold py-3 px-4 rounded-md transition cursor-pointer"
                    >
                        Masuk
                    </button>
                    <a
                        href="/register"
                        class="w-full bg-rl-surface-2 hover:border-rl-accent border border-rl-border text-rl-text text-xs font-bold py-3 px-4 rounded-md transition text-center block"
                    >
                        Daftar Akun
                    </a>
                </div>
                <p class="text-xs text-rl-muted leading-relaxed">
                    Masuk untuk membuka peta sesi lari di sekitar Anda, gabung lari komunitas, atau buat jadwal lari sendiri.
                </p>
            </template>

            <template v-else>
                <button
                    @click="handleStartExploration"
                    :disabled="loading"
                    class="w-full bg-rl-accent hover:opacity-90 text-rl-accent-fg text-xs sm:text-sm font-bold uppercase tracking-wider py-3 px-4 rounded-md transition flex items-center justify-center gap-2 cursor-pointer disabled:opacity-60"
                >
                    <svg v-if="loading" class="animate-spin h-4 w-4 text-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span v-else>{{ cachedLocation ? 'Lanjutkan di ' + cachedLocation.name : 'Deteksi Lokasi & Mulai' }}</span>
                </button>
            </template>
        </div>

        <!-- Preset Cities (Always quick-accessible for logged in users) -->
        <template v-if="auth.user">
            <div class="pt-2 border-t border-rl-border space-y-2.5">
                <div class="text-[11px] font-mono font-bold uppercase tracking-wider text-rl-muted">Atau Pilih Kota</div>
                <div class="grid grid-cols-2 gap-2">
                    <button
                        v-for="city in cities"
                        :key="city.name"
                        @click="selectCity(city)"
                        class="px-3 py-2 bg-rl-surface-2 border border-rl-border hover:border-rl-accent rounded-md text-xs font-semibold text-rl-text transition cursor-pointer text-left truncate"
                    >
                        {{ city.name }}
                    </button>
                </div>
            </div>
        </template>
    </div>
</template>

<style scoped>
</style>
