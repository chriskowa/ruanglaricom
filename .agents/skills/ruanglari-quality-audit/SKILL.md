---
name: ruanglari-quality-audit
description: Audits RuangLari Laravel frontend pages for PHP/Blade syntax, broken routes and assets, responsive layout, accessibility, Dark & Editorial 2027 contrast, interaction correctness, and truthful data before handoff.
---

# RuangLari Quality Audit

Use after creating or modifying any RuangLari page or shared CSS/layout component.

## Audit Sequence
1. Read `.agents/AGENTS.md` and check all modified controllers, Blade views, and CSS files.
2. Run `npm run build` and `php artisan view:clear` to verify Vite compilation and fresh compiled Blade views.
3. Run `php -l` on all modified PHP files and compile + lint every modified `.blade.php` template.
4. Scan edited templates and CSS for `AGENTS.md` compliance:
   - Zero `emerald-*` classes or emerald hexes (`#10B981`, `#059669`, `#047857`, `#022C22`).
   - Zero emoji characters in UI markup.
   - Zero mixed `@php(...)` and `@php ... @endphp` directives in the same Blade file.
   - Zero arbitrary `bg-[#...]` Tailwind utility classes.
5. Render modified views under both **Dark default (`dark-lime`)** and **Editorial 2027 (`editorial-2027`)** / Light presets and verify HTTP 200 responses against live local routes where MySQL is available.
6. Check responsive breakpoints (`360px`, `768px`, `1024px`, `1440px`), keyboard navigation, visible `:focus-visible` states, `prefers-reduced-motion`, image `alt` & `loading="lazy"`, and truthful DB-backed data.

## Report Format
- **Pass**: verified and working.
- **Needs attention**: minor issue that does not block usage.
- **Blocker**: broken route, PHP/Blade exception, unreadable contrast, or nonfunctional primary CTA.

Always state honestly what was verified programmatically vs what requires live browser inspection.
