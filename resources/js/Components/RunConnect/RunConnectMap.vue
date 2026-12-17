<script setup>
import { ref, onMounted, onUnmounted, watch } from 'vue';
import mapboxgl from 'mapbox-gl';
import 'mapbox-gl/dist/mapbox-gl.css';
import { ensureLeafletLoaded, createOsmLayer, searchNominatim } from '../../utils/osmMap';

const props = defineProps({
    mapboxToken: {
        type: String,
        default: ''
    },
    mapOsmStyle: {
        type: String,
        default: 'liberty'
    },
    userLocation: {
        type: Object,
        default: null
    },
    threads: {
        type: Array,
        required: true
    },
    theme: {
        type: String,
        default: 'dark'
    },
    selectedThread: {
        type: Object,
        default: null
    }
});

const emit = defineEmits(['select-thread', 'map-moved']);

const mapContainer = ref(null);
const map = ref(null);
const markers = ref([]);
let userMarker = null;
const realUserLocation = ref(null);
const detectingLocation = ref(false);

const defaultToken = '';

const searchQuery = ref('');
const suggestions = ref([]);
const showSuggestions = ref(false);
let debounceTimeout = null;

const onSearchInput = () => {
    if (debounceTimeout) clearTimeout(debounceTimeout);
    if (!searchQuery.value.trim()) {
        suggestions.value = [];
        showSuggestions.value = false;
        return;
    }

    debounceTimeout = setTimeout(async () => {
        const token = props.mapboxToken || defaultToken;
        try {
            if (!token) {
                suggestions.value = await searchNominatim(searchQuery.value);
                showSuggestions.value = suggestions.value.length > 0;
                return;
            }
            const url = `https://api.mapbox.com/geocoding/v5/mapbox.places/${encodeURIComponent(searchQuery.value)}.json?access_token=${token}&autocomplete=true&limit=5&country=id`;
            const response = await fetch(url);
            if (!response.ok) throw new Error('Geocoding request failed');
            const data = await response.json();
            suggestions.value = data.features || [];
            showSuggestions.value = true;
        } catch (err) {
            console.error('Error fetching geocoding suggestions:', err);
        }
    }, 350);
};

const triggerSearch = () => {
    if (suggestions.value.length > 0) {
        selectSuggestion(suggestions.value[0]);
    }
};

const selectSuggestion = (place) => {
    if (!place.center || !map.value) return;
    
    const [lng, lat] = place.center;
    searchQuery.value = place.text;
    showSuggestions.value = false;

    if (!props.mapboxToken && window.L) {
        map.value.setView([lat, lng], 14, { animate: true });
    } else {
        // Fly to position
        map.value.flyTo({
            center: [lng, lat],
            zoom: 14,
            essential: true
        });
    }

    // Emit map-moved to trigger thread loading
    emit('map-moved', {
        lat: lat,
        lng: lng
    });
};

const clearSearch = () => {
    searchQuery.value = '';
    suggestions.value = [];
    showSuggestions.value = false;
};

const handleSearchOutsideClick = (e) => {
    const container = document.getElementById('map-search-container');
    if (container && !container.contains(e.target)) {
        showSuggestions.value = false;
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

let leafletBaseLayer = null;

const initMap = async () => {
    if (!mapContainer.value) return;

    const token = props.mapboxToken || defaultToken;
    const center = props.userLocation 
        ? [props.userLocation.lng, props.userLocation.lat] 
        : [106.8272, -6.1754];

    if (!token) {
        const L = await ensureLeafletLoaded();
        if (!mapContainer.value || map.value) return;
        const leafMap = L.map(mapContainer.value, { zoomControl: true, attributionControl: true })
            .setView([center[1], center[0]], 13);
        leafletBaseLayer = createOsmLayer(L, props.theme, props.mapOsmStyle).addTo(leafMap);
        map.value = leafMap;
        updateUserMarker();
        updateThreadMarkers();
        leafMap.on('dragend', handleMapMoved);
        leafMap.on('zoomend', handleMapMoved);
        return;
    }

    mapboxgl.accessToken = token;

    const style = props.theme === 'light' 
        ? 'mapbox://styles/mapbox/streets-v12' 
        : 'mapbox://styles/mapbox/dark-v11';

    map.value = new mapboxgl.Map({
        container: mapContainer.value,
        style: style,
        center: center,
        zoom: 13,
        attributionControl: false
    });

    map.value.addControl(new mapboxgl.NavigationControl(), 'top-right');

    map.value.on('load', () => {
        updateUserMarker();
        updateThreadMarkers();
    });

    map.value.on('dragend', handleMapMoved);
    map.value.on('zoomend', handleMapMoved);
};

const handleMapMoved = () => {
    if (!map.value) return;
    const center = map.value.getCenter();
    emit('map-moved', {
        lat: center.lat,
        lng: center.lng
    });
};

const detectCurrentLocation = () => {
    detectingLocation.value = true;
    if (!navigator.geolocation) {
        // Fallback to IP geolocation
        fetch('https://ipapi.co/json/')
            .then(res => res.json())
            .then(data => {
                detectingLocation.value = false;
                if (data && data.latitude && data.longitude) {
                    const loc = {
                        lat: data.latitude,
                        lng: data.longitude,
                        name: `IP: ${data.city || 'Lokasi Anda'}`
                    };
                    emit('location-selected', loc);
                }
            })
            .catch(err => {
                console.error('IP Geolocation failed:', err);
                detectingLocation.value = false;
            });
        return;
    }

    navigator.geolocation.getCurrentPosition(
        (position) => {
            detectingLocation.value = false;
            const loc = {
                lat: position.coords.latitude,
                lng: position.coords.longitude,
                name: 'Lokasi Anda saat ini'
            };
            emit('location-selected', loc);
        },
        (error) => {
            console.warn("Geolocation error, falling back to IP:", error);
            // Fallback to IP
            fetch('https://ipapi.co/json/')
                .then(res => res.json())
                .then(data => {
                    detectingLocation.value = false;
                    if (data && data.latitude && data.longitude) {
                        const loc = {
                            lat: data.latitude,
                            lng: data.longitude,
                            name: `IP: ${data.city || 'Lokasi Anda'}`
                        };
                        emit('location-selected', loc);
                    }
                })
                .catch(err2 => {
                    console.error('IP Geolocation fallback failed:', err2);
                    detectingLocation.value = false;
                });
        },
        { enableHighAccuracy: false, timeout: 5000, maximumAge: 0 }
    );
};

const updateUserMarker = () => {
    if (!map.value) return;
    if (userMarker) userMarker.remove();
    
    const loc = realUserLocation.value || props.userLocation;
    if (!loc) return;

    const el = document.createElement('div');
    el.className = 'user-pulse-marker';

    if (!props.mapboxToken && window.L) {
        const icon = window.L.divIcon({
            html: '<div class="user-pulse-marker"></div>',
            className: '',
            iconSize: [18, 18],
            iconAnchor: [9, 9]
        });
        userMarker = window.L.marker([loc.lat, loc.lng], { icon }).addTo(map.value);
        return;
    }

    userMarker = new mapboxgl.Marker(el)
        .setLngLat([loc.lng, loc.lat])
        .addTo(map.value);
};

const updateThreadMarkers = () => {
    if (!map.value) return;

    // Clear old markers
    markers.value.forEach(m => m.remove());
    markers.value = [];

    const isLeaflet = !props.mapboxToken && Boolean(window.L);

    // Add new custom card markers
    props.threads.forEach(thread => {
        const avatarUrl = getAvatarUrl(thread.creator);
        const distanceStr = Number(thread.run_distance_km).toFixed(1);
        const typeStr = thread.type.split(' ')[0]; // Take first word e.g. "Casual"
        let badgeColor = thread.status === 'full' ? '#ef4444' : (props.theme === 'light' ? '#c11e09' : '#ccff00');

        const popupHtml = `
            <div class="p-2 text-xs font-sans bg-slate-900 text-white rounded-lg">
                <p class="font-bold border-b border-slate-800 pb-1 mb-1">${thread.title}</p>
                <p class="text-[10px] text-slate-400">Host: ${thread.creator.name}</p>
                <p class="text-[9px] text-neon mt-1">Klik untuk detail</p>
            </div>
        `;

        if (isLeaflet) {
            const icon = window.L.divIcon({
                html: `<div class="custom-run-marker" style="border-color:${badgeColor}"><img src="${avatarUrl}" class="marker-avatar" /><div class="marker-content"><span class="marker-distance">${distanceStr}K</span><span class="marker-type">${typeStr}</span></div></div>`,
                className: '',
                iconSize: null
            });
            const marker = window.L.marker([thread.start_latitude, thread.start_longitude], { icon })
                .bindPopup(popupHtml)
                .addTo(map.value);
            marker.on('click', () => emit('select-thread', thread));
            markers.value.push(marker);
            return;
        }

        const el = document.createElement('div');
        el.className = 'custom-run-marker';
        el.innerHTML = `
            <img src="${avatarUrl}" class="marker-avatar" />
            <div class="marker-content">
                <span class="marker-distance">${distanceStr}K</span>
                <span class="marker-type">${typeStr}</span>
            </div>
        `;
        el.style.borderColor = badgeColor;

        const popup = new mapboxgl.Popup({ offset: 15, closeButton: false }).setHTML(popupHtml);

        const marker = new mapboxgl.Marker(el)
            .setLngLat([thread.start_longitude, thread.start_latitude])
            .setPopup(popup)
            .addTo(map.value);

        el.addEventListener('click', () => {
            emit('select-thread', thread);
        });

        el.addEventListener('mouseenter', () => marker.togglePopup());
        el.addEventListener('mouseleave', () => marker.togglePopup());

        markers.value.push(marker);
    });
};

watch(() => props.userLocation, (newLoc) => {
    if (newLoc && map.value) {
        if (!newLoc.isApprox) {
            // Only flyTo and set real location when it's an external update
            realUserLocation.value = { lat: newLoc.lat, lng: newLoc.lng };
            if (!props.mapboxToken && window.L) {
                map.value.setView([newLoc.lat, newLoc.lng], 13, { animate: true });
            } else {
                map.value.flyTo({
                    center: [newLoc.lng, newLoc.lat],
                    essential: true,
                    zoom: 13
                });
            }
        }
        updateUserMarker();
    }
}, { deep: true, immediate: true });

watch(() => props.threads, () => {
    updateThreadMarkers();
}, { deep: true });

watch(() => props.theme, (newTheme) => {
    if (map.value) {
        if (!props.mapboxToken && window.L) {
            if (leafletBaseLayer) map.value.removeLayer(leafletBaseLayer);
            leafletBaseLayer = createOsmLayer(window.L, newTheme, props.mapOsmStyle).addTo(map.value);
            return;
        }

        const style = newTheme === 'light' 
            ? 'mapbox://styles/mapbox/streets-v12' 
            : 'mapbox://styles/mapbox/dark-v11';
        map.value.setStyle(style);
        
        // Markers need small time to reload after style changes
        map.value.once('style.load', () => {
            updateUserMarker();
            updateThreadMarkers();
        });
    }
});

let mapResizeObserver = null;

onMounted(() => {
    initMap();
    window.addEventListener('click', handleSearchOutsideClick);
    if (typeof ResizeObserver !== 'undefined' && mapContainer.value) {
        mapResizeObserver = new ResizeObserver(() => {
            if (!map.value) return;
            if (typeof map.value.invalidateSize === 'function') {
                map.value.invalidateSize({ animate: false });
            } else if (typeof map.value.resize === 'function') {
                map.value.resize();
            }
        });
        mapResizeObserver.observe(mapContainer.value);
    }
});

onUnmounted(() => {
    if (mapResizeObserver) {
        mapResizeObserver.disconnect();
        mapResizeObserver = null;
    }
    if (map.value) {
        map.value.remove();
    }
    window.removeEventListener('click', handleSearchOutsideClick);
});
</script>

<template>
    <div class="relative w-full h-[65vh] min-h-[480px] lg:h-[calc(100vh-220px)] lg:min-h-[580px] rounded-lg overflow-hidden border border-rl-border bg-rl-surface-2">
        <div ref="mapContainer" class="w-full h-full"></div>

        <!-- Location Search Bar -->
        <div id="map-search-container" class="absolute top-3 left-3 z-[400] w-64 sm:w-72 md:w-80">
            <div class="relative flex items-center bg-rl-surface rounded-md border border-rl-border shadow-md overflow-hidden focus-within:border-rl-accent transition-colors">
                <div class="pl-3 text-rl-muted">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
                <input
                    type="text"
                    v-model="searchQuery"
                    @input="onSearchInput"
                    @keydown.enter="triggerSearch"
                    placeholder="Cari lokasi atau titik kumpul..."
                    class="w-full bg-transparent border-none py-2 px-2.5 text-xs outline-none text-rl-text"
                />
                <button
                    v-if="searchQuery"
                    @click="clearSearch"
                    class="pr-2.5 text-rl-muted hover:text-rl-text cursor-pointer flex items-center"
                    aria-label="Hapus pencarian"
                >
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Suggestions Dropdown -->
            <div
                v-if="showSuggestions && suggestions.length > 0"
                class="absolute left-0 right-0 mt-1 bg-rl-surface rounded-md border border-rl-border shadow-xl overflow-hidden z-20 max-h-56 overflow-y-auto scroll-thin"
            >
                <button
                    v-for="place in suggestions"
                    :key="place.id"
                    @click="selectSuggestion(place)"
                    class="w-full text-left px-3.5 py-2.5 hover:bg-rl-surface-2 text-xs text-rl-secondary border-b border-rl-border last:border-b-0 cursor-pointer transition-colors"
                >
                    <p class="font-bold truncate text-rl-text">{{ place.text }}</p>
                    <p class="text-[11px] text-rl-muted truncate mt-0.5">{{ place.place_name }}</p>
                </button>
            </div>
        </div>

        <!-- Lokasi Terkini Button -->
        <button
            @click="detectCurrentLocation"
            :disabled="detectingLocation"
            class="absolute top-[76px] right-[10px] w-8 h-8 bg-rl-surface border border-rl-border rounded-md text-rl-text shadow-md hover:border-rl-accent transition-colors z-[400] cursor-pointer flex items-center justify-center disabled:opacity-50"
            title="Lokasi Terkini"
            aria-label="Deteksi lokasi terkini"
        >
            <svg v-if="!detectingLocation" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2v3m0 14v3M2 12h3m14 0h3M12 8a4 4 0 100 8 4 4 0 000-8z" />
            </svg>
            <span v-else class="w-4 h-4 border-2 border-rl-text border-t-transparent rounded-full animate-spin"></span>
        </button>

        <!-- Legend Overlay -->
        <div class="absolute bottom-3 left-3 z-[400] bg-rl-surface px-3 py-2 rounded-md border border-rl-border text-[11px] font-mono font-semibold text-rl-text flex items-center gap-3 shadow-md">
            <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-rl-accent inline-block"></span>
                <span>Tersedia</span>
            </div>
            <div class="flex items-center gap-1.5">
                <span class="w-2.5 h-2.5 rounded-full bg-red-500 inline-block"></span>
                <span>Penuh</span>
            </div>
        </div>
    </div>
</template>

<style>
/* Custom Marker elements (must be global) */
.custom-run-marker {
    display: flex;
    align-items: center;
    gap: 6px;
    background: #101713;
    border: 2px solid var(--rl-accent, #ccff00);
    color: #f6f4ef;
    padding: 3px 8px 3px 3px;
    border-radius: 8px;
    box-shadow: 0 3px 10px rgba(16, 23, 19, 0.28);
    cursor: pointer;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
    font-family: 'Inter', ui-sans-serif, system-ui, sans-serif;
    white-space: nowrap;
}

.custom-run-marker:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(16, 23, 19, 0.35);
    z-index: 9999;
}

.marker-avatar {
    width: 22px;
    height: 22px;
    border-radius: 9999px;
    object-fit: cover;
    border: 1px solid rgba(255, 255, 255, 0.2);
}

.marker-content {
    display: flex;
    flex-direction: column;
    line-height: 1.05;
}

.marker-distance {
    font-family: 'DM Mono', 'JetBrains Mono', ui-monospace, monospace;
    font-size: 10px;
    font-weight: 700;
    font-variant-numeric: tabular-nums;
}

.marker-type {
    font-size: 8px;
    color: #b7c2b9;
    text-transform: uppercase;
    font-weight: 600;
    margin-top: 1px;
}

/* Light theme overrides (OpenFreeMap Bright high-contrast ink pill) */
.light .custom-run-marker {
    background: #101713;
    color: #f6f4ef;
    box-shadow: 0 3px 10px rgba(16, 23, 19, 0.25);
}

.light .marker-type {
    color: #d2d9d3;
}

.light .user-pulse-marker {
    background-color: #d94c1a;
    box-shadow: 0 0 8px rgba(217, 76, 26, 0.55);
}

.light .user-pulse-marker::after {
    border-color: #d94c1a;
}

/* User marker */
.user-pulse-marker {
    width: 16px;
    height: 16px;
    background-color: #d94c1a;
    border: 3px solid #ffffff;
    border-radius: 50%;
    box-shadow: 0 2px 8px rgba(217, 76, 26, 0.5);
    cursor: pointer;
    position: relative;
}

.user-pulse-marker::after {
    content: '';
    position: absolute;
    width: 32px;
    height: 32px;
    border: 2px solid #d94c1a;
    border-radius: 50%;
    top: -11px;
    left: -11px;
    animation: markerPulse 2s infinite ease-out;
    opacity: 0;
}

@keyframes markerPulse {
    0% {
        transform: scale(0.5);
        opacity: 0.75;
    }
    100% {
        transform: scale(1.45);
        opacity: 0;
    }
}

/* Hide Mapbox Logo for a cleaner layout */
.mapboxgl-ctrl-logo {
    display: none !important;
}
</style>
