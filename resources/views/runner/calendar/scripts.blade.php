@push('scripts')
@include('layouts.components.advanced-builder-utils')
<script src="{{ asset('vendor/chart-js/chart.bundle.min.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
<script>
const { createApp, ref, reactive, onMounted, computed, watch, nextTick } = Vue;
(function(){
    const root = document.getElementById('runner-calendar-app');
    if (!root) { console.error('Runner calendar root not found'); return; }
})();
const runnerCalendarApp = createApp({
    setup() {
        // Define static assets/urls first (avoid TDZ/ReferenceError in helpers called early)
        const assetStorage = @json(asset('storage'));
        const assetProfile = @json(asset('images/profile/profile.png'));
        const runnerUrl = @json(url('/runner'));
        const chatUrl = @json(url('/chat'));

        const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';

        console.log('[RunnerCalendar] Setup Init', { runnerUrl, chatUrl, hasCsrf: !!csrf });

        let calendar = null;

        const filter = ref('unfinished');
        const plans = ref([]);
        const isExporting = ref(false);
        const exportType = ref(null);
        const exportProgressText = ref('');
        const pageSize = 10;
        const visibleCount = ref(pageSize);
        const notification = ref(null);
        const showHeaderActions = ref(false);
        const showMobileAddSheet = ref(false);
        const activeDock = ref('today');
        const dashboardCalendar = !!document.getElementById('tab-content-calendar');
        const activeMobileTab = ref('calendar');

        const showNotification = (message, type = 'success') => {
            notification.value = { message, type };
            setTimeout(() => {
                notification.value = null;
            }, 5000);
        };

        const displayedPlans = computed(() => plans.value.slice(0, visibleCount.value));
        const canLoadMore = computed(() => visibleCount.value < plans.value.length);
        const loadMorePlans = () => {
            visibleCount.value = Math.min(visibleCount.value + pageSize, plans.value.length);
        };

        const truncatePlanDesc = (desc, maxLength = 42) => {
            if (!desc) return '';
            const firstLine = String(desc).split('\n')[0].trim();
            if (firstLine.length <= maxLength) return firstLine;
            return firstLine.substring(0, maxLength).trim() + '...';
        };

        const openMobileAddSheet = () => {
            showHeaderActions.value = false;
            showMobileAddSheet.value = true;
        };

        const scrollToSection = (key) => {
            try {
                activeMobileTab.value = 'calendar';
                nextTick(() => {
                    if (key === 'calendar') {
                        const el = document.getElementById('runner-calendar-section');
                        el?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        activeDock.value = 'calendar';
                        return;
                    }
                    const el = document.getElementById('runner-plans-section');
                    el?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    activeDock.value = 'today';
                });
            } catch (e) {
            }
        };
        const weeklyVolume = ref([]);
        const maxVolume = computed(() => {
            if (weeklyVolume.value.length === 0) return 0;
            return Math.max(...weeklyVolume.value.map(w => Math.max(w.planned, w.actual))) * 1.1; // Add 10% headroom
        });
        const plansLoading = ref(false);
        const programBag = ref(@json($programBag));
        const cancelledPrograms = ref(@json($cancelledPrograms ?? []));
        const bagTab = ref('available');
        const profileTab = ref('training');
        const trainingProfile = ref(@json($trainingProfile ?? []));
        const enrollments = ref(@json($enrollments ?? []));

        const hasUnpaidGenerator = computed(() => {
            return enrollments.value.some(en => 
                en.program?.is_self_generated && en.payment_status !== 'paid'
            );
        });

        const unpaidEnrollmentId = computed(() => {
            const en = enrollments.value.find(en => 
                en.program?.is_self_generated && en.payment_status !== 'paid'
            );
            return en ? en.id : null;
        });

        const firstLockedWeek = computed(() => {
            const en = enrollments.value.find(en => 
                en.program?.is_self_generated && en.payment_status !== 'paid'
            );
            if (!en || !en.program) return 2;
            const totalWeeks = en.program.duration_weeks || 12;
            return Math.floor(totalWeeks / 2) + 1;
        });

        const showDetailModal = ref(false);
        const syncLoading = ref(false);
        const isSyncingStrava = ref(false);
        const detail = reactive({});
        const donationLoading = ref(false);
        const donationAmount = ref(25000);

        // Promo Code State
        const promoCode = ref('');
        const promoApplied = ref(false);
        const promoError = ref('');
        const checkingPromo = ref(false);
        const isUnlockBannerDismissed = ref(false);

        // ---------- ADAPTIVE RUN INTELLIGENCE & EVALUATION CHECK-IN ----------
        const showAdaptivePopup = ref(false);
        const adaptiveHasBeenShown = ref(typeof window !== 'undefined' && sessionStorage.getItem('adaptive_popup_shown') === 'true');
        const adaptiveLoading = ref(false);
        const adaptiveApplying = ref(false);
        const checkinForm = reactive({
            completion: 'all',       // 'all', 'partial', 'none'
            feeling: 'good',         // 'strong', 'good', 'tired'
            volume_goal: 'maintain', // 'increase', 'maintain', 'decrease'
            shift_action: 'none',    // 'none', 'shift_tomorrow'
            notes: '',
            show_technical: false    // accordion toggle for raw diagnostic cards
        });

        const selectFeeling = (val) => {
            checkinForm.feeling = val;
            if (val === 'tired') {
                checkinForm.volume_goal = 'decrease';
            } else if (val === 'strong') {
                checkinForm.volume_goal = 'increase';
            } else if (val === 'good' && checkinForm.volume_goal === 'decrease') {
                checkinForm.volume_goal = 'maintain';
            }
        };
        const adaptiveStatus = reactive({
            // empty defaults — filled by fetchTrainingStatus()
            has_active_program: false,
            insufficient: false,
            message: '',
            training_phase: { key: null, label: null, accent: 'slate', focus: null, progress_pct: 0, week_current: 1, week_total: 0 },
            readiness_3tier: { level: 'maintain', badge: 'amber', title: 'Tunggu Data', volume_recommendation: null, weekly_target_km: null, delta_pct: null },
            intensity_decision: { add_quality: false, title: null, description: null, quality_example: null },
            recovery_alert: { is_alert: false, breached_params: [], training_streak: 0, rpe_avg_5d: null, title: null, recommendation: null },
            why_section: { lines: [] },
            can_adapt_program: false,
            active_enrollment_id: null,
            active_vdot: null,
            _raw: null
        });

        const fetchTrainingStatus = async () => {
            adaptiveLoading.value = true;
            try {
                const trainingStatusUrl = {{ \Illuminate\Support\Facades\Route::has('calendar.training-status') ? Js::from(route('calendar.training-status')) : 'null' }}
                                 ?? {{ \Illuminate\Support\Facades\Route::has('runner.calendar.training-status') ? Js::from(route('runner.calendar.training-status')) : 'null' }}
                                 ?? '/runner/calendar/training-status';
                const res = await fetch(trainingStatusUrl, {
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json'
                    }
                });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                // merge into reactive (preserve defaults untuk key undefined edge case)
                Object.entries(data || {}).forEach(([k, v]) => {
                    adaptiveStatus[k] = v;
                });
                adaptiveStatus._raw = data;

                // Opsi 3: Auto-popup dimatikan agar pelari pasif tidak terganggu saat membuka kalender.
                // Modal dibuka secara sadar oleh pelari via tombol "Evaluasi Latihan" di header kalender.
                return data;
            } catch (e) {
                console.error('[AdaptiveRunIntelligence] fetch failed', e);
                adaptiveStatus.insufficient = true;
                adaptiveStatus.message = 'Gagal memuat status latihan: ' + (e.message || String(e));
            } finally {
                adaptiveLoading.value = false;
            }
        };

        const openAdaptivePopup = async (refetch = false) => {
            if (refetch || !adaptiveStatus._raw) await fetchTrainingStatus();

            checkinForm.shift_action = 'none';

            // Set default pilihan kuesioner cerdas berdasarkan diagnosis sistem jika relevan
            if (adaptiveStatus.recovery_alert?.is_alert) {
                checkinForm.feeling = 'tired';
                checkinForm.volume_goal = 'decrease';
            } else if (adaptiveStatus.readiness_3tier?.level === 'ready') {
                checkinForm.feeling = 'strong';
                checkinForm.volume_goal = 'increase';
            } else {
                checkinForm.feeling = 'good';
                checkinForm.volume_goal = 'maintain';
            }

            showAdaptivePopup.value = true;
            adaptiveHasBeenShown.value = true;
            try { sessionStorage.setItem('adaptive_popup_shown', 'true'); } catch (_) {}
        };

        const closeAdaptivePopup = () => {
            showAdaptivePopup.value = false;
            adaptiveHasBeenShown.value = true;
            try { sessionStorage.setItem('adaptive_popup_shown', 'true'); } catch (_) {}
        };

        const applyAdaptiveProgram = async () => {
            if (adaptiveApplying.value) return;
            const enrollmentId = adaptiveStatus.active_enrollment_id ?? adaptiveStatus.enrollment_id;
            if (!enrollmentId) {
                showNotification('Belum ada program aktif. Silakan daftar program terlebih dahulu.', 'error');
                return;
            }
            adaptiveApplying.value = true;
            try {
                const applyAdaptUrl = {{ \Illuminate\Support\Facades\Route::has('calendar.apply-program-adaptation') ? Js::from(route('calendar.apply-program-adaptation')) : 'null' }}
                                   ?? {{ \Illuminate\Support\Facades\Route::has('runner.calendar.apply-program-adaptation') ? Js::from(route('runner.calendar.apply-program-adaptation')) : 'null' }}
                                   ?? '/runner/calendar/apply-program-adaptation';
                const vdotCandidate = adaptiveStatus.new_vdot ?? adaptiveStatus.active_vdot ?? adaptiveStatus.current_vdot;
                let vdotValue = Number(vdotCandidate);
                if (!Number.isFinite(vdotValue) || vdotValue < 10 || vdotValue > 85) {
                    vdotValue = 40;
                }
                const payload = {
                    enrollment_id: enrollmentId,
                    new_vdot: String(vdotValue),
                    adapt_volume: checkinForm.volume_goal !== 'maintain',
                    volume_goal: checkinForm.volume_goal,
                    completion: checkinForm.completion,
                    feeling: checkinForm.feeling,
                    shift_action: checkinForm.shift_action,
                    notes: checkinForm.notes || ''
                };
                const res = await fetch(applyAdaptUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                const text = await res.text();
                let data = {};
                try { data = text ? JSON.parse(text) : {}; } catch (e) { /* ignore parse error */ }
                if (data.success || res.ok) {
                    showNotification(data.message || 'Jadwal latihan berhasil disesuaikan dengan kondisi Anda!', 'success');
                    closeAdaptivePopup();
                    // Refetch kalender secara realtime tanpa perlu reload halaman
                    try {
                        if (calendar) {
                            calendar.refetchEvents();
                        }
                        if (window.calendar && window.calendar.refetchEvents) {
                            window.calendar.refetchEvents();
                        }
                    } catch (err) {
                        console.error('[AdaptiveRunIntelligence] refetchEvents failed:', err);
                    }
                    try {
                        await Promise.all([
                            loadPlans(),
                            loadWeeklyVolume(),
                            fetchTrainingStatus()
                        ]);
                    } catch (_) { /* ignore */ }
                } else {
                    let msg = data.message || 'Gagal menerapkan adaptasi';
                    if (data.errors && Array.isArray(Object.values(data.errors))) {
                        msg += ' — ' + Object.values(data.errors).flat().join(', ');
                    } else if (res.status >= 400) {
                        msg += ' (HTTP ' + res.status + ')';
                    }
                    showNotification(msg, 'error');
                }
            } catch (e) {
                console.error('[AdaptiveRunIntelligence] apply failed', e);
                showNotification('Gagal menerapkan adaptasi: ' + (e.message || String(e)), 'error');
            } finally {
                adaptiveApplying.value = false;
            }
        };
        // ---------- END ADAPTIVE RUN INTELLIGENCE & EVALUATION CHECK-IN ----------

        const applyPromo = async () => {
            if (!promoCode.value) return;
            checkingPromo.value = true;
            promoError.value = '';
            try {
                const res = await fetch(`{{ route('api.programs.verify-promo') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ code: promoCode.value })
                });
                const data = await res.json();
                if (data.success) {
                    promoApplied.value = true;
                    showNotification('Kode valid! Program akan di-unlock gratis.');
                } else {
                    promoError.value = data.message || 'Kode promo tidak valid';
                    showNotification(promoError.value, 'error');
                }
            } catch (e) {
                promoError.value = 'Gagal verifikasi kode promo';
                showNotification(promoError.value, 'error');
            } finally {
                checkingPromo.value = false;
            }
        };

        const handleUnlockAction = async () => {
            const enrollmentId = detail.session?.is_locked ? detail.enrollment_id : unpaidEnrollmentId.value;
            if (!enrollmentId) return;

            if (promoApplied.value) {
                await unlockWithPromo(enrollmentId);
            } else {
                await payDonation(enrollmentId, donationAmount.value);
            }
        };

        const unlockWithPromo = async (enrollmentId) => {
            donationLoading.value = true;
            try {
                const res = await fetch(`{{ route('api.programs.unlock-promo') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ enrollment_id: enrollmentId, code: promoCode.value })
                });
                const data = await res.json();
                if (data.success) {
                    showNotification('Program berhasil di-unlock!');
                    setTimeout(() => window.location.reload(), 1500);
                } else {
                    showNotification(data.message || 'Gagal unlock program', 'error');
                }
            } catch (e) {
                showNotification('Terjadi kesalahan sistem', 'error');
            } finally {
                donationLoading.value = false;
            }
        };

        const payDonation = async (enrollmentId, amount = 25000) => {
            if (!enrollmentId) return;
            donationLoading.value = true;
            try {
                const res = await fetch(`{{ route('api.programs.pay') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ enrollment_id: enrollmentId, amount: amount })
                });
                const data = await res.json();
                if (data.success && data.snap_token) {
                    window.snap.pay(data.snap_token, {
                        onSuccess: (result) => {
                            alert('Donasi berhasil! Program akan segera di-unlock.');
                            window.location.reload();
                        },
                        onPending: (result) => {
                            alert('Menunggu pembayaran.');
                        },
                        onError: (result) => {
                            alert('Terjadi kesalahan pembayaran.');
                        }
                    });
                } else {
                    alert(data.message || 'Gagal membuat transaksi.');
                }
            } catch (e) {
                alert('Terjadi kesalahan sistem.');
            } finally {
                donationLoading.value = false;
            }
        };
        
        const resetDetail = () => {
            // Basic Info
            detailTitle.value = '';
            detail.date = null;
            detail.date_formatted = null;
            detail.type = 'run';
            detail.distance = null;
            detail.duration = null;
            detail.difficulty = null;
            detail.program_difficulty = null;
            detail.description = null;
            detail.status = 'pending';
            detail.source = null;
            detail.workout_id = null;
            detail.enrollment_id = null;
            detail.session_day = null;
            detail.workout_structure = null;
            detail.strength = null;

            // Tracking / Results
            detail.target_pace = null;
            detail.recommended_pace = null;
            detail.coach_feedback = null;
            detail.coach_rating = null;
            detail.strava_link = null;
            detail.notes = null;
            detail.actual_pace = null;
            detail.actual_duration = null;
            detail.actual_distance = null;

            // Strava Data
            detail.strava_metrics = null;
            detail.strava_splits = [];
            detail.strava_laps = [];
            detail.strava_streams = null;
            detail.strava_zone_analysis = null;
            detail.strava_zone_effect = null;
            detail.strava_zone_suggestion = null;

            // AI / Expert
            detail.analysis = null;
            detail.suggestion = null;
            detail.ai_analysis = null;
            detail.strava_activity_id = null;
            detail.session = null;
            
            stravaDetailsLoading.value = false;
            stravaDetailsError.value = '';
            aiAnalysisLoading.value = false;
            aiAnalysisError.value = '';
            stravaLinkInput.value = '';
            notesInput.value = '';
            rpeInput.value = '';
            feelingInput.value = '';
            showFinishForm.value = false;
        };
        const detailTitle = ref('');
        const stravaLinkInput = ref('');
        const notesInput = ref('');
        const rpeInput = ref('');
        const feelingInput = ref('');
        const showFinishForm = ref(false);
        const stravaDetailsLoading = ref(false);
        const stravaDetailsError = ref('');
        const stravaStreamsLoading = ref(false);
        const stravaStreamsError = ref('');
        const aiAnalysisLoading = ref(false);
        const aiAnalysisError = ref('');
        let stravaChart = null;
        const displayPace = computed(() => {
            const t = String(detail.type || '').toLowerCase();
            if (['rest', 'rest_day', 'strength', 'yoga'].includes(t)) {
                return null;
            }
            return detail.actual_pace || detail.target_pace || detail.recommended_pace || null;
        });
        const primaryMetricValue = computed(() => {
            try {
                if (detail.distance) {
                    const num = parseFloat(detail.distance);
                    return isNaN(num) ? detail.distance : num.toFixed(2);
                }
                if (detail.duration) return detail.duration;
            } catch(e){}
            return '--';
        });
        const primaryMetricUnit = computed(() => detail.distance ? 'km' : (detail.duration ? '' : ''));
        const statusDotClass = (s) => (s==='completed' || s==='imported') ? 'bg-green-400' : (s==='started' ? 'bg-yellow-400' : 'bg-red-400');
        const showFormModal = ref(false);
        const form = reactive({ 
            workout_id:'', 
            workout_date:'', 
            type:'run', 
            difficulty:'moderate', 
            distance:'', 
            duration:'', 
            description:'',
            workout_structure: [] // Array of steps
        });
        
        // Weekly Target State & Auto Sync
        const showWeeklyTargetModal = ref(false);
        const weeklyTargetLoading = ref(false);
        const weeklyPlannedKm = ref(@json($weeklyPlannedKm ?? 0));
        const weeklyCompletedKm = ref(@json($weeklyCompletedKm ?? 0));

        const isWeeklyTargetAuto = computed(() => {
            return trainingProfile.value.is_auto_target !== false && !!trainingProfile.value.has_active_program;
        });

        const autoTargetKm = computed(() => {
            const val = trainingProfile.value.auto_weekly_km_target !== undefined 
                ? trainingProfile.value.auto_weekly_km_target 
                : (weeklyPlannedKm.value || 0);
            return Number(val || 0).toFixed(1);
        });

        const currentTargetDisplay = computed(() => {
            if (isWeeklyTargetAuto.value) {
                return autoTargetKm.value;
            }
            if (trainingProfile.value.weekly_km_target) {
                return Number(trainingProfile.value.weekly_km_target).toFixed(1);
            }
            return autoTargetKm.value || '-';
        });

        const weeklyTargetForm = reactive({
            mode: isWeeklyTargetAuto.value ? 'auto' : 'manual',
            weekly_km_target: trainingProfile.value.manual_weekly_km_target || trainingProfile.value.weekly_km_target || ''
        });

        const openWeeklyTargetModal = () => {
            weeklyTargetForm.mode = isWeeklyTargetAuto.value ? 'auto' : 'manual';
            weeklyTargetForm.weekly_km_target = trainingProfile.value.manual_weekly_km_target || (isWeeklyTargetAuto.value ? '' : trainingProfile.value.weekly_km_target);
            showWeeklyTargetModal.value = true;
        };

        // Current Week Telemetry Summary (Bound to Top Progress Bar)
        const currentWeekSummary = reactive({
            weekNumber: null,
            dateRange: '',
            plannedKm: Number(weeklyPlannedKm.value || 0),
            completedKm: Number(weeklyCompletedKm.value || 0),
            remainingKm: Math.max(0, Number(weeklyPlannedKm.value || 0) - Number(weeklyCompletedKm.value || 0)),
            sessionCount: 0,
            percent: (weeklyPlannedKm.value > 0) ? Math.min(100, Math.round(((weeklyCompletedKm.value || 0) / weeklyPlannedKm.value) * 100)) : 0
        });

        const formatIsoDate = (d) => {
            const year = d.getFullYear();
            const month = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        };

        const getWeekRange = (dateObj) => {
            const d = new Date(dateObj);
            const day = d.getDay();
            const diffToMon = (day === 0 ? -6 : 1) - day;
            const monday = new Date(d);
            monday.setDate(d.getDate() + diffToMon);
            monday.setHours(0, 0, 0, 0);

            const sunday = new Date(monday);
            sunday.setDate(monday.getDate() + 6);
            sunday.setHours(23, 59, 59, 999);

            return { monday, sunday };
        };

        const calculateAndRenderWeeklyMileage = (events) => {
            if (!events || !events.length) return;

            const now = new Date();
            const { monday: curMonday, sunday: curSunday } = getWeekRange(now);
            const curSunStr = formatIsoDate(curSunday);

            const weekBuckets = {};

            events.forEach(ev => {
                const dateStr = (ev.startStr || (ev.start ? formatIsoDate(new Date(ev.start)) : '')).slice(0, 10);
                if (!dateStr) return;

                const evDate = new Date(dateStr + 'T00:00:00');
                if (isNaN(evDate.getTime())) return;

                const { monday, sunday } = getWeekRange(evDate);
                const sunKey = formatIsoDate(sunday);

                if (!weekBuckets[sunKey]) {
                    weekBuckets[sunKey] = {
                        monday,
                        sunday,
                        plannedKm: 0,
                        completedKm: 0,
                        sessionCount: 0,
                        weekNumber: null
                    };
                }

                const props = ev.extendedProps || {};
                const isRest = String(ev.title || '').toLowerCase().includes('rest') || 
                               (props.session && String(props.session.type || '').toLowerCase().includes('rest'));

                let dist = 0;
                if (props.session && props.session.distance) dist = parseFloat(props.session.distance) || 0;
                else if (props.workout && props.workout.distance) dist = parseFloat(props.workout.distance) || 0;
                else if (props.distance_km) dist = parseFloat(props.distance_km) || 0;
                else if (props.distance) dist = parseFloat(props.distance) || 0;

                if (!weekBuckets[sunKey].weekNumber && props.session && props.session.week) {
                    weekBuckets[sunKey].weekNumber = props.session.week;
                }

                const isPlannedSession = props.type === 'program_session' || props.type === 'custom_workout';
                if (isPlannedSession && !isRest) {
                    weekBuckets[sunKey].plannedKm += dist;
                    if (dist > 0 || (props.session && props.session.duration)) {
                        weekBuckets[sunKey].sessionCount++;
                    }
                }

                const isCompleted = props.type === 'strava_activity' || 
                                    props.type === 'user_activity' || 
                                    (props.workout && props.workout.status === 'completed') ||
                                    (props.session && props.session.status === 'completed');

                if (isCompleted) {
                    weekBuckets[sunKey].completedKm += dist;
                }
            });

            // Update Current Week Telemetry
            const curBucket = weekBuckets[curSunStr] || {
                plannedKm: weeklyPlannedKm.value || 0,
                completedKm: weeklyCompletedKm.value || 0,
                sessionCount: 0,
                weekNumber: null
            };

            const planned = curBucket.plannedKm || weeklyPlannedKm.value || 0;
            const completed = curBucket.completedKm || weeklyCompletedKm.value || 0;
            const remaining = Math.max(0, planned - completed);
            const pct = planned > 0 ? Math.min(100, Math.round((completed / planned) * 100)) : (completed > 0 ? 100 : 0);

            const monthsShort = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
            const curMonDay = curMonday.getDate();
            const curSunDay = curSunday.getDate();
            const curMonMonth = monthsShort[curMonday.getMonth()];
            const curSunMonth = monthsShort[curSunday.getMonth()];
            const rangeStr = curMonMonth === curSunMonth 
                ? `${curMonDay} - ${curSunDay} ${curMonMonth}` 
                : `${curMonDay} ${curMonMonth} - ${curSunDay} ${curSunMonth}`;

            currentWeekSummary.weekNumber = curBucket.weekNumber ? `W${curBucket.weekNumber}` : 'W';
            currentWeekSummary.dateRange = rangeStr;
            currentWeekSummary.plannedKm = planned;
            currentWeekSummary.completedKm = completed;
            currentWeekSummary.remainingKm = remaining;
            currentWeekSummary.sessionCount = curBucket.sessionCount;
            currentWeekSummary.percent = pct;

            // Render Sunday badges in FullCalendar Month Grid
            nextTick(() => {
                const calEl = document.getElementById('calendar');
                if (!calEl) return;

                Object.keys(weekBuckets).forEach(sunDate => {
                    const bucket = weekBuckets[sunDate];
                    if (bucket.plannedKm <= 0 && bucket.completedKm <= 0) return;

                    const cell = calEl.querySelector(`.fc-daygrid-day[data-date="${sunDate}"]`);
                    if (!cell) return;

                    const top = cell.querySelector('.fc-daygrid-day-top');
                    if (!top) return;

                    let badge = top.querySelector('.rl-weekly-mileage-badge');
                    if (!badge) {
                        badge = document.createElement('div');
                        badge.className = 'rl-weekly-mileage-badge';
                        top.prepend(badge);
                    }

                    const isAllDone = bucket.plannedKm > 0 && bucket.completedKm >= bucket.plannedKm;
                    const badgeLabel = bucket.plannedKm > 0
                        ? `${bucket.completedKm.toFixed(1)}/${bucket.plannedKm.toFixed(1)} km`
                        : `${bucket.completedKm.toFixed(1)} km`;

                    badge.innerHTML = `
                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[9px] font-mono font-bold border transition ${
                            isAllDone 
                                ? 'bg-rl-accent text-rl-accent-fg border-transparent shadow-sm' 
                                : 'bg-rl-surface-2 text-rl-text border-rl-border shadow-sm'
                        }" title="Realisasi (Strava/Selesai): ${bucket.completedKm.toFixed(1)} km | Target Program: ${bucket.plannedKm.toFixed(1)} km (${bucket.sessionCount} sesi)">
                            <span class="text-[8px] opacity-80">${isAllDone ? '✓' : 'Σ'}</span>
                            <span>${badgeLabel}</span>
                        </span>
                    `;
                });

                // Recompute weekly Strava intensity breakdown when calendar has current-week Strava events
                const curStravaEvents = events.filter(ev => {
                    const props = ev.extendedProps || {};
                    if (props.type !== 'strava_activity') return false;
                    const actType = String(props.activity_type || '').toLowerCase();
                    if (!['run', 'virtualrun', 'trailrun', 'treadmill'].includes(actType)) return false;
                    const dateStr = (ev.startStr || (ev.start ? formatIsoDate(new Date(ev.start)) : '')).slice(0, 10);
                    if (!dateStr) return false;
                    const evDate = new Date(dateStr + 'T00:00:00');
                    const { sunday } = getWeekRange(evDate);
                    return formatIsoDate(sunday) === curSunStr;
                });

                if (curStravaEvents.length > 0 && trainingProfile.value) {
                    const p = trainingProfile.value.paces || {};
                    const ePace = Number(p.E || 6.0);
                    const mPace = Number(p.M || (ePace * 0.85));
                    const lt1Pace = Number(p.LT1 || ((ePace + mPace) / 2));
                    const tPace = Number(p.T || p.LT2 || 5.0);
                    const iPace = Number(p.I || (tPace * 0.92));
                    let easyKm = 0, moderateKm = 0, tempoKm = 0, speedKm = 0;

                    curStravaEvents.forEach(ev => {
                        const props = ev.extendedProps || {};
                        const distKm = parseFloat(props.distance_km || 0);
                        const movingMin = (parseFloat(props.moving_time_s || 0)) / 60;
                        if (distKm <= 0) return;
                        const pace = movingMin / distKm;
                        if (pace > 0 && pace <= (iPace + 0.12)) speedKm += distKm;
                        else if (pace > 0 && pace <= (tPace + 0.10)) tempoKm += distKm;
                        else if (pace > 0 && pace < lt1Pace) moderateKm += distKm;
                        else easyKm += distKm;
                    });

                    const totalKm = easyKm + moderateKm + tempoKm + speedKm;
                    if (totalKm > 0) {
                        const easyPct = Math.round((easyKm / totalKm) * 100);
                        const moderatePct = Math.round((moderateKm / totalKm) * 100);
                        const tempoPct = Math.round((tempoKm / totalKm) * 100);
                        const speedPct = Math.max(0, 100 - easyPct - moderatePct - tempoPct);
                        trainingProfile.value.weekly_strava_zones = {
                            runs_count: curStravaEvents.length,
                            total_km: Number(totalKm.toFixed(1)),
                            easy_km: Number(easyKm.toFixed(1)),
                            moderate_km: Number(moderateKm.toFixed(1)),
                            tempo_km: Number(tempoKm.toFixed(1)),
                            speed_km: Number(speedKm.toFixed(1)),
                            easy_pct: easyPct,
                            moderate_pct: moderatePct,
                            tempo_pct: tempoPct,
                            speed_pct: speedPct
                        };
                    }
                }
            });
        };

        // Race Form State
        const showRaceModal = ref(false);
        const raceForm = reactive({
            name: '',
            date: '',
            distance: '',
            distLabel: '',
            goal_time: '',
            notes: ''
        });


        
        // Workout Builder Helper Methods
        const addStep = (type) => {
            form.workout_structure.push({
                type: type, // warmup, run, interval, recovery, rest, cool_down
                duration_type: 'distance', // distance, time
                value: '',
                unit: 'km', // km, min, m, sec
                notes: ''
            });
        };

        const removeStep = (index) => {
            form.workout_structure.splice(index, 1);
        };

        const moveStep = (index, direction) => {
            if (direction === -1 && index > 0) {
                const temp = form.workout_structure[index];
                form.workout_structure[index] = form.workout_structure[index - 1];
                form.workout_structure[index - 1] = temp;
            } else if (direction === 1 && index < form.workout_structure.length - 1) {
                const temp = form.workout_structure[index];
                form.workout_structure[index] = form.workout_structure[index + 1];
                form.workout_structure[index + 1] = temp;
            }
        };

        const calculateTotalDistance = () => {
            // Auto-calculate total distance from structure if possible
            let total = 0;
            form.workout_structure.forEach(step => {
                if (step.duration_type === 'distance' && step.value) {
                    let val = parseFloat(step.value);
                    if (step.unit === 'm') val /= 1000;
                    total += val;
                }
            });
            if (total > 0) form.distance = total.toFixed(2);
        };

        // RuangLari Events Integration
        const ruangLariEvents = ref([]);
        const loadingEvents = ref(false);
        const eventSearchQuery = ref('');
        const showEventDropdown = ref(false);
        const showStravaGraphModal = ref(false);
        let stravaFullscreenChart = null;
        
        const filteredEvents = computed(() => {
            if (!eventSearchQuery.value) return ruangLariEvents.value;
            const query = eventSearchQuery.value.toLowerCase();
            return ruangLariEvents.value.filter(e => 
                (e.name || '').toLowerCase().includes(query) || 
                (e.location_name || '').toLowerCase().includes(query)
            );
        });

        const fetchRuangLariEvents = async () => {
            if (ruangLariEvents.value.length > 0) return;
            loadingEvents.value = true;
            try {
                // Use proxy to avoid CORS
                const res = await fetch('{{ route("calendar.events.proxy") }}');
                const data = await res.json();
                ruangLariEvents.value = Array.isArray(data) ? data : [];
            } catch (e) {
                console.error('Failed to fetch events', e);
            } finally {
                loadingEvents.value = false;
            }
        };

        const selectRuangLariEvent = (event) => {
            eventSearchQuery.value = event.name;
            showEventDropdown.value = false;
            onSelectRuangLariEvent(event);
        };

        const onSelectRuangLariEvent = (event) => {
            if (!event) return;
            // API Format: {"id":...,"name":"...","start_at":"yyyy-mm-dd hh:mm:ss",...}
            raceForm.name = event.name;
            
            // Construct link from slug if available
            const link = event.slug ? `/event-lari/${event.slug}` : '';
            raceForm.notes = link ? `Official Event: ${event.name}\nLink: ${link}` : `Official Event: ${event.name}`;
            
            // Parse date
            let dateStr = event.start_at;
            if (dateStr) {
                // If it's already YYYY-MM-DD (start_at usually is datetime string)
                if (dateStr.includes('-')) {
                     raceForm.date = dateStr.split(' ')[0];
                } 
            }
            
            // Guess distance
            const title = (event.name || '').toLowerCase();
            if (title.includes('marathon') && !title.includes('half')) {
                setRaceDist(42.2, 'FM');
            } else if (title.includes('half') || title.includes('hm') || title.includes('21k')) {
                setRaceDist(21.1, 'HM');
            } else if (title.includes('10k')) {
                setRaceDist(10, '10K');
            } else if (title.includes('5k')) {
                setRaceDist(5, '5K');
            }
        };

        watch(showRaceModal, (val) => {
            if (val) fetchRuangLariEvents();
        });

        watch(showStravaGraphModal, (val) => {
            if (val && detail.strava_streams) {
                setTimeout(() => {
                    if (stravaFullscreenChart) stravaFullscreenChart.destroy();
                    stravaFullscreenChart = renderChartToCanvas(detail.strava_streams, 'stravaMetricsChartFullscreen');
                }, 100);
            } else {
                if (stravaFullscreenChart) {
                    stravaFullscreenChart.destroy();
                    stravaFullscreenChart = null;
                }
            }
        });

        const showPbModal = ref(false);
        const openPbModal = async () => {
            showDetailModal.value = false;
            showStravaAnalysisModal.value = false;
            showVdotModal.value = false;
            showFormModal.value = false;
            showRaceModal.value = false;
            showPbModal.value = false;
            
            await nextTick();
            
            showPbModal.value = true;
        };
        const pbLoading = ref(false);
        const pbForm = reactive({
            pb_5k: trainingProfile.value.pb?.['5k'] || '',
            pb_10k: trainingProfile.value.pb?.['10k'] || '',
            pb_hm: trainingProfile.value.pb?.hm || '',
            pb_fm: trainingProfile.value.pb?.fm || '',
            pb_balke: trainingProfile.value.pb?.balke || '',
        });

        // VDOT Form State
        const showVdotModal = ref(false);
        const vdotLoading = ref(false);
        const vdotForm = reactive({
            age: 25,
            gender: 'male',
            race_distance: '5k',
            race_time: '00:25:00',
            race_date: new Date().toISOString().slice(0,10),
            weekly_mileage: 20,
            peak_mileage: 30,
            training_frequency: 3,
            goal_distance: '10k',
            goal_race_date: new Date(Date.now() + 120 * 24 * 60 * 60 * 1000).toISOString().slice(0,10), // ~4 months from now
            goal_time: '',
            runner_level: 'intermediate',
            long_run_day: 'sunday',
            is_tropical: false,
            use_ai: true
        });

        // Performance Improvement Insight Modal State
        const showInsightModal = ref(false);
        const insightData = ref(null);
        const insightType = ref('generate'); // 'generate' | 'pb'

        // Legacy Generate VDOT Program modal dinonaktifkan.
        // User sekarang diarahkan langsung ke Generator Program V2 (/buat-program-lari)
        // supaya UI & logic 100% sama dengan wizard public, tidak terpisah & buggy.
        const openVdotModal = () => {
            console.log('[RunnerCalendar] Redirect ke Generator Program V2 /buat-program-lari');
            window.location.href = '/buat-program-lari';
        };

        watch(activeMobileTab, (newTab) => {
            if (newTab === 'calendar' || (dashboardCalendar && newTab === 'profile')) {
                nextTick(() => {
                    if (calendar) {
                        calendar.updateSize();
                    }
                });
            }
        });

        // ... existing methods ...

        const syncStrava = async () => {
            if (isSyncingStrava.value) return;
            isSyncingStrava.value = true;
            try {
                const res = await fetch('{{ route("runner.strava.sync") }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.success) {
                    alert('Strava activities synced successfully!');
                    // Refresh calendar, plans and volume
                    await loadPlans();
                    if (calendar) calendar.refetchEvents();
                    loadWeeklyVolume();
                } else {
                    const msg = (data.message || 'Failed to sync Strava activities') + '\nHubungkan akun Strava sekarang?';
                    if (confirm(msg)) {
                        window.location.href = '{{ route("runner.strava.connect") }}';
                    } else {
                        alert(data.message || 'Failed to sync Strava activities');
                    }
                }
            } catch (e) {
                console.error(e);
                const msg = 'Gagal sync Strava.\nHubungkan akun Strava sekarang?';
                if (confirm(msg)) {
                    window.location.href = '{{ route("runner.strava.connect") }}';
                } else {
                    alert('An error occurred while syncing Strava');
                }
            } finally {
                isSyncingStrava.value = false;
            }
        };

        const syncTraining = async () => {
            syncLoading.value = true;
            try {
                // Refresh plans and calendar events
                await loadPlans();
                if (calendar) calendar.refetchEvents();
                // Optionally refresh profile if needed, but usually profile drives the sync
                alert('Training paces synced with current profile!');
            } catch (e) {
                alert('Failed to sync training.');
            } finally {
                syncLoading.value = false;
            }
        };

        const resetPlan = async (enrollmentId) => {
            if(!confirm('Are you sure you want to reset this plan? Progress will be lost and it will be moved back to your Program Bag.')) return;
            
            try {
                const res = await fetch(`{{ route('runner.calendar.reset-plan') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
                    body: JSON.stringify({ enrollment_id: enrollmentId })
                });
                const data = await res.json();
                if (data.success) {
                    // Refresh page to sync everything properly
                    window.location.reload();
                } else {
                    alert(data.message || 'Failed to reset plan');
                }
            } catch (e) {
                alert('An error occurred');
            }
        };

        const applyProgram = async (enrollmentId) => {
            try {
                const target = programBag.value.find(e => Number(e.id) === Number(enrollmentId)) ||
                               enrollments.value.find(e => Number(e.id) === Number(enrollmentId));
                showDetailModal.value = false;
                showVdotModal.value = false;
                showFormModal.value = false;
                showRaceModal.value = false;
                showRescheduleModal.value = false;
                showConfirmReplace.value = false;
                activeConflictTitle.value = '';
                showApplyModal.value = false;
                await nextTick();
                applyTarget.value = target || { id: enrollmentId, program: { title: 'Program Latihan' } };
                const d = new Date();
                const yyyy = d.getFullYear();
                const mm = String(d.getMonth()+1).padStart(2,'0');
                const dd = String(d.getDate()).padStart(2,'0');
                applyForm.start_date = `${yyyy}-${mm}-${dd}`;
                showApplyModal.value = true;
            } catch (e) {
                console.error(e);
                alert('Terjadi kesalahan saat membuka program');
            }
        };

        const restoreProgram = async (enrollmentId) => {
            if(!confirm('Restore this program to your Available Bag?')) return;
            
            try {
                const res = await fetch(`{{ route('runner.calendar.restore-program') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
                    body: JSON.stringify({ enrollment_id: enrollmentId })
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.message || 'Failed to restore program');
                }
            } catch (e) {
                alert('An error occurred');
            }
        };

        // Reschedule Logic
        const showRescheduleModal = ref(false);
        const rescheduleLoading = ref(false);
        const rescheduleTarget = ref(null);
        const rescheduleTab = ref('standard'); // 'standard' or 'adaptive'
        const rescheduleForm = reactive({
            new_start_date: ''
        });

        const adaptiveRescheduleForm = reactive({
            reason: 'busy',
            days_missed: 5,
            start_date: new Date().toISOString().slice(0, 10),
            injury_severity: 'minor',
            body_part: 'knee',
            notes: ''
        });

        const adaptivePreview = ref(null);
        const previewLoading = ref(false);

        const openRescheduleModal = (enrollment) => {
            rescheduleTarget.value = enrollment;
            rescheduleForm.new_start_date = enrollment.start_date ? enrollment.start_date.slice(0,10) : new Date().toISOString().slice(0,10);
            adaptiveRescheduleForm.start_date = new Date().toISOString().slice(0, 10);
            adaptivePreview.value = null;
            showRescheduleModal.value = true;
        };

        const submitReschedule = async () => {
            if (!rescheduleForm.new_start_date) {
                alert('Please select a new start date');
                return;
            }
            
            rescheduleLoading.value = true;
            try {
                const res = await fetch(`{{ route('runner.calendar.reschedule-program') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
                    body: JSON.stringify({ 
                        enrollment_id: rescheduleTarget.value.id,
                        new_start_date: rescheduleForm.new_start_date
                    })
                });
                const data = await res.json();
                if (data.success) {
                    alert('Program rescheduled successfully!');
                    window.location.reload();
                } else {
                    alert(data.message || 'Failed to reschedule program');
                }
            } catch (e) {
                alert('An error occurred');
            } finally {
                rescheduleLoading.value = false;
            }
        };

        const getAdaptivePreview = async () => {
            previewLoading.value = true;
            adaptivePreview.value = null;
            try {
                const res = await fetch(`{{ route('runner.calendar.adaptive-reschedule.preview') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
                    body: JSON.stringify({
                        enrollment_id: rescheduleTarget.value.id,
                        reason: adaptiveRescheduleForm.reason,
                        days_missed: adaptiveRescheduleForm.days_missed,
                        start_date: adaptiveRescheduleForm.start_date,
                        injury_severity: adaptiveRescheduleForm.reason === 'injury' ? adaptiveRescheduleForm.injury_severity : null,
                        body_part: adaptiveRescheduleForm.reason === 'injury' ? adaptiveRescheduleForm.body_part : null,
                        notes: adaptiveRescheduleForm.notes
                    })
                });
                const data = await res.json();
                if (data.success) {
                    adaptivePreview.value = data.preview;
                } else {
                    alert(data.message || 'Gagal memuat preview reschedule');
                }
            } catch (e) {
                alert('Terjadi kesalahan saat menghubungi server.');
            } finally {
                previewLoading.value = false;
            }
        };

        const submitAdaptiveReschedule = async () => {
            rescheduleLoading.value = true;
            try {
                const res = await fetch(`{{ route('runner.calendar.adaptive-reschedule.apply') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
                    body: JSON.stringify({
                        enrollment_id: rescheduleTarget.value.id,
                        reason: adaptiveRescheduleForm.reason,
                        days_missed: adaptiveRescheduleForm.days_missed,
                        start_date: adaptiveRescheduleForm.start_date,
                        injury_severity: adaptiveRescheduleForm.reason === 'injury' ? adaptiveRescheduleForm.injury_severity : null,
                        body_part: adaptiveRescheduleForm.reason === 'injury' ? adaptiveRescheduleForm.body_part : null,
                        notes: adaptiveRescheduleForm.notes
                    })
                });
                const data = await res.json();
                if (data.success) {
                    alert('Program berhasil dijadwalkan ulang secara adaptif!');
                    window.location.reload();
                } else {
                    alert(data.message || 'Gagal menerapkan reschedule');
                }
            } catch (e) {
                alert('Terjadi kesalahan saat memproses reschedule.');
            } finally {
                rescheduleLoading.value = false;
            }
        };



        // GUIDED WORKOUT STATE
        const showGuidedPlayer = ref(false);
        const guidedExercises = ref([]);
        const currentExerciseIndex = ref(0);
        const currentExercise = computed(() => guidedExercises.value[currentExerciseIndex.value]);
        const isPlaying = ref(false);
        const timerSeconds = ref(0);
        let timerInterval = null;

        const countExercises = (d) => {
            if (d.strength?.plan && Array.isArray(d.strength.plan)) return d.strength.plan.length;
            const parsed = parseStrengthExercises(d);
            return parsed.length;
        };

        const parseStrengthExercises = (d) => {
            // 1. Try structured plan
            if (d.strength?.plan && Array.isArray(d.strength.plan)) {
                return d.strength.plan.map(ex => ({
                    name: ex.name || 'Exercise',
                    sets: ex.sets || '3',
                    reps: ex.reps || '10',
                    notes: ex.notes || ''
                }));
            }
            
            // 2. Try parsing description text
            if (d.description) {
                const lines = d.description.split('\n').map(l => l.trim()).filter(l => l.length > 0);
                const exercises = [];
                
                lines.forEach(line => {
                    // Skip header, focus, injury advice and structural lines
                    if (/^(Warm Up|Cool Down|Main Set|Focus|TUJUAN|Catatan|\[Catatan|Intensity|Reason)/i.test(line)) {
                        return;
                    }

                    // Look for bullet lines or lines indicating exercise sets
                    if (line.startsWith('-') || line.startsWith('•') || /\d+\s*(?:sets?|set|x)/i.test(line)) {
                        let cleanName = line.replace(/^[-•*]\s*/, '').trim();
                        let notes = line;

                        // Check if sets/reps format exists after colon or parentheses
                        const colonMatch = cleanName.match(/^(.*?):\s*(\d+\s*sets?.*)$/i);
                        if (colonMatch) {
                            cleanName = colonMatch[1].trim();
                            notes = colonMatch[2].trim();
                        }

                        const setsMatch = line.match(/(\d+)\s*(?:sets?|set|x)/i);
                        const repsMatch = line.match(/(?:x|of)\s*(\d+(?:-\d+)?(?:\s*(?:detik|s|reps?|m|meter))?)/i);

                        exercises.push({
                            name: cleanName,
                            sets: setsMatch ? setsMatch[1] : '3',
                            reps: repsMatch ? repsMatch[1] : '10',
                            notes: notes
                        });
                    }
                });
                
                if (exercises.length > 0) return exercises;
            }

            // 3. Fallback
            return [
                { name: 'Warm Up', sets: '1', reps: '5 min', notes: 'General mobility' },
                { name: 'Main Circuit', sets: '3', reps: '12', notes: 'Check description for details' },
                { name: 'Cool Down', sets: '1', reps: '5 min', notes: 'Stretching' }
            ];
        };

        const getExerciseIcon = (name) => {
            const n = String(name || '').toLowerCase();
            if (n.includes('squat')) return '<i class="fa-solid fa-dumbbell"></i>';
            if (n.includes('deadlift') || n.includes('rdl')) return '<i class="fa-solid fa-weight-hanging"></i>';
            if (n.includes('push')) return '<i class="fa-solid fa-hand-fist"></i>';
            if (n.includes('plank') || n.includes('core') || n.includes('deadbug') || n.includes('hollow')) return '<i class="fa-solid fa-cubes"></i>';
            if (n.includes('lunge') || n.includes('calf') || n.includes('step')) return '<i class="fa-solid fa-shoe-prints"></i>';
            if (n.includes('hop') || n.includes('jump') || n.includes('skip') || n.includes('bound') || n.includes('plyo')) return '<i class="fa-solid fa-bolt"></i>';
            if (n.includes('iso') || n.includes('wall sit') || n.includes('hold') || n.includes('bridge')) return '<i class="fa-solid fa-anchor"></i>';
            if (n.includes('run') || n.includes('warm')) return '<i class="fa-solid fa-person-running"></i>';
            if (n.includes('yoga') || n.includes('stretch')) return '<i class="fa-solid fa-child-reaching"></i>';
            return '<i class="fa-solid fa-bolt"></i>';
        };

        const formatTimer = (s) => {
            const sec = Math.max(0, parseInt(s || 0, 10));
            const m = Math.floor(sec / 60);
            const ss = sec % 60;
            return `${m}:${String(ss).padStart(2, '0')}`;
        };

        const startGuidedWorkout = async (d) => {
            if (!showGuidedPlayer.value && (d.status !== 'started')) {
                const ok = await updateSessionStatus(d, 'started');
                if (!ok) return;
                d.status = 'started';
            }

            guidedExercises.value = parseStrengthExercises(d);
            currentExerciseIndex.value = 0;
            showGuidedPlayer.value = true;
            isPlaying.value = false;
            timerSeconds.value = 0;
        };

        const exitGuidedWorkout = () => {
            resetTimer();
            showGuidedPlayer.value = false;
        };

        const stopGuidedWorkout = async () => {
            const ok = await updateSessionStatus(detail, 'pending');
            if (!ok) return;
            resetTimer();
            showGuidedPlayer.value = false;
        };

        const finishGuidedWorkout = async () => {
            const ok = await updateSessionStatus(detail, 'completed');
            if (!ok) return;
            resetTimer();
            showGuidedPlayer.value = false;
        };

        const togglePlay = () => {
            isPlaying.value = !isPlaying.value;
            if (isPlaying.value) {
                timerInterval = setInterval(() => {
                    timerSeconds.value++;
                }, 1000);
            } else {
                clearInterval(timerInterval);
            }
        };

        const nextExercise = () => {
            if (currentExerciseIndex.value < guidedExercises.value.length - 1) {
                currentExerciseIndex.value++;
                resetTimer();
            }
        };

        const prevExercise = () => {
            if (currentExerciseIndex.value > 0) {
                currentExerciseIndex.value--;
                resetTimer();
            }
        };

        const resetTimer = () => {
            isPlaying.value = false;
            clearInterval(timerInterval);
            timerSeconds.value = 0;
        };

        // Apply Program Logic (Modal)
        const showApplyModal = ref(false);
        const showConfirmReplace = ref(false);
        const activeConflictTitle = ref('');
        const currentActiveProgram = computed(() => {
            return (enrollments.value && enrollments.value.length > 0) ? enrollments.value[0] : null;
        });
        const applyLoading = ref(false);
        const applyTarget = ref(null);
        const applyForm = reactive({
            start_date: ''
        });

        const closeApplyModal = () => {
            showApplyModal.value = false;
            showConfirmReplace.value = false;
            activeConflictTitle.value = '';
            try {
                const url = new URL(window.location);
                if (url.searchParams.has('apply_enrollment') || url.searchParams.has('activate_program')) {
                    url.searchParams.delete('apply_enrollment');
                    url.searchParams.delete('activate_program');
                    window.history.replaceState({}, '', url);
                }
            } catch (e) {}
        };

        const handleApplySubmit = () => {
            if (!applyTarget.value || !applyTarget.value.id) {
                alert('Program tidak valid');
                return;
            }
            if (!applyForm.start_date) {
                alert('Silakan tentukan tanggal mulai program');
                return;
            }
            if (currentActiveProgram.value) {
                showConfirmReplace.value = true;
                return;
            }
            submitApply();
        };

        const submitApply = async (overrideAction = null) => {
            if (!applyTarget.value || !applyTarget.value.id) {
                alert('Program tidak valid');
                return;
            }
            if (!applyForm.start_date) {
                alert('Silakan tentukan tanggal mulai program');
                return;
            }
            applyLoading.value = true;
            try {
                const payload = {
                    enrollment_id: applyTarget.value.id,
                    start_date: applyForm.start_date
                };
                if (overrideAction) {
                    payload.action = overrideAction;
                } else if (currentActiveProgram.value) {
                    payload.action = 'replace';
                }

                const res = await fetch(`{{ route('runner.calendar.apply-program') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();

                if (data.has_active_program && !payload.action) {
                    activeConflictTitle.value = data.active_program_title || 'Program Aktif';
                    showConfirmReplace.value = true;
                    return;
                }

                if (data.success) {
                    showApplyModal.value = false;
                    showConfirmReplace.value = false;

                    try {
                        const url = new URL(window.location);
                        if (url.searchParams.has('apply_enrollment') || url.searchParams.has('activate_program')) {
                            url.searchParams.delete('apply_enrollment');
                            url.searchParams.delete('activate_program');
                            window.history.replaceState({}, '', url);
                        }
                    } catch (e) {}

                    const appliedId = applyTarget.value.id;
                    const appliedIdx = programBag.value.findIndex(e => e.id === appliedId);
                    let activatedItem = null;
                    if (appliedIdx !== -1) {
                        activatedItem = programBag.value.splice(appliedIdx, 1)[0];
                        activatedItem.status = 'active';
                        activatedItem.start_date = applyForm.start_date;
                    } else if (applyTarget.value) {
                        activatedItem = { ...applyTarget.value, status: 'active', start_date: applyForm.start_date };
                    }

                    // If replacing active program, move previous active program back to programBag!
                    if (payload.action === 'replace' && enrollments.value && enrollments.value.length > 0) {
                        const oldActive = { ...enrollments.value[0], status: 'purchased', start_date: null, end_date: null };
                        programBag.value.unshift(oldActive);
                    }

                    if (activatedItem) {
                        enrollments.value = [activatedItem];
                    }

                    if (calendar) calendar.refetchEvents();
                    if (typeof loadPlans === 'function') await loadPlans();
                    if (typeof loadWeeklyVolume === 'function') await loadWeeklyVolume();

                    const successMsg = (payload.action === 'replace')
                        ? 'Program aktif berhasil diganti! Program sebelumnya telah dipindahkan ke Program Bag.'
                        : 'Program berhasil diaktifkan di kalender!';

                    if (typeof notification !== 'undefined') {
                        notification.value = { type: 'success', message: successMsg };
                    }
                } else {
                    alert(data.message || 'Gagal mengaktifkan program');
                }
            } catch (e) {
                console.error(e);
                alert('Terjadi kesalahan saat memproses program');
            } finally {
                applyLoading.value = false;
            }
        };

        const previewExercise = (ex) => {
            // In future: Show modal preview. For now, we rely on the list view.
            console.log('Preview', ex);
        };

        const updatePb = async () => {
            pbLoading.value = true;
            try {
                const res = await fetch(`{{ route('runner.calendar.update-pb') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
                    body: JSON.stringify(pbForm)
                });
                const data = await res.json();
                if (data.success) {
                    trainingProfile.value.vdot = data.vdot;
                    trainingProfile.value.paces = data.paces;
                    if(data.equivalent_race_times) {
                        trainingProfile.value.equivalent_race_times = data.equivalent_race_times;
                    }
                    showPbModal.value = false;

                    // Immediately refetch calendar and plans to display updated paces
                    if (calendar) calendar.refetchEvents();
                    if (typeof loadPlans === 'function') await loadPlans();
                    if (typeof loadWeeklyVolume === 'function') await loadWeeklyVolume();
                    if (typeof fetchTrainingStatus === 'function') await fetchTrainingStatus();

                    // Show improvement insight modal if analysis available
                    if (data.improvement_analysis) {
                        insightData.value = data.improvement_analysis;
                        insightType.value = 'pb';
                        showInsightModal.value = true;
                    }
                } else {
                    alert(data.message || 'Failed to update PB');
                }
            } catch (e) {
                alert('An error occurred');
            } finally {
                pbLoading.value = false;
            }
        };

        const updateWeeklyTarget = async () => {
            weeklyTargetLoading.value = true;
            try {
                const payload = {
                    mode: weeklyTargetForm.mode,
                    weekly_km_target: weeklyTargetForm.mode === 'auto' ? null : weeklyTargetForm.weekly_km_target
                };
                const res = await fetch(`{{ route('runner.calendar.update-weekly-target') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    trainingProfile.value.is_auto_target = data.is_auto_target;
                    trainingProfile.value.weekly_km_target = data.weekly_km_target || trainingProfile.value.auto_weekly_km_target || weeklyPlannedKm.value;
                    trainingProfile.value.manual_weekly_km_target = data.weekly_km_target;
                    showWeeklyTargetModal.value = false;
                    showNotification(data.message || 'Target mingguan berhasil diperbarui');
                } else {
                    alert(data.message || 'Gagal memperbarui target mingguan');
                }
            } catch (e) {
                alert('Terjadi kesalahan koneksi');
            } finally {
                weeklyTargetLoading.value = false;
            }
        };

        const generateVdot = async () => {
            vdotLoading.value = true;
            try {
                const res = await fetch(`{{ route('runner.programs.generate') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
                    body: JSON.stringify(vdotForm)
                });
                const data = await res.json();
                if (data.success) {
                    showVdotModal.value = false;
                    // Show improvement insight modal if data available
                    if (data.improvement_projection) {
                        insightData.value = data.improvement_projection;
                        insightType.value = 'generate';
                        showInsightModal.value = true;
                    } else {
                        window.location.reload();
                    }
                } else {
                    alert(data.message || 'Failed to generate program');
                }
            } catch (e) {
                alert('An error occurred while generating program');
            } finally {
                vdotLoading.value = false;
            }
        };


        const resetPlanList = async () => {
            if(!confirm('Apakah Anda yakin? Ini akan MENGHENTIKAN semua program aktif dan menghapus semua custom workout. Semua progress akan direset.')) return;
            
            try {
                const res = await fetch(`{{ route('runner.calendar.reset-plan-list') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json' }
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.message || 'Failed to reset plans');
                }
            } catch (e) {
                alert('An error occurred');
            }
        };

        const formatPace = (minPerKm) => {
            if (!minPerKm) return '-';
            const mins = Math.floor(minPerKm);
            const secs = Math.round((minPerKm - mins) * 60);
            return `${mins}:${secs.toString().padStart(2,'0')}`;
        };

        const formatSeconds = (s) => {
            const sec = parseInt(s || 0, 10);
            if (!sec || sec < 0) return '-';
            const h = Math.floor(sec / 3600);
            const m = Math.floor((sec % 3600) / 60);
            const ss = sec % 60;
            if (h > 0) return `${h}:${String(m).padStart(2,'0')}:${String(ss).padStart(2,'0')}`;
            return `${m}:${String(ss).padStart(2,'0')}`;
        };

        const extractStravaActivityId = (url) => {
            const m = String(url || '').match(/strava\.com\/activities\/(\d+)/i);
            return m ? parseInt(m[1], 10) : null;
        };

        const destroyStravaChart = () => {
            try {
                if (stravaChart) {
                    stravaChart.destroy();
                }
            } catch (e) {}
            stravaChart = null;
        };

        const toPaceSecPerKm = (mps) => {
            const v = parseFloat(mps || 0);
            if (!v || v <= 0) return null;
            return 1000 / v;
        };

        const formatPaceFromSec = (secPerKm) => {
            const s = parseFloat(secPerKm || 0);
            if (!s || s <= 0) return '-';
            const mins = Math.floor(s / 60);
            const secs = Math.round(s - (mins * 60));
            return `${mins}:${String(secs).padStart(2,'0')}`;
        };

        const paceMinToSec = (minPerKm) => {
            const v = parseFloat(minPerKm || 0);
            if (!v || v <= 0) return null;
            return v * 60;
        };

        const buildPaceZones = (streams, paces) => {
            if (!streams || !Array.isArray(streams.velocity_smooth)) return null;
            const thresholds = {
                E: paceMinToSec(paces?.E),
                M: paceMinToSec(paces?.M),
                T: paceMinToSec(paces?.T),
                I: paceMinToSec(paces?.I),
                R: paceMinToSec(paces?.R)
            };
            if (!thresholds.E || !thresholds.M || !thresholds.T || !thresholds.I || !thresholds.R) return null;
            const counts = { E: 0, M: 0, T: 0, I: 0, R: 0 };
            let total = 0;
            streams.velocity_smooth.forEach((v) => {
                const paceSec = toPaceSecPerKm(v);
                if (!paceSec) return;
                total += 1;
                if (paceSec >= thresholds.E) counts.E += 1;
                else if (paceSec >= thresholds.M) counts.M += 1;
                else if (paceSec >= thresholds.T) counts.T += 1;
                else if (paceSec >= thresholds.I) counts.I += 1;
                else counts.R += 1;
            });
            if (!total) return null;
            const toPct = (v) => Math.round((v / total) * 100);
            const zones = {
                E: toPct(counts.E),
                M: toPct(counts.M),
                T: toPct(counts.T),
                I: toPct(counts.I),
                R: toPct(counts.R)
            };
            return {
                zones,
                summary: {
                    easy: Math.round(zones.E + zones.M),
                    tempo: Math.round(zones.T),
                    speed: Math.round(zones.I + zones.R)
                }
            };
        };

        const buildHrZones = (streams, maxHrValue) => {
            if (!streams || !Array.isArray(streams.heartrate)) return null;
            const maxFromStream = Math.max(...streams.heartrate.filter(v => typeof v === 'number' && !isNaN(v)));
            const maxHr = parseFloat(maxHrValue || maxFromStream || 0);
            if (!maxHr || maxHr <= 0) return null;
            const counts = { Z1: 0, Z2: 0, Z3: 0, Z4: 0, Z5: 0 };
            let total = 0;
            streams.heartrate.forEach((v) => {
                const hr = typeof v === 'number' ? v : parseFloat(v);
                if (!hr || hr <= 0) return;
                const ratio = hr / maxHr;
                total += 1;
                if (ratio < 0.6) counts.Z1 += 1;
                else if (ratio < 0.7) counts.Z2 += 1;
                else if (ratio < 0.8) counts.Z3 += 1;
                else if (ratio < 0.9) counts.Z4 += 1;
                else counts.Z5 += 1;
            });
            if (!total) return null;
            const toPct = (v) => Math.round((v / total) * 100);
            return {
                Z1: toPct(counts.Z1),
                Z2: toPct(counts.Z2),
                Z3: toPct(counts.Z3),
                Z4: toPct(counts.Z4),
                Z5: toPct(counts.Z5)
            };
        };

        const buildZoneAnalysis = (paceZones, hrZones, metrics) => {
            if (!paceZones && !hrZones) return null;
            const analysis = [];
            const effects = [];
            const suggestions = [];

            const easy = paceZones?.summary?.easy ?? null;
            const tempo = paceZones?.summary?.tempo ?? null;
            const speed = paceZones?.summary?.speed ?? null;

            const z1 = hrZones?.Z1 ?? null;
            const z2 = hrZones?.Z2 ?? null;
            const z3 = hrZones?.Z3 ?? null;
            const z4 = hrZones?.Z4 ?? null;
            const z5 = hrZones?.Z5 ?? null;

            const total = metrics?.total_time_s || 0;
            const pause = metrics?.pause_time_s || 0;
            const pauseRatio = total ? pause / total : 0;

            if (easy !== null && easy >= 70) {
                analysis.push('Distribusi pace dominan Easy, fokus utama ada di base aerobik dan efisiensi.');
            } else if (speed !== null && speed >= 30) {
                analysis.push('Porsi speed cukup besar, sesi ini tergolong intens dan menstimulasi VO2Max/kecepatan.');
            } else if (tempo !== null && tempo >= 30) {
                analysis.push('Tempo cukup dominan, latihan mengarah ke penguatan threshold dan ketahanan pace.');
            } else if (easy !== null || tempo !== null || speed !== null) {
                analysis.push('Distribusi pace cukup seimbang, efeknya campuran antara aerobik dan kualitas.');
            }

            if (z1 !== null && z2 !== null && (z1 + z2) >= 70) {
                analysis.push('Mayoritas detak jantung berada di Z1–Z2, menunjukkan sesi aerobik atau recovery.');
            } else if (z4 !== null && z5 !== null && (z4 + z5) >= 30) {
                analysis.push('Zona detak jantung Z4–Z5 cukup tinggi, beban latihan berat dan menstimulasi adaptasi intensitas.');
            } else if (z3 !== null && z4 !== null && (z3 + z4) >= 40) {
                analysis.push('Banyak waktu di Z3–Z4, cocok untuk tempo/threshold dan peningkatan stamina pace.');
            }

            if (pauseRatio > 0.18) {
                analysis.push('Proporsi pause cukup besar, artinya banyak berhenti sehingga efek intensitas berkurang.');
            } else if (pauseRatio > 0.08) {
                analysis.push('Terdapat pause moderat, kemungkinan karena interval atau kondisi rute.');
            }

            if (speed !== null && speed >= 25) {
                effects.push('VO2Max & kecepatan');
            } else if (tempo !== null && tempo >= 25) {
                effects.push('Threshold & tempo endurance');
            } else if (easy !== null && easy >= 60) {
                effects.push('Base aerobik & recovery');
            } else if (z4 !== null && z5 !== null && (z4 + z5) >= 25) {
                effects.push('Kualitas intensitas tinggi');
            } else if (z1 !== null && z2 !== null && (z1 + z2) >= 60) {
                effects.push('Aerobic maintenance');
            } else {
                effects.push('Mixed aerobic & quality');
            }

            if (speed !== null && speed >= 30) {
                suggestions.push('Prioritaskan recovery run 24–48 jam ke depan agar adaptasi optimal.');
            } else if (tempo !== null && tempo >= 30) {
                suggestions.push('Pertahankan volume easy berikutnya, lalu sisipkan interval ringan jika tubuh segar.');
            } else if (easy !== null && easy >= 70) {
                suggestions.push('Kondisi cocok untuk sesi kualitas berikutnya (tempo/interval) jika rencana mengizinkan.');
            } else {
                suggestions.push('Jaga keseimbangan easy dan kualitas untuk mencegah overtraining.');
            }

            if (pauseRatio > 0.18) {
                suggestions.push('Jika targetnya steady run, kurangi pause agar stimulus lebih konsisten.');
            }

            return {
                analysis: analysis.join(' '),
                effect: effects.join(' • '),
                suggestion: suggestions.join(' ')
            };
        };

        const renderChartToCanvas = (streams, canvasId) => {
            if (!streams || !streams.time || !window.Chart) return null;
            const canvas = document.getElementById(canvasId);
            if (!canvas) return null;

            const time = Array.isArray(streams.time) ? streams.time : [];
            const hr = Array.isArray(streams.heartrate) ? streams.heartrate : [];
            const cad = Array.isArray(streams.cadence) ? streams.cadence : [];
            const vel = Array.isArray(streams.velocity_smooth) ? streams.velocity_smooth : [];
            const watts = Array.isArray(streams.watts) ? streams.watts : [];

            const n = time.length;
            if (n === 0) return null;

            const maxPoints = 320;
            const step = n > maxPoints ? Math.ceil(n / maxPoints) : 1;

            const labels = [];
            const pace = [];
            const hrS = [];
            const cadS = [];
            const wattsS = [];

            for (let i = 0; i < n; i += step) {
                labels.push(formatSeconds(time[i]));
                pace.push(toPaceSecPerKm(vel[i]));
                hrS.push(typeof hr[i] === 'number' ? hr[i] : (hr[i] ? parseFloat(hr[i]) : null));
                cadS.push(typeof cad[i] === 'number' ? cad[i] : (cad[i] ? parseFloat(cad[i]) : null));
                wattsS.push(typeof watts[i] === 'number' ? watts[i] : (watts[i] ? parseFloat(watts[i]) : null));
            }

            const datasets = [
                {
                    label: 'Pace',
                    data: pace,
                    borderColor: '#06B6D4',
                    backgroundColor: 'rgba(6,182,212,0.08)',
                    yAxisID: 'yPace',
                    pointRadius: 0,
                    borderWidth: 2,
                    spanGaps: true,
                },
            ];

            if (hrS.some(v => v !== null && !Number.isNaN(v))) {
                datasets.push({
                    label: 'Heart Rate',
                    data: hrS,
                    borderColor: '#EF4444',
                    backgroundColor: 'rgba(239,68,68,0.08)',
                    yAxisID: 'yMetric',
                    pointRadius: 0,
                    borderWidth: 1.5,
                    spanGaps: true,
                });
            }
            if (cadS.some(v => v !== null && !Number.isNaN(v))) {
                datasets.push({
                    label: 'Cadence',
                    data: cadS,
                    borderColor: '#A855F7',
                    backgroundColor: 'rgba(168,85,247,0.08)',
                    yAxisID: 'yMetric',
                    pointRadius: 0,
                    borderWidth: 1.5,
                    spanGaps: true,
                });
            }
            if (wattsS.some(v => v !== null && !Number.isNaN(v))) {
                datasets.push({
                    label: 'Power',
                    data: wattsS,
                    borderColor: '#22C55E',
                    backgroundColor: 'rgba(34,197,94,0.08)',
                    yAxisID: 'yMetric',
                    pointRadius: 0,
                    borderWidth: 1.5,
                    spanGaps: true,
                });
            }

            return new Chart(canvas.getContext('2d'), {
                type: 'line',
                data: { labels, datasets },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            display: true,
                            labels: { color: '#CBD5E1', boxWidth: 10 }
                        },
                        tooltip: {
                            callbacks: {
                                label: function (context) {
                                    const ds = context.dataset;
                                    const val = context.parsed.y;
                                    if (ds.label === 'Pace') return ` Pace: ${formatPaceFromSec(val)} /km`;
                                    if (ds.label === 'Heart Rate') return ` HR: ${Math.round(val)} bpm`;
                                    if (ds.label === 'Cadence') return ` Cadence: ${Math.round(val)} spm`;
                                    if (ds.label === 'Power') return ` Power: ${Math.round(val)} w`;
                                    return ` ${ds.label}: ${val}`;
                                }
                            }
                        }
                    },
                    elements: { line: { tension: 0.25 } },
                    scales: {
                        x: {
                            ticks: { color: '#64748B', maxTicksLimit: 6 },
                            grid: { color: 'rgba(51,65,85,0.35)' }
                        },
                        yPace: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            reverse: true,
                            ticks: {
                                color: '#94A3B8',
                                callback: function (v) { return formatPaceFromSec(v); }
                            },
                            grid: { color: 'rgba(51,65,85,0.35)' }
                        },
                        yMetric: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            ticks: { color: '#94A3B8' },
                            grid: { drawOnChartArea: false }
                        }
                    }
                }
            });
        };

        const renderStravaChart = (streams) => {
            destroyStravaChart();
            stravaChart = renderChartToCanvas(streams, 'stravaMetricsChart');
        };

        const loadStravaStreams = async (activityId) => {
            const id = parseInt(activityId || 0, 10);
            if (!id) return;

            stravaStreamsLoading.value = true;
            stravaStreamsError.value = '';
            detail.strava_streams = null;
            destroyStravaChart();

            try {
                const res = await fetch(`${runnerUrl}/strava/activities/${id}/streams`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (res.ok && data && data.success) {
                    detail.strava_streams = data.streams || null;
                    setTimeout(() => renderStravaChart(detail.strava_streams), 50);
                    detail.strava_pace_zones = buildPaceZones(detail.strava_streams, trainingProfile.value?.paces);
                    detail.strava_hr_zones = buildHrZones(detail.strava_streams, detail.strava_metrics?.max_heartrate);
                    const zoneInsight = buildZoneAnalysis(detail.strava_pace_zones, detail.strava_hr_zones, detail.strava_metrics);
                    detail.strava_zone_analysis = zoneInsight?.analysis || null;
                    detail.strava_zone_effect = zoneInsight?.effect || null;
                    detail.strava_zone_suggestion = zoneInsight?.suggestion || null;
                } else {
                    stravaStreamsError.value = (data && data.message) ? data.message : 'Gagal mengambil streams Strava.';
                }
            } catch (e) {
                stravaStreamsError.value = 'Gagal mengambil streams Strava.';
            } finally {
                stravaStreamsLoading.value = false;
            }
        };

        const generateStravaAnalysis = (metrics) => {
            if (!metrics) return { analysis: 'Data tidak cukup untuk analisis.', suggestion: 'Lanjutkan latihan sesuai rencana.' };

            const avgHr = metrics.average_heartrate;
            const dist = metrics.distance_m ? metrics.distance_m / 1000 : 0;
            const pace = metrics.pace; // string "5:30"
            
            let analysis = [];
            let suggestion = "";

            // Intensity Analysis based on HR (Simple heuristic)
            let intensity = 'moderate';
            if (avgHr) {
                if (avgHr < 140) {
                    analysis.push("Lari ini berada di zona aerobik ringan, bagus untuk membangun base endurance tanpa kelelahan berlebih.");
                    intensity = 'easy';
                } else if (avgHr >= 140 && avgHr < 160) {
                    analysis.push("Usaha yang solid di zona aerobik/steady. Jantung bekerja efisien.");
                    intensity = 'moderate';
                } else {
                    analysis.push("Intensitas tinggi terdeteksi. Latihan ini melatih ambang laktat dan VO2Max.");
                    intensity = 'hard';
                }
            } else {
                analysis.push("Data detak jantung tidak tersedia, namun berdasarkan pace, usaha terlihat konsisten.");
            }

            // Distance Context
            if (dist > 15) {
                analysis.push("Long run yang hebat! Ketahanan otot sedang diuji.");
                intensity = 'hard'; // Long runs are hard on the body
            } else if (dist < 5) {
                analysis.push("Lari jarak pendek yang baik untuk recovery atau speed work.");
            }

            // Suggestion
            if (intensity === 'hard') {
                suggestion = "Tubuh Anda butuh pemulihan. Saran: Besok ambil Rest Day atau Recovery Run santai (30-45 menit Zone 1-2). Fokus pada hidrasi dan tidur.";
            } else if (intensity === 'moderate') {
                suggestion = "Kondisi masih oke. Next workout bisa berupa Easy Run atau Cross Training ringan.";
            } else {
                suggestion = "Anda masih segar. Next workout siap untuk sesi kualitas (Interval/Tempo) atau Long Run jika jadwal memungkinkan.";
            }

            return {
                analysis: analysis.join(' '),
                suggestion: suggestion
            };
        };

        const loadAiWorkoutAnalysis = async (activityId, force = false) => {
            const id = parseInt(activityId || 0, 10);
            if (!id) return;

            aiAnalysisLoading.value = true;
            aiAnalysisError.value = '';

            try {
                const url = new URL(`${runnerUrl}/strava/activities/${id}/ai-analysis`, window.location.origin);
                if (force) {
                    url.searchParams.set('force', '1');
                }

                const res = await fetch(url.toString(), {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();

                if (res.ok && data && data.success) {
                    detail.ai_analysis = data.analysis || null;

                    if (detail.ai_analysis?.summary) {
                        detail.analysis = detail.ai_analysis.summary;
                    }

                    const nextWorkout = detail.ai_analysis?.next_workout_suggestion;
                    if (nextWorkout?.reason) {
                        const target = nextWorkout?.target ? ` Target ${nextWorkout.target}.` : '';
                        const duration = nextWorkout?.duration ? ` ${nextWorkout.duration}.` : '';
                        detail.suggestion = `${nextWorkout.reason}${duration}${target}`.trim();
                    }
                } else {
                    aiAnalysisError.value = (data && data.message) ? data.message : 'Gagal mengambil analisis AI.';
                }
            } catch (e) {
                aiAnalysisError.value = 'Gagal mengambil analisis AI.';
            } finally {
                aiAnalysisLoading.value = false;
            }
        };

        const loadStravaDetails = async (activityId) => {
            const id = parseInt(activityId || 0, 10);
            if (!id) return;

            stravaDetailsLoading.value = true;
            stravaDetailsError.value = '';
            detail.strava_metrics = null;
            detail.strava_splits = [];
            detail.strava_laps = [];
            detail.actual_pace = null;
            detail.strava_streams = null;
            detail.strava_pace_zones = null;
            detail.strava_hr_zones = null;
            detail.strava_media = [];
            detail.strava_zone_analysis = null;
            detail.strava_zone_effect = null;
            detail.strava_zone_suggestion = null;
            detail.analysis = null;
            detail.suggestion = null;
            detail.ai_analysis = null;
            detail.strava_activity_id = id;
            aiAnalysisError.value = '';
            stravaStreamsError.value = '';
            destroyStravaChart();

            try {
                const res = await fetch(`${runnerUrl}/strava/activities/${id}/details`, {
                    headers: { 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (res.ok && data && data.success) {
                    const a = data.activity || {};
                    detail.strava_metrics = a;
                    detail.actual_pace = a.pace ? `${a.pace} /km` : null;
                    detail.strava_splits = Array.isArray(a.splits_metric) ? a.splits_metric : [];
                    detail.strava_laps = Array.isArray(a.laps) ? a.laps : [];
                    detail.strava_media = Array.isArray(a.media) ? a.media : [];
                    
                    // Generate Analysis
                    const ana = generateStravaAnalysis(a);
                    detail.analysis = ana.analysis;
                    detail.suggestion = ana.suggestion;

                    loadStravaStreams(id);
                    loadAiWorkoutAnalysis(id);
                } else {
                    stravaDetailsError.value = (data && data.message) ? data.message : 'Gagal mengambil detail Strava.';
                }
            } catch (e) {
                stravaDetailsError.value = 'Gagal mengambil detail Strava.';
            } finally {
                stravaDetailsLoading.value = false;
            }
        };

        const setFilter = async (f) => {
            filter.value = f;
            await loadPlans();
        };

        const loadPlans = async () => {
            plansLoading.value = true;
            try {
                const res = await fetch(`{{ route('runner.calendar.workout-plans') }}?filter=${filter.value}`, { headers: { 'Accept':'application/json' }});
                const data = await res.json();
                plans.value = Array.isArray(data) ? data : [];
                visibleCount.value = pageSize;
            } catch (e) {
                plans.value = [];
            } finally {
                plansLoading.value = false;
            }
        };

        const loadWeeklyVolume = async () => {
            try {
                const res = await fetch(`{{ route('runner.calendar.weekly-volume') }}`, { headers: { 'Accept':'application/json' }});
                const data = await res.json();
                weeklyVolume.value = Array.isArray(data) ? data : [];
            } catch (e) {
                weeklyVolume.value = [];
            }
        };

        const handleEventDrop = async (info) => {
            if (!confirm(`Reschedule ${info.event.title} to ${info.event.startStr}?`)) {
                info.revert();
                return;
            }
            
            const props = info.event.extendedProps;
            const payload = {
                type: props.type,
                new_date: info.event.startStr,
            };
            
            if (props.type === 'custom_workout') {
                payload.workout_id = props.workout_id;
            } else {
                payload.enrollment_id = props.enrollment_id;
                payload.session_day = props.session.day;
            }
            
            try {
                const res = await fetch(`{{ route('runner.calendar.reschedule') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    if (data.message && data.message.includes('ditukar')) {
                         alert(data.message);
                    }
                    // Update plans list as well
                    await loadPlans();
                    await loadWeeklyVolume();
                } else {
                    alert(data.message || 'Failed to reschedule');
                    info.revert();
                }
            } catch (e) {
                alert('An error occurred');
                info.revert();
            }
        };

        // FullCalendar owns the event feed, including refreshes after edits and Strava sync.
        const agendaMode = ref(dashboardCalendar);
        const agendaDate = ref(new Date());
        const agendaEvents = Vue.shallowRef([]);
        const agendaLoading = ref(true);
        const agendaError = ref(false);
        const agendaKm = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
        const agendaWeek = computed(() => {
            const { monday, sunday } = getWeekRange(agendaDate.value);
            const today = formatIsoDate(new Date());
            const days = Array.from({ length: 7 }, (_, index) => {
                const date = new Date(monday);
                date.setDate(date.getDate() + index);
                const key = formatIsoDate(date);
                return {
                    key, today: key === today, number: date.getDate(),
                    name: date.toLocaleDateString('id-ID', { weekday: 'short' }),
                    items: [], km: 0
                };
            });
            let planned = 0, completed = 0;
            for (const event of agendaEvents.value) {
                const day = days.find(d => d.key === event.startStr.slice(0, 10));
                if (!day) continue;
                const props = event.extendedProps;
                const session = props.session || props.workout || {};
                const logged = ['user_activity', 'strava_activity'].includes(props.type);
                const rest = /^(rest|rest[_ ]day|istirahat)$/i.test(session.type || '');
                const done = logged || ['completed', 'imported'].includes(session.status);
                const km = Number.parseFloat(session.distance ?? props.distance_km) || 0;
                if (!rest && ['program_session', 'custom_workout'].includes(props.type)) {
                    day.km += km;
                    planned++;
                    if (done) completed++;
                }
                const title = props.name || props.title || session.workout_name ||
                    session.workout_structure?.race_name || session.type || event.title;
                const meta = [
                    km > 0 ? agendaKm.format(km) + ' km' : '',
                    props.target_pace || props.formatted_moving_time || session.duration,
                    props.type === 'strava_activity' ? 'Strava' : props.program_title
                ].filter(Boolean);
                day.items.push({
                    event, rest, done, meta: meta.join(' · '),
                    title: rest ? 'Istirahat' : String(title).replace(/_/g, ' '),
                    status: logged ? 'Terekam' : done ? 'Selesai' : rest ? '' :
                        session.status === 'started' ? 'Berlangsung' : 'Terjadwal'
                });
            }
            const range = new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
            return {
                days, planned, completed, label: range.formatRange(monday, sunday),
                km: agendaKm.format(days.reduce((total, day) => total + day.km, 0)),
                peak: Math.max(1, ...days.map(day => day.km))
            };
        });
        const moveAgenda = offset => {
            if (!calendar) return;
            const date = offset ? new Date(agendaDate.value) : new Date();
            date.setDate(date.getDate() + offset * 7);
            agendaDate.value = date;
            calendar.gotoDate(date);
        };
        const setAgendaMode = async enabled => {
            if (!calendar || agendaMode.value === enabled) return;
            agendaMode.value = enabled;
            await nextTick();
            calendar.changeView(enabled ? 'listWeek' : 'dayGridMonth', agendaDate.value);
            calendar.updateSize();
        };
        const retryAgenda = () => calendar ? calendar.refetchEvents() : window.location.reload();

        const initCalendar = () => {
            const el = document.getElementById('calendar');
            if (!el) {
                console.error('[RunnerCalendar] Calendar element not found');
                return; // Guard against null element
            }
            
            const isMobile = window.innerWidth < 768;
            const initialView = !dashboardCalendar && isMobile ? 'listWeek' : 'dayGridMonth';
            const headerToolbar = isMobile 
                ? { left: 'prev,next', center: 'title', right: 'dayGridMonth,listWeek' }
                : { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay' };

            const eventsUrl = '{{ route("runner.calendar.events") }}';
            // The dashboard agenda still needs the entire week when the calendar shows one day.
            const dashboardEvents = async ({ start, end, startStr, endStr }) => {
                const url = new URL(eventsUrl, window.location.origin);
                if (end - start < 2 * 86400000) {
                    const { monday, sunday } = getWeekRange(start);
                    startStr = formatIsoDate(monday);
                    endStr = formatIsoDate(sunday) + 'T23:59:59';
                }
                url.searchParams.set('start', startStr);
                url.searchParams.set('end', endStr);
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Gagal memuat kalender program.');
                return response.json();
            };
            calendar = new FullCalendar.Calendar(el, {
                initialView: initialView,
                headerToolbar: headerToolbar,
                events: dashboardCalendar ? dashboardEvents : eventsUrl,
                loading: busy => { agendaLoading.value = busy; },
                eventSourceFailure: () => { agendaError.value = true; },
                eventSourceSuccess: events => {
                    agendaError.value = !Array.isArray(events);
                    return agendaError.value ? [] : events;
                },
                eventsSet: (events) => {
                    agendaEvents.value = events;
                    calculateAndRenderWeeklyMileage(events);
                },
                datesSet: () => {
                    if (calendar) {
                        if (dashboardCalendar || !agendaMode.value) agendaDate.value = calendar.getDate();
                        calculateAndRenderWeeklyMileage(calendar.getEvents());
                    }
                },
                locale: 'id',
                firstDay: 1,
                editable: true, // Enable drag & drop
                eventDrop: handleEventDrop, // Handle drop
                eventClassNames: (arg) => {
                    const cls = [];
                    const props = arg.event.extendedProps || {};
                    if (props.difficulty) cls.push('difficulty-' + props.difficulty);
                    if (props.phase) cls.push('phase-' + props.phase);
                    const rawType = (props.session && props.session.type) || (props.workout && props.workout.type) || props.activity_type || props.type;
                    if (rawType) {
                        const clean = String(rawType).toLowerCase().trim().replace(/[\s-]+/g, '_');
                        cls.push('workout-' + clean);
                        if (clean === 'tempo_run') cls.push('workout-tempo');
                        if (clean === 'tempo') cls.push('workout-tempo_run');
                        if (clean === 'hill' || clean === 'hill_repeats' || clean === 'hill_repeat') {
                            cls.push('workout-repetition');
                            cls.push('workout-interval');
                        }
                        if (clean.includes('pace')) {
                            cls.push('workout-pace');
                        }
                    }
                    return cls;
                },
                eventContent: (arg) => {
                    const props = arg.event.extendedProps || {};
                    const isStrava = props.type === 'strava_activity' || props.event_type === 'strava_activity' || props.is_strava;
                    
                    const container = document.createElement('div');
                    container.style.display = 'flex';
                    container.style.alignItems = 'center';
                    container.style.gap = '4px';
                    container.style.overflow = 'hidden';
                    container.style.textOverflow = 'ellipsis';
                    container.style.whiteSpace = 'nowrap';
                    container.style.width = '100%';

                    if (!arg.event.allDay && arg.timeText) {
                        const timeEl = document.createElement('span');
                        timeEl.className = 'fc-event-time';
                        timeEl.style.fontWeight = 'bold';
                        timeEl.style.marginRight = '2px';
                        timeEl.style.flexShrink = '0';
                        timeEl.innerText = arg.timeText;
                        container.appendChild(timeEl);
                    }

                    if (isStrava) {
                        const svgSpan = document.createElement('span');
                        svgSpan.style.display = 'inline-flex';
                        svgSpan.style.alignItems = 'center';
                        svgSpan.style.flexShrink = '0';
                        svgSpan.innerHTML = `
                            <svg viewBox="0 0 24 24" width="14" height="14" fill="#FC4C02">
                                <path d="M15.387 17.944l-2.089-4.116h-3.065L15.387 24l5.15-10.172h-3.066m-7.008-3.756l3.52 6.948h4.636L11.529 0 4 14.808h4.637l2.871-5.62z"/>
                            </svg>
                        `;
                        container.appendChild(svgSpan);
                    }

                    const titleEl = document.createElement('span');
                    titleEl.className = 'fc-event-title';
                    titleEl.innerText = arg.event.title;
                    container.appendChild(titleEl);

                    return { domNodes: [container] };
                },
                dateClick: (info) => { openForm(info.dateStr); },
                eventClick: (info) => { showEventDetail(info); info.jsEvent.preventDefault(); },
                height: 'auto',
                listDayFormat: { month: 'short', day: 'numeric', weekday: 'short' }, // For list view header
                listDaySideFormat: false // Hide the side text
            });
            calendar.render();
            window.calendar = calendar;
            window.runnerCalendarRefetchEvents = () => {
                if (calendar) calendar.refetchEvents();
            };
        };

        const openForm = (dateStr) => {
            form.workout_id = '';
            form.workout_date = dateStr;
            form.type = 'run';
            form.difficulty = 'moderate';
            form.distance = '';
            form.duration = '';
            form.description = '';
            form.workout_structure = [];
            showVdotModal.value = false;
            showRaceModal.value = false;
            showFormModal.value = true;
        };

        const openFormForToday = async () => { 
            try {
                console.log('[RunnerCalendar] openFormForToday');
                // ensure other modals are closed first
                showDetailModal.value = false;
                showVdotModal.value = false;
                showRaceModal.value = false;
                showFormModal.value = false;
                await nextTick();

                const d = new Date();
                const yyyy = d.getFullYear();
                const mm = String(d.getMonth()+1).padStart(2,'0');
                const dd = String(d.getDate()).padStart(2,'0');
                openForm(`${yyyy}-${mm}-${dd}`);
            } catch (e) {
                console.error('[RunnerCalendar] openFormForToday failed', e);
            }
        };

        const closeForm = () => { showFormModal.value = false; };

        // Race helpers
        const setRaceDist = (val, label) => {
            raceForm.distance = val;
            raceForm.distLabel = label;
        };

        const openRaceForm = async () => {
            try {
                console.log('[RunnerCalendar] openRaceForm');
                raceForm.name = '';
                raceForm.date = new Date().toISOString().slice(0,10);
                raceForm.distance = '10';
                raceForm.distLabel = '10K';
                raceForm.goal_time = '';
                raceForm.notes = '';

                // ensure other modals are closed first
                showDetailModal.value = false;
                showVdotModal.value = false;
                showFormModal.value = false;
                showRaceModal.value = false;
                await nextTick();

                showRaceModal.value = true;
            } catch (e) {
                console.error('[RunnerCalendar] openRaceForm failed', e);
                // fallback
                showRaceModal.value = true;
            }
        };
        const saveRace = async () => {
            try {
                const payload = {
                    workout_date: raceForm.date,
                    type: 'race',
                    difficulty: 'hard',
                    distance: raceForm.distance || null,
                    description: raceForm.notes || null,
                    workout_structure: {
                        race_name: raceForm.name,
                        goal_time: raceForm.goal_time,
                        dist_label: raceForm.distLabel
                    }
                };
                const res = await fetch(`{{ route('runner.calendar.custom-workout.store') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    showRaceModal.value = false;
                    if (calendar) calendar.refetchEvents();
                    await loadPlans();
                } else {
                    alert(data.message || 'Failed to save race');
                }
            } catch (e) {
                alert('An error occurred while saving race');
            }
        };

        const saveCustomWorkout = async () => {
            const payload = {
                workout_id: form.workout_id || '',
                workout_date: form.workout_date,
                type: form.type,
                difficulty: form.difficulty,
                distance: form.type === 'rest' ? null : (form.distance || null),
                duration: form.type === 'rest' ? null : (form.duration || null),
                description: form.description || null,
                workout_structure: (form.type !== 'rest' && form.workout_structure.length > 0) ? form.workout_structure : null,
            };
            try {
                const res = await fetch(`{{ route('runner.calendar.custom-workout.store') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    showFormModal.value = false;
                    if (calendar) calendar.refetchEvents();
                    await loadPlans();
                }
            } catch {}
        };

        // Helper to calculate recommended pace
        const calculateRecommendedPace = (type, distance = null, title = '', description = '') => {
            if (!type) return null;
            const t = type.toLowerCase();
            const titleLower = (title || '').toLowerCase();
            const cleanDesc = (description || '').replace(/\[LT1\/LT2 Guide:.*?\]/gis, '');
            const combined = ((title || '') + ' ' + cleanDesc).toLowerCase();
            const isNotThreshold = combined.includes('bukan threshold') || combined.includes('not threshold') || combined.includes('non-threshold');

            // Explicit Session Time Markers (AM vs PM) in Norwegian Double Threshold
            const isExplicitPm = !isNotThreshold && (
                titleLower.includes('[pm') ||
                titleLower.includes('pm dt') ||
                titleLower.includes('1b') ||
                titleLower.includes('2b') ||
                combined.includes('[pm') ||
                combined.includes('sesi sore') ||
                combined.includes('threshold sore') ||
                combined.includes('tujuan sesi sore') ||
                combined.includes('sub-lt2 sore') ||
                combined.includes('88-90%') ||
                combined.includes('pace 10k-15k') ||
                combined.includes('10k-15k')
            );

            const isExplicitAm = !isNotThreshold && (
                titleLower.includes('[am') ||
                titleLower.includes('am dt') ||
                titleLower.includes('1a') ||
                titleLower.includes('2a') ||
                combined.includes('[am') ||
                combined.includes('sesi pagi') ||
                combined.includes('sub-threshold pagi') ||
                combined.includes('tujuan sesi pagi') ||
                combined.includes('sub-lt2 pagi') ||
                combined.includes('85-87%')
            );

            const map = { 
                easy_run: 'E', recovery: 'E', run: 'E', 
                long_run: 'M', 
                tempo: 'T', tempo_run: 'T', threshold: 'T', 
                time_trial: 'T', race: 'T',
                sub_threshold: 'LT1', subthreshold: 'LT1', lt1: 'LT1', lt2: 'T',
                interval: 'I', vo2max: 'I',
                repetition: 'R', speed: 'R',
                hill: 'R', hill_repeats: 'R', hill_repeat: 'R',
                strength: null, rest: null, yoga: null, cycling: null
            };
            
            let key = null;
            if (['easy_run', 'recovery', 'run'].includes(t)) {
                key = 'E';
            } else if (isExplicitPm && !isExplicitAm) {
                key = 'T';
            } else if (isExplicitAm) {
                key = 'LT1';
            } else {
                key = map[t];
            }

            // If not found in map, check keywords in title/description
            if (!key) {
                if (!isNotThreshold && (combined.includes('sub-threshold') || combined.includes('sub_threshold') || combined.includes('lt1'))) {
                    key = 'LT1';
                } else if (!isNotThreshold && (combined.includes('threshold') || combined.includes('lt2'))) {
                    key = 'T';
                } else {
                    return null;
                }
            }

            // Logic override: If Interval (I)
            if (key === 'I') {
                // If this is explicitly a threshold / LT interval, DO NOT treat as VO2max (I) or Repetition (R)!
                if (!isNotThreshold && (combined.includes('sub-threshold') || combined.includes('sub_threshold') || combined.includes('lt1'))) {
                    key = 'LT1';
                } else if (!isNotThreshold && (combined.includes('threshold') || combined.includes('lt2') || combined.includes('double threshold'))) {
                    key = 'T';
                } else {
                    let isShortRep = false;
                    const distNum = distance ? parseFloat(distance) : null;
                    if (distNum && distNum > 0 && distNum <= 0.45) {
                        isShortRep = true;
                    } else if (/(?:^|[^\d])(55|50|100|150|200|250|300|350|400|500|600)\s*m\b/i.test(combined)) {
                        isShortRep = true;
                    } else if (/(?:^|[^\d])0\.[1-4]\s*km\b/i.test(combined)) {
                        isShortRep = true;
                    }

                    if (isShortRep) {
                        key = 'R';
                    }
                }
            }

            // Determine lookup distance for track times tab
            let lookupDistance = distance;
            if (['I', 'R', 'T'].includes(key)) {
                const distKm = distance ? parseFloat(distance) : null;
                if (!distKm || distKm > 2.0) {
                    const matchMeters = combined.match(/(?:^|[^\d])(55|50|100|200|300|400|500|600|800)\s*m\b/i);
                    if (matchMeters) {
                        lookupDistance = parseFloat(matchMeters[1]) / 1000;
                    } else {
                        const matchKm = combined.match(/\b(0\.[1-8])\s*km\b/i);
                        if (matchKm) {
                            lookupDistance = parseFloat(matchKm[1]);
                        }
                    }
                }
            }

            // Check for specific Track times (Interval, Repetition, Threshold)
            // User requested specific logic for 0.1-2km to take from track tab
            if (['I', 'R', 'T'].includes(key) && lookupDistance && trainingProfile.value?.track_times) {
                const distKm = parseFloat(lookupDistance);
                // Check if distance is between 0.1 and 2.0 km (approx)
                if (distKm >= 0.1 && distKm <= 2.0) {
                    // Try to match standard track distances
                    const m = Math.round(distKm * 1000);
                    
                    // We check if exact key exists
                    const trackKey = m + 'm';
                    
                    if (trainingProfile.value.track_times[trackKey]) {
                        const trackData = trainingProfile.value.track_times[trackKey];
                        // Get the specific pace type from trackData (I, R, or T)
                        const splitTime = trackData[key]; 
                        const pacePerKm = trackData['pace_' + key];
                        
                        if (splitTime) {
                            return `${splitTime} (${pacePerKm} /km)`;
                        }
                    }
                }
            }

            let val = trainingProfile.value?.paces?.[key];
            if (!val && key === 'LT1') {
                val = trainingProfile.value?.paces?.['M'] || trainingProfile.value?.paces?.['E'];
            }
            if (!val && key === 'LT2') {
                val = trainingProfile.value?.paces?.['T'];
            }
            if (!val && key === 'M') val = trainingProfile.value?.paces?.['E'];
            
            return val ? (formatPace(val) + ' /km') : null;
        };

        const guidedStepChecks = ref({});
        const getGuidedStorageKey = () => {
            const base =
                (detail.session && detail.session.id ? `session:${detail.session.id}` : null) ||
                (detail.workout_id ? `workout:${detail.workout_id}` : null) ||
                (detail.strava_activity_id ? `strava:${detail.strava_activity_id}` : null) ||
                `date:${detail.date || ''}|title:${detailTitle.value || ''}`;
            return `runner_guided_steps:${base}`;
        };

        const loadGuidedStepChecks = () => {
            try {
                const key = getGuidedStorageKey();
                const raw = localStorage.getItem(key);
                if (!raw) {
                    guidedStepChecks.value = {};
                    return;
                }
                const parsed = JSON.parse(raw);
                guidedStepChecks.value = parsed && typeof parsed === 'object' ? parsed : {};
            } catch (e) {
                guidedStepChecks.value = {};
            }
        };

        const saveGuidedStepChecks = () => {
            try {
                const key = getGuidedStorageKey();
                localStorage.setItem(key, JSON.stringify(guidedStepChecks.value || {}));
            } catch (e) {
            }
        };

        const normalizeTextLine = (line) => {
            try {
                return String(line || '')
                    .replace(/\r/g, '')
                    .replace(/^\s*[-*•]+\s*/, '')
                    .trim();
            } catch (e) {
                return '';
            }
        };

        const stepBadgeMeta = (type) => {
            const t = String(type || '').toLowerCase();
            const label = t.replace('_', ' ') || 'step';
            const map = {
                warmup: 'bg-green-500/10 border-green-500/30 text-green-300',
                run: 'bg-blue-500/10 border-blue-500/30 text-blue-300',
                interval: 'bg-orange-500/10 border-orange-500/30 text-orange-300',
                repetition: 'bg-pink-500/10 border-pink-500/30 text-pink-300',
                hill: 'bg-pink-500/10 border-pink-500/30 text-pink-300',
                hill_repeats: 'bg-pink-500/10 border-pink-500/30 text-pink-300',
                recovery: 'bg-yellow-500/10 border-yellow-500/30 text-yellow-300',
                cool_down: 'bg-purple-500/10 border-purple-500/30 text-purple-300',
            };
            return {
                badge: label.toUpperCase(),
                badgeClass: map[t] || 'bg-slate-900/60 border-slate-700 text-slate-300',
            };
        };

        const paceTypeForStep = (stepType) => {
            const t = String(stepType || '').toLowerCase();
            if (t === 'warmup' || t === 'recovery' || t === 'cool_down') return 'easy_run';
            if (t === 'interval') return 'interval';
            if (t === 'repetition' || t === 'hill' || t === 'hill_repeats' || t === 'hill_repeat') return 'repetition';
            if (t === 'run') {
                if (['tempo', 'tempo_run', 'threshold'].includes(String(detail.type || '').toLowerCase())) return 'tempo';
                if (['interval', 'repetition', 'hill', 'hill_repeats', 'hill_repeat'].includes(String(detail.type || '').toLowerCase())) return 'repetition';
                if (String(detail.type || '').toLowerCase() === 'long_run') return 'long_run';
                return 'run';
            }
            return null;
        };

        const paceTextForStep = (step) => {
            try {
                const type = paceTypeForStep(step.type);
                if (!type) return null;
                let distKm = null;
                const valueNum = parseFloat(step.value);
                if (!isNaN(valueNum)) {
                    const unit = String(step.unit || '').toLowerCase();
                    if (unit === 'km') distKm = valueNum;
                    if (unit === 'm') distKm = valueNum / 1000;
                }
                return calculateRecommendedPace(type, distKm);
            } catch (e) {
                return null;
            }
        };

        const guidedSteps = computed(() => {
            const steps = [];
            const ws = detail.workout_structure;

            // 1. Array of steps
            if (ws && Array.isArray(ws) && ws.length > 0) {
                ws.forEach((s, idx) => {
                    const meta = stepBadgeMeta(s.type);
                    const valueText = (s.value !== null && s.value !== undefined && String(s.value) !== '')
                        ? `${s.value} ${s.unit || ''}`.trim()
                        : null;
                    const paceText = paceTextForStep(s);
                    steps.push({
                        id: `ws:${idx}:${s.type || 'step'}:${valueText || ''}`,
                        title: (String(s.type || 'Step').replace('_', ' ')).replace(/\b\w/g, m => m.toUpperCase()),
                        subtitle: s.notes ? String(s.notes) : null,
                        valueText,
                        paceText,
                        badge: meta.badge,
                        badgeClass: meta.badgeClass,
                    });
                });
                return steps;
            }

            // 2. Advanced JSON object structure (warmup, main/interval/tempo, cooldown)
            const adv = (ws && typeof ws === 'object' && ws.advanced) ? ws.advanced : (ws && typeof ws === 'object' && !Array.isArray(ws) ? ws : null);
            if (adv) {
                if (adv.warmup && adv.warmup.enabled) {
                    const val = adv.warmup.by === 'distance' ? `${adv.warmup.distance || 0} ${adv.warmup.unit || 'km'}` : (adv.warmup.duration || '');
                    steps.push({
                        id: 'adv:warmup',
                        title: 'Warm Up',
                        subtitle: adv.warmup.pace ? `Pace @${adv.warmup.pace}` : null,
                        valueText: val,
                        paceText: adv.warmup.pace || null,
                        badge: 'WARM UP',
                        badgeClass: 'bg-amber-500/20 text-amber-300 border-amber-500/30',
                    });
                }

                if (adv.type === 'interval' || adv.type === 'repetition') {
                    const badgeTitle = adv.type === 'repetition' ? 'REPETITION' : 'INTERVAL';
                    const badgeStyle = adv.type === 'repetition' ? 'bg-pink-500/20 text-pink-300 border-pink-500/30' : 'bg-rose-500/20 text-rose-300 border-rose-500/30';
                    if (adv.interval?.sets && adv.interval.sets.length > 0) {
                        adv.interval.sets.forEach((st, idx) => {
                            const val = st.by === 'distance' ? `${st.reps}x ${st.dist || 0} ${st.unit || 'km'}` : `${st.reps}x ${st.time || ''}`;
                            steps.push({
                                id: `adv:interval:${idx}`,
                                title: `${badgeTitle} Set ${idx + 1}`,
                                subtitle: st.recovery ? `Recovery: ${st.recovery}` : null,
                                valueText: val,
                                paceText: st.pace || null,
                                badge: badgeTitle,
                                badgeClass: badgeStyle,
                            });
                        });
                    } else if (adv.interval) {
                        const val = adv.interval.by === 'distance'
                            ? `${adv.interval.reps}x ${adv.interval.repDistance || 0} ${adv.interval.repDistanceUnit || 'km'}`
                            : `${adv.interval.reps}x ${adv.interval.repTime || ''}`;
                        steps.push({
                            id: 'adv:interval',
                            title: `${badgeTitle} Work`,
                            subtitle: adv.interval.recovery ? `Recovery: ${adv.interval.recovery}` : null,
                            valueText: val,
                            paceText: adv.interval.pace || null,
                            badge: badgeTitle,
                            badgeClass: badgeStyle,
                        });
                    }
                } else if (adv.type === 'tempo' && adv.tempo) {
                    const val = adv.tempo.by === 'distance' ? `${adv.tempo.distance || 0} ${adv.tempo.unit || 'km'}` : (adv.tempo.duration || '');
                    steps.push({
                        id: 'adv:tempo',
                        title: 'Tempo Effort',
                        subtitle: adv.tempo.effort ? `Effort: ${adv.tempo.effort}` : null,
                        valueText: val,
                        paceText: adv.tempo.pace || null,
                        badge: 'TEMPO',
                        badgeClass: 'bg-orange-500/20 text-orange-300 border-orange-500/30',
                    });
                } else if (adv.type === 'long_run' && adv.main) {
                    const val = adv.main.by === 'distance' ? `${adv.main.distance || 0} ${adv.main.unit || 'km'}` : (adv.main.duration || '');
                    steps.push({
                        id: 'adv:long_run',
                        title: 'Long Run',
                        subtitle: adv.longRun?.fastFinish?.enabled ? `+ Fast Finish: ${adv.longRun.fastFinish.distance || 0}${adv.longRun.fastFinish.unit || 'km'}` : null,
                        valueText: val,
                        paceText: adv.main.pace || null,
                        badge: 'LONG RUN',
                        badgeClass: 'bg-indigo-500/20 text-indigo-300 border-indigo-500/30',
                    });
                } else if (adv.main) {
                    const val = adv.main.by === 'distance' ? `${adv.main.distance || 0} ${adv.main.unit || 'km'}` : (adv.main.duration || '');
                    steps.push({
                        id: 'adv:main',
                        title: 'Main Work',
                        subtitle: null,
                        valueText: val,
                        paceText: adv.main.pace || null,
                        badge: 'MAIN',
                        badgeClass: 'bg-emerald-500/20 text-emerald-300 border-emerald-500/30',
                    });
                }

                if (adv.cooldown && adv.cooldown.enabled) {
                    const val = adv.cooldown.by === 'distance' ? `${adv.cooldown.distance || 0} ${adv.cooldown.unit || 'km'}` : (adv.cooldown.duration || '');
                    steps.push({
                        id: 'adv:cooldown',
                        title: 'Cool Down',
                        subtitle: adv.cooldown.pace ? `Pace @${adv.cooldown.pace}` : null,
                        valueText: val,
                        paceText: adv.cooldown.pace || null,
                        badge: 'COOL DOWN',
                        badgeClass: 'bg-blue-500/20 text-blue-300 border-blue-500/30',
                    });
                }

                if (steps.length > 0) {
                    return steps;
                }
            }

            // 3. Fallback to lines in description
            const lines = String(detail.description || '').split('\n').map(normalizeTextLine).filter(Boolean);
            lines.slice(0, 12).forEach((line, idx) => {
                steps.push({
                    id: `d:${idx}`,
                    title: line,
                    subtitle: null,
                    valueText: null,
                    paceText: null,
                    badge: 'NOTE',
                    badgeClass: 'bg-slate-900/60 border-slate-700 text-slate-300',
                });
            });
            return steps;
        });

        const guidedStepsDoneCount = computed(() => {
            try {
                const checks = guidedStepChecks.value || {};
                return guidedSteps.value.reduce((acc, s) => acc + (checks[s.id] ? 1 : 0), 0);
            } catch (e) {
                return 0;
            }
        });

        const guidedStepsProgressPct = computed(() => {
            const total = guidedSteps.value.length || 0;
            if (!total) return 0;
            return Math.round((guidedStepsDoneCount.value / total) * 100);
        });

        const guidedStepChecked = (step) => {
            try {
                return !!(guidedStepChecks.value && guidedStepChecks.value[step.id]);
            } catch (e) {
                return false;
            }
        };

        const toggleGuidedStep = (step) => {
            if (!step || !step.id) return;
            const next = { ...(guidedStepChecks.value || {}) };
            next[step.id] = !next[step.id];
            guidedStepChecks.value = next;
            saveGuidedStepChecks();
        };

        watch(showDetailModal, (val) => {
            if (val) loadGuidedStepChecks();
        });

        watch(() => [detail.session?.id, detail.workout_id, detail.strava_activity_id, detail.date, detailTitle.value], () => {
            if (showDetailModal.value) loadGuidedStepChecks();
        });

        const aiCoachSummary = computed(() => {
            const t = String(detail.type || '').toLowerCase();
            const focusMap = {
                easy_run: 'Fokusnya easy aerobic + recovery. Bikin napas stabil dan kaki terasa ringan.',
                recovery: 'Fokusnya recovery. Jaga effort super easy supaya badan pulih.',
                long_run: 'Fokusnya endurance. Jaga ritme stabil dari awal sampai akhir.',
                tempo: 'Fokusnya threshold/tempo. Cari effort “comfortably hard”, bukan all-out.',
                tempo_run: 'Fokusnya threshold/tempo. Cari effort “comfortably hard”, bukan all-out.',
                interval: 'Fokusnya speed/VO2. Kualitas penting, tapi tetap kontrol.',
                repetition: 'Fokusnya speed + teknik. Cepat tapi rapi, recovery cukup.',
                hill: 'Fokus kekuatan otot tungkai, postur tegak, dan knee drive saat menanjak (Repetition / Interval effort).',
                hill_repeats: 'Fokus kekuatan otot tungkai, postur tegak, dan knee drive saat menanjak (Repetition / Interval effort).',
                run: 'Fokusnya konsistensi. Ikuti panduan pace dan rasakan effort yang pas.',
                program_session: 'Fokusnya eksekusi rapi sesuai program.',
                rest: 'Ini hari rest. Recovery juga bagian dari progres.',
                yoga: 'Fokusnya mobilitas dan recovery.',
                cycling: 'Fokusnya aerobic tanpa impact besar di kaki.',
                strength: 'Fokusnya strength dan stabilitas. Jaga form, bukan buru-buru.',
                race: 'Fokusnya eksekusi hari H. Mulai terkontrol, finish kuat.',
            };
            const base = focusMap[t] || 'Fokusnya eksekusi rapi dan konsisten.';
            const pace = ['rest', 'rest_day', 'strength', 'yoga', 'cycling'].includes(t) ? null : (detail.target_pace || detail.recommended_pace || null);
            const extra = pace ? ` Pace panduan: ${pace}.` : '';
            const interactive = guidedSteps.value.length ? ' Centang step saat selesai biar progresnya terasa.' : '';
            return `${base}${extra}${interactive}`;
        });

        const aiCoachCues = computed(() => {
            const t = String(detail.type || '').toLowerCase();
            const cues = {
                easy_run: [
                    'Kalau ragu pace, pilih yang lebih pelan. Harus bisa ngobrol.',
                    'Jaga cadence nyaman, langkah pendek, bahu rileks.',
                    'Selesai latihan: 3–5 menit jalan + minum.',
                ],
                recovery: [
                    'Tujuan utamanya pulih, bukan mengejar angka.',
                    'Kalau ada pegal tajam, stop dan ganti jalan.',
                    'Pilih rute datar biar effort stabil.',
                ],
                long_run: [
                    'Mulai pelan 10–15 menit pertama, baru stabil.',
                    'Minum sedikit-sedikit; kalau >75 menit, pertimbangkan gel.',
                    'Jangan ngegas di tengah; finish kuat lebih penting.',
                ],
                tempo: [
                    'Effort harus stabil; kalau makin cepat tiap km, turunkan sedikit pace.',
                    'Fokus napas ritmis dan postur tegak.',
                    'Kalau mulai “meledak”, tambah recovery singkat dan lanjutkan.',
                ],
                tempo_run: [
                    'Effort harus stabil; kalau makin cepat tiap km, turunkan sedikit pace.',
                    'Fokus napas ritmis dan postur tegak.',
                    'Kalau mulai “meledak”, tambah recovery singkat dan lanjutkan.',
                ],
                interval: [
                    'Rep 1–2 terkontrol, kualitas dijaga sampai rep terakhir.',
                    'Recovery itu bagian workout—jog pelan saja.',
                    'Prioritas teknik: badan tegak, langkah cepat tapi ringan.',
                ],
                repetition: [
                    'Cepat tapi rileks; stop kalau form mulai berantakan.',
                    'Recovery cukup supaya rep berikutnya tetap berkualitas.',
                    'Fokus dorongan kaki dan ayunan tangan rapi.',
                ],
                hill: [
                    'Fokus pada postur tegak, dorongan lutut (knee drive), dan ayunan tangan aktif.',
                    'Jaga kemiringan bukit ideal (4-8%) dan jangan memaksa sprint hingga form berantakan.',
                    'Manfaatkan jalan/jog santai turun bukit untuk recovery penuh sebelum repetisi berikutnya.',
                ],
                hill_repeats: [
                    'Fokus pada postur tegak, dorongan lutut (knee drive), dan ayunan tangan aktif.',
                    'Jaga kemiringan bukit ideal (4-8%) dan jangan memaksa sprint hingga form berantakan.',
                    'Manfaatkan jalan/jog santai turun bukit untuk recovery penuh sebelum repetisi berikutnya.',
                ],
                strength: [
                    'Utamakan range of motion dan form.',
                    'Kalau ragu beban, turunkan beban tapi gerakan rapi.',
                    'Istirahat 60–120 detik di set berat.',
                ],
                rest: [
                    'Jalan santai 10–20 menit membantu recovery.',
                    'Tidur cukup dan hidrasi jadi prioritas.',
                    'Stretch ringan kalau terasa kaku.',
                ],
            };
            return cues[t] || [
                'Mulai terkontrol, stabilkan napas.',
                'Ikuti pace panduan dan fokus ke teknik.',
                'Catat RPE/feeling setelah selesai untuk feedback ke coach.',
            ];
        });

        const workoutGoalText = computed(() => {
            const t = String(detail.type || '').toLowerCase();
            const goals = {
                easy_run: 'Membangun basis aerobik, melatih jantung bekerja efisien pada intensitas rendah, dan melancarkan aliran darah untuk pemulihan otot.',
                recovery: 'Mempercepat pemulihan tubuh dengan meningkatkan sirkulasi darah tanpa menambah stres atau kerusakan serat otot baru.',
                run: 'Memelihara kebugaran aerobik umum dan memperkuat konsistensi volume mingguan.',
                long_run: 'Meningkatkan daya tahan kardiovaskular dan muskular (endurance), serta melatih tubuh agar lebih efisien menggunakan lemak sebagai bahan bakar.',
                tempo: 'Meningkatkan ambang batas laktat (lactate threshold) agar Anda dapat berlari lebih cepat dengan akumulasi asam laktat yang lebih minim.',
                tempo_run: 'Meningkatkan ambang batas laktat (lactate threshold) agar Anda dapat berlari lebih cepat dengan akumulasi asam laktat yang lebih minim.',
                threshold: 'Meningkatkan ambang batas laktat (lactate threshold) agar Anda dapat berlari lebih cepat dengan akumulasi asam laktat yang lebih minim.',
                interval: 'Meningkatkan kapasitas VO2Max (penyerapan oksigen maksimum), toleransi asam laktat tinggi, dan daya dorong jantung.',
                repetition: 'Meningkatkan kecepatan murni, koordinasi saraf-otot (neuromuscular), dan efisiensi biomekanika langkah lari (running economy).',
                speed: 'Meningkatkan kecepatan murni, koordinasi saraf-otot (neuromuscular), dan efisiensi biomekanika langkah lari (running economy).',
                hill: 'Meningkatkan kekuatan dorongan otot tungkai, koordinasi neuromuskular, efisiensi biomekanika lari, dan kekakuan tendon (Repetition / Interval work).',
                hill_repeats: 'Meningkatkan kekuatan dorongan otot tungkai, koordinasi neuromuskular, efisiensi biomekanika lari, dan kekakuan tendon (Repetition / Interval work).',
                strength: 'Memperkuat otot-otot pendukung (core, glutes, hamstrings) untuk meningkatkan stabilitas lari dan mengurangi risiko cedera.',
                rest: 'Memberikan waktu istirahat total bagi serat otot untuk memperbaiki diri dan memulihkan cadangan glikogen tubuh.',
                yoga: 'Meningkatkan fleksibilitas otot, mobilitas sendi, serta melatih kesadaran napas dan ketenangan pikiran.',
                cycling: 'Membangun kapasitas aerobik alternatif (cross-training) tanpa memberikan benturan fisik (impact) pada sendi kaki.',
                race: 'Menguji performa terbaik Anda, menerapkan strategi paceline yang matang, dan menyelesaikan target waktu perlombaan.'
            };
            return goals[t] || 'Membangun kebugaran fisik dan memelihara konsistensi latihan.';
        });

        const workoutEffectText = computed(() => {
            const t = String(detail.type || '').toLowerCase();
            const hints = {
                easy_run: 'Memperbanyak jumlah kapiler darah dan mitokondria pada sel otot, sehingga otot menjadi lebih andal menyerap oksigen.',
                recovery: 'Membuang sisa metabolisme (seperti asam laktat) lebih cepat, meredakan kekakuan otot, dan menurunkan denyut jantung istirahat.',
                run: 'Menjaga keaktifan kapiler darah dan metabolisme aerobik tanpa membebani sistem saraf pusat.',
                long_run: 'Meningkatkan kapasitas penyimpanan glikogen di otot, memperkuat tendon, ligamen, serta otot kaki menghadapi kelelahan jangka panjang.',
                tempo: 'Meningkatkan kemampuan sel otot untuk mendaur ulang asam laktat kembali menjadi energi, menunda sensasi "kaki terbakar" saat pace cepat.',
                tempo_run: 'Meningkatkan kemampuan sel otot untuk mendaur ulang asam laktat kembali menjadi energi, menunda sensasi "kaki terbakar" saat pace cepat.',
                sub_threshold: 'Membangun batas ambang aerobik (LT1) dan efisiensi oksidasi lemak (FatMax) tanpa memproduksi laktat berlebih.',
                threshold: 'Meningkatkan kapasitas ambang laktat (LT2/MLSS) dan toleransi laktat pada ritme balap 10K-Half Marathon.',
                interval: 'Memperbesar volume sekuncup jantung (stroke volume), mempercepat pemulihan denyut jantung (HR recovery), dan merangsang serat otot cepat.',
                repetition: 'Langkah lari terasa lebih ringan dan rileks pada kecepatan tinggi karena refleks otot-saraf menjadi lebih terlatih dan hemat energi.',
                speed: 'Langkah lari terasa lebih ringan dan rileks pada kecepatan tinggi karena refleks otot-saraf menjadi lebih terlatih dan hemat energi.',
                hill: 'Otot tungkai (glutes, quads, calves) lebih kuat dan efisien mentransfer tenaga ke permukaan tanah dengan adaptasi neuromuskular tinggi.',
                hill_repeats: 'Otot tungkai (glutes, quads, calves) lebih kuat dan efisien mentransfer tenaga ke permukaan tanah dengan adaptasi neuromuskular tinggi.',
                strength: 'Meningkatkan kekuatan rekrutmen serat otot, memperbaiki postur berlari agar tegak di kilometer akhir, dan memperkokoh persendian.',
                rest: 'Terjadinya proses superkompensasi di mana otot pulih lebih kuat dibanding kondisi sebelum dirusak oleh latihan berat.',
                yoga: 'Meregangkan otot yang kaku, meredakan ketegangan sistem saraf (simpatik), dan membantu detoksifikasi tubuh.',
                cycling: 'Merangsang sirkulasi jantung tanpa beban impak berat, membantu regenerasi sendi lutut dan pergelangan kaki.',
                race: 'Memberikan stimulus adaptasi maksimal bagi seluruh sistem energi tubuh, sekaligus memperkuat ketangguhan mental pelari.'
            };
            return hints[t] || 'Meningkatkan kesegaran jasmani dan kesiapan adaptasi tubuh untuk sesi latihan berikutnya.';
        });

        const sessionLtGuide = computed(() => {
            let raw = detail.session?.advanced_config || detail.advanced_config || null;
            let cfg = null;
            if (typeof raw === 'string') {
                try { cfg = JSON.parse(raw); } catch(e){}
            } else if (typeof raw === 'object' && raw !== null) {
                cfg = raw;
            }

            let lt1 = cfg?.lt1_pace || null;
            let lt2 = cfg?.lt2_pace || null;
            let rule = cfg?.execution_rule || null;

            // Fallback 1: extract from description if [LT1/LT2 Guide: ...] exists
            if ((!lt1 || !lt2) && detail.description) {
                const match = detail.description.match(/\[LT1\/LT2 Guide:\s*([^\]]+)\]/i);
                if (match) {
                    const content = match[1];
                    const parts = content.split('|').map(p => p.trim());
                    parts.forEach(p => {
                        if (/^Rule:/i.test(p) && !rule) {
                            rule = p.replace(/^Rule:\s*/i, '');
                        } else if (/lt1/i.test(p) && !lt1) {
                            lt1 = p;
                        } else if (/lt2/i.test(p) && !lt2) {
                            lt2 = p;
                        }
                    });
                }
            }

            const titleText = ((detailTitle.value || '') + ' ' + (detail.session?.session_name || '')).toLowerCase();
            const descText = (detail.description || '').toLowerCase();
            const isPm = Boolean(
                titleText.includes('[pm') || titleText.includes('pm dt') || titleText.includes('1b') || titleText.includes('2b') ||
                descText.includes('[pm') || descText.includes('sesi sore') || descText.includes('threshold sore') ||
                descText.includes('sub-lt2 sore') || descText.includes('88-90%') || descText.includes('10k-15k')
            );
            const isAm = Boolean(
                titleText.includes('[am') || titleText.includes('am dt') || titleText.includes('1a') || titleText.includes('2a') ||
                descText.includes('[am') || descText.includes('sesi pagi') || descText.includes('sub-threshold pagi') ||
                descText.includes('sub-lt2 pagi') || descText.includes('85-87%')
            );

            // Fallback 2: For custom / legacy programs without explicit lt1_pace/lt2_pace
            if (!lt1 && !lt2 && !rule) {
                const intervalPace = cfg?.interval?.pace || '';
                if (intervalPace.includes('Sub-LT2 Pagi') || descText.includes('tujuan sesi pagi')) {
                    lt1 = 'LT1 / Sub-Threshold Pagi: Pace HM - 30K | 85-87% Max HR | Laktat 2.0-2.4 mmol/L';
                    rule = 'Pagi = Akumulasi volume sub-threshold. Jangan lewati 87% HR agar sore hari tetap bugar.';
                } else if (intervalPace.includes('Sub-LT2 Sore') || descText.includes('tujuan sesi sore')) {
                    lt2 = 'LT2 / Upper Threshold Sore: Pace 10K - 15K | 88-90% Max HR | Laktat 2.8-3.5 mmol/L (Cap: 3.8 mmol/L)';
                    rule = 'Sore = Upper Threshold (LT2). Repetisi pendek, jeda rapat. Jaga laktat stabil di bawah 3.8 mmol/L.';
                }
            }

            if (lt1 || lt2 || rule) {
                return {
                    lt1,
                    lt2,
                    rule,
                    isPm,
                    isAm,
                    sessionRole: isPm ? 'Sesi Sore (PM - Upper Threshold / LT2)' : (isAm ? 'Sesi Pagi (AM - Sub-Threshold / LT1)' : 'Norwegian Threshold')
                };
            }
            return null;
        });

        const showEventDetail = (info) => {
            resetDetail();
            
            showVdotModal.value = false;
            showFormModal.value = false;
            showRaceModal.value = false;
            showStravaAnalysisModal.value = false;
            
            const props = info.event.extendedProps || {};
            const type = props.type || null;

            if (type === 'program_session') {
                const s = props.session || {};
                detail.session = s;
                detailTitle.value = props.program_title || 'Program Session';
                detail.date = info.event.startStr;
                detail.type = s.type || 'run';
                detail.distance = s.distance || null;
                detail.duration = s.duration || null;
                detail.program_difficulty = props.difficulty || null;
                detail.description = s.description || null;
                detail.status = s.status || 'pending';
                detail.enrollment_id = props.enrollment_id;
                detail.session_day = s.day;
                detail.target_pace = props.target_pace || null;
                detail.strength = s.strength || null;
                detail.workout_structure = s.workout_structure || s.structure_json || s.structure || props.workout_structure || null;
                detail.source = 'program';
                
                if (['strength', 'rest', 'rest_day', 'yoga', 'cycling'].includes(String(detail.type || '').toLowerCase())) {
                    detail.target_pace = null;
                    detail.recommended_pace = null;
                } else {
                    detail.recommended_pace = calculateRecommendedPace(detail.type, detail.distance, detailTitle.value, detail.description);
                }
            } else if (type === 'custom_workout') {
                const w = props.workout || {};
                detailTitle.value = w.type === 'race' ? (w.workout_structure?.race_name || 'Race Event') : 'Custom Workout';
                detail.date = info.event.startStr;
                detail.type = w.type || 'run';
                detail.distance = w.distance || null;
                detail.duration = w.duration || null;
                detail.difficulty = w.difficulty || null;
                detail.description = w.description || null;
                detail.status = w.status || 'pending';
                detail.workout_id = w.id || props.workout_id || null;
                detail.workout_structure = w.workout_structure || null;
                detail.strength = w.strength || w.workout_structure?.strength || null;
                detail.source = 'custom';
                
                if (['strength', 'rest', 'rest_day', 'yoga', 'cycling'].includes(String(detail.type || '').toLowerCase())) {
                    detail.target_pace = null;
                    detail.recommended_pace = null;
                } else {
                    detail.recommended_pace = calculateRecommendedPace(detail.type, detail.distance, detailTitle.value, detail.description);
                }
            } else if (type === 'strava_activity') {
                detailTitle.value = 'Strava Activity';
                detail.date = info.event.startStr;
                detail.type = props.activity_type || 'run';
                detail.distance = props.distance_km || null;
                detail.duration = props.moving_time_s ? Math.round(props.moving_time_s / 60) + ' min' : null;
                detail.status = 'imported';
                detail.source = 'strava';
                detail.description = props.name || null;

                stravaLinkInput.value = props.strava_url || '';
                notesInput.value = 'Imported from Strava sync';

                if (props.strava_activity_id) {
                    loadStravaDetails(props.strava_activity_id);
                }
            } else {
                // Fallback for "empty" or unknown types
                detail.type = props.activity_type || type || 'run';
                detail.date = info.event.startStr;
                detailTitle.value = info.event.title || 'Workout Event';
                detail.description = props.description || null;
                detail.workout_id = props.workout_id || null;
                detail.source = props.workout_id ? 'custom' : (props.enrollment_id ? 'program' : null);
            }
            
            showDetailModal.value = true;
        };

        const showPlanDetail = (plan) => {
            showStravaAnalysisModal.value = false;
            showVdotModal.value = false;
            showFormModal.value = false;
            showRaceModal.value = false;
            detail.session = plan.session || null;
            detail.is_locked = !!plan.is_locked || !!(plan.session && plan.session.is_locked);
            if (plan.is_locked && detail.session) {
                detail.session.is_locked = true;
            }
            detailTitle.value = plan.program_title || 'Program Session';
            detail.date_formatted = plan.date_formatted || null;
            detail.type = plan.activity_type || plan.type; // Use activity_type for custom workouts if available
            detail.distance = plan.distance || null;
            detail.duration = plan.duration || null;
            detail.program_difficulty = plan.program_difficulty || null;
            detail.difficulty = plan.difficulty || null;
            detail.description = plan.description || null;
            detail.status = plan.status || 'pending';
            detail.enrollment_id = plan.enrollment_id;
            detail.session_day = plan.session_day;
            detail.strava_link = plan.strava_link || null;
            detail.notes = plan.notes || null;
            detail.workout_id = plan.workout_id || null;
            detail.workout_structure = plan.workout_structure || null;
            detail.source = plan.source || (plan.enrollment_id ? 'program' : null);
            detail.target_pace = plan.target_pace || null;
            
            // Hide target pace & recommended pace for non-running activities
            if (['strength', 'rest', 'rest_day', 'yoga', 'cycling'].includes(String(detail.type || '').toLowerCase())) {
                detail.target_pace = null;
                detail.recommended_pace = null;
            } else {
                detail.recommended_pace = calculateRecommendedPace(detail.type, detail.distance, detailTitle.value, detail.description);
            }

            detail.coach_feedback = plan.coach_feedback || null;
            detail.coach_rating = plan.coach_rating || null;
            
            // Reset form
            stravaLinkInput.value = plan.strava_link || '';
            notesInput.value = plan.notes || '';
            rpeInput.value = plan.rpe || '';
            feelingInput.value = plan.feeling || '';

            stravaDetailsLoading.value = false;
            stravaDetailsError.value = '';
            detail.strava_metrics = null;
            detail.strava_splits = [];
            detail.strava_laps = [];
            detail.actual_pace = null;

            const stravaId = extractStravaActivityId(detail.strava_link || stravaLinkInput.value);
            if (stravaId) {
                loadStravaDetails(stravaId);
            }

            showDetailModal.value = true;
        };

        const closeDetail = () => {
            destroyStravaChart();
            try {
                resetTimer();
                showGuidedPlayer.value = false;
            } catch (e) {
            }
            detail.is_locked = false;
            if (detail.session) detail.session.is_locked = false;
            showDetailModal.value = false;
        };

        const deleteCustomWorkout = async (workoutId) => {
            if (!workoutId) {
                alert('ID workout tidak ditemukan. Tidak dapat menghapus.');
                return;
            }

            if (!confirm('Hapus aktivitas kustom ini?')) return;
            
            try {
                const res = await fetch(`{{ url('/runner/calendar/custom-workout') }}/${workoutId}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
                    body: JSON.stringify({ _method:'DELETE' })
                });
                const data = await res.json();
                if (data.success || data.ok) {
                    showDetailModal.value = false;
                    if (calendar) calendar.refetchEvents();
                    if (typeof loadPlans === 'function') await loadPlans();
                    if (typeof fetchPlans === 'function') await fetchPlans();
                    if (typeof loadWeeklyVolume === 'function') await loadWeeklyVolume();
                } else {
                    alert(data.error || 'Gagal menghapus aktivitas');
                }
            } catch (e) {
                console.error(e);
                alert('Terjadi kesalahan saat menghapus');
            }
        };

        const deleteProgramSession = async (enrollmentId, sessionDay) => {
            if (!enrollmentId || !sessionDay) {
                alert('Data sesi latihan tidak lengkap. Tidak dapat menghapus.');
                return;
            }

            if (!confirm(`Hapus sesi latihan hari ke-${sessionDay} ini dari kalender Anda?`)) return;

            try {
                const res = await fetch(`{{ url('/runner/calendar/program-session') }}/${enrollmentId}/${sessionDay}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json', 'Content-Type': 'application/json' },
                    body: JSON.stringify({ _method: 'DELETE' })
                });
                const data = await res.json();
                if (data.success || data.ok) {
                    showDetailModal.value = false;
                    if (calendar) calendar.refetchEvents();
                    if (typeof loadPlans === 'function') await loadPlans();
                    if (typeof fetchPlans === 'function') await fetchPlans();
                    if (typeof loadWeeklyVolume === 'function') await loadWeeklyVolume();
                } else {
                    alert(data.message || data.error || 'Gagal menghapus sesi latihan');
                }
            } catch (e) {
                console.error(e);
                alert('Terjadi kesalahan saat menghapus sesi latihan');
            }
        };

        const deleteWorkout = async (item) => {
            if (!item) return;

            if (item.source === 'custom' || item.workout_id) {
                await deleteCustomWorkout(item.workout_id);
                return;
            }

            if (item.enrollment_id && item.session_day) {
                await deleteProgramSession(item.enrollment_id, item.session_day);
                return;
            }

            alert('Tidak dapat mengidentifikasi workout yang akan dihapus.');
        };

        const updateSessionStatus = async (plan, status, stravaLink = null, notes = null, rpe = null, feeling = null) => {
            console.log('updateSessionStatus plan:', plan);
            try {
                const payload = { status };
                
                // Enhanced logic for identifying custom vs program session
                if (plan.enrollment_id) {
                     payload.enrollment_id = plan.enrollment_id;
                     payload.session_day = plan.session_day;
                } else if (plan.type === 'custom_workout' || (plan.id && String(plan.id).startsWith('custom_')) || plan.workout_id) {
                    payload.workout_id = plan.workout_id || (plan.id ? String(plan.id).replace('custom_', '') : null);
                }

                if (stravaLink && stravaLink.trim()) payload.strava_link = stravaLink.trim();
                if (notes && notes.trim()) payload.notes = notes.trim();
                if (rpe) payload.rpe = rpe;
                if (feeling) payload.feeling = feeling;
                
                console.log('Sending payload:', payload);

                const res = await fetch(`{{ route('runner.calendar.update-session-status') }}`, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json', 'Content-Type':'application/json' },
                    body: JSON.stringify(payload)
                });
                
                const data = await res.json();
                
                if (!res.ok) {
                    console.error('Error response:', data);
                    let errorMsg = data.message || 'Validation failed';
                    if (data.errors) {
                        errorMsg += '\n' + Object.values(data.errors).flat().join('\n');
                    }
                    alert('Error: ' + errorMsg);
                    return false;
                }

                if (data.success) {
                    // Update local state if detail modal is open
                    if (showDetailModal.value) {
                        // Check match (simple check since we often operate on detail itself)
                        const isSamePlan = (plan.enrollment_id && detail.enrollment_id === plan.enrollment_id && detail.session_day === plan.session_day) ||
                                         (plan.workout_id && detail.workout_id === plan.workout_id) ||
                                         (plan.id === detail.id);

                        if (isSamePlan) {
                            detail.status = status;
                            if (status !== 'completed') {
                                detail.completed_at = null;
                            }
                            if (data && data.tracking && data.tracking.completed_at) {
                                detail.completed_at = data.tracking.completed_at;
                            } else if (status === 'completed') {
                                detail.completed_at = new Date().toISOString();
                            }
                            if (stravaLink) detail.strava_link = stravaLink;
                            if (notes) detail.notes = notes;
                            if (status === 'completed') showDetailModal.value = false;
                        }
                    }
                    await loadPlans();
                    if (calendar) calendar.refetchEvents();
                    return true;
                } else {
                     alert(data.message || 'Failed to update status');
                     return false;
                }
            } catch (e) {
                console.error('Exception:', e);
                alert('An error occurred: ' + e.message);
                return false;
            }
        };

        const finishActivityWithLink = async () => {
            const link = String(stravaLinkInput.value || '').trim();
            await updateSessionStatus(detail, 'completed', link || null, notesInput.value, rpeInput.value, feelingInput.value);
        };

        const deleteEnrollment = async (enrollmentId, isPermanent = false) => {
            const confirmMsg = isPermanent
                ? 'Apakah Anda yakin ingin menghapus program ini secara PERMANEN? Data tidak dapat dikembalikan.'
                : 'Apakah Anda yakin ingin menghapus program ini? Program akan dipindahkan ke History.';
            if(!confirm(confirmMsg)) return;

            try {
                const url = `{{ url('/runner/calendar/enrollment') }}/${enrollmentId}/delete${isPermanent ? '?permanent=true' : ''}`;
                const res = await fetch(url, {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept':'application/json' }
                });
                const data = await res.json();
                if (data.success) {
                    window.location.reload();
                } else {
                    alert(data.message || 'Gagal menghapus program');
                }
            } catch (e) {
                alert('Terjadi kesalahan saat menghapus program');
            }
        };

        const dayName = (d) => {
            const names = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
            const idx = new Date(d).getDay();
            return names[idx] || 'Day';
        };
        const statusText = (s) => (s==='completed' || s==='imported') ? 'Finished' : (s==='started' ? 'On Progress' : 'UNFINISHED');
        const statusClass = (s) => (s==='completed' || s==='imported') ? 'text-green-400' : (s==='started' ? 'text-yellow-400' : 'text-red-400');
        const activityLabel = (t) => {
            if (!t) return 'Running';
            const clean = String(t).toLowerCase().trim();
            const map = {
                running: 'Running',
                run: 'Run',
                easy_run: 'Easy Run', 
                interval: 'Interval',
                tempo: 'Tempo',
                tempo_run: 'Tempo Run',
                threshold: 'Threshold (LT2)',
                sub_threshold: 'Sub-Threshold (LT1)',
                lt1: 'LT1 Sub-Threshold',
                lt2: 'LT2 Threshold',
                long_run: 'Long Run',
                recovery: 'Recovery',
                repetition: 'Repetition',
                hill: 'Repetition / Hill Repeats',
                hill_repeats: 'Repetition / Hill Repeats',
                yoga: 'Yoga',
                cycling: 'Cycling',
                rest: 'Rest',
                strength: 'Strength',
                race: 'Race'
            };
            if (map[clean]) return map[clean];
            return t.split(/[_-]/).map(w => w.charAt(0).toUpperCase() + w.slice(1)).join(' ');
        };
        const formatDate = (d) => { try { const dt = new Date(d); return dt.toLocaleDateString('id-ID', { day:'2-digit', month:'short', year:'numeric' }); } catch { return d; } };

        const chatCoach = (coach) => {
            try {
                if (window.openChat && coach) {
                    window.openChat(coach.id, coach.name || 'Coach', coach.avatar || null, "Hai Coach saya butuh bantuan");
                    return;
                }
            } catch(e){}
            if (coach) {
                window.location.href = `{{ url('/chat') }}/${coach.id}`;
            }
        };

        setFilter('unfinished');
        loadPlans();
        loadWeeklyVolume();
        
        onMounted(() => {
            console.log('[RunnerCalendar] onMounted');

            // Adaptive Run Intelligence: fetch status latihan ASAP
            // Non-blocking: fetch async, popup auto-open jika has_active_program
            fetchTrainingStatus().catch(err => console.warn('[RunnerCalendar] Adaptive training status skipped', err));

            try {
                initCalendar();
                console.log('[RunnerCalendar] initCalendar done');
            } catch (e) {
                agendaLoading.value = false;
                agendaError.value = true;
                console.error('[RunnerCalendar] initCalendar failed', e);
            }

            // Auto-open Strava analysis modal if hash is present
            if (window.location.hash === '#strava-analysis') {
                openStravaAnalysisModal();
                // Clear the hash so it doesn't reopen on refresh if not intended
                history.replaceState(null, null, ' ');
            }

            // Auto-open applyProgram modal if apply_enrollment or activate_program is in URL
            try {
                const urlParams = new URLSearchParams(window.location.search);
                const targetEnrollmentId = urlParams.get('apply_enrollment') || urlParams.get('activate_program');
                if (targetEnrollmentId) {
                    const eid = parseInt(targetEnrollmentId, 10);
                    if (eid) {
                        setTimeout(() => {
                            applyProgram(eid);
                        }, 350);
                    }
                }
            } catch (e) {
                console.warn('[RunnerCalendar] Error auto-triggering applyProgram', e);
            }

            try {
                nextTick(() => {
                    const plansEl = document.getElementById('runner-plans-section');
                    const calEl = document.getElementById('runner-calendar-section') || document.getElementById('calendar');
                    if (!plansEl || !calEl) return;

                    const obs = new IntersectionObserver((entries) => {
                        const calEntry = entries.find(e => e.target === calEl);
                        if (calEntry && calEntry.isIntersecting) {
                            activeDock.value = 'calendar';
                        } else {
                            activeDock.value = 'today';
                        }
                    }, { threshold: 0.25 });

                    obs.observe(calEl);
                    obs.observe(plansEl);
                });
            } catch (e) {
            }

            window.addEventListener('open-strava-detail', (e) => {
                const data = e.detail;
                if (data && data.id) {
                    showStravaAnalysisModal.value = false;
                    showVdotModal.value = false;
                    showFormModal.value = false;
                    showRaceModal.value = false;
                    
                    detailTitle.value = data.name || 'Strava Activity';
                    detail.type = 'strava_activity';
                    detail.description = data.name || null;
                    detail.strava_activity_id = data.id;
                    detail.date = data.date || null;
                    
                    stravaDetailsLoading.value = false;
                    stravaDetailsError.value = '';
                    detail.strava_metrics = null;
                    detail.strava_splits = [];
                    detail.strava_laps = [];
                    detail.actual_pace = null;
                    detail.ai_analysis = null;

                    loadStravaDetails(data.id);
                    showDetailModal.value = true;
                }
            });
        });

        // Strava AI Analysis (Strava MCP) State
        const showStravaAnalysisModal = ref(false);
        const stravaAnalysisLoading = ref(false);
        const stravaAnalysisRange = ref('14');
        const stravaAnalysisResult = ref(null);
        const straCustomStartDate = ref(new Date(Date.now() - 14 * 24 * 60 * 60 * 1000).toISOString().slice(0,10));
        const straCustomEndDate = ref(new Date().toISOString().slice(0,10));
        const stravaStatus = ref(null); // { strava_connected, last_sync, total_activities }
        const stravaStatusLoading = ref(false);

        const checkStravaStatus = async () => {
            stravaStatusLoading.value = true;
            try {
                const res = await fetch('{{ route("runner.strava.analysis.status") }}', {
                    headers: { 'Accept': 'application/json' }
                });
                stravaStatus.value = await res.json();
            } catch (e) {
                console.error('Failed to check Strava status', e);
                stravaStatus.value = { strava_connected: false, total_activities: 0 };
            } finally {
                stravaStatusLoading.value = false;
            }
        };

        const openStravaAnalysisModal = async () => {
            showDetailModal.value = false;
            showVdotModal.value = false;
            showFormModal.value = false;
            showRaceModal.value = false;
            showStravaAnalysisModal.value = true;
            stravaAnalysisResult.value = null;
            stravaAnalysisLoading.value = false;
            // Check Strava connection status in background
            await checkStravaStatus();
        };

        const connectStravaFirst = () => {
            window.location.href = '{{ route("runner.strava.connect") }}';
        };

        const syncStravaFirst = async () => {
            stravaStatusLoading.value = true;
            try {
                const res = await fetch('{{ route("runner.strava.sync") }}', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }
                });
                const data = await res.json();
                if (data.success) {
                    showNotification(`Strava sync berhasil! ${data.imported || 0} aktivitas baru diimport.`, 'success');
                    await checkStravaStatus(); // Refresh status
                } else {
                    if (confirm(data.message + '\nHubungkan akun Strava sekarang?')) {
                        connectStravaFirst();
                    }
                }
            } catch (e) {
                console.error(e);
                alert('Gagal sync Strava.');
            } finally {
                stravaStatusLoading.value = false;
            }
        };

        const runStravaAnalysis = async () => {
            stravaAnalysisLoading.value = true;
            try {
                const payload = {
                    range: stravaAnalysisRange.value,
                    start_date: stravaAnalysisRange.value === 'custom' ? straCustomStartDate.value : null,
                    end_date: stravaAnalysisRange.value === 'custom' ? straCustomEndDate.value : null,
                };
                const res = await fetch('{{ route("runner.strava.analyze") }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'Accept': 'application/json',
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });
                const data = await res.json();
                if (data.success) {
                    stravaAnalysisResult.value = data;
                } else if (data.needs_connect) {
                    if (confirm(data.message + '\n\nHubungkan Strava sekarang?')) {
                        connectStravaFirst();
                    }
                } else if (data.needs_sync) {
                    if (confirm(data.message + '\n\nSync data Strava sekarang?')) {
                        await syncStravaFirst();
                    }
                } else {
                    alert(data.message || 'Gagal menganalisis data Strava.');
                }
            } catch (err) {
                console.error(err);
                alert('Terjadi kesalahan saat menghubungi server.');
            } finally {
                stravaAnalysisLoading.value = false;
            }
        };

        const applyAnalysisToGenerator = () => {
            if (!stravaAnalysisResult.value || !stravaAnalysisResult.value.autofill_params) return;
            const params = stravaAnalysisResult.value.autofill_params;
            
            // Prefill VDOT Form
            vdotForm.weekly_mileage = params.weekly_mileage || 20;
            vdotForm.training_frequency = params.training_frequency || 3;
            if (params.vdot) {
                trainingProfile.value.vdot = params.vdot;
            }
            
            vdotForm.race_distance = '5k';
            vdotForm.race_time = '';
            
            // Close analysis modal and open generator modal
            showStravaAnalysisModal.value = false;
            showVdotModal.value = true;
            
            showNotification(`AI Coach memuat parameter ke generator! VDOT: ${params.vdot}, Mileage: ${params.weekly_mileage} km/minggu`, 'success');
        };

        const parseMarkdown = (text) => {
            if (!text) return '';
            
            // Escape HTML
            let html = text
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;');

            // Headers
            html = html.replace(/^### (.*?)$/gm, '<h4 class="text-xs font-bold text-purple-400 uppercase tracking-widest mt-6 mb-3 first:mt-0 pb-1.5 border-b border-slate-800/80 flex items-center gap-2">$1</h4>');

            // Bullet lists
            html = html.replace(/^[-*] (.*?)$/gm, '<li class="ml-4 list-disc text-slate-300 mb-2 leading-relaxed">$1</li>');

            // Bold text with cool styling (badge/pill style for key metrics)
            html = html.replace(/\*\*(.*?)\*\*/g, '<strong class="font-bold text-white bg-purple-950/30 border border-purple-500/20 px-1.5 py-0.5 rounded-md text-xs">$1</strong>');

            // Paragraphs & line breaks
            const blocks = html.split(/\n\n+/);
            const processed = blocks.map(block => {
                const trimmed = block.trim();
                if (trimmed.startsWith('<h4') || trimmed.startsWith('<li')) {
                    return trimmed;
                }
                return `<p class="text-slate-300 text-sm leading-relaxed mb-4">${trimmed.replace(/\n/g, '<br>')}</p>`;
            });

            return processed.join('');
        };

        const exportCalendar = async (type) => {
            if (isExporting.value) return;

            const list = plans.value || [];
            if (list.length === 0) {
                alert('Tidak ada data program aktif untuk diekspor.');
                return;
            }

            isExporting.value = true;
            exportType.value = type;
            exportProgressText.value = type === 'image' ? 'Menyiapkan gambar...' : 'Menyiapkan dokumen PDF...';

            // Allow Vue to render the loading state on the button
            await new Promise(resolve => setTimeout(resolve, 50));

            const activeEnrollment = enrollments.value?.find(e => e.status === 'active');
            const programTitle = activeEnrollment?.program?.title || 'Program Latihan';
            const runnerName = '{{ auth()->user()->name }}';
            const sortedPlans = [...list].sort((a, b) => new Date(a.date) - new Date(b.date));

            // Optimized scale 1.5: 44% of scale 2.0 pixels, cutting RAM and rendering time in half
            const opt = {
                useCORS: true,
                allowTaint: true,
                backgroundColor: '#0b1220',
                scale: 1.5,
                logging: false
            };

            const getRowHtml = (plan, globalIdx) => {
                const dateObj = new Date(plan.date);
                const dateStr = dateObj.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
                const dayStr = dateObj.toLocaleDateString('id-ID', { weekday: 'long' });
                
                const desc = plan.description || plan.program_title || plan.title;
                const title = desc ? desc.split('\n')[0] : 'Sesi Latihan';
                const wType = plan.type || 'Workout';
                const target = plan.distance ? `${plan.distance} km` : (plan.duration || '-');
                
                let statusTextStr = 'Pending';
                let statusBg = '#33415515';
                let statusColor = '#94a3b8';
                if (plan.status === 'completed' || plan.status === 'imported') {
                    statusTextStr = 'Selesai';
                    statusBg = '#10b98115';
                    statusColor = '#10b981';
                } else if (plan.status === 'started') {
                    statusTextStr = 'Mulai';
                    statusBg = '#eab30815';
                    statusColor = '#eab308';
                } else if (plan.status === 'missed') {
                    statusTextStr = 'Missed';
                    statusBg = '#ef444415';
                    statusColor = '#ef4444';
                }

                let typeColor = '#3b82f6';
                if (wType.toLowerCase().includes('easy') || wType.toLowerCase().includes('recovery')) typeColor = '#10b981';
                else if (wType.toLowerCase().includes('tempo') || wType.toLowerCase().includes('threshold')) typeColor = '#f97316';
                else if (wType.toLowerCase().includes('interval') || wType.toLowerCase().includes('speed')) typeColor = '#ef4444';
                else if (wType.toLowerCase().includes('long')) typeColor = '#6366f1';
                else if (wType.toLowerCase().includes('rest')) typeColor = '#64748b';

                return `
                    <tr style="border-bottom: 1px solid #1e293b;">
                        <td style="padding: 10px 8px; font-size: 11px; color: #64748b; font-family: monospace;">${globalIdx + 1}</td>
                        <td style="padding: 10px 8px; font-size: 11px; font-weight: bold; color: #ccff00;">${dayStr}</td>
                        <td style="padding: 10px 8px; font-size: 11px; color: #cbd5e1;">${dateStr}</td>
                        <td style="padding: 10px 8px; font-size: 11px; font-weight: bold; color: #ffffff;">
                            ${title}
                            <span style="display: inline-block; font-size: 9px; font-weight: bold; text-transform: uppercase; padding: 2px 6px; border-radius: 4px; background-color: ${typeColor}15; color: ${typeColor}; border: 1px solid ${typeColor}30; margin-left: 8px;">
                                ${wType}
                            </span>
                        </td>
                        <td style="padding: 10px 8px; font-size: 11px; font-weight: bold; color: #ccff00; text-align: center;">${target}</td>
                        <td style="padding: 10px 8px; text-align: center;">
                            <span style="display: inline-block; font-size: 9px; font-weight: bold; text-transform: uppercase; padding: 2px 8px; border-radius: 4px; background-color: ${statusBg}; color: ${statusColor}; border: 1px solid ${statusColor}30;">
                                ${statusTextStr}
                            </span>
                        </td>
                    </tr>
                `;
            };

            const getTableHeaderHtml = () => `
                <table style="width: 100%; border-collapse: collapse; text-align: left;">
                    <thead>
                        <tr style="border-bottom: 2px solid #334155; color: #94a3b8; font-size: 11px; text-transform: uppercase; letter-spacing: 1px;">
                            <th style="padding: 10px 8px; width: 40px;">No</th>
                            <th style="padding: 10px 8px; width: 100px;">Hari</th>
                            <th style="padding: 10px 8px; width: 110px;">Tanggal</th>
                            <th style="padding: 10px 8px;">Detail Latihan</th>
                            <th style="padding: 10px 8px; width: 90px; text-align: center;">Target</th>
                            <th style="padding: 10px 8px; width: 90px; text-align: center;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
            `;

            // Daniels Pace Formula helper for pace guide
            const calculateDanielsPaces = (vdot) => {
                const a = 0.000104;
                const b = 0.182258;
                const c = -4.6 - vdot;
                const vVO2max = (-b + Math.sqrt(Math.pow(b, 2) - 4 * a * c)) / (2 * a);
                return {
                    E: 1000 / (vVO2max * 0.70),
                    E_high: 1000 / (vVO2max * 0.72),
                    E_low: 1000 / (vVO2max * 0.66),
                    LT1: 1000 / (vVO2max * 0.75),
                    M: 1000 / (vVO2max * 0.82),
                    T: 1000 / (vVO2max * 0.88),
                    LT2: 1000 / (vVO2max * 0.88),
                    I: 1000 / (vVO2max * 0.97),
                    R: 1000 / (vVO2max * 1.05),
                };
            };

            const formatPaceVal = (minPerKm) => {
                if (!minPerKm || isNaN(minPerKm)) return '-';
                const m = Math.floor(minPerKm);
                const s = Math.round((minPerKm - m) * 60);
                return `${m}:${s.toString().padStart(2, '0')}`;
            };

            const formatSplitSec = (sec) => {
                const s = Math.round(sec);
                if (s >= 60) {
                    const m = Math.floor(s / 60);
                    const rem = s % 60;
                    return `${m}:${rem.toString().padStart(2, '0')}`;
                }
                return `${s}s`;
            };

            const getPaceGuideHtml = () => {
                let paces = trainingProfile.value?.paces || null;
                let vdotVal = trainingProfile.value?.vdot || adaptiveStatus.active_vdot || adaptiveStatus.current_vdot || null;

                if (!vdotVal && activeEnrollment?.program?.title) {
                    const match = activeEnrollment.program.title.match(/vdot\s*([0-9]+(?:\.[0-9]+)?)/i);
                    if (match) vdotVal = parseFloat(match[1]);
                }

                if ((!paces || !paces.E) && vdotVal) {
                    paces = calculateDanielsPaces(Number(vdotVal));
                } else if (!paces || !paces.E) {
                    paces = calculateDanielsPaces(40);
                    vdotVal = 40;
                }

                const track = trainingProfile.value?.track_times || {};

                const recoveryPaceStr = paces.E_low ? `> ${formatPaceVal(paces.E_low)} /km` : (paces.E ? `> ${formatPaceVal(paces.E * 1.08)} /km` : '-');
                const easyPaceStr = (paces.E_high && paces.E_low) ? `${formatPaceVal(paces.E_high)} - ${formatPaceVal(paces.E_low)} /km` : (paces.E ? `${formatPaceVal(paces.E)} /km` : '-');
                const marathonPaceStr = paces.M ? `${formatPaceVal(paces.M)} /km` : (paces.E ? `${formatPaceVal(paces.E * 0.88)} /km` : '-');
                const thresholdPaceStr = paces.T ? `${formatPaceVal(paces.T)} /km` : (paces.E ? `${formatPaceVal(paces.E * 0.82)} /km` : '-');
                
                const interval1kPaceStr = paces.I ? `${formatPaceVal(paces.I)} /km` : '-';
                const split1k = track['1000m']?.I || (paces.I ? formatPaceVal(paces.I) : '-');
                
                const repPaceStr = paces.R ? `${formatPaceVal(paces.R)} /km` : '-';
                const split400 = track['400m']?.R || (paces.R ? formatSplitSec(0.4 * paces.R * 60) : '-');
                const split200 = track['200m']?.R || (paces.R ? formatSplitSec(0.2 * paces.R * 60) : '-');

                const vdotBadge = vdotVal ? `(VDOT ${Number(vdotVal).toFixed(1)})` : '';

                return `
                    <div style="background-color: #0d1527; border: 1px solid #1e293b; border-radius: 8px; padding: 10px 12px; margin-bottom: 16px;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; border-bottom: 1px solid #1e293b; padding-bottom: 6px;">
                            <div style="font-size: 11px; font-weight: 800; color: #ccff00; text-transform: uppercase; letter-spacing: 0.5px; font-family: monospace;">
                                PANDUAN PACE LATIHAN PERSONAL ${vdotBadge}
                            </div>
                            <div style="font-size: 9px; color: #94a3b8; font-family: monospace;">
                                Formula Jack Daniels VDOT
                            </div>
                        </div>

                        <table style="width: 100%; border-collapse: separate; border-spacing: 6px; text-align: left;">
                            <tr>
                                <td style="width: 33.33%; background-color: #121c2e; border: 1px solid #1e293b; border-left: 3px solid #38bdf8; border-radius: 6px; padding: 6px 8px; vertical-align: top;">
                                    <div style="font-size: 9px; font-weight: 700; color: #94a3b8; text-transform: uppercase; font-family: monospace;">1. Recovery Pace</div>
                                    <div style="font-size: 12px; font-weight: 800; color: #ffffff; font-family: monospace; margin: 2px 0;">${recoveryPaceStr}</div>
                                    <div style="font-size: 9px; color: #64748b;">Pemulihan santai & regenerasi</div>
                                </td>
                                <td style="width: 33.33%; background-color: #121c2e; border: 1px solid #1e293b; border-left: 3px solid #10b981; border-radius: 6px; padding: 6px 8px; vertical-align: top;">
                                    <div style="font-size: 9px; font-weight: 700; color: #94a3b8; text-transform: uppercase; font-family: monospace;">2. Easy (E) Pace</div>
                                    <div style="font-size: 12px; font-weight: 800; color: #ffffff; font-family: monospace; margin: 2px 0;">${easyPaceStr}</div>
                                    <div style="font-size: 9px; color: #64748b;">Aerobic base (&lt; LT1) & long run</div>
                                </td>
                                <td style="width: 33.33%; background-color: #121c2e; border: 1px solid #1e293b; border-left: 3px solid #60a5fa; border-radius: 6px; padding: 6px 8px; vertical-align: top;">
                                    <div style="font-size: 9px; font-weight: 700; color: #94a3b8; text-transform: uppercase; font-family: monospace;">3. Marathon / Tempo (M)</div>
                                    <div style="font-size: 12px; font-weight: 800; color: #ffffff; font-family: monospace; margin: 2px 0;">${marathonPaceStr}</div>
                                    <div style="font-size: 9px; color: #64748b;">Steady race pace & stamina</div>
                                </td>
                            </tr>
                            <tr>
                                <td style="width: 33.33%; background-color: #121c2e; border: 1px solid #1e293b; border-left: 3px solid #f59e0b; border-radius: 6px; padding: 6px 8px; vertical-align: top;">
                                    <div style="font-size: 9px; font-weight: 700; color: #94a3b8; text-transform: uppercase; font-family: monospace;">4. LT2 / Threshold (T)</div>
                                    <div style="font-size: 12px; font-weight: 800; color: #ffffff; font-family: monospace; margin: 2px 0;">${thresholdPaceStr}</div>
                                    <div style="font-size: 9px; color: #64748b;">Ambang laktat / MLSS (~4.0 mmol/L)</div>
                                </td>
                                <td style="width: 33.33%; background-color: #121c2e; border: 1px solid #1e293b; border-left: 3px solid #fb923c; border-radius: 6px; padding: 6px 8px; vertical-align: top;">
                                    <div style="font-size: 9px; font-weight: 700; color: #94a3b8; text-transform: uppercase; font-family: monospace;">5. Interval 1K (I Pace)</div>
                                    <div style="font-size: 12px; font-weight: 800; color: #ffffff; font-family: monospace; margin: 2px 0;">${interval1kPaceStr}</div>
                                    <div style="font-size: 9px; color: #ccff00; font-family: monospace;">Target 1000m: ${split1k}</div>
                                </td>
                                <td style="width: 33.33%; background-color: #121c2e; border: 1px solid #1e293b; border-left: 3px solid #f87171; border-radius: 6px; padding: 6px 8px; vertical-align: top;">
                                    <div style="font-size: 9px; font-weight: 700; color: #94a3b8; text-transform: uppercase; font-family: monospace;">6. Interval Pendek (R Pace)</div>
                                    <div style="font-size: 12px; font-weight: 800; color: #ffffff; font-family: monospace; margin: 2px 0;">${repPaceStr}</div>
                                    <div style="font-size: 9px; color: #ccff00; font-family: monospace;">400m: ${split400} | 200m: ${split200}</div>
                                </td>
                            </tr>
                        </table>
                    </div>
                `;
            };

            try {
                if (type === 'image') {
                    exportProgressText.value = 'Merender gambar...';
                    await new Promise(r => setTimeout(r, 40));

                    const container = document.createElement('div');
                    container.style.position = 'absolute';
                    container.style.left = '-9999px';
                    container.style.top = '-9999px';
                    container.style.width = '800px';
                    container.style.padding = '35px';
                    container.style.backgroundColor = '#0b1220';
                    container.style.color = '#e2e8f0';
                    container.style.fontFamily = 'system-ui, -apple-system, sans-serif';

                    const headerHtml = `
                        <div style="border-bottom: 2px solid #ccff00; padding-bottom: 15px; margin-bottom: 18px; display: flex; justify-content: space-between; align-items: flex-end;">
                            <div>
                                <h1 style="color: #ffffff; font-size: 22px; font-weight: 900; margin: 0; text-transform: uppercase; font-style: italic;">Ruang Lari</h1>
                                <p style="color: #94a3b8; font-size: 10px; margin: 4px 0 0 0; text-transform: uppercase; letter-spacing: 2px;">Rencana Program Latihan</p>
                            </div>
                            <div style="text-align: right;">
                                <h3 style="color: #ccff00; font-size: 13px; font-weight: 800; margin: 0;">${programTitle}</h3>
                                <p style="color: #94a3b8; font-size: 10px; margin: 2px 0 0 0;">Runner: ${runnerName}</p>
                            </div>
                        </div>
                    `;

                    let tableRows = '';
                    sortedPlans.forEach((plan, idx) => {
                        tableRows += getRowHtml(plan, idx);
                    });

                    container.innerHTML = headerHtml + getPaceGuideHtml() + getTableHeaderHtml() + tableRows + '</tbody></table>';
                    document.body.appendChild(container);

                    try {
                        const canvas = await html2canvas(container, opt);
                        const imgData = canvas.toDataURL('image/png');
                        const link = document.createElement('a');
                        link.download = `kalender-latihan-${programTitle.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.png`;
                        link.href = imgData;
                        link.click();
                    } finally {
                        if (document.body.contains(container)) document.body.removeChild(container);
                    }

                } else if (type === 'pdf') {
                    // Page 1 contains Pace Guide + 14 rows, subsequent pages contain 18 rows
                    const firstPageRows = 14;
                    const otherPageRows = 18;
                    let totalPages = 1;
                    if (sortedPlans.length > firstPageRows) {
                        totalPages = 1 + Math.ceil((sortedPlans.length - firstPageRows) / otherPageRows);
                    }

                    const { jsPDF } = window.jspdf;
                    const pdf = new jsPDF('p', 'mm', 'a4');
                    const imgWidth = 190;

                    for (let i = 0; i < totalPages; i++) {
                        exportProgressText.value = `Merender Hal. ${i + 1} dari ${totalPages}...`;
                        await new Promise(r => setTimeout(r, 40));

                        const isFirstPage = (i === 0);
                        let startIdx, endIdx;
                        if (isFirstPage) {
                            startIdx = 0;
                            endIdx = Math.min(firstPageRows, sortedPlans.length);
                        } else {
                            startIdx = firstPageRows + (i - 1) * otherPageRows;
                            endIdx = Math.min(startIdx + otherPageRows, sortedPlans.length);
                        }
                        const pagePlans = sortedPlans.slice(startIdx, endIdx);

                        const container = document.createElement('div');
                        container.style.position = 'absolute';
                        container.style.left = '-9999px';
                        container.style.top = '-9999px';
                        container.style.width = '800px';
                        container.style.height = '1120px';
                        container.style.padding = '35px';
                        container.style.backgroundColor = '#0b1220';
                        container.style.color = '#e2e8f0';
                        container.style.fontFamily = 'system-ui, -apple-system, sans-serif';
                        container.style.boxSizing = 'border-box';
                        container.style.display = 'flex';
                        container.style.flexDirection = 'column';

                        const headerHtml = `
                            <div style="border-bottom: 2px solid #ccff00; padding-bottom: 12px; margin-bottom: 14px; display: flex; justify-content: space-between; align-items: flex-end;">
                                <div>
                                    <h1 style="color: #ffffff; font-size: 22px; font-weight: 900; margin: 0; text-transform: uppercase; font-style: italic;">Ruang Lari</h1>
                                    <p style="color: #94a3b8; font-size: 10px; margin: 3px 0 0 0; text-transform: uppercase; letter-spacing: 2px;">Rencana Program Latihan</p>
                                </div>
                                <div style="text-align: right;">
                                    <h3 style="color: #ccff00; font-size: 13px; font-weight: 800; margin: 0;">${programTitle}</h3>
                                    <p style="color: #94a3b8; font-size: 10px; margin: 2px 0 0 0;">Halaman ${i + 1} dari ${totalPages}</p>
                                </div>
                            </div>
                        `;

                        let tableRows = '';
                        pagePlans.forEach((plan, localIdx) => {
                            tableRows += getRowHtml(plan, startIdx + localIdx);
                        });

                        const paceGuideSection = isFirstPage ? getPaceGuideHtml() : '';
                        container.innerHTML = headerHtml + paceGuideSection + getTableHeaderHtml() + tableRows + '</tbody></table>';

                        const footerDiv = document.createElement('div');
                        footerDiv.style.marginTop = 'auto';
                        footerDiv.style.paddingTop = '12px';
                        footerDiv.style.borderTop = '1px solid #1e293b';
                        footerDiv.style.display = 'flex';
                        footerDiv.style.justifyContent = 'space-between';
                        footerDiv.style.fontSize = '10px';
                        footerDiv.style.color = '#64748b';
                        footerDiv.innerHTML = `
                            <span>Runner: ${runnerName}</span>
                            <span>Generated via Ruang Lari</span>
                        `;
                        container.appendChild(footerDiv);

                        document.body.appendChild(container);
                        try {
                            const canvas = await html2canvas(container, opt);
                            const imgData = canvas.toDataURL('image/jpeg', 0.90);
                            if (i > 0) pdf.addPage();
                            pdf.addImage(imgData, 'JPEG', 10, 8.5, imgWidth, 280, undefined, 'FAST');
                        } finally {
                            if (document.body.contains(container)) document.body.removeChild(container);
                        }
                    }

                    exportProgressText.value = 'Menyimpan file PDF...';
                    await new Promise(r => setTimeout(r, 40));
                    pdf.save(`kalender-latihan-${programTitle.toLowerCase().replace(/[^a-z0-9]+/g, '-')}.pdf`);
                }
            } catch (err) {
                console.error('Export failed:', err);
                alert('Gagal mengekspor: ' + (err.message || 'Terjadi kesalahan sistem.'));
            } finally {
                isExporting.value = false;
                exportType.value = null;
                exportProgressText.value = '';
            }
        };

        return { agendaMode, agendaWeek, agendaLoading, agendaError, setAgendaMode, moveAgenda,
            openForm, showEventDetail, retryAgenda,
            filter, plans, plansLoading, enrollments, programBag, setFilter, dayName, statusText, statusClass, activityLabel, formatDate,
            showDetailModal, detail, detailTitle, closeDetail, deleteCustomWorkout, deleteProgramSession, deleteWorkout, exportCalendar, isExporting, exportType, exportProgressText,
            showFormModal, form, openFormForToday, closeForm, saveCustomWorkout, showPlanDetail, updateSessionStatus, deleteEnrollment,
            resetPlan, applyProgram, showVdotModal, openVdotModal, vdotForm, vdotLoading, generateVdot, resetPlanList,
            trainingProfile, formatPace, showPbModal, openPbModal, pbForm, pbLoading, updatePb, bagTab, cancelledPrograms, restoreProgram,
            stravaLinkInput, notesInput, rpeInput, feelingInput, showFinishForm, finishActivityWithLink, profileTab, chatCoach,
            aiCoachSummary, aiCoachCues, workoutGoalText, workoutEffectText, sessionLtGuide, guidedSteps, guidedStepsDoneCount, guidedStepsProgressPct, guidedStepChecked, toggleGuidedStep,
            addStep, removeStep, moveStep, calculateTotalDistance, syncTraining, syncLoading, isSyncingStrava, syncStrava, weeklyVolume, maxVolume,
            assetStorage, assetProfile, runnerUrl, chatUrl,
            showRaceModal, raceForm, openRaceForm, saveRace, setRaceDist,
            showWeeklyTargetModal, weeklyTargetForm, weeklyTargetLoading, updateWeeklyTarget,
            openWeeklyTargetModal, isWeeklyTargetAuto, autoTargetKm, currentTargetDisplay, currentWeekSummary,
            ruangLariEvents, loadingEvents, onSelectRuangLariEvent, eventSearchQuery, showEventDropdown, filteredEvents, selectRuangLariEvent,
            stravaDetailsLoading, stravaDetailsError, formatSeconds, displayPace, primaryMetricValue, primaryMetricUnit, statusDotClass,
            aiAnalysisLoading, aiAnalysisError, loadAiWorkoutAnalysis,
            showRescheduleModal, rescheduleTarget, rescheduleForm, rescheduleLoading, openRescheduleModal, submitReschedule,
            rescheduleTab, adaptiveRescheduleForm, adaptivePreview, previewLoading, getAdaptivePreview, submitAdaptiveReschedule,
            showStravaGraphModal, displayedPlans, canLoadMore, loadMorePlans,
            showApplyModal, applyForm, applyLoading, applyTarget, submitApply,
            currentActiveProgram, showConfirmReplace, activeConflictTitle, closeApplyModal, handleApplySubmit,
            countExercises, parseStrengthExercises, getExerciseIcon, previewExercise, startGuidedWorkout,
            showGuidedPlayer, guidedExercises, currentExerciseIndex, currentExercise, isPlaying, timerSeconds, togglePlay, nextExercise, prevExercise, resetTimer,
            stopGuidedWorkout, finishGuidedWorkout, exitGuidedWorkout, formatTimer,
            payDonation, donationLoading, donationAmount,
            hasUnpaidGenerator, unpaidEnrollmentId, firstLockedWeek,
            promoCode, promoApplied, promoError, checkingPromo, applyPromo, handleUnlockAction,
            isUnlockBannerDismissed,
            notification, showNotification, showHeaderActions, showMobileAddSheet, openMobileAddSheet, activeDock, scrollToSection, activeMobileTab,
            showInsightModal, insightData, insightType,
            showStravaAnalysisModal, stravaAnalysisLoading, stravaAnalysisRange, stravaAnalysisResult, straCustomStartDate, straCustomEndDate,
            stravaStatus, stravaStatusLoading, connectStravaFirst, syncStravaFirst,
            openStravaAnalysisModal, runStravaAnalysis, applyAnalysisToGenerator, parseMarkdown,
            truncatePlanDesc,
            // Adaptive Run Intelligence & Check-in
            showAdaptivePopup, adaptiveHasBeenShown, adaptiveLoading, adaptiveApplying, adaptiveStatus, checkinForm, selectFeeling,
            fetchTrainingStatus, openAdaptivePopup, closeAdaptivePopup, applyAdaptiveProgram
        };
    }
});

window.runnerCalendarInstance = runnerCalendarApp.mount('#runner-calendar-app');
</script>
@endpush
