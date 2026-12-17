@push('styles')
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
         * RuangLari 2027 Centralized Theme Mapping for EO Participants.
         * Preserves all existing IDs, event handlers, and JS behavior.
         */
        #eo-participants-app {
            --eo-page: var(--rl-bg, #050a14);
            --eo-surface: var(--rl-surface, #0d131f);
            --eo-surface-raised: var(--rl-surface-2, #111a2b);
            --eo-surface-soft: var(--rl-surface-2, #111a2b);
            --eo-border: var(--rl-border, #1e293b);
            --eo-border-soft: var(--rl-border, #1e293b);
            --eo-text: var(--rl-text, #ffffff);
            --eo-muted: var(--rl-text-secondary, #cbd5e1);
            --eo-subtle: var(--rl-muted, #94a3b8);
            --eo-accent: var(--rl-accent, #c7ff00);
            --eo-accent-soft: var(--rl-accent-soft, rgba(199, 255, 0, .12));
            color: var(--eo-text);
            background: var(--eo-page);
            overflow: visible;
            font-family: var(--rl-font-body, 'Inter', system-ui, sans-serif);
            -webkit-font-smoothing: antialiased;
        }

        #eo-participants-app *,
        #detailModal * {
            box-sizing: border-box;
        }

        #eo-participants-app h1,
        #eo-participants-app h2,
        #eo-participants-app h3 {
            font-family: var(--rl-font-heading, 'Inter Tight', sans-serif);
            letter-spacing: -0.03em;
        }

        #eo-participants-app h1 {
            margin: 0;
            color: var(--eo-text);
            font-size: clamp(1.5rem, 2.6vw, 2rem);
            font-style: normal;
            font-weight: 800;
            line-height: 1.15;
            letter-spacing: -0.03em;
        }

        #eo-participants-app h1 span,
        #eo-participants-app .text-yellow-400,
        #eo-participants-app .text-yellow-500 {
            color: var(--eo-accent) !important;
        }

        [data-rl-mode="light"] #eo-participants-app h1 span,
        [data-rl-mode="light"] #eo-participants-app .text-yellow-400,
        [data-rl-mode="light"] #eo-participants-app .text-yellow-500 {
            color: var(--rl-text) !important;
        }

        #eo-participants-app .text-white {
            color: var(--eo-text) !important;
        }

        #eo-participants-app .text-slate-200,
        #eo-participants-app .text-slate-300 {
            color: var(--eo-muted) !important;
        }

        #eo-participants-app .text-slate-400,
        #eo-participants-app .text-slate-500 {
            color: var(--eo-subtle) !important;
        }

        #eo-participants-app .text-neon-cyan {
            color: #38bdf8 !important;
        }

        [data-rl-mode="light"] #eo-participants-app .text-neon-cyan {
            color: #0369a1 !important;
        }

        #eo-participants-app .text-neon-green {
            color: #4ade80 !important;
        }

        [data-rl-mode="light"] #eo-participants-app .text-neon-green {
            color: #15803d !important;
        }

        [data-rl-mode="light"] #eo-participants-app .text-lime-300,
        [data-rl-mode="light"] #eo-participants-app .text-lime-400 {
            color: #3f6212 !important;
        }

        [data-rl-mode="light"] #eo-participants-app .text-amber-300,
        [data-rl-mode="light"] #eo-participants-app .text-amber-400 {
            color: #b45309 !important;
        }

        [data-rl-mode="light"] #eo-participants-app .text-green-400,
        [data-rl-mode="light"] #eo-participants-app .text-green-300 {
            color: #15803d !important;
        }

        [data-rl-mode="light"] #eo-participants-app .text-blue-400,
        [data-rl-mode="light"] #eo-participants-app .text-blue-300 {
            color: #1d4ed8 !important;
        }

        [data-rl-mode="light"] #eo-participants-app .text-purple-400,
        [data-rl-mode="light"] #eo-participants-app .text-purple-300 {
            color: #6d28d9 !important;
        }

        [data-rl-mode="light"] #eo-participants-app .text-red-400,
        [data-rl-mode="light"] #eo-participants-app .text-red-300 {
            color: #b91c1c !important;
        }

        #eo-participants-app .bg-lime-400 {
            background-color: var(--rl-accent) !important;
            color: var(--rl-accent-fg) !important;
        }

        #eo-participants-app .bg-lime-400:hover {
            background-color: var(--rl-accent-hover) !important;
        }

        #eo-participants-app .bg-slate-800,
        #eo-participants-app .bg-slate-900,
        #eo-participants-app .bg-slate-950 {
            background-color: var(--eo-surface) !important;
        }

        #eo-participants-app [class~="bg-slate-800/50"],
        #eo-participants-app [class~="bg-slate-800/60"],
        #eo-participants-app [class~="bg-slate-900/30"],
        #eo-participants-app [class~="bg-slate-900/40"],
        #eo-participants-app [class~="bg-slate-900/50"],
        #eo-participants-app [class~="bg-card/50"] {
            background-color: var(--eo-surface) !important;
        }

        [data-rl-mode="light"] #eo-participants-app .bg-green-900\/20 {
            background-color: #f0fdf4 !important;
            border-color: #bbf7d0 !important;
        }

        [data-rl-mode="light"] #eo-participants-app .bg-blue-900\/20 {
            background-color: #eff6ff !important;
            border-color: #bfdbfe !important;
        }

        [data-rl-mode="light"] #eo-participants-app .bg-yellow-900\/20 {
            background-color: #fefce8 !important;
            border-color: #fde68a !important;
        }

        [data-rl-mode="light"] #eo-participants-app .bg-purple-900\/20 {
            background-color: #faf5ff !important;
            border-color: #e9d5ff !important;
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
            border-radius: 0.375rem;
            background: var(--eo-surface-raised);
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
            color: var(--eo-subtle);
            opacity: 1;
        }

        #eo-participants-app input:focus,
        #eo-participants-app select:focus,
        #eo-participants-app textarea:focus {
            border-color: var(--eo-accent);
            outline: none;
            box-shadow: 0 0 0 2px var(--eo-accent-soft);
        }

        #eo-participants-app input[type="checkbox"],
        #eo-participants-app input[type="radio"] {
            accent-color: var(--eo-accent);
        }

        #eo-participants-app .rounded-2xl,
        #eo-participants-app .rounded-xl {
            border-radius: 0.5rem;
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
            color: var(--eo-text) !important;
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
            border: 1px solid var(--rl-border-strong, var(--eo-border));
            border-radius: 0.375rem;
            background: var(--eo-accent);
            color: var(--rl-accent-fg, #050a14);
            font-size: 12px;
            font-weight: 700;
        }

        #eo-participants-app #filtersForm > div:last-child a {
            margin-left: 0;
            white-space: nowrap;
        }

        #eo-participants-app #columnDropdownMenu {
            border-color: var(--eo-border);
            border-radius: 0.5rem;
            background: var(--eo-surface);
            box-shadow: 0 12px 28px rgba(0, 0, 0, .2);
        }

        /* Participant table */
        #eo-participants-app .overflow-x-auto {
            scrollbar-color: var(--eo-border) var(--eo-surface);
            scrollbar-width: thin;
        }

        #eo-participants-app table {
            border-collapse: separate;
            border-spacing: 0;
        }

        #eo-participants-app table thead {
            background: var(--eo-surface-raised);
        }

        #eo-participants-app table thead th {
            position: sticky;
            top: 0;
            z-index: 2;
            border-bottom: 1px solid var(--eo-border);
            background: var(--eo-surface-raised);
            color: var(--eo-muted);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: .045em;
            white-space: nowrap;
        }

        #eo-participants-app table tbody td {
            border-bottom: 1px solid var(--eo-border);
            color: var(--eo-text);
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
            background: rgba(10, 15, 12, .78);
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
            border: 1px solid var(--rl-border-strong, var(--eo-border));
            border-radius: 0.5rem;
            background: var(--eo-surface);
            box-shadow: 0 18px 44px rgba(0, 0, 0, .25);
        }

        #detailModal .fixed.inset-0.z-10 > div > div > div:first-child {
            flex: 0 0 auto;
            gap: 14px;
            padding: 17px 22px;
            border-bottom: 1px solid var(--eo-border);
            background: var(--eo-surface-raised);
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
            border-radius: 0.5rem;
            background: var(--eo-surface-soft);
        }

        #editParticipantForm > .grid > div > h4 {
            margin-bottom: 15px;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--eo-border-soft);
            color: var(--eo-text) !important;
            font-size: 11px;
            font-weight: 750;
            letter-spacing: .075em;
        }

        #editParticipantForm > .grid > div > h4.text-neon-cyan {
            color: var(--eo-muted) !important;
        }

        #editParticipantForm .text-xs.text-slate-500 {
            display: block;
            margin-bottom: 5px;
            color: var(--eo-subtle) !important;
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
            border: 1px solid var(--eo-border);
            border-radius: 0.375rem;
            background: var(--eo-surface);
            color: var(--eo-text);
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
            border-radius: 0.5rem;
            background: var(--eo-surface);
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
            background: var(--eo-surface-raised);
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
