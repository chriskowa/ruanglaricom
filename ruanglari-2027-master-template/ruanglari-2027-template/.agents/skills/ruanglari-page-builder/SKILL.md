---
name: ruanglari-page-builder
description: Plans, creates, and extends new RuangLari 2027 website pages while preserving the existing design system, navigation, responsive behavior, and frontend architecture. Use when adding a new product page or continuing an unfinished page.
---

# RuangLari Page Builder

Use this skill for any new page or substantial page extension.

## Before editing
1. Read `AGENTS.md`, `DESIGN_SYSTEM.md`, and `docs/ROUTES_AND_PAGE_MAP.md`.
2. Inspect the root homepage, Journal, and Race Calendar. Identify the closest existing layout and interaction to reuse.
3. Read `templates/NEW_PAGE_BRIEF.md`. If the user has not supplied an essential detail (page purpose or primary action), ask one concise clarification. Otherwise proceed with sensible defaults and state assumptions.
4. Do not rewrite working pages from scratch unless explicitly requested.

## Build workflow
1. Define the route, audience, user task, primary CTA, secondary CTA, sections, and required interactions.
2. Create a page-specific folder under the project root. Use semantic HTML, page-scoped CSS, and small vanilla JS modules, consistent with the current prototype.
3. Reuse brand tokens and common navigation/footer patterns. Do not duplicate large blocks of CSS/JS if a small shared utility is appropriate.
4. Design desktop and mobile as intentional compositions, not a desktop page merely squeezed smaller.
5. Implement real interaction states: loading/empty/error/demo states where relevant; keyboard support; visible focus; form validation; and reduced-motion behavior.
6. Connect local navigation to the page and update `docs/ROUTES_AND_PAGE_MAP.md`, `README.md`, and `docs/ROADMAP.md` when applicable.
7. Keep integrations honest. If no backend exists, implement a clearly labelled frontend prototype; never claim data was submitted, saved, paid, or authenticated.

## Quality gate
- Verify local links and assets.
- Check 360px, 768px, 1024px, and 1440px widths.
- Test keyboard navigation and form validation.
- Check reduced motion and image lazy-loading.
- Run `/ruanglari-quality-audit` after implementation.

## Deliverable
Summarize the route added, files changed, interactions implemented, assumptions, and anything still requiring a backend or verified data source.
