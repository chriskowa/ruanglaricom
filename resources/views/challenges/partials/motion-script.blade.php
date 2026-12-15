<script>
(() => {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const nav = document.getElementById('chSiteNav');
    const progress = document.getElementById('chScrollProgress');
    const backTop = document.getElementById('chBackTop');
    const heroBg = document.querySelector('.ch-hero-bg img');
    const menuToggle = document.getElementById('chMenuToggle');
    const navLinks = document.getElementById('chNavLinks');

    const onScroll = () => {
        const scrollTop = window.scrollY;
        const max = document.documentElement.scrollHeight - window.innerHeight;
        if (progress) progress.style.width = (max > 0 ? (scrollTop / max) * 100 : 0) + '%';
        if (nav) nav.classList.toggle('scrolled', scrollTop > 28);
        if (backTop) backTop.classList.toggle('visible', scrollTop > 520);
        if (!reduceMotion && heroBg && scrollTop < window.innerHeight * 1.15) {
            heroBg.style.transform = `translate3d(0, ${scrollTop * 0.14}px, 0) scale(1.03)`;
        }
    };
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    if (menuToggle && navLinks) {
        menuToggle.addEventListener('click', () => {
            const open = navLinks.classList.toggle('open');
            menuToggle.setAttribute('aria-expanded', String(open));
        });
        navLinks.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => {
            navLinks.classList.remove('open');
            menuToggle.setAttribute('aria-expanded', 'false');
        }));
    }

    backTop?.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
    });

    // Scroll reveal + timeline line progress
    if (!reduceMotion && 'IntersectionObserver' in window) {
        const revealObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    revealObserver.unobserve(entry.target);
                }
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -30px 0px' });
        document.querySelectorAll('.ch-reveal, #chTimeline').forEach((el) => revealObserver.observe(el));

        // Count-up telemetry numbers
        const countObserver = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                const el = entry.target;
                const target = Number(el.dataset.count || 0);
                const suffix = el.dataset.suffix || '';
                const isDecimal = String(el.dataset.count || '').includes('.');
                const duration = 1100;
                const start = performance.now();
                const tick = (now) => {
                    const p = Math.min((now - start) / duration, 1);
                    const eased = 1 - Math.pow(1 - p, 4);
                    const value = target * eased;
                    el.textContent = (isDecimal ? value.toFixed(1) : Math.round(value).toLocaleString('id-ID')) + suffix;
                    if (p < 1) requestAnimationFrame(tick);
                };
                requestAnimationFrame(tick);
                countObserver.unobserve(el);
            });
        }, { threshold: 0.45 });
        document.querySelectorAll('[data-count]').forEach((el) => countObserver.observe(el));

        // Sequential leaderboard entrance
        const leaderBody = document.getElementById('chLeaderRows');
        if (leaderBody) {
            const rows = [...leaderBody.querySelectorAll('tr')];
            rows.forEach((r) => r.classList.add('ch-stagger-init'));
            const tableObs = new IntersectionObserver((entries) => {
                if (entries.some((e) => e.isIntersecting)) {
                    rows.forEach((row, i) => setTimeout(() => row.classList.add('in'), i * 55));
                    tableObs.disconnect();
                }
            }, { threshold: 0.1 });
            tableObs.observe(leaderBody);
        }
    } else {
        document.querySelectorAll('.ch-reveal, #chTimeline').forEach((el) => el.classList.add('is-visible'));
    }

    // Overview Modal
    const overviewModal = document.getElementById('chOverviewModal');
    const overviewOpen = document.getElementById('chOverviewOpen');
    const overviewClose = document.getElementById('chOverviewClose');
    const overviewExplore = document.getElementById('chOverviewExplore');
    const openOverview = () => {
        if (!overviewModal) return;
        overviewModal.classList.add('open');
        overviewModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        overviewClose?.focus();
    };
    const closeOverview = () => {
        if (!overviewModal) return;
        overviewModal.classList.remove('open');
        overviewModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };
    overviewOpen?.addEventListener('click', openOverview);
    overviewClose?.addEventListener('click', closeOverview);
    overviewExplore?.addEventListener('click', closeOverview);
    overviewModal?.addEventListener('click', (e) => { if (e.target === overviewModal) closeOverview(); });

    // Lightbox Gallery
    const lightbox = document.getElementById('chLightbox');
    const lightboxImage = document.getElementById('chLightboxImage');
    const lightboxClose = document.getElementById('chLightboxClose');
    const closeLightbox = () => {
        if (!lightbox) return;
        lightbox.classList.remove('open');
        lightbox.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };
    document.querySelectorAll('.ch-gallery-item').forEach((item) => {
        item.addEventListener('click', () => {
            if (!lightbox || !lightboxImage || !item.dataset.full) return;
            lightboxImage.src = item.dataset.full;
            lightbox.classList.add('open');
            lightbox.setAttribute('aria-hidden', 'false');
            document.body.style.overflow = 'hidden';
        });
    });
    lightboxClose?.addEventListener('click', closeLightbox);
    lightbox?.addEventListener('click', (e) => { if (e.target === lightbox) closeLightbox(); });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (lightbox?.classList.contains('open')) closeLightbox();
            if (overviewModal?.classList.contains('open')) closeOverview();
        }
    });

    // Accessible FAQ Accordion (one open at a time)
    document.querySelectorAll('.ch-faq-question').forEach((button) => {
        button.addEventListener('click', () => {
            const item = button.closest('.ch-faq-item');
            if (!item) return;
            const willOpen = !item.classList.contains('open');
            document.querySelectorAll('.ch-faq-item').forEach((other) => {
                other.classList.remove('open');
                other.querySelector('.ch-faq-question')?.setAttribute('aria-expanded', 'false');
            });
            if (willOpen) {
                item.classList.add('open');
                button.setAttribute('aria-expanded', 'true');
            }
        });
    });

    // Testimonials Carousel (driven by JSON data embedded in container)
    const quoteShell = document.getElementById('chQuoteShell');
    if (quoteShell && quoteShell.dataset.quotes) {
        try {
            const quotes = JSON.parse(quoteShell.dataset.quotes);
            if (Array.isArray(quotes) && quotes.length > 0) {
                let quoteIndex = 0;
                const quoteContent = document.getElementById('chQuoteContent');
                const dots = [...document.querySelectorAll('#chQuoteDots button')];
                const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (m) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));
                const renderQuote = () => {
                    const q = quotes[quoteIndex];
                    if (!q || !quoteContent) return;
                    const avHtml = q.resolved_avatar_url
                        ? `<img src="${esc(q.resolved_avatar_url)}" alt="${esc(q.name)}">`
                        : `<span class="ch-avatar-fallback">${esc((q.name || 'R').charAt(0).toUpperCase())}</span>`;
                    quoteContent.innerHTML =
                        `<p class="ch-quote-text">${esc(q.quote)}</p>` +
                        `<div class="ch-quote-person">${avHtml}<div><strong>${esc(q.name)}</strong><span>${esc(q.meta || '')}</span></div></div>`;
                    dots.forEach((d, i) => d.classList.toggle('active', i === quoteIndex));
                };
                document.getElementById('chQuotePrev')?.addEventListener('click', () => {
                    quoteIndex = (quoteIndex + quotes.length - 1) % quotes.length;
                    renderQuote();
                });
                document.getElementById('chQuoteNext')?.addEventListener('click', () => {
                    quoteIndex = (quoteIndex + 1) % quotes.length;
                    renderQuote();
                });
                dots.forEach((d, i) => d.addEventListener('click', () => {
                    quoteIndex = i;
                    renderQuote();
                }));
            }
        } catch (e) {}
    }

    // Live Countdown Blocks ([data-ch-countdown])
    document.querySelectorAll('[data-ch-countdown]').forEach((box) => {
        const targetStr = box.dataset.chCountdown;
        if (!targetStr) return;
        const targetMs = new Date(targetStr).getTime();
        const dEl = box.querySelector('[data-cd-days]');
        const hEl = box.querySelector('[data-cd-hours]');
        const mEl = box.querySelector('[data-cd-minutes]');
        const sEl = box.querySelector('[data-cd-seconds]');
        const tick = () => {
            let diff = Math.max(0, targetMs - Date.now());
            const d = Math.floor(diff / 86400000); diff %= 86400000;
            const h = Math.floor(diff / 3600000); diff %= 3600000;
            const m = Math.floor(diff / 60000); diff %= 60000;
            const s = Math.floor(diff / 1000);
            if (dEl) dEl.textContent = String(d).padStart(2, '0');
            if (hEl) hEl.textContent = String(h).padStart(2, '0');
            if (mEl) mEl.textContent = String(m).padStart(2, '0');
            if (sEl) sEl.textContent = String(s).padStart(2, '0');
        };
        tick();
        setInterval(tick, 1000);
    });
})();
</script>
