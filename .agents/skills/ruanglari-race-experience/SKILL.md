---
name: ruanglari-race-experience
description: Builds and extends RuangLari Race Calendar (/jadwal-lari), Event Directory Detail (/event-lari/{slug}), city/category archives, and organizer submission flows with trustworthy event data, List/Calendar views, and clear registration handoffs while preserving EO custom event microsites (/event/{slug}).
---

# RuangLari Race Experience

Use for Race Calendar (`/jadwal-lari`), Event Directory Detail (`/event-lari/{slug}`), city/category archives (`/event-lari-di-{city}`, `/jadwal-{category}`), and organizer event submission flows.

> **Protection Rule**: Do NOT overwrite EO custom microsite themes under `resources/views/events/themes/*` (served via `/event/{slug}`).

## Read First
- `.agents/AGENTS.md`
- `.agents/skills/ruanglari-design-system/SKILL.md`
- `app/Http/Controllers/PublicRunningEventController.php`, `resources/views/events/landing.blade.php`, `resources/views/events/running-event-detail.blade.php`, `resources/views/events/city-archive.blade.php`, and `resources/views/events/category-archive.blade.php`.

## Race Discovery Page (`/jadwal-lari`)
- Editorial Race Hero with featured next upcoming race card + live platform stats from DB.
- High-contrast Quick Search bar (keyword + month + submit) right below hero.
- Directory 2-column layout: Sticky Filter Sidebar (desktop) / Slide-up Filter Drawer (mobile) for time, city, distance, and race type + Results Column supporting **List View** and **Interactive Calendar View** switch.
- Structured event row metadata: thumbnail, bold day/month block, city/race type, registration status, venue, distance tags, and direct detail arrow.
- 12-Month dark navigation strip, Organizer CTA + Submit Event handoff, 3-step How It Works, and FAQ accordion.
- Clear empty state with 1-click filter reset.

## Event Detail Page (`/event-lari/{slug}`)
- Dark editorial Hero with Breadcrumbs, race type badge, display H1, city/venue, and 3-column hero metadata strip.
- 2-column layout: Left content column (Overview, Key Facts strip, Categories/Benefits, Race Schedule, Venue Map/Link, Organizer card, Share/Copy-Link) + Right sticky column (Registration Handoff card, Live Countdown card, Add-to-Calendar `.ics` button).
- Never fabricate ticket prices, quotas, cutoff dates, or schedules — show real DB values or clearly state "Cek halaman resmi penyelenggara" when unavailable.
- Preserve existing SEO metadata, JSON-LD (`SportsEvent` / `Event`), and ratings/reviews if present.

## Finish Criteria
Verify filters, sort, List/Calendar view toggle, slug resolution, mobile filter drawer, registration handoff links, countdown timer, and Dark + Editorial 2027 theme contrast.
