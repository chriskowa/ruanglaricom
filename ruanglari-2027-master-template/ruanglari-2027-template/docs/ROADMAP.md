# RuangLari 2027 — Suggested Page Roadmap

The next pages should be developed using the same design system and the relevant Antigravity skill.

## Priority 1 — Complete the core runner journey

1. **Training Lab** — runner inputs, pace calculator, VDOT estimate, training zones, and program recommendations. Clearly distinguish calculator estimates from medical or coaching advice.
2. **Create Running Program** — implemented as a frontend prototype at `/buat-program-lari/index.html`; goal selection, race date, current ability, available days, and a four-week generated preview are interactive. Backend persistence and coach-reviewed programming remain future work.
3. **Race Registration handoff** — event category, ticket details, registration CTA, and clear transition to the organizer's official registration provider. Do not simulate payment success.

## Priority 2 — Community and exploration

4. **Route Library** — route search, map/route preview, distance, elevation, surface, GPX download state, and contributor details.
5. **Run Connect** — implemented as a social-running frontend prototype at `/users/runners/index.html`, including activity feed, runner discovery, stories, leaderboard, groups, challenges, and activity logging. Backend accounts, private messaging, persistent social graph, and verified activity sync remain future work.
6. **Marketplace** — editorial product discovery, gear categories, product detail, seller trust signals, and safe external checkout handoff.

## Priority 3 — Organizer platform

7. **Organizer Dashboard** — event overview, ticket categories, registration status, participant export, and operational checklist.
8. **Create/Edit Event** — multi-step event form, draft state, image upload placeholder, categories, schedule, venue, and registration URL.
9. **Organizer Public Profile** — event history, organizer description, contact and verification state.

## Design and product principles

- Prioritize real user tasks, not feature count.
- Each page needs one primary action and clear secondary actions.
- Keep the page visually distinct but recognizably RuangLari.
- Reuse shared tokens and interaction patterns, not identical layouts.
- For all event and community data, clearly identify sample/demo content until connected to a trusted source.
