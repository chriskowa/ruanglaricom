---
name: ruanglari-quality-audit
description: Audits RuangLari frontend pages for broken local routes and assets, responsive layout, accessibility, interaction correctness, performance basics, and truthful demo states before handoff.
---

# RuangLari Quality Audit

Use after creating or modifying any page.

## Audit sequence
1. Read `AGENTS.md` and the relevant page route in `docs/ROUTES_AND_PAGE_MAP.md`.
2. Inspect changed HTML, CSS, and JavaScript. Confirm local relative links and asset paths resolve.
3. Run a local static server and open the changed route where browser tooling is available.
4. Check 360px, 768px, 1024px, and 1440px layouts. Look for overflow, clipped controls, unreadable type, and broken sticky elements.
5. Check keyboard-only navigation, logical focus order, visible focus, form labels, button names, and accordion/carousel controls.
6. Check `prefers-reduced-motion`, lazy-loaded images, alt text, image dimensions, and color contrast.
7. Test search, filters, tabs, carousels, accordions, modals, form validation, and navigation.
8. Confirm demo data and unconnected forms are labelled honestly. No false payment, registration, or save confirmation.
9. Update route/docs if new pages or data fields were added.

## Report format
- **Pass:** working and verified.
- **Needs attention:** issue exists but does not block preview.
- **Blocker:** broken route, inaccessible critical action, false data claim, or nonfunctional primary CTA.

Do not claim browser-tested behavior if only static code inspection was possible. State what was and was not tested.
