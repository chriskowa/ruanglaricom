<style>
body {
    background-color: var(--rl-bg, #080d1a) !important;
}
#main-content-wrapper {
    background: var(--rl-bg, #080d1a) !important;
}
.glass-panel {
    background: var(--rl-surface, #121c2e) !important;
    border: 1px solid var(--rl-border, #23354d) !important;
    border-radius: 8px !important;
    box-shadow: var(--rl-shadow-card, 0 4px 20px 0 rgba(0, 0, 0, 0.28)) !important;
    transition: border-color 0.2s ease;
}
.glass-panel:hover {
    border-color: var(--rl-border-strong, #3b5278) !important;
}
.glass-panel-orange {
    background: var(--rl-surface, #121c2e) !important;
    border: 1px solid var(--rl-border, #23354d) !important;
    border-radius: 8px !important;
    box-shadow: var(--rl-shadow-card, 0 4px 20px 0 rgba(0, 0, 0, 0.28)) !important;
    transition: border-color 0.2s ease;
}
.glass-panel-orange:hover {
    border-color: var(--rl-border-strong, #3b5278) !important;
}
.fc {
    --fc-border-color: var(--rl-border, #1e293b);
    --fc-page-bg-color: var(--rl-surface, #121c2e);
    --fc-neutral-bg-color: var(--rl-surface-2, #0d1527);
    --fc-today-bg-color: var(--rl-accent-soft, rgba(204, 255, 0, 0.08));
    --fc-list-event-hover-bg-color: var(--rl-surface-hover, #1e293b);
    color: var(--rl-text, #f8fafc);
}
.fc .fc-toolbar-title{font-size: 0.95rem;font-weight:700;color:var(--rl-text, #f8fafc)}
#loader[data-hidden="1"] { pointer-events: none !important; }
#ph-sidebar-backdrop.hidden { display: none !important; }
[v-cloak]{display:none !important;}
.fc .fc-button{background:var(--rl-surface-2, #0d1527);border-color:var(--rl-border, rgba(255,255,255,0.1));color:var(--rl-text-secondary, #94a3b8);border-radius:4px !important}
.fc .fc-button:hover{background:var(--rl-surface-hover, #1e293b);color:var(--rl-accent, #ccff00);border-color:var(--rl-accent, #ccff00)}
.fc .fc-button-primary:not(:disabled).fc-button-active,
.fc .fc-button-primary:not(:disabled):active{background:var(--rl-accent, #ccff00) !important;border-color:var(--rl-accent, #ccff00) !important;color:var(--rl-accent-fg, #050a14) !important}
.fc-col-header-cell-cushion { color: var(--rl-muted, #94a3b8) !important; text-decoration: none !important; font-size: 0.75rem; font-weight: 600; text-transform: uppercase; }
.fc-daygrid-day-number { color: var(--rl-muted, #64748b) !important; font-family: 'JetBrains Mono', monospace; text-decoration: none; font-size: 0.75rem; }

/* Custom Scrollbar for Modal and Content Panes */
.custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: var(--rl-surface, rgba(15, 23, 42, 0.6)); }
.custom-scrollbar::-webkit-scrollbar-thumb { background: var(--rl-border-strong, #334155); border-radius: 3px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: var(--rl-muted, #475569); }


.fc-event {
    cursor: pointer;
    background-color: var(--rl-surface-2, #121c2e) !important;
    border: 1px solid var(--rl-border, rgba(255, 255, 255, 0.08)) !important;
    border-left: 3.5px solid var(--rl-muted, #64748b) !important;
    border-radius: 5px !important;
    padding: 2px 5px !important;
    font-size: 0.72rem !important;
    font-weight: 600 !important;
    color: var(--rl-text, #ffffff) !important;
}
.fc-event-main, .fc-event-title {
    color: var(--rl-text, #ffffff) !important;
    font-weight: 600 !important;
    letter-spacing: -0.01em !important;
}
.fc-event.difficulty-easy{border-left:3.5px solid #10b981 !important}
.fc-event.difficulty-moderate{border-left:3.5px solid #f59e0b !important}
.fc-event.difficulty-hard{border-left:3.5px solid #ef4444 !important}

/* Locked session styling */
.fc-event.locked-session {
    opacity: 0.7;
    filter: grayscale(0.5);
    cursor: pointer;
    border-style: dashed !important;
    background-image: repeating-linear-gradient(45deg, rgba(255,255,255,0.03) 0, rgba(255,255,255,0.03) 10px, transparent 10px, transparent 20px);
}
.fc-event.locked-session:hover {
    opacity: 1;
    filter: grayscale(0);
    transform: translateY(-1px);
}
.fc-event.locked-session .fc-event-title {
    font-weight: bold;
    display: flex;
    align-items: center;
    gap: 4px;
}

/* Workout Type Color Coding (High Contrast: Pure White Text + Distinct Vibrant Left Accent Border) */
.fc-event.workout-easy_run {
  border-left: 3.5px solid #10b981 !important;
  background-color: rgba(16, 185, 129, 0.12) !important;
}
.fc-event.workout-recovery_run {
  border-left: 3.5px solid #14b8a6 !important;
  background-color: rgba(20, 184, 166, 0.12) !important;
}
.fc-event.workout-long_run {
  border-left: 3.5px solid #38bdf8 !important;
  background-color: rgba(56, 189, 248, 0.12) !important;
}
.fc-event.workout-long_run_quality, .fc-event[class*="workout-long_run_q"] {
  border-left: 3.5px solid #0ea5e9 !important;
  background-color: rgba(14, 165, 233, 0.12) !important;
}
.fc-event.workout-interval {
  border-left: 3.5px solid #ef4444 !important;
  background-color: rgba(239, 68, 68, 0.12) !important;
}
.fc-event.workout-tempo, .fc-event.workout-tempo_run, .fc-event[class*="workout-tempo"] {
  border-left: 3.5px solid #f59e0b !important;
  background-color: rgba(245, 158, 11, 0.12) !important;
}
.fc-event.workout-strength {
  border-left: 3.5px solid #a855f7 !important;
  background-color: rgba(168, 85, 247, 0.12) !important;
}
.fc-event.workout-rest {
  border-left: 3.5px solid #64748b !important;
  background-color: rgba(100, 116, 139, 0.10) !important;
}
/* Pace-based Workouts (Marathon Pace, Half Marathon Pace, 10K Pace, 5K Pace, Threshold Pace, Race Pace, etc.) */
.fc-event.workout-pace,
.fc-event[class*="workout-"][class*="_pace"],
.fc-event[class*="workout-"][class*="-pace"],
.fc-event.workout-marathon,
.fc-event.workout-marathon_pace,
.fc-event[class*="workout-marathon"] {
  border-left: 3.5px solid #06b6d4 !important;
  background-color: rgba(6, 182, 212, 0.14) !important;
}
.fc-event.workout-progression, .fc-event[class*="workout-progr"] {
  border-left: 3.5px solid #818cf8 !important;
  background-color: rgba(129, 140, 248, 0.12) !important;
}
.fc-event.workout-stride, .fc-event.workout-strides, .fc-event[class*="workout-stride"] {
  border-left: 3.5px solid #eab308 !important;
  background-color: rgba(234, 179, 8, 0.12) !important;
}
.fc-event.workout-plyometrics, .fc-event.workout-plyometric, .fc-event[class*="workout-plyom"],
.fc-event.workout-yoga, .fc-event.workout-cycling, .fc-event.workout-cross_training {
  border-left: 3.5px solid #c084fc !important;
  background-color: rgba(192, 132, 252, 0.12) !important;
}
.fc-event.workout-repetition, .fc-event.workout-hill, .fc-event.workout-hill_repeats, .fc-event.workout-hill_repeat, .fc-event[class*="workout-hill"] {
  border-left: 3.5px solid #ec4899 !important;
  background-color: rgba(236, 72, 153, 0.12) !important;
}
.fc-event.workout-race {
  border-left: 3.5px solid #f97316 !important;
  background-color: rgba(249, 115, 22, 0.14) !important;
}
.fc-event.workout-threshold, .fc-event.workout-treshold, .fc-event.workout-sub_threshold, .fc-event.workout-sub-threshold, .fc-event.workout-lt1, .fc-event.workout-lt2 {
  border-left: 3.5px solid #f59e0b !important;
  background-color: rgba(245, 158, 11, 0.14) !important;
}
.fc-event.workout-time_trial {
  border-left: 3.5px solid #ff5722 !important;
  background-color: rgba(255, 87, 34, 0.14) !important;
}


/* Mobile List View Styling (Clean Card Style) */
.fc-list { border: none !important; background: transparent !important; }
.fc-list-day-cushion { background-color: transparent !important; padding: 6px 12px !important; }
.fc-list-day-text, .fc-list-day-side-text { font-size: 0.8rem; font-weight: 700; color: var(--rl-muted, #64748b); text-transform: uppercase; }
.fc-list-event td { border: none !important; }
.fc-list-event { 
    background-color: var(--rl-surface-2, #0d1527) !important; 
    border-radius: 6px !important; 
    margin-bottom: 6px !important; 
    display: block !important; 
    position: relative !important;
    border: 1px solid var(--rl-border, rgba(255, 255, 255, 0.04)) !important;
}
/* Hack to make table rows look like cards with spacing */
.fc-list-table { border-collapse: separate; border-spacing: 0 6px; }
.fc-list-event:hover td { background-color: transparent !important; }
.fc-list-event-graphic { display: none; } /* Hide the little dot */
.fc-list-event-time { display: none !important; } /* Hide confusing All-day indicators */
.fc-list-event-title { color: var(--rl-text, #f1f5f9) !important; font-weight: 600 !important; font-size: 0.82rem !important; padding: 8px 12px !important; }

/* Color coding for list view cards based on difficulty class injected via JS */
.fc-list-event.difficulty-easy { border-left: 3px solid #10b981 !important; }
.fc-list-event.difficulty-moderate { border-left: 3px solid #f59e0b !important; }
.fc-list-event.difficulty-hard { border-left: 3px solid #ef4444 !important; }

/* Color coding for list view by workout type */
.fc-list-event.workout-easy_run { border-left: 3px solid #10b981 !important; }
.fc-list-event.workout-long_run { border-left: 3px solid #3b82f6 !important; }
.fc-list-event.workout-long_run_quality, .fc-list-event[class*="workout-long_run_q"] { border-left: 3px solid #0284c7 !important; }
.fc-list-event.workout-interval { border-left: 3px solid #ef4444 !important; }
.fc-list-event.workout-tempo, .fc-list-event.workout-tempo_run, .fc-list-event[class*="workout-tempo"] { border-left: 3px solid #f59e0b !important; }
.fc-list-event.workout-strength { border-left: 3px solid #8b5cf6 !important; }
.fc-list-event.workout-race { border-left: 3px solid #f97316 !important; }
.fc-list-event.workout-rest { border-left: 3px solid #64748b !important; }
.fc-list-event.workout-pace,
.fc-list-event[class*="workout-"][class*="_pace"],
.fc-list-event[class*="workout-"][class*="-pace"],
.fc-list-event.workout-marathon,
.fc-list-event.workout-marathon_pace,
.fc-list-event[class*="workout-marathon"] { border-left: 3px solid #06b6d4 !important; }
.fc-list-event.workout-progression, .fc-list-event[class*="workout-progr"] { border-left: 3px solid #818cf8 !important; }
.fc-list-event.workout-stride, .fc-list-event.workout-strides, .fc-list-event[class*="workout-stride"] { border-left: 3px solid #f59e0b !important; }
.fc-list-event.workout-plyometrics, .fc-list-event.workout-plyometric, .fc-list-event[class*="workout-plyom"],
.fc-list-event.workout-yoga, .fc-list-event.workout-cycling, .fc-list-event.workout-cross_training { border-left: 3px solid #a855f7 !important; }
.fc-list-event.workout-repetition, .fc-list-event.workout-hill, .fc-list-event.workout-hill_repeats, .fc-list-event.workout-hill_repeat, .fc-list-event[class*="workout-hill"] { border-left: 3px solid #d946ef !important; }
.fc-list-event.workout-threshold, .fc-list-event.workout-treshold, .fc-list-event.workout-sub_threshold, .fc-list-event.workout-sub-threshold, .fc-list-event.workout-lt1, .fc-list-event.workout-lt2 { border-left: 3px solid #f59e0b !important; }
.fc-list-event.workout-recovery_run { border-left: 3px solid #14b8a6 !important; }
.fc-list-event.workout-time_trial { border-left: 3px solid #ff5722 !important; }

@media (max-width: 640px) {
    .fc .fc-header-toolbar {
        margin-bottom: 0.75rem;
    }

    .fc .fc-toolbar {
        gap: 0.35rem;
        flex-wrap: wrap;
    }

    .fc .fc-toolbar-chunk:nth-child(2) {
        order: 0;
        flex: 1 1 100%;
        display: flex;
        justify-content: center;
    }

    .fc .fc-toolbar-chunk:nth-child(1),
    .fc .fc-toolbar-chunk:nth-child(3) {
        order: 1;
        flex: 1 1 50%;
        display: flex;
        align-items: center;
    }

    .fc .fc-toolbar-chunk:nth-child(1) {
        justify-content: flex-start;
    }

    .fc .fc-toolbar-chunk:nth-child(3) {
        justify-content: flex-end;
    }

    .fc .fc-toolbar-title {
        font-size: 1rem;
        line-height: 1.15;
        text-align: center;
        margin: 0.15rem 0;
    }

    .fc .fc-button {
        padding: 0.35rem 0.55rem;
        font-size: 0.75rem;
        line-height: 1;
        border-radius: 0.8rem;
    }

    .fc .fc-button-group {
        gap: 0.35rem;
    }

    .fc .fc-button-group > .fc-button {
        border-radius: 0.8rem;
    }
}

/* Fix chat box overlap with mobile dock */
#chatbox-toggle {
    transition: bottom 0.3s ease-in-out, transform 0.3s ease;
}

@media (max-width: 767px) {
    #chatbox-toggle {
        display: none !important;
    }

    #ph-chatbox {
        display: none !important;
    }
}

/* Training Checkin Modal Styles */
.training-checkin {
    position: fixed;
    inset: 0;
    z-index: 9998;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0.75rem;
    overflow: hidden;
}
.tc-backdrop {
    position: fixed;
    inset: 0;
    background-color: rgba(0, 0, 0, 0.8);
    z-index: 1;
}
.tc-dialog {
    position: relative;
    z-index: 2;
    width: 100%;
    max-width: 42rem;
    max-height: 88vh;
    display: flex;
    flex-direction: column;
    border-radius: 0.5rem;
    border: 1px solid var(--rl-border, #1e293b);
    background-color: var(--rl-bg, #020617);
    color: var(--rl-text-secondary, #e2e8f0);
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
    overflow: hidden;
}
.tc-header {
    flex-shrink: 0;
    border-bottom: 1px solid var(--rl-border, #1e293b);
    padding: 0.875rem 1.25rem;
    background-color: var(--rl-surface, #0f172a);
}
.tc-heading {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 0.75rem;
}
.tc-eyebrow {
    font-size: 0.625rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--rl-accent, #ccff00);
    margin-bottom: 0.25rem;
}
.tc-header h2 {
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--rl-text, #ffffff);
    line-height: 1.3;
}
.tc-close {
    width: 1.75rem;
    height: 1.75rem;
    border-radius: 0.375rem;
    background-color: var(--rl-surface-2, #1e293b);
    border: 1px solid var(--rl-border-strong, #334155);
    color: var(--rl-muted, #94a3b8);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 1rem;
    font-weight: bold;
    flex-shrink: 0;
    transition: all 0.15s ease;
}
.tc-close:hover {
    background-color: var(--rl-surface-hover, #334155);
    color: var(--rl-text, #ffffff);
}
.tc-muted {
    font-size: 0.6875rem;
    color: var(--rl-muted, #94a3b8);
    margin-top: 0.25rem;
}
.tc-status {
    font-size: 0.6875rem;
    color: #38bdf8;
    margin-top: 0.25rem;
}
.tc-alert {
    font-size: 0.6875rem;
    color: #f43f5e;
    margin-top: 0.25rem;
}
.tc-program {
    margin-top: 0.5rem;
    padding-top: 0.5rem;
    border-top: 1px solid var(--rl-border, rgba(30, 41, 59, 0.8));
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
    font-size: 0.6875rem;
    font-weight: 600;
    color: var(--rl-text, #f8fafc);
}
.tc-body {
    flex: 1 1 0%;
    overflow-y: auto;
    padding: 1rem 1.25rem;
    background-color: var(--rl-bg, #020617);
    display: flex;
    flex-direction: column;
    gap: 1rem;
}
.tc-fields {
    border: 0;
    padding: 0;
    margin: 0;
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 0.875rem;
}
.tc-group {
    border: 0;
    padding: 0;
    margin: 0;
    min-width: 0;
}
.tc-group legend {
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--rl-text, #ffffff);
    margin-bottom: 0.375rem;
    display: flex;
    align-items: center;
    gap: 0.375rem;
}
.tc-number {
    display: inline-block;
    font-size: 0.625rem;
    font-family: monospace;
    color: var(--rl-accent, #ccff00);
    font-weight: 800;
}
.tc-options {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.5rem;
}
.tc-options-two {
    grid-template-columns: repeat(2, minmax(0, 1fr));
}
@media (max-width: 640px) {
    .tc-options {
        grid-template-columns: 1fr;
    }
}
.tc-option {
    padding: 0.625rem;
    border-radius: 0.375rem;
    border: 1px solid var(--rl-border, #1e293b);
    background-color: var(--rl-surface, rgba(15, 23, 42, 0.6));
    text-align: left;
    color: var(--rl-text-secondary, #cbd5e1);
    cursor: pointer !important;
    transition: all 0.15s ease;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    user-select: none;
}
.tc-option:hover {
    border-color: var(--rl-border-strong, #334155);
    background-color: var(--rl-surface-2, #0f172a);
}
.tc-option.is-selected {
    border-color: var(--rl-accent, #ccff00) !important;
    background-color: var(--rl-surface-2, #0f172a) !important;
    box-shadow: 0 0 0 1px var(--rl-accent, #ccff00) !important;
    color: var(--rl-text, #ffffff) !important;
}
.tc-option-title {
    font-size: 0.75rem;
    font-weight: 700;
    color: var(--rl-text, #ffffff);
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.125rem;
}
.tc-mark {
    width: 0.875rem;
    height: 0.875rem;
    border-radius: 9999px;
    border: 1px solid var(--rl-border-strong, #334155);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.5625rem;
}
.tc-option.is-selected .tc-mark {
    border-color: var(--rl-accent, #ccff00);
    background-color: var(--rl-accent, #ccff00);
    color: var(--rl-accent-fg, #020617);
    font-weight: bold;
}
.tc-option-note {
    font-size: 0.6875rem;
    color: var(--rl-muted, #94a3b8);
    line-height: 1.3;
}
.tc-summary {
    border-radius: 0.375rem;
    border: 1px solid var(--rl-border-strong, rgba(6, 182, 212, 0.3));
    background-color: var(--rl-accent-soft, rgba(6, 182, 212, 0.05));
    padding: 0.625rem 0.75rem;
}
.tc-summary h3 {
    font-size: 0.6875rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--rl-text, #ffffff);
    margin-bottom: 0.25rem;
}
.tc-summary p {
    font-size: 0.6875rem;
    color: var(--rl-text-secondary, #e2e8f0);
    line-height: 1.4;
}
.tc-details {
    padding-top: 0.25rem;
}
.tc-details-toggle {
    font-size: 0.6875rem;
    color: var(--rl-muted, #94a3b8);
    background: none;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    font-weight: 500;
    padding: 0;
}
.tc-details-toggle:hover {
    color: var(--rl-text, #f1f5f9);
}
.tc-details-body {
    margin-top: 0.5rem;
    padding-top: 0.5rem;
    border-top: 1px solid var(--rl-border, #1e293b);
    display: flex;
    flex-direction: column;
    gap: 0.5rem;
}
.tc-details-body dl {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 0.5rem;
}
@media (max-width: 768px) {
    .tc-details-body dl {
        grid-template-columns: 1fr;
    }
}
.tc-details-body dl > div {
    border-radius: 0.375rem;
    border: 1px solid var(--rl-border, #1e293b);
    background-color: var(--rl-surface, rgba(15, 23, 42, 0.6));
    padding: 0.5rem;
}
.tc-details-body dt {
    font-size: 0.625rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--rl-muted, #94a3b8);
    margin-bottom: 0.25rem;
}
.tc-details-body dd strong {
    font-size: 0.6875rem;
    font-weight: 700;
    color: var(--rl-text, #ffffff);
    display: block;
    margin-bottom: 0.125rem;
}
.tc-details-body dd p {
    font-size: 0.625rem;
    color: var(--rl-text-secondary, #cbd5e1);
    line-height: 1.3;
}
.tc-footer {
    flex-shrink: 0;
    border-top: 1px solid var(--rl-border, #1e293b);
    padding: 0.75rem 1.25rem;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 0.625rem;
    border-bottom-left-radius: 0.5rem;
    border-bottom-right-radius: 0.5rem;
    background-color: var(--rl-surface, #0f172a);
}
.tc-actions {
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.tc-cancel {
    padding: 0.375rem 0.875rem;
    border-radius: 0.375rem;
    background-color: var(--rl-surface-2, #1e293b);
    border: 1px solid var(--rl-border-strong, #334155);
    color: var(--rl-text-secondary, #e2e8f0);
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    cursor: pointer;
    transition: all 0.15s ease;
}
.tc-cancel:hover {
    background-color: var(--rl-surface-hover, #334155);
    color: var(--rl-text, #ffffff);
}
.tc-save {
    padding: 0.375rem 1rem;
    border-radius: 0.375rem;
    background-color: var(--rl-accent, #ccff00);
    border: none;
    color: var(--rl-accent-fg, #080a0d);
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    cursor: pointer;
    transition: all 0.15s ease;
}
.tc-save:hover {
    background-color: var(--rl-accent-hover, #bef264);
}
.tc-save:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}

/* Weekly Mileage Badge on Sunday cells in Month Grid */
.fc-daygrid-day.fc-day-sun .fc-daygrid-day-top {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    justify-content: space-between !important;
    padding: 2px 4px !important;
}
.rl-weekly-mileage-badge {
    margin-right: auto !important;
    line-height: 1 !important;
    white-space: nowrap !important;
    z-index: 2;
    pointer-events: auto;
}
.rl-weekly-mileage-badge span {
    white-space: nowrap !important;
    letter-spacing: -0.02em;
}

/* The calendar has its own actions. Keep the dashboard navigation in reach. */
#runner-dashboard-shell:has(#tab-btn-calendar.active) :is(.runner-status-grid, .runner-command__actions, .runner-mobile-utility) {
    display: none;
}
#runner-dashboard-shell:has(#tab-btn-calendar.active) .runner-command__top {
    display: none;
}
@media (max-width: 767px) {
    #runner-dashboard-shell:has(#tab-btn-calendar.active) .runner-command { display: none; }
}
#runner-calendar-section, #runner-program-calendar {
    scroll-margin-top: 6rem;
    font-variant-numeric: tabular-nums;
    color: var(--rl-text);
}
:is(#runner-calendar-section, #runner-program-calendar) :is(button,a):focus-visible, .agenda-header :is(button,a):focus-visible {
    outline: 2px solid var(--rl-text);
    outline-offset: 2px;
}
.agenda-tabs button, .agenda-header :is(button,a), .agenda-toolbar button, .agenda-layout button { min-height: 44px; }
.agenda-header :is(button,a) { display: inline-flex; justify-content: center; align-items: center; font-size: .8rem; }
.agenda-toolbar, .agenda-nav, .agenda-session, .agenda-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: .6rem;
}
.agenda-toolbar { flex-wrap: wrap; margin-bottom: 1rem; }
.agenda-toolbar h2 { font: 700 clamp(1.4rem,3vw,2rem)/1.15 var(--rl-font-heading, sans-serif); }
.agenda-switch, .agenda-summary, .agenda-list {
    background: var(--rl-surface);
    border: 1px solid var(--rl-border);
    border-radius: .65rem;
}
.agenda-switch { display: flex; padding: 3px; }
.agenda-switch button, .agenda-actions button { font-size: .82rem; font-weight: 600; padding: 0 .8rem; border-radius: .45rem; }
.agenda-switch [aria-pressed="true"] { color: var(--rl-accent-fg); background: var(--rl-accent); }
.agenda-layout { display: grid; gap: 1rem; align-items: start; grid-template-columns: minmax(0,1fr); }
.agenda-summary { padding: 1rem; }
.agenda-nav { margin: -.4rem -.5rem 0; }
.agenda-nav h3 { font-weight: 700; text-align: center; font-size: 1rem; }
.agenda-nav button, .agenda-add { width: 44px; border-radius: .4rem; font-size: 1.5rem; }
.agenda-total { display: grid; grid-template-columns: 1fr 1fr; margin: 1rem 0; color: var(--rl-muted); font-size: .85rem; }
.agenda-total strong { font-size: clamp(1.8rem,3vw,2.5rem); line-height: 1.2; color: var(--rl-text); letter-spacing: -.04em; }
.agenda-chart { display: grid; grid-template-columns: repeat(7,1fr); text-align: center; color: var(--rl-muted); font-size: .74rem; }
.agenda-track { display: flex; align-items: end; background: var(--rl-surface-2); height: 5rem; margin: 0 18% .4rem; border-radius: .25rem; }
.agenda-track span { width: 100%; background: var(--rl-text); border-radius: .25rem; }
.agenda-chart .current span { background: var(--rl-accent); }
.agenda-actions { margin-top: 1rem; }
.agenda-actions button { border: 1px solid var(--rl-border); flex: 1; }
.agenda-day { display: grid; grid-template-columns: 3.5rem minmax(0,1fr) 44px; align-items: center; gap: .75rem; padding: .85rem; }
.agenda-day + .agenda-day, .agenda-session + .agenda-session { border-top: 1px solid var(--rl-border); }
.agenda-day.current { box-shadow: inset 4px 0 var(--rl-accent); background: var(--rl-surface-2); }
.agenda-day time { text-align: center; font-size: .8rem; }
.agenda-day time strong { display: block; font-size: 1.35rem; line-height: 1.2; }
.agenda-today { font-weight: 700; font-size: .75rem; margin-bottom: .2rem; }
.agenda-session { width: 100%; text-align: left; padding: .45rem 0; overflow-wrap: anywhere; }
.agenda-session strong { display: block; font-size: 1rem; text-transform: capitalize; }
.agenda-session small, .agenda-status, .agenda-empty { font-size: .81rem; color: var(--rl-muted); }
.agenda-status { flex-shrink: 0; }
.agenda-status.done { font-weight: 700; color: var(--rl-text); }
.agenda-layout button:hover { background: var(--rl-surface-hover, var(--rl-surface-2)); }
@media (min-width: 960px) {
    .agenda-layout { grid-template-columns: minmax(19rem, 1fr) minmax(0, 2fr); }
}
@media (max-width: 600px) {
    .agenda-day { grid-template-columns: 2.5rem minmax(0,1fr) 44px; padding: .65rem .35rem; gap: .5rem; }
    .agenda-session { align-items: start; flex-direction: column; gap: .15rem; }
    .agenda-switch { width: 100%; }
    .agenda-switch button { flex: auto; padding: 0 .35rem; }
    .agenda-track { height: 2.25rem; }
    .agenda-total, .agenda-actions { margin-block: .5rem 0; }
    .agenda-chart { margin-top: .6rem; }
}
</style>
