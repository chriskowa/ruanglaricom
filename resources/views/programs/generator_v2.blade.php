@extends('layouts.pacerhub', ['skipLoader' => true, 'supportsLightTheme' => true, 'themeAdapt' => true])

@section('title', 'Buat Program Lari Terstruktur: 5K, 10K, Half Marathon & Marathon Gratis | RuangLari')

@section('meta_title', 'Buat Program Lari Terstruktur: 5K, 10K, Half Marathon & Marathon Gratis | RuangLari')
@section('meta_description', 'Buat program lari terstruktur dan gratis berbasis formula VDOT Jack Daniels untuk 5K, 10K, Half Marathon & Marathon. Lengkap dengan target pace dan jadwal latihan harian.')
@section('meta_keywords', 'buat program lari, program lari, generator program lari, program lari gratis, kalkulator vdot, program lari 5k, program lari 10k, program latihan half marathon, program marathon, jadwal latihan lari, jack daniels running formula, pacerhub, ruang lari')
@section('canonical_url', url('/buat-program-lari'))
@section('meta_robots', 'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1')

@section('og_type', 'website')
@section('og_image', 'https://ruanglari.com/storage/blog/media/kP2oNYsx0wEzCGJMQYKN1xxUBW3oaUMTCfydDSig.webp')

@push('structured_data')
@verbatim
<script type="application/ld+json">
{
  "@context": "https://schema.org",
  "@graph": [
    {
      "@type": "WebApplication",
      "@id": "https://ruanglari.com/buat-program-lari#webapp",
      "name": "Buat Program Lari Gratis: Generator VDOT RuangLari",
      "alternateName": ["Generator Program Lari", "Kalkulator VDOT & Pembuat Jadwal Latihan Lari"],
      "url": "https://ruanglari.com/buat-program-lari",
      "description": "Aplikasi web gratis untuk buat program lari terstruktur berbasis formula VDOT Jack Daniels untuk 5K, 10K, Half Marathon, dan Full Marathon lengkap dengan zona pace dan kalender latihan.",
      "applicationCategory": "HealthApplication",
      "operatingSystem": "All",
      "browserRequirements": "Requires JavaScript. Requires HTML5.",
      "offers": {
        "@type": "Offer",
        "price": "0",
        "priceCurrency": "IDR"
      },
      "featureList": [
        "Kalkulator VDOT Jack Daniels Formula",
        "Buat Program Lari 5K, 10K, Half Marathon, dan Full Marathon",
        "Penetapan Target Pace (Easy, Marathon, Threshold, Interval, Repetition)",
        "Metode Run-Walk Khusus Pelari Pemula",
        "Sinkronisasi Kalender Latihan Lari Pribadi",
        "Kalkulasi Indeks Massa Tubuh (BMI) & Rekomendasi Nutrisi Atlet"
      ]
    },
    {
      "@type": "BreadcrumbList",
      "@id": "https://ruanglari.com/buat-program-lari#breadcrumbs",
      "itemListElement": [
        {
          "@type": "ListItem",
          "position": 1,
          "name": "Beranda",
          "item": "https://ruanglari.com"
        },
        {
          "@type": "ListItem",
          "position": 2,
          "name": "Running Tools",
          "item": "https://ruanglari.com/tools"
        },
        {
          "@type": "ListItem",
          "position": 3,
          "name": "Buat Program Lari",
          "item": "https://ruanglari.com/buat-program-lari"
        }
      ]
    },
    {
      "@type": "FAQPage",
      "@id": "https://ruanglari.com/buat-program-lari#faq",
      "mainEntity": [
        {
          "@type": "Question",
          "name": "Bagaimana cara kerja kalkulator VDOT dalam membuat program latihan lari?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Kalkulator VDOT mengukur tingkat kebugaran aerobik (VO2 Max fungsional) berdasarkan catatan waktu terbaik (Personal Best) terkini pada jarak standar (5K, 10K, Half Marathon, Full Marathon, atau tes waktu Cooper/Balke). Dari nilai VDOT ini, sistem menghitung 5 intensitas pace spesifik (Easy, Marathon, Threshold, Interval, Repetition) sesuai metodologi ilmiah Dr. Jack Daniels untuk menstimulasi adaptasi kardiovaskular sesuai kemampuan saat ini. Evaluasi respons tubuh secara berkala."
          }
        },
        {
          "@type": "Question",
          "name": "Berapa lama durasi persiapan ideal untuk 5K, 10K, Half Marathon, dan Full Marathon?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Durasi persiapan terstruktur yang direkomendasikan adalah 8–10 pekan untuk 5K, 10–12 pekan untuk 10K, 12–14 pekan untuk Half Marathon (21.1K), dan 16–20 pekan untuk Full Marathon (42.2K). Rentang waktu ini memastikan adaptasi tendon, ligamen, dan kapasitas simpanan glikogen otot terbangun secara bertahap dengan fase de-load dan tapering menjelang hari perlombaan."
          }
        },
        {
          "@type": "Question",
          "name": "Apakah program latihan ini aman untuk pelari pemula yang baru mulai lari?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Program memakai riwayat latihan dan kesiapan saat ini. Pemula dapat menyelingi lari ringan dengan jalan. Tidak ada program yang menjamin bebas cedera. Tunda latihan bila sakit atau nyeri mengubah langkah dan minta penilaian tenaga kesehatan."
          }
        },
        {
          "@type": "Question",
          "name": "Mengapa ada opsi penyesuaian iklim tropis Indonesia?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Berlari di lingkungan tropis dengan suhu tinggi dan kelembapan di atas 75% memicu kenaikan detak jantung lebih cepat (cardiac drift) akibat beban termoregulasi tubuh. Fitur adaptasi tropis melonggarkan target pace sebesar 10–15 detik/km agar beban fisiologis pada sistem kardiovaskular tetap sesuai dengan tujuan latihan tanpa memicu kelelahan ekstrem."
          }
        },
        {
          "@type": "Question",
          "name": "Bagaimana cara menyimpan dan menyinkronkan program ke kalender lari?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Setelah menekan tombol 'Buat Program Latihan' dan meninjau hasil kalkulasi, klik tombol 'Simpan ke Kalender Lari'. Jika Anda telah masuk (login), seluruh jadwal latihan harian (jarak, target pace, dan jenis sesi) akan tersinkronisasi otomatis ke dashboard Kalender Lari Anda."
          }
        },
        {
          "@type": "Question",
          "name": "Apakah generator program lari ini 100% gratis digunakan?",
          "acceptedAnswer": {
            "@type": "Answer",
            "text": "Ya, Anda dapat buat program lari secara 100% gratis tanpa biaya langganan. Fitur ini mencakup penentuan target pace VDOT, periodisasi jadwal latihan harian (5K, 10K, Half Marathon, Full Marathon), panduan nutrisi protein, hingga sinkronisasi langsung ke kalender lari pribadi Anda."
          }
        }
      ]
    }
  ]
}
</script>
@endverbatim
@endpush

@push('styles')
<style>
    [v-cloak] { display: none !important; }

    /* ======================================================================
       TRAINING STUDIO — /buat-program-lari
       Editorial running-culture shell (master template language) on top of the
       RuangLari 2027 theme tokens, so it works on Dark and Editorial 2027.
       ====================================================================== */
    .pts {
        --pts-ink: var(--rl27-ink, #101713);
        --pts-ink-2: var(--rl27-ink-2, #18221c);
        --pts-surface: var(--rl27-card);
        --pts-surface-2: var(--rl27-card-2);
        --pts-bg: var(--rl27-bg);
        --pts-bg-2: var(--rl27-bg-2);
        --pts-text: var(--rl27-text);
        --pts-muted: var(--rl27-secondary);
        --pts-dim: var(--rl27-secondary);
        --pts-line: var(--rl27-line);
        --pts-line-2: var(--rl27-line-strong);
        --pts-accent: var(--rl27-accent);
        --pts-accent-fg: var(--rl27-accent-fg);
        --pts-accent-text: var(--rl27-accent-text);
        --pts-hero-accent: var(--rl27-hero-accent);
        --pts-hero-accent-fg: var(--rl27-hero-accent-fg);
        --pts-forest: var(--rl27-forest, #294d3b);
        --pts-orange: #ff754e;
        --pts-display: var(--rl27-display);
        --pts-body: var(--rl27-body);
        --pts-mono: var(--rl27-mono);
        --pts-ease: cubic-bezier(.2, .75, .2, 1);

        background: var(--pts-bg);
        color: var(--pts-text);
        font-family: var(--pts-body);
    }
    .pts * { box-sizing: border-box; }
    .pts svg { fill: none; stroke: currentColor; stroke-width: 1.7; stroke-linecap: round; stroke-linejoin: round; }

    .pts-wrap { width: min(1280px, calc(100% - 48px)); margin-inline: auto; }

    .pts-mono,
    .pts-label-mono {
        font-family: var(--pts-mono);
        font-size: 10px;
        font-weight: 600;
        letter-spacing: .14em;
        text-transform: uppercase;
    }
    .pts-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-family: var(--pts-mono);
        font-size: 10.5px;
        font-weight: 600;
        letter-spacing: .15em;
        text-transform: uppercase;
        color: var(--pts-accent-text);
    }
    .pts-eyebrow::before {
        content: "";
        width: 22px;
        height: 1.5px;
        background: currentColor;
        opacity: .6;
    }
    .pts-eyebrow--light { color: var(--pts-hero-accent); }

    /* -------------------------------------------------------- Buttons */
    .pts-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 9px;
        min-height: 44px;
        padding: 0 18px;
        border-radius: 0.375rem;
        border: 1px solid transparent;
        font-family: var(--pts-body);
        font-size: 12.5px;
        font-weight: 700;
        line-height: 1;
        text-decoration: none;
        cursor: pointer;
        transition: background-color .16s ease, color .16s ease, border-color .16s ease, transform .2s var(--pts-ease);
    }
    .pts-btn:disabled { opacity: .55; cursor: not-allowed; }
    .pts-btn:focus-visible,
    .pts-chip:focus-visible,
    .pts-step-btn:focus-visible,
    .pts-input:focus-visible,
    .pts-select:focus-visible,
    .pts-faq summary:focus-visible,
    .pts-tab:focus-visible {
        outline: 3px solid #6d9d31;
        outline-offset: 2px;
    }
    .pts-btn--accent {
        background: var(--pts-accent);
        border-color: var(--pts-accent);
        color: var(--pts-accent-fg);
    }
    .pts-btn--accent:hover { background: var(--rl-accent-hover); border-color: var(--rl-accent-hover); }
    .pts-btn--ink {
        background: var(--pts-ink);
        border-color: var(--pts-ink);
        color: #fbfcf7;
    }
    .pts-btn--ink:hover { background: var(--pts-forest); border-color: var(--pts-forest); }
    .pts-btn--outline {
        background: transparent;
        border-color: var(--pts-line-2);
        color: var(--pts-text);
    }
    .pts-btn--outline:hover { border-color: var(--pts-accent-text); color: var(--pts-accent-text); }
    .pts-btn--hero {
        background: var(--pts-hero-accent);
        border-color: var(--pts-hero-accent);
        color: var(--pts-hero-accent-fg);
        min-height: 48px;
        padding: 0 22px;
        font-size: 13px;
    }
    .pts-btn--hero:hover { filter: brightness(1.06); transform: translateY(-1px); }
    .pts-btn--hero-outline {
        background: rgba(16, 23, 19, .6);
        border-color: rgba(251, 252, 247, .3);
        color: #fbfcf7;
        min-height: 48px;
        padding: 0 22px;
        font-size: 13px;
    }
    .pts-btn--hero-outline:hover { border-color: var(--pts-hero-accent); color: var(--pts-hero-accent); }
    .pts-btn--block { width: 100%; }
    .pts-btn--sm { min-height: 36px; padding: 0 12px; font-size: 11.5px; }

    /* ------------------------------------------------------------ HERO */
    .pts-hero {
        position: relative;
        background: var(--pts-ink);
        color: #fbfcf7;
        padding: 44px 0 34px;
        overflow: hidden;
        isolation: isolate;
    }
    .pts-hero::before {
        content: "";
        position: absolute;
        z-index: -1;
        right: -140px;
        top: -200px;
        width: 480px;
        height: 480px;
        border: 1px solid rgba(213, 255, 88, .2);
        border-radius: 50%;
        box-shadow: 0 0 0 48px rgba(213, 255, 88, .03), 0 0 0 104px rgba(213, 255, 88, .022);
    }
    .pts-hero::after {
        content: "";
        position: absolute;
        z-index: -1;
        inset: 0;
        background:
            radial-gradient(120% 90% at 12% 0%, rgba(41, 77, 59, .42) 0%, transparent 60%),
            linear-gradient(180deg, rgba(10, 17, 13, 0) 40%, rgba(10, 17, 13, .55) 100%);
        pointer-events: none;
    }
    .pts-hero-photo {
        position: absolute;
        z-index: -2;
        inset: 0;
        overflow: hidden;
        pointer-events: none;
    }
    .pts-hero-photo img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center 38%;
        filter: brightness(.34) saturate(.82) contrast(1.06);
    }
    .pts-hero-photo::after {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(90deg, rgba(10, 17, 13, .97) 0%, rgba(10, 17, 13, .88) 46%, rgba(10, 17, 13, .66) 100%);
    }
    .pts-crumb {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
        margin-bottom: 26px;
        font-family: var(--pts-mono);
        font-size: 10px;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: #9ba79e;
    }
    .pts-crumb a { color: #cbd5cf; text-decoration: none; transition: color .15s ease; }
    .pts-crumb a:hover { color: var(--pts-hero-accent); }
    .pts-crumb strong { color: var(--pts-hero-accent); font-weight: 700; }

    .pts-hero-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 392px;
        gap: 44px;
        align-items: start;
    }
    .pts-hero h1 {
        margin: 14px 0 0;
        font-family: var(--pts-display);
        font-size: clamp(34px, 4.6vw, 58px);
        font-weight: 700;
        line-height: .96;
        letter-spacing: -.045em;
        color: #fff;
    }
    .pts-hero h1 em {
        font-style: normal;
        color: var(--pts-hero-accent);
    }
    .pts-lede {
        margin: 18px 0 0;
        max-width: 620px;
        font-size: 14px;
        line-height: 1.7;
        color: #c5d0c8;
    }
    .pts-hero-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 10px;
        margin-top: 26px;
    }
    .pts-hero-link {
        margin-left: 4px;
        font-size: 12px;
        font-weight: 600;
        color: #c5d0c8;
        text-decoration: underline;
        text-underline-offset: 3px;
        text-decoration-color: rgba(197, 208, 200, .4);
    }
    .pts-hero-link:hover { color: #fff; text-decoration-color: #fff; }

    .pts-hero-proof {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 22px;
        font-family: var(--pts-mono);
        font-size: 9.5px;
        letter-spacing: .13em;
        text-transform: uppercase;
        color: #8b978e;
    }
    .pts-hero-proof b { color: var(--pts-hero-accent); font-weight: 700; }
    .pts-hero-proof i { width: 22px; height: 1px; background: rgba(251, 252, 247, .28); }

    .pts-hero-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 18px;
        margin-top: 38px;
        padding-top: 20px;
        border-top: 1px solid rgba(251, 252, 247, .14);
    }
    .pts-hero-bottom > span {
        font-family: var(--pts-mono);
        font-size: 9.5px;
        letter-spacing: .13em;
        text-transform: uppercase;
        color: #8b978e;
        max-width: 420px;
    }
    .pts-hero-stats { display: flex; align-items: center; gap: 0; }
    .pts-hero-stat { padding: 0 18px; border-left: 1px solid rgba(251, 252, 247, .14); }
    .pts-hero-stat:first-child { padding-left: 0; border-left: 0; }
    .pts-hero-stat strong {
        display: block;
        font-family: var(--pts-display);
        font-size: 22px;
        font-weight: 700;
        line-height: 1;
        letter-spacing: -.04em;
        color: #fff;
    }
    .pts-hero-stat span {
        display: block;
        margin-top: 5px;
        font-family: var(--pts-mono);
        font-size: 8.5px;
        letter-spacing: .11em;
        text-transform: uppercase;
        color: #8b978e;
    }

    /* ------------------------------------------- HERO CALCULATOR (VDOT) */
    .pts-lab {
        background: #141d18;
        border: 1px solid rgba(251, 252, 247, .16);
        border-radius: 0.5rem;
        overflow: hidden;
        box-shadow: 0 26px 60px -30px rgba(0, 0, 0, .8);
    }
    .pts-lab-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        padding: 15px 16px 13px;
        background: #0d1411;
        border-bottom: 1px solid rgba(251, 252, 247, .12);
    }
    .pts-lab-head span {
        display: block;
        font-family: var(--pts-mono);
        font-size: 9px;
        font-weight: 600;
        letter-spacing: .14em;
        text-transform: uppercase;
        color: #8b978e;
    }
    .pts-lab-head h2 {
        margin: 5px 0 0;
        font-family: var(--pts-display);
        font-size: 17px;
        font-weight: 700;
        letter-spacing: -.03em;
        color: #fff;
    }
    .pts-lab-tag {
        flex: none;
        padding: 4px 7px;
        border: 1px solid rgba(251, 252, 247, .18);
        border-radius: 3px;
        font-family: var(--pts-mono);
        font-size: 8.5px;
        font-weight: 600;
        letter-spacing: .09em;
        text-transform: uppercase;
        color: #c5d0c8;
    }
    .pts-lab-body { padding: 16px; display: grid; gap: 13px; }
    .pts-lab-field > label,
    .pts-lab-field > .pts-lab-label {
        display: block;
        margin-bottom: 6px;
        font-size: 11.5px;
        font-weight: 600;
        color: #c5d0c8;
    }
    .pts-dark-input {
        width: 100%;
        min-height: 40px;
        padding: 0 11px;
        border: 1px solid rgba(251, 252, 247, .2);
        border-radius: 3px;
        background: #0d1411;
        color: #fff;
        font-family: var(--pts-body);
        font-size: 13px;
        font-weight: 600;
        outline: 0;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .pts-dark-input::placeholder { color: #6d7a71; font-weight: 400; }
    .pts-dark-input:focus {
        border-color: var(--pts-hero-accent);
        box-shadow: 0 0 0 2px rgba(213, 255, 88, .14);
    }
    select.pts-dark-input { cursor: pointer; appearance: none; }
    .pts-timegrid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; }
    .pts-timegrid .pts-dark-input { text-align: center; font-family: var(--pts-mono); font-size: 14px; }
    .pts-timegrid small {
        display: block;
        margin-top: 4px;
        text-align: center;
        font-family: var(--pts-mono);
        font-size: 8.5px;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: #8b978e;
    }
    .pts-lab-divider { height: 1px; background: rgba(251, 252, 247, .12); margin: 2px 0; }
    .pts-lab-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        flex-wrap: wrap;
    }
    .pts-lab-row > span { font-size: 11.5px; font-weight: 600; color: #dfe7e1; }
    .pts-lab-row > span em { font-style: normal; color: #8b978e; font-weight: 400; }
    .pts-link-lime {
        border: 0;
        background: none;
        padding: 0;
        font-size: 11px;
        font-weight: 700;
        color: var(--pts-hero-accent);
        cursor: pointer;
        text-decoration: none;
    }
    .pts-link-lime:hover { text-decoration: underline; }
    #tool-container .pts-link-lime,
    .pts-panel .pts-link-lime {
        color: var(--pts-accent-text);
        text-decoration: underline;
        text-underline-offset: 2px;
    }
    #tool-container .pts-link-lime:hover,
    .pts-panel .pts-link-lime:hover {
        opacity: .8;
    }
    .pts-link-muted {
        border: 0;
        background: none;
        padding: 0;
        font-size: 11px;
        color: #8b978e;
        cursor: pointer;
    }
    .pts-link-muted:hover { color: #fff; }

    .pts-lab-result {
        border-top: 1px solid rgba(251, 252, 247, .12);
        background: #0d1411;
        padding: 15px 16px 16px;
        display: grid;
        gap: 12px;
    }
    .pts-status {
        padding: 11px 12px;
        border-radius: 3px;
        border: 1px solid rgba(251, 252, 247, .14);
        font-size: 11.5px;
        line-height: 1.6;
        color: #dfe7e1;
        display: grid;
        gap: 7px;
    }
    .pts-status strong { color: #fff; font-size: 11.5px; }
    .pts-status.is-rejected { background: rgba(244, 63, 94, .12); border-color: rgba(244, 63, 94, .42); }
    .pts-status.is-caution { background: rgba(245, 158, 11, .12); border-color: rgba(245, 158, 11, .42); }
    .pts-status.is-realistic { background: rgba(213, 255, 88, .09); border-color: rgba(213, 255, 88, .38); }
    .pts-status-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; flex-wrap: wrap; }
    .pts-status-badge {
        font-family: var(--pts-mono);
        font-size: 9.5px;
        font-weight: 700;
        letter-spacing: .06em;
        padding: 3px 6px;
        border-radius: 2px;
        background: rgba(0, 0, 0, .3);
        color: #fff;
    }
    .pts-status-foot {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        flex-wrap: wrap;
        padding-top: 8px;
        border-top: 1px solid rgba(251, 252, 247, .14);
        font-family: var(--pts-mono);
        font-size: 10px;
        color: #c5d0c8;
    }
    .pts-vdot-strip {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 11px 12px;
        border: 1px solid rgba(251, 252, 247, .14);
        border-radius: 3px;
        background: rgba(251, 252, 247, .04);
    }
    .pts-vdot-strip span {
        display: block;
        font-family: var(--pts-mono);
        font-size: 8.5px;
        letter-spacing: .12em;
        text-transform: uppercase;
        color: #8b978e;
    }
    .pts-vdot-strip b {
        display: block;
        margin-top: 3px;
        font-family: var(--pts-display);
        font-size: 26px;
        font-weight: 700;
        letter-spacing: -.05em;
        line-height: 1;
        color: var(--pts-hero-accent);
    }
    .pts-vdot-strip em {
        display: block;
        margin-top: 3px;
        font-style: normal;
        font-size: 12px;
        font-weight: 600;
        color: #fff;
        text-align: right;
    }
    .pts-tabs {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 4px;
        padding: 4px;
        border: 1px solid rgba(251, 252, 247, .14);
        border-radius: 3px;
        background: rgba(0, 0, 0, .28);
    }
    .pts-tab {
        border: 0;
        background: transparent;
        border-radius: 2px;
        padding: 7px 8px;
        font-size: 10.5px;
        font-weight: 600;
        color: #a8b4ab;
        cursor: pointer;
        transition: background-color .15s ease, color .15s ease;
    }
    .pts-tab.is-active { background: var(--pts-hero-accent); color: var(--pts-hero-accent-fg); font-weight: 700; }
    .pts-pace-list { display: grid; gap: 5px; }
    .pts-pace-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding: 7px 10px;
        border-radius: 2px;
        background: rgba(251, 252, 247, .05);
        font-size: 11px;
        color: #c5d0c8;
    }
    .pts-pace-row b {
        font-family: var(--pts-mono);
        font-size: 11.5px;
        font-weight: 700;
        color: #fff;
        white-space: nowrap;
    }
    .pts-pace-row b small { color: #8b978e; font-weight: 400; font-size: 9.5px; }

    /* ---------------------------------------------------------- TICKER */
    .pts-ticker {
        background: var(--pts-accent);
        color: var(--pts-accent-fg);
        overflow: hidden;
        border-bottom: 1px solid var(--pts-line);
    }
    .pts-ticker-track {
        display: flex;
        align-items: center;
        gap: 28px;
        width: max-content;
        padding: 11px 0;
        animation: ptsMarquee 40s linear infinite;
    }
    .pts-ticker-item {
        display: flex;
        align-items: center;
        gap: 28px;
        white-space: nowrap;
        font-family: var(--pts-mono);
        font-size: 10.5px;
        font-weight: 600;
        letter-spacing: .13em;
        text-transform: uppercase;
    }
    @keyframes ptsMarquee { to { transform: translateX(-50%); } }

    /* --------------------------------------------------- SECTION RHYTHM */
    .pts-section { padding: 66px 0; }
    .pts-section--alt {
        background: var(--pts-bg-2);
        border-block: 1px solid var(--pts-line);
    }
    .pts-section-head {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 36px;
        margin-bottom: 34px;
    }
    .pts-section-head h2 {
        margin: 12px 0 0;
        font-family: var(--pts-display);
        font-size: clamp(27px, 3.6vw, 42px);
        font-weight: 700;
        line-height: .98;
        letter-spacing: -.045em;
        color: var(--pts-text);
    }
    .pts-section-head h2 em { font-style: normal; color: var(--pts-accent-text); }
    .pts-section-head p {
        margin: 0 0 3px;
        max-width: 360px;
        font-size: 12.5px;
        line-height: 1.7;
        color: var(--pts-muted);
    }

    /* ---------------------------------------------------- BUILDER SHELL */
    .pts-builder-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 322px;
        gap: 20px;
        align-items: start;
    }
    .pts-card {
        background: var(--pts-surface);
        border: 1px solid var(--pts-line);
        border-radius: 0.5rem;
        box-shadow: var(--rl-shadow-card, 0 10px 30px -22px rgba(0, 0, 0, .4));
    }
    .pts-builder-card { padding: 22px; }
    .pts-builder-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 16px;
        padding-bottom: 16px;
        border-bottom: 1px solid var(--pts-line);
    }
    .pts-builder-head h3 {
        margin: 7px 0 0;
        font-family: var(--pts-display);
        font-size: 22px;
        font-weight: 700;
        letter-spacing: -.04em;
        color: var(--pts-text);
    }
    .pts-demo-pill {
        flex: none;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 8px;
        border: 1px solid var(--pts-line-2);
        border-radius: 2px;
        font-family: var(--pts-mono);
        font-size: 8.5px;
        font-weight: 700;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: var(--pts-muted);
    }
    .pts-demo-pill i { width: 5px; height: 5px; border-radius: 50%; background: var(--pts-accent-text); }

    /* Stepper */
    .pts-stepper {
        display: flex;
        align-items: stretch;
        gap: 8px;
        margin: 18px 0 4px;
        padding: 0;
        list-style: none;
    }
    .pts-stepper li { flex: 1 1 0; display: flex; align-items: center; gap: 8px; min-width: 0; }
    .pts-step-btn {
        flex: 1;
        min-width: 0;
        display: grid;
        gap: 2px;
        padding: 10px 11px;
        text-align: left;
        border: 1px solid var(--pts-line-2);
        border-radius: 0.375rem;
        background: var(--pts-surface-2);
        cursor: pointer;
        transition: border-color .15s ease, background-color .15s ease;
    }
    .pts-step-btn:hover { border-color: var(--pts-accent-text); }
    .pts-step-btn > span {
        font-family: var(--pts-mono);
        font-size: 9px;
        font-weight: 700;
        letter-spacing: .1em;
        color: var(--pts-dim);
    }
    .pts-step-btn > b {
        font-size: 11.5px;
        font-weight: 700;
        color: var(--pts-text);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .pts-step-btn > small {
        font-size: 9.5px;
        color: var(--pts-dim);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .pts-stepper li.is-active .pts-step-btn {
        background: var(--pts-accent);
        border-color: var(--pts-accent);
    }
    .pts-stepper li.is-active .pts-step-btn > span,
    .pts-stepper li.is-active .pts-step-btn > b,
    .pts-stepper li.is-active .pts-step-btn > small { color: var(--pts-accent-fg); }
    .pts-stepper li.is-done .pts-step-btn { border-color: var(--pts-accent); }
    .pts-stepper li.is-done .pts-step-btn > span { color: var(--pts-accent-text); }
    .pts-step-line { flex: none; width: 14px; height: 1px; background: var(--pts-line-2); }

    /* Form blocks */
    .pts-panel {
        margin-top: 20px;
        padding: 18px;
        border: 1px solid var(--pts-line-2);
        border-radius: 0.375rem;
        background: var(--pts-surface-2);
    }
    .pts-block + .pts-block { margin-top: 18px; }
    .pts-block-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        flex-wrap: wrap;
        margin-bottom: 16px;
        padding-bottom: 13px;
        border-bottom: 1px solid var(--pts-line);
    }
    .pts-block-head h4 {
        margin: 0;
        font-family: var(--pts-display);
        font-size: 17px;
        font-weight: 700;
        letter-spacing: -.03em;
        color: var(--pts-text);
    }
    .pts-block-head p {
        margin: 5px 0 0;
        font-size: 11.5px;
        line-height: 1.6;
        color: var(--pts-muted);
        max-width: 460px;
    }
    .pts-kicker {
        display: block;
        margin-bottom: 6px;
        font-family: var(--pts-mono);
        font-size: 9px;
        font-weight: 700;
        letter-spacing: .13em;
        text-transform: uppercase;
        color: var(--pts-accent-text);
    }
    .pts-field { display: block; }
    .pts-field + .pts-field { margin-top: 14px; }
    .pts-field-label {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 10px;
        margin-bottom: 6px;
        font-size: 11.5px;
        font-weight: 700;
        color: var(--pts-text);
    }
    .pts-field-label em {
        font-style: normal;
        font-family: var(--pts-mono);
        font-size: 8.5px;
        font-weight: 600;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: var(--pts-dim);
    }
    .pts-input,
    .pts-select {
        width: 100%;
        min-height: 42px;
        padding: 0 12px;
        border: 1px solid var(--pts-line-2);
        border-radius: 0.375rem;
        background: var(--pts-surface);
        color: var(--pts-text);
        font-family: var(--pts-body);
        font-size: 13px;
        font-weight: 600;
        outline: 0;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .pts-input::placeholder { color: var(--rl27-muted, var(--pts-muted)); font-weight: 400; opacity: .9; }
    .pts-input:focus,
    .pts-select:focus {
        border-color: var(--pts-accent-text);
        box-shadow: 0 0 0 2px var(--rl-accent-soft, rgba(204, 255, 0, .12));
    }
    .pts-select {
        cursor: pointer;
        appearance: none;
        background-image: linear-gradient(45deg, transparent 50%, var(--pts-dim) 50%), linear-gradient(135deg, var(--pts-dim) 50%, transparent 50%);
        background-position: calc(100% - 16px) 19px, calc(100% - 11px) 19px;
        background-size: 5px 5px, 5px 5px;
        background-repeat: no-repeat;
        padding-right: 30px;
    }
    .pts-help { margin: 6px 0 0; font-size: 10.5px; line-height: 1.6; color: var(--pts-dim); }

    .pts-chip-grid { display: grid; gap: 7px; }
    .pts-chip-grid--3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .pts-chip-grid--5 { grid-template-columns: repeat(5, minmax(0, 1fr)); }
    .pts-chip {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 2px;
        padding: 10px 11px;
        border: 1px solid var(--pts-line-2);
        border-radius: 0.375rem;
        background: var(--pts-surface);
        color: var(--pts-text);
        text-align: left;
        cursor: pointer;
        transition: border-color .15s ease, background-color .15s ease, color .15s ease;
    }
    .pts-chip:hover { border-color: var(--pts-accent-text); }
    .pts-chip b { font-family: var(--pts-display); font-size: 14px; font-weight: 700; letter-spacing: -.02em; line-height: 1.1; }
    .pts-chip small { font-size: 9.5px; line-height: 1.3; color: var(--pts-dim); }
    .pts-chip.is-active {
        background: var(--pts-accent);
        border-color: var(--pts-accent);
        color: var(--pts-accent-fg);
    }
    .pts-chip.is-active small { color: var(--pts-accent-fg); opacity: .8; }

    .pts-toggle {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 13px;
        border: 1px solid var(--pts-line);
        border-radius: 0.375rem;
        background: var(--pts-surface);
        cursor: pointer;
    }
    .pts-toggle input {
        flex: none;
        width: 16px;
        height: 16px;
        margin-top: 2px;
        accent-color: var(--pts-accent);
        cursor: pointer;
    }
    .pts-toggle span { display: block; }
    .pts-toggle b { display: block; font-size: 12px; font-weight: 700; color: var(--pts-text); }
    .pts-toggle small { display: block; margin-top: 3px; font-size: 10.5px; line-height: 1.6; color: var(--pts-muted); }

    .pts-actions {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-top: 18px;
        padding-top: 15px;
        border-top: 1px solid var(--pts-line);
    }
    .pts-actions .pts-hint { font-size: 10.5px; color: var(--pts-dim); }

    .pts-inline-note {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 12px;
        border: 1px solid var(--pts-line);
        border-radius: 0.375rem;
        background: var(--pts-surface);
        font-size: 11px;
        line-height: 1.65;
        color: var(--pts-muted);
    }
    .pts-inline-note b { color: var(--pts-text); }
    .pts-inline-note .pts-dot {
        flex: none;
        width: 18px;
        height: 18px;
        display: grid;
        place-items: center;
        border-radius: 50%;
        background: var(--pts-accent);
        color: var(--pts-accent-fg);
        font-family: var(--pts-mono);
        font-size: 10px;
        font-weight: 700;
    }

    /* Feasibility meter */
    .pts-meter-head {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        margin-bottom: 10px;
    }
    .pts-score {
        font-family: var(--pts-display);
        font-size: 24px;
        font-weight: 700;
        letter-spacing: -.05em;
        line-height: 1;
        color: var(--pts-text);
    }
    .pts-score small { font-size: 10px; font-weight: 600; color: var(--pts-dim); }
    .pts-meter {
        height: 5px;
        border-radius: 999px;
        background: var(--pts-line);
        overflow: hidden;
    }
    .pts-meter > i { display: block; height: 100%; border-radius: 999px; background: var(--pts-accent); transition: width .45s var(--pts-ease); }
    .pts-meter.is-caution > i { background: #f59e0b; }
    .pts-meter.is-risk > i { background: var(--pts-orange); }
    .pts-meter.is-rejected > i { background: #e11d48; }
    .pts-tag {
        display: inline-flex;
        align-items: center;
        padding: 3px 7px;
        border-radius: 2px;
        border: 1px solid var(--pts-line-2);
        font-family: var(--pts-mono);
        font-size: 9px;
        font-weight: 700;
        letter-spacing: .09em;
        text-transform: uppercase;
        color: var(--pts-text);
    }
    .pts-tag--accent { background: var(--pts-accent); border-color: var(--pts-accent); color: var(--pts-accent-fg); }
    .pts-options { display: grid; gap: 6px; margin-top: 10px; }
    .pts-option-btn {
        display: flex;
        align-items: center;
        gap: 8px;
        width: 100%;
        padding: 9px 11px;
        border: 1px solid var(--pts-line);
        border-radius: 0.375rem;
        background: var(--pts-surface);
        color: var(--pts-text);
        font-size: 11px;
        font-weight: 600;
        text-align: left;
        cursor: pointer;
        transition: border-color .15s ease, background-color .15s ease;
    }
    .pts-option-btn:hover { border-color: var(--pts-accent-text); background: var(--rl-accent-soft, rgba(204, 255, 0, .08)); }
    .pts-option-btn i { flex: none; width: 6px; height: 6px; border-radius: 50%; background: var(--pts-accent); }

    /* ------------------------------------------------------ LIVE SUMMARY */
    .pts-summary {
        position: sticky;
        top: 88px;
        padding: 20px;
        border-radius: 0.5rem;
        background: var(--pts-ink);
        border: 1px solid var(--pts-line-2);
        color: #fbfcf7;
        overflow: hidden;
        isolation: isolate;
    }
    .pts-summary::after {
        content: "";
        position: absolute;
        z-index: -1;
        right: -60px;
        top: -70px;
        width: 170px;
        height: 170px;
        border: 1px solid rgba(213, 255, 88, .18);
        border-radius: 50%;
    }
    .pts-summary-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(251, 252, 247, .14);
    }
    .pts-summary-top span:first-child {
        font-family: var(--pts-mono);
        font-size: 9px;
        letter-spacing: .13em;
        text-transform: uppercase;
        color: #c5cec7;
    }
    .pts-live {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-family: var(--pts-mono);
        font-size: 8.5px;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: var(--pts-hero-accent);
    }
    .pts-live i { width: 5px; height: 5px; border-radius: 50%; background: var(--pts-hero-accent); animation: ptsPulse 2s ease-in-out infinite; }
    @keyframes ptsPulse { 0%, 100% { opacity: 1; } 50% { opacity: .35; } }
    .pts-summary h3 {
        margin: 14px 0 0;
        font-family: var(--pts-display);
        font-size: 21px;
        font-weight: 700;
        line-height: 1.02;
        letter-spacing: -.04em;
        color: #fff;
    }
    .pts-summary h3 em { font-style: normal; color: var(--pts-hero-accent); }
    .pts-summary-distance {
        display: flex;
        align-items: baseline;
        gap: 7px;
        margin-top: 14px;
        padding-bottom: 12px;
        border-bottom: 1px solid rgba(251, 252, 247, .14);
    }
    .pts-summary-distance strong {
        font-family: var(--pts-display);
        font-size: 38px;
        font-weight: 700;
        letter-spacing: -.07em;
        line-height: .9;
        color: var(--pts-hero-accent);
    }
    .pts-summary-distance span {
        font-family: var(--pts-mono);
        font-size: 8.5px;
        letter-spacing: .11em;
        text-transform: uppercase;
        color: #c5cec7;
    }
    .pts-summary-list { margin: 12px 0 0; padding: 0; display: grid; gap: 8px; }
    .pts-summary-list > div {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 10px;
        font-size: 11.5px;
    }
    .pts-summary-list dt { color: #c5cec7; }
    .pts-summary-list dd { margin: 0; font-weight: 700; color: #fff; text-align: right; }
    .pts-summary-note {
        margin: 14px 0 0;
        padding-top: 12px;
        border-top: 1px solid rgba(251, 252, 247, .14);
        font-size: 9.5px;
        line-height: 1.65;
        color: #c5cec7;
    }
    .pts-summary-cta { margin-top: 12px; display: grid; gap: 7px; }
    .pts-summary .pts-btn--hero-outline { min-height: 40px; font-size: 11.5px; padding: 0 14px; }
    .pts-summary .pts-btn--hero { min-height: 40px; font-size: 11.5px; padding: 0 14px; }
    /* ----------------------------------------------------------- RESULT */
    .pts-result-head {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 30px;
        margin-bottom: 26px;
    }
    .pts-result-head h2 {
        margin: 12px 0 0;
        font-family: var(--pts-display);
        font-size: clamp(27px, 3.6vw, 42px);
        font-weight: 700;
        line-height: .98;
        letter-spacing: -.045em;
    }
    .pts-result-head h2 em { font-style: normal; color: var(--pts-accent-text); }
    .pts-result-head p { margin: 10px 0 0; font-size: 12.5px; line-height: 1.65; color: var(--pts-muted); max-width: 520px; }
    .pts-stamp {
        flex: none;
        display: grid;
        gap: 3px;
        padding: 11px 13px;
        border: 1px solid var(--pts-line-2);
        border-radius: 3px;
        text-align: right;
        color: var(--pts-text);
    }
    .pts-stamp span {
        font-family: var(--pts-mono);
        font-size: 8px;
        letter-spacing: .14em;
        text-transform: uppercase;
        color: var(--pts-dim);
    }
    .pts-stamp strong {
        font-family: var(--pts-display);
        font-size: 15px;
        font-weight: 700;
        line-height: 1.05;
        letter-spacing: -.03em;
        color: var(--pts-accent-text);
    }

    .pts-strip {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1px;
        background: var(--pts-line);
        border: 1px solid var(--pts-line);
        border-radius: 4px;
        overflow: hidden;
        margin-bottom: 22px;
    }
    .pts-strip > div { padding: 13px 15px; background: var(--pts-surface); }
    .pts-strip span {
        display: block;
        font-family: var(--pts-mono);
        font-size: 8.5px;
        letter-spacing: .11em;
        text-transform: uppercase;
        color: var(--pts-dim);
    }
    .pts-strip strong {
        display: block;
        margin-top: 5px;
        font-family: var(--pts-display);
        font-size: 19px;
        font-weight: 700;
        letter-spacing: -.04em;
        line-height: 1;
        color: var(--pts-text);
    }
    .pts-strip strong small { font-size: 10px; font-weight: 600; color: var(--pts-dim); }

    .pts-workspace {
        display: grid;
        grid-template-columns: minmax(0, 1fr) 322px;
        gap: 20px;
        align-items: start;
    }
    .pts-week {
        padding: 18px;
        background: var(--pts-surface);
        border: 1px solid var(--pts-line);
        border-radius: 0.5rem;
    }
    .pts-week + .pts-week { margin-top: 14px; }
    .pts-week-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
        padding-bottom: 12px;
        margin-bottom: 13px;
        border-bottom: 1px solid var(--pts-line);
    }
    .pts-week-meta > div { display: flex; align-items: center; gap: 9px; flex-wrap: wrap; }
    .pts-week-meta h3 {
        margin: 0;
        font-family: var(--pts-display);
        font-size: 16px;
        font-weight: 700;
        letter-spacing: -.03em;
        color: var(--pts-text);
    }
    .pts-week-meta strong {
        font-family: var(--pts-mono);
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .05em;
        color: var(--pts-text);
    }
    .pts-week-meta > span {
        font-family: var(--pts-mono);
        font-size: 9px;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: var(--pts-dim);
    }
    .pts-deload {
        padding: 2px 6px;
        border: 1px solid var(--pts-line-2);
        border-radius: 2px;
        font-family: var(--pts-mono);
        font-size: 8px;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: var(--pts-accent-text);
    }
    .plan-screen { display:grid; grid-template-columns:minmax(0,1fr); gap:14px; min-width:0; font-size:14px; line-height:1.55; }
    .plan-screen label { display:grid; gap:6px; align-content:end; min-width:0; }
    .plan-screen :is(input,select,button) { min-width:0; min-height:44px; }
    .plan-screen .pts-help { font-size:13px; line-height:1.6; }
    .screen-weeks, .screen-pair, .screen-days { display:grid; gap:10px; grid-template-columns:repeat(4,minmax(0,1fr)); }
    .screen-pair { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .screen-days { grid-template-columns:repeat(auto-fit,minmax(46px,1fr)); gap:5px; }
    .screen-days .pts-chip { padding:4px; justify-content:center; align-items:center; }
    .plan-screen dd { font:700 1.25rem var(--pts-mono); margin:0; }
    .coach-history, .coach-settings { padding: 14px; border:1px solid var(--pts-line); border-radius:8px; margin:16px 0; }
    .coach-settings summary { min-height:44px; cursor:pointer; }
    .coach-row, .coach-day { display:flex; justify-content:space-between; align-items:center; gap:10px; flex-wrap:wrap; }
    .coach-day { display:grid; grid-template-columns: 4rem minmax(0,1fr) auto; border-bottom:1px solid var(--pts-line); padding:12px 0; }
    .coach-day span:last-child { font-family:var(--pts-mono); }
    .coach-metrics { display:grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap:10px; margin:12px 0; }
    .coach-metrics dt { font-size:12px; color:var(--pts-muted); }
    .coach-metrics dd { margin:3px 0; font:700 clamp(15px,2.3vw,22px) var(--pts-mono); }
    .coach-chart { display:flex; gap:3px; min-width:0; overflow-x:auto; padding:4px; }
    .coach-chart button { display:flex; flex:1 0 44px; flex-direction:column; gap:7px; justify-content:end; height:120px; align-items:center; font:600 12px var(--pts-mono); }
    .coach-chart button span { width:66%; background:var(--pts-muted); border-radius:3px 3px 0 0; }
    .coach-chart button:focus-visible { outline:2px solid var(--pts-accent-text); outline-offset:1px; }
    .coach-chart button[aria-pressed=true] { text-decoration:underline; text-underline-offset:3px; }
    .coach-chart button[aria-pressed=true] span { background:var(--pts-accent-text); }
    .plan-screen .pts-toggle { display:flex; }
    .plan-screen .pts-toggle input { min-height:0; }
    .plan-screen .pts-link-lime { justify-self:start; text-align:left; }
    @media(max-width:520px) {
        .plan-screen .screen-pair { grid-template-columns:1fr; }
        .coach-day { font-size:13px; grid-template-columns: 3rem minmax(0,1fr) auto; }
    }
    .plan-details { font-size:14px; line-height:1.6; overflow-wrap:anywhere; }
    .plan-details summary { padding:12px 0; cursor:pointer; font-weight:600; }
    .plan-details div { border-top:1px solid var(--pts-line); padding:12px 0; }
    .plan-details p { white-space:pre-line; }
    @media(max-width:560px) { .plan-screen .screen-weeks { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    .pts-week-grid {
        display: grid;
        grid-template-columns: repeat(7, minmax(0, 1fr));
        gap: 7px;
    }
    .pts-session {
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 8px;
        min-height: 104px;
        padding: 9px;
        border: 1px solid var(--pts-line);
        border-left: 3px solid var(--tone, var(--pts-line-2));
        border-radius: 3px;
        background: var(--tone-bg, transparent);
    }
    .pts-session-day {
        font-family: var(--pts-mono);
        font-size: 8px;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: var(--pts-dim);
    }
    .pts-session h4 {
        margin: 0 0 5px;
        font-size: 9.5px;
        font-weight: 700;
        line-height: 1.25;
        text-transform: uppercase;
        letter-spacing: .03em;
        color: var(--pts-text);
    }
    .pts-session-dist {
        margin: 0;
        font-family: var(--pts-display);
        font-size: 14px;
        font-weight: 700;
        letter-spacing: -.03em;
        color: var(--pts-text);
    }
    .pts-session-dist small { font-size: 8.5px; font-weight: 500; color: var(--pts-dim); margin-left: 2px; }
    .pts-session-pace {
        margin: 4px 0 0;
        font-family: var(--pts-mono);
        font-size: 9px;
        font-weight: 700;
        color: var(--tone, var(--pts-accent-text));
    }
    .pts-t-easy_run { --tone: #3f7d9e; --tone-bg: rgba(63, 125, 158, .09); }
    .pts-t-run_walk { --tone: #0f766e; --tone-bg: rgba(15, 118, 110, .09); }
    .pts-t-long_run { --tone: #2563eb; --tone-bg: rgba(37, 99, 235, .09); }
    .pts-t-marathon { --tone: #0891b2; --tone-bg: rgba(8, 145, 178, .09); }
    .pts-t-tempo { --tone: #b45309; --tone-bg: rgba(180, 83, 9, .09); }
    .pts-t-threshold { --tone: #b45309; --tone-bg: rgba(180, 83, 9, .09); }
    .pts-t-interval { --tone: #be123c; --tone-bg: rgba(190, 18, 60, .09); }
    .pts-t-repetition { --tone: #a21caf; --tone-bg: rgba(162, 28, 175, .09); }
    .pts-t-hill { --tone: #0e7490; --tone-bg: rgba(14, 116, 144, .09); }
    .pts-t-strength { --tone: #4338ca; --tone-bg: rgba(67, 56, 202, .09); }
    .pts-t-rest { --tone: var(--pts-line-2); --tone-bg: transparent; }
    .pts-legend {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
        margin-top: 13px;
        font-size: 9.5px;
        color: var(--pts-dim);
    }
    .pts-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .pts-legend i { width: 9px; height: 9px; border-radius: 2px; background: var(--tone); display: inline-block; }

    .pts-side { display: grid; gap: 14px; position: sticky; top: 88px; }
    .pts-side-card { padding: 16px; background: var(--pts-surface); border: 1px solid var(--pts-line); border-radius: 0.5rem; }
    .pts-side-card h3 {
        margin: 0 0 11px;
        padding-bottom: 9px;
        border-bottom: 1px solid var(--pts-line);
        font-family: var(--pts-mono);
        font-size: 9.5px;
        font-weight: 700;
        letter-spacing: .11em;
        text-transform: uppercase;
        color: var(--pts-muted);
    }
    .pts-kv { display: grid; gap: 7px; font-size: 11.5px; }
    .pts-kv > div { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; }
    .pts-kv dt, .pts-kv span.pts-kv-k { color: var(--pts-dim); }
    .pts-kv dd, .pts-kv span.pts-kv-v { margin: 0; font-weight: 700; color: var(--pts-text); text-align: right; }
    .pts-pace-item {
        padding: 9px 10px;
        border: 1px solid var(--pts-line);
        border-radius: 3px;
        background: var(--pts-surface-2);
    }
    .pts-pace-item + .pts-pace-item { margin-top: 6px; }
    .pts-pace-item-top { display: flex; align-items: baseline; justify-content: space-between; gap: 10px; }
    .pts-pace-item-top b { font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; }
    .pts-pace-item-top strong { font-family: var(--pts-mono); font-size: 11.5px; font-weight: 700; color: var(--pts-text); white-space: nowrap; }
    .pts-pace-item-hr {
        display: flex;
        align-items: baseline;
        justify-content: space-between;
        gap: 10px;
        margin-top: 5px;
        padding-top: 5px;
        border-top: 1px solid var(--pts-line);
        font-size: 9.5px;
        color: var(--pts-dim);
    }
    .pts-runwalk-note {
        padding: 10px;
        margin-bottom: 9px;
        border: 1px solid rgba(15, 118, 110, .35);
        border-radius: 3px;
        background: rgba(15, 118, 110, .1);
        font-size: 10.5px;
        line-height: 1.6;
        color: var(--pts-text);
    }
    .pts-runwalk-note b { display: block; margin-bottom: 3px; color: #0f766e; }

    /* ----------------------------------------------------------- METHOD */
    .pts-method-grid {
        display: grid;
        grid-template-columns: 1.15fr 1fr 1fr;
        gap: 14px;
    }
    .pts-method-item {
        display: flex;
        flex-direction: column;
        padding: 20px;
        background: var(--pts-surface);
        border: 1px solid var(--pts-line);
        border-radius: 0.5rem;
    }
    .pts-method-item--featured { background: var(--pts-ink); border-color: var(--pts-ink); color: #fbfcf7; }
    .pts-method-item .pts-method-index {
        font-family: var(--pts-mono);
        font-size: 8.5px;
        font-weight: 700;
        letter-spacing: .13em;
        text-transform: uppercase;
        color: var(--pts-dim);
    }
    .pts-method-item--featured .pts-method-index { color: var(--pts-hero-accent); }
    .pts-method-graphic {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 88px;
        margin: 14px 0;
        border: 1px dashed var(--pts-line-2);
        border-radius: 3px;
    }
    .pts-method-item--featured .pts-method-graphic { border-color: rgba(213, 255, 88, .32); }
    .pts-method-graphic b {
        font-family: var(--pts-display);
        font-size: 26px;
        font-weight: 700;
        letter-spacing: -.05em;
        color: var(--pts-accent-text);
    }
    .pts-method-item--featured .pts-method-graphic b { color: var(--pts-hero-accent); }
    .pts-method-graphic span {
        font-family: var(--pts-mono);
        font-size: 9px;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: var(--pts-dim);
        padding: 4px 7px;
        border: 1px solid var(--pts-line-2);
        border-radius: 2px;
    }
    .pts-method-item--featured .pts-method-graphic span { color: #c5d0c8; border-color: rgba(251, 252, 247, .2); }
    .pts-method-graphic svg { width: 86%; height: 60%; color: var(--pts-accent-text); }
    .pts-method-item h3 {
        margin: 0;
        font-family: var(--pts-display);
        font-size: 17px;
        font-weight: 700;
        letter-spacing: -.03em;
        color: var(--pts-text);
    }
    .pts-method-item--featured h3 { color: #fff; }
    .pts-method-item p {
        margin: 7px 0 0;
        font-size: 11.5px;
        line-height: 1.65;
        color: var(--pts-muted);
    }
    .pts-method-item--featured p { color: rgba(251, 252, 247, .68); }

    /* ---------------------------------------------------------- TARGETS */
    .pts-target-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 12px;
    }
    .pts-target-card {
        display: flex;
        flex-direction: column;
        padding: 18px;
        background: var(--pts-surface);
        border: 1px solid var(--pts-line);
        border-radius: 0.5rem;
        transition: border-color .18s ease, transform .2s var(--pts-ease);
    }
    .pts-target-card:hover { border-color: var(--pts-accent-text); transform: translateY(-2px); }
    .pts-target-top { display: flex; align-items: flex-start; justify-content: space-between; gap: 8px; }
    .pts-target-dist {
        font-family: var(--pts-display);
        font-size: 28px;
        font-weight: 700;
        letter-spacing: -.06em;
        line-height: 1;
        color: var(--pts-text);
    }
    .pts-target-card h3 {
        margin: 8px 0 0;
        font-family: var(--pts-display);
        font-size: 15px;
        font-weight: 700;
        letter-spacing: -.02em;
        color: var(--pts-text);
    }
    .pts-target-card p {
        margin: 7px 0 14px;
        font-size: 11px;
        line-height: 1.6;
        color: var(--pts-muted);
    }
    .pts-target-card a {
        margin-top: auto;
        font-size: 11px;
        font-weight: 700;
        color: var(--pts-accent-text);
        text-decoration: none;
    }
    .pts-target-card a:hover { text-decoration: underline; }

    /* -------------------------------------------------------- VDOT TABLE */
    .pts-table-wrap {
        margin-top: 14px;
        border: 1px solid var(--pts-line);
        border-radius: 0.375rem;
        overflow-x: auto;
    }
    .pts-table { width: 100%; border-collapse: collapse; font-size: 11px; min-width: 640px; }
    .pts-table thead th {
        padding: 10px 12px;
        text-align: left;
        background: var(--pts-surface-2);
        border-bottom: 1px solid var(--pts-line);
        font-family: var(--pts-mono);
        font-size: 8.5px;
        font-weight: 700;
        letter-spacing: .11em;
        text-transform: uppercase;
        color: var(--pts-muted);
        white-space: nowrap;
    }
    .pts-table tbody td {
        padding: 10px 12px;
        border-bottom: 1px solid var(--pts-line);
        color: var(--pts-muted);
        vertical-align: top;
    }
    .pts-table tbody tr:last-child td { border-bottom: 0; }
    .pts-table tbody td:first-child { font-weight: 700; white-space: nowrap; }
    .pts-zone-e { color: #3f7d9e; }
    .pts-zone-m { color: #2563eb; }
    .pts-zone-t { color: #b45309; }
    .pts-zone-i { color: #be123c; }
    .pts-zone-r { color: #a21caf; }

    /* --------------------------------------------------------------- FAQ */
    .pts-faq-layout {
        display: grid;
        grid-template-columns: minmax(0, 320px) minmax(0, 1fr);
        gap: 40px;
        align-items: start;
    }
    .pts-faq-intro h2 {
        margin: 12px 0 0;
        font-family: var(--pts-display);
        font-size: clamp(26px, 3.2vw, 38px);
        font-weight: 700;
        line-height: .98;
        letter-spacing: -.045em;
    }
    .pts-faq-intro h2 em { font-style: normal; color: var(--pts-accent-text); }
    .pts-faq-intro p { margin: 12px 0 0; font-size: 12px; line-height: 1.7; color: var(--pts-muted); }
    .pts-faq { display: grid; gap: 8px; }
    .pts-faq details {
        border: 1px solid var(--pts-line);
        border-radius: 0.375rem;
        background: var(--pts-surface);
        transition: border-color .15s ease;
    }
    .pts-faq details[open] { border-color: var(--pts-line-2); }
    .pts-faq summary {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        gap: 14px;
        padding: 13px 15px;
        cursor: pointer;
        list-style: none;
        font-size: 12px;
        font-weight: 700;
        line-height: 1.5;
        color: var(--pts-text);
    }
    .pts-faq summary::-webkit-details-marker { display: none; }
    .pts-faq summary svg {
        flex: none;
        width: 14px;
        height: 14px;
        margin-top: 2px;
        color: var(--pts-dim);
        transition: transform .2s ease;
    }
    .pts-faq details[open] summary svg { transform: rotate(180deg); }
    .pts-faq details p {
        margin: 0;
        padding: 0 15px 14px;
        font-size: 11.5px;
        line-height: 1.75;
        color: var(--pts-muted);
    }

    /* -------------------------------------------------------- CLOSING CTA */
    .pts-closing {
        background: var(--pts-ink);
        color: #fbfcf7;
        padding: 52px 0;
        position: relative;
        overflow: hidden;
    }
    .pts-closing::after {
        content: "RUN / 27";
        position: absolute;
        right: 4%;
        bottom: -10px;
        font-family: var(--pts-mono);
        font-size: clamp(40px, 8vw, 110px);
        font-weight: 500;
        letter-spacing: .06em;
        color: rgba(213, 255, 88, .07);
        pointer-events: none;
    }
    .pts-closing-inner {
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 30px;
        flex-wrap: wrap;
    }
    .pts-closing h2 {
        margin: 12px 0 0;
        font-family: var(--pts-display);
        font-size: clamp(26px, 3.4vw, 40px);
        font-weight: 700;
        line-height: .98;
        letter-spacing: -.045em;
        color: #fff;
    }
    .pts-closing h2 em { font-style: normal; color: var(--pts-hero-accent); }

    /* --------------------------------------------------------- ECOSYSTEM */
    .pts-links {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: 8px;
    }
    .pts-link-tile {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        padding: 12px 13px;
        border: 1px solid var(--pts-line);
        border-radius: 3px;
        background: var(--pts-surface);
        color: var(--pts-text);
        font-size: 11px;
        font-weight: 600;
        text-decoration: none;
        transition: border-color .15s ease, color .15s ease;
    }
    .pts-link-tile:hover { border-color: var(--pts-accent-text); color: var(--pts-accent-text); }
    .pts-link-tile span[aria-hidden] { color: var(--pts-dim); font-size: 10px; }

    /* ------------------------------------------------------------ MODALS */
    .pts-modal-backdrop {
        position: fixed;
        inset: 0;
        z-index: 150;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 16px;
        background: rgba(10, 17, 13, .78);
        backdrop-filter: blur(4px);
    }
    .pts-modal {
        width: min(460px, 100%);
        max-height: 88vh;
        overflow: auto;
        padding: 20px;
        border: 1px solid var(--pts-line-2);
        border-radius: 0.5rem;
        background: var(--pts-surface);
        color: var(--pts-text);
        box-shadow: 0 30px 90px rgba(0, 0, 0, .35);
    }
    .pts-modal h3 {
        margin: 0;
        font-family: var(--pts-display);
        font-size: 19px;
        font-weight: 700;
        letter-spacing: -.03em;
    }
    .pts-modal p { margin: 8px 0 0; font-size: 11.5px; line-height: 1.7; color: var(--pts-muted); }
    .pts-modal-actions { display: grid; gap: 7px; margin-top: 16px; }

    /* --------------------------------------------------------- RESPONSIVE */
    @media (max-width: 1180px) {
        .pts-hero-grid { grid-template-columns: minmax(0, 1fr) 356px; gap: 30px; }
        .pts-builder-layout,
        .pts-workspace { grid-template-columns: minmax(0, 1fr) 290px; }
        .pts-method-grid { grid-template-columns: 1fr 1fr; }
        .pts-method-item--featured { grid-column: 1 / -1; }
        .pts-target-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .pts-links { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    }
    @media (max-width: 1020px) {
        .pts-hero-grid { grid-template-columns: minmax(0, 1fr); }
        .pts-lab { max-width: 540px; width: 100%; }
        .pts-builder-layout,
        .pts-workspace { grid-template-columns: minmax(0, 1fr); }
        .pts-summary, .pts-side { position: static; }
        .pts-summary { order: 2; }
        .pts-week-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        .pts-faq-layout { grid-template-columns: minmax(0, 1fr); gap: 24px; }
        .pts-strip { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 760px) {
        .pts-wrap { width: calc(100% - 32px); }
        .pts-hero { padding: 34px 0 28px; }
        .pts-hero h1 { font-size: 34px; }
        .pts-lede { font-size: 12.5px; }
        .pts-hero-actions .pts-btn { width: 100%; }
        .pts-hero-link { margin: 4px 0 0; }
        .pts-hero-bottom { flex-direction: column; align-items: flex-start; gap: 14px; }
        .pts-hero-stats { flex-wrap: wrap; gap: 12px 0; }
        .pts-hero-stat { padding: 0 14px; }
        .pts-section { padding: 44px 0; }
        .pts-section-head { flex-direction: column; align-items: flex-start; gap: 12px; margin-bottom: 22px; }
        .pts-builder-card { padding: 16px; }
        .pts-stepper { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; }
        .pts-stepper li { display: block; }
        .pts-step-line { display: none; }
        .pts-chip-grid--3,
        .pts-chip-grid--5 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .pts-panel { padding: 13px; }
        .pts-week-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .pts-result-head { flex-direction: column; align-items: flex-start; gap: 14px; }
        .pts-stamp { display: none; }
        .pts-method-grid { grid-template-columns: minmax(0, 1fr); }
        .pts-target-grid { grid-template-columns: minmax(0, 1fr); }
        .pts-links { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .pts-closing-inner { flex-direction: column; align-items: flex-start; }
        .pts-closing .pts-btn { width: 100%; }
    }
    @media (max-width: 480px) {
        .pts-wrap { width: calc(100% - 24px); }
        .pts-hero h1 { font-size: 30px; }
        .pts-lab-body { padding: 13px; }
        .pts-timegrid { gap: 6px; }
        .pts-week-grid { grid-template-columns: minmax(0, 1fr); }
        .pts-session { min-height: 0; }
        .pts-strip { grid-template-columns: minmax(0, 1fr); }
        .pts-builder-head h3 { font-size: 19px; }
    }

    /* --------------------------------------------------- CHAT (AI COACH) */
    .coach-chat-prose {
        font-family: var(--pts-body);
        font-size: 1rem;
        line-height: 1.8;
        letter-spacing: -.004em;
    }
    .pts-chat-shell {
        position: fixed;
        inset: 0;
        z-index: 90;
        display: flex;
        flex-direction: column;
        background: var(--rl-bg);
        color: var(--rl-text);
    }
    .pts-chat-bar {
        flex: none;
        padding: 12px 16px;
        background: var(--rl-surface);
        border-bottom: 1px solid var(--rl-border);
    }
    .pts-chat-inner { width: min(880px, 100%); margin-inline: auto; }
    .pts-chat-row { display: flex; align-items: center; justify-content: space-between; gap: 12px; }
    .pts-chat-title {
        margin: 0;
        font-family: var(--pts-display);
        font-size: 16px;
        font-weight: 700;
        letter-spacing: -.03em;
        color: var(--rl-text);
    }
    .pts-chat-sub { margin: 3px 0 0; font-size: 11px; color: var(--rl-muted); }
    .pts-chat-pill {
        display: inline-flex;
        align-items: center;
        padding: 3px 7px;
        border-radius: 2px;
        border: 1px solid var(--rl-border-strong);
        font-family: var(--pts-mono);
        font-size: 9px;
        font-weight: 700;
        letter-spacing: .08em;
        text-transform: uppercase;
        color: var(--rl-accent);
    }
    .pts-chat-btn {
        padding: 6px 11px;
        border-radius: 3px;
        border: 1px solid var(--rl-border-strong);
        background: var(--rl-surface-2);
        color: var(--rl-text-secondary);
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        transition: color .15s ease, border-color .15s ease;
    }
    .pts-chat-btn:hover { color: var(--rl-text); border-color: var(--rl-accent); }
    .pts-chat-strip {
        flex: none;
        padding: 8px 16px;
        background: var(--rl-surface);
        border-bottom: 1px solid var(--rl-border);
        overflow-x: auto;
    }
    .pts-chat-strip-inner { width: min(880px, 100%); margin-inline: auto; display: flex; gap: 6px; }
    .pts-chat-chip {
        white-space: nowrap;
        padding: 4px 8px;
        border: 1px solid var(--rl-border);
        border-radius: 2px;
        font-family: var(--pts-mono);
        font-size: 9.5px;
        font-weight: 600;
        color: var(--rl-muted);
        background: var(--rl-surface-2);
    }
    .pts-chat-chip.is-set { border-color: var(--rl-accent); color: var(--rl-accent); }
    .pts-chat-thread { flex: 1; overflow-y: auto; padding: 24px 16px; }
    .pts-chat-thread-inner { width: min(760px, 100%); margin-inline: auto; display: grid; gap: 18px; }
    .pts-bubble-user {
        justify-self: end;
        max-width: 88%;
        padding: 12px 16px;
        border-radius: 4px;
        background: var(--rl-accent);
        color: var(--rl-accent-fg);
        font-size: 13.5px;
        font-weight: 600;
    }
    .pts-bubble-ai {
        justify-self: start;
        max-width: 94%;
        padding: 16px 18px;
        border-radius: 4px;
        border: 1px solid var(--rl-border);
        background: var(--rl-surface);
        color: var(--rl-text);
        font-size: 13.5px;
    }
    .pts-bubble-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 10px;
        padding-bottom: 9px;
        margin-bottom: 11px;
        border-bottom: 1px solid var(--rl-border);
    }
    .pts-bubble-head b {
        font-family: var(--pts-mono);
        font-size: 9.5px;
        font-weight: 700;
        letter-spacing: .1em;
        text-transform: uppercase;
        color: var(--rl-accent);
    }
    .pts-bubble-head span { font-size: 10px; color: var(--rl-muted); }
    .pts-composer {
        flex: none;
        padding: 12px 16px;
        background: var(--rl-surface);
        border-top: 1px solid var(--rl-border);
    }
    .pts-composer-inner { width: min(760px, 100%); margin-inline: auto; display: grid; gap: 9px; }
    .pts-composer input[type="text"] {
        width: 100%;
        min-height: 46px;
        padding: 0 13px;
        border: 1px solid var(--rl-border-strong);
        border-radius: 3px;
        background: var(--rl-surface-2);
        color: var(--rl-text);
        font-size: 13.5px;
        outline: 0;
    }
    .pts-composer input[type="text"]:focus { border-color: var(--rl-accent); }

    /* --------------------------------------------------- REDUCED MOTION */
    @media (prefers-reduced-motion: reduce) {
        .pts *,
        .pts *::before,
        .pts *::after {
            animation-duration: .01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: .01ms !important;
        }
        .pts-ticker-track { animation: none; }
        .pts-target-card:hover,
        .pts-btn--hero:hover { transform: none; }
    }
</style>
@endpush

@section('content')
<div id="generator-v2-app" class="rl27-page pts relative w-full">

    {{-- NOTIFICATION --}}
    <transition name="fade">
        <div v-if="notification" v-cloak class="fixed top-5 right-4 z-[100] w-[min(360px,calc(100%-32px))]" role="status" aria-live="polite">
            <div class="pts-card" style="padding:13px 15px;display:flex;align-items:flex-start;gap:10px;border-color:var(--pts-accent-text)">
                <div style="flex:1;font-size:12px;font-weight:600;line-height:1.6">@{{ notification.message }}</div>
                <button type="button" @click="notification = null" aria-label="Tutup notifikasi"
                        style="border:0;background:none;color:var(--pts-dim);cursor:pointer;font-size:14px;line-height:1">✕</button>
            </div>
        </div>
    </transition>

    {{-- ACTIVE PROGRAM CONFLICT --}}
    <transition name="fade">
        <div v-if="conflictModal.show" v-cloak class="pts-modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="ptsConflictTitle">
            <div class="pts-modal">
                <span class="pts-eyebrow">Kalender latihan</span>
                <h3 id="ptsConflictTitle" style="margin-top:8px">Program aktif terdeteksi.</h3>
                <p>Kalender Anda sudah memiliki program latihan yang sedang berjalan.</p>

                <div class="pts-panel" style="margin-top:14px">
                    <span class="pts-mono" style="color:var(--pts-dim)">Program aktif saat ini</span>
                    <div style="margin-top:5px;font-size:13px;font-weight:700">@{{ conflictModal.activeTitle }}</div>
                    <div v-if="conflictModal.activeStartDate" style="margin-top:4px;font-size:11px;color:var(--pts-dim)">
                        Periode: @{{ conflictModal.activeStartDate }} – @{{ conflictModal.activeEndDate }}
                    </div>
                </div>

                <p>Pilih apakah program lama diganti, atau program baru ditambahkan ke kalender.</p>

                <div class="pts-modal-actions">
                    <button type="button" class="pts-btn pts-btn--accent" :disabled="saving" @click="confirmConflictAction('replace')">
                        Ganti program aktif
                    </button>
                    <button type="button" class="pts-btn pts-btn--outline" :disabled="saving" @click="confirmConflictAction('add')">
                        Tambahkan ke kalender
                    </button>
                    <button type="button" class="pts-btn" :disabled="saving" @click="conflictModal.show = false"
                            style="border-color:transparent;color:var(--pts-dim)">
                        Batal
                    </button>
                </div>
            </div>
        </div>
    </transition>

    {{-- ============================================================ HERO --}}
    <section class="pts-hero rl-keep-dark" id="top" aria-labelledby="ptsHeroTitle">
        <div class="pts-hero-photo" aria-hidden="true">
            <img src="{{ asset('images/hero/vdot-runner-training.jpg') }}"
                 alt=""
                 fetchpriority="high"
                 decoding="async">
        </div>
        <div class="pts-wrap">
            <nav class="pts-crumb" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Beranda</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('tools.index') }}">Running Tools</a>
                <span aria-hidden="true">/</span>
                <strong aria-current="page">Buat Program Lari</strong>
            </nav>

            <div class="pts-hero-grid">
                <div class="pts-hero-copy">
                    <span class="pts-eyebrow pts-eyebrow--light">Training Studio / 001</span>

                    <h1 id="ptsHeroTitle">
                        Buat Program Lari<br>
                        <em>terstruktur &amp; terukur.</em>
                    </h1>

                    <p class="pts-lede">
                        Susun jadwal latihan 5K, 10K, Half Marathon, dan Marathon dari catatan waktu terbaik Anda.
                        Setiap sesi dihitung dengan formula VDOT Jack Daniels, lengkap dengan lima zona pace dan
                        kalender harian yang bisa disimpan ke akun.
                    </p>

                    <div class="pts-hero-actions">
                        <a href="#builder" class="pts-btn pts-btn--hero" @click="openWizard">
                            Susun program saya <span aria-hidden="true">↓</span>
                        </a>
                        <button type="button" class="pts-btn pts-btn--hero-outline" @click="openAiCoachModal">
                            Konsultasi Coach AI
                        </button>
                        <a href="#dasar-vdot" class="pts-hero-link">Dasar ilmiah VDOT</a>
                    </div>

                    <div class="pts-hero-proof">
                        <b>✳</b>
                        <span>100% gratis</span>
                        <i aria-hidden="true"></i>
                        <span>Berbasis VDOT</span>
                        <i aria-hidden="true"></i>
                        <span>Kalender harian</span>
                    </div>
                </div>

                {{-- VDOT PACE LAB --}}
                <aside class="pts-lab" aria-labelledby="ptsLabTitle">
                    <div class="pts-lab-head">
                        <div>
                            <span>Performance lab / VDOT</span>
                            <h2 id="ptsLabTitle">Kalkulator pace &amp; target</h2>
                        </div>
                        <span class="pts-lab-tag">RL / 27</span>
                    </div>

                    <div class="pts-lab-body">
                        <div class="pts-lab-field">
                            <label for="ptsHeroDist">Jarak parameter / PB terakhir</label>
                            <select id="ptsHeroDist" v-model="heroVdotDistance" class="pts-dark-input">
                                <option value="5k">5K (5 kilometer)</option>
                                <option value="10k">10K (10 kilometer)</option>
                                <option value="21k">Half Marathon (21,1K)</option>
                                <option value="42k">Full Marathon (42,2K)</option>
                            </select>
                        </div>

                        <div class="pts-lab-field">
                            <span class="pts-lab-label">Catatan waktu PB</span>
                            <div class="pts-timegrid">
                                <div>
                                    <input v-model.number="heroVdotH" type="number" min="0" max="99" class="pts-dark-input"
                                           inputmode="numeric" aria-label="Jam pada waktu PB">
                                    <small>Jam</small>
                                </div>
                                <div>
                                    <input v-model.number="heroVdotM" type="number" min="0" max="59" class="pts-dark-input"
                                           inputmode="numeric" aria-label="Menit pada waktu PB">
                                    <small>Menit</small>
                                </div>
                                <div>
                                    <input v-model.number="heroVdotS" type="number" min="0" max="59" class="pts-dark-input"
                                           inputmode="numeric" aria-label="Detik pada waktu PB">
                                    <small>Detik</small>
                                </div>
                            </div>
                        </div>

                        <div class="pts-lab-divider" aria-hidden="true"></div>

                        <div class="pts-lab-field">
                            <div class="pts-lab-row">
                                <span>Target lomba <em>(opsional)</em></span>
                                <span style="display:inline-flex;gap:10px;align-items:center">
                                    <button type="button" class="pts-link-lime" @click="heroAutoSetTarget(true)">Auto realistis</button>
                                    <button v-if="(heroTargetH || heroTargetM || heroTargetS)" type="button"
                                            class="pts-link-muted" @click="heroClearTarget">Kosongkan</button>
                                </span>
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-top:8px">
                                <div>
                                    <label for="ptsHeroTargetDist" class="pts-mono" style="display:block;margin-bottom:4px;color:#8b978e;font-size:8.5px">Jarak</label>
                                    <select id="ptsHeroTargetDist" v-model="heroTargetDistance" @change="heroTargetDistTouched = true" class="pts-dark-input">
                                        <option value="5k">5K</option>
                                        <option value="10k">10K</option>
                                        <option value="21k">21,1K</option>
                                        <option value="42k">42,2K</option>
                                    </select>
                                </div>
                                <div>
                                    <label for="ptsHeroWeeks" class="pts-mono" style="display:block;margin-bottom:4px;color:#8b978e;font-size:8.5px">Persiapan</label>
                                    <select id="ptsHeroWeeks" v-model.number="heroTargetWeeks" class="pts-dark-input">
                                        <option v-if="heroTargetDistance === '5k'" :value="6">6 minggu (5K terlatih)</option>
                                        <option :value="8">8 minggu</option>
                                        <option :value="10">10 minggu</option>
                                        <option :value="12">12 minggu</option>
                                        <option :value="16">16 minggu</option>
                                        <option :value="20">20 minggu</option>
                                    </select>
                                </div>
                            </div>

                            <div class="pts-timegrid" style="margin-top:8px">
                                <div>
                                    <input v-model.number="heroTargetH" type="number" min="0" max="99" placeholder="0"
                                           class="pts-dark-input" inputmode="numeric" aria-label="Jam target lomba">
                                    <small>Jam</small>
                                </div>
                                <div>
                                    <input v-model.number="heroTargetM" type="number" min="0" max="59" placeholder="00"
                                           class="pts-dark-input" inputmode="numeric" aria-label="Menit target lomba">
                                    <small>Menit</small>
                                </div>
                                <div>
                                    <input v-model.number="heroTargetS" type="number" min="0" max="59" placeholder="00"
                                           class="pts-dark-input" inputmode="numeric" aria-label="Detik target lomba">
                                    <small>Detik</small>
                                </div>
                            </div>
                        </div>

                        <button type="button" class="pts-btn pts-btn--hero pts-btn--block" @click="heroCalculateVdot">
                            Hitung VDOT &amp; target pace
                        </button>
                    </div>

                    <transition name="fade">
                        <div v-if="heroVdotCalculated" class="pts-lab-result" aria-live="polite">
                            <div v-if="heroTargetStatus.hasTarget" class="pts-status"
                                 :class="{
                                     'is-rejected': heroTargetStatus.status === 'rejected',
                                     'is-caution': heroTargetStatus.status === 'caution',
                                     'is-realistic': heroTargetStatus.status === 'realistic'
                                 }">
                                <div class="pts-status-top">
                                    <strong>
                                        <template v-if="heroTargetStatus.status === 'rejected'">Target tidak realistis</template>
                                        <template v-else-if="heroTargetStatus.status === 'caution'">Target ambisius</template>
                                        <template v-else>Target realistis</template>
                                    </strong>
                                    <span class="pts-status-badge">
                                        VDOT @{{ heroTargetStatus.currentVdot.toFixed(1) }} → @{{ heroTargetStatus.targetVdot.toFixed(1) }}
                                    </span>
                                </div>
                                <p style="margin:0">@{{ heroTargetStatus.reason }}</p>
                                <div v-if="heroTargetStatus.status === 'rejected' || heroTargetStatus.status === 'caution'" class="pts-status-foot">
                                    <span>Rekomendasi @{{ heroTargetWeeks }} minggu: <strong style="color:#fff">@{{ heroTargetStatus.safeTimeFormatted }}</strong></span>
                                    <button type="button" class="pts-link-lime" @click="heroApplyRealisticTarget">Pakai waktu ini</button>
                                </div>
                            </div>

                            <div class="pts-vdot-strip">
                                <div>
                                    <span>@{{ heroTargetStatus.hasTarget && heroTargetStatus.status !== 'rejected' ? 'VDOT target latihan' : 'Estimasi VDOT' }}</span>
                                    <b>@{{ (heroVdotCompute.vdot || 0).toFixed(1) }}</b>
                                </div>
                                <div>
                                    <span>Level kebugaran</span>
                                    <em>@{{ heroVdotLevel }}</em>
                                </div>
                            </div>

                            <div class="pts-tabs" role="group" aria-label="Tampilan hasil kalkulasi">
                                <button type="button" class="pts-tab" :class="{ 'is-active': heroVdotTab === 'paces' }"
                                        :aria-pressed="heroVdotTab === 'paces'" @click="heroVdotTab = 'paces'">Pace latihan</button>
                                <button type="button" class="pts-tab" :class="{ 'is-active': heroVdotTab === 'races' }"
                                        :aria-pressed="heroVdotTab === 'races'" @click="heroVdotTab = 'races'">Prediksi race</button>
                            </div>

                            <div v-show="heroVdotTab === 'paces'" class="pts-pace-list">
                                <div class="pts-pace-row"><span>Easy / recovery (Z2)</span><b>@{{ heroFormatPaceRange(heroVdotCompute.easy_high, heroVdotCompute.easy_low) }}</b></div>
                                <div class="pts-pace-row"><span>Marathon pace</span><b>@{{ heroFormatPace(heroVdotCompute.marathon) }}</b></div>
                                <div class="pts-pace-row"><span>Threshold / tempo</span><b>@{{ heroFormatPace(heroVdotCompute.threshold) }}</b></div>
                                <div class="pts-pace-row"><span>Interval (VO2max)</span><b>@{{ heroFormatPace(heroVdotCompute.interval) }} <small>(@{{ heroVdotCompute.interval_400 }}s/400m)</small></b></div>
                                <div class="pts-pace-row"><span>Repetition (speed)</span><b>@{{ heroFormatPace(heroVdotCompute.repetition) }} <small>(@{{ heroVdotCompute.repetition_400 }}s/400m)</small></b></div>
                            </div>

                            <div v-show="heroVdotTab === 'races'" class="pts-pace-list">
                                <div class="pts-pace-row"><span>5K race target</span><b>@{{ heroFormatDur(heroVdotCompute.r_5k) }}</b></div>
                                <div class="pts-pace-row"><span>10K race target</span><b>@{{ heroFormatDur(heroVdotCompute.r_10k) }}</b></div>
                                <div class="pts-pace-row"><span>Half marathon</span><b>@{{ heroFormatDur(heroVdotCompute.r_21k) }}</b></div>
                                <div class="pts-pace-row"><span>Marathon</span><b>@{{ heroFormatDur(heroVdotCompute.r_42k) }}</b></div>
                            </div>

                            <div style="display:grid;gap:7px">
                                <button type="button" class="pts-btn pts-btn--hero" @click="heroApplyToAiCoach">
                                    Lanjut konsultasi Coach AI
                                </button>
                                <button v-if="heroTargetStatus.hasTarget && heroTargetStatus.status === 'rejected'" type="button"
                                        class="pts-btn pts-btn--hero-outline" @click="heroApplyRealisticAndWizard">
                                    Isi form manual (@{{ heroTargetStatus.safeTimeFormatted }})
                                </button>
                                <button v-else type="button" class="pts-btn pts-btn--hero-outline" @click="heroApplyToWizard">
                                    Isi form manual dengan data ini
                                </button>
                            </div>
                        </div>
                    </transition>
                </aside>
            </div>

            <div class="pts-hero-bottom">
                <span>Program yang baik dimulai dari satu langkah yang realistis</span>
                <div class="pts-hero-stats">
                    <div class="pts-hero-stat">
                        <strong>05</strong>
                        <span>Zona pace VDOT</span>
                    </div>
                    <div class="pts-hero-stat">
                        <strong>04</strong>
                        <span>Tahap input</span>
                    </div>
                    <div class="pts-hero-stat">
                        <strong>100%</strong>
                        <span>Gratis digunakan</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @include('tools.partials.tool-quickbar', ['active' => 'program'])

    <div class="pts-ticker" aria-label="Prinsip latihan RuangLari">
        <div class="pts-ticker-track">
            <span class="pts-ticker-item">
                Train with intention <i aria-hidden="true">✳</i> Respect your recovery <i aria-hidden="true">✳</i>
                Make consistency count <i aria-hidden="true">✳</i> Find your rhythm <i aria-hidden="true">✳</i>
            </span>
            <span class="pts-ticker-item" aria-hidden="true">
                Train with intention <i>✳</i> Respect your recovery <i>✳</i>
                Make consistency count <i>✳</i> Find your rhythm <i>✳</i>
            </span>
        </div>
    </div>

    {{-- ========================================================= BUILDER --}}
    <section v-if="step === 1" id="tool-container" class="pts-section" aria-labelledby="ptsBuilderTitle">
        <div class="pts-wrap">
            <div class="pts-section-head">
                <div>
                    <span class="pts-eyebrow">Your training starts here</span>
                    <h2 id="ptsBuilderTitle">Bangun program<br>yang <em>pas untukmu.</em></h2>
                </div>
                <p>Ceritakan kebiasaan lari, tujuan, dan waktu yang kamu punya. Coach RuangLari akan menyusun jadwal dan menjelaskan pilihannya.</p>
            </div>

            <div class="pts-builder-layout">
                <section class="pts-card pts-builder-card" id="wizard-container" aria-label="Susun program lari">
                    <div class="pts-builder-head">
                        <div>
                            <span class="pts-mono" style="color:var(--pts-dim)">Program builder / interactive</span>
                            <h3>Mari tentukan arah latihan.</h3>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                            <span class="pts-demo-pill"><i aria-hidden="true"></i> Preview</span>
                            <button type="button" class="pts-btn pts-btn--outline pts-btn--sm" @click="resetFormDraft">Reset draf</button>
                        </div>
                    </div>

                    <ol class="pts-stepper" aria-label="Tahapan pembuatan program">
                        <li v-for="s in [
                                { step: 1, title: 'Kemampuanmu', sub: 'Kondisi awal' },
                                { step: 2, title: 'Tujuanmu', sub: 'Jarak & tanggal' },
                                { step: 3, title: 'Jadwalmu', sub: 'Waktu tersedia' },
                                { step: 4, title: 'Rekomendasi', sub: 'Dari coach' }
                            ]"
                            :key="s.step"
                            :class="{ 'is-active': wizardStep === s.step, 'is-done': wizardStep > s.step }">
                            <button type="button" class="pts-step-btn" @click="goToWizardStep(s.step)" :disabled="loading"
                                    :aria-current="wizardStep === s.step ? 'step' : false">
                                <span>0@{{ s.step }}</span>
                                <b>@{{ s.title }}</b>
                                <small>@{{ s.sub }}</small>
                            </button>
                            <i v-if="s.step < 4" class="pts-step-line" aria-hidden="true"></i>
                        </li>
                    </ol>

                    {{-- STEP 1 — BASELINE --}}
                    <div v-show="wizardStep === 1" class="pts-panel">
                        <div class="pts-block-head">
                            <div>
                                <span class="pts-kicker">01 / Kemampuanmu</span>
                                <h4>Dari mana titik awalmu?</h4>
                                <p>Program yang baik menghormati kebugaran yang sudah kamu miliki, bukan angka yang ingin dicapai.</p>
                            </div>
                            <div v-if="current_vdot && current_vdot > 0" style="text-align:right">
                                <span class="pts-mono" style="display:block;color:var(--pts-dim);font-size:8.5px">
                                    @{{ isComebackMode ? 'VDOT Efektif (Comeback)' : 'Estimasi VDOT' }}
                                </span>
                                <strong style="display:inline-block;margin-top:4px;padding:3px 9px;border-radius:2px;background:var(--pts-accent);color:var(--pts-accent-fg);font-family:var(--pts-mono);font-size:15px;font-weight:700">
                                    @{{ current_vdot.toFixed(1) }}
                                </strong>
                                <small v-if="isComebackMode && raw_vdot && raw_vdot > current_vdot" style="display:block;margin-top:3px;font-family:var(--pts-mono);font-size:9px;color:var(--pts-dim)">
                                    PB lama @{{ raw_vdot.toFixed(1) }} · @{{ Math.round(comebackVdotFactor * 100) }}%
                                </small>
                            </div>
                            <div v-else style="text-align:right">
                                <span class="pts-mono" style="display:block;color:var(--pts-dim);font-size:8.5px">Estimasi VDOT</span>
                                <em style="display:block;margin-top:5px;font-size:10.5px;font-style:normal;color:var(--pts-dim)">Pilih jarak di bawah</em>
                            </div>
                        </div>

                        <div class="pts-block">
                            <span class="pts-field-label">Jarak lomba atau tes <em>personal best</em></span>
                            <div class="pts-chip-grid pts-chip-grid--3" role="group" aria-label="Pilih jarak parameter test">
                                <button v-for="opt in [
                                        { v: '5k', t: '5K', s: '5 kilometer' },
                                        { v: '10k', t: '10K', s: '10 kilometer' },
                                        { v: '21k', t: '21,1K', s: 'Half marathon' },
                                        { v: '42k', t: '42,2K', s: 'Marathon' },
                                        { v: 'cooper12', t: 'Cooper', s: 'Tes 12 menit' },
                                        { v: 'balke15', t: 'Balke', s: 'Tes 15 menit' }
                                    ]"
                                        :key="opt.v"
                                        type="button"
                                        class="pts-chip"
                                        :class="{ 'is-active': form.pb_distance === opt.v }"
                                        :aria-pressed="form.pb_distance === opt.v"
                                        @click="form.pb_distance = opt.v; onPbDistanceChange()">
                                    <b>@{{ opt.t }}</b>
                                    <small>@{{ opt.s }}</small>
                                </button>
                            </div>
                            <p class="pts-help">Pilih jarak yang baru saja kamu selesaikan dengan upaya maksimal dalam 3–6 bulan terakhir.</p>
                        </div>

                        <div class="pts-block" v-if="form.pb_distance !== 'cooper12' && form.pb_distance !== 'balke15'">
                            <span class="pts-field-label">Waktu tempuh <em>jam : menit : detik</em></span>
                            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:9px">
                                <div>
                                    <input v-model.number="pb_hours" type="number" min="0" max="99" class="pts-input"
                                           style="text-align:center;font-family:var(--pts-mono);font-size:16px;font-weight:700"
                                           placeholder="00" inputmode="numeric" aria-label="Jam waktu PB">
                                    <small class="pts-mono" style="display:block;margin-top:4px;text-align:center;color:var(--pts-dim);font-size:8.5px">Jam</small>
                                </div>
                                <div>
                                    <input v-model.number="pb_minutes" type="number" min="0" max="59" class="pts-input"
                                           style="text-align:center;font-family:var(--pts-mono);font-size:16px;font-weight:700"
                                           placeholder="27" inputmode="numeric" aria-label="Menit waktu PB">
                                    <small class="pts-mono" style="display:block;margin-top:4px;text-align:center;color:var(--pts-dim);font-size:8.5px">Menit</small>
                                </div>
                                <div>
                                    <input v-model.number="pb_seconds" type="number" min="0" max="59" class="pts-input"
                                           style="text-align:center;font-family:var(--pts-mono);font-size:16px;font-weight:700"
                                           placeholder="30" inputmode="numeric" aria-label="Detik waktu PB">
                                    <small class="pts-mono" style="display:block;margin-top:4px;text-align:center;color:var(--pts-dim);font-size:8.5px">Detik</small>
                                </div>
                            </div>
                            <p class="pts-help">Memilih jarak di atas akan mengisi contoh waktu; ganti dengan catatan waktumu sendiri.</p>
                        </div>

                        <div class="pts-block" v-else>
                            <span class="pts-field-label">Jarak tempuh hasil tes <em>meter</em></span>
                            <input v-model.number="pb_distance_meters" type="number" min="100" max="9999" class="pts-input"
                                   placeholder="Contoh: 2400" inputmode="numeric" aria-label="Jarak tempuh hasil tes dalam meter">
                            <p class="pts-help">Standar tes 12 menit: 2.000–2.800 m untuk rekreasional, di atas 3.000 m untuk terlatih.</p>
                        </div>

                        <div class="pts-block">
                            <span class="pts-field-label">Status latihan &amp; usia catatan waktu ini</span>
                            <div class="pts-chip-grid" style="grid-template-columns:repeat(2,1fr)" role="group" aria-label="Pilih status latihan saat ini">
                                <button v-for="st in [
                                        { v: 'active', t: 'Aktif konsisten', s: 'PB < 8 pekan terakhir · 100% VDOT' },
                                        { v: 'layoff_1_3m', t: 'Jeda 1–3 bulan', s: 'Detraining ringan · ~92% VDOT' },
                                        { v: 'layoff_3_6m', t: 'Vakum 3–6 bulan', s: 'Mode Comeback · ~85% VDOT' },
                                        { v: 'layoff_6m_plus', t: 'Vakum > 6 bulan', s: 'Mulai bertahap · ~78% VDOT' }
                                    ]"
                                        :key="st.v"
                                        type="button"
                                        class="pts-chip"
                                        :class="{ 'is-active': form.training_status === st.v }"
                                        :aria-pressed="form.training_status === st.v"
                                        @click="setTrainingStatus(st.v)">
                                    <b style="font-size:12.5px">@{{ st.t }}</b>
                                    <small>@{{ st.s }}</small>
                                </button>
                            </div>
                            <p class="pts-help">Pernah kencang tapi sempat vakum? Tetap masukkan PB terbaikmu di atas lalu pilih durasi vakum — sistem otomatis menyesuaikan VDOT dan menyiapkan fase Rebuild agar tendon aman.</p>
                        </div>

                        <div v-if="stravaScreening.suggest_comeback && form.training_status === 'active'" class="pts-inline-note" style="margin-top:10px;align-items:center;justify-content:space-between;flex-wrap:wrap">
                            <div style="flex:1;min-width:220px">
                                <b>Deteksi Strava:</b> Aktivitas lari 30 hari terakhir sangat sedikit (@{{ stravaScreening.runs_count || 0 }} sesi). Baru kembali setelah vakum?
                            </div>
                            <button type="button" class="pts-btn pts-btn--outline pts-btn--sm" @click="setTrainingStatus('layoff_3_6m')">
                                Aktifkan Mode Comeback
                            </button>
                        </div>

                        <div v-if="isComebackMode" class="pts-block" style="margin-top:12px">
                            <span class="pts-field-label">Alasan jeda / vakum</span>
                            <div class="pts-chip-grid" style="grid-template-columns:repeat(2,1fr)" role="group" aria-label="Pilih alasan vakum">
                                <button type="button" class="pts-chip"
                                        :class="{ 'is-active': form.layoff_reason === 'lifestyle' }"
                                        :aria-pressed="form.layoff_reason === 'lifestyle'"
                                        @click="form.layoff_reason = 'lifestyle'">
                                    <b style="font-size:12px">Kesibukan / off-season</b>
                                    <small>Jaringan sehat, muscle memory cepat pulih</small>
                                </button>
                                <button type="button" class="pts-chip"
                                        :class="{ 'is-active': form.layoff_reason === 'injury_illness' }"
                                        :aria-pressed="form.layoff_reason === 'injury_illness'"
                                        @click="form.layoff_reason = 'injury_illness'">
                                    <b style="font-size:12px">Pemulihan cedera / sakit</b>
                                    <small>Kenaikan beban ketat + proteksi tendon</small>
                                </button>
                            </div>
                        </div>

                        <div class="pts-inline-note" style="margin-top:16px">
                            <span class="pts-dot" aria-hidden="true">i</span>
                            <p v-if="isComebackMode" style="margin:0">
                                <b>Mode Comeback aktif (Jack Daniels Return from Layoff).</b>
                                VDOT efektif disesuaikan ke <b>@{{ Math.round(comebackVdotFactor * 100) }}%</b> dari PB lama agar paru-paru dan tendon pulih selaras. Program akan membuka fase <b>Rebuild</b> + <b>Strides</b> lalu ditutup <b>Tes Kalibrasi</b> sebelum masuk latihan cepat.
                            </p>
                            <p v-else style="margin:0">
                                <b>Prinsip fisiologi.</b> Waktu tolok ukur dipetakan ke kapasitas VO2 Max fungsional (VDOT).
                                Seluruh target pace harian berpatokan pada nilai ini untuk mencegah overtraining.
                            </p>
                        </div>
                        <fieldset class="pts-block plan-screen">
                            <legend class="pts-field-label">Kebiasaan latihan</legend>
                            <label>Apakah hasil tes atau lomba masih mewakili kemampuanmu?
                                <select class="pts-select" v-model="screening.benchmark">
                                    <option value="" disabled>Pilih kondisi</option>
                                    <option value="recent">Ya, dalam 8 minggu terakhir dan latihan konsisten</option>
                                    <option value="old">Sudah lama, sempat jeda, atau belum yakin</option>
                                </select>
                            </label>
                            <p v-if="screening.benchmark === 'old'" class="pts-help">Program memakai tes bicara dan tingkat usaha sampai ada tolok ukur baru.</p>
                            <label>Seberapa sering kamu latihan tempo atau interval dalam empat pekan terakhir?
                                <select class="pts-select" v-model="screening.quality_experience">
                                    <option value="" disabled>Pilih frekuensi</option>
                                    <option value="none">Belum rutin atau baru mulai</option>
                                    <option value="regular">Satu sesi per pekan dan pulih dengan baik</option>
                                    <option value="twice">Dua sesi per pekan dan pulih dengan baik</option>
                                </select>
                            </label>
                            <label>Usia (tahun)
                                <input type="number" class="pts-input" min="12" max="99" inputmode="numeric" v-model.number="form.age">
                            </label>
                        </fieldset>
                        <fieldset class="pts-block plan-screen">
                            <legend class="pts-field-label">Kesiapan saat ini</legend>
                            <label>Bagaimana pemulihanmu selama tujuh hari terakhir?
                                <select class="pts-select" v-model="screening.recovery">
                                    <option value="" disabled>Pilih kondisi</option>
                                    <option value="normal">Tidur, energi dan pemulihan seperti biasa</option>
                                    <option value="tired">Kurang tidur, stres meningkat atau kaki masih lelah</option>
                                </select>
                            </label>
                            <p class="pts-help" id="check-signs">Periksa apakah ada nyeri dada saat beraktivitas, pingsan, sesak yang tidak biasa, nyeri yang mengubah langkah, sakit akut, atau pembatasan olahraga dari tenaga kesehatan. Jika ada kondisi jantung, metabolik atau ginjal, pastikan kamu sudah mendapat arahan untuk intensitas yang direncanakan.</p>
                            <label>Apakah ada keluhan atau batasan di atas?
                                <select v-model="screening.readiness" class="pts-select" aria-describedby="check-signs">
                                    <option value="" disabled>Pilih jawaban</option>
                                    <option value="ready">Tidak ada keluhan atau batasan yang belum ditangani</option>
                                    <option value="pause">Ada keluhan, batasan atau saya belum yakin</option>
                                </select>
                            </label>
                            <p role="alert" v-if="screening.readiness === 'pause'">Tunda latihan dan konsultasikan dengan tenaga kesehatan. Jika sedang nyeri dada, sesak berat atau hampir pingsan, segera cari bantuan darurat.</p>
                            <p class="pts-help">Pemeriksaan singkat ini tidak menggantikan penilaian medis.
                                <a class="underline" href="https://www.exerciseismedicine.org/assets/page_documents/ACSM%20Preparticipation%20Screening%20Guidelines.pdf" target="_blank" rel="noopener">Panduan ACSM (PDF)</a>.</p>
                        </fieldset>

                        <div class="pts-block">
                            <span class="pts-field-label">Riwayat cedera yang sudah pulih</span>
                            <select v-model="form.injury_history" class="pts-select" aria-label="Riwayat cedera yang sudah pulih">
                                <option value="none">Tidak ada</option>
                                <option value="knee">Lutut (runner's knee / patella)</option>
                                <option value="hamstring">Hamstring / paha belakang</option>
                                <option value="ankle">Pergelangan kaki (ankle / tendon)</option>
                                <option value="shin">Shin splints / tulang kering</option>
                                <option value="back">Punggung bawah (lower back)</option>
                            </select>
                        </div>

                        <div class="pts-actions">
                            <span class="pts-hint">Langkah 1 dari 4</span>
                            <button type="button" class="pts-btn pts-btn--accent" @click="nextWizardStep">
                                Lanjut ke target lomba <span aria-hidden="true">→</span>
                            </button>
                        </div>
                    </div>

                    {{-- STEP 2 — TARGET --}}
                    <div v-show="wizardStep === 2" class="pts-panel">
                        <div class="pts-block-head">
                            <div>
                                <span class="pts-kicker">02 / Tujuanmu</span>
                                <h4>Target lomba &amp; kalender.</h4>
                                <p>Jarak sasaran, rentang persiapan, dan estimasi waktu finish yang ingin kamu kejar.</p>
                            </div>

                        </div>

                        <div class="pts-block">
                            <span class="pts-field-label">Jarak target lomba</span>
                            <div class="pts-chip-grid pts-chip-grid--3" role="group" aria-label="Pilih jarak target lomba">
                                <button v-for="opt in [
                                        { v: '5k', t: '5K', s: '5 kilometer' },
                                        { v: '10k', t: '10K', s: '10 kilometer' },
                                        { v: '21k', t: '21,1K', s: 'Half marathon' },
                                        { v: '42k', t: '42,2K', s: 'Marathon' },
                                        { v: 'cooper12', t: 'Cooper', s: 'Tes 12 menit' }
                                    ]"
                                        :key="opt.v"
                                        type="button"
                                        class="pts-chip"
                                        :class="{ 'is-active': form.target_distance === opt.v }"
                                        :aria-pressed="form.target_distance === opt.v"
                                        @click="form.target_distance = opt.v; onTargetDistanceChange()">
                                    <b>@{{ opt.t }}</b>
                                    <small>@{{ opt.s }}</small>
                                </button>
                            </div>
                        </div>

                        <div class="pts-block" style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
                            <div>
                                <span class="pts-field-label">Tanggal mulai latihan</span>
                                <input v-model="form.start_date" type="date" class="pts-input" aria-label="Tanggal mulai latihan" @click="openDatePicker($event)">
                                <p class="pts-help">Pilih hari mulai. Rentang 8-24 pekan. Blok 5K untuk pelari terlatih dapat dimulai dari 6 pekan.</p>
                            </div>
                            <div>
                                <div class="pts-field-label">
                                    <span>Tanggal race</span>
                                    <button v-if="recommendedTargetDate && form.target_date !== recommendedTargetDate"
                                            type="button" class="pts-link-lime" style="font-size:10px"
                                            @click="userEditedTargetDate = false; applyRecommendedTargetDate();">
                                        Pakai @{{ recommendedWeeks }} pekan
                                    </button>
                                </div>
                                <input v-model="form.target_date" type="date" class="pts-input" aria-label="Tanggal race atau target selesai"
                                       @input="userEditedTargetDate = true" @click="openDatePicker($event)">
                                <p class="pts-help">Pilih tanggal lomba agar tanggalnya tetap saat coach menyesuaikan durasi.</p>
                            </div>
                        </div>

                        <div class="pts-block">
                            <div class="pts-field-label">
                                <span>@{{ form.target_distance === 'cooper12' ? 'Target waktu untuk 2,4 km (acuan Cooper)' : 'Target waktu finish' }}</span>
                                <button v-if="current_vdot > 0" type="button" class="pts-link-lime" style="font-size:10px"
                                        @click="recalculateRecommendedGoalTime">
                                    Hitung ulang rekomendasi
                                </button>
                            </div>
                            <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:9px">
                                <div>
                                    <input v-model.number="goal_hours" type="number" min="0" max="99" class="pts-input"
                                           style="text-align:center;font-family:var(--pts-mono);font-size:16px;font-weight:700"
                                           placeholder="00" inputmode="numeric" aria-label="Jam target finish">
                                    <small class="pts-mono" style="display:block;margin-top:4px;text-align:center;color:var(--pts-dim);font-size:8.5px">Jam</small>
                                </div>
                                <div>
                                    <input v-model.number="goal_minutes" type="number" min="0" max="59" class="pts-input"
                                           style="text-align:center;font-family:var(--pts-mono);font-size:16px;font-weight:700"
                                           placeholder="00" inputmode="numeric" aria-label="Menit target finish">
                                    <small class="pts-mono" style="display:block;margin-top:4px;text-align:center;color:var(--pts-dim);font-size:8.5px">Menit</small>
                                </div>
                                <div>
                                    <input v-model.number="goal_seconds" type="number" min="0" max="59" class="pts-input"
                                           style="text-align:center;font-family:var(--pts-mono);font-size:16px;font-weight:700"
                                           placeholder="00" inputmode="numeric" aria-label="Detik target finish">
                                    <small class="pts-mono" style="display:block;margin-top:4px;text-align:center;color:var(--pts-dim);font-size:8.5px">Detik</small>
                                </div>
                            </div>
                        </div>

                        <p class="pts-help">RuangLari akan menilai target ini setelah tahu seberapa sering kamu berlari dan kapan kamu punya waktu.</p>

                        <div class="pts-actions">
                            <button type="button" class="pts-btn pts-btn--outline" @click="prevWizardStep">
                                <span aria-hidden="true">←</span> Kembali
                            </button>
                            <button type="button" class="pts-btn pts-btn--accent" @click="nextWizardStep">
                                Atur jadwalku <span aria-hidden="true">→</span>
                            </button>
                        </div>
                    </div>

                    <div v-show="wizardStep === 3" class="pts-panel">
                        <div class="pts-block-head">
                            <div>
                                <span class="pts-kicker">03 / Jadwalmu</span>
                                <h4>Kapan kamu bisa latihan?</h4>
                                <p>Pilih waktu yang benar-benar tersedia. Coach RuangLari akan mengatur hari lari, jarak, dan pemulihan.</p>
                            </div>
                        </div>

                        <div v-if="stravaScreening.has_data" class="coach-history">
                            <div class="coach-row">
                                <strong>@{{ historyEdited ? 'Riwayat dikoreksi' : 'Riwayat dari Strava' }}</strong>
                                <button type="button" class="pts-link-lime" @click="editHistory = !editHistory" :aria-expanded="editHistory">
                                    @{{ editHistory ? 'Tutup' : 'Koreksi data' }}
                                </button>
                            </div>
                            <dl class="coach-metrics">
                                <div><dt>Rata-rata</dt><dd>@{{ meanKm }} km</dd></div>
                                <div><dt>Hari lari/pekan</dt><dd>@{{ screening.usual_days }}</dd></div>
                                <div><dt>Terpanjang</dt><dd>@{{ screening.longest }} km</dd></div>
                            </dl>
                            <p class="pts-help">4 pekan terakhir &middot; Lari terpanjang dalam 30 hari</p>
                        </div>
                        <div v-else-if="stravaScreening.connected" class="pts-inline-note" style="margin-bottom:14px">
                            <span class="pts-dot" aria-hidden="true">S</span>
                            <div>
                                <b>Strava terhubung</b>, namun belum ada data lari 30 hari terakhir yang tersinkron.
                                Sinkronkan aktivitas di <a href="{{ route('runner.dashboard') }}" class="pts-link-lime">Dashboard Runner</a> atau isi manual di bawah.
                            </div>
                        </div>
                        @auth
                        <div v-else class="pts-inline-note" style="margin-bottom:14px;align-items:center;justify-content:space-between;flex-wrap:wrap">
                            <div style="flex:1;min-width:220px">
                                <b>Punya akun Strava?</b> Hubungkan Strava agar jarak 4 pekan, frekuensi aktual, dan lari terpanjang terisi otomatis.
                            </div>
                            <a href="{{ route('runner.strava.connect') }}" class="pts-btn pts-btn--outline pts-btn--sm">Hubungkan Strava</a>
                        </div>
                        @endauth
                        <fieldset class="pts-block plan-screen" v-if="editHistory || !stravaScreening.has_data">
                            <legend class="pts-field-label">Seberapa sering kamu berlari?</legend>
                            <p v-if="isComebackMode" class="pts-help">Isi 0 untuk pekan tanpa lari, termasuk saat jeda panjang.</p>
                            <label v-if="!detailedHistory">Rata-rata jarak per pekan selama 4 pekan terakhir (km)
                                <input type="number" min="0" max="300" step="0.1" inputmode="decimal" class="pts-input" placeholder="Contoh 28" v-model.number="averageKm" @input="consistentWeeks = false">
                                <span class="pts-help">Gunakan perkiraan jika jarakmu stabil. Kalau sempat jeda atau jarak berubah banyak, isi per pekan.</span>
                            </label>
                            <div class="screen-weeks" v-else>
                                <label v-for="(km,i) in screening.km" :key="i">
                                    @{{ i === 3 ? 'Pekan lalu' : (4-i) + ' pekan lalu' }}
                                    <input type="number" step="0.1" min="0" max="300" inputmode="decimal" class="pts-input" placeholder="0" v-model.number="screening.km[i]">
                                </label>
                            </div>
                            <label v-if="!detailedHistory && averageKm >= 30 && screening.usual_days >= 4 && (form.target_distance === '5k' || screening.quality_experience === 'twice')" class="pts-toggle">
                                <input type="checkbox" v-model="consistentWeeks">
                                <span>Saya berlari minimal 24 km setiap pekan selama 4 pekan terakhir.
                                    <small>Kosongkan jika ragu. Coach akan memilih jadwal yang lebih ringan.</small>
                                </span>
                            </label>
                            <button v-if="!stravaScreening.has_data && !isComebackMode" type="button" class="pts-link-lime" @click="switchHistory" :aria-expanded="detailedHistory">
                                @{{ detailedHistory ? 'Gunakan rata-rata' : 'Isi jarak per pekan' }}
                            </button>
                            <button v-if="stravaScreening.has_data" type="button" class="pts-link-lime" @click="restoreHistory">Gunakan kembali data Strava</button>
                            <div class="screen-pair">
                                <label>Biasanya lari berapa hari per pekan?
                                    <input class="pts-input" type="number" inputmode="numeric" :min="isComebackMode ? 0 : 1" max="7" step="1" :placeholder="isComebackMode ? '0-7' : '1-7'" v-model.number="screening.usual_days">
                                </label>
                                <label>Lari terpanjang 30 hari (km)
                                    <input class="pts-input" type="number" inputmode="decimal" :min="isComebackMode ? 0 : 1" max="100" step="0.1" :placeholder="isComebackMode ? '0 jika vakum' : 'Contoh: 10'" v-model.number="screening.longest">
                                </label>
                            </div>
                        </fieldset>

                        <fieldset class="pts-block plan-screen">
                            <legend class="pts-field-label">Hari yang tersedia</legend>
                            <div class="screen-days">
                                <button v-for="(name,i) in weekdays" :key="name" class="pts-chip" type="button"
                                        :aria-label="name" :class="{ 'is-active': screening.days.includes(i+1) }"
                                        :aria-pressed="screening.days.includes(i+1)" @click="toggleDay(i+1)">@{{ name.slice(0,3) }}</button>
                            </div>
                            <p class="pts-help" aria-live="polite">@{{ screening.days.length }} hari dipilih. Pilih minimal 3 hari. Sebagian bisa dipakai untuk penguatan atau istirahat.</p>
                            <div class="screen-pair">
                                <label v-for="field in timeOptions" :key="field.key">@{{ field.label }}
                                    <select class="pts-select" v-model.number="screening[field.key]">
                                        <option v-for="n in timeChoices(field)" :key="n" :value="n">@{{ n }} menit</option>
                                    </select>
                                </label>
                            </div>
                            <label>Kapan kamu punya waktu untuk lari panjang?
                                <select class="pts-select" v-model.number="preferences.longDay">
                                    <option :value="0">Fleksibel, pilihkan hari</option>
                                    <option v-for="d in availableDays" :value="d" :key="d">@{{ weekdays[d-1] }}</option>
                                </select>
                            </label>
                            <label>Peralatan latihan kekuatan
                                <select class="pts-select" v-model="preferences.equipment">
                                    <option value="bodyweight">Tanpa alat</option>
                                    <option value="gym">Dumbbell atau gym</option>
                                    <option value="off">Tanpa latihan kekuatan</option>
                                </select>
                            </label>
                        </fieldset>

                        <details class="plan-details coach-settings">
                            <summary>Pengaturan lanjutan</summary>
                            <div class="plan-screen">
                                <p class="pts-help">Kosongkan batas jarak agar coach menyesuaikannya dengan riwayatmu. Batas ini tidak mewajibkanmu menempuh jarak tersebut.</p>
                                <div class="screen-pair">
                                    <label>Maksimum km per pekan
                                        <input type="number" min="5" max="200" step="1" class="pts-input" placeholder="Otomatis" v-model.number="preferences.cap">
                                    </label>
                                    <label>Maksimum hari lari
                                        <select class="pts-select" v-model.number="preferences.days">
                                            <option :value="0">Otomatis</option>
                                            <option v-for="n in [3,4,5,6]" :value="n" :key="n">@{{ n }} hari</option>
                                        </select>
                                    </label>
                                    <label>Latihan tempo atau interval
                                        <select class="pts-select" v-model="preferences.quality">
                                            <option value="auto">Otomatis</option>
                                            <option value="one">Maksimal sekali sepekan</option>
                                            <option value="easy">Hanya lari ringan</option>
                                        </select>
                                    </label>
                                    <label>Latihan kekuatan
                                        <select class="pts-select" v-model="preferences.strength">
                                            <option value="auto">Otomatis</option>
                                            <option value="isometric">Isometrik</option>
                                            <option value="hybrid">Dengan pliometrik jika sesuai</option>
                                        </select>
                                    </label>
                                </div>
                                <label class="pts-toggle"><input type="checkbox" v-model="form.is_tropical">Saya sering berlari di cuaca panas dan lembap</label>
                            </div>
                        </details>
                        <div v-if="form.target_distance === '5k'" class="pts-block" aria-live="polite">
                            <p class="pts-help" v-if="shortBlockReady">Latihanmu cukup konsisten untuk fokus ke 5K. Coach menyarankan @{{ recommendedWeeks }} pekan.</p>
                            <p class="pts-help" v-else>Coach menyarankan @{{ recommendedWeeks }} pekan berdasarkan catatan lari, konsistensi latihan, dan pemulihanmu.</p>
                            <button v-if="recommendedTargetDate !== form.target_date" class="pts-btn pts-btn--outline pts-btn--sm" type="button" @click="userEditedTargetDate = false; applyRecommendedTargetDate()">
                                Pakai @{{ recommendedWeeks }} pekan sampai @{{ recommendedTargetDate }}
                            </button>
                        </div>
                        <div class="pts-actions">
                            <button type="button" class="pts-btn pts-btn--outline" @click="prevWizardStep" :disabled="loading">Kembali</button>
                            <button type="button" class="pts-btn pts-btn--accent" @click="generateProgram" :disabled="loading">
                                @{{ loading ? 'Menyusun jadwal...' : 'Lihat rekomendasi coach' }}
                            </button>
                        </div>
                    </div>

                    <section v-if="wizardStep === 4 && result" class="pts-panel plan-screen">
                        <div class="pts-block-head">
                            <div>
                                <span class="pts-kicker">04 / Rekomendasi Coach RuangLari</span>
                                <h4>@{{ result.summary.target }} dalam @{{ result.weeks }} pekan</h4>
                                <p>Target @{{ formatGoalTimeDisplay }} &middot; @{{ result.feasibility.label }}</p>
                            </div>
                        </div>
                        <dl class="coach-metrics">
                            <div><dt>Pekan pertama</dt><dd>@{{ coachWeeks[0].km }} km</dd></div>
                            <div><dt>Puncak</dt><dd>@{{ result.coaching.peak }} km</dd></div>
                            <div><dt>Lari terpanjang</dt><dd>@{{ result.coaching.longest }} km</dd></div>
                        </dl>
                        <h4>Perkembangan jarak mingguan</h4>
                        <div class="coach-chart" role="group" aria-label="Pilih pekan untuk melihat jadwal">
                            <button v-for="week in coachWeeks" :key="week.id" type="button"
                                    :aria-label="'Pekan '+week.id+', '+week.km+' kilometer'" :aria-pressed="coachWeek === week.id"
                                    @click="coachWeek = week.id">
                                <span :style="{ height: Math.max(3, 86 * week.km / result.coaching.peak) + 'px' }"></span>
                                @{{ week.id }}
                            </button>
                        </div>
                        <div aria-live="polite">
                            <div class="coach-row"><strong>Pekan @{{ coachWeek }} &middot; @{{ selectedWeek.phase }}</strong><strong>@{{ selectedWeek.km }} km</strong></div>
                            <p class="pts-help">@{{ selectedWeek.runs }} lari &middot; @{{ selectedWeek.quality }} sesi kualitas &middot; @{{ selectedWeek.strength }} kekuatan</p>
                            <div v-for="day in selectedWeek.sessions" :key="day.day" class="coach-day">
                                <span>@{{ dayLabel(day.date) }}</span>
                                <div>
                                    <strong>@{{ day.workout_name }}</strong>
                                    <p class="pts-help" v-if="day.repetitions">@{{ day.repetitions }} &times; @{{ day.rep_metres }} m @{{ day.target_pace }} &middot; @{{ day.rep_time }} per repetisi</p>
                                    <p v-else-if="day.target_pace" class="pts-help">@{{ day.target_pace }}</p>
                                    <p class="pts-help" v-if="day.strength_minutes && day.distance">@{{ day.strength_minutes }} menit kekuatan</p>
                                </div>
                                <span>@{{ day.distance ? day.distance + ' km' : day.strength_minutes ? day.strength_minutes + ' mnt' : '' }}</span>
                            </div>
                        </div>
                        <h4>Kenapa jadwal ini?</h4>
                        <p>Dengan @{{ screening.days.length }} hari tersedia dan kebiasaan lari @{{ screening.usual_days }} hari per pekan, coach menyusun hingga @{{ maxPlanRuns }} hari lari per pekan. Jarak awal mempertimbangkan riwayat lari dan waktu yang kamu punya.</p>
                        <p v-for="note in result.coaching.notes" :key="note" class="pts-help">@{{ note }}</p>
                        <p class="pts-help">Belum ada jadwal yang disimpan. Setelah membuka program lengkap, kamu bisa memilih untuk menyimpannya ke kalender.</p>
                        <div class="pts-actions">
                            <button type="button" class="pts-btn pts-btn--outline" @click="goToWizardStep(3)">Sesuaikan jadwal</button>
                            <button type="button" class="pts-btn pts-btn--accent" @click="acceptPlan">Buka program lengkap</button>
                        </div>
                    </section>
                </section>

                {{-- LIVE SUMMARY --}}
                <aside class="pts-summary rl-keep-dark" aria-labelledby="ptsSummaryTitle">
                    <div class="pts-summary-top">
                        <span>Ringkasan</span>
                        <span class="pts-live"><i aria-hidden="true"></i> Terkini</span>
                    </div>

                    <h3 id="ptsSummaryTitle">Programmu,<br><em>sekilas.</em></h3>

                    <div class="pts-summary-distance">
                        <strong>@{{ form.target_distance ? form.target_distance.toUpperCase() : '—' }}</strong>
                        <span>Target jarak</span>
                    </div>

                    <dl class="pts-summary-list">
                        <div><dt>VDOT</dt><dd>@{{ current_vdot ? current_vdot.toFixed(1) : '—' }}</dd></div>
                        <div><dt>Tolok ukur</dt><dd>@{{ formatPbDisplay }}</dd></div>
                        <div><dt>Durasi blok</dt><dd>@{{ calculatedDurationWeeks ? calculatedDurationWeeks + ' pekan' : '—' }}</dd></div>
                        <div><dt>Hari tersedia</dt><dd>@{{ screening.days.length || '-' }}</dd></div>
                        <div v-if="wizardStep === 4 && result"><dt>Puncak</dt><dd>@{{ result.coaching.peak }} km</dd></div>
                    </dl>

                    <div class="pts-summary-cta">
                        <button type="button" class="pts-btn pts-btn--hero" @click="openAiCoachModal">
                            Konsultasi Coach AI
                        </button>
                        <button type="button" class="pts-btn pts-btn--hero-outline" @click="resetFormDraft">
                            Mulai ulang input
                        </button>
                    </div>

                    <p class="pts-summary-note">
                        Ringkasan berubah mengikuti pilihanmu. Hasil akhir adalah simulasi berbasis aturan VDOT,
                        bukan pengganti evaluasi pelatih.
                    </p>
                </aside>
            </div>
        </div>
    </section>

    {{-- ========================================================== RESULT --}}
    <section v-if="step === 2" id="hasil" class="pts-section pts-section--alt" aria-labelledby="ptsResultTitle">
        <div class="pts-wrap">
            <div class="pts-result-head">
                <div>
                    <span class="pts-eyebrow">01 / Your plan</span>
                    <h2 id="ptsResultTitle">Program <em>@{{ form.target_distance ? form.target_distance.toUpperCase() : '' }}</em><br>selesai dirancang.</h2>
                    <p>
                        VDOT @{{ result?.vdot }}<template v-if="result?.raw_vdot && result.raw_vdot > result.vdot"> (disesuaikan dari PB lama @{{ result.raw_vdot }} · Mode Comeback)</template> · durasi @{{ result?.weeks }} pekan · maksimal @{{ maxPlanRuns }} hari lari per pekan.
                        Tinjau jadwal tiap pekan, lalu simpan ke kalender bila sudah sesuai.
                    </p>
                </div>
                <div class="pts-stamp" aria-hidden="true">
                    <span>RuangLari / plan</span>
                    <strong>TRAIN<br>SMARTER.</strong>
                    <span>Preview</span>
                </div>
            </div>

            <div class="pts-strip">
                <div>
                    <span>Goal</span>
                    <strong>@{{ form.target_distance ? form.target_distance.toUpperCase() : '—' }}</strong>
                </div>
                <div>
                    <span>Program length</span>
                    <strong>@{{ result?.weeks }} <small>pekan</small></strong>
                </div>
                <div>
                    <span>Batas hari lari</span>
                    <strong>@{{ maxPlanRuns }} <small>/ minggu</small></strong>
                </div>
                <div>
                    <span>Skor VDOT</span>
                    <strong>@{{ result?.vdot }}</strong>
                </div>
            </div>

            <article v-if="result?.coaching" class="pts-panel plan-screen" style="margin-bottom:20px">
                <h3>Alasan di balik jadwalmu</h3>
                <dl class="screen-weeks">
                    <div><dt>Dasar mingguan</dt><dd>@{{ result.coaching.baseline }} km</dd></div>
                    <div><dt>Puncak aktual</dt><dd>@{{ result.coaching.peak }} km</dd></div>
                    <div><dt>Sesi terpanjang</dt><dd>@{{ result.coaching.longest }} km</dd></div>
                    <div><dt>Porsi jarak cepat</dt><dd>@{{ (100 * result.coaching.quality_km / result.coaching.total_km).toFixed(1) }}%</dd></div>
                </dl>
                <p v-for="note in result.coaching.notes" :key="note">@{{ note }}</p>
                <p class="pts-help">Porsi cepat menghitung jarak repetisi inti. Strides singkat tetap bagian dari lari ringan. Durasi adalah perkiraan. Utamakan rasa usaha ketika panas atau lelah. Jika ada sesi terlewat, jangan dirapel. Periksa kembali volume dan sesi terpanjang aktual sebelum melanjutkan pekan berikutnya.</p>
            </article>

            <div class="pts-workspace">
                <div>
                    <article v-for="(weekSessions, weekNum) in sessionsByWeek" :key="weekNum" class="pts-week">
                        <div class="pts-week-meta">
                            <div>
                                <h3>Pekan @{{ weekNum }} &middot; @{{ weekSessions[0].phase }}</h3>
                                <span v-if="weekSessions && weekSessions.length > 0 && weekSessions[0].is_deload" class="pts-deload">De-load</span>
                            </div>
                            <div>
                                <strong>@{{ weekSessions.reduce((a, s) => a + (Number(s.distance) || 0), 0).toFixed(1) }} KM</strong>
                                <span>@{{ weekSessions.filter(s => s.distance > 0).length }} lari &middot; @{{ weekSessions.filter(s => s.quality_km > 0).length }} kualitas &middot; @{{ weekSessions.filter(s => s.strength_minutes).length }} kekuatan</span>
                            </div>
                        </div>

                        <div class="pts-week-grid">
                            <div v-for="day in weekSessions" :key="day.day" class="pts-session" :class="'pts-t-' + day.type">
                                <span class="pts-session-day">@{{ day.date ? new Date(day.date + 'T12:00:00').toLocaleDateString('id-ID',{weekday:'short',day:'numeric',month:'short'}) : 'Hari ' + day.day }}</span>
                                <div>
                                    <h4>@{{ day.workout_name || day.type.replace('_', ' ') }}</h4>
                                    <p v-if="day.distance > 0" class="pts-session-dist">@{{ day.distance }}<small>KM</small></p>
                                    <p class="pts-session-pace" v-if="day.repetitions">@{{ day.repetitions }} x @{{ day.rep_metres }} m</p>
                                    <p class="pts-session-pace" v-if="day.strides">@{{ day.strides }} x 15 detik</p>
                                    <p class="pts-session-pace" v-if="day.strength_minutes">Kekuatan @{{ day.strength_minutes }} menit</p>
                                    <p v-if="day.target_pace" class="pts-session-pace">@{{ day.target_pace }}</p>
                                    <p v-if="day.rep_time" class="pts-session-pace">@{{ day.rep_time }} per repetisi</p>
                                </div>
                            </div>
                        </div>
                        <details class="plan-details">
                            <summary>Tujuan, durasi dan instruksi setiap sesi</summary>
                            <div v-for="day in weekSessions" :key="day.day">
                                <strong>@{{ day.date }} &middot; @{{ day.workout_name || day.type }} @{{ day.duration || '' }}</strong>
                                <p>@{{ day.description }}</p>
                            </div>
                        </details>
                    </article>

                    <div class="pts-legend" aria-hidden="true">
                        <span class="pts-t-easy_run"><i></i> Easy / recovery</span>
                        <span class="pts-t-long_run"><i></i> Long run</span>
                        <span class="pts-t-threshold"><i></i> Quality session</span>
                        <span class="pts-t-interval"><i></i> Interval</span>
                        <span class="pts-t-strength"><i></i> Strength</span>
                        <span class="pts-t-rest"><i></i> Rest</span>
                    </div>
                </div>

                <aside class="pts-side" aria-label="Ringkasan program">
                    <div class="pts-side-card">
                        <h3>Simpan program</h3>
                        <dl class="pts-kv" style="margin:0 0 12px">
                            <div><dt>Skor VDOT</dt><dd>@{{ result?.vdot }}</dd></div>
                            <div><dt>Target jarak</dt><dd>@{{ form.target_distance ? form.target_distance.toUpperCase() : '—' }}</dd></div>
                            <div><dt>Durasi</dt><dd>@{{ result?.weeks }} minggu</dd></div>
                            <div><dt>Batas hari lari</dt><dd>@{{ maxPlanRuns }} hari/minggu</dd></div>
                        </dl>
                        <button type="button" class="pts-btn pts-btn--accent pts-btn--block" @click="saveAndOpenCalendar()" :disabled="saving">
                            @{{ saving ? 'Menyimpan…' : 'Simpan ke kalender lari' }}
                        </button>
                        <button type="button" class="pts-btn pts-btn--outline pts-btn--block" style="margin-top:7px"
                                @click="step = 1; isWizardOpen = true; wizardStep = 3">
                            Ubah parameter
                        </button>
                        <p class="pts-help" style="margin-top:9px">Perlu akun untuk menyimpan. Preview tetap bisa dilihat tanpa login.</p>
                    </div>

                    <div v-if="result?.coaching?.effort_only" class="pts-side-card">
                        <h3>Gunakan tes bicara</h3>
                        <p>Jaga usaha 2-3 dari 10. Selingi jalan bila sulit berbicara dengan kalimat penuh.</p>
                    </div>
                    <div v-else class="pts-side-card">
                        <h3>Acuan pace &amp; estimasi HR</h3>
                        <p v-if="displayPaces.specific_5k" class="pts-help">Pace latihan mengikuti kemampuan saat ini. Ritme 5K hanya untuk repetisi spesifik. Lakukan pemanasan, jog pemulihan, dan pendinginan dengan pace ringan.</p>
                        <div v-for="(pace, type) in displayPaces" :key="type" class="pts-pace-item">
                            <div class="pts-pace-item-top">
                                <b :style="{ color: 'var(--pts-text)' }">@{{ getPaceLabel(type) }}</b>
                                <strong>@{{ formatPace(pace, type) }}</strong>
                            </div>
                            <div v-if="result?.hr_zones && result.hr_zones[type]" class="pts-pace-item-hr">
                                <span>Estimasi HR</span>
                                <span>@{{ result.hr_zones[type].min }}–@{{ result.hr_zones[type].max }} BPM</span>
                            </div>
                        </div>
                    </div>

                    <div v-if="result?.bmi || result?.protein_recommendation || bmi || proteinRecommendation" class="pts-side-card">
                        <h3>Profil &amp; nutrisi</h3>
                        <div v-if="result?.bmi || bmi" class="pts-pace-item">
                            <div class="pts-pace-item-top">
                                <b>BMI</b>
                                <strong>@{{ result?.bmi || bmi }} kg/m²</strong>
                            </div>
                            <div v-if="bmiCategory" class="pts-pace-item-hr">
                                <span>Kategori</span>
                                <span>@{{ bmiCategory.label }}</span>
                            </div>
                        </div>
                        <div v-if="result?.protein_recommendation || proteinRecommendation" class="pts-pace-item">
                            <div class="pts-pace-item-top">
                                <b>Protein harian</b>
                                <strong>@{{ (result?.protein_recommendation || proteinRecommendation)?.min }}–@{{ (result?.protein_recommendation || proteinRecommendation)?.max }} g</strong>
                            </div>
                            <p style="margin:6px 0 0;font-size:10px;line-height:1.5;color:var(--pts-dim)">
                                @{{ (result?.protein_recommendation || proteinRecommendation)?.note }}
                            </p>
                        </div>
                    </div>
                </aside>
            </div>

            <p class="pts-help" style="margin-top:18px;max-width:840px">
                <b style="color:var(--pts-text)">Catatan:</b> Preview ini dihasilkan dari aturan VDOT dan input yang kamu isi,
                bukan program yang ditinjau pelatih. Tingkatkan beban secara bertahap, prioritaskan pemulihan, dan hentikan
                latihan bila muncul nyeri. Untuk target kompetitif atau kondisi khusus, mintalah evaluasi pelatih atau tenaga kesehatan.
            </p>
        </div>
    </section>

    {{-- ========================================================== METHOD --}}
    <section id="metode" class="pts-section" aria-labelledby="ptsMethodTitle">
        <div class="pts-wrap">
            <div class="pts-section-head">
                <div>
                    <span class="pts-eyebrow">02 / The process</span>
                    <h2 id="ptsMethodTitle">Cara kerja generator<br><em>program lari.</em></h2>
                </div>
                <p>Tiga langkah ilmiah yang menyelaraskan kapasitas riil tubuh dengan target perlombaanmu.</p>
            </div>

            <div class="pts-method-grid">
                <article class="pts-method-item pts-method-item--featured">
                    <span class="pts-method-index">01 / Define</span>
                    <div class="pts-method-graphic" aria-hidden="true">
                        <span>GOAL</span>
                        <b>5K</b>
                        <span>PB</span>
                    </div>
                    <h3>Mulai dari tolok ukur nyata.</h3>
                    <p>
                        Masukkan catatan waktu terbaik 3–6 bulan terakhir pada 5K hingga marathon, atau hasil tes
                        Cooper 12 menit dan Balke 15 menit. Waktu ini dipetakan menjadi skor VDOT.
                    </p>
                </article>

                <article class="pts-method-item">
                    <span class="pts-method-index">02 / Understand</span>
                    <div class="pts-method-graphic" aria-hidden="true">
                        <svg viewBox="0 0 240 92"><path d="M4 62 C34 62 30 20 62 20 S92 78 124 58 155 24 178 35 208 80 236 20"/></svg>
                    </div>
                    <h3>Hormati titik awalmu.</h3>
                    <p>
                        Pilih jarak sasaran lomba, tanggal race, dan frekuensi mingguan yang realistis. Sistem menilai
                        kelayakan target sebelum menyusun beban latihan.
                    </p>
                </article>

                <article class="pts-method-item">
                    <span class="pts-method-index">03 / Build</span>
                    <div class="pts-method-graphic" aria-hidden="true">
                        <span>MON</span>
                        <span>WED</span>
                        <span>FRI</span>
                        <span>SUN</span>
                    </div>
                    <h3>Jadikan bisa diulang.</h3>
                    <p>
                        Periodisasi harian lengkap dengan lima zona pace Jack Daniels, sesi de-load, dan tapering—
                        siap disinkronkan ke kalender lari pribadimu.
                    </p>
                </article>
            </div>
        </div>
    </section>

    {{-- ========================================================= TARGETS --}}
    <section id="target" class="pts-section pts-section--alt" aria-labelledby="ptsTargetTitle">
        <div class="pts-wrap">
            <div class="pts-section-head">
                <div>
                    <span class="pts-eyebrow">03 / By distance</span>
                    <h2 id="ptsTargetTitle">Program latihan berdasarkan<br><em>target lomba.</em></h2>
                </div>
                <p>Pilih periodisasi yang dirancang spesifik untuk tuntutan energi masing-masing jarak.</p>
            </div>

            <div class="pts-target-grid">
                <article class="pts-target-card">
                    <div class="pts-target-top">
                        <span class="pts-target-dist">5K</span>
                        <span class="pts-tag">8–10 pekan</span>
                    </div>
                    <h3>Program 5K</h3>
                    <p>Membangun kecepatan dasar, kapasitas VO2 Max, dan efisiensi biomekanik gerak aerobik.</p>
                    <a href="{{ route('landing.program-lari-5k') }}">Pelajari program 5K →</a>
                </article>

                <article class="pts-target-card">
                    <div class="pts-target-top">
                        <span class="pts-target-dist">10K</span>
                        <span class="pts-tag">10–12 pekan</span>
                    </div>
                    <h3>Program 10K</h3>
                    <p>Mengembangkan ambang laktat untuk mempertahankan kecepatan kompetitif lebih lama.</p>
                    <a href="{{ route('landing.program-lari-10k') }}">Pelajari program 10K →</a>
                </article>

                <article class="pts-target-card">
                    <div class="pts-target-top">
                        <span class="pts-target-dist">21,1K</span>
                        <span class="pts-tag">12–14 pekan</span>
                    </div>
                    <h3>Half Marathon</h3>
                    <p>Melatih efisiensi metabolisme lemak dan ketahanan muskuloskeletal menuntaskan 21,1 km.</p>
                    <a href="{{ route('programs.index') }}">Katalog half marathon →</a>
                </article>

                <article class="pts-target-card">
                    <div class="pts-target-top">
                        <span class="pts-target-dist">42,2K</span>
                        <span class="pts-tag">16–20 pekan</span>
                    </div>
                    <h3>Full Marathon</h3>
                    <p>Fokus pada cadangan glikogen, nutrisi gel saat lari, dan ketahanan mental 42,2 km.</p>
                    <a href="{{ route('programs.index') }}">Katalog marathon →</a>
                </article>
            </div>
        </div>
    </section>

    {{-- ======================================================= VDOT BASIS --}}
    <section id="dasar-vdot" class="pts-section" aria-labelledby="ptsVdotTitle">
        <div class="pts-wrap">
            <div class="pts-section-head">
                <div>
                    <span class="pts-eyebrow">04 / The science</span>
                    <h2 id="ptsVdotTitle">Dasar ilmiah: formula<br><em>VDOT Jack Daniels.</em></h2>
                </div>
                <p>
                    VDOT menyelaraskan konsumsi oksigen maksimal (VO2 Max) dengan efisiensi mekanik lari.
                    Tiap sesi punya zona pace spesifik agar adaptasi terjadi tanpa overtraining.
                </p>
            </div>

            <div class="pts-faq" style="max-width:100%">
                <details>
                    <summary>
                        <span>Lihat rincian 5 zona pace ilmiah (Easy, Marathon, Threshold, Interval, Repetition)</span>
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </summary>
                    <div style="padding:0 15px 15px">
                        <div class="pts-table-wrap">
                            <table class="pts-table">
                                <caption class="sr-only">Zona pace VDOT Jack Daniels, intensitas, dan contoh sesi</caption>
                                <thead>
                                    <tr>
                                        <th scope="col">Zona pace</th>
                                        <th scope="col">% VO2 Max</th>
                                        <th scope="col">% HR Max</th>
                                        <th scope="col">Tujuan &amp; stimulus</th>
                                        <th scope="col">Contoh sesi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td class="pts-zone-e">Easy (E)</td>
                                        <td>59%–74%</td>
                                        <td>65%–78%</td>
                                        <td>Kapilarisasi otot, mitokondria, pemulihan aktif.</td>
                                        <td>Easy run, long run dasar</td>
                                    </tr>
                                    <tr>
                                        <td class="pts-zone-m">Marathon (M)</td>
                                        <td>75%–84%</td>
                                        <td>79%–88%</td>
                                        <td>Efisiensi glikogen pada kecepatan race target.</td>
                                        <td>Long run spesifik</td>
                                    </tr>
                                    <tr>
                                        <td class="pts-zone-t">Threshold (T)</td>
                                        <td>83%–88%</td>
                                        <td>88%–92%</td>
                                        <td>Pembersihan laktat darah (lactate clearance).</td>
                                        <td>Tempo run, cruise interval</td>
                                    </tr>
                                    <tr>
                                        <td class="pts-zone-i">Interval (I)</td>
                                        <td>95%–100%</td>
                                        <td>95%–100%</td>
                                        <td>VO2 Max puncak dan kekuatan pompa stroke jantung.</td>
                                        <td>Repeats 800–1200 m</td>
                                    </tr>
                                    <tr>
                                        <td class="pts-zone-r">Repetition (R)</td>
                                        <td>&gt; 105%</td>
                                        <td>Anaerobik</td>
                                        <td>Kecepatan neuromuskular dan irama cadence tinggi.</td>
                                        <td>Repeats 200–400 m</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </details>
            </div>

            {{-- RUN-WALK --}}
            <div class="pts-card" style="margin-top:14px;padding:18px;display:flex;align-items:flex-start;justify-content:space-between;gap:18px;flex-wrap:wrap">
                <div style="max-width:720px">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap">
                        <h3 style="margin:0;font-family:var(--pts-display);font-size:16px;font-weight:700;letter-spacing:-.03em">
                            Metode lari-jalan (run-walk) untuk pelari pemula
                        </h3>
                        <span class="pts-tag" style="border-color:rgba(15,118,110,.4);color:#0f766e">Protektif</span>
                    </div>
                    <p style="margin:7px 0 0;font-size:11.5px;line-height:1.7;color:var(--pts-muted)">
                        Untuk VDOT di bawah 32, sistem otomatis mengaktifkan interval lari santai (pace 08:00–08:30 /km)
                        diselingi jalan cepat aktif (10:30–11:30 /km). Metode ini menjaga detak jantung stabil di Zona 2
                        dan melindungi persendian lutut serta tulang kering.
                    </p>
                </div>
                <a href="{{ route('landing.program-lari-5k-pemula') }}" class="pts-btn pts-btn--outline pts-btn--sm">
                    Panduan run-walk →
                </a>
            </div>
        </div>
    </section>

    {{-- ============================================================= FAQ --}}
    <section id="faq" class="pts-section pts-section--alt" aria-labelledby="ptsFaqTitle">
        <div class="pts-wrap">
            <div class="pts-faq-layout">
                <div class="pts-faq-intro">
                    <span class="pts-eyebrow">05 / Good to know</span>
                    <h2 id="ptsFaqTitle">Sebelum kamu<br><em>mulai berlari.</em></h2>
                    <p>Pertanyaan yang sering diajukan seputar metodologi kalkulator VDOT dan sinkronisasi kalender latihan.</p>
                </div>

                <div class="pts-faq">
                    <details open>
                        <summary>
                            <span>Bagaimana cara kerja kalkulator VDOT dalam membuat program latihan lari?</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <p>
                            Kalkulator VDOT mengukur tingkat kebugaran aerobik (VO2 Max fungsional) berdasarkan catatan waktu
                            terbaik (Personal Best) terkini pada jarak standar (5K, 10K, Half Marathon, Full Marathon, atau tes
                            waktu Cooper/Balke). Dari nilai VDOT ini, sistem menghitung 5 intensitas pace spesifik (Easy, Marathon,
                            Threshold, Interval, Repetition) sesuai metodologi ilmiah Dr. Jack Daniels untuk menstimulasi adaptasi
                            kardiovaskular sesuai kemampuan saat ini. Evaluasi respons tubuh secara berkala.
                        </p>
                    </details>

                    <details>
                        <summary>
                            <span>Berapa lama durasi persiapan ideal untuk 5K, 10K, Half Marathon, dan Full Marathon?</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <p>
                            Durasi persiapan terstruktur yang direkomendasikan adalah 8–10 pekan untuk 5K, 10–12 pekan untuk 10K,
                            12–14 pekan untuk Half Marathon (21.1K), dan 16–20 pekan untuk Full Marathon (42.2K). Rentang waktu ini
                            memastikan adaptasi tendon, ligamen, dan kapasitas simpanan glikogen otot terbangun secara bertahap dengan
                            fase de-load dan tapering menjelang hari perlombaan.
                        </p>
                    </details>

                    <details>
                        <summary>
                            <span>Apakah program latihan ini aman untuk pelari pemula yang baru mulai lari?</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <p>
                            Program memakai riwayat latihan dan kesiapan saat ini. Pemula dapat menyelingi lari ringan dengan jalan. Tidak ada program yang menjamin bebas cedera. Tunda latihan bila sakit atau nyeri mengubah langkah dan minta penilaian tenaga kesehatan.
                        </p>
                    </details>

                    <details>
                        <summary>
                            <span>Mengapa ada opsi penyesuaian iklim tropis Indonesia?</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <p>
                            Berlari di lingkungan tropis dengan suhu tinggi dan kelembapan di atas 75% memicu kenaikan detak jantung
                            lebih cepat (cardiac drift) akibat beban termoregulasi tubuh. Fitur adaptasi tropis melonggarkan target pace
                            sebesar 10–15 detik/km agar beban fisiologis pada sistem kardiovaskular tetap sesuai dengan tujuan latihan
                            tanpa memicu kelelahan ekstrem.
                        </p>
                    </details>

                    <details>
                        <summary>
                            <span>Bagaimana cara menyimpan dan menyinkronkan program ke kalender lari?</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <p>
                            Setelah menekan tombol 'Buat Program Latihan' dan meninjau hasil kalkulasi, klik tombol 'Simpan ke Kalender Lari'.
                            Jika Anda telah masuk (login), seluruh jadwal latihan harian (jarak, target pace, dan jenis sesi) akan
                            tersinkronisasi otomatis ke dashboard Kalender Lari Anda.
                        </p>
                    </details>

                    <details>
                        <summary>
                            <span>Apakah generator program lari ini 100% gratis digunakan?</span>
                            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <p>
                            Ya, Anda dapat buat program lari secara 100% gratis tanpa biaya langganan. Fitur ini mencakup penentuan target
                            pace VDOT, periodisasi jadwal latihan harian (5K, 10K, Half Marathon, Full Marathon), panduan nutrisi protein,
                            hingga sinkronisasi langsung ke kalender lari pribadi Anda.
                        </p>
                    </details>
                </div>
            </div>
        </div>
    </section>

    {{-- ========================================================= CLOSING --}}
    <section class="pts-closing rl-keep-dark" aria-labelledby="ptsClosingTitle">
        <div class="pts-wrap pts-closing-inner">
            <div>
                <span class="pts-eyebrow pts-eyebrow--light">One step at a time</span>
                <h2 id="ptsClosingTitle">Jadikan kilometer berikutnya<br><em>lebih berarti.</em></h2>
            </div>
            <a href="#builder" class="pts-btn pts-btn--hero" @click="openWizard">
                Susun program saya <span aria-hidden="true">↑</span>
            </a>
        </div>
    </section>

    {{-- ======================================================= ECOSYSTEM --}}
    <section class="pts-section" aria-label="Jelajahi ekosistem lari RuangLari" style="padding-top:38px;padding-bottom:44px">
        <div class="pts-wrap">
            <span class="pts-mono" style="display:block;margin-bottom:12px;color:var(--pts-dim)">Jelajahi ekosistem lari RuangLari</span>
            <div class="pts-links">
                <a class="pts-link-tile" href="{{ route('landing.program-lari-5k') }}">Program 5K <span aria-hidden="true">↗</span></a>
                <a class="pts-link-tile" href="{{ route('landing.program-lari-5k-pemula') }}">5K pemula <span aria-hidden="true">↗</span></a>
                <a class="pts-link-tile" href="{{ route('landing.program-lari-10k') }}">Program 10K <span aria-hidden="true">↗</span></a>
                <a class="pts-link-tile" href="{{ route('tools.index') }}">Running tools <span aria-hidden="true">↗</span></a>
                <a class="pts-link-tile" href="{{ route('gpx.index') }}">Database GPX <span aria-hidden="true">↗</span></a>
            </div>
        </div>
    </section>

    {{-- =========================================== FEASIBILITY GUARDRAIL --}}
    <div v-if="showFeasibilityModal" v-cloak class="pts-modal-backdrop" style="z-index:9998" role="dialog" aria-modal="true" aria-labelledby="ptsFeasibilityTitle">
        <div class="absolute inset-0 bg-black/75" @click="showFeasibilityModal = false"></div>
        <div class="pts-modal" style="position:relative;max-width:520px">
            <span class="pts-eyebrow" style="color:#e11d48">Guardrail kelayakan</span>
            <h3 id="ptsFeasibilityTitle" style="margin-top:8px">Target tidak realistis.</h3>
            <p>Skor kelayakan: @{{ feasibilityModalPayload.score }}/100</p>

            <p style="margin-top:10px">@{{ feasibilityModalPayload.reason }}</p>

            <div v-if="feasibilityModalPayload.options && feasibilityModalPayload.options.length" style="margin-top:14px">
                <span class="pts-mono" style="display:block;margin-bottom:7px;color:var(--pts-dim);font-size:8.5px">Saran pelatih</span>
                <div class="pts-options">
                    <button v-for="(opt, idx) in feasibilityModalPayload.options" :key="'mopt-' + idx"
                            type="button" class="pts-option-btn"
                            @click="applyChipOption(opt); showFeasibilityModal = false; setTimeout(() => generateProgram(), 120);">
                        <i aria-hidden="true"></i>
                        <span>@{{ opt.label }}</span>
                    </button>
                </div>
            </div>

            <div class="pts-modal-actions">
                <button type="button" class="pts-btn pts-btn--outline"
                        @click="form.force_infeasible_ack = true; showFeasibilityModal = false; setTimeout(() => generateProgram(), 80);">
                    Susun blok fondasi tanpa sesi cepat
                </button>
                <button type="button" class="pts-btn pts-btn--accent" @click="showFeasibilityModal = false;">
                    Perbaiki manual
                </button>
            </div>
        </div>
    </div>

    {{-- ================================================ COACH AI (CHAT) --}}
    <div v-if="aiModalOpen" v-cloak class="pts-chat-shell" role="dialog" aria-modal="true" aria-label="Sesi privat Coach AI RuangLari">

        <div class="pts-chat-bar">
            <div class="pts-chat-inner">
                <div class="pts-chat-row">
                    <div style="min-width:0">
                        <div style="display:flex;align-items:center;gap:7px;flex-wrap:wrap">
                            <h2 class="pts-chat-title">Sesi privat Coach RuangLari</h2>
                            @auth
                                <span v-if="aiHasTrial" class="pts-chat-pill">1x free trial</span>
                                <span v-else class="pts-chat-pill">Rp 15.000 / program</span>
                            @else
                                <span class="pts-chat-pill">Khusus member</span>
                            @endauth
                        </div>
                        <p class="pts-chat-sub">Tanya jawab parameter coaching untuk menyusun jadwal yang kompatibel dengan My Program &amp; Kalender.</p>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;flex:none">
                        <button type="button" class="pts-chat-btn" @click="resetAiCoachSession">Reset sesi</button>
                        <button type="button" class="pts-chat-btn" @click="closeAiCoachModal(true)">Pakai form manual</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="pts-chat-strip">
            <div class="pts-chat-strip-inner">
                <span class="pts-chat-chip" :class="{ 'is-set': aiState.target_distance && aiState.goal_time }">
                    Target: @{{ (aiState.target_distance && aiState.goal_time) ? (aiState.target_distance.toUpperCase() + ' ' + aiState.goal_time) : 'belum' }}
                </span>
                <span class="pts-chat-chip" :class="{ 'is-set': aiState.pb_distance && aiState.pb_time }">
                    PB: @{{ (aiState.pb_distance && aiState.pb_time) ? (aiState.pb_distance.toUpperCase() + ' ' + aiState.pb_time) : 'belum' }}
                </span>
                <span class="pts-chat-chip" :class="{ 'is-set': aiState.weekly_mileage && aiState.frequency }">
                    Beban: @{{ (aiState.weekly_mileage && aiState.frequency) ? (aiState.weekly_mileage + ' km / ' + aiState.frequency + 'x') : 'belum' }}
                </span>
                <span class="pts-chat-chip" :class="{ 'is-set': aiState.weeks }">
                    Durasi: @{{ aiState.weeks ? (aiState.weeks + ' minggu') : 'belum' }}
                </span>
                <span class="pts-chat-chip" :class="{ 'is-set': aiState.age && aiState.gender && aiState.injury_history }">
                    Profil: @{{ (aiState.age && aiState.gender && aiState.injury_history) ? (aiState.age + ' thn · ' + aiState.injury_history) : 'belum' }}
                </span>
            </div>
        </div>

        <div ref="aiChatScrollRef" class="pts-chat-thread">
            <div class="pts-chat-thread-inner">
                <div v-for="(msg, idx) in aiMessages" :key="idx" style="display:contents">
                    <div v-if="msg.role === 'user'" class="pts-bubble-user">@{{ msg.content }}</div>

                    <div v-else class="pts-bubble-ai">
                        <div class="pts-bubble-head">
                            <b>Coach RuangLari</b>
                            <span>Sesi konsultasi privat</span>
                        </div>
                        <div class="coach-chat-prose" style="white-space:pre-line">@{{ msg.content }}</div>

                        <div v-if="msg.confirmation_actions && msg.confirmation_actions.length"
                             style="margin-top:12px;padding-top:10px;border-top:1px solid var(--rl-border);display:flex;flex-wrap:wrap;gap:6px">
                            <button v-for="act in msg.confirmation_actions"
                                    :key="act.action"
                                    type="button"
                                    :disabled="aiChatBusy"
                                    @click="sendAiCoachAction(act.action, act.label)"
                                    class="pts-chat-btn">
                                @{{ act.label }}
                            </button>
                        </div>

                        <div v-if="msg.program_data" style="margin-top:14px;padding-top:12px;border-top:1px solid var(--rl-border);display:grid;gap:10px">
                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(110px,1fr));gap:7px">
                                <div class="pts-pace-item">
                                    <div class="pts-pace-item-top"><b>Target</b></div>
                                    <strong style="display:block;margin-top:4px;font-family:var(--pts-mono);font-size:12px">@{{ msg.program_data.summary.target }}</strong>
                                </div>
                                <div class="pts-pace-item">
                                    <div class="pts-pace-item-top"><b>Durasi</b></div>
                                    <strong style="display:block;margin-top:4px;font-family:var(--pts-mono);font-size:12px">@{{ msg.program_data.weeks }} minggu</strong>
                                </div>
                                <div class="pts-pace-item">
                                    <div class="pts-pace-item-top"><b>VDOT awal</b></div>
                                    <strong style="display:block;margin-top:4px;font-family:var(--pts-mono);font-size:12px">@{{ msg.program_data.summary.vdot }}</strong>
                                </div>
                                <div class="pts-pace-item">
                                    <div class="pts-pace-item-top"><b>Target VDOT</b></div>
                                    <strong style="display:block;margin-top:4px;font-family:var(--pts-mono);font-size:12px">@{{ msg.program_data.summary.target_vdot }}</strong>
                                </div>
                            </div>

                            <div class="pts-pace-item">
                                <div class="pts-pace-item-top"><b>Zona pace latihan</b></div>
                                <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(120px,1fr));gap:5px;margin-top:7px;font-family:var(--pts-mono);font-size:10.5px">
                                    <div style="display:flex;justify-content:space-between;gap:6px"><span>Easy</span><strong>@{{ formatPace(msg.program_data.paces.E) }}</strong></div>
                                    <div style="display:flex;justify-content:space-between;gap:6px"><span>Marathon</span><strong>@{{ formatPace(msg.program_data.paces.M) }}</strong></div>
                                    <div style="display:flex;justify-content:space-between;gap:6px"><span>Tempo</span><strong>@{{ formatPace(msg.program_data.paces.T) }}</strong></div>
                                    <div style="display:flex;justify-content:space-between;gap:6px"><span>Interval</span><strong>@{{ formatPace(msg.program_data.paces.I) }}</strong></div>
                                    <div style="display:flex;justify-content:space-between;gap:6px"><span>Repetition</span><strong>@{{ formatPace(msg.program_data.paces.R) }}</strong></div>
                                    <div style="display:flex;justify-content:space-between;gap:6px"><span>Total sesi</span><strong>@{{ msg.program_data.sessions.length }} hari</strong></div>
                                </div>
                            </div>

                            <div v-if="msg.program_data.sessions && msg.program_data.sessions.length" class="pts-pace-item">
                                <div class="pts-pace-item-top"><b>Cuplikan pekan 1</b></div>
                                <div style="display:grid;gap:5px;margin-top:7px">
                                    <div v-for="s in msg.program_data.sessions.slice(0, 4)" :key="s.day"
                                         style="display:flex;align-items:center;justify-content:space-between;gap:8px;font-size:10.5px">
                                        <span style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap">
                                            <strong style="font-family:var(--pts-mono);color:var(--rl-accent)">Hari @{{ s.day }}</strong>
                                            — @{{ s.workout_name || s.type }}
                                        </span>
                                        <span style="font-family:var(--pts-mono);flex:none">@{{ s.distance > 0 ? (s.distance + ' km') : (s.duration || 'Rest') }}</span>
                                    </div>
                                </div>
                            </div>

                            <div v-if="msg.saved_to_calendar && !msg.requires_payment" class="pts-runwalk-note" style="margin:0">
                                <b>Tersimpan</b>
                                Sudah aktif penuh di My Program &amp; Kalender dashboard Anda.
                            </div>
                            <div v-else-if="msg.saved_to_calendar && msg.requires_payment" class="pts-runwalk-note" style="margin:0;border-color:rgba(245,158,11,.4);background:rgba(245,158,11,.1);color:var(--rl-text)">
                                <b style="color:#b45309">Perlu pembayaran</b>
                                Program tersimpan dengan preview 50% pekan awal. Selesaikan pembayaran Rp 15.000 via QRIS
                                untuk membuka seluruh jadwal dan pendampingan penuh.
                            </div>
                            <div v-else-if="msg.has_active_program" class="pts-runwalk-note" style="margin:0;border-color:rgba(245,158,11,.4);background:rgba(245,158,11,.1);color:var(--rl-text)">
                                <b style="color:#b45309">Program aktif terdeteksi</b>
                                Anda memiliki program aktif: @{{ msg.active_program_title }}. Pilih aksi untuk menerapkan program baru ini.
                            </div>

                            <div style="display:flex;flex-wrap:wrap;gap:6px">
                                <template v-if="msg.saved_to_calendar && !msg.requires_payment">
                                    <a :href="msg.calendar_url || '{{ route('runner.calendar') }}'" class="pts-btn pts-btn--accent pts-btn--sm" style="flex:1">
                                        Buka kalender dashboard
                                    </a>
                                </template>
                                <template v-else-if="msg.saved_to_calendar && msg.requires_payment">
                                    <button type="button" :disabled="saving" class="pts-btn pts-btn--accent pts-btn--sm" style="flex:1"
                                            @click="payEnrollmentSnap(msg.enrollment_id, msg.price_idr || 15000)">
                                        @{{ saving ? 'Memproses…' : 'Bayar Rp 15.000 (QRIS) & buka kalender' }}
                                    </button>
                                </template>
                                <template v-else-if="msg.has_active_program">
                                    <button type="button" :disabled="saving" class="pts-btn pts-btn--accent pts-btn--sm" style="flex:1"
                                            @click="saveAiProgramWithAction('replace')">
                                        @{{ saving ? 'Menerapkan…' : 'Ganti program aktif' }}
                                    </button>
                                    <button type="button" :disabled="saving" class="pts-btn pts-btn--outline pts-btn--sm" style="flex:1"
                                            @click="saveAiProgramWithAction('add')">
                                        Tambahkan ke kalender
                                    </button>
                                </template>
                                <template v-else>
                                    <button type="button" :disabled="saving" class="pts-btn pts-btn--accent pts-btn--sm" style="flex:1"
                                            @click="saveAiProgramToCalendar">
                                        @{{ saving ? 'Menyimpan…' : 'Simpan ke My Program & kalender' }}
                                    </button>
                                </template>
                                <button type="button" class="pts-btn pts-btn--outline pts-btn--sm" style="flex:1" @click="viewAiProgramInPage">
                                    Lihat jadwal lengkap
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="aiChatBusy" class="pts-bubble-ai" style="font-family:var(--pts-mono);font-size:12px;color:var(--rl-muted)">
                    Coach AI sedang menganalisis parameter Anda…
                </div>
            </div>
        </div>

        <div class="pts-composer">
            <div class="pts-composer-inner">
                @guest
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px;border:1px solid var(--rl-border);border-radius:4px;background:var(--rl-surface-2)">
                        <p style="margin:0;font-size:12px;line-height:1.6;color:var(--rl-text-secondary)">
                            Login atau daftar gratis (verifikasi WhatsApp) untuk mendapatkan <strong style="color:var(--rl-accent)">1x free trial</strong>
                            konsultasi privat Coach RuangLari.
                        </p>
                        <button type="button" class="pts-btn pts-btn--accent pts-btn--sm" @click="openLoginForAiCoach">Login / daftar gratis</button>
                    </div>
                @else
                    <div v-if="aiQuickReplies.length" style="display:flex;flex-wrap:wrap;gap:6px">
                        <button v-for="qr in aiQuickReplies" :key="qr" type="button"
                                class="pts-chat-btn" style="font-size:11.5px;padding:7px 11px"
                                :disabled="aiChatBusy" @click="sendAiChatMessage(qr)">
                            @{{ qr }}
                        </button>
                    </div>

                    <form @submit.prevent="sendAiChatMessage()" style="display:flex;align-items:center;gap:8px">
                        <input v-model="aiChatInput" type="text" :disabled="aiChatBusy"
                               placeholder="Ketik target atau jawaban Anda (cth: Buatkan program 5K sub 20 menit)…"
                               aria-label="Tulis pesan untuk Coach AI">
                        <button type="submit" class="pts-btn pts-btn--accent" :disabled="aiChatBusy || !aiChatInput.trim()">
                            Kirim
                        </button>
                    </form>
                @endguest
            </div>
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
    const { createApp, ref, reactive, computed, onMounted, watch } = Vue;

    createApp({
        setup() {
            const step = ref(1);
            const isWizardOpen = ref(false);
            const wizardStep = ref(1);
            const lastSavedTime = ref('');
            const loading = ref(false);
            const saving = ref(false);
            const result = ref(null);
            const errors = ref(null);
            const notification = ref(null);

            // Private Full-Screen Coach AI Modal State
            const AI_INITIAL_PROFILE = @json($aiInitialProfile ?? []);
            const aiHasTrial = ref(@json((bool) ($aiTrialAvailable ?? false)));
            const aiModalOpen = ref(false);
            const aiChatBusy = ref(false);
            const aiChatInput = ref('');
            const aiChatScrollRef = ref(null);
            const aiState = reactive({
                target_distance: null,
                goal_time: null,
                pb_distance: AI_INITIAL_PROFILE.pb_distance || null,
                pb_time: AI_INITIAL_PROFILE.pb_time || null,
                weekly_mileage: null,
                frequency: null,
                long_run_day: null,
                weeks: null,
                target_date: null,
                runner_level: null,
                age: AI_INITIAL_PROFILE.age || null,
                gender: AI_INITIAL_PROFILE.gender || null,
                injury_history: null,
                is_tropical: true,
                coach_notes: '',
                safe_goal_time: null,
                force_infeasible_ack: false,
            });
            const aiMessages = ref([
                {
                    role: 'assistant',
                    content: 'Selamat datang di sesi privat Coach AI RuangLari. Ceritakan target lomba dan waktu yang ingin Anda capai (misalnya: "Buatkan program lari 5K sub 20 menit"), nanti saya pandu melengkapi parameter latihan sebelum menyusun jadwal ke My Program & Kalender.',
                }
            ]);
            const aiQuickReplies = ref([
                'Buatkan program lari 5K sub 20 menit',
                'Program 10K sub 50 menit',
                'Half Marathon pertama dalam 12 minggu',
                'Marathon sub 4 jam (16 minggu)',
            ]);
            const aiGeneratedPayload = ref(null);
            const aiGeneratedFormPayload = ref(null);

            const scrollAiChatToBottom = () => {
                setTimeout(() => {
                    if (aiChatScrollRef.value) {
                        aiChatScrollRef.value.scrollTop = aiChatScrollRef.value.scrollHeight;
                    }
                }, 40);
            };

            const heroApplyToAiCoach = () => {
                const distKey = String(heroVdotDistance.value || '5k').toLowerCase();
                const h = Math.max(0, Math.round(Number(heroVdotH.value) || 0));
                const m = Math.max(0, Math.min(59, Math.round(Number(heroVdotM.value) || 0)));
                const s = Math.max(0, Math.min(59, Math.round(Number(heroVdotS.value) || 0)));
                const pbSec = h * 3600 + m * 60 + s;
                if (pbSec >= 300) {
                    aiState.pb_distance = distKey;
                    aiState.pb_time = `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
                }

                const tDistKey = String(heroTargetDistance.value || distKey).toLowerCase();
                const weeks = Math.max(heroTargetDistance.value === '5k' ? 6 : 8, Math.min(24, Number(heroTargetWeeks.value) || 12));
                aiState.target_distance = tDistKey;
                aiState.weeks = weeks;

                let useGoalSec = (Math.max(0, Math.round(Number(heroTargetH.value) || 0)) * 3600)
                    + (Math.max(0, Math.min(59, Math.round(Number(heroTargetM.value) || 0))) * 60)
                    + Math.max(0, Math.min(59, Math.round(Number(heroTargetS.value) || 0)));
                if (heroTargetStatus.hasTarget && heroTargetStatus.status === 'rejected' && heroTargetStatus.safeSec >= 300) {
                    useGoalSec = Math.round(heroTargetStatus.safeSec);
                }
                if (useGoalSec >= 300) {
                    const gh = Math.floor(useGoalSec / 3600);
                    const gm = Math.floor((useGoalSec % 3600) / 60);
                    const gs = useGoalSec % 60;
                    aiState.goal_time = `${String(gh).padStart(2, '0')}:${String(gm).padStart(2, '0')}:${String(gs).padStart(2, '0')}`;
                }

                aiMessages.value = [
                    {
                        role: 'assistant',
                        content: `Saya sudah menerima data dari kalkulator Anda: PB ${aiState.pb_distance ? aiState.pb_distance.toUpperCase() : '-'} (${aiState.pb_time || '-'}) menuju target ${aiState.target_distance ? aiState.target_distance.toUpperCase() : '-'} (${aiState.goal_time || '-'}) dalam ${aiState.weeks} minggu.\n\nAgar saya tidak memberi junk miles dan recovery-nya pas, rata-rata berapa kilometer Anda berlari per minggu saat ini, dan berapa hari per minggu Anda sanggup latihan?`,
                    }
                ];
                aiQuickReplies.value = [
                    '25 km/minggu, 4x, Minggu',
                    '35 km/minggu, 4x, Minggu',
                    '45 km/minggu, 5x, Sabtu',
                    '15 km/minggu, 3x, Minggu',
                ];
                openAiCoachModal(true);
            };

            const openAiCoachModal = (clearDismissed = true) => {
                if (clearDismissed) {
                    try { sessionStorage.removeItem('rl_ai_coach_dismissed'); } catch (e) {}
                }
                aiModalOpen.value = true;
                scrollAiChatToBottom();
            };

            const closeAiCoachModal = (rememberDismiss = true) => {
                aiModalOpen.value = false;
                if (rememberDismiss) {
                    try { sessionStorage.setItem('rl_ai_coach_dismissed', '1'); } catch (e) {}
                }
            };

            const resetAiCoachSession = () => {
                Object.assign(aiState, {
                    target_distance: null,
                    goal_time: null,
                    pb_distance: AI_INITIAL_PROFILE.pb_distance || null,
                    pb_time: AI_INITIAL_PROFILE.pb_time || null,
                    weekly_mileage: null,
                    frequency: null,
                    long_run_day: null,
                    weeks: null,
                    target_date: null,
                    runner_level: null,
                    age: AI_INITIAL_PROFILE.age || null,
                    gender: AI_INITIAL_PROFILE.gender || null,
                    injury_history: null,
                    is_tropical: true,
                    coach_notes: '',
                    safe_goal_time: null,
                    force_infeasible_ack: false,
                });
                aiGeneratedPayload.value = null;
                aiGeneratedFormPayload.value = null;
                aiMessages.value = [
                    {
                        role: 'assistant',
                        content: 'Sesi direset. Target lomba dan waktu apa yang ingin Anda capai sekarang?',
                    }
                ];
                aiQuickReplies.value = [
                    'Buatkan program lari 5K sub 20 menit',
                    'Program 10K sub 50 menit',
                    'Half Marathon pertama dalam 12 minggu',
                    'Marathon sub 4 jam (16 minggu)',
                ];
                scrollAiChatToBottom();
            };

            const postAiChatRequest = async (messageText, action = 'message') => {
                aiChatBusy.value = true;
                scrollAiChatToBottom();
                try {
                    const historyPayload = aiMessages.value
                        .slice(-16)
                        .map(m => ({ role: m.role, content: String(m.content || '') }));

                    const response = await fetch('{{ route("generator.ai-chat.turn", [], false) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            message: messageText,
                            history: historyPayload,
                            state: aiState,
                            action: action,
                            review_before_build: true,
                        }),
                    });

                    const res = await response.json();
                    if (!response.ok || !res.success) {
                        aiMessages.value.push({
                            role: 'assistant',
                            content: res.message || 'Maaf, terjadi gangguan saat memproses parameter. Silakan ulangi jawaban Anda.',
                        });
                        return;
                    }

                    if (res.state && typeof res.state === 'object') {
                        Object.assign(aiState, res.state);
                    }

                    const assistantMsg = {
                        role: 'assistant',
                        content: res.assistant_reply || 'Silakan lanjutkan detail latihan Anda.',
                    };
                    if (res.needs_confirmation && Array.isArray(res.confirmation_actions)) {
                        assistantMsg.confirmation_actions = res.confirmation_actions;
                    }
                    if (res.needs_screening && res.form_payload) {
                        applyCoachInputs(res.form_payload);
                        closeAiCoachModal(true);
                        step.value = 1;
                        openWizard();
                        wizardStep.value = 1;
                        showNotification('Lengkapi riwayat lari dan kesiapan sebelum menyusun jadwal.', 'success');
                        return;
                    }
                    if (res.ready_program && res.program_data) {
                        aiGeneratedPayload.value = res.program_data;
                        aiGeneratedFormPayload.value = res.form_payload || null;
                        assistantMsg.program_data = res.program_data;
                        assistantMsg.saved_to_calendar = !!res.saved_to_calendar;
                        assistantMsg.enrollment_id = res.enrollment_id || null;
                        assistantMsg.requires_payment = !!res.requires_payment;
                        assistantMsg.price_idr = res.price_idr || 15000;
                        assistantMsg.has_active_program = !!res.has_active_program;
                        assistantMsg.active_program_title = res.active_program_title || '';
                        assistantMsg.calendar_url = res.calendar_url || '{{ route("runner.calendar", [], false) }}';
                        if (typeof res.has_trial === 'boolean') aiHasTrial.value = res.has_trial;
                        applyAiProgramToState();
                    }

                    aiMessages.value.push(assistantMsg);
                    aiQuickReplies.value = Array.isArray(res.quick_replies) ? res.quick_replies : [];
                } catch (e) {
                    aiMessages.value.push({
                        role: 'assistant',
                        content: 'Koneksi ke Coach AI terputus sementara. Silakan kirim ulang pesan Anda.',
                    });
                } finally {
                    aiChatBusy.value = false;
                    scrollAiChatToBottom();
                }
            };

            const sendAiChatMessage = async (presetText = null) => {
                if (aiChatBusy.value) return;
                const text = String(presetText !== null ? presetText : aiChatInput.value).trim();
                if (!text) return;
                if (presetText === null) aiChatInput.value = '';
                aiMessages.value.push({ role: 'user', content: text });
                await postAiChatRequest(text, 'message');
            };

            const sendAiCoachAction = async (actionKey, labelText) => {
                if (aiChatBusy.value) return;
                aiMessages.value.push({ role: 'user', content: labelText });
                await postAiChatRequest(labelText, actionKey);
            };

            const applyCoachInputs = (fp) => {
                if (fp.pb_distance) form.pb_distance = fp.pb_distance;
                if (fp.pb_time) {
                    form.pb_time = fp.pb_time;
                    const parts = String(fp.pb_time).split(':');
                    if (parts.length === 3) {
                        pb_hours.value = parseInt(parts[0], 10) || 0;
                        pb_minutes.value = parseInt(parts[1], 10) || 0;
                        pb_seconds.value = parseInt(parts[2], 10) || 0;
                    } else if (['cooper12', 'balke15'].includes(fp.pb_distance)) {
                        pb_distance_meters.value = parseInt(fp.pb_time, 10) || 2400;
                    }
                }
                if (fp.target_distance) form.target_distance = fp.target_distance;
                if (fp.start_date) form.start_date = fp.start_date;
                if (fp.target_date) { form.target_date = fp.target_date; userEditedTargetDate.value = true; }
                if (fp.goal_time) {
                    form.goal_time = fp.goal_time;
                    const gParts = String(fp.goal_time).split(':');
                    if (gParts.length === 3) {
                        isAutoTerkiniGoal = true;
                        try {
                            goal_hours.value = parseInt(gParts[0], 10) || 0;
                            goal_minutes.value = parseInt(gParts[1], 10) || 0;
                            goal_seconds.value = parseInt(gParts[2], 10) || 0;
                        } finally {
                            isAutoTerkiniGoal = false;
                        }
                    }
                }
                if (fp.weekly_mileage) form.weekly_mileage = Number(fp.weekly_mileage);
                if (fp.frequency) form.frequency = Math.min(6, Number(fp.frequency));
                if (fp.runner_level) form.runner_level = fp.runner_level;
                if (fp.long_run_day) form.long_run_day = fp.long_run_day;
                if (fp.gender) form.gender = fp.gender;
                if (fp.age) form.age = Number(fp.age);
                if (fp.injury_history) form.injury_history = fp.injury_history;
                if (typeof fp.is_tropical === 'boolean') form.is_tropical = fp.is_tropical;

            };

            const applyAiProgramToState = () => {
                if (!aiGeneratedPayload.value) return false;
                applyCoachInputs(aiGeneratedFormPayload.value || {});
                result.value = aiGeneratedPayload.value;
                step.value = 2;
                isWizardOpen.value = false;
                return true;
            };

            const viewAiProgramInPage = () => {
                if (!applyAiProgramToState()) return;
                closeAiCoachModal(true);
                setTimeout(() => {
                    const el = document.getElementById('tool-container');
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 80);
            };

            const saveAiProgramToCalendar = async () => {
                if (!applyAiProgramToState()) return;
                closeAiCoachModal(true);
                await saveAndOpenCalendar();
            };

            const openLoginForAiCoach = () => {
                if (window.openLoginModal) {
                    window.openLoginModal('{{ route("programs.realistic") }}');
                } else {
                    window.location.href = '{{ route("login") }}';
                }
            };

            const loadMidtransSnapScript = () => {
                return new Promise((resolve, reject) => {
                    if (typeof window.snap !== 'undefined') return resolve();
                    const s = document.createElement('script');
                    s.src = @json(config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js');
                    s.setAttribute('data-client-key', @json((string) config('midtrans.client_key')));
                    s.onload = () => resolve();
                    s.onerror = () => reject(new Error('Gagal memuat Midtrans Snap.'));
                    document.head.appendChild(s);
                });
            };

            const payEnrollmentSnap = async (enrollmentId, amount = 15000) => {
                if (!enrollmentId) return;
                saving.value = true;
                try {
                    await loadMidtransSnapScript();
                    const res = await fetch('{{ route("api.programs.pay", [], false) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            enrollment_id: enrollmentId,
                            amount: amount || 15000,
                        }),
                    });
                    const data = await res.json();
                    if (!res.ok || !data.success || !data.snap_token) {
                        showNotification(data.message || 'Gagal memulai pembayaran Midtrans.', 'error');
                        return;
                    }
                    window.snap.pay(data.snap_token, {
                        onSuccess: () => {
                            window.location.href = '{{ route("runner.calendar", [], false) }}';
                        },
                        onPending: () => {
                            showNotification('Menunggu penyelesaian pembayaran QRIS/Midtrans Anda.', 'info');
                        },
                        onError: () => {
                            showNotification('Pembayaran gagal atau dibatalkan.', 'error');
                        },
                    });
                } catch (e) {
                    showNotification(e.message || 'Gagal memproses pembayaran.', 'error');
                } finally {
                    saving.value = false;
                }
            };

            const saveAiProgramWithAction = async (actionType) => {
                if (!applyAiProgramToState()) return;
                closeAiCoachModal(true);
                await saveAndOpenCalendar(actionType);
            };

            const DEFAULT_PB_PRESETS = {
                '5k': { h: 0, m: 25, s: 0, meters: 2400 },
                '10k': { h: 0, m: 52, s: 0, meters: 2400 },
                '21k': { h: 1, m: 55, s: 0, meters: 2400 },
                '42k': { h: 4, m: 15, s: 0, meters: 2400 },
                'cooper12': { h: 0, m: 12, s: 0, meters: 2400 },
                'balke15': { h: 0, m: 15, s: 0, meters: 3000 },
            };

            const pb_hours = ref(0);
            const pb_minutes = ref(null);
            const pb_seconds = ref(0);
            const pb_distance_meters = ref(null);

            const goal_hours = ref(null);
            const goal_minutes = ref(null);
            const goal_seconds = ref(null);
            const userEditedTargetDate = ref(false);

            const getNextMondayStr = (from = new Date()) => {
                const d = new Date(from);
                const day = d.getDay(); // 0: Minggu, 1: Senin, ..., 6: Sabtu
                const diff = (day === 1) ? 0 : ((8 - day) % 7);
                d.setDate(d.getDate() + diff);
                const year = d.getFullYear();
                const month = String(d.getMonth() + 1).padStart(2, '0');
                const date = String(d.getDate()).padStart(2, '0');
                return `${year}-${month}-${date}`;
            };
            const defaultStartMondayStr = getNextMondayStr();

            const conflictModal = reactive({
                show: false,
                activeTitle: '',
                activeStartDate: '',
                activeEndDate: ''
            });

            const form = reactive({
                pb_distance: '5k',
                pb_time: '',
                target_distance: '5k',
                start_date: defaultStartMondayStr,
                target_date: '',
                goal_time: '',
                weekly_mileage: 40,
                frequency: 4,
                gender: AI_INITIAL_PROFILE.gender || null,
                age: AI_INITIAL_PROFILE.age || null,
                height_cm: null,
                weight_kg: null,
                injury_history: 'none',
                include_strength: true,
                strength_type: 'hybrid',
                combine_plyometric: true,
                runner_level: 'intermediate',
                long_run_day: 'sunday',
                is_tropical: false,
                training_status: 'active',
                layoff_reason: 'lifestyle'
            });

            const isComebackMode = computed(() => ['layoff_1_3m', 'layoff_3_6m', 'layoff_6m_plus'].includes(form.training_status));
            const comebackVdotFactor = computed(() => {
                const postInjury = form.layoff_reason === 'injury_illness';
                if (form.training_status === 'layoff_1_3m') return postInjury ? 0.90 : 0.92;
                if (form.training_status === 'layoff_3_6m') return postInjury ? 0.83 : 0.85;
                if (form.training_status === 'layoff_6m_plus') return postInjury ? 0.76 : 0.78;
                return 1.0;
            });
            const setTrainingStatus = (status) => {
                form.training_status = status;
                if (status === 'active') {
                    screening.benchmark = '';
                    return;
                }
                screening.benchmark = 'old';
                if (!screening.quality_experience) screening.quality_experience = 'none';
                if (screening.km.every(v => v === null || v === '')) {
                    screening.km = [0, 0, 0, 0];
                }
                if (screening.usual_days === null || screening.usual_days === '') screening.usual_days = 0;
                if (screening.longest === null || screening.longest === '') screening.longest = 0;
                if (screening.minutes === null || screening.minutes === '') screening.minutes = 35;
                if (screening.long_minutes === null || screening.long_minutes === '') screening.long_minutes = 55;
                if (!screening.days.length) screening.days = [2, 4, 6, 7];
                userEditedGoal.value = false;
                setTimeout(() => suggestGoalTime(true), 0);
            };

            // Separate from the persisted draft, chat transcript and calendar save payload.
            const stravaScreening = @json($stravaScreening ?? ['connected' => false, 'has_data' => false]);
            const blankScreen = () => ({
                km: [null, null, null, null], longest: null, usual_days: null, minutes: 45,
                long_minutes: 90, days: [], benchmark: '', quality_experience: '', recovery: '', readiness: ''
            });
            const screening = reactive(blankScreen());
            const weekdays = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu','Minggu'];
            const dayKeys = ['monday','tuesday','wednesday','thursday','friday','saturday','sunday'];
            const availableDays = computed(() => [...screening.days].sort((a,b) => a-b));
            const coachDefaults = () => ({longDay:0, equipment:'bodyweight', cap:'', days:0, strength:'auto', quality:'auto'});
            const preferences = reactive(coachDefaults());
            const timeOptions = [
                {key:'minutes', label:'Waktu sesi biasa', values:[15,20,25,30,35,40,45,50,55,60,75,90,105,120,150,180]},
                {key:'long_minutes', label:'Waktu lari panjang', values:[20,30,45,60,75,90,105,120,135,150,180,210,240]}
            ];
            const timeChoices = field => [...new Set([...field.values, screening[field.key]])].sort((a,b) => a-b);
            const editHistory = ref(false);
            const averageKm = ref(null);
            const consistentWeeks = ref(false);
            const manualDetail = ref(false);
            const detailedHistory = computed(() => !!stravaScreening.has_data || isComebackMode.value || manualDetail.value);
            const meanKm = computed(() => +(screening.km.reduce((sum,n) => sum + Number(n),0) / 4).toFixed(1));
            const historyEdited = computed(() => stravaScreening.has_data && (
                screening.km.some((n,i) => Number(n) !== Number(stravaScreening.km[i])) ||
                screening.longest !== Number(stravaScreening.longest) || screening.usual_days !== Number(stravaScreening.usual_days)));
            const switchHistory = () => {
                if (manualDetail.value && screeningBase.value !== null) averageKm.value = meanKm.value;
                consistentWeeks.value = false;
                manualDetail.value = !manualDetail.value;
            };
            const restoreHistory = () => {
                screening.km = stravaScreening.km.map(Number);
                screening.usual_days = Number(stravaScreening.usual_days);
                screening.longest = Number(stravaScreening.longest);
                editHistory.value = false;
            };
            const coachWeek = ref(1);
            const coachWeeks = computed(() => Object.values(sessionsByWeek.value).map(sessions => ({
                id: sessions[0].week, phase: sessions[0].is_deload ? 'Pemulihan' : sessions[0].phase,
                km: +sessions.reduce((sum,s) => sum + Number(s.distance || 0),0).toFixed(1),
                runs: sessions.filter(s => s.distance > 0).length,
                strength: sessions.filter(s => s.strength_minutes).length,
                quality: sessions.filter(s => s.quality_km > 0).length, sessions
            })));
            const selectedWeek = computed(() => coachWeeks.value[coachWeek.value-1]);
            const maxPlanRuns = computed(() => Math.max(0, ...coachWeeks.value.map(w => w.runs)));
            const dayLabel = date => new Date(date + 'T12:00:00').toLocaleDateString('id-ID',{weekday:'short',day:'numeric'});
            const acceptPlan = () => {
                if (!result.value) return;
                step.value = 2;
                Vue.nextTick(() => document.getElementById('hasil')?.scrollIntoView({block:'start'}));
            };
            const applyStravaScreening = (silent = false) => {
                if (!stravaScreening || !stravaScreening.has_data) return false;
                if (Array.isArray(stravaScreening.km) && stravaScreening.km.length === 4) {
                    screening.km = stravaScreening.km.map(v => Number(v) || 0);
                }
                if (stravaScreening.usual_days) {
                    screening.usual_days = Math.min(7, Math.max(1, Math.round(Number(stravaScreening.usual_days))));
                }
                if (stravaScreening.longest) {
                    screening.longest = Math.min(100, Math.max(1, Number(stravaScreening.longest)));
                }
                if (stravaScreening.minutes) {
                    screening.minutes = Math.min(180, Math.max(15, Math.round(Number(stravaScreening.minutes))));
                }
                if (stravaScreening.long_minutes) {
                    screening.long_minutes = Math.min(240, Math.max(20, Math.round(Number(stravaScreening.long_minutes))));
                }
                if (Array.isArray(stravaScreening.days) && stravaScreening.days.length > 0) {
                    screening.days = [...stravaScreening.days];
                }
                if (screening.days.length < 3) editHistory.value = true;
                if (!silent) {
                    showNotification('Data beban & jadwal diisi otomatis dari aktivitas Strava 4 pekan terakhir.', 'success');
                }
                return true;
            };
            const screeningBase = computed(() => {
                if (!detailedHistory.value) {
                    return Number.isFinite(averageKm.value) && averageKm.value >= 0 && averageKm.value <= 300 ? averageKm.value : null;
                }
                const km = screening.km.map(v => (v === '' || v === null || v === undefined) ? NaN : Number(v));
                if (!km.every(n => Number.isFinite(n) && n >= 0 && n <= 300)) return null;
                return Math.min(km.reduce((a,b) => a + b, 0) / 4, (km[2] + km[3]) / 2);
            });
            const toggleDay = day => {
                const i = screening.days.indexOf(day);
                if (i === -1) screening.days.push(day);
                else {
                    screening.days.splice(i, 1);
                    if (preferences.longDay === day) preferences.longDay = 0;
                }
            };
            const chooseLongDay = () => {
                if (screening.days.includes(preferences.longDay)) return preferences.longDay;
                // Leave room for two separated quality days as well as the long run.
                const separated = (a,b) => Math.abs(a-b) >= 2 && Math.abs(a-b) <= 5;
                const score = day => {
                    const options = screening.days.filter(d => separated(d, day));
                    const pair = options.some(a => options.some(b => separated(a, b)));
                    return (pair ? 100 : 0) + (options.length ? 10 : 0) + (day >= 6 ? 5 : 0) + options.length;
                };
                return [...screening.days].sort((a,b) => score(b)-score(a) || b-a)[0];
            };
            const planFrequency = computed(() => Math.max(3, Math.min(
                preferences.days || 6, screening.days.length, Number(screening.usual_days) || 3,
                isComebackMode.value ? 4 : 6
            )));
            const applyCoachSettings = () => {
                form.long_run_day = dayKeys[chooseLongDay()-1];
                form.frequency = planFrequency.value;
                form.runner_level = isComebackMode.value || screening.usual_days < 3 ? 'beginner' : autoDetermineRunnerLevel(current_vdot.value);
                form.include_strength = preferences.equipment !== 'off';
                form.strength_type = preferences.strength === 'auto' ? preferences.equipment : preferences.strength;
                if (!form.include_strength) form.strength_type = 'bodyweight';
                form.combine_plyometric = form.strength_type === 'hybrid';
                const base = screeningBase.value || 0;
                const ideal = Number(coachAssessment.value.ideal_peak_mileage) || 0;
                form.weekly_mileage = preferences.cap === '' ? Math.min(200, Math.max(5, Math.ceil(base), ideal)) : Number(preferences.cap);
            };
            const checkReadiness = () => {
                let problem = '';
                if (!screening.benchmark) problem = 'Pilih apakah hasil tes masih mewakili kemampuanmu.';
                else if (!screening.quality_experience) problem = 'Pilih seberapa sering kamu berlatih tempo atau interval.';
                else if (!Number.isInteger(form.age) || form.age < 12 || form.age > 99) problem = 'Isi usia dalam tahun (12-99).';
                else if (!screening.recovery || screening.readiness !== 'ready') problem = 'Lengkapi kesiapan latihan.';
                if (screening.readiness === 'pause') problem = 'Tunda latihan dan konsultasikan kondisi dengan tenaga kesehatan.';
                if (problem) {
                    goToWizardStep(1);
                    showNotification(problem, 'error');
                }
                return !problem;
            };
            const checkLoad = () => {
                // Normalize numeric inputs so string values from paste/autofill don't fail Number.isInteger
                screening.km = screening.km.map(v => (v === '' || v === null || v === undefined) ? null : Number(v));
                const usualDays = (screening.usual_days === '' || screening.usual_days === null || screening.usual_days === undefined)
                    ? NaN
                    : Math.round(Number(screening.usual_days));
                if (Number.isFinite(usualDays)) screening.usual_days = usualDays;

                const longest = (screening.longest === '' || screening.longest === null || screening.longest === undefined)
                    ? NaN
                    : Number(screening.longest);
                if (Number.isFinite(longest)) screening.longest = longest;

                const mins = (screening.minutes === '' || screening.minutes === null || screening.minutes === undefined)
                    ? NaN
                    : Math.round(Number(screening.minutes));
                if (Number.isFinite(mins)) screening.minutes = mins;

                const longMins = (screening.long_minutes === '' || screening.long_minutes === null || screening.long_minutes === undefined)
                    ? NaN
                    : Math.round(Number(screening.long_minutes));
                if (Number.isFinite(longMins)) screening.long_minutes = longMins;

                const weeklyMileage = Number(form.weekly_mileage);

                let problem = '';
                const comeback = isComebackMode.value;
                if (screeningBase.value === null) problem = detailedHistory.value ? 'Isi empat pekan, termasuk 0 jika tidak berlari.' : 'Isi rata-rata jarak lari per pekan.';
                else if (!comeback && !screeningBase.value) problem = 'Belum ada dasar lari dalam dua pekan terakhir. Jika baru kembali setelah vakum, aktifkan Mode Comeback di Tahap 1.';
                else if (!Number.isInteger(usualDays) || usualDays < (comeback ? 0 : 1) || usualDays > 7) problem = comeback ? 'Isi frekuensi aktual 0 sampai 7 hari.' : 'Isi frekuensi aktual 1 sampai 7 hari.';
                else if (!(Number.isFinite(longest) && longest >= (comeback ? 0 : 1) && longest <= 100)) problem = comeback ? 'Periksa jarak terpanjang dalam 30 hari terakhir (0-100 km).' : 'Periksa jarak terpanjang dalam 30 hari terakhir (1-100 km).';
                else if (!Number.isInteger(mins) || !Number.isInteger(longMins) || mins < 15 || mins > 180 || longMins < 20 || longMins > 240) problem = 'Isi waktu sesi biasa 15-180 menit dan lari panjang 20-240 menit.';

                else if (!(Number.isFinite(weeklyMileage) && weeklyMileage >= 5 && weeklyMileage <= 200)) problem = 'Isi batas puncak antara 5 dan 200 km.';
                else if (screening.days.length < 3) problem = 'Pilih minimal tiga hari untuk latihan.';
                if (problem) {
                    if (stravaScreening.has_data && (screeningBase.value === null || !usualDays || !longest)) editHistory.value = true;
                    goToWizardStep(3);
                    showNotification(problem, 'error');
                }
                return !problem;
            };

            const openWizard = () => {
                isWizardOpen.value = true;
                setTimeout(() => {
                    const el = document.getElementById('wizard-container');
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 80);
            };

            const closeWizard = () => {
                isWizardOpen.value = false;
                setTimeout(() => {
                    const el = document.getElementById('tool-container');
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 80);
            };

            const showNotification = (message, type = 'success') => {
                notification.value = { message, type };
                setTimeout(() => {
                    notification.value = null;
                }, 5000);
            };

            const distanceMeters = {
                '5k': 5000,
                '10k': 10000,
                '21k': 21097.5,
                '42k': 42195,
                'cooper12': 2400,
                'balke15': 3000
            };

            const distanceKm = {
                '5k': 5.0,
                '10k': 10.0,
                '21k': 21.0975,
                '42k': 42.195,
                'cooper12': 2.4,
                'balke15': 3.0,
            };

            const COACH_MILEAGE_MATRIX = {
                '5k': {
                    beginner:     { min: 15, ideal: 22, max: 30, min_weeks: 8,  min_freq: 3 },
                    intermediate: { min: 22, ideal: 32, max: 45, min_weeks: 8,  min_freq: 4 },
                    advanced:     { min: 30, ideal: 42, max: 60, min_weeks: 8,  min_freq: 5 },
                },
                '10k': {
                    beginner:     { min: 18, ideal: 26, max: 35, min_weeks: 10, min_freq: 3 },
                    intermediate: { min: 28, ideal: 40, max: 55, min_weeks: 10, min_freq: 4 },
                    advanced:     { min: 42, ideal: 55, max: 75, min_weeks: 10, min_freq: 5 },
                },
                '21k': {
                    beginner:     { min: 22, ideal: 34, max: 48, min_weeks: 12, min_freq: 4 },
                    intermediate: { min: 35, ideal: 48, max: 68, min_weeks: 14, min_freq: 4 },
                    advanced:     { min: 50, ideal: 68, max: 95, min_weeks: 14, min_freq: 5 },
                },
                '42k': {
                    beginner:     { min: 30, ideal: 45, max: 65, min_weeks: 18, min_freq: 4 },
                    intermediate: { min: 50, ideal: 70, max: 95, min_weeks: 16, min_freq: 5 },
                    advanced:     { min: 70, ideal: 90, max: 120, min_weeks: 16, min_freq: 5 },
                },
                'cooper12': {
                    beginner:     { min: 15, ideal: 22, max: 30, min_weeks: 8, min_freq: 3 },
                    intermediate: { min: 22, ideal: 32, max: 45, min_weeks: 8, min_freq: 4 },
                    advanced:     { min: 30, ideal: 42, max: 60, min_weeks: 8, min_freq: 5 },
                },
                'balke15': {
                    beginner:     { min: 15, ideal: 22, max: 30, min_weeks: 8, min_freq: 3 },
                    intermediate: { min: 22, ideal: 32, max: 45, min_weeks: 8, min_freq: 4 },
                    advanced:     { min: 30, ideal: 42, max: 60, min_weeks: 8, min_freq: 5 },
                },
            };

            const COACH_VDOT_RATE = {
                beginner: 0.4,
                intermediate: 0.5,
                advanced: 0.6,
            };

            const COACH_AGG_MULT = {
                conservative: { mileage: 0.92, weeks: 1.15 },
                standard:     { mileage: 1.00, weeks: 1.00 },
                sharp:        { mileage: 1.10, weeks: 0.90 },
            };

            const formAggressiveness = ref('standard');
            const highlightMileage = ref(false);
            const showFeasibilityModal = ref(false);
            const feasibilityModalPayload = reactive({
                score: 100,
                reason: '',
                options: [],
                applyIdeal: () => {},
            });
            // #region hero-vdot-calculator: Interactive VDOT Performance Lab (mirip /programs)
            const heroVdotTab = ref('paces'); // 'paces' | 'races'
            const heroVdotDistance = ref('21k'); // default Half Marathon match /programs
            const heroVdotH = ref(1);
            const heroVdotM = ref(55);
            const heroVdotS = ref(0);
            const heroTargetDistance = ref('21k');
            const heroTargetDistTouched = ref(false);
            const heroTargetManualEdited = ref(false);
            let isAutoTerkiniHeroPb = false;
            let isAutoTerkiniHeroTarget = false;
            const heroTargetWeeks = ref(12);
            watch(heroTargetDistance, dist => {
                heroTargetWeeks.value = ({'5k': 8, '10k': 10, '21k': 14, '42k': 16})[dist] || 12;
            });
            const heroTargetH = ref(0);
            const heroTargetM = ref(0);
            const heroTargetS = ref(0);
            const heroVdotCalculated = ref(false);

            const heroTargetStatus = reactive({
                hasTarget: false,
                status: 'none', // 'none' | 'realistic' | 'caution' | 'rejected'
                currentVdot: 0,
                targetVdot: 0,
                effectiveVdot: 0,
                vdotDelta: 0,
                pctJump: 0,
                estimatedWeeksNeeded: 0,
                safeVdot: 0,
                safeSec: 0,
                safeTimeFormatted: '-',
                targetSec: 0,
                reason: '',
            });

            watch([heroTargetH, heroTargetM, heroTargetS], ([nh, nm, ns], [oh, om, os]) => {
                if (isAutoTerkiniHeroTarget) return;
                if (nh !== oh || nm !== om || ns !== os) {
                    heroTargetManualEdited.value = true;
                }
            }, { flush: 'sync' });

            watch([heroVdotDistance, heroVdotH, heroVdotM, heroVdotS, heroTargetDistance, heroTargetWeeks, heroTargetH, heroTargetM, heroTargetS], () => {
                heroVdotCalculated.value = false;
            });
            const heroVdotCompute = reactive({
                vdot: 0,
                pbSec: 0,
                // pace zones (min/km): each value = pace min per km (float 5.83 etc)
                easy_low: 0, easy_high: 0,
                marathon: 0,
                tempo: 0, threshold: 0,
                interval: 0, interval_400: 0,
                repetition: 0, repetition_400: 0,
                // race predictions
                r_5k: 0, r_10k: 0, r_21k: 0, r_42k: 0,
            });
            const heroVdotLevel = computed(() => {
                const v = typeof heroVdotCompute !== 'undefined' ? (heroVdotCompute.vdot || 0) : 0;
                if (v >= 60) return 'Elite / Advanced';
                if (v >= 48) return 'Advanced';
                if (v >= 38) return 'Intermediate';
                if (v >= 28) return 'Beginner Plus';
                return 'Beginner';
            });
            const heroFormatPaceVal = (minPerKm) => {
                if (!minPerKm || minPerKm <= 0) return '-';
                const sec = Math.max(0, Math.round(minPerKm * 60));
                const mm = Math.floor(sec / 60);
                const ss = sec % 60;
                return `${String(mm).padStart(2, '0')}:${String(ss).padStart(2, '0')}`;
            };
            const heroFormatPace = (minPerKm) => {
                const val = heroFormatPaceVal(minPerKm);
                return val === '-' ? '-' : `${val} min/km`;
            };
            const heroFormatPaceRange = (pHigh, pLow) => {
                const v1 = heroFormatPaceVal(pHigh);
                const v2 = heroFormatPaceVal(pLow);
                if (v1 === '-' && v2 === '-') return '-';
                if (v1 === '-') return `${v2} min/km`;
                if (v2 === '-') return `${v1} min/km`;
                return `${v1} - ${v2} min/km`;
            };
            const heroFormatDur = (sec) => {
                sec = Math.max(0, Math.round(Number(sec) || 0));
                if (!sec) return '-';
                const h = Math.floor(sec / 3600);
                const m = Math.floor((sec % 3600) / 60);
                const s = sec % 60;
                if (h > 0) return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
                return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
            };
            // NOTE: heroCalculateVdot() & heroApplyToWizard() dipindahkan SETELAH helper distanceMeters / getRatioForDistance / vvo2FromVDOT / calculateVDOTFromPerformance / predictRaceTimeSeconds
            //       di bawah (setelah L~2400) untuk menghindari Temporal Dead Zone (ES6 const TDZ).
            // #endregion
            // #region debug-point vdot-target-clamp-45min [F1] userEditedGoal guard + debug counter prevent overwrite
            const userEditedGoal = ref(false);
            const userEditedPb = ref(false);
            const _debugSuggestOverwrites = ref(0);
            const _debugGoalTimeline = reactive([]);
            let isAutoTerkiniGoal = false;

            const _dbgPushGoal = (src, note = '') => {
                try {
                    const cv = typeof current_vdot !== 'undefined' ? (current_vdot.value || 0) : 0;
                    const tv = typeof recommendedTargetVdot !== 'undefined' ? (recommendedTargetVdot.value || 0) : 0;
                    _debugGoalTimeline.push({
                        at: Date.now(),
                        src,
                        note,
                        g_h: typeof goal_hours !== 'undefined' ? goal_hours.value : null,
                        g_m: typeof goal_minutes !== 'undefined' ? goal_minutes.value : null,
                        g_s: typeof goal_seconds !== 'undefined' ? goal_seconds.value : null,
                        cv: Math.round(cv * 100) / 100,
                        tv: Math.round(tv * 100) / 100,
                        user_edited_goal: typeof userEditedGoal !== 'undefined' ? userEditedGoal.value : false,
                    });
                    if (_debugGoalTimeline.length > 80) _debugGoalTimeline.splice(0, _debugGoalTimeline.length - 80);
                } catch (e) {}
            };
            watch([goal_hours, goal_minutes, goal_seconds], ([nh, nm, ns], [oh, om, os]) => {
                if (isAutoTerkiniGoal) return;
                if (nh !== oh || nm !== om || ns !== os) {
                    userEditedGoal.value = true;
                    _dbgPushGoal('user_manual_edit_goal', `old=${oh}:${om}:${os} new=${nh}:${nm}:${ns}`);
                }
            }, { flush: 'sync' });
            // #endregion

            const formatDurationSec = (totalSec) => {
                totalSec = Math.max(0, Math.round(Number(totalSec) || 0));
                const h = Math.floor(totalSec / 3600);
                const m = Math.floor((totalSec % 3600) / 60);
                const s = totalSec % 60;
                if (h > 0) return `${String(h).padStart(2,'0')}:${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
                return `${String(m).padStart(2,'0')}:${String(s).padStart(2,'0')}`;
            };

            const goalSecondsTotal = computed(() => {
                const h = Number(goal_hours.value) || 0;
                const m = Number(goal_minutes.value) || 0;
                const s = Number(goal_seconds.value) || 0;
                return (h * 3600) + (m * 60) + s;
            });

            const shortBlockReady = computed(() => form.target_distance === '5k' && form.training_status === 'active'
                && form.runner_level !== 'beginner' && planFrequency.value >= 4 && form.injury_history === 'none'
                && screening.recovery === 'normal' && screening.benchmark === 'recent' && screening.usual_days >= 4
                && ['regular', 'twice'].includes(screening.quality_experience)
                && (detailedHistory.value
                    ? Math.min(...screening.km) >= 24 && screening.km.reduce((a,b) => a + Number(b), 0) >= 120
                    : consistentWeeks.value && screeningBase.value >= 30));

            const computeCoachAssessment = (inputsOverride = {}) => {
                const dist = inputsOverride.target_distance ?? form.target_distance ?? '10k';
                const level = inputsOverride.runner_level ?? form.runner_level ?? 'intermediate';
                const goalSec = Number(inputsOverride.goal_time_sec ?? goalSecondsTotal.value) || 0;
                const weeklyMileage = Number(inputsOverride.weekly_mileage ?? form.weekly_mileage ?? 0);
                const freq = Number(inputsOverride.frequency ?? form.frequency ?? 4);
                const weeks = Number(inputsOverride.weeks ?? weeksUntilRace.value) || 12;
                const initVdot = Number(inputsOverride.initial_vdot ?? current_vdot.value) || 0;
                const targVdot = Number(inputsOverride.target_vdot ?? target_vdot.value) || 0;
                const injury = inputsOverride.injury_history ?? form.injury_history ?? 'none';
                let agg = inputsOverride.aggressiveness ?? formAggressiveness.value ?? 'standard';
                if (!COACH_AGG_MULT[agg]) agg = 'standard';

                const base = COACH_MILEAGE_MATRIX[dist]?.[level] ?? COACH_MILEAGE_MATRIX['10k'].intermediate;
                let aggMult = COACH_AGG_MULT[agg];

                if (injury !== 'none') {
                    agg = (agg === 'sharp') ? 'standard' : (agg === 'standard' ? 'conservative' : 'conservative');
                    aggMult = COACH_AGG_MULT[agg];
                }

                let minMileage = Number(base.min);
                let idealMileage = Math.round(base.ideal * aggMult.mileage);
                const maxMileage = Number(base.max);
                let minWeeks = Math.ceil(base.min_weeks * aggMult.weeks);
                let minFreq = Number(base.min_freq);

                const distKm = distanceKm[dist] || 10;
                const goalPaceSecPerKm = goalSec > 0 ? (goalSec / distKm) : 0;
                const tv = targVdot > 0 ? targVdot : initVdot;
                const effectiveVdot = Math.max(initVdot, tv);

                // === PACE & VDOT-AWARE PHYSIOLOGICAL ELEVATION ===
                if (dist === '5k' && (goalPaceSecPerKm > 0 || effectiveVdot > 0)) {
                    if ((goalPaceSecPerKm > 0 && goalPaceSecPerKm <= 222) || effectiveVdot >= 54) {
                        minMileage = Math.max(minMileage, 45);
                        idealMileage = agg === 'sharp' ? Math.max(idealMileage, 62) : Math.max(idealMileage, 55);
                        minFreq = Math.max(minFreq, 5);
                        minWeeks = Math.max(minWeeks, 10);
                    } else if ((goalPaceSecPerKm > 0 && goalPaceSecPerKm <= 240) || effectiveVdot >= 49) {
                        minMileage = Math.max(minMileage, 38);
                        idealMileage = agg === 'sharp' ? Math.max(idealMileage, 55) : Math.max(idealMileage, 48);
                        minFreq = Math.max(minFreq, 4);
                        minWeeks = Math.max(minWeeks, 8);
                    } else if ((goalPaceSecPerKm > 0 && goalPaceSecPerKm <= 270) || effectiveVdot >= 43) {
                        minMileage = Math.max(minMileage, 30);
                        idealMileage = agg === 'sharp' ? Math.max(idealMileage, 46) : Math.max(idealMileage, 40);
                        minFreq = Math.max(minFreq, 4);
                    }
                } else if (dist === '10k' && (goalPaceSecPerKm > 0 || effectiveVdot > 0)) {
                    if ((goalPaceSecPerKm > 0 && goalPaceSecPerKm <= 222) || effectiveVdot >= 54) {
                        minMileage = Math.max(minMileage, 48);
                        idealMileage = agg === 'sharp' ? Math.max(idealMileage, 65) : Math.max(idealMileage, 58);
                        minFreq = Math.max(minFreq, 5);
                        minWeeks = Math.max(minWeeks, 10);
                    } else if ((goalPaceSecPerKm > 0 && goalPaceSecPerKm <= 252) || effectiveVdot >= 48) {
                        minMileage = Math.max(minMileage, 40);
                        idealMileage = agg === 'sharp' ? Math.max(idealMileage, 55) : Math.max(idealMileage, 48);
                        minFreq = Math.max(minFreq, 4);
                        minWeeks = Math.max(minWeeks, 10);
                    }
                } else if (dist === '21k' && (goalPaceSecPerKm > 0 || effectiveVdot > 0)) {
                    if ((goalPaceSecPerKm > 0 && goalPaceSecPerKm <= 242) || effectiveVdot >= 54) {
                        minMileage = Math.max(minMileage, 60);
                        idealMileage = agg === 'sharp' ? Math.max(idealMileage, 80) : Math.max(idealMileage, 72);
                        minFreq = Math.max(minFreq, 5);
                        minWeeks = Math.max(minWeeks, 12);
                    } else if ((goalPaceSecPerKm > 0 && goalPaceSecPerKm <= 270) || effectiveVdot >= 47) {
                        minMileage = Math.max(minMileage, 50);
                        idealMileage = agg === 'sharp' ? Math.max(idealMileage, 65) : Math.max(idealMileage, 58);
                        minFreq = Math.max(minFreq, 5);
                        minWeeks = Math.max(minWeeks, 12);
                    }
                } else if (dist === '42k' && (goalPaceSecPerKm > 0 || effectiveVdot > 0)) {
                    if ((goalPaceSecPerKm > 0 && goalPaceSecPerKm <= 256) || effectiveVdot >= 54) {
                        minMileage = Math.max(minMileage, 75);
                        idealMileage = agg === 'sharp' ? Math.max(idealMileage, 100) : Math.max(idealMileage, 90);
                        minFreq = Math.max(minFreq, 5);
                        minWeeks = Math.max(minWeeks, 16);
                    } else if ((goalPaceSecPerKm > 0 && goalPaceSecPerKm <= 299) || effectiveVdot >= 46) {
                        minMileage = Math.max(minMileage, 62);
                        idealMileage = agg === 'sharp' ? Math.max(idealMileage, 82) : Math.max(idealMileage, 75);
                        minFreq = Math.max(minFreq, 5);
                        minWeeks = Math.max(minWeeks, 14);
                    }
                }

                if (injury !== 'none') {
                    minWeeks += 2;
                    idealMileage = Math.round(idealMileage * 0.95);
                }

                if (dist === '5k' && shortBlockReady.value) minWeeks = 6;
                const vdotRate = COACH_VDOT_RATE[level] ?? 0.45;
                const deltaVdot = Math.max(0, tv - initVdot);
                const requiredWeeksByVdot = vdotRate > 0 ? Math.ceil(deltaVdot / vdotRate) : 0;
                const finalRequiredWeeksByVdot = dist === '42k' ? Math.max(requiredWeeksByVdot, Math.ceil(minWeeks * 0.85)) : requiredWeeksByVdot;

                const violations = [];
                let score = 100;

                if (weeklyMileage > 0) {
                    if (weeklyMileage < minMileage) {
                        violations.push(`Beban latihan saat ini (${weeklyMileage} km/minggu) di bawah minimum fisiologis (${minMileage} km) untuk target ini.`);
                        score -= 35;
                    } else if (weeklyMileage > maxMileage) {
                        violations.push(`Beban latihan (${weeklyMileage} km) melebihi batas aman (${maxMileage} km) untuk level ${level}.`);
                        score -= 30;
                    } else if (weeklyMileage > idealMileage * 1.04) {
                        score -= 8;
                        violations.push('Beban latihan mendekati batas atas aman; pastikan recovery cukup.');
                    }
                }

                if (freq < minFreq) {
                    violations.push(`Frekuensi latih (${freq} hari/minggu) kurang dari minimum (${minFreq} hari) untuk target ini.`);
                    score -= 18;
                }
                if (weeks < minWeeks) {
                    violations.push(`Timeline persiapan (${weeks} pekan) kurang dari minimum (${minWeeks} pekan) untuk jarak target ini.`);
                    score -= 30;
                }
                if (finalRequiredWeeksByVdot > 0 && weeks < finalRequiredWeeksByVdot) {
                    const pct = initVdot > 0 ? Math.round((deltaVdot / initVdot) * 1000) / 10 : 0;
                    violations.push(`Peningkatan VDOT +${pct}% (${initVdot} → ${tv}) butuh ${finalRequiredWeeksByVdot} pekan dengan rate ${vdotRate}/minggu; ${weeks} pekan tersedia tidak cukup.`);
                    score -= 32;
                }

                score = Math.max(0, Math.min(100, Math.round(score)));

                let feasibility = 'FEASIBLE';
                let color = 'lime';
                let label = 'Realistis';

                if (weeklyMileage > 0 && weeklyMileage < minMileage * 0.85) {
                    feasibility = 'INFEASIBLE'; color = 'red'; label = 'Tidak Realistis';
                } else if (finalRequiredWeeksByVdot > 0 && weeks < finalRequiredWeeksByVdot * 0.8) {
                    feasibility = 'INFEASIBLE'; color = 'red'; label = 'Tidak Realistis';
                } else if (score >= 70) { feasibility = 'FEASIBLE'; color = 'lime'; label = 'Realistis'; }
                else if (score >= 40) { feasibility = 'AGGRESSIVE'; color = 'amber'; label = 'Agresif'; }
                else if (score >= 20) { feasibility = 'HIGH_RISK'; color = 'orange'; label = 'Risiko Tinggi'; }
                else { feasibility = 'INFEASIBLE'; color = 'red'; label = 'Tidak Realistis'; }

                const paceStr = goalSec > 0 ? formatDurationSec(Math.round(goalPaceSecPerKm)) : '-';
                const goalTimeStr = goalSec > 0 ? formatDurationSec(goalSec) : '-';
                const distLabel = String(dist || '10k').toUpperCase();

                const pctVdot = initVdot > 0 ? Math.round((deltaVdot / initVdot) * 1000) / 10 : 0;

                let reason = '';
                const isFastTarget = (dist === '5k' && minMileage >= 38)
                    || (dist === '10k' && minMileage >= 40)
                    || (dist === '21k' && minMileage >= 50)
                    || (dist === '42k' && minMileage >= 62);

                if (isFastTarget) {
                    reason = `Target ${distLabel} ${goalTimeStr} (${paceStr}/km termasuk kategori cepat / kompetitif) menuntut stimulus aerobik + adaptasi ambang laktat dan kapasitas mitokondria yang memadai. Minimum puncak mingguan = ${minMileage} km dengan frekuensi latih minimal ${minFreq} hari/minggu, idealnya ${idealMileage} km selama minimal ${minWeeks} pekan. `;
                } else {
                    reason = `Target ${distLabel} ${goalTimeStr} untuk level ${level} membutuhkan puncak beban ${minMileage}–${idealMileage} km/minggu. `;
                }
                if (weeklyMileage > 0) {
                    const ratio = minMileage > 0 ? Math.round((weeklyMileage / minMileage) * 100) : 0;
                    reason += `Beban Anda saat ini = ${weeklyMileage} km (${ratio}% dari minimum fisiologis). `;
                }
                if (deltaVdot > 0) {
                    reason += `Peningkatan VDOT ${initVdot} → ${tv} (+${pctVdot}%) pada rate ${vdotRate}/minggu membutuhkan minimal ${finalRequiredWeeksByVdot} pekan; timeline Anda ${weeks} pekan. `;
                    if (finalRequiredWeeksByVdot > weeks) {
                        reason += 'Risiko: beban stimulasi per pekan melebihi ambang adaptasi aman → risiko cedera > 60% (ITBS, shin splint, overload jantung). ';
                    }
                }
                if (feasibility === 'FEASIBLE' || feasibility === 'AGGRESSIVE') {
                    reason += 'Tetap menerapkan aturan 10% peningkatan mingguan + deload 20% setiap 4 minggu untuk menjaga keamanan. ';
                }
                if (violations.length) {
                    reason += 'Hal yang perlu diperbaiki: ' + violations.join(' ') + ' ';
                }
                reason = reason.trim();

                const options = [];
                const needsAdjust = ['AGGRESSIVE','HIGH_RISK','INFEASIBLE'].includes(feasibility);

                if (weeklyMileage < minMileage || needsAdjust) {
                    options.push({
                        id: 'apply_mileage',
                        label: 'Terapkan saran beban: ' + Math.round(idealMileage) + ' km peak',
                        apply: { weekly_mileage: Math.round(idealMileage) }
                    });
                }
                if (weeks < minWeeks || (finalRequiredWeeksByVdot > 0 && weeks < finalRequiredWeeksByVdot)) {
                    const targetWeeks = Math.max(minWeeks, finalRequiredWeeksByVdot + 2);
                    options.push({
                        id: 'extend_weeks',
                        label: 'Perpanjang timeline ke ' + targetWeeks + ' pekan',
                        apply: { extend_weeks: targetWeeks }
                    });
                }
                if (goalSec > 0) {
                    const goalMin = Math.floor(goalSec / 60);
                    if (dist === '10k' && goalMin <= 37) {
                        options.push({
                            id: 'ease_goal_42',
                            label: 'Ubah target finish menjadi 00:42:00 (4:12/km)',
                            apply: { goal_time_sec: 42 * 60 }
                        });
                    }
                    if (dist === '10k' && goalMin <= 40 && goalMin > 37) {
                        options.push({
                            id: 'ease_goal_45',
                            label: 'Ubah target finish menjadi 00:45:00 (4:30/km)',
                            apply: { goal_time_sec: 45 * 60 }
                        });
                    }
                    if (dist === '42k' && minWeeks > 16) {
                        options.push({
                            id: 'ease_goal_fm345',
                            label: 'Turunkan target Marathon menjadi 03:45:00 (5:20/km)',
                            apply: { goal_time_sec: (3 * 3600) + (45 * 60) }
                        });
                    }
                    if (dist === '21k' && minWeeks > 14) {
                        options.push({
                            id: 'ease_goal_hm145',
                            label: 'Turunkan target Half-Marathon menjadi 01:45:00 (4:58/km)',
                            apply: { goal_time_sec: (1 * 3600) + (45 * 60) }
                        });
                    }
                }
                if (weeklyMileage >= idealMileage && weeks >= minWeeks) {
                    options.push({
                        id: 'conservative_mode',
                        label: 'Pilih mode konservatif (beban -10%) untuk mengurangi risiko cedera',
                        apply: { aggressiveness: 'conservative' }
                    });
                }

                return {
                    feasibility, score,
                    min_required_peak_mileage: Math.round(minMileage),
                    ideal_peak_mileage: Math.round(idealMileage),
                    max_safe_peak_mileage: Math.round(maxMileage),
                    min_weeks: minWeeks,
                    max_weeks: Math.ceil(minWeeks * 2.2),
                    min_frequency: minFreq,
                    color, label, reason, options,
                    vdot_rate_per_week: vdotRate,
                    required_weeks_by_vdot: finalRequiredWeeksByVdot,
                    violations,
                    goal_pace_str: paceStr,
                    goal_time_str: goalTimeStr,
                };
            };

            const coachAssessment = computed(() => computeCoachAssessment());
            const idealMileage = computed(() => {
                return Math.round(coachAssessment.value?.ideal_peak_mileage || 40);
            });


            const applyChipOption = (opt) => {
                if (!opt || !opt.apply) return;
                const ovr = opt.apply || {};
                if (Number.isFinite(ovr.weekly_mileage)) {
                    preferences.cap = Math.round(Number(ovr.weekly_mileage));
                    form.weekly_mileage = preferences.cap;
                }
                if (Number.isFinite(ovr.goal_time_sec)) {
                    const sec = Math.max(0, Math.round(Number(ovr.goal_time_sec)));
                    userEditedGoal.value = false; // clear flag karena user explicitly accept saran 1-klik
                    isAutoTerkiniGoal = true;
                    try {
                        goal_hours.value = Math.floor(sec / 3600);
                        goal_minutes.value = Math.floor((sec % 3600) / 60);
                        goal_seconds.value = sec % 60;
                    } finally {
                        isAutoTerkiniGoal = false;
                    }
                    _dbgPushGoal('applyChipOption_goal', `applied_sec=${sec} hms=${goal_hours.value}:${goal_minutes.value}:${goal_seconds.value}`);
                }
                if (Number.isFinite(ovr.extend_weeks) && form.start_date) {
                    const start = new Date(form.start_date);
                    if (!Number.isNaN(start.getTime())) {
                        const weeks = Math.max(8, Math.min(24, Number(ovr.extend_weeks)));
                        const target = new Date(start.getTime() + (weeks * 7 - 1) * 24 * 60 * 60 * 1000);
                        userEditedTargetDate.value = true;
                        form.target_date = target.toISOString().split('T')[0];
                    }
                }
                if (ovr.aggressiveness && COACH_AGG_MULT[ovr.aggressiveness]) {
                    formAggressiveness.value = ovr.aggressiveness;
                }
                showNotification('Parameter disesuaikan sesuai saran pelatih.', 'success');
            };

            const recommendMileage = () => {
                const val = Math.round(coachAssessment.value.ideal_peak_mileage || idealMileage.value);
                form.weekly_mileage = val;
                highlightMileage.value = true;
                setTimeout(() => { highlightMileage.value = false; }, 1500);
            };

            const getRatioForDistance = (distanceKey, vdot) => {
                const ratios = {
                    '5k': 0.957,
                    '10k': 0.915,
                    '21k': 0.865,
                    '42k': 0.815,
                    'cooper12': 0.99,
                    'balke15': 0.95
                };
                const base = ratios[distanceKey] ?? 0.957;
                return base + (vdot - 50) * 0.0005;
            };

            const vvo2FromVDOT = (vdot) => {
                const a = 0.000104;
                const b = 0.182258;
                const c = -4.6 - vdot;
                return (-b + Math.sqrt(b * b - 4 * a * c)) / (2 * a);
            };

            const calculateVDOTFromPerformance = (distanceKey, totalSeconds, isGoal = false) => {
                let distMeters = distanceMeters[distanceKey];

                if (!isGoal && (distanceKey === 'cooper12' || distanceKey === 'balke15')) {
                    distMeters = Number(pb_distance_meters.value) || (distanceKey === 'balke15' ? 3000 : 2400);
                    totalSeconds = (distanceKey === 'balke15') ? 900 : 720;
                }

                if (!totalSeconds || totalSeconds < 300) return 0;
                if (!distMeters || distMeters <= 0) return 0;

                const velocityMin = (distMeters / totalSeconds) * 60;
                let vdot = 50;
                for (let i = 0; i < 5; i++) {
                    const ratio = Math.max(0.01, getRatioForDistance(distanceKey, vdot));
                    const vvo2max = velocityMin / ratio;
                    const newVdot = -4.6 + 0.182258 * vvo2max + 0.000104 * vvo2max * vvo2max;
                    if (Math.abs(newVdot - vdot) < 0.01) {
                        vdot = newVdot;
                        break;
                    }
                    vdot = newVdot;
                }
                return Math.max(10, Math.min(85, Number(vdot.toFixed(4))));
            };

            const predictRaceTimeSeconds = (vdot, distanceKey) => {
                if (!vdot || vdot <= 0) return 0;
                const distMeters = distanceMeters[distanceKey];
                if (!distMeters) return 0;
                const vvo2max = vvo2FromVDOT(vdot);
                const ratio = getRatioForDistance(distanceKey, vdot);
                const velocity = vvo2max * ratio;
                if (!velocity || velocity <= 0) return 0;
                return Math.round((distMeters / velocity) * 60);
            };

            // #region hero-vdot-calculator (implementation: callables dipindahkan SETELAH semua helper distance/VDOT/predict di atas agar tdk kena TDZ)
            const heroClearTarget = () => {
                isAutoTerkiniHeroTarget = true;
                try {
                    heroTargetH.value = 0;
                    heroTargetM.value = 0;
                    heroTargetS.value = 0;
                } finally {
                    isAutoTerkiniHeroTarget = false;
                }
                heroTargetManualEdited.value = true;
                heroVdotCalculated.value = false;
            };

            const heroComputeRealisticTargetSeconds = (currentVdot, tDistKey, weeks) => {
                if (!currentVdot || currentVdot <= 0) return 0;
                const ratePerWeek = currentVdot >= 48 ? 0.45 : (currentVdot >= 38 ? 0.50 : 0.40);
                const maxCyclePct = currentVdot >= 48 ? 0.06 : (currentVdot >= 38 ? 0.07 : 0.08);
                const scale = Math.min(1.2, Math.max(0.5, weeks / 12));
                const targetGainPct = Math.min(maxCyclePct, 0.05 * scale);
                const maxGainByRate = ratePerWeek * weeks * 0.75;
                const realisticTargetVdot = Math.min(85, Math.min(currentVdot * (1 + targetGainPct), currentVdot + maxGainByRate));
                return Math.round(predictRaceTimeSeconds(realisticTargetVdot, tDistKey));
            };

            const heroAutoSetTarget = (force = false) => {
                if (!force && heroTargetManualEdited.value) return;
                const distKey = String(heroVdotDistance.value || '5k').toLowerCase();
                const h = Math.max(0, Math.round(Number(heroVdotH.value) || 0));
                const m = Math.max(0, Math.min(59, Math.round(Number(heroVdotM.value) || 0)));
                const s = Math.max(0, Math.min(59, Math.round(Number(heroVdotS.value) || 0)));
                const sec = h * 3600 + m * 60 + s;
                if (sec < 300) return;

                const currentVdot = Math.max(15, Math.min(85, calculateVDOTFromPerformance(distKey, sec)));
                const tDistKey = String(heroTargetDistance.value || distKey).toLowerCase();
                const weeks = Math.max(heroTargetDistance.value === '5k' ? 6 : 8, Math.min(24, Number(heroTargetWeeks.value) || 12));
                const targetSec = heroComputeRealisticTargetSeconds(currentVdot, tDistKey, weeks);
                if (targetSec >= 300) {
                    isAutoTerkiniHeroTarget = true;
                    try {
                        heroTargetH.value = Math.floor(targetSec / 3600);
                        heroTargetM.value = Math.floor((targetSec % 3600) / 60);
                        heroTargetS.value = targetSec % 60;
                    } finally {
                        isAutoTerkiniHeroTarget = false;
                    }
                    if (force) {
                        heroTargetManualEdited.value = false;
                    }
                }
            };

            watch(heroVdotDistance, (newDist, oldDist) => {
                if (newDist === oldDist) return;
                const preset = DEFAULT_PB_PRESETS[newDist] || DEFAULT_PB_PRESETS['5k'];
                isAutoTerkiniHeroPb = true;
                try {
                    heroVdotH.value = preset.h;
                    heroVdotM.value = preset.m;
                    heroVdotS.value = preset.s;
                } finally {
                    isAutoTerkiniHeroPb = false;
                }
                heroTargetDistTouched.value = false;
                heroTargetDistance.value = newDist;
                heroTargetManualEdited.value = false;
                heroAutoSetTarget(true);
            });

            watch([heroVdotH, heroVdotM, heroVdotS, heroTargetDistance, heroTargetWeeks], () => {
                if (isAutoTerkiniHeroPb) return;
                heroAutoSetTarget(false);
            });

            const heroApplyRealisticTarget = () => {
                if (!heroTargetStatus.safeSec || heroTargetStatus.safeSec < 300) return;
                const total = Math.round(heroTargetStatus.safeSec);
                isAutoTerkiniHeroTarget = true;
                try {
                    heroTargetH.value = Math.floor(total / 3600);
                    heroTargetM.value = Math.floor((total % 3600) / 60);
                    heroTargetS.value = total % 60;
                } finally {
                    isAutoTerkiniHeroTarget = false;
                }
                heroTargetManualEdited.value = false;
                heroCalculateVdot();
            };

            const heroApplyRealisticAndWizard = () => {
                heroApplyRealisticTarget();
                if (heroTargetStatus.status !== 'rejected') {
                    heroApplyToWizard();
                }
            };

            const heroCalculateVdot = () => {
                const distKey = String(heroVdotDistance.value || '5k').toLowerCase();
                const dm = distanceMeters[distKey] || 5000;
                const h = Math.max(0, Math.round(Number(heroVdotH.value) || 0));
                const m = Math.max(0, Math.min(59, Math.round(Number(heroVdotM.value) || 0)));
                const s = Math.max(0, Math.min(59, Math.round(Number(heroVdotS.value) || 0)));
                const sec = h * 3600 + m * 60 + s;
                if (sec < 300) {
                    showNotification('Masukkan waktu PB yang valid (minimal 5 menit).', 'error');
                    return;
                }
                heroVdotCompute.pbSec = sec;
                const currentVdot = Math.max(15, Math.min(85, calculateVDOTFromPerformance(distKey, sec)));

                // Check optional Target Waktu Lomba
                const th = Math.max(0, Math.round(Number(heroTargetH.value) || 0));
                const tm = Math.max(0, Math.min(59, Math.round(Number(heroTargetM.value) || 0)));
                const ts = Math.max(0, Math.min(59, Math.round(Number(heroTargetS.value) || 0)));
                const targetSec = th * 3600 + tm * 60 + ts;
                const tDistKey = String(heroTargetDistance.value || distKey).toLowerCase();
                const weeks = Math.max(heroTargetDistance.value === '5k' ? 6 : 8, Math.min(24, Number(heroTargetWeeks.value) || 12));

                let activeVdot = currentVdot;

                if (targetSec > 0) {
                    if (targetSec < 300) {
                        showNotification('Masukkan target waktu yang valid (minimal 5 menit).', 'error');
                        return;
                    }
                    const targetVdot = Math.max(15, Math.min(85, calculateVDOTFromPerformance(tDistKey, targetSec, true)));
                    const delta = targetVdot - currentVdot;
                    const pctJump = currentVdot > 0 ? (delta / currentVdot) * 100 : 0;
                    const ratePerWeek = currentVdot >= 48 ? 0.45 : (currentVdot >= 38 ? 0.50 : 0.40);
                    const maxCyclePct = currentVdot >= 48 ? 0.08 : (currentVdot >= 38 ? 0.09 : 0.10);
                    const maxByRate = ratePerWeek * weeks;
                    const safeVdot = delta > 0
                        ? Math.min(currentVdot * (1 + maxCyclePct), currentVdot + maxByRate)
                        : currentVdot;
                    const safeSec = predictRaceTimeSeconds(safeVdot, tDistKey);
                    const estimatedWeeksNeeded = delta > 0 ? Math.ceil(delta / ratePerWeek) : 0;

                    heroTargetStatus.hasTarget = true;
                    heroTargetStatus.currentVdot = currentVdot;
                    heroTargetStatus.targetVdot = targetVdot;
                    heroTargetStatus.vdotDelta = delta;
                    heroTargetStatus.pctJump = pctJump;
                    heroTargetStatus.estimatedWeeksNeeded = estimatedWeeksNeeded;
                    heroTargetStatus.safeVdot = safeVdot;
                    heroTargetStatus.safeSec = safeSec;
                    heroTargetStatus.safeTimeFormatted = heroFormatDur(safeSec);
                    heroTargetStatus.targetSec = targetSec;

                    if (delta > 0 && (pctJump > 10 || delta > maxByRate * 1.35)) {
                        heroTargetStatus.status = 'rejected';
                        heroTargetStatus.effectiveVdot = currentVdot;
                        heroTargetStatus.reason = `Dari PB ${distKey.toUpperCase()} ${heroFormatDur(sec)} (VDOT ${currentVdot.toFixed(1)}), target ${tDistKey.toUpperCase()} ${heroFormatDur(targetSec)} membutuhkan VDOT ${targetVdot.toFixed(1)} (lonjakan +${delta.toFixed(1)} VDOT / +${pctJump.toFixed(1)}%). Untuk satu siklus ${weeks} minggu, batas aman fisiologis maksimal sekitar +${Math.min(maxCyclePct * 100, (maxByRate / currentVdot) * 100).toFixed(1)}%; target Anda idealnya dicapai bertahap dalam ~${estimatedWeeksNeeded} minggu.`;
                        activeVdot = currentVdot;
                    } else if (delta > maxByRate) {
                        heroTargetStatus.status = 'caution';
                        heroTargetStatus.effectiveVdot = safeVdot;
                        heroTargetStatus.reason = `Lonjakan +${delta.toFixed(1)} VDOT (${pctJump.toFixed(1)}%) masih memungkinkan tetapi cukup agresif untuk ${weeks} minggu (ideal ~${estimatedWeeksNeeded} minggu). Pace latihan mengacu pada kemampuan saat ini.`;
                        activeVdot = safeVdot;
                    } else {
                        heroTargetStatus.status = 'realistic';
                        heroTargetStatus.effectiveVdot = delta > 0 ? targetVdot : currentVdot;
                        heroTargetStatus.reason = delta > 0
                            ? `Kenaikan +${delta.toFixed(1)} VDOT (+${pctJump.toFixed(1)}%) berada dalam laju adaptasi sehat (${ratePerWeek} VDOT/minggu) untuk persiapan ${weeks} minggu.`
                            : `Target sudah berada dalam jangkauan VDOT saat ini (${currentVdot.toFixed(1)}). Fokus pada konsistensi volume dan strategi race day.`;
                        activeVdot = heroTargetStatus.effectiveVdot;
                    }
                } else {
                    heroTargetStatus.hasTarget = false;
                    heroTargetStatus.status = 'none';
                    heroTargetStatus.currentVdot = currentVdot;
                    heroTargetStatus.targetVdot = currentVdot;
                    heroTargetStatus.effectiveVdot = currentVdot;
                    heroTargetStatus.reason = '';
                }

                heroVdotCompute.vdot = Math.round(activeVdot * 100) / 100;
                const vvo2max = vvo2FromVDOT(activeVdot);
                if (vvo2max > 0) {
                    // Formula Jack Daniels: kecepatan v = vVO2max * ratio (m/min)
                    // Pace dalam menit per kilometer (min/km) = 1000m / kecepatan (m/min)
                    heroVdotCompute.easy_high = 1000 / (vvo2max * 0.72);
                    heroVdotCompute.easy_low = 1000 / (vvo2max * 0.66);
                    heroVdotCompute.marathon = 1000 / (vvo2max * 0.82);
                    heroVdotCompute.tempo = 1000 / (vvo2max * 0.88);
                    heroVdotCompute.threshold = 1000 / (vvo2max * 0.88);
                    heroVdotCompute.interval = 1000 / (vvo2max * 0.97);
                    heroVdotCompute.interval_400 = Math.round((400 / (vvo2max * 0.97)) * 60);
                    heroVdotCompute.repetition = 1000 / (vvo2max * 1.05);
                    heroVdotCompute.repetition_400 = Math.round((400 / (vvo2max * 1.05)) * 60);
                }
                heroVdotCompute.r_5k = predictRaceTimeSeconds(activeVdot, '5k');
                heroVdotCompute.r_10k = predictRaceTimeSeconds(activeVdot, '10k');
                heroVdotCompute.r_21k = predictRaceTimeSeconds(activeVdot, '21k');
                heroVdotCompute.r_42k = predictRaceTimeSeconds(activeVdot, '42k');
                heroVdotCalculated.value = true;
                heroVdotTab.value = 'paces';
            };
            const heroApplyToWizard = () => {
                const distKey = String(heroVdotDistance.value || '5k').toLowerCase();
                const dm = distanceMeters[distKey] || 5000;
                const h = Math.max(0, Math.round(Number(heroVdotH.value) || 0));
                const m = Math.max(0, Math.min(59, Math.round(Number(heroVdotM.value) || 0)));
                const s = Math.max(0, Math.min(59, Math.round(Number(heroVdotS.value) || 0)));
                const sec = h * 3600 + m * 60 + s;
                if (sec < 300) {
                    showNotification('Masukkan waktu PB yang valid sebelum lanjut ke wizard.', 'error');
                    return;
                }
                if (heroTargetStatus.hasTarget && heroTargetStatus.status === 'rejected') {
                    showNotification('Target terlalu ekstrem dan ditolak. Gunakan target aman yang disarankan terlebih dahulu.', 'error');
                    return;
                }
                form.pb_distance = distKey;
                if (distKey === 'cooper12' || distKey === 'balke15') {
                    pb_distance_meters.value = dm;
                } else {
                    pb_hours.value = h;
                    pb_minutes.value = m;
                    pb_seconds.value = s;
                }
                userEditedPb.value = true;

                const th = Math.max(0, Math.round(Number(heroTargetH.value) || 0));
                const tm = Math.max(0, Math.min(59, Math.round(Number(heroTargetM.value) || 0)));
                const ts = Math.max(0, Math.min(59, Math.round(Number(heroTargetS.value) || 0)));
                const tSec = th * 3600 + tm * 60 + ts;

                if (tSec >= 300) {
                    form.target_distance = String(heroTargetDistance.value || distKey).toLowerCase();
                    goal_hours.value = th;
                    goal_minutes.value = tm;
                    goal_seconds.value = ts;
                    userEditedGoal.value = true;
                } else {
                    userEditedGoal.value = false;
                    form.target_distance = distKey;
                }

                if (form.start_date && form.target_distance === heroTargetDistance.value) {
                    const end = new Date(form.start_date);
                    end.setUTCDate(end.getUTCDate() + heroTargetWeeks.value * 7 - 1);
                    form.target_date = end.toISOString().slice(0, 10);
                    userEditedTargetDate.value = true;
                }
                isWizardOpen.value = true;
                wizardStep.value = 1;
                step.value = 1;
                setTimeout(() => {
                    const el = document.getElementById('tool-container');
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 90);
                showNotification('Data kalkulator disinkronkan ke Wizard Step 1.', 'success');
            };
            // #endregion

            const weeksUntilRace = computed(() => {
                if (!form.target_date) return 12;
                const target = new Date(form.target_date);
                if (Number.isNaN(target.getTime())) return 12;

                let start = Date.now();
                if (form.start_date) {
                    const parsedStart = new Date(form.start_date);
                    if (!Number.isNaN(parsedStart.getTime())) {
                        start = parsedStart.getTime();
                    }
                }

                const diffDays = Math.ceil((target.getTime() - start) / (1000 * 60 * 60 * 24));
                const weeks = Math.ceil((diffDays + 1) / 7);
                return Math.min(24, Math.max(6, weeks || 12));
            });

            const raw_vdot = computed(() => {
                if (form.pb_distance === 'cooper12' || form.pb_distance === 'balke15') {
                    if (!pb_distance_meters.value || pb_distance_meters.value < 500) return null;
                    const sec = form.pb_distance === 'balke15' ? 900 : 720;
                    return calculateVDOTFromPerformance(form.pb_distance, sec);
                }
                const h = Number(pb_hours.value) || 0;
                const m = Number(pb_minutes.value) || 0;
                const s = Number(pb_seconds.value) || 0;
                const totalSec = (h * 3600) + (m * 60) + s;
                if (!totalSec || totalSec < 300) return null;
                return calculateVDOTFromPerformance(form.pb_distance, totalSec);
            });

            const current_vdot = computed(() => {
                const raw = raw_vdot.value;
                if (!raw || raw <= 0) return null;
                const factor = comebackVdotFactor.value;
                return factor < 1.0 ? Math.max(15, Number((raw * factor).toFixed(4))) : raw;
            });

            const target_vdot = computed(() => {
                const h = Number(goal_hours.value) || 0;
                const m = Number(goal_minutes.value) || 0;
                const s = Number(goal_seconds.value) || 0;
                const totalSec = (h * 3600) + (m * 60) + s;
                if (!totalSec || totalSec < 300) return null;
                return calculateVDOTFromPerformance(form.target_distance, totalSec, true);
            });

            const recommendedImprovementPercent = computed(() => {
                const base = {
                    '5k': 0.06,
                    '10k': 0.05,
                    '21k': 0.04,
                    '42k': 0.03,
                    'cooper12': 0.07,
                    'balke15': 0.06
                };
                const levelFactor = {
                    'beginner': 0.85,
                    'intermediate': 1,
                    'advanced': 1.1
                };
                const basePct = base[form.target_distance] ?? 0.04;
                const scale = Math.min(1.2, Math.max(0.4, weeksUntilRace.value / 16));
                const pct = basePct * scale * (levelFactor[form.runner_level] ?? 1);
                return Math.min(0.08, Math.max(0.015, pct));
            });

            const recommendedTargetVdot = computed(() => {
                const cv = current_vdot.value;
                if (!cv || cv <= 0) return 0;
                const target = cv * (1 + recommendedImprovementPercent.value);
                return Math.min(target, cv + 3.0);
            });

            const suggestGoalTime = (force = false) => {
                const cv = current_vdot.value;
                if (!cv || cv <= 0) return;
                if (!force && userEditedGoal.value) {
                    _dbgPushGoal('suggestGoalTime_skip_userEditedGoal_guard', `force=${force} g_hms=${goal_hours.value}:${goal_minutes.value}:${goal_seconds.value}`);
                    return;
                }
                // Maintenance case: jika user menginginkan target LEBIH LAMBAT dari PB (target VDOT < current VDOT),
                // JANGAN paksa +3 VDOT; cukup rekomendasikan waktu setara PB atau sedikit lebih lambat 3%
                const currentPredSec = predictRaceTimeSeconds(cv, form.target_distance);
                let targetVdotFinal = recommendedTargetVdot.value;
                let predictedSeconds = predictRaceTimeSeconds(targetVdotFinal, form.target_distance);
                if (currentPredSec > 0 && predictedSeconds > 0 && predictedSeconds < (currentPredSec * 0.96)) {
                    // Jika user ingin target SANGAT AGRESIF (≥4% lebih cepat dari PB), berikan clamp lembut:
                    // min 2% lebih cepat saja untuk default rekomendasi awal, user boleh ubah manual
                    const safeFloor = Math.max(currentPredSec * 0.97, predictedSeconds);
                    const safeVDotFloorApprox = targetVdotFinal;
                    predictedSeconds = Math.round(safeFloor);
                }
                if (predictedSeconds > 0) {
                    const oldH = goal_hours.value;
                    const oldM = goal_minutes.value;
                    const oldS = goal_seconds.value;
                    isAutoTerkiniGoal = true;
                    try {
                        goal_hours.value = Math.floor(predictedSeconds / 3600);
                        goal_minutes.value = Math.floor((predictedSeconds % 3600) / 60);
                        goal_seconds.value = Math.floor(predictedSeconds % 60);
                    } finally {
                        isAutoTerkiniGoal = false;
                    }
                    _debugSuggestOverwrites.value += 1;
                    _dbgPushGoal('suggestGoalTime_applied', `force=${force} old=${oldH}:${oldM}:${oldS} new=${goal_hours.value}:${goal_minutes.value}:${goal_seconds.value} targetVdot=${Math.round(targetVdotFinal*100)/100} cv=${Math.round(cv*100)/100} predSec=${predictedSeconds}`);
                }
            };

            const openDatePicker = (event) => {
                try {
                    if (event && event.target && typeof event.target.showPicker === 'function') {
                        event.target.showPicker();
                    }
                } catch (e) {}
            };

            const onPbDistanceChange = () => {
                const dist = String(form.pb_distance || '5k').toLowerCase();
                pb_distance_meters.value = null;
                pb_hours.value = 0;
                pb_minutes.value = null;
                pb_seconds.value = 0;
                userEditedPb.value = false;
                if (['5k', '10k', '21k', '42k', 'cooper12'].includes(dist)) {
                    form.target_distance = dist;
                } else {
                    form.target_distance = '5k';
                }
                recommendMileage();
                if (!userEditedTargetDate.value) applyRecommendedTargetDate();
                userEditedGoal.value = false;
                setTimeout(() => suggestGoalTime(true), 0);
            };

            const onTargetDistanceChange = () => {
                recommendMileage();
                if (!userEditedTargetDate.value) applyRecommendedTargetDate();
                userEditedGoal.value = false;
                suggestGoalTime(true);
            };

            const onRunnerLevelChange = () => {
                recommendMileage();
            };

            const recalculateRecommendedGoalTime = () => {
                userEditedGoal.value = false;
                suggestGoalTime(true);
            };

            const onToggleCombinePlyometric = () => {
                if (form.combine_plyometric) {
                    form.strength_type = 'hybrid';
                } else if (form.strength_type === 'hybrid') {
                    form.strength_type = 'bodyweight';
                }
            };

            const onStrengthTypeChange = () => {
                if (form.strength_type === 'hybrid') {
                    form.combine_plyometric = true;
                } else {
                    form.combine_plyometric = false;
                }
            };

            const recommendedDurationWeeksMap = {
                '5k': 10,
                '10k': 12,
                '21k': 14,
                '42k': 16,
                'cooper12': 8,
                'balke15': 8
            };

            const recommendedWeeks = computed(() => {
                if (shortBlockReady.value && (target_vdot.value || 0) - (current_vdot.value || 0) <= 2) return 6;
                if (form.target_distance === '5k' && !isComebackMode.value && current_vdot.value >= 42) return 8;
                return recommendedDurationWeeksMap[form.target_distance] || 12;
            });

            const recommendedTargetDate = computed(() => {
                if (!form.start_date) return '';
                const startDateObj = new Date(form.start_date);
                if (isNaN(startDateObj.getTime())) return '';
                
                const recWeeks = recommendedWeeks.value;
                const targetDateObj = new Date(startDateObj.getTime() + (recWeeks * 7 - 1) * 24 * 60 * 60 * 1000);
                
                const year = targetDateObj.getFullYear();
                const month = String(targetDateObj.getMonth() + 1).padStart(2, '0');
                const day = String(targetDateObj.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            });

            const applyRecommendedTargetDate = () => {
                if (recommendedTargetDate.value) {
                    form.target_date = recommendedTargetDate.value;
                }
            };

            watch(recommendedWeeks, () => {
                if (!userEditedTargetDate.value) applyRecommendedTargetDate();
            });

            const autoDetermineRunnerLevel = (vdot) => {
                if (!vdot || vdot <= 0) return 'intermediate';
                if (vdot < 40) return 'beginner';
                if (vdot < 55) return 'intermediate';
                return 'advanced';
            };

            watch(current_vdot, (newVdot, oldVdot) => {
                if (newVdot && newVdot > 0) {
                    form.runner_level = autoDetermineRunnerLevel(newVdot);
                    suggestGoalTime(false); // HANYA auto-apply jika user BELUM pernah edit goal manual
                    recommendMileage();
                    _dbgPushGoal('watch_current_vdot', `new=${Math.round(newVdot*100)/100} old=${oldVdot ? Math.round(oldVdot*100)/100 : 'null'} userEditedGoal=${userEditedGoal.value}`);
                }
            });

            watch([() => form.start_date, () => form.target_distance], ([newStartDate, newDist], [oldStartDate, oldDist]) => {
                if (recommendedTargetDate.value && (!form.target_date || !userEditedTargetDate.value)) {
                    applyRecommendedTargetDate();
                }
                if (newDist && newDist !== oldDist) {
                    onTargetDistanceChange();
                }
            });

            // Snapshot review computed labels
            const formatPbDisplay = computed(() => {
                if (form.pb_distance === 'cooper12') {
                    return `${pb_distance_meters.value || 0}m (Cooper 12 Menit)`;
                }
                if (form.pb_distance === 'balke15') {
                    return `${pb_distance_meters.value || 0}m (Balke 15 Menit)`;
                }
                const h = String(pb_hours.value || 0).padStart(2, '0');
                const m = String(pb_minutes.value || 0).padStart(2, '0');
                const s = String(pb_seconds.value || 0).padStart(2, '0');
                return `${form.pb_distance.toUpperCase()} (${h}:${m}:${s})`;
            });

            const formatGoalTimeDisplay = computed(() => {
                const h = String(goal_hours.value || 0).padStart(2, '0');
                const m = String(goal_minutes.value || 0).padStart(2, '0');
                const s = String(goal_seconds.value || 0).padStart(2, '0');
                return `${h}:${m}:${s}`;
            });

            const calculatedDurationWeeks = computed(() => {
                if (!form.start_date || !form.target_date) return recommendedWeeks.value || 8;
                const d1 = new Date(form.start_date);
                const d2 = new Date(form.target_date);
                const diff = Math.round((d2 - d1) / (1000 * 60 * 60 * 24));
                return Math.max(1, Math.ceil((diff + 1) / 7));
            });

            // Wizard Step Navigation
            const goToWizardStep = (n) => {
                if (loading.value && n === 4) return;
                if (n === 4 && wizardStep.value !== 4) return generateProgram();
                if (n >= 1 && n <= 4) {
                    wizardStep.value = n;
                    const el = document.getElementById('wizard-container');
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            };

            const nextWizardStep = () => {
                if (wizardStep.value === 1) {
                    if (form.pb_distance === 'cooper12' || form.pb_distance === 'balke15') {
                        if (!pb_distance_meters.value || pb_distance_meters.value < 500) {
                            showNotification('Masukkan jarak hasil tes minimal 500 meter.', 'error');
                            return;
                        }
                    } else {
                        const h = Number(pb_hours.value) || 0;
                        const m = Number(pb_minutes.value) || 0;
                        const s = Number(pb_seconds.value) || 0;
                        const totalSec = (h * 3600) + (m * 60) + s;
                        if (!totalSec || totalSec < 300) {
                            showNotification('Masukkan waktu tempuh PB minimal 5 menit.', 'error');
                            return;
                        }
                    }
                    if (!checkReadiness()) return;
                    wizardStep.value = 2;
                } else if (wizardStep.value === 2) {
                    if (!form.start_date || !form.target_date) {
                        showNotification('Tentukan tanggal mulai dan tanggal race / target.', 'error');
                        return;
                    }
                    if (new Date(form.target_date) <= new Date(form.start_date)) {
                        showNotification('Tanggal race harus setelah tanggal mulai latihan.', 'error');
                        return;
                    }
                    if (calculatedDurationWeeks.value > 24 || (new Date(form.target_date) - new Date(form.start_date)) / 86400000 < (form.target_distance === '5k' ? 41 : 55)) {
                        showNotification('Pilih 8-24 pekan, atau minimal 6 pekan untuk 5K terlatih.', 'error');
                        return;
                    }
                    const gh = Number(goal_hours.value) || 0;
                    const gm = Number(goal_minutes.value) || 0;
                    const gs = Number(goal_seconds.value) || 0;
                    const goalSec = (gh * 3600) + (gm * 60) + gs;
                    if (!goalSec || goalSec < 300) {
                        showNotification('Tentukan target waktu finish yang valid.', 'error');
                        return;
                    }
                    wizardStep.value = 3;
                } else if (wizardStep.value === 3) {
                    return generateProgram();
                }
                const el = document.getElementById('wizard-container');
                if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            };

            const prevWizardStep = () => {
                if (wizardStep.value > 1) {
                    wizardStep.value--;
                    const el = document.getElementById('wizard-container');
                    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            };

            // LocalStorage Persistence
            const STORAGE_KEY = 'ruanglari_vdot_form_v2';

            const saveFormDraft = () => {
                try {
                    const payload = {
                        userEditedTargetDate: userEditedTargetDate.value,
                        form: { ...form },
                        pb_hours: pb_hours.value,
                        pb_minutes: pb_minutes.value,
                        pb_seconds: pb_seconds.value,
                        pb_distance_meters: pb_distance_meters.value,
                        goal_hours: goal_hours.value,
                        goal_minutes: goal_minutes.value,
                        goal_seconds: goal_seconds.value,
                        saved_at: Date.now()
                    };
                    localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
                    const d = new Date();
                    lastSavedTime.value = d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                } catch (e) {}
            };

            const loadFormDraft = () => {
                try {
                    const raw = localStorage.getItem(STORAGE_KEY);
                    if (!raw) return false;
                    const data = JSON.parse(raw);
                    if (data && data.form) {
                        Object.assign(form, data.form);
                        userEditedTargetDate.value = data.userEditedTargetDate ?? !!data.form.target_date;
                        form.height_cm = form.weight_kg = null;
                        form.frequency = Math.min(6, Math.max(3, Number(form.frequency) || 4));
                        if (form.combine_plyometric === undefined) {
                            form.combine_plyometric = (form.strength_type === 'hybrid');
                        }
                        if (form.start_date) {
                            const parsed = new Date(form.start_date);
                            const todayZero = new Date();
                            todayZero.setHours(0, 0, 0, 0);
                            if (!isNaN(parsed.getTime()) && parsed < todayZero) {
                                form.start_date = defaultStartMondayStr;
                                applyRecommendedTargetDate();
                            }
                        }
                        if (data.pb_hours !== undefined) pb_hours.value = data.pb_hours;
                        if (data.pb_minutes !== undefined) pb_minutes.value = data.pb_minutes;
                        if (data.pb_seconds !== undefined) pb_seconds.value = data.pb_seconds;
                        if (data.pb_distance_meters !== undefined) pb_distance_meters.value = data.pb_distance_meters;
                        if (data.goal_hours !== undefined) goal_hours.value = data.goal_hours;
                        if (data.goal_minutes !== undefined) goal_minutes.value = data.goal_minutes;
                        if (data.goal_seconds !== undefined) goal_seconds.value = data.goal_seconds;
                        // Recheck readiness on every visit.
                        wizardStep.value = 1;
                        if (data.saved_at) {
                            const d = new Date(data.saved_at);
                            lastSavedTime.value = d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' });
                        }
                        return true;
                    }
                } catch (e) {}
                return false;
            };

            const resetFormDraft = () => {
                Object.assign(screening, blankScreen());
                Object.assign(preferences, coachDefaults());
                averageKm.value = null;
                consistentWeeks.value = false;
                manualDetail.value = editHistory.value = false;
                if (stravaScreening.has_data) applyStravaScreening(true);
                result.value = null;
                try {
                    localStorage.removeItem(STORAGE_KEY);
                } catch (e) {}
                wizardStep.value = 1;
                lastSavedTime.value = '';
                pb_hours.value = 0;
                pb_minutes.value = null;
                pb_seconds.value = 0;
                pb_distance_meters.value = null;
                goal_hours.value = null;
                goal_minutes.value = null;
                goal_seconds.value = null;
                userEditedGoal.value = false;
                userEditedTargetDate.value = false;
                form.pb_distance = '5k';
                form.target_distance = '5k';
                form.start_date = defaultStartMondayStr;
                form.weekly_mileage = 40;
                form.frequency = 4;
                form.gender = AI_INITIAL_PROFILE.gender || null;
                form.age = AI_INITIAL_PROFILE.age || null;
                form.height_cm = null;
                form.weight_kg = null;
                form.injury_history = 'none';
                form.include_strength = true;
                form.strength_type = 'hybrid';
                form.combine_plyometric = true;
                form.runner_level = 'intermediate';
                form.long_run_day = 'sunday';
                form.is_tropical = false;
                form.training_status = 'active';
                form.layoff_reason = 'lifestyle';
                applyRecommendedTargetDate();
                recommendMileage();
                setTimeout(() => suggestGoalTime(true), 0);
                showNotification('Draf formulir telah direset.', 'info');
            };

            watch([
                wizardStep,
                () => form.pb_distance,
                () => form.target_distance,
                () => form.start_date,
                () => form.target_date,
                () => form.weekly_mileage,
                () => form.frequency,
                () => form.gender,
                () => form.age,
                () => form.height_cm,
                () => form.weight_kg,
                () => form.injury_history,
                () => form.include_strength,
                () => form.strength_type,
                () => form.combine_plyometric,
                () => form.runner_level,
                () => form.long_run_day,
                () => form.is_tropical,
                () => form.training_status,
                () => form.layoff_reason,
                pb_hours, pb_minutes, pb_seconds, pb_distance_meters,
                goal_hours, goal_minutes, goal_seconds
            ], () => {
                if (isWizardOpen.value) {
                    saveFormDraft();
                }
            });

            onMounted(() => {
                heroAutoSetTarget(true);
                const params = new URLSearchParams(window.location.search);
                let dist = params.get('distance');
                const time = params.get('time');
                const meters = params.get('meters');
                const start = params.get('start');

                const hasParams = !!(start || dist || time || meters);

                if (hasParams) {
                    isWizardOpen.value = true;
                    step.value = 1;
                    wizardStep.value = 1;

                    if (dist) {
                        dist = dist.toLowerCase();
                        if (['5k', '10k', '21k', '42k', 'cooper12', 'balke15'].includes(dist)) {
                            form.pb_distance = dist;
                            if (['5k', '10k', '21k', '42k'].includes(dist)) {
                                form.target_distance = dist;
                            }
                        }
                    }

                    if (meters && (dist === 'cooper12' || dist === 'balke15')) {
                        pb_distance_meters.value = parseInt(meters, 10) || 0;
                    } else if (time) {
                        const parts = time.split(':');
                        if (parts.length === 3) {
                            pb_hours.value = parseInt(parts[0], 10) || 0;
                            pb_minutes.value = parseInt(parts[1], 10) || 0;
                            pb_seconds.value = parseInt(parts[2], 10) || 0;
                        }
                    }

                    if (!form.target_date) {
                        applyRecommendedTargetDate();
                    }

                    suggestGoalTime(false);
                    recommendMileage();
                    _dbgPushGoal('onMounted_initial_suggest', `userEditedGoal=${userEditedGoal.value}`);

                    setTimeout(() => {
                        const el = document.getElementById('wizard-container');
                        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }, 250);
                } else {
                    const restored = loadFormDraft();
                    if (!restored) {
                        applyRecommendedTargetDate();
                        recommendMileage();
                        suggestGoalTime(true);
                    }
                }
                if (stravaScreening && stravaScreening.has_data) {
                    applyStravaScreening(true);
                }
                if (AI_INITIAL_PROFILE.age) form.age = AI_INITIAL_PROFILE.age;
            });

            const realism = computed(() => {
                const ca = coachAssessment.value;
                if (!ca) return null;
                const badgeClassMap = {
                    lime: 'bg-slate-800 text-brand-lime border-brand-lime/40',
                    emerald: 'bg-slate-800 text-brand-lime border-brand-lime/40',
                    amber: 'bg-amber-950/40 text-amber-300 border-amber-600/40',
                    orange: 'bg-orange-950/40 text-orange-300 border-orange-600/40',
                    red: 'bg-red-950/40 text-red-300 border-red-600/40',
                };
                return {
                    label: ca.label + ' · Skor ' + ca.score + '/100',
                    color: badgeClassMap[ca.color] || badgeClassMap.lime || badgeClassMap.emerald,
                    description: ca.reason,
                    options: ca.options || [],
                    feasibility: ca.feasibility,
                    score: ca.score,
                };
            });

            const bmi = computed(() => {
                if (!form.height_cm || !form.weight_kg) return null;
                const heightM = form.height_cm / 100;
                return +(form.weight_kg / (heightM * heightM)).toFixed(1);
            });

            const bmiCategory = computed(() => {
                const b = bmi.value;
                if (!b) return null;
                if (b < 18.5) return { label: 'Kurus', color: 'text-blue-400', badgeClass: 'bg-blue-500/10 border-blue-500/30' };
                if (b < 25)   return { label: 'Normal', color: 'text-brand-lime', badgeClass: 'bg-slate-800 text-brand-lime border-brand-lime/40' };
                if (b < 30)   return { label: 'Overweight', color: 'text-amber-400', badgeClass: 'bg-amber-500/10 border-amber-500/30' };
                return { label: 'Obese', color: 'text-red-400', badgeClass: 'bg-red-500/10 border-red-500/30' };
            });

            const proteinRecommendation = computed(() => {
                if (!form.weight_kg) return null;
                const w = form.weight_kg;
                const level = form.runner_level || 'intermediate';
                let minFactor = 1.6, maxFactor = 1.8;
                if (level === 'beginner') { minFactor = 1.4; maxFactor = 1.6; }
                else if (level === 'advanced') { minFactor = 1.8; maxFactor = 2.0; }
                return {
                    min: Math.round(w * minFactor),
                    max: Math.round(w * maxFactor),
                    note: `Target ${minFactor}–${maxFactor} g/kg/hari (standar ACSM untuk atlet)`
                };
            });

            const freePreviewSessions = computed(() => {
                if (!result.value) return [];
                return result.value.sessions || [];
            });

            const freeWeeksCount = computed(() => {
                if (!result.value) return 0;
                return result.value.weeks || 0;
            });

            const sessionsByWeek = computed(() => {
                const weeks = {};
                freePreviewSessions.value.forEach(s => {
                    if (!weeks[s.week]) weeks[s.week] = [];
                    weeks[s.week].push(s);
                });
                return weeks;
            });

            const generateProgram = async () => {
                errors.value = null;
                if (loading.value || !checkReadiness()) return;
                notification.value = null;
                if (!current_vdot.value) { goToWizardStep(1); showNotification('Lengkapi hasil lari atau tes.', 'error'); return; }
                applyCoachSettings();
                if (!form.start_date || calculatedDurationWeeks.value > 24 ||
                    (new Date(form.target_date) - new Date(form.start_date)) / 86400000 < (form.target_distance === '5k' ? 41 : 55)) {
                    goToWizardStep(2);
                    showNotification('Pilih 8-24 pekan, atau minimal 6 pekan untuk 5K terlatih.', 'error');
                    return;
                }
                if (!checkLoad()) return;
                if (calculatedDurationWeeks.value < 8 && !shortBlockReady.value && screening.readiness === 'ready') {
                    goToWizardStep(2);
                    showNotification('Blok pendek belum cocok. Pilih 8 pekan atau lebih pada langkah 2.', 'error');
                    return;
                }


                if (form.pb_distance === 'cooper12' || form.pb_distance === 'balke15') {
                    form.pb_time = String(pb_distance_meters.value || 0);
                } else {
                    const h = String(pb_hours.value || 0).padStart(2, '0');
                    const m = String(pb_minutes.value || 0).padStart(2, '0');
                    const s = String(pb_seconds.value || 0).padStart(2, '0');
                    form.pb_time = `${h}:${m}:${s}`;
                }

                const gh = String(goal_hours.value || 0).padStart(2, '0');
                const gm = String(goal_minutes.value || 0).padStart(2, '0');
                const gs = String(goal_seconds.value || 0).padStart(2, '0');
                form.goal_time = `${gh}:${gm}:${gs}`;

                if (form.pb_distance !== 'cooper12' && form.pb_distance !== 'balke15') {
                    if ((!pb_hours.value && !pb_minutes.value && !pb_seconds.value) ||
                        (pb_hours.value === 0 && pb_minutes.value === 0 && pb_seconds.value === 0)) {
                        showNotification('Harap isi waktu parameter test/PB!', 'error');
                        return;
                    }
                } else {
                    if (!pb_distance_meters.value || pb_distance_meters.value <= 0) {
                        showNotification('Harap isi jarak hasil tes parameter!', 'error');
                        return;
                    }
                }

                if ((!goal_hours.value && !goal_minutes.value && !goal_seconds.value) ||
                    (goal_hours.value === 0 && goal_minutes.value === 0 && goal_seconds.value === 0)) {
                    showNotification('Harap isi target waktu lomba!', 'error');
                    return;
                }

                if (!form.target_date) {
                    showNotification('Harap lengkapi target tanggal lomba!', 'error');
                    return;
                }

                form.aggressiveness = formAggressiveness.value || 'standard';
                if (form.force_infeasible_ack !== true) form.force_infeasible_ack = false;

                loading.value = true;
                try {
                    const response = await fetch('{{ route("generator.screened", [], false) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({ ...form, quality_preference: preferences.quality,
                            screening: detailedHistory.value ? screening : {
                                ...screening, km: undefined, average_km: averageKm.value, consistent_weeks: consistentWeeks.value
                            }
                        })
                    });

                    const text = await response.text();
                    let data = {};
                    try { data = text ? JSON.parse(text) : {}; } catch (pe) { data = { success: false, message: 'Format respons server tidak valid.' }; }

                    const is422Infeasible = !response.ok && response.status === 422 && data && data.feasibility && data.feasibility.feasibility === 'INFEASIBLE';
                    const payloadFeasibleFailedButStructured = !data.success && data && data.feasibility && data.feasibility.feasibility === 'INFEASIBLE';

                    if (response.ok && data.success) {
                        result.value = data.data;
                        coachWeek.value = 1;
                        form.force_infeasible_ack = false;
                        wizardStep.value = 4;
                        Vue.nextTick(() => document.getElementById('wizard-container')?.scrollIntoView({block:'start'}));
                    } else if (is422Infeasible || payloadFeasibleFailedButStructured) {
                        errors.value = data.errors || null;
                        const feas = data.feasibility;
                        feasibilityModalPayload.score = feas.score || 0;
                        feasibilityModalPayload.reason = feas.reason || data.message || 'Kombinasi target, beban, dan timeline saat ini tidak memadai untuk pencapaian yang sehat.';
                        feasibilityModalPayload.options = Array.isArray(feas.options) ? feas.options : (coachAssessment.value?.options || []);
                        showFeasibilityModal.value = true;
                    } else {
                        errors.value = data.errors;
                        const field = Object.keys(data.errors || {})[0];
                        if (field) goToWizardStep(field.startsWith('pb_') || ['age','screening.readiness','screening.recovery'].includes(field) ? 1 : ['goal_time','start_date','target_date'].includes(field) ? 2 : 3);
                        showNotification(data.errors?.[field]?.[0] || data.message || 'Periksa kembali isian.', 'error');
                    }
                } catch (e) {
                    console.error(e);
                    showNotification('Terjadi kesalahan sistem.', 'error');
                } finally {
                    loading.value = false;
                }
            };

            const saveAndOpenCalendar = async (overrideAction = null) => {
                const actionParam = (typeof overrideAction === 'string' && (overrideAction === 'replace' || overrideAction === 'add')) ? overrideAction : null;

                @guest
                    try {
                        await fetch('{{ route("generator.store-pending", [], false) }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({
                                form: form,
                                result: result.value
                            })
                        });
                    } catch (e) {
                        console.error('Failed to store pending program:', e);
                    }

                    if (window.openLoginModal) {
                        window.openLoginModal('{{ route("programs.realistic") }}');
                    } else {
                        showNotification('Harap login terlebih dahulu.', 'error');
                    }
                    return;
                @endguest

                saving.value = true;
                try {
                    const payload = {
                        form: form,
                        result: result.value
                    };
                    if (actionParam) {
                        payload.action = actionParam;
                    }

                    const response = await fetch('{{ route("generator.save", [], false) }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify(payload)
                    });

                    if (response.status === 401) {
                        try {
                            await fetch('{{ route("generator.store-pending", [], false) }}', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({
                                    form: form,
                                    result: result.value
                                })
                            });
                        } catch (e) {}

                        if (window.openLoginModal) {
                            window.openLoginModal('{{ route("programs.realistic") }}');
                        } else {
                            showNotification('Sesi berakhir. Harap login kembali.', 'error');
                        }
                        return;
                    }

                    const data = await response.json();
                    if (data.has_active_program && !actionParam) {
                        conflictModal.activeTitle = data.active_program_title || 'Program Aktif';
                        conflictModal.activeStartDate = data.active_start_date || '';
                        conflictModal.activeEndDate = data.active_end_date || '';
                        conflictModal.show = true;
                        return;
                    }

                    if (data.success) {
                        if (data.requires_payment && data.enrollment_id) {
                            await payEnrollmentSnap(data.enrollment_id, data.price_idr || 15000);
                            return;
                        }
                        window.location.href = '{{ route("runner.calendar", [], false) }}';
                    } else {
                        showNotification(data.message || 'Gagal menyimpan program.', 'error');
                    }
                } catch (e) {
                    console.error(e);
                    showNotification('Terjadi kesalahan sistem.', 'error');
                } finally {
                    saving.value = false;
                }
            };

            const confirmConflictAction = (actionType) => {
                conflictModal.show = false;
                saveAndOpenCalendar(actionType);
            };

            const displayPaces = computed(() => {
                if (!result.value || !result.value.paces) return {};
                const raw = result.value.paces;
                const filtered = {};
                const used = new Set(result.value.sessions?.map(day => day.pace_zone));
                ['E', 'M', 'T', 'I', 'R', 'specific_5k'].forEach(k => {
                    if (k === 'specific_5k' && !used.has(k)) return;
                    if (raw[k] !== undefined) {
                        filtered[k] = raw[k];
                    }
                });
                return filtered;
            });

            const getPaceLabel = (type) => {
                const labels = { 'E': 'Easy', 'M': 'Marathon', 'T': 'Threshold', 'I': 'Interval', 'R': 'Repetisi pendek', 'specific_5k': 'Ritme 5K' };
                return labels[type] || type;
            };

            const getPaceColor = (type) => {
                const colors = { 
                    'E': 'text-sky-400', 
                    'M': 'text-blue-400', 
                    'T': 'text-amber-400', 
                    'I': 'text-rose-400', 
                    'R': 'text-orange-500' 
                };
                return colors[type] || 'text-slate-400';
            };

            const formatPaceVal = (val) => {
                if (!val || val <= 0) return '-';
                const totalSeconds = Math.round(val * 60);
                const m = Math.floor(totalSeconds / 60);
                const s = totalSeconds % 60;
                return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
            };

            const formatPace = (pace, type) => {
                if (type === 'E' && result.value?.paces?.is_run_walk) {
                    return '08:00 - 08:30 min/km (Run/Walk)';
                }
                if (type === 'E' && result.value?.paces?.E_high && result.value?.paces?.E_low) {
                    return `${formatPaceVal(result.value.paces.E_high)} - ${formatPaceVal(result.value.paces.E_low)} min/km`;
                }
                if (!pace || pace <= 0) return '-';
                return `${formatPaceVal(pace)} min/km`;
            };

            const getSessionClass = (type) => {
                const classes = {
                    'easy_run': 'bg-sky-950/20 border-sky-500/20 text-sky-400',
                    'run_walk': 'bg-teal-950/20 border-teal-500/20 text-teal-400',
                    'long_run': 'bg-blue-950/20 border-blue-500/20 text-blue-400',
                    'marathon': 'bg-cyan-950/20 border-cyan-500/20 text-cyan-400',
                    'tempo': 'bg-amber-950/20 border-amber-500/20 text-amber-400',
                    'threshold': 'bg-amber-950/20 border-amber-500/20 text-amber-400',
                    'interval': 'bg-rose-950/20 border-rose-500/20 text-rose-400',
                    'repetition': 'bg-fuchsia-950/20 border-fuchsia-500/20 text-fuchsia-400',
                    'hill': 'bg-sky-950/20 border-sky-500/20 text-sky-400',
                    'strength': 'bg-indigo-950/20 border-indigo-500/20 text-indigo-400',
                    'rest': 'bg-slate-900/40 border-slate-800 opacity-60 text-slate-400'
                };
                return classes[type] || 'bg-slate-900/40 border-slate-800';
            };

            return {
                step, isWizardOpen, openWizard, closeWizard, form, loading, saving, result, 
                weekdays, availableDays, timeOptions, timeChoices, preferences, averageKm, consistentWeeks, meanKm, detailedHistory,
                editHistory, historyEdited, switchHistory, restoreHistory, dayLabel, coachWeeks, selectedWeek,
                coachWeek, maxPlanRuns, acceptPlan,
                screening, screeningBase, stravaScreening, applyStravaScreening, toggleDay,  freePreviewSessions, freeWeeksCount, sessionsByWeek, errors, notification,
                conflictModal, confirmConflictAction,
                generateProgram, saveAndOpenCalendar,
                displayPaces, getPaceLabel, getPaceColor, formatPace, getSessionClass,
                pb_hours, pb_minutes, pb_seconds, pb_distance_meters,
                goal_hours, goal_minutes, goal_seconds,
                idealMileage, recommendMileage, realism,
                shortBlockReady, current_vdot, raw_vdot, target_vdot, isComebackMode, comebackVdotFactor, setTrainingStatus, recommendedTargetDate, recommendedWeeks, applyRecommendedTargetDate, suggestGoalTime,
                openDatePicker, onPbDistanceChange, onTargetDistanceChange, recalculateRecommendedGoalTime, onToggleCombinePlyometric, onStrengthTypeChange, onRunnerLevelChange,
                bmi, bmiCategory, proteinRecommendation,
                showNotification,
                wizardStep, lastSavedTime, goToWizardStep, nextWizardStep, prevWizardStep, resetFormDraft,
                formatPbDisplay, formatGoalTimeDisplay, calculatedDurationWeeks,
                formAggressiveness, highlightMileage, coachAssessment,
                applyChipOption, computeCoachAssessment, showFeasibilityModal, feasibilityModalPayload,
                userEditedTargetDate, userEditedGoal, userEditedPb, _debugGoalTimeline, _debugSuggestOverwrites, _dbgPushGoal,
                heroVdotTab, heroVdotDistance, heroVdotH, heroVdotM, heroVdotS,
                heroTargetDistance, heroTargetDistTouched, heroTargetWeeks, heroTargetH, heroTargetM, heroTargetS, heroTargetStatus,
                heroVdotCalculated, heroVdotCompute, heroVdotLevel,
                heroCalculateVdot, heroAutoSetTarget, heroClearTarget, heroApplyRealisticTarget, heroApplyRealisticAndWizard, heroApplyToAiCoach,
                heroFormatPace, heroFormatPaceRange, heroFormatDur, heroApplyToWizard,
                aiModalOpen, aiHasTrial, aiChatBusy, aiChatInput, aiChatScrollRef, aiMessages, aiQuickReplies, aiState,
                openAiCoachModal, closeAiCoachModal, resetAiCoachSession, sendAiChatMessage, sendAiCoachAction,
                viewAiProgramInPage, saveAiProgramToCalendar, saveAiProgramWithAction, payEnrollmentSnap, openLoginForAiCoach
            };
        }
    }).mount('#generator-v2-app');
</script>
@endpush
