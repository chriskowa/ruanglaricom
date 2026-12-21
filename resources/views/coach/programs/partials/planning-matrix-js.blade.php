        // === Macro / Micro Planning Matrix & Stage-1 Coach Helpers ===
        const buildDefaultMatrixWeeks = (count, preset = 'auto') => {
            const n = Math.max(1, Math.min(24, Number(count) || 12));
            const presets = {
                '12w': [80, 84, 88, 72, 88, 92, 96, 80, 100, 92, 70, 50],
                '16w': [72, 76, 80, 68, 80, 84, 88, 72, 92, 96, 100, 84, 100, 90, 68, 48],
            };
            const list = [];
            for (let i = 1; i <= n; i++) {
                const remaining = n - i + 1;
                let phase = 'BASE';
                if (remaining <= 2) phase = 'TAP';
                else if (i > Math.ceil(n * 0.7)) phase = 'PEAK';
                else if (i > Math.ceil(n * 0.35)) phase = 'BUILD';

                let pct = 80;
                if (presets[preset] && presets[preset][i - 1] !== undefined) {
                    pct = presets[preset][i - 1];
                } else if (preset === '3to1') {
                    if (phase === 'TAP') pct = remaining === 1 ? 50 : 70;
                    else if (i % 4 === 0) pct = 75;
                    else pct = Math.min(100, Math.round(72 + (i - 1) * (28 / Math.max(1, n - 3))));
                } else {
                    if (phase === 'TAP') pct = remaining === 1 ? 50 : 70;
                    else pct = Math.min(100, Math.round(74 + (i - 1) * (26 / Math.max(1, n - 2))));
                }
                list.push({ week: i, phase, pct });
            }
            return list;
        };

        const initialMatrix = (typeof initialPlanningMatrix !== 'undefined' && initialPlanningMatrix && typeof initialPlanningMatrix === 'object')
            ? initialPlanningMatrix
            : null;

        const matrix = reactive({
            test_type: initialMatrix?.test_type || 'cooper12',
            test_value: initialMatrix?.test_value || '',
            target_value: initialMatrix?.target_value || '',
            achieve_value: initialMatrix?.achieve_value || '',
            max_volume: Number(initialMatrix?.max_volume) || 40,
            weeks: Array.isArray(initialMatrix?.weeks) && initialMatrix.weeks.length > 0
                ? initialMatrix.weeks
                : buildDefaultMatrixWeeks(form.duration_weeks || 12, Number(form.duration_weeks) === 16 ? '16w' : '12w'),
        });

        const copyTargetFrom = ref(Math.min(Number(form.duration_weeks) || 12, 2));
        const copyTargetTo = ref(Math.min(Number(form.duration_weeks) || 12, 4));

        const wuPresets = [
            'D. Stretch + R. Drill',
            "20' Jogging + Drills",
            'Mobility & Stability',
        ];
        const cdPresets = [
            'Flexibility',
            "10' RR + Flexibility",
            'Foam Roll + Stretch',
        ];
        const sessionCodes = [
            { code: 'R', label: 'Rest / Recovery', type: 'rest' },
            { code: 'RR', label: 'Recovery Run', type: 'recovery_run' },
            { code: 'EN', label: 'Easy / Endurance', type: 'easy_run' },
            { code: 'TH', label: 'Threshold / Tempo', type: 'threshold' },
            { code: 'SP', label: 'Speed / Interval', type: 'interval' },
            { code: 'LR', label: 'Long Run', type: 'long_run' },
            { code: 'ST', label: 'Strength', type: 'strength' },
            { code: 'EN+ST', label: 'Easy + Strength', type: 'easy_run' },
        ];

        const parseMatrixTimeSec = (str) => {
            const parts = String(str || '').trim().split(':').map(Number);
            if (parts.some(n => Number.isNaN(n) || n < 0)) return 0;
            if (parts.length === 3) return parts[0] * 3600 + parts[1] * 60 + parts[2];
            if (parts.length === 2) return parts[0] * 60 + parts[1];
            return 0;
        };

        const computeVcr = (val, testType) => {
            const raw = String(val || '').trim();
            if (!raw) return 0;
            if (testType === 'cooper12' || testType === 'balke15') {
                const meters = parseFloat(raw);
                const secs = testType === 'cooper12' ? 720 : 900;
                return meters > 0 ? meters / secs : 0;
            }
            const distMap = { '5k': 5000, '10k': 10000, '21k': 21097.5, '42k': 42195 };
            const meters = distMap[testType] || 5000;
            const secs = parseMatrixTimeSec(raw);
            return secs > 0 ? meters / secs : 0;
        };

        const isMatrixDistanceTest = computed(() => matrix.test_type === 'cooper12' || matrix.test_type === 'balke15');
        const matrixTestVcr = computed(() => computeVcr(matrix.test_value, matrix.test_type));
        const matrixTargetVcr = computed(() => computeVcr(matrix.target_value, matrix.test_type));
        const matrixAchieveVcr = computed(() => computeVcr(matrix.achieve_value, matrix.test_type));
        const matrixVcrDeltaLabel = computed(() => {
            if (!matrixTestVcr.value || !matrixTargetVcr.value) return '-';
            const diff = matrixTargetVcr.value - matrixTestVcr.value;
            return (diff >= 0 ? '+' : '') + diff.toFixed(2) + ' m/s';
        });

        const vcrToPace = (vcr) => {
            if (!vcr || vcr <= 0) return '-';
            const secPerKm = Math.round(1000 / vcr);
            const m = Math.floor(secPerKm / 60);
            const s = secPerKm % 60;
            return `${m}:${String(s).padStart(2, '0')} /km`;
        };

        const phaseMacroNumber = (phase) => ({ BASE: 1, BUILD: 2, PEAK: 3, TAP: 4 }[phase] || 1);
        const phaseHeaderClass = (phase) => ({
            BASE: 'bg-sky-950 text-sky-200',
            BUILD: 'bg-amber-950 text-amber-200',
            PEAK: 'bg-orange-950 text-orange-200',
            TAP: 'bg-red-950 text-red-200',
        }[phase] || 'bg-slate-900 text-slate-200');

        const calcWeekTargetKm = (w) => {
            const maxV = Number(matrix.max_volume) || 0;
            const pct = Number(w?.pct) || 0;
            return (maxV * pct / 100).toFixed(1);
        };

        const calcWeekVcr = (idx) => {
            const start = matrixTestVcr.value || 0;
            const end = matrixTargetVcr.value || start;
            if (!start && !end) return '-';
            const steps = Math.max(1, matrix.weeks.length - 1);
            const val = start + ((end - start) * idx) / steps;
            return val.toFixed(2);
        };

        const matrixTotalPlannedKm = computed(() => {
            return matrix.weeks.reduce((sum, w) => sum + parseFloat(calcWeekTargetKm(w)), 0).toFixed(1);
        });

        const getWeekScheduledKm = (week) => {
            const start = (week - 1) * 7 + 1;
            const end = start + 6;
            const total = form.sessions
                .filter(s => s.day >= start && s.day <= end)
                .reduce((acc, s) => acc + (parseFloat(s.distance) || 0), 0);
            return total.toFixed(1);
        };

        const weekFillClass = (w) => {
            const target = parseFloat(calcWeekTargetKm(w));
            const actual = parseFloat(getWeekScheduledKm(w.week));
            if (actual <= 0) return 'text-slate-400';
            if (target <= 0) return 'text-white';
            const ratio = actual / target;
            if (ratio >= 0.9 && ratio <= 1.1) return 'text-lime-300';
            return 'text-amber-300';
        };

        const applyMatrixPreset = (preset) => {
            if (preset === '12w') form.duration_weeks = 12;
            else if (preset === '16w') form.duration_weeks = 16;
            matrix.weeks = buildDefaultMatrixWeeks(form.duration_weeks, preset);
            if (currentWeek.value > form.duration_weeks) currentWeek.value = form.duration_weeks;
            copyTargetFrom.value = Math.min(form.duration_weeks, currentWeek.value + 1);
            copyTargetTo.value = Math.min(form.duration_weeks, currentWeek.value + 3);
        };

        const syncMatrixWeeks = () => {
            const n = Math.max(1, Math.min(24, Number(form.duration_weeks) || 12));
            const existing = matrix.weeks.slice(0, n);
            if (existing.length < n) {
                const extra = buildDefaultMatrixWeeks(n, 'auto').slice(existing.length);
                matrix.weeks = [...existing, ...extra];
            } else {
                matrix.weeks = existing;
            }
        };

        const activeWeekPhase = computed(() => {
            const found = matrix.weeks.find(w => Number(w.week) === Number(currentWeek.value));
            return found ? found.phase : 'BASE';
        });

        const activeWeekTargetKm = computed(() => {
            const found = matrix.weeks.find(w => Number(w.week) === Number(currentWeek.value));
            return found ? parseFloat(calcWeekTargetKm(found)) : 0;
        });

        const parseDistFromUnit = (obj) => {
            if (!obj || !obj.enabled || obj.by !== 'distance') return 0;
            const d = parseFloat(obj.distance) || 0;
            return obj.unit === 'm' ? d / 1000 : d;
        };

        const activeWeekSummary = computed(() => {
            const start = (currentWeek.value - 1) * 7 + 1;
            const end = start + 6;
            const list = form.sessions.filter(s => s.day >= start && s.day <= end);
            const km = { RR: 0, EN: 0, LR: 0, TH: 0, SP: 0, WUCD: 0 };
            let strengthCount = 0;

            list.forEach(s => {
                const dist = parseFloat(s.distance) || 0;
                const t = String(s.type || '').toLowerCase();
                const code = String(s.session_code || '').toUpperCase();
                if (t === 'strength' || code.includes('ST')) strengthCount++;

                let wucd = 0;
                if (s.advanced_config) {
                    try {
                        const cfg = typeof s.advanced_config === 'string' ? JSON.parse(s.advanced_config) : s.advanced_config;
                        wucd = parseDistFromUnit(cfg.warmup) + parseDistFromUnit(cfg.cooldown);
                    } catch (e) {}
                }
                const mainDist = Math.max(0, dist - wucd);
                km.WUCD += wucd;

                if (t === 'recovery_run' || code === 'RR') km.RR += mainDist;
                else if (t === 'long_run' || t === 'long_run_quality' || code === 'LR') km.LR += mainDist;
                else if (t === 'tempo' || t === 'tempo_run' || t === 'threshold' || t === 'marathon_pace' || code === 'TH') km.TH += mainDist;
                else if (t === 'interval' || t === 'repetition' || t === 'hill' || t === 'time_trial' || code === 'SP') km.SP += mainDist;
                else if (t !== 'rest' && t !== 'strength') km.EN += mainDist;
            });

            const total = Object.values(km).reduce((a, b) => a + b, 0);
            const pct = (v) => total > 0 ? Math.round((v / total) * 100) : 0;
            const buckets = {};
            Object.keys(km).forEach(k => {
                buckets[k] = { km: km[k].toFixed(1), pct: pct(km[k]) };
            });

            return {
                totalKm: total.toFixed(1),
                qualityPct: pct(km.TH + km.SP),
                strengthCount,
                buckets,
            };
        });

        const copyWeekToRange = () => {
            const from = Math.max(1, Math.min(form.duration_weeks, Number(copyTargetFrom.value) || 1));
            const to = Math.max(from, Math.min(form.duration_weeks, Number(copyTargetTo.value) || from));
            const srcStart = (currentWeek.value - 1) * 7 + 1;
            const srcEnd = srcStart + 6;
            const srcSessions = form.sessions.filter(s => s.day >= srcStart && s.day <= srcEnd);
            if (!srcSessions.length) {
                alert(`Pekan ${currentWeek.value} belum memiliki sesi untuk disalin.`);
                return;
            }
            if (!confirm(`Salin ${srcSessions.length} sesi dari Pekan ${currentWeek.value} ke Pekan ${from} s/d ${to}?`)) {
                return;
            }
            let copiedWeeks = 0;
            for (let w = from; w <= to; w++) {
                if (w === currentWeek.value) continue;
                const dstStart = (w - 1) * 7 + 1;
                const dstEnd = dstStart + 6;
                form.sessions = form.sessions.filter(s => s.day < dstStart || s.day > dstEnd);
                srcSessions.forEach(s => {
                    form.sessions.push({
                        ...s,
                        _id: generateId(),
                        day: dstStart + (s.day - srcStart),
                    });
                });
                copiedWeeks++;
            }
            alert(`Pola Pekan ${currentWeek.value} disalin ke ${copiedWeeks} pekan.`);
        };

        const applySessionCode = (code) => {
            const found = sessionCodes.find(c => c.code === code);
            if (!found) return;
            builderForm.session_code = found.code;
            builderForm.type = found.type;
        };

        const generateWeekSkeleton = () => {
            const w = Number(currentWeek.value) || 1;
            const targetKm = activeWeekTargetKm.value || Number(matrix.max_volume) || 40;
            const startDay = (w - 1) * 7 + 1;
            const endDay = startDay + 6;
            const existing = form.sessions.filter(s => s.day >= startDay && s.day <= endDay);
            if (existing.length > 0 && !confirm(`Pekan ${w} sudah memiliki ${existing.length} sesi. Ganti dengan kerangka pola nasional (${targetKm.toFixed(1)} km)?`)) {
                return;
            }
            const wkIdx = Math.max(0, w - 1);
            const vcrVal = parseFloat(calcWeekVcr(wkIdx)) || 0;
            const paceLabel = vcrVal > 0 ? vcrToPace(vcrVal) : '';
            const phase = activeWeekPhase.value;
            const isTaper = phase === 'TAP';

            // Distribute target weekly km across RR (16%), TH/SP (20%), EN (28%), LR (36%)
            const rrKm = +(targetKm * (isTaper ? 0.22 : 0.16)).toFixed(1);
            const qKm = +(targetKm * (isTaper ? 0.18 : 0.20)).toFixed(1);
            const enKm = +(targetKm * (isTaper ? 0.30 : 0.28)).toFixed(1);
            const lrKm = Math.max(0, +(targetKm - rrKm - qKm - enKm).toFixed(1));
            const qCode = (phase === 'PEAK' || phase === 'TAP') ? 'SP' : 'TH';
            const qType = qCode === 'SP' ? 'interval' : 'threshold';
            const qTitle = qCode === 'SP' ? 'Speed / Interval' : 'Tempo Run';

            const template = [
                {
                    offset: 0, type: 'rest', session_code: 'R', title: 'Recovery / Rest', distance: 0,
                    wu_text: '', cd_text: 'Mobility / Sport Massage',
                    description: 'Pemulihan penuh atau fisioterapi / sport massage.',
                },
                {
                    offset: 1, type: 'recovery_run', session_code: 'RR', title: 'Recovery Run', distance: rrKm,
                    wu_text: 'D. Stretch + R. Drill', cd_text: 'Flexibility',
                    description: `WU: D. Stretch + R. Drill. Main: Recovery Run ${rrKm} km usaha ringan (2-3/10). CD: Flexibility.`,
                },
                {
                    offset: 2, type: qType, session_code: qCode, title: qTitle, distance: qKm,
                    wu_text: "20' Jogging + Drills", cd_text: "10' RR + Flexibility",
                    description: `WU: 20' Jogging + Drills. Main: ${qTitle} ${qKm} km${paceLabel ? ' (acuan ' + paceLabel + ')' : ''}. CD: 10' RR + Flexibility.`,
                },
                {
                    offset: 3, type: 'strength', session_code: 'ST', title: 'Strength — Full Body', distance: 0,
                    wu_text: 'Mobility & Stability', cd_text: 'Flexibility',
                    description: 'WU: Mobility & Stability. Main: Full Body Workout 2-3 set x 10-12 repetisi, istirahat 60-90 detik. CD: Flexibility.',
                },
                {
                    offset: 4, type: 'easy_run', session_code: 'EN+ST', title: 'Easy Run + Foot Strength', distance: enKm,
                    wu_text: 'D. Stretch + R. Drill', cd_text: 'Flexibility',
                    description: `WU: D. Stretch + R. Drill. Main: Easy Run ${enKm} km + Foot Strengthening 2x5 exercise x 20 reps (rest 3') + Acceleration 2x100m. CD: Flexibility.`,
                },
                {
                    offset: 5, type: 'rest', session_code: 'R', title: 'Rest Day', distance: 0,
                    wu_text: '', cd_text: 'Flexibility',
                    description: 'Rest day sebelum long run.',
                },
                {
                    offset: 6, type: 'long_run', session_code: 'LR', title: 'Long Run', distance: lrKm,
                    wu_text: 'D. Stretch + R. Drill', cd_text: 'Flexibility',
                    description: `WU: D. Stretch + R. Drill. Main: Long Run ${lrKm} km usaha aerobik terkendali. CD: Flexibility.`,
                },
            ];

            form.sessions = form.sessions.filter(s => s.day < startDay || s.day > endDay);
            template.forEach(item => {
                form.sessions.push({
                    _id: generateId(),
                    day: startDay + item.offset,
                    type: item.type,
                    session_code: item.session_code,
                    wu_text: item.wu_text,
                    cd_text: item.cd_text,
                    title: item.title,
                    distance: item.distance,
                    description: item.description,
                    duration: '',
                });
            });
        };

        const printCoachSheet = () => {
            window.print();
        };

        const getMatrixPayload = () => ({
            test_type: matrix.test_type,
            test_value: matrix.test_value,
            target_value: matrix.target_value,
            achieve_value: matrix.achieve_value,
            max_volume: matrix.max_volume,
            weeks: matrix.weeks,
        });
