# RuangLari 2027 — Unified Website Template

A combined frontend concept and Antigravity workspace containing the RuangLari ecosystem homepage, Journal, Race Calendar, Event Detail, Create Running Program, Run Connect community feed, and reusable project skills for future page development.

## Pages

| Page | Local path | Status |
|---|---|---|
| Ecosystem homepage | `index.html` | Prototype |
| Journal landing | `journal/index.html` | Prototype |
| Journal article detail | `journal/article.html?slug=aerobic-base` | Prototype / demo article content |
| Race Calendar | `races/index.html` | Prototype / demo event data |
| Event Detail | `races/event.html?slug=psmti-imlek-fun-run-78k` | Prototype / demo event data |
| Create Running Program | `buat-program-lari/index.html` | Interactive frontend prototype / generated four-week preview |
| Run Connect | `users/runners/index.html` | Interactive social-running community prototype; demo content and local-only interactions |
| Miles Beyond Challenge | `references/miles-beyond-challenge/index.html` | Separate reference only |

The Race Calendar and Journal pages link to each other and to the local homepage where a matching local prototype exists. Account, community, marketplace, and other not-yet-prototyped product areas may still point to official RuangLari pages.

## Project structure

```text
ruanglari-2027-template/
├── index.html
├── journal/
│   ├── index.html
│   ├── article.html
│   └── assets/
│       ├── css/
│       └── js/
├── buat-program-lari/
│   ├── index.html
│   └── assets/
│       ├── css/program.css
│       └── js/program.js
├── users/
│   └── runners/
│       ├── index.html
│       └── assets/
│           ├── css/runners.css
│           └── js/runners.js
├── races/
│   ├── index.html
│   ├── event.html
│   └── assets/
│       ├── css/
│       └── js/
├── references/
│   └── miles-beyond-challenge/
├── .agents/
│   └── skills/
├── AGENTS.md
├── DESIGN_SYSTEM.md
├── ANTIGRAVITY_START_HERE.md
└── docs/
```

## Run locally

Requires Python 3 or another static file server. From this folder:

```bash
python -m http.server 8000
```

Visit `http://localhost:8000/`.

## Antigravity setup

1. Extract the ZIP.
2. Open the extracted `ruanglari-2027-template` root folder in Antigravity.
3. Allow the agent to read the project files.
4. Skills under `.agents/skills/` are project-scoped. They are intended to be auto-discovered by Antigravity; they can also be invoked using slash commands.
5. Start with `ANTIGRAVITY_START_HERE.md`.

## Included skills

- `ruanglari-design-system`: maintain and extend the brand/UI system.
- `ruanglari-page-builder`: plan, build, and connect new pages.
- `ruanglari-journal-builder`: build editorial and article experiences.
- `ruanglari-race-experience`: build race discovery, event detail, and organizer flows.
- `ruanglari-quality-audit`: check links, accessibility, responsive behavior, and interactions.

## Important prototype limitations

- This is a frontend design prototype, not a production replacement for RuangLari's backend.
- Event listings, prices, rankings, statistics, and some editorial content are illustrative/demo data unless independently verified.
- Registration, ticket checkout, account, newsletter, organizer submissions, social publishing, follow relationships, and training-program persistence are not connected to a production API/database. Run Connect likes, follows, comments, saves, group joins, challenges, and created posts are interactive frontend demonstrations for the current page session; they are not persisted to a production account. The Create Running Program page generates an illustrative frontend preview only.
- Photos and fonts are loaded from external CDNs (Unsplash and Google Fonts); internet access is required. Verify image licenses and replace with approved brand assets before commercial launch.
- No production deployment, authentication, payment processing, or database migration is included.

## Next page ideas

See `docs/ROADMAP.md` for suggested next pages: Route Library, Marketplace, and Organizer Dashboard.

## Check local links

```bash
python scripts/check_local_links.py
```
