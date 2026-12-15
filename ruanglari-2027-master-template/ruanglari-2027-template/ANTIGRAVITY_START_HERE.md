# Start Here — Antigravity

This folder is the unified RuangLari 2027 design workspace. Open the **root folder** in Antigravity, not a nested page folder, so the agent can discover `.agents/skills/` and read `AGENTS.md`.

## What is included
- Ecosystem homepage: `index.html`
- Journal landing and article detail: `journal/`
- Race Calendar and Event Detail: `races/`
- Run Connect community feed: `users/runners/`
- Create Running Program: `buat-program-lari/`
- Earlier Miles Beyond Challenge concept: `references/miles-beyond-challenge/` (reference only)
- Project design rules: `AGENTS.md` and `DESIGN_SYSTEM.md`
- Antigravity skills: `.agents/skills/`

## Useful slash commands
- `/ruanglari-design-system` — apply or extend the RuangLari visual system.
- `/ruanglari-page-builder` — design a new page or extend an existing page, including Run Connect.
- `/ruanglari-journal-builder` — create or extend Journal landing, category, author, or article pages.
- `/ruanglari-race-experience` — create or extend race calendar, event detail, or organizer experiences
- `/ruanglari-quality-audit` — audit responsive behavior, accessibility, links, and interactions.

Antigravity can also select relevant skills automatically when a request matches their descriptions.

## First prompt to use in Antigravity

> Read `AGENTS.md`, `DESIGN_SYSTEM.md`, `docs/ROUTES_AND_PAGE_MAP.md`, and the relevant skill before changing anything. Inspect the existing homepage, Journal, and Race Calendar implementations. Preserve their visual language and working behavior. Do not rebuild the existing pages from scratch. First summarize the current architecture and propose a focused implementation plan for the next requested page. Then implement it, connect its navigation, and run the quality checks.

## Prompt for a new page

> Use `/ruanglari-page-builder`. Create a new RuangLari 2027 page for: **[PAGE NAME]**. Its main user goal is **[USER GOAL]**. Primary action: **[CTA]**. Required sections and interactions: **[LIST]**. Reuse the established design system, inspect existing pages first, and make the new page feel like part of one coherent product. Keep the implementation lightweight and responsive. Update routes and documentation, then run `/ruanglari-quality-audit`.

## Run locally

```bash
python -m http.server 8000
```

Open `http://localhost:8000/`.
