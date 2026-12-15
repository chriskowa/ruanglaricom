---
name: ruanglari-page-builder
description: Plans, creates, and extends RuangLari 2027 website pages in Laravel Blade while preserving the Centralized Theme System, shared navigation/footer, responsive behavior, and lightweight vanilla JS architecture. Use when adding a new product page or redesigning an existing public module.
---

# RuangLari Page Builder

Use this skill for any new RuangLari page or substantial page redesign.

## Before Editing
1. Read `.agents/AGENTS.md`, `.agents/skills/ruanglari-design-system/SKILL.md`, and the target controller/routes in `routes/web.php`.
2. Inspect the closest existing 2027-aligned Blade page (`home/index.blade.php`, `blog/index.blade.php`, `events/landing.blade.php`, or `challenges/show.blade.php`) to reuse shared tokens and patterns.
3. Preserve existing live SEO routes, controllers, JSON-LD schemas, Eloquent queries, and AJAX endpoints — never break working backend integrations or EO custom event themes (`/event/{slug}`).

## Build Workflow
1. Define the route, audience, user task, primary CTA, secondary CTA, sections, and required interactions.
2. Extend `layouts.pacerhub` with `['supportsLightTheme' => true]` (or a dedicated layout bound to `AppSettings::resolvePageTheme(...)`), keeping page-specific styles in `resources/css/ruanglari-2027.css` and minimal vanilla JS.
3. Reuse `--rl-*` and `--rl27-*` CSS tokens so the page adapts cleanly across Dark default (`dark-lime`, `dark-orange`, etc.) and Editorial 2027 (`editorial-2027`) / Light presets without arbitrary `bg-[#...]` classes.
4. Design desktop and mobile as intentional compositions, checking 360px, 768px, 1024px, and 1440px widths.
5. Implement real interaction states: skeleton/loading, empty state with filter reset, validation errors, keyboard support, visible focus, and `prefers-reduced-motion`.
6. Keep all metrics and data strictly grounded in database records (never hardcode fake numbers or fake testimonials).

## Quality Gate
- Run `npm run build` and `php artisan view:clear`.
- Run PHP syntax lint (`php -l`) and Blade compilation check on all edited files.
- Verify live rendering under both Dark (`dark-lime`) and Editorial 2027 (`editorial-2027`) presets.
- Follow `.agents/skills/ruanglari-quality-audit/SKILL.md` before final handoff.
