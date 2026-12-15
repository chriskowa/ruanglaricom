# Content Models — Prototype Reference

These schemas are starting points for frontend consistency. They are not a production database contract.

## Journal article

```json
{
  "slug": "aerobic-base",
  "title": "Build Your Aerobic Base",
  "dek": "A practical guide to running easier and building endurance.",
  "category": "Training",
  "author": { "name": "RuangLari Editorial", "role": "Editorial Team", "avatar": "" },
  "publishedAt": "2027-01-12",
  "readMinutes": 7,
  "coverImage": "https://images.unsplash.com/...",
  "featured": true,
  "tags": ["easy run", "base training"],
  "sections": []
}
```

## Race event

```json
{
  "slug": "sample-city-run-2027",
  "name": "Sample City Run 2027",
  "organizer": "Demo Organizer",
  "status": "demo",
  "dateStart": "2027-04-18",
  "city": "Bandung",
  "venue": "Demo Venue",
  "distances": ["5K", "10K", "21K"],
  "categories": [],
  "registrationUrl": "https://example.com/registration",
  "heroImage": "https://images.unsplash.com/...",
  "description": "Illustrative demo event content."
}
```

## Race category / ticket

```json
{
  "name": "10K Open",
  "distanceKm": 10,
  "price": null,
  "quota": null,
  "registrationStatus": "check-organizer",
  "benefits": []
}
```

## Running program preview

```json
{
  "goalDistance": "10K",
  "targetDate": "2027-06-20",
  "targetEventName": "Sample City Run",
  "experienceLevel": "intermediate",
  "currentWeeklyDistanceKm": 18,
  "availableDays": ["tue", "thu", "sat", "sun"],
  "longRunDay": "sun",
  "programLengthWeeks": 8,
  "previewWeeks": []
}
```

The local Create Running Program page generates a four-week illustrative preview from these inputs using simple frontend rules. It is not stored, sent to a backend, or reviewed by a coach. The preview can be downloaded as CSV or printed from the browser.


## Run Connect activity

```json
{
  "id": "demo-activity-01",
  "runnerId": "demo-runner-01",
  "activityType": "easy-run",
  "caption": "A few quiet miles before the day begins.",
  "city": "Jakarta",
  "distanceKm": 6.2,
  "averagePace": "6:18",
  "duration": "00:39:05",
  "coverImage": "https://images.unsplash.com/...",
  "likesCount": 128,
  "commentsCount": 14,
  "createdAt": "2026-12-15T06:12:00+07:00",
  "isDemo": true
}
```

A runner profile may expose a display name, avatar, city, running focus, and verification state. Stories, activity feed entries, likes, comments, saved activities, follows, leaderboard rows, and crew membership on the local Run Connect page are illustrative. Interactions run in the current page session only; they are not published, persisted to a production account, or synchronized across devices.

## Data integrity rules

- Do not fabricate official event data, price, quota, venue, organizer, or registration status.
- Use `status: "demo"` or visible demo labels for illustrative entries.
- Use ISO dates (`YYYY-MM-DD`) and explicit timezone handling when event time is shown.
- Treat registration URLs as external handoff destinations; never claim checkout or payment succeeded without a verified integration.
