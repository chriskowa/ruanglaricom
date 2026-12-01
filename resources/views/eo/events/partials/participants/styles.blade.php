@push('styles')
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=Bebas+Neue&family=Montserrat:wght@400;700;800&display=swap" rel="stylesheet">
    <style id="eo-col-visibility-style"></style>
    <script>
        // Apply column visibility immediately to prevent layout flash
        (function() {
            try {
                var saved = localStorage.getItem('eo_participants_cols_v1');
                var def = {
                    participant: true,
                    id_card: false,
                    pic_info: false,
                    notes: false,
                    jersey_size: true,
                    blood_type: false,
                    addons: false,
                    category_bib: true,
                    age_group: false,
                    coupon: false,
                    payment: true,
                    approval: true,
                    pickup: true,
                    actions: true
                };
                var state = saved ? Object.assign({}, def, JSON.parse(saved)) : def;
                var css = '';
                for (var key in state) {
                    if (state[key] === false) {
                        css += '.col-' + key + ' { display: none !important; }\n';
                    }
                }
                var styleEl = document.getElementById('eo-col-visibility-style');
                if (styleEl) styleEl.textContent = css;
            } catch(e) {}
        })();

        if (typeof tailwind !== 'undefined') {
            tailwind.config = tailwind.config || {};
            tailwind.config.theme = tailwind.config.theme || {};
            tailwind.config.theme.extend = tailwind.config.theme.extend || {};
            tailwind.config.theme.extend.colors = {
                ...(tailwind.config.theme.extend.colors || {}),
                neon: {
                    ...((tailwind.config.theme.extend.colors && tailwind.config.theme.extend.colors.neon) || {}),
                    cyan: '#06b6d4',
                    purple: '#a855f7',
                    green: '#22c55e',
                    yellow: '#eab308',
                }
            };
        }
    </script>

    <style>
        /*
         * Visual refresh only.
         * Existing Blade expressions, IDs, event handlers and JavaScript are intentionally untouched.
         */
        #eo-participants-app {
            --eo-page: #0b1220;
            --eo-surface: #111b2b;
            --eo-surface-raised: #162235;
            --eo-surface-soft: #0f1928;
            --eo-border: #2a394d;
            --eo-border-soft: #223147;
            --eo-text: #e6ebf2;
            --eo-muted: #9aa8ba;
            --eo-subtle: #718096;
            --eo-accent: #d2b16d;
            --eo-accent-soft: rgba(210, 177, 109, .12);
            color: var(--eo-text);
            background: var(--eo-page);
            overflow: visible;
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            -webkit-font-smoothing: antialiased;
        }

        #eo-participants-app *,
        #detailModal * {
            box-sizing: border-box;
        }

        #eo-participants-app h1 {
            margin: 0;
            color: var(--eo-text);
            font-size: clamp(1.75rem, 3vw, 2.35rem);
            font-style: normal;
            font-weight: 750;
            line-height: 1.12;
            letter-spacing: -.035em;
        }

        #eo-participants-app h1 span,
        #eo-participants-app .text-yellow-400,
        #eo-participants-app .text-yellow-500 {
            color: var(--eo-accent) !important;
        }

        #eo-participants-app .text-white {
            color: var(--eo-text) !important;
        }

        #eo-participants-app .text-slate-300 {
            color: #c6d0dd !important;
        }

        #eo-participants-app .text-slate-400 {
            color: var(--eo-muted) !important;
        }

        #eo-participants-app .text-slate-500 {
            color: var(--eo-subtle) !important;
        }

        #eo-participants-app .text-neon-cyan {
            color: #8bbdca !important;
        }

        #eo-participants-app .text-neon-green {
            color: #8fbea2 !important;
        }

        #eo-participants-app .bg-slate-800,
        #eo-participants-app .bg-slate-900 {
            background-color: var(--eo-surface) !important;
        }

        #eo-participants-app [class~="bg-slate-800/50"],
        #eo-participants-app [class~="bg-slate-900/30"],
        #eo-participants-app [class~="bg-slate-900/40"],
        #eo-participants-app [class~="bg-slate-900/50"],
        #eo-participants-app [class~="bg-card/50"] {
            background-color: var(--eo-surface) !important;
        }

        #eo-participants-app .border-slate-700,
        #eo-participants-app .border-slate-600 {
            border-color: var(--eo-border) !important;
        }

        #eo-participants-app [class~="border-slate-700/50"],
        #eo-participants-app [class~="border-slate-700/60"],
        #eo-participants-app [class~="border-slate-700/80"] {
            border-color: var(--eo-border-soft) !important;
        }

        #eo-participants-app [class*="backdrop-blur"] {
            -webkit-backdrop-filter: none !important;
            backdrop-filter: none !important;
        }

        #eo-participants-app .shadow-xl,
        #eo-participants-app .shadow-2xl {
            box-shadow: 0 12px 28px rgba(0, 0, 0, .18) !important;
        }

        #eo-participants-app .glow-pink,
        #eo-participants-app .glow-green {
            box-shadow: none !important;
        }

        #eo-participants-app button,
        #eo-participants-app a {
            -webkit-tap-highlight-color: transparent;
        }

        #eo-participants-app button:focus-visible,
        #eo-participants-app a:focus-visible,
        #eo-participants-app input:focus-visible,
        #eo-participants-app select:focus-visible,
        #eo-participants-app textarea:focus-visible {
            outline: 2px solid rgba(210, 177, 109, .7);
            outline-offset: 2px;
        }

        #eo-participants-app input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]),
        #eo-participants-app select,
        #eo-participants-app textarea {
            min-height: 40px;
            border: 1px solid var(--eo-border);
            border-radius: 9px;
            background: #0d1726;
            color: var(--eo-text);
            padding: 9px 11px;
            font-size: 13px;
            line-height: 1.4;
            box-shadow: none;
            transition: border-color .16s ease, background-color .16s ease;
        }

        #eo-participants-app textarea {
            min-height: 76px;
            resize: vertical;
        }

        #eo-participants-app input::placeholder,
        #eo-participants-app textarea::placeholder {
            color: #718096;
            opacity: 1;
        }

        #eo-participants-app input:focus,
        #eo-participants-app select:focus,
        #eo-participants-app textarea:focus {
            border-color: #9b8557;
            outline: none;
            box-shadow: 0 0 0 3px rgba(210, 177, 109, .10);
        }

        #eo-participants-app input[type="checkbox"],
        #eo-participants-app input[type="radio"] {
            accent-color: var(--eo-accent);
        }

        #eo-participants-app .rounded-2xl {
            border-radius: 15px;
        }

        #eo-participants-app .rounded-xl {
            border-radius: 12px;
        }

        /* Page header and summary */
        #eo-participants-app nav a {
            transition: color .16s ease;
        }

        #eo-participants-app nav a:hover {
            color: var(--eo-text) !important;
        }

        #eo-participants-app [class~="md:grid-cols-5"] {
            grid-template-columns: repeat(5, minmax(0, 1fr));
        }

        #eo-participants-app [class~="md:grid-cols-5"] > div {
            min-width: 0;
            border: 1px solid var(--eo-border);
            border-radius: 12px;
            background: var(--eo-surface);
            padding: 16px;
            box-shadow: none;
        }

        #eo-participants-app [class~="md:grid-cols-5"] > div p {
            letter-spacing: .045em;
            line-height: 1.45;
        }

        #eo-participants-app [class~="md:grid-cols-5"] > div h3 {
            margin-top: 3px;
            font-size: 1.7rem;
            font-weight: 700;
            line-height: 1.2;
            letter-spacing: -.025em;
        }

        #eo-participants-app .bg-slate-800.border.rounded-xl,
        #eo-participants-app .bg-slate-800.border.rounded-2xl {
            border-color: var(--eo-border) !important;
            background: var(--eo-surface) !important;
            box-shadow: none !important;
        }

        #eo-participants-app #reportContent > div > div {
            border-color: var(--eo-border) !important;
            background: var(--eo-surface-soft) !important;
            box-shadow: none !important;
        }

        #eo-participants-app #reportContent h4 {
            color: #dce4ee !important;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: .035em;
        }

        /* Filter controls */
        #eo-participants-app #filtersForm {
            display: grid !important;
            grid-template-columns: repeat(auto-fit, minmax(min(100%, 185px), 1fr));
            align-items: end;
            gap: 13px;
        }

        #eo-participants-app #filtersForm > div {
            min-width: 0;
        }

        #eo-participants-app #filtersForm label {
            display: block;
            margin-bottom: 6px;
            color: var(--eo-muted);
            font-size: 11px;
            font-weight: 650;
            letter-spacing: .025em;
        }

        #eo-participants-app #filtersForm input,
        #eo-participants-app #filtersForm select {
            width: 100%;
            min-width: 0;
        }

        #eo-participants-app #filtersForm > div:last-child {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        #eo-participants-app #filtersForm > div:last-child button {
            min-height: 40px;
            padding: 0 17px;
            border: 1px solid #45546a;
            border-radius: 9px;
            background: #263449;
            color: #edf2f8;
            font-size: 12px;
            font-weight: 650;
        }

        #eo-participants-app #filtersForm > div:last-child a {
            margin-left: 0;
            white-space: nowrap;
        }

        #eo-participants-app #columnDropdownMenu {
            border-color: var(--eo-border);
            border-radius: 12px;
            background: #101a29;
            box-shadow: 0 16px 36px rgba(0, 0, 0, .28);
        }

        /* Participant table */
        #eo-participants-app .overflow-x-auto {
            scrollbar-color: #43536a #111b2b;
            scrollbar-width: thin;
        }

        #eo-participants-app table {
            border-collapse: separate;
            border-spacing: 0;
        }

        #eo-participants-app table thead {
            background: #131f30;
        }

        #eo-participants-app table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            border-bottom: 1px solid var(--eo-border);
            background: #131f30;
            color: #b9c5d4;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: .065em;
            white-space: nowrap;
        }

        #eo-participants-app table tbody td {
            border-bottom: 1px solid rgba(42, 57, 77, .7);
            color: #c5cfdb;
            vertical-align: middle;
        }

        #eo-participants-app table tbody tr {
            transition: background-color .14s ease;
        }

        #eo-participants-app table tbody tr:hover {
            background: rgba(148, 163, 184, .055);
        }

        #eo-participants-app table tbody tr:last-child td {
            border-bottom: 0;
        }

        /* Detail / Edit Participant modal */
        #detailModal {
            z-index: 80;
        }

        #detailModal > div:first-child {
            background: rgba(2, 8, 18, .82);
            -webkit-backdrop-filter: blur(3px);
            backdrop-filter: blur(3px);
        }

        #detailModal .fixed.inset-0.z-10 {
            position: fixed;
            inset: 0;
            z-index: 1;
            overflow-x: hidden;
            overflow-y: auto;
            overscroll-behavior: contain;
            padding: 12px;
        }

        #detailModal .fixed.inset-0.z-10 > div {
            display: flex;
            min-height: 100%;
            align-items: center;
            justify-content: center;
            padding: 0;
            text-align: left;
        }

        #detailModal .fixed.inset-0.z-10 > div > div {
            display: flex;
            flex: 0 0 auto;
            flex-direction: column;
            width: 100%;
            max-width: 1080px;
            max-height: calc(100vh - 24px);
            max-height: calc(100dvh - 24px);
            margin: auto;
            overflow: hidden;
            border: 1px solid #33445b;
            border-radius: 16px;
            background: #111b2b;
            box-shadow: 0 18px 44px rgba(0, 0, 0, .28);
        }

        #detailModal .fixed.inset-0.z-10 > div > div > div:first-child {
            flex: 0 0 auto;
            gap: 14px;
            padding: 17px 22px;
            border-bottom: 1px solid var(--eo-border);
            background: #101a29;
        }

        #detailModal .fixed.inset-0.z-10 > div > div > div:first-child h3 {
            color: var(--eo-text);
            font-size: 17px;
            font-weight: 700;
            letter-spacing: -.02em;
        }

        #detailModal #edit_notification {
            flex: 0 0 auto;
        }

        #detailModal .fixed.inset-0.z-10 > div > div > .p-6 {
            flex: 1 1 auto;
            min-height: 0;
            overflow-x: hidden;
            overflow-y: auto;
            padding: 22px;
            overscroll-behavior: contain;
            scrollbar-color: #43536a #111b2b;
            scrollbar-width: thin;
        }

        #editParticipantForm > .grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            align-items: start;
            gap: 22px;
        }

        #editParticipantForm > .grid > div {
            min-width: 0;
            padding: 17px;
            border: 1px solid var(--eo-border-soft);
            border-radius: 12px;
            background: #0f1928;
        }

        #editParticipantForm > .grid > div > h4 {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--eo-border-soft);
            color: var(--eo-accent) !important;
            font-size: 11px;
            font-weight: 750;
            letter-spacing: .075em;
        }

        #editParticipantForm > .grid > div > h4.text-neon-cyan {
            color: #8bbdca !important;
        }

        #editParticipantForm .text-xs.text-slate-500 {
            display: block;
            margin-bottom: 5px;
            color: #93a2b5 !important;
            font-size: 11px;
            font-weight: 550;
            letter-spacing: .01em;
        }

        #editParticipantForm .view-mode:not(.hidden) {
            overflow-wrap: anywhere;
            line-height: 1.5;
        }

        #editParticipantForm input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]),
        #editParticipantForm select,
        #editParticipantForm textarea {
            width: 100%;
            max-width: 100%;
            min-height: 42px;
            border: 1px solid #34445a;
            border-radius: 8px;
            background: #0b1523;
            color: #e6ebf2;
            padding: 9px 11px;
            font-size: 13px;
        }

        #editParticipantForm textarea {
            min-height: 82px;
        }

        #editParticipantForm .edit-mode.grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 9px;
        }

        #editParticipantForm #dm_photo_container,
        #editParticipantForm #dm_proof_section {
            border-color: var(--eo-border);
            border-radius: 10px;
            background: #111d2d;
        }

        #editParticipantForm #dm_photo_badge {
            max-width: 55%;
            text-align: center;
        }

        #detailModal .fixed.inset-0.z-10 > div > div > div:last-child {
            display: flex;
            flex: 0 0 auto;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 14px 22px;
            border-top: 1px solid var(--eo-border);
            background: #0f1928;
        }

        #detailModal .fixed.inset-0.z-10 > div > div > div:last-child > .view-mode:not(.hidden) {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
        }

        #detailModal .fixed.inset-0.z-10 > div > div > div:last-child > .edit-mode:not(.hidden) {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
            margin-left: auto;
        }

        #detailModal .fixed.inset-0.z-10 > div > div > div:last-child button {
            min-height: 38px;
            padding: 8px 13px;
            border-radius: 8px;
            font-size: 12px;
            font-weight: 650;
        }

        #detailModal button:focus-visible {
            outline: 2px solid rgba(210, 177, 109, .75);
            outline-offset: 2px;
        }

        @media (max-width: 1023px) {
            #eo-participants-app [class~="md:grid-cols-5"] {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }

        @media (max-width: 767px) {
            #eo-participants-app {
                padding-right: 14px;
                padding-left: 14px;
            }

            #eo-participants-app [class~="md:grid-cols-5"] {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            #eo-participants-app [class~="md:grid-cols-5"] > div {
                padding: 13px;
            }

            #eo-participants-app [class~="md:grid-cols-5"] > div h3 {
                font-size: 1.45rem;
            }

            #eo-participants-app #filtersForm {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 11px;
            }

            #eo-participants-app #filtersForm > div:last-child {
                grid-column: 1 / -1;
            }

            #eo-participants-app #filtersForm > div:last-child button {
                flex: 0 0 auto;
            }

            #detailModal .fixed.inset-0.z-10 {
                padding: 8px;
            }

            #detailModal .fixed.inset-0.z-10 > div {
                align-items: flex-start;
            }

            #detailModal .fixed.inset-0.z-10 > div > div {
                width: 100%;
                max-width: none;
                max-height: calc(100vh - 16px);
                max-height: calc(100dvh - 16px);
                margin: 0 auto;
                border-radius: 13px;
            }

            #detailModal .fixed.inset-0.z-10 > div > div > div:first-child {
                align-items: flex-start;
                padding: 14px 15px;
            }

            #detailModal .fixed.inset-0.z-10 > div > div > div:first-child > div:first-child {
                min-width: 0;
                flex: 1 1 150px;
            }

            #detailModal .fixed.inset-0.z-10 > div > div > div:first-child > div:last-child {
                flex: 0 0 auto;
                gap: 7px;
            }

            #detailModal .fixed.inset-0.z-10 > div > div > .p-6 {
                padding: 14px;
            }

            #editParticipantForm > .grid {
                grid-template-columns: minmax(0, 1fr);
                gap: 13px;
            }

            #editParticipantForm > .grid > div {
                padding: 14px;
            }

            #detailModal .fixed.inset-0.z-10 > div > div > div:last-child {
                flex-direction: column;
                align-items: stretch;
                gap: 9px;
                padding: 12px 14px calc(12px + env(safe-area-inset-bottom, 0px));
            }

            #detailModal .fixed.inset-0.z-10 > div > div > div:last-child > .view-mode:not(.hidden) {
                width: 100%;
                gap: 7px;
            }

            #detailModal .fixed.inset-0.z-10 > div > div > div:last-child > .view-mode:not(.hidden) button {
                flex: 1 1 calc(50% - 7px);
                min-width: 0;
                min-height: 44px;
                justify-content: center;
                padding: 9px 8px;
                white-space: normal;
                text-align: center;
            }

            #detailModal .fixed.inset-0.z-10 > div > div > div:last-child > .edit-mode:not(.hidden) {
                width: 100%;
                margin-left: 0;
            }

            #detailModal .fixed.inset-0.z-10 > div > div > div:last-child > .edit-mode:not(.hidden) button {
                flex: 1 1 calc(50% - 7px);
                min-width: 0;
                min-height: 46px;
                justify-content: center;
            }
        }

        @media (max-width: 420px) {
            #eo-participants-app [class~="md:grid-cols-5"] {
                grid-template-columns: minmax(0, 1fr);
            }

            #eo-participants-app #filtersForm {
                grid-template-columns: minmax(0, 1fr);
            }

            #eo-participants-app #filtersForm > div:last-child {
                grid-column: auto;
            }

            #detailModal .fixed.inset-0.z-10 > div > div > div:first-child {
                flex-wrap: wrap;
            }

            #detailModal .fixed.inset-0.z-10 > div > div > div:first-child > div:last-child {
                width: 100%;
                justify-content: flex-end;
            }

            #detailModal .fixed.inset-0.z-10 > div > div > div:last-child > .view-mode:not(.hidden) button,
            #detailModal .fixed.inset-0.z-10 > div > div > div:last-child > .edit-mode:not(.hidden) button {
                flex-basis: 100%;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            #eo-participants-app *,
            #detailModal * {
                scroll-behavior: auto !important;
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
        }
    </style>

@endpush
