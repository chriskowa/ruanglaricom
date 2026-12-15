---
name: ruanglari-race-experience
description: Builds and extends RuangLari race discovery, calendar, event detail, organizer submission, and event management experiences with trustworthy event data and clear registration handoffs.
---

# RuangLari Race Experience

Use for Race Calendar, Event Detail, organizer submission, ticket category, and event management pages.

## Read first
- `AGENTS.md`
- `DESIGN_SYSTEM.md`
- `docs/CONTENT_MODELS.md`
- Existing `races/index.html`, `races/event.html`, `races/assets/css/race.css`, and relevant JS modules.

## Race discovery page
- Make search and filters easy to understand: location, date/month, distance, and event type where available.
- Support useful list/calendar views only when both are functional and accessible.
- Provide clear empty states and a way to reset filters.
- Show date, city, distance, and registration status as structured metadata.

## Event detail page
- Prioritize event name, date, city/venue, available distances, registration status, and official registration destination.
- Organize details into overview, categories/tickets, schedule, venue, organizer, FAQs, and related events as appropriate.
- Do not fabricate ticket price, quota, cutoff date, race schedule, venue, or organizer details.
- If information is missing, label it as unavailable or pending organizer confirmation.
- Treat registration as an external handoff unless a real ticketing integration is connected.

## Organizer flows
- Use clear multi-step progression for complex forms.
- Validate required fields and show errors next to the relevant input.
- Explain what happens after submission. In a frontend-only prototype, state clearly that submission is simulated and do not show a false success state as a real server confirmation.

## Finish criteria
Test filters, sorting, calendar/list switch, slug resolution, registration handoff, form validation, mobile layout, and keyboard operation. Keep demo events visibly labelled and update `docs/CONTENT_MODELS.md` if event fields change.
