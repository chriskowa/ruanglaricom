# RuangLari 2027 — Project Instructions

These instructions apply to all work in this repository.

## Product and design intent
- Treat this repository as the unified RuangLari 2027 frontend concept: a running ecosystem for runners, event organizers, and the running community in Indonesia.
- The visual direction is premium editorial running culture combined with performance technology. Avoid generic SaaS/Bootstrap layouts, repeated identical cards, artificial-looking gradients, and decorative elements without purpose.
- Preserve the established visual identity: deep ink/forest surfaces, warm paper backgrounds, electric lime accents, restrained orange highlights, strong Space Grotesk display typography, DM Sans body typography, and DM Mono metadata.
- Keep visual rhythm intentional: mix editorial grids, large photography, typographic moments, data displays, and clear whitespace.

## Existing routes
- `/index.html` — ecosystem homepage
- `/journal/index.html` — Journal landing
- `/journal/article.html?slug=aerobic-base` — Journal article detail example
- `/races/index.html` — Race Calendar landing
- `/buat-program-lari/index.html` — interactive running-program builder and four-week preview
- `/users/runners/index.html` — Run Connect social-running community feed and runner discovery
- `/races/event.html?slug=psmti-imlek-fun-run-78k` — Event detail example
- `/references/miles-beyond-challenge/index.html` — separate reference concept only; not part of RuangLari navigation

## Implementation rules
- Before creating a page, inspect `DESIGN_SYSTEM.md`, `docs/ROUTES_AND_PAGE_MAP.md`, and the closest existing page/interaction.
- Reuse current design tokens and existing patterns before introducing new ones. If a new token is needed, document it in `DESIGN_SYSTEM.md`.
- Keep this prototype lightweight: semantic HTML, CSS, and vanilla JavaScript unless the user explicitly requests a framework migration.
- Do not replace or rewrite working pages wholesale when the request is to add or extend one page. Make focused changes and preserve existing routes and interactions.
- Use responsive, mobile-first layouts. Check 360px, 768px, 1024px, and 1440px widths.
- Use accessible landmarks, labels, keyboard-operable controls, visible focus states, descriptive image alt text, and `prefers-reduced-motion` support.
- Lazy-load below-the-fold images. Use remote image sources only when appropriate; do not claim an image is locally stored if it is loaded from a CDN.
- Keep navigation links local when a matching prototype route exists. For product areas not yet prototyped, clearly preserve the official RuangLari destination or mark the route as a planned page.
- Never invent official race dates, ticket prices, sponsor relationships, event details, participant counts, or testimonials. Clearly label illustrative data as demo content.
- Forms, payments, authentication, newsletter, organizer submissions, and training-program generation are frontend demonstrations unless a backend/API is explicitly connected and verified. Training previews are illustrative and are not coach-reviewed prescriptions. Run Connect profiles, feed activity, rankings, stories, meetups, groups, and challenges are demo content; social actions operate in the current page session only and are not synchronized with a production account.
- Avoid adding dependencies or build tooling without a clear need. The current bundle runs as a static site.

## Completion checklist
1. The new page has a clear purpose and route.
2. Navigation to and from existing pages works.
3. Existing design tokens and type scale are reused.
4. Layout works on mobile, tablet, and desktop.
5. Controls work with mouse and keyboard.
6. No local assets or page links are broken.
7. Demo data and unconnected forms are labelled honestly.
8. Update `docs/ROUTES_AND_PAGE_MAP.md` and `README.md` when a route is added.
