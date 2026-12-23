<script setup>
import { ref, reactive, computed, onMounted, onUnmounted, defineAsyncComponent, nextTick } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';

// Import Components using relative paths
import RunConnectWelcome from '../Components/RunConnect/RunConnectWelcome.vue';
import RunThreadFilters from '../Components/RunConnect/RunThreadFilters.vue';
const RunConnectMap = defineAsyncComponent(() => import('../Components/RunConnect/RunConnectMap.vue'));
import RunThreadList from '../Components/RunConnect/RunThreadList.vue';
import RunThreadBottomSheet from '../Components/RunConnect/RunThreadBottomSheet.vue';
import CreateRunThreadModal from '../Components/RunConnect/CreateRunThreadModal.vue';
import RandomMatchModal from '../Components/RunConnect/RandomMatchModal.vue';
import RunThreadRatingModal from '../Components/RunConnect/RunThreadRatingModal.vue';
import LoginModal from '../Components/RunConnect/LoginModal.vue';
import HistoryModal from '../Components/RunConnect/HistoryModal.vue';
import ApprovalModal from '../Components/RunConnect/ApprovalModal.vue';
import RunningBuddiesModal from '../Components/RunConnect/RunningBuddiesModal.vue';
import LeaderboardModal from '../Components/RunConnect/LeaderboardModal.vue';

const props = defineProps({
    mapboxToken: {
        type: String,
        default: ''
    },
    mapProvider: {
        type: String,
        default: 'openstreetmap'
    },
    mapOsmStyle: {
        type: String,
        default: 'liberty'
    },
    recaptchaSiteKey: {
        type: String,
        default: ''
    },
    auth: {
        type: Object,
        default: () => ({ user: null })
    }
});

// Theme Management — syncs with RuangLari Centralized Theme System
const initialMode = typeof document !== 'undefined'
    ? (document.documentElement.getAttribute('data-rl-mode') || 'dark')
    : 'dark';
const theme = ref(initialMode);

const logoSrc = computed(() => '/images/logo saja ruang lari.png');

const updateHtmlClass = (newTheme) => {
    if (typeof document === 'undefined') return;
    document.documentElement.setAttribute('data-rl-mode', newTheme);
    if (newTheme === 'dark') {
        document.documentElement.classList.add('dark');
        document.documentElement.classList.remove('light');
    } else {
        document.documentElement.classList.add('light');
        document.documentElement.classList.remove('dark');
    }
};

const initTheme = () => {
    const htmlMode = document.documentElement.getAttribute('data-rl-mode');
    theme.value = htmlMode === 'light' || htmlMode === 'dark' ? htmlMode : 'dark';
    updateHtmlClass(theme.value);
};

const toggleTheme = () => {
    theme.value = theme.value === 'dark' ? 'light' : 'dark';
    updateHtmlClass(theme.value);
};

// App State
const showWelcomeScreen = ref(true);

const getCachedLocation = () => {
    try {
        const cached = localStorage.getItem('run-connect-user-location');
        return cached ? JSON.parse(cached) : null;
    } catch (e) {
        return null;
    }
};

const userLocation = ref(getCachedLocation());
const permissionDenied = ref(false);

// We need a separate ref to pass to Welcome screen if it exists
const cachedLocation = computed(() => getCachedLocation());
const viewMode = ref('map'); // 'map' or 'list'
const threads = ref([]);
const isLoading = ref(false);
const isJoining = ref(false);
const selectedThread = ref(null);
const isCreateOpen = ref(false);
const isMatchOpen = ref(false);
const isRatingOpen = ref(false);
const isHistoryOpen = ref(false);
const isApprovalOpen = ref(false);
const isBuddiesOpen = ref(false);
const isLeaderboardOpen = ref(false);

const editingThread = ref(null);
const notifications = ref([]);
const isNotificationsOpen = ref(false);
const unreadNotificationsCount = computed(() => notifications.value.filter(n => !n.is_read).length);

const isLoginOpen = ref(false);
const isUserMenuOpen = ref(false);
const isFabOpen = ref(false);

const getUserAvatar = (user) => {
    if (!user?.avatar) return '/images/profile/17.jpg';
    if (user.avatar.startsWith('http')) return user.avatar;
    let path = user.avatar;
    if (path.startsWith('/')) path = path.substring(1);
    if (path.startsWith('storage/')) return '/' + path;
    return `/storage/${path}`;
};

const getUserInitials = (user) => {
    if (!user?.name) return '';
    return user.name.split(' ').map(word => word[0]).join('').substring(0, 2).toUpperCase();
};

const filters = ref({
    radius: 5,
    type: '',
    distance_filter: '',
    pace_filter: '',
    start_time_filter: '',
    slot_available: false,
    beginner_friendly: false,
    women_friendly: false,
    host_gender: '',
    host_age_range: ''
});

// Computed properties
const hasActiveFilters = computed(() => {
    return filters.value.type !== '' || 
           filters.value.distance_filter !== '' || 
           filters.value.pace_filter !== '' || 
           filters.value.start_time_filter !== '' || 
           filters.value.slot_available || 
           filters.value.beginner_friendly || 
           filters.value.women_friendly ||
           filters.value.host_gender !== '' ||
           filters.value.host_age_range !== '';
});

// Methods
const handleLocationSelected = (location) => {
    userLocation.value = location;
    permissionDenied.value = false;
    localStorage.setItem('run-connect-user-location', JSON.stringify(location));
    showWelcomeScreen.value = false;
    fetchThreads();
};

const handlePermissionDenied = () => {
    permissionDenied.value = true;
};

const fetchThreads = async (background = false) => {
    if (!userLocation.value) return;

    if (!background) isLoading.value = true;
    try {
        const res = await axios.get('/api/run-connect/threads', {
            params: {
                latitude: userLocation.value.lat,
                longitude: userLocation.value.lng,
                radius: filters.value.radius,
                type: filters.value.type,
                distance_filter: filters.value.distance_filter,
                pace_filter: filters.value.pace_filter,
                start_time_filter: filters.value.start_time_filter,
                slot_available: filters.value.slot_available ? 'true' : 'false',
                beginner_friendly: filters.value.beginner_friendly ? 'true' : 'false',
                women_friendly: filters.value.women_friendly ? 'true' : 'false',
                host_gender: filters.value.host_gender,
                host_age_range: filters.value.host_age_range
            }
        });
        threads.value = res.data.data || [];
        nextTick(() => {
            activeCarouselIndex.value = 0;
            startCarouselAutoSlide();
        });
    } catch (err) {
        console.error('Error fetching threads:', err);
    } finally {
        isLoading.value = false;
    }
};

const handleMapMoved = (center) => {
    const loc = {
        ...userLocation.value,
        lat: center.lat,
        lng: center.lng,
        isApprox: true
    };
    userLocation.value = loc;
    localStorage.setItem('run-connect-user-location', JSON.stringify(loc));
    fetchThreads();
};

const handleSelectThread = (thread) => {
    selectedThread.value = thread;
};

// Toast notification system
const toast = ref({ show: false, message: '', type: 'success' });
let toastTimer = null;
const showToast = (message, type = 'success') => {
    toast.value = { show: true, message, type };
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => { toast.value.show = false; }, 4000);
};

// History & Buddies
const handleHistoryClick = () => {
    if (!props.auth?.user) {
        isLoginOpen.value = true;
        return;
    }
    isHistoryOpen.value = true;
};

const handleBuddiesClick = () => {
    if (!props.auth?.user) {
        isLoginOpen.value = true;
        return;
    }
    isBuddiesOpen.value = true;
};

const handleInviteBuddy = (buddy) => {
    showToast(`Undangan dikirim ke ${buddy.name}! (Simulasi)`, 'success');
};

const loadMidtransSnapJs = (snapJsUrl, clientKey) => {
    return new Promise((resolve, reject) => {
        if (window.snap) return resolve(window.snap);
        const existing = document.querySelector('script[data-rl-midtrans-snap="1"]');
        if (existing) {
            existing.addEventListener('load', () => resolve(window.snap));
            existing.addEventListener('error', reject);
            return;
        }
        const s = document.createElement('script');
        s.src = snapJsUrl;
        s.setAttribute('data-client-key', clientKey);
        s.setAttribute('data-rl-midtrans-snap', '1');
        s.onload = () => resolve(window.snap);
        s.onerror = () => reject(new Error('Gagal memuat Midtrans Snap.js'));
        document.head.appendChild(s);
    });
};

const syncThreadState = (threadId, updated) => {
    if (!updated) return;
    threads.value = threads.value.map(t => t.id === threadId ? { ...t, ...updated } : t);
    if (selectedThread.value && selectedThread.value.id === threadId) {
        selectedThread.value = { ...selectedThread.value, ...updated };
    }
};

const openRunConnectSnap = async (threadId) => {
    const snapRes = await axios.post(`/api/run-connect/threads/${threadId}/snap-payment`);
    const snapData = snapRes.data;

    if (!snapData.snap_token) {
        syncThreadState(threadId, snapData.thread);
        showToast(snapData.message || 'Pembayaran berhasil! Kamu resmi terdaftar.', 'success');
        return;
    }

    await loadMidtransSnapJs(snapData.snap_js_url, snapData.client_key);

    await new Promise((resolve) => {
        const verifyPayment = async () => {
            try {
                const vRes = await axios.post(snapData.verify_url);
                syncThreadState(threadId, vRes.data.thread);
                showToast(vRes.data.message || 'Pembayaran QRIS/GoPay berhasil! Kamu resmi terdaftar.', 'success');
            } catch (vErr) {
                showToast(vErr.response?.data?.message || 'Pembayaran masih menunggu konfirmasi.', 'error');
            } finally {
                resolve();
            }
        };

        window.snap.pay(snapData.snap_token, {
            onSuccess: verifyPayment,
            onPending: verifyPayment,
            onError: () => {
                showToast('Pembayaran QRIS / GoPay gagal atau dibatalkan.', 'error');
                resolve();
            },
            onClose: () => {
                resolve();
            }
        });
    });
};

const handleJoinThread = async (threadId) => {
    if (!props.auth.user) {
        isLoginOpen.value = true;
        return;
    }

    isJoining.value = true;
    try {
        const res = await axios.post(`/api/run-connect/threads/${threadId}/join`);
        syncThreadState(threadId, res.data.thread);
        showToast(res.data.message || 'Permintaan bergabung berhasil dikirim ke host!', 'success');
    } catch (err) {
        if (err.response?.status === 402 && err.response?.data?.requires_topup) {
            try {
                await openRunConnectSnap(threadId);
            } catch (snapErr) {
                showToast(snapErr.response?.data?.message || 'Gagal menyiapkan pembayaran Snap Midtrans.', 'error');
            }
        } else {
            showToast(err.response?.data?.message || 'Gagal bergabung dengan running thread.', 'error');
        }
    } finally {
        isJoining.value = false;
    }
};

const handleLeaveThread = async (threadId) => {
    isJoining.value = true;
    try {
        const res = await axios.post(`/api/run-connect/threads/${threadId}/leave`);
        
        // Update local state
        const updated = res.data.thread;
        threads.value = threads.value.map(t => t.id === threadId ? { ...t, ...updated } : t);
        if (selectedThread.value && selectedThread.value.id === threadId) {
            selectedThread.value = { ...selectedThread.value, ...updated };
        }
        showToast(res.data.message || 'Berhasil keluar.', 'success');
    } catch (err) {
        showToast(err.response?.data?.message || 'Gagal keluar dari running thread.', 'error');
    } finally {
        isJoining.value = false;
    }
};

const handleThreadCreated = (newThread) => {
    threads.value.unshift(newThread);
    selectedThread.value = newThread;
};

const resetFilters = () => {
    filters.value = {
        radius: 5,
        type: '',
        distance_filter: '',
        pace_filter: '',
        start_time_filter: '',
        slot_available: false,
        beginner_friendly: false,
        women_friendly: false
    };
    fetchThreads();
};

const handleEditThread = (thread) => {
    editingThread.value = thread;
    isCreateOpen.value = true;
};

const handleDeletedThread = (threadId) => {
    threads.value = threads.value.filter(t => t.id !== threadId);
    if (selectedThread.value && selectedThread.value.id === threadId) {
        selectedThread.value = null;
    }
};

const handleThreadUpdated = (updatedThread) => {
    threads.value = threads.value.map(t => t.id === updatedThread.id ? { ...t, ...updatedThread } : t);
    if (selectedThread.value && selectedThread.value.id === updatedThread.id) {
        selectedThread.value = { ...selectedThread.value, ...updatedThread };
    }
};

const handleBottomSheetUpdated = (updatedThread, message) => {
    handleThreadUpdated(updatedThread);
    if (message) {
        showToast(message, 'success');
    }
};

const fetchNotifications = async () => {
    try {
        const res = await axios.get('/api/notifications');
        const oldNotifications = [...notifications.value];
        notifications.value = res.data.notifications || [];
        
        // Trigger browser push notification for newly arrived unread notifications
        if (oldNotifications.length > 0) {
            let hasNew = false;
            notifications.value.forEach(notification => {
                if (!notification.is_read) {
                    const isNew = !oldNotifications.some(old => old.id === notification.id);
                    if (isNew) {
                        hasNew = true;
                        triggerBrowserPushNotification(notification.title, notification.message);
                    }
                }
            });
            if (hasNew) {
                playNotificationSound();
            }
        }
    } catch (err) {
        console.error('Error fetching notifications:', err);
    }
};

const playNotificationSound = () => {
    try {
        const AudioContextClass = window.AudioContext || window.webkitAudioContext;
        if (!AudioContextClass) return;
        const context = new AudioContextClass();
        
        const osc = context.createOscillator();
        const gain = context.createGain();
        
        osc.connect(gain);
        gain.connect(context.destination);
        
        osc.type = 'sine';
        osc.frequency.setValueAtTime(587.33, context.currentTime); // D5
        gain.gain.setValueAtTime(0.12, context.currentTime);
        
        osc.start();
        
        // Second note (A5)
        osc.frequency.setValueAtTime(880.00, context.currentTime + 0.1);
        
        // Fade out
        gain.gain.exponentialRampToValueAtTime(0.0001, context.currentTime + 0.45);
        osc.stop(context.currentTime + 0.45);
    } catch (e) {
        console.warn("Audio playback failed or was blocked by browser autoplay policy:", e);
    }
};

const triggerBrowserPushNotification = (title, body) => {
    if ('Notification' in window && Notification.permission === 'granted') {
        new Notification(title, {
            body: body
        });
    }
};

const requestNotificationPermission = () => {
    if ('Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission();
    }
};

const navigateFromNotification = async (notification) => {
    if (notification.reference_type === 'RunThread' && notification.reference_id) {
        await openThreadFromNotification(notification);
        return;
    }
    if (notification.url && !notification.url.endsWith('/notifications')) {
        window.location.href = notification.url;
    }
};

const markNotificationRead = async (notification) => {
    if (notification.is_read) {
        await navigateFromNotification(notification);
        return;
    }
    try {
        await axios.post(`/api/notifications/${notification.id}/read`);
        notification.is_read = true;
        await navigateFromNotification(notification);
    } catch (err) {
        console.error('Error marking notification read:', err);
        await navigateFromNotification(notification);
    }
};

const openThreadFromNotification = async (notification) => {
    isNotificationsOpen.value = false;
    try {
        // Always fetch fresh thread detail (includes pending participants for approval)
        const res = await axios.get(`/api/run-connect/threads/${notification.reference_id}`);
        const freshThread = res.data;
        
        // Update local threads list with fresh data
        const existingIdx = threads.value.findIndex(t => t.id === freshThread.id);
        if (existingIdx >= 0) {
            threads.value[existingIdx] = { ...threads.value[existingIdx], ...freshThread };
        }
        
        selectedThread.value = freshThread;
    } catch (err) {
        // Fallback to local data if API fails
        const thread = threads.value.find(t => t.id === notification.reference_id);
        if (thread) {
            selectedThread.value = thread;
        }
    }
};

const markAllNotificationsRead = async () => {
    try {
        await axios.post('/api/notifications/read-all');
        notifications.value = notifications.value.map(n => ({ ...n, is_read: true, read_at: new Date().toISOString() }));
    } catch (err) {
        console.error('Error marking all notifications read:', err);
    }
};

const toggleNotifications = async () => {
    const willOpen = !isNotificationsOpen.value;
    isNotificationsOpen.value = willOpen;
    if (willOpen && unreadNotificationsCount.value > 0) {
        await markAllNotificationsRead();
    }
};

const handleLoginSuccess = () => {
    router.reload({
        only: ['auth'],
        onSuccess: () => {
            fetchNotifications();
            fetchThreads();
            requestNotificationPermission();
            if (!notificationInterval) {
                notificationInterval = setInterval(fetchNotifications, 10000);
            }
        }
    });
};

const handleLogout = async () => {
    try {
        await axios.post('/logout', {}, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });
        
        if (notificationInterval) {
            clearInterval(notificationInterval);
            notificationInterval = null;
        }
        notifications.value = [];
        isUserMenuOpen.value = false;
        
        router.reload({
            only: ['auth'],
            onSuccess: () => {
                fetchThreads();
            }
        });
    } catch (err) {
        console.error('Logout failed:', err);
    }
};

let notificationInterval = null;

const backgroundImages = [
    'https://ruanglari.com/storage/blog/media/Eg6tJAZfqg7uRUqFufYDcPdFzd1uCJy1Uad4A2xg.webp',
    'https://ruanglari.com/storage/blog/media/TP2HIXV2ZatmqTKN0h5IDyc7Fr2ZUOi6sKBknEOh.webp',
    'https://ruanglari.com/storage/blog/media/0bE9f1y5RC55IIRdh7hOVUvVV9uBpl9E3afV9zTV.webp'
];
const currentBgIndex = ref(0);
let bgSliderInterval = null;

const handleOutsideClick = (e) => {
    const userMenu = document.getElementById('user-menu-container');
    if (userMenu && !userMenu.contains(e.target)) {
        isUserMenuOpen.value = false;
    }
    // Close notifications panel on click outside
    if (isNotificationsOpen.value) {
        const isNotifBtn = e.target.closest('.notifications-dropdown-btn');
        const isNotifPanel = e.target.closest('.notifications-dropdown-container');
        if (!isNotifBtn && !isNotifPanel) {
            isNotificationsOpen.value = false;
        }
    }
};

let threadsInterval = null;
const activeCarouselIndex = ref(0);
let carouselInterval = null;

const startCarouselAutoSlide = () => {
    stopCarouselAutoSlide();
    if (threads.value.length <= 1) return;

    carouselInterval = setInterval(() => {
        const container = document.getElementById('map-threads-slider');
        if (!container) return;

        activeCarouselIndex.value = (activeCarouselIndex.value + 1) % threads.value.length;
        const targetElement = container.children[activeCarouselIndex.value];
        if (targetElement) {
            container.scrollTo({
                left: targetElement.offsetLeft - container.offsetLeft,
                behavior: 'smooth'
            });
        }
    }, 5000);
};

const stopCarouselAutoSlide = () => {
    if (carouselInterval) {
        clearInterval(carouselInterval);
        carouselInterval = null;
    }
};

onMounted(() => {
    initTheme();
    requestNotificationPermission();

    // Check for deep link (share URL)
    const urlParams = new URLSearchParams(window.location.search);
    const threadParam = urlParams.get('thread');
    const threadId = threadParam ? threadParam.split('-')[0] : null;
    if (threadId) {
        axios.get(`/api/run-connect/threads/${threadId}`)
            .then(res => {
                const thread = res.data;
                if (!threads.value.find(t => t.id === thread.id)) {
                    threads.value.unshift(thread);
                }
                selectedThread.value = thread;
                // Update URL without reloading to clear param
                window.history.replaceState({}, document.title, window.location.pathname);
            })
            .catch(err => {
                console.error('Error fetching deep linked thread:', err);
                showToast('Thread tidak ditemukan atau sudah dihapus.', 'error');
            });
    }

    if (userLocation.value) {
        fetchThreads();
    }
    if (props.auth?.user) {
        fetchNotifications();
        notificationInterval = setInterval(fetchNotifications, 3000); // poll every 3s
    }
    window.addEventListener('click', handleOutsideClick);

    // Background slider interval (Ken Burns crossfade)
    bgSliderInterval = setInterval(() => {
        currentBgIndex.value = (currentBgIndex.value + 1) % backgroundImages.length;
    }, 6000);

    // Active discovery auto-refresh interval (for new joiners/threads)
    threadsInterval = setInterval(() => fetchThreads(true), 20000); // poll every 20s
});

onUnmounted(() => {
    if (notificationInterval) {
        clearInterval(notificationInterval);
    }
    if (bgSliderInterval) {
        clearInterval(bgSliderInterval);
    }
    if (threadsInterval) {
        clearInterval(threadsInterval);
    }
    if (carouselInterval) {
        clearInterval(carouselInterval);
    }
    window.removeEventListener('click', handleOutsideClick);
});
</script>

<template>
    <Head>
        <title>Run Connect - Temukan Buddy Lari Terdekat | Ruang Lari</title>
        <meta name="description" content="Cari teman lari (running buddy) terdekat, buat running thread, dan bergabung dengan komunitas pelari di sekitar Anda secara real-time melalui Run Connect Ruang Lari." />
        <meta name="keywords" content="teman lari, running buddy, komunitas lari, run connect, ruang lari, cari teman lari, peta pelari, jadwal lari" />
        <meta property="og:title" content="Ruang Lari - Temukan Buddy Lari Terdekat | Run Connect" />
        <meta property="og:description" content="Cari teman lari (running buddy) terdekat, buat running thread, dan bergabung dengan komunitas pelari di sekitar Anda secara real-time melalui Run Connect Ruang Lari." />
        <meta property="og:image" content="/images/ruanglari-512x512.png" />
        <meta property="og:type" content="website" />
    </Head>
    
    <div :class="theme" class="rl27-page min-h-screen transition-colors duration-200">
        <div class="min-h-screen bg-rl-bg text-rl-text flex flex-col">
            <!-- Unified Dark RuangLari 2027 Topbar -->
            <header id="pacerhub-nav" class="border-b sticky top-0 z-[100]" style="background-color: var(--rl-nav-bg, #101713); border-color: #25332a; color: #d2dcd5;">
                <div class="rl27-container h-16 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-5 min-w-0">
                        <a href="/" class="flex items-center gap-2 shrink-0">
                            <img :src="logoSrc" alt="RuangLari" class="h-7 w-auto">
                            <div class="text-base sm:text-lg flex items-center text-white font-black italic tracking-tighter">
                                RUANG<span class="pl-0.5" style="color: var(--rl27-hero-accent, #d5ff58);">LARI</span>
                            </div>
                        </a>

                        <nav class="hidden lg:flex items-center gap-5 text-xs font-semibold text-slate-300 border-l border-slate-700/80 pl-5">
                            <a href="/cari-teman-lari" class="text-white font-bold">Run Connect</a>
                            <a href="/komunitas" class="hover:text-white transition-colors">Komunitas</a>
                            <a href="/pacers" class="hover:text-white transition-colors">Pacer</a>
                            <a href="/jadwal-lari" class="hover:text-white transition-colors">Jadwal Lari</a>
                            <a href="/tools/buat-rute-lari" class="hover:text-white transition-colors">Buat Rute</a>
                        </nav>
                    </div>

                    <div class="flex items-center gap-2">
                        <!-- Desktop RunConnect Quick Links -->
                        <nav v-if="auth.user" class="hidden md:flex items-center gap-1 mr-1">
                            <button @click="handleHistoryClick" class="px-2.5 py-1.5 rounded-md text-xs font-semibold text-slate-300 hover:text-white hover:bg-slate-800/80 transition-colors cursor-pointer">
                                Sesi Saya
                            </button>
                            <button @click="isApprovalOpen = true" class="px-2.5 py-1.5 rounded-md text-xs font-semibold text-slate-300 hover:text-white hover:bg-slate-800/80 transition-colors cursor-pointer">
                                Approval
                            </button>
                        </nav>

                        <!-- Points Pill -->
                        <div v-if="auth.user" class="hidden xl:flex items-center gap-1.5 bg-slate-900 border border-slate-700/80 px-2.5 py-1 rounded text-slate-200 font-mono font-semibold text-[11px] tabular-nums">
                            <span>{{ auth.user.run_points }} pts</span>
                            <span v-if="auth.user.buddy_rating" class="pl-1.5 border-l border-slate-700">{{ Number(auth.user.buddy_rating).toFixed(1) }}/5</span>
                        </div>

                        <!-- Notifications Dropdown -->
                        <div v-if="auth.user" class="relative notifications-dropdown-container">
                            <button
                                @click="toggleNotifications"
                                class="w-9 h-9 rounded-md bg-slate-900 border border-slate-700/80 text-slate-300 hover:text-white transition-colors cursor-pointer relative flex items-center justify-center notifications-dropdown-btn"
                                title="Notifikasi"
                                aria-label="Notifikasi"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                                <span v-if="unreadNotificationsCount > 0" class="absolute top-1.5 right-1.5 w-2 h-2 bg-red-500 rounded-full"></span>
                            </button>

                            <!-- Notifications Panel -->
                            <div v-if="isNotificationsOpen" class="fixed top-16 inset-x-4 sm:absolute sm:top-auto sm:right-0 sm:left-auto sm:w-80 mt-2 bg-rl-surface border border-rl-border rounded-lg shadow-xl z-50 overflow-hidden text-rl-text">
                                <div class="px-4 py-2.5 border-b border-rl-border flex justify-between items-center bg-rl-surface-2">
                                    <span class="font-bold text-xs text-rl-text">Notifikasi</span>
                                    <button @click="markAllNotificationsRead" class="text-[11px] text-rl-accent hover:underline font-semibold cursor-pointer">Tandai dibaca</button>
                                </div>
                                <div class="max-h-64 overflow-y-auto scroll-thin">
                                    <div v-if="notifications.length === 0" class="px-4 py-8 text-center text-xs text-rl-muted">Belum ada notifikasi.</div>
                                    <div
                                        v-for="n in notifications"
                                        :key="n.id"
                                        @click="markNotificationRead(n)"
                                        class="px-4 py-3 border-b border-rl-border hover:bg-rl-surface-2 cursor-pointer flex flex-col gap-1 transition-colors"
                                        :class="!n.is_read ? 'bg-rl-surface-2/60' : ''"
                                    >
                                        <div class="flex justify-between items-start gap-2">
                                            <span class="font-semibold text-xs leading-snug" :class="!n.is_read ? 'text-rl-text' : 'text-rl-muted'">
                                                {{ n.title }}
                                            </span>
                                            <span class="text-[10px] font-mono text-rl-muted shrink-0">{{ new Date(n.created_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) }}</span>
                                        </div>
                                        <p class="text-[11px] leading-relaxed" :class="!n.is_read ? 'text-rl-secondary' : 'text-rl-muted'">
                                            {{ n.message }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Auth Actions -->
                        <div class="flex items-center gap-2">
                            <button
                                v-if="!auth.user"
                                @click="isLoginOpen = true"
                                class="px-4 py-2 text-xs font-bold uppercase tracking-wider rounded-md transition cursor-pointer"
                                style="background-color: var(--rl27-hero-accent, #d5ff58); color: var(--rl27-hero-accent-fg, #101713);"
                            >
                                Login
                            </button>

                            <!-- User Profile Dropdown -->
                            <div v-else class="relative" id="user-menu-container">
                                <button
                                    @click="isUserMenuOpen = !isUserMenuOpen"
                                    class="flex items-center gap-2 p-1 pr-2.5 rounded-md bg-slate-900 border border-slate-700/80 hover:border-slate-500 transition-colors cursor-pointer"
                                >
                                    <img
                                        class="w-7 h-7 rounded-full object-cover border border-slate-600"
                                        :src="getUserAvatar(auth.user)"
                                        :alt="auth.user.name"
                                    >
                                    <span class="hidden md:block text-xs font-semibold text-white">
                                        {{ getUserInitials(auth.user) }}
                                    </span>
                                    <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                    </svg>
                                </button>

                                <div
                                    v-if="isUserMenuOpen"
                                    class="absolute right-0 mt-2 w-52 bg-rl-surface border border-rl-border rounded-lg shadow-xl z-50 py-1.5 text-rl-text"
                                >
                                    <div class="px-4 py-2.5 border-b border-rl-border">
                                        <p class="text-xs font-bold text-rl-text truncate">{{ auth.user.name }}</p>
                                        <p class="text-[10px] text-rl-accent font-mono font-bold uppercase tracking-wider mt-0.5">{{ auth.user.role }}</p>
                                    </div>
                                    <div class="p-1.5 space-y-0.5">
                                        <a :href="`/${auth.user.role}/dashboard`" class="flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors">
                                            Dashboard
                                        </a>
                                        <a href="/dashboard/komunitas" class="flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors">
                                            Kelola Komunitas
                                        </a>
                                        <a href="/profile" class="flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors">
                                            Profil Saya
                                        </a>
                                        <button @click="handleHistoryClick(); isUserMenuOpen = false" class="md:hidden w-full flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors text-left">
                                            Sesi Saya
                                        </button>
                                        <button @click="isApprovalOpen = true; isUserMenuOpen = false" class="md:hidden w-full flex items-center gap-2.5 px-3 py-2 text-xs font-medium text-rl-secondary hover:bg-rl-surface-2 hover:text-rl-text rounded-md transition-colors text-left">
                                            Approval Peserta
                                        </button>
                                        <div class="h-px bg-rl-border my-1"></div>
                                        <button
                                            @click="handleLogout"
                                            class="w-full flex items-center gap-2.5 px-3 py-2 text-xs text-red-500 hover:bg-red-500/10 rounded-md transition-colors cursor-pointer text-left font-semibold"
                                        >
                                            Keluar
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </header>

            <!-- Welcome / Location Setup Phase (RuangLari 2027 Editorial Hero) -->
            <section v-if="showWelcomeScreen" class="rl-keep-dark relative flex-grow flex items-center py-12 md:py-16 overflow-hidden" style="background-color: var(--rl27-ink, #101713);">
                <div class="absolute inset-0 overflow-hidden z-0">
                    <div
                        v-for="(img, idx) in backgroundImages"
                        :key="img"
                        class="absolute inset-0 bg-cover bg-center transition-opacity duration-1000"
                        :class="currentBgIndex === idx ? 'opacity-30 z-10' : 'opacity-0 z-0'"
                        :style="{ backgroundImage: `url(${img})` }"
                    ></div>
                    <div class="absolute inset-0 z-20" style="background: linear-gradient(105deg, rgba(16, 23, 19, 0.96) 0%, rgba(16, 23, 19, 0.85) 55%, rgba(41, 77, 59, 0.58) 100%);"></div>
                </div>

                <div class="rl27-container relative z-30">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-center">
                        <div class="lg:col-span-7 space-y-5">
                            <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-[1.08]" style="font-family: var(--rl27-display);">
                                Temukan Teman Lari &amp; Jadwal Sesi Komunitas Terdekat.
                            </h1>
                            <p class="text-sm sm:text-base text-slate-200 max-w-xl leading-relaxed">
                                Run Connect mempertemukan pelari berdasarkan lokasi, jarak, dan target pace. Gabung sesi lari komunitas, cek titik kumpul di peta OpenStreetMap, dan koordinasi langsung dalam satu ruang.
                            </p>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 max-w-xl">
                                <div class="p-3.5 rounded-lg border border-slate-700/80" style="background-color: rgba(16, 23, 19, 0.82);">
                                    <div class="text-xs font-mono font-bold uppercase" style="color: var(--rl27-hero-accent, #d5ff58);">01 / Radar</div>
                                    <div class="text-xs font-semibold text-white mt-1">Peta Sesi Real-Time</div>
                                </div>
                                <div class="p-3.5 rounded-lg border border-slate-700/80" style="background-color: rgba(16, 23, 19, 0.82);">
                                    <div class="text-xs font-mono font-bold uppercase" style="color: var(--rl27-hero-accent, #d5ff58);">02 / Komunitas</div>
                                    <div class="text-xs font-semibold text-white mt-1">Jadwal Harian &amp; Mingguan</div>
                                </div>
                                <div class="p-3.5 rounded-lg border border-slate-700/80" style="background-color: rgba(16, 23, 19, 0.82);">
                                    <div class="text-xs font-mono font-bold uppercase" style="color: var(--rl27-hero-accent, #d5ff58);">03 / Rute GPX</div>
                                    <div class="text-xs font-semibold text-white mt-1">Preview Rute &amp; Chat</div>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-5 flex justify-center lg:justify-end">
                            <RunConnectWelcome
                                :theme="theme"
                                :auth="auth"
                                :cached-location="cachedLocation"
                                class="w-full max-w-md"
                                @location-selected="handleLocationSelected"
                                @permission-denied="handlePermissionDenied"
                                @open-login="isLoginOpen = true"
                            />
                        </div>
                    </div>
                </div>
            </section>

            <!-- Active Discovery Workspace -->
            <main v-else class="flex-grow w-full max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 pt-5 pb-14 flex flex-col">
                <!-- Workspace Header Strip -->
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 pb-5 mb-5 border-b border-rl-border">
                    <div>
                        <div class="rl27-eyebrow mb-1">Run Connect Live Radar</div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-rl-text tracking-tight" style="font-family: var(--rl27-display);">
                            Cari Teman Lari Terdekat
                        </h1>
                        <p class="text-xs sm:text-sm text-rl-muted mt-1 font-mono">
                            {{ userLocation?.name || 'Area Terdeteksi' }} &middot; Radius {{ filters.radius }} km &middot; {{ threads.length }} sesi aktif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            @click="auth.user ? (isCreateOpen = true) : (isLoginOpen = true)"
                            class="px-4 py-2 rounded-md bg-rl-accent text-rl-accent-fg text-xs font-bold hover:opacity-90 transition cursor-pointer"
                        >
                            + Buat Sesi Lari
                        </button>
                        <button
                            @click="auth.user ? (isMatchOpen = true) : (isLoginOpen = true)"
                            class="px-3.5 py-2 rounded-md bg-rl-surface border border-rl-border text-xs font-semibold text-rl-text hover:border-rl-accent transition cursor-pointer"
                        >
                            Match Buddy
                        </button>
                        <button
                            @click="isLeaderboardOpen = true"
                            class="px-3.5 py-2 rounded-md bg-rl-surface border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text hover:border-rl-accent transition cursor-pointer"
                        >
                            Leaderboard
                        </button>
                        <button
                            @click="handleBuddiesClick"
                            class="px-3.5 py-2 rounded-md bg-rl-surface border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text hover:border-rl-accent transition cursor-pointer"
                        >
                            Teman Lari
                        </button>
                        <a
                            href="/komunitas"
                            class="px-3.5 py-2 rounded-md bg-rl-surface border border-rl-border text-xs font-semibold text-rl-secondary hover:text-rl-text hover:border-rl-accent transition"
                        >
                            Direktori Komunitas
                        </a>
                    </div>
                </div>

                <!-- Search Filters -->
                <div class="mb-5">
                    <RunThreadFilters
                        v-model:filters="filters"
                        :theme="theme"
                        @change="fetchThreads"
                    />
                </div>

                <!-- Mobile View Mode Toggle -->
                <div class="flex items-center bg-rl-surface p-1 rounded-lg border border-rl-border mb-4 lg:hidden gap-1">
                    <button
                        @click="viewMode = 'map'"
                        :class="viewMode === 'map' ? 'bg-rl-accent text-rl-accent-fg font-bold shadow-sm' : 'text-rl-muted hover:text-rl-text'"
                        class="flex-1 py-2 text-xs font-semibold rounded-md transition cursor-pointer"
                    >
                        Peta Sesi
                    </button>
                    <button
                        @click="viewMode = 'list'"
                        :class="viewMode === 'list' ? 'bg-rl-accent text-rl-accent-fg font-bold shadow-sm' : 'text-rl-muted hover:text-rl-text'"
                        class="flex-1 py-2 text-xs font-semibold rounded-md transition cursor-pointer"
                    >
                        Daftar Sesi ({{ threads.length }})
                    </button>
                </div>

                <!-- Split-Screen Discovery Layout -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start flex-grow">
                    <!-- LEFT COLUMN: Thread List -->
                    <div
                        :class="viewMode === 'map' ? 'max-lg:hidden lg:flex' : 'flex'"
                        class="lg:col-span-4 xl:col-span-3 flex-col space-y-3 h-full"
                    >
                        <div class="flex items-center justify-between">
                            <h2 class="text-xs font-mono font-bold text-rl-muted uppercase tracking-widest">
                                Sesi Lari Terdekat
                            </h2>
                            <span class="text-xs font-mono text-rl-muted tabular-nums">{{ threads.length }} hasil</span>
                        </div>
                        <div class="flex-grow overflow-y-auto max-h-[72vh] pr-1 scroll-thin">
                            <RunThreadList
                                :threads="threads"
                                :user="auth.user"
                                :is-loading="isLoading"
                                :is-joining="isJoining"
                                :has-filters="hasActiveFilters"
                                :theme="theme"
                                @select-thread="handleSelectThread"
                                @join-thread="handleJoinThread"
                                @leave-thread="handleLeaveThread"
                                @reset-filters="resetFilters"
                                @create-click="isCreateOpen = true"
                            />
                        </div>
                    </div>

                    <!-- RIGHT COLUMN: OpenFreeMap Bright + Horizontal Strip -->
                    <div
                        :class="viewMode === 'list' ? 'max-lg:hidden lg:block' : 'block'"
                        class="lg:col-span-8 xl:col-span-9 lg:sticky lg:top-20 flex flex-col"
                    >
                        <RunConnectMap
                            :mapbox-token="mapboxToken"
                            :map-osm-style="mapOsmStyle"
                            :user-location="userLocation"
                            :threads="threads"
                            :theme="theme"
                            :selected-thread="selectedThread"
                            @select-thread="handleSelectThread"
                            @map-moved="handleMapMoved"
                            @location-selected="handleLocationSelected"
                        />

                        <!-- Horizontal Strip of Nearby Threads -->
                        <div v-if="threads.length > 0" class="mt-5 relative z-10 w-full">
                            <div class="flex items-center justify-between mb-2">
                                <h3 class="text-xs font-mono font-bold text-rl-muted uppercase tracking-wider">Rute &amp; Sesi di Peta</h3>
                                <a href="/tools/buat-rute-lari" class="text-xs font-semibold text-rl-accent hover:underline">Buat Rute GPX</a>
                            </div>
                            <div
                                @mouseenter="stopCarouselAutoSlide"
                                @mouseleave="startCarouselAutoSlide"
                                class="flex gap-3.5 overflow-x-auto scroll-smooth snap-x snap-mandatory py-1.5 scroll-thin"
                                id="map-threads-slider"
                            >
                                <div
                                    v-for="thread in threads"
                                    :key="thread.id"
                                    class="flex-shrink-0 w-[275px] sm:w-[300px] snap-start"
                                >
                                    <div
                                        @click="handleSelectThread(thread)"
                                        class="bg-rl-surface border rounded-lg p-4 transition-colors cursor-pointer flex flex-col justify-between h-36"
                                        :class="selectedThread && selectedThread.id === thread.id ? 'border-rl-accent' : 'border-rl-border hover:border-rl-border-strong'"
                                    >
                                        <div>
                                            <div class="flex justify-between items-center gap-2">
                                                <span class="px-2 py-0.5 rounded bg-rl-surface-2 border border-rl-border text-[10px] font-mono font-bold uppercase text-rl-text">
                                                    {{ thread.type }}
                                                </span>
                                                <span class="text-[11px] text-rl-muted font-mono tabular-nums">
                                                    {{ thread.start_date.substring(5,10) }} &middot; {{ thread.start_time.substring(0,5) }}
                                                </span>
                                            </div>
                                            <h4 class="text-sm font-bold text-rl-text truncate mt-2">{{ thread.title }}</h4>
                                            <p class="text-xs text-rl-muted truncate mt-0.5">{{ thread.start_location_name }}</p>
                                        </div>

                                        <div class="flex justify-between items-center pt-2.5 border-t border-rl-border">
                                            <div class="flex items-center gap-2 min-w-0">
                                                <img :src="getUserAvatar(thread.creator)" class="w-5 h-5 rounded-full object-cover border border-rl-border" :alt="thread.creator?.name || 'Host'" />
                                                <span class="text-[11px] font-semibold text-rl-secondary truncate max-w-[125px]">
                                                    {{ thread.community ? thread.community.name : thread.creator?.name }}
                                                </span>
                                            </div>
                                            <span class="text-[11px] font-mono font-bold text-rl-text tabular-nums shrink-0">
                                                {{ thread.participants?.length || 1 }}/{{ thread.quota }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Clean Sponsor Slot -->
                        <div class="mt-5">
                            <a
                                href="https://api.whatsapp.com/send/?phone=6287866950667&text=hai+saya+tertarik+untuk+memasang+iklan+di+cari-teman-lari&type=phone_number&app_absent=0"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="flex items-center justify-between gap-4 px-4 py-3 rounded-lg bg-rl-surface border border-rl-border hover:border-rl-accent transition-colors"
                            >
                                <div class="min-w-0">
                                    <div class="text-[10px] font-mono uppercase tracking-wider text-rl-muted">Mitra &amp; Sponsor Run Connect</div>
                                    <div class="text-xs sm:text-sm font-bold text-rl-text truncate mt-0.5">Ingin tampilkan brand atau komunitasmu di halaman Run Connect?</div>
                                </div>
                                <span class="text-xs font-bold text-rl-accent shrink-0">Hubungi Kami &rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>
            </main>

            <!-- Selected Thread Bottom Sheet Details -->
            <RunThreadBottomSheet
                :thread="selectedThread"
                :user="auth.user"
                :is-joining="isJoining"
                :theme="theme"
                :mapbox-token="mapboxToken"
                :map-osm-style="mapOsmStyle"
                @close="selectedThread = null"
                @join="handleJoinThread"
                @leave="handleLeaveThread"
                @open-rating="isRatingOpen = true"
                @report-success="fetchThreads"
                @edit="handleEditThread"
                @deleted="handleDeletedThread"
                @updated="handleBottomSheetUpdated"
            />

            <!-- Multi-step Creation Modal -->
            <CreateRunThreadModal
                :is-open="isCreateOpen"
                :user-location="userLocation"
                :theme="theme"
                :mapbox-token="mapboxToken"
                :map-osm-style="mapOsmStyle"
                :edit-thread="editingThread"
                @close="isCreateOpen = false; editingThread = null"
                @created="handleThreadCreated"
                @updated="handleThreadUpdated"
            />

            <!-- Random Match Modal -->
            <RandomMatchModal
                v-if="isMatchOpen && userLocation"
                :is-open="isMatchOpen"
                :user-location="userLocation"
                :theme="theme"
                @close="isMatchOpen = false"
                @select-thread="handleSelectThread"
            />

            <!-- Rating Modal -->
            <RunThreadRatingModal
                v-if="isRatingOpen && selectedThread"
                :thread="selectedThread"
                :user="auth.user"
                @close="isRatingOpen = false"
                @rated="fetchThreads"
            />

            <!-- Mobile Floating Quick Action Menu (Calm, solid, no idle bounce) -->
            <div
                v-if="userLocation && !showWelcomeScreen"
                class="fixed bottom-5 right-5 z-40 flex flex-col items-end gap-2.5 select-none lg:hidden"
            >
                <transition
                    enter-active-class="transition duration-150 ease-out"
                    enter-from-class="translate-y-2 opacity-0"
                    enter-to-class="translate-y-0 opacity-100"
                    leave-active-class="transition duration-100 ease-in"
                    leave-from-class="translate-y-0 opacity-100"
                    leave-to-class="translate-y-2 opacity-0"
                >
                    <div v-if="isFabOpen" class="flex flex-col items-end gap-2 mb-1">
                        <a
                            href="/tools/buat-rute-lari"
                            class="px-4 py-2 bg-rl-surface border border-rl-border text-rl-text text-xs font-bold rounded-md shadow-lg"
                        >
                            Buat Rute GPX
                        </a>
                        <button
                            @click="auth.user ? (isMatchOpen = true) : (isLoginOpen = true); isFabOpen = false"
                            class="px-4 py-2 bg-rl-surface border border-rl-border text-rl-text text-xs font-bold rounded-md shadow-lg cursor-pointer"
                        >
                            Match Buddy
                        </button>
                        <button
                            @click="auth.user ? (isCreateOpen = true) : (isLoginOpen = true); isFabOpen = false"
                            class="px-4 py-2 bg-rl-accent text-rl-accent-fg text-xs font-bold rounded-md shadow-lg cursor-pointer"
                        >
                            + Buat Sesi Lari
                        </button>
                    </div>
                </transition>

                <button
                    @click="isFabOpen = !isFabOpen"
                    class="w-12 h-12 bg-rl-accent text-rl-accent-fg rounded-lg flex items-center justify-center shadow-lg transition-transform duration-150 cursor-pointer"
                    :class="{ 'rotate-45': isFabOpen }"
                    title="Menu Aksi Lari"
                    aria-label="Menu Aksi Lari"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4" />
                    </svg>
                </button>
            </div>

            <!-- Login Modal -->
            <LoginModal
                :is-open="isLoginOpen"
                :theme="theme"
                :recaptcha-site-key="recaptchaSiteKey"
                @close="isLoginOpen = false"
                @success="handleLoginSuccess"
            />

            <HistoryModal
                :is-open="isHistoryOpen"
                :user="auth.user"
                @close="isHistoryOpen = false"
                @edit="handleEditThread"
                @select="handleSelectThread"
            />

            <RunningBuddiesModal
                :is-open="isBuddiesOpen"
                @close="isBuddiesOpen = false"
                @invite="handleInviteBuddy"
            />

            <LeaderboardModal
                :is-open="isLeaderboardOpen"
                @close="isLeaderboardOpen = false"
            />

            <ApprovalModal
                :is-open="isApprovalOpen"
                @close="isApprovalOpen = false"
                @updated="handleThreadUpdated"
            />
        </div>

        <!-- Solid Opaque Toast Notification -->
        <transition
            enter-active-class="transition-all duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-3"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition-all duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-3"
        >
            <div
                v-if="toast.show"
                class="fixed top-20 left-1/2 -translate-x-1/2 z-[200] px-4 py-3 rounded-md shadow-xl text-xs font-bold flex items-center gap-2 max-w-sm border"
                :class="toast.type === 'success'
                    ? 'bg-rl-surface text-rl-text border-rl-accent'
                    : 'bg-red-600 text-white border-red-500'"
            >
                <span>{{ toast.message }}</span>
                <button @click="toast.show = false" class="ml-2 opacity-75 hover:opacity-100 cursor-pointer" aria-label="Tutup">
                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </transition>
    </div>
</template>

<style scoped>
.scroll-thin::-webkit-scrollbar {
    width: 5px;
    height: 5px;
}
.scroll-thin::-webkit-scrollbar-track {
    background: transparent;
}
.scroll-thin::-webkit-scrollbar-thumb {
    background: var(--rl-border-strong, #334155);
    border-radius: 3px;
}
</style>
