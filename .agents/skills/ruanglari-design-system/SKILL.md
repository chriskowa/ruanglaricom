---
name: ruanglari-design-system
description: Applies, audits, and extends the RuangLari 2027 visual identity, design tokens, typography, layout rhythm, responsive patterns, and interaction language inside the RuangLari Laravel codebase. Use when styling any RuangLari page or restoring visual consistency across Dark and Editorial 2027 themes.
---

# RuangLari 2027 Design System

Use this skill when creating or restyling any RuangLari public page, shared shell, or editorial component.

For the full original token and brand voice reference, read [references/DESIGN_SYSTEM_2027.md](./references/DESIGN_SYSTEM_2027.md).

## Required Context
1. Read workspace `.agents/AGENTS.md` and `resources/css/ruanglari-theme.css`.
2. Inspect `resources/css/ruanglari-2027.css` and at least one live RuangLari page closest to your task (`home/index.blade.php`, `blog/index.blade.php`, `events/landing.blade.php`, or `challenges/show.blade.php`).
3. Preserve Centralized Theme System compatibility (`AppSettings::resolvePageTheme(...)`, `data-rl-theme`, `data-rl-mode`) so every page renders sharply on both **Dark default** (`dark-lime`, `dark-orange`, etc.) and **Editorial 2027** (`editorial-2027`) / Light presets.

## Visual Rules
- **Brand Direction**: Editorial running culture x performance technology — confident, tactile, purposeful, and human.
- **2027 Signature Palette (`editorial-2027` preset)**:
  - Deep Ink & Forest surfaces: `#101713` (`--ink`), `#18221C` (`--ink-2`), `#202C24` (`--ink-3`), `#294D3B` (`--forest`)
  - Warm Paper light canvases: `#F1F0E9` (`--paper`), `#E7E8DF` (`--paper-2`), `#FBFCF7` (`--white`)
  - Muted secondary text: `#9BA79E` (on dark), `#657168` (on light)
  - Accents: Electric Lime `#D5FF58` (deliberate primary action/highlight) & Performance Orange `#FF754E` (sparing secondary accent)
- **Typography**:
  - **Default Dark/Platform Presets**: `Inter Tight` (display/headings), `Inter` (body), `JetBrains Mono` (metadata/telemetry, `tabular-nums`).
  - **Editorial 2027 Preset (`[data-rl-theme="editorial-2027"]`)**: `Space Grotesk` (display), `DM Sans` (body), `DM Mono` (metadata/labels) via `--rl-font-heading`, `--rl-font-body`, `--rl-mono`.
- **Composition**: Strong typographic hierarchy (`clamp()`), generous whitespace, hairline dividers, asymmetric editorial grids, and documentary running photography. Avoid repetitive identical 3-card grids, generic SaaS gradients, `emerald-*` classes, and emojis.

## Implementation Protocol
1. Reuse `--rl-*` and `--rl27-*` CSS variables in `resources/css/ruanglari-theme.css` and `resources/css/ruanglari-2027.css` — never scatter arbitrary `bg-[#...]` Tailwind classes across Blade templates.
2. Keep motion restrained (subtle reveal, hover lift, purposeful transitions) and always honor `@media (prefers-reduced-motion: reduce)`.
3. Verify contrast (>= 4.5:1), keyboard focus (`:focus-visible`), mobile reading order, and solid/opaque surface clarity.
4. Never fabricate official race dates, ticket prices, sponsor relationships, participant counts, or testimonials.

## Finish Criteria
The page feels unmistakably part of the unified RuangLari 2027 ecosystem under both Dark default and Editorial 2027 themes without mechanically copying another page's layout.
