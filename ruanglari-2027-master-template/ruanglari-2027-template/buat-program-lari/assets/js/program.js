(() => {
  'use strict';

  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
  const dayOrder = ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun'];
  const dayNames = {
    mon: { short: 'MON', full: 'Senin' }, tue: { short: 'TUE', full: 'Selasa' },
    wed: { short: 'WED', full: 'Rabu' }, thu: { short: 'THU', full: 'Kamis' },
    fri: { short: 'FRI', full: 'Jumat' }, sat: { short: 'SAT', full: 'Sabtu' },
    sun: { short: 'SUN', full: 'Minggu' }
  };
  const levelLabels = {
    beginner: 'Getting started',
    intermediate: 'Finding my rhythm',
    advanced: 'Experienced runner'
  };
  const durations = {
    '5K': { beginner: 8, intermediate: 6, advanced: 6 },
    '10K': { beginner: 10, intermediate: 8, advanced: 6 },
    '21K': { beginner: 12, intermediate: 10, advanced: 8 },
    '42K': { beginner: 16, intermediate: 14, advanced: 12 }
  };
  const goalNames = { '5K': 'First 5K', '10K': '10K', '21K': 'Half Marathon', '42K': 'Marathon' };
  const progression = [1, 1.05, 1.10, 0.96];
  const state = {
    step: 1,
    goal: '5K',
    level: 'beginner',
    weeklyKm: 12,
    days: ['tue', 'thu', 'sat', 'sun'],
    longRunDay: 'sun',
    plan: null,
    activeWeek: 0
  };

  const nav = $('#siteHeader');
  const menuToggle = $('#menuToggle');
  const mainNav = $('#mainNav');
  const progressBar = $('#scrollProgress');
  const toast = $('#toast');
  let toastTimer;

  const localDateValue = (date) => {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
  };

  const today = new Date();
  const dateInput = $('#targetDate');
  dateInput.min = localDateValue(today);

  function showToast(message) {
    toast.textContent = message;
    toast.hidden = false;
    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => { toast.hidden = true; }, 3400);
  }

  function selectedDays() {
    return $$('input[name="days"]:checked').map(input => input.value).sort((a, b) => dayOrder.indexOf(a) - dayOrder.indexOf(b));
  }

  function programLength() {
    return durations[state.goal][state.level];
  }

  function getWeeklyVolume() {
    const entered = Number(state.weeklyKm);
    if (entered > 0) return entered;
    return state.level === 'beginner' ? 6 : state.level === 'intermediate' ? 12 : 18;
  }

  function updateSummary() {
    state.days = selectedDays();
    state.weeklyKm = Number($('#weeklyKm').value || 0);
    state.longRunDay = $('#longRunDay').value;
    $('#summaryGoal').textContent = state.goal;
    $('#summaryLevel').textContent = levelLabels[state.level];
    $('#summaryVolume').textContent = state.weeklyKm > 0 ? `${state.weeklyKm} km` : `Starter · ${getWeeklyVolume()} km`;
    $('#summaryDays').textContent = `${state.days.length} days / week`;
    $('#summaryDuration').textContent = `${programLength()} weeks`;
    $('#dayCount').textContent = state.days.length;
    updateLongRunOptions();
  }

  function updateLongRunOptions() {
    const select = $('#longRunDay');
    const days = selectedDays();
    const previous = select.value;
    const options = days.map(day => `<option value="${day}">${dayNames[day].full}</option>`).join('');
    select.innerHTML = options || '<option value="">Pilih hari latihan</option>';
    if (days.includes(previous)) select.value = previous;
    else if (days.includes(state.longRunDay)) select.value = state.longRunDay;
    else if (days.length) select.value = days[days.length - 1];
    state.longRunDay = select.value;
  }

  function showStep(step) {
    state.step = step;
    $$('.form-step').forEach(panel => {
      const active = Number(panel.dataset.step) === step;
      panel.hidden = !active;
      panel.classList.toggle('active', active);
    });
    $$('.stepper-item').forEach(item => {
      const number = Number(item.dataset.stepIndicator);
      item.classList.toggle('active', number === step);
      item.classList.toggle('complete', number < step);
      if (number === step) item.setAttribute('aria-current', 'step');
      else item.removeAttribute('aria-current');
    });
    const lines = $$('.stepper-line');
    lines.forEach((line, index) => line.classList.toggle('filled', index < step - 1));
    const heading = $('#builderTitle');
    heading.textContent = step === 1 ? "Let's set your direction." : step === 2 ? 'Know your starting point.' : 'Make room for your routine.';
    updateSummary();
  }

  function validateStep(step) {
    if (step === 1) {
      if (dateInput.value) {
        const chosen = new Date(`${dateInput.value}T00:00:00`);
        const start = new Date();
        start.setHours(0, 0, 0, 0);
        if (chosen < start) {
          showToast('Pilih tanggal target hari ini atau setelahnya.');
          dateInput.focus();
          return false;
        }
      }
    }
    if (step === 2) {
      const field = $('#weeklyKm');
      const value = Number(field.value);
      if (field.value.trim() === '' || !Number.isFinite(value) || value < 0 || value > 150) {
        showToast('Masukkan jarak mingguan antara 0–150 km.');
        field.focus();
        return false;
      }
    }
    if (step === 3 && selectedDays().length < 3) {
      $('#scheduleError').hidden = false;
      $('#dayPicker').focus?.();
      return false;
    }
    $('#scheduleError').hidden = true;
    return true;
  }

  function updateTargetSummary() {
    updateSummary();
    const targetDate = dateInput.value;
    if (!targetDate) return;
    const raceDate = new Date(`${targetDate}T00:00:00`);
    const now = new Date();
    now.setHours(0, 0, 0, 0);
    const weeks = Math.ceil((raceDate - now) / (7 * 24 * 60 * 60 * 1000));
    if (weeks > 0 && weeks < programLength()) {
      $('#summaryDuration').textContent = `${programLength()} w · tight`;
    }
  }

  function chooseGoal(goal) {
    state.goal = goal;
    $$('.goal-option').forEach(button => {
      const selected = button.dataset.goal === goal;
      button.classList.toggle('selected', selected);
      button.setAttribute('aria-pressed', String(selected));
    });
    updateTargetSummary();
  }

  function chooseLevel(level) {
    state.level = level;
    $$('.level-option').forEach(button => {
      const selected = button.dataset.level === level;
      button.classList.toggle('selected', selected);
      button.setAttribute('aria-pressed', String(selected));
    });
    updateSummary();
  }

  function roundKm(value) {
    return Math.max(0.1, Math.round(value * 10) / 10);
  }

  function buildWeek(weekIndex) {
    const days = selectedDays();
    const longDay = $('#longRunDay').value;
    const weekVolume = roundKm(getWeeklyVolume() * progression[weekIndex]);
    const longShare = days.length <= 3 ? 0.35 : days.length === 4 ? 0.31 : 0.28;
    const qualityShare = days.length <= 3 ? 0.23 : 0.21;
    const longKm = roundKm(weekVolume * longShare);
    const qualityKm = roundKm(weekVolume * qualityShare);
    const otherDays = days.filter(day => day !== longDay);
    const qualityIndex = Math.min(Math.floor(otherDays.length / 2), Math.max(0, otherDays.length - 1));
    const qualityDay = otherDays[qualityIndex];
    const easyDays = days.filter(day => day !== longDay && day !== qualityDay);
    const remaining = Math.max(0, weekVolume - longKm - qualityKm);
    const easyKm = easyDays.length ? remaining / easyDays.length : 0;
    const sessions = dayOrder.map(day => {
      if (!days.includes(day)) {
        return { day, type: 'rest', title: 'Rest day', detail: 'Istirahat atau mobility ringan.', km: 0, icon: '–' };
      }
      if (day === longDay) {
        return { day, type: 'long', title: 'Long run', detail: 'Ritme nyaman, fokus durasi.', km: longKm, icon: '↗' };
      }
      if (day === qualityDay) {
        const title = state.level === 'beginner' ? 'Steady session' : state.goal === '5K' ? 'Tempo / strides' : 'Tempo terkontrol';
        const detail = state.level === 'beginner' ? 'Effort ringan–sedang, tetap terkendali.' : 'Pemanasan, effort terkontrol, lalu cooldown.';
        return { day, type: 'quality', title, detail, km: qualityKm, icon: '↗' };
      }
      const isRecovery = days.length >= 5 && easyDays.indexOf(day) > 0;
      return {
        day,
        type: 'easy',
        title: isRecovery ? 'Recovery run' : 'Easy run',
        detail: isRecovery ? 'Santai, jaga kaki tetap ringan.' : 'Pace nyaman, masih bisa berbicara.',
        km: roundKm(easyKm),
        icon: '•'
      };
    });
    return {
      index: weekIndex,
      volume: weekVolume,
      label: weekIndex === 3 ? 'RECOVERY / ABSORB' : weekIndex === 0 ? 'BUILD A ROUTINE' : 'BUILD STEADILY',
      sessions
    };
  }

  function formatKm(value) {
    return `${Number(value).toFixed(1)} km`;
  }

  function renderWeek(index) {
    if (!state.plan) return;
    state.activeWeek = index;
    const week = state.plan.weeks[index];
    $('#weekLabel').textContent = `WEEK 0${index + 1} / ${week.label}`;
    $('#weekVolume').textContent = `${week.volume.toFixed(1)} KM`;
    $$('.week-switcher button').forEach(button => {
      const active = Number(button.dataset.week) === index;
      button.classList.toggle('active', active);
      button.setAttribute('aria-pressed', String(active));
    });
    $('#weekSchedule').innerHTML = week.sessions.map(session => {
      const day = dayNames[session.day];
      return `<article class="session-day ${session.type}">
        <span class="day-name">${day.short}</span>
        <span class="session-mark" aria-hidden="true">${session.icon}</span>
        <h4>${session.title}</h4>
        <p>${session.detail}</p>
        ${session.km ? `<strong>${formatKm(session.km)}</strong>` : '<strong>—</strong>'}
      </article>`;
    }).join('');
  }

  function renderVolumeChart(weeks) {
    const max = Math.max(...weeks.map(week => week.volume), 1);
    $('#volumeChart').innerHTML = weeks.map((week, index) => {
      const height = Math.max(18, (week.volume / max) * 100);
      return `<div class="chart-bar" style="--height:${height}%"><span>${week.volume.toFixed(1)}</span></div>`;
    }).join('');
  }

  function generatePlan() {
    const date = dateInput.value;
    const length = programLength();
    const enteredKm = Number($('#weeklyKm').value);
    const volume = getWeeklyVolume();
    const weeks = [0, 1, 2, 3].map(buildWeek);
    const raceDate = date ? new Date(`${date}T00:00:00`) : null;
    const now = new Date();
    now.setHours(0, 0, 0, 0);
    const weeksUntilRace = raceDate ? Math.ceil((raceDate - now) / (7 * 24 * 60 * 60 * 1000)) : null;
    state.plan = {
      goal: state.goal,
      goalName: goalNames[state.goal],
      level: state.level,
      levelName: levelLabels[state.level],
      length,
      days: selectedDays(),
      weeklyKm: enteredKm,
      baseVolume: volume,
      longRunDay: $('#longRunDay').value,
      targetDate: date,
      targetName: $('#targetName').value.trim(),
      weeksUntilRace,
      weeks
    };
    $('#resultGoal').textContent = state.goal;
    $('#resultDuration').textContent = `${length} weeks`;
    $('#resultDays').textContent = `${state.plan.days.length} / week`;
    $('#resultVolume').textContent = formatKm(weeks[0].volume);
    const eventText = state.plan.targetName ? ` untuk ${state.plan.targetName}` : '';
    const dateText = raceDate ? ` Target race: ${new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(raceDate)}.` : '';
    $('#resultIntro').textContent = `Preview empat minggu pertama menuju ${goalNames[state.goal]}${eventText}. Total blok demonstrasi ini adalah ${length} minggu.${dateText}`;
    const warning = weeksUntilRace !== null && weeksUntilRace < length
      ? `Tanggal target tinggal sekitar ${weeksUntilRace} minggu, lebih singkat dari blok preview ${length} minggu. Pertimbangkan target yang lebih jauh atau evaluasi bersama pelatih.`
      : '';
    const lowBaseline = enteredKm === 0
      ? 'Input jarak mingguan 0 km; preview memakai baseline awal ilustratif 6–18 km sesuai level yang dipilih.'
      : '';
    const extraNote = warning || lowBaseline;
    $('#resultTitle').innerHTML = `A plan with<br><em>room to grow.</em>`;
    $('.result-disclaimer').innerHTML = `<b>Catatan:</b> Ini adalah preview demonstrasi berbasis aturan sederhana dari input pengguna, bukan program yang telah ditinjau pelatih. Durasi blok dan pembagian sesi bukan standar coaching yang tervalidasi. ${extraNote ? `${extraNote} ` : ''}Tingkatkan beban secara hati-hati, prioritaskan pemulihan, dan hentikan latihan bila muncul nyeri atau gejala yang tidak biasa. Untuk target kompetitif atau kondisi khusus, mintalah evaluasi pelatih atau tenaga kesehatan yang sesuai.`;
    renderVolumeChart(weeks);
    renderWeek(0);
    const result = $('#planResult');
    result.hidden = false;
    window.setTimeout(() => result.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' }), 80);
  }

  function exportCsv() {
    if (!state.plan) return;
    const rows = [['Week', 'Day', 'Session', 'Distance (km)', 'Note']];
    state.plan.weeks.forEach((week, index) => {
      week.sessions.forEach(session => rows.push([
        `Week ${index + 1}`,
        dayNames[session.day].full,
        session.title,
        session.km ? session.km.toFixed(1) : '0',
        session.detail
      ]));
    });
    const csv = rows.map(row => row.map(value => `"${String(value).replace(/"/g, '""')}"`).join(',')).join('\r\n');
    const blob = new Blob(['\uFEFF', csv], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `ruanglari-program-${state.plan.goal.toLowerCase()}-preview.csv`;
    document.body.appendChild(link);
    link.click();
    link.remove();
    URL.revokeObjectURL(url);
    showToast('File preview CSV berhasil disiapkan.');
  }

  // Goal and level choices
  $$('.goal-option').forEach(button => button.addEventListener('click', () => chooseGoal(button.dataset.goal)));
  $$('.level-option').forEach(button => button.addEventListener('click', () => chooseLevel(button.dataset.level)));

  // Live form state
  $('#weeklyKm').addEventListener('input', () => {
    state.weeklyKm = Number($('#weeklyKm').value || 0);
    updateSummary();
  });
  $('#targetDate').addEventListener('change', updateTargetSummary);
  $('#targetName').addEventListener('input', updateSummary);
  $('#dayPicker').addEventListener('change', () => {
    state.days = selectedDays();
    updateSummary();
    if (state.days.length >= 3) $('#scheduleError').hidden = true;
  });
  $('#longRunDay').addEventListener('change', () => {
    state.longRunDay = $('#longRunDay').value;
    updateSummary();
  });
  $('#volumeMinus').addEventListener('click', () => {
    const field = $('#weeklyKm');
    field.value = Math.max(0, Number(field.value || 0) - 1);
    field.dispatchEvent(new Event('input', { bubbles: true }));
  });
  $('#volumePlus').addEventListener('click', () => {
    const field = $('#weeklyKm');
    field.value = Math.min(150, Number(field.value || 0) + 1);
    field.dispatchEvent(new Event('input', { bubbles: true }));
  });

  // Step navigation
  $$('[data-next]').forEach(button => button.addEventListener('click', () => {
    if (validateStep(state.step)) showStep(Math.min(3, state.step + 1));
  }));
  $$('[data-back]').forEach(button => button.addEventListener('click', () => showStep(Math.max(1, state.step - 1))));
  $('#programForm').addEventListener('submit', event => {
    event.preventDefault();
    if (!validateStep(3)) return;
    generatePlan();
  });

  // Generated plan controls
  $$('.week-switcher button').forEach(button => button.addEventListener('click', () => renderWeek(Number(button.dataset.week))));
  $('#editPlan').addEventListener('click', () => {
    $('#planResult').hidden = true;
    showStep(1);
    $('#builder').scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
  });
  $('#downloadPlan').addEventListener('click', exportCsv);
  $('#printPlan').addEventListener('click', () => window.print());

  // Navigation, scroll state, and mobile menu
  function onScroll() {
    const y = window.scrollY;
    const max = document.documentElement.scrollHeight - window.innerHeight;
    progressBar.style.width = `${max > 0 ? (y / max) * 100 : 0}%`;
    nav.classList.toggle('scrolled', y > 35);
  }
  window.addEventListener('scroll', onScroll, { passive: true });
  onScroll();

  menuToggle.addEventListener('click', () => {
    const open = mainNav.classList.toggle('open');
    document.body.classList.toggle('menu-open', open);
    menuToggle.setAttribute('aria-expanded', String(open));
    menuToggle.setAttribute('aria-label', open ? 'Tutup menu' : 'Buka menu');
    menuToggle.textContent = open ? '×' : '☰';
  });
  $$('.main-nav a').forEach(link => link.addEventListener('click', () => {
    mainNav.classList.remove('open');
    document.body.classList.remove('menu-open');
    menuToggle.setAttribute('aria-expanded', 'false');
    menuToggle.setAttribute('aria-label', 'Buka menu');
    menuToggle.textContent = '☰';
  }));
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && mainNav.classList.contains('open')) {
      mainNav.classList.remove('open');
      document.body.classList.remove('menu-open');
      menuToggle.setAttribute('aria-expanded', 'false');
      menuToggle.setAttribute('aria-label', 'Buka menu');
      menuToggle.textContent = '☰';
      menuToggle.focus();
    }
  });

  updateSummary();
  showStep(1);
})();
