# Routes and Page Map

## Implemented local routes

| Route | Purpose | Main CTA / next step |
|---|---|---|
| `/index.html` | Ecosystem homepage and product overview | Explore Race Calendar / Journal |
| `/journal/index.html` | Journal discovery, search, category filtering, latest and popular stories | Open an article |
| `/journal/article.html?slug=aerobic-base` | Long-form article reading experience | Read related stories |
| `/races/index.html` | Race discovery, filters, calendar/list modes, organizer lead form | Open event / submit event |
| `/races/event.html?slug=psmti-imlek-fun-run-78k` | Race detail and registration information | Visit registration destination / return to calendar |
| `/buat-program-lari/index.html` | Interactive running-program builder and four-week preview | Generate, review, and export a training-plan preview |
| `/users/runners/index.html` | Run Connect social feed, runner discovery, stories, leaderboard, and demo crews | Follow runners, share an activity, and connect with the running community |
| `/references/miles-beyond-challenge/index.html` | Separate visual reference | Not linked from RuangLari navigation |

## Product areas not yet implemented locally

- Training Lab / pace calculator / VDOT
- Route Library and GPX detail
- Individual runner profiles, direct messaging, and backend-powered group sessions
- Marketplace
- Full Organizer Dashboard and event management
- Account, login, profile, and registration

For these, preserve official RuangLari destinations where already present. When a new local page is created, update this map and replace relevant external links with local routes.

## Navigation principle

Use local relative links for pages in this bundle. Keep official links only for product areas without a local prototype. Ensure links work from nested routes (`journal/` and `races/`) and do not use root-relative paths that break when served from a subdirectory.
