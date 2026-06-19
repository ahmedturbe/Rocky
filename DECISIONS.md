# Decisions

Short notes on the choices made while building this against the seeded dataset (1.25M events, `events.payload` JSON, no `images` table populated).

## Backend architecture: thin controllers, Form Requests, Resources, Services

Controllers only orchestrate HTTP requests/responses; everything else is pulled out so each piece can be reasoned about (and tested) independently:

- **Form Requests** (`App\Http\Requests\Events\ListEventsRequest`, `StoreAttendeeRequest`) own validation rules and expose a typed accessor (`filters()`, `attendee()`) instead of leaking raw `$request->validated()` arrays into business logic.
- **Services** (`App\Services\EventListingService`, `AttendeeRegistrationService`) own the actual query-building and side effects — filtering/pagination, and idempotent attendee creation plus the confirmation email. Controllers call one service method and shape the response.
- **API Resources** (`EventCardResource`, `EventResource`, `AttendeeResource`) own what's exposed to the frontend. `EventCardResource` is the lighter "feed" shape (id, name, dates, location, cover_images, `user.{id,name}`); `EventResource` extends it with `attendees`. Neither ever exposes the raw `payload` JSON column or attendee/organizer email — those were leaking before this refactor, since the old controllers fed Eloquent models straight to Inertia. `$wrap = null` is set on all three so a single resource and a `::collection()` both serialize as the same flat shape the Vue pages expect, instead of Laravel's default `{"data": ...}` envelope (which otherwise differs between a single resource and a collection wrapped inside the hand-built pagination array `/events/data` returns).
- `EventStatus` is a backed enum (`App\Enums\EventStatus`) instead of an ad hoc string list, validated with `Rule::enum()` and reused for both the status filter and the status dropdown's options.
- `Event`, `Attendee`, and `EventImage`'s relation methods carry explicit generic return types (`BelongsTo<User, $this>`, `HasMany<Attendee, $this>`, etc.) so static analysis (Larastan) can resolve a chain like `$event->user->name` through the relation instead of falling back to the untyped base `Model`.

`EventController` and `AttendeeController` are now ~25 lines each: resolve the request, call the service, return a response. The same pattern is the template for any future controller that needs filtering/pagination or a multi-step write.

## Frontend modeling: one shared shape, not per-page interfaces

`resources/js/types/events.ts` is the single source of truth for what the backend's Resources send: `EventCard` mirrors `EventCardResource`, and `EventDetail extends EventCard` adds `attendees: Attendee[]`, mirroring `EventResource`. `Show.vue` previously declared its own local `EventDetail`/`Attendee` interfaces that had drifted from the real API shape (e.g. it claimed `created_at` on `Attendee`, which `AttendeeResource` never sends) — it now imports from `types/events.ts` instead of redeclaring. The legacy `Events/Index.vue` demo table does the same for its `user` column (`EventUser`), rather than repeating `{ id: number; name: string }` inline.

## Two visualization pages

- **Event Visuals 1** (`/events-visual-1`) — card grid. Infinite-scroll, hover-lift cards, entrance animation staggered per row.
- **Event Visuals 2** (`/events-visual-2`) — chronological timeline grouped by local date, with a vertical rail and per-day markers. Same data/filters, different read pattern (browse vs. scan).

Both share `useEventsFeed` (infinite scroll fetch), `EventFilterBar` (status/date-range/location), and `lib/datetime.ts` (timezone-aware formatting) — kept the two pages visually distinct but not duplicating logic.

## Images (2+ per event, served locally)

The dataset has 1.25M events and an empty `images` relation — backfilling two real image rows per event would mean 2.5M extra rows for no real benefit. Instead, `Event::cover_images` deterministically derives two local placeholder SVGs per event from its `type` (`public/images/events/{category}-{1,2}.svg`), with the pair order varied by `crc32($id) % 2` so identical categories don't look cloned. The real `event_images` table/relation/model still exist and take priority automatically if real uploads are ever added — this was built as the genuine extension point, not a throwaway.

## Reverse geocoding (lat/lng → human-readable address)

No external geocoding API is used — at this scale it would be slow, rate-limited, and unnecessary. `EventSeeder` jitters every event's coordinates within ±0.5° of one of 75 fixed city anchors. `App\Support\LocationResolver` mirrors that exact anchor list (now annotated with city/country/timezone) and reverse-geocodes by nearest-anchor distance, entirely offline and exact for this dataset. The same anchors back the location filter (as a lat/lng bounding box) and the city dropdown.

## Date/time across timezones

Each event's `starts_at`/`ends_at` are stored as UTC timestamps in `payload.schedule`. The resolved city's IANA timezone (from `LocationResolver`) is used with `Intl.DateTimeFormat` client-side to render each event in *its own* local time — a Tokyo event shows Tokyo time, not the visitor's.

## Filtering at 1.25M-row scale

`created_time` (a plain indexed integer column) is always numerically identical to `payload.schedule.starts_at` in both the seeder and the factory — so date-range filtering uses an indexed `WHERE created_time BETWEEN ...` instead of `JSON_EXTRACT`. Location filtering reuses the anchor bounding box against `(latitude, longitude)`, also indexed. A migration adds both indexes.

### Why filter selection was slow, and the fix

Selecting a `status` was noticeably slow against the full 1.25M-row dataset — `status` only has 4 distinct values, so any single value matches a large, low-selectivity slice of the table (e.g. `published` alone is ~875k rows). `EventListingService::paginate()` originally used Laravel's offset-based `paginate()`, which runs a `COUNT(*)` on *every* request just to compute `last_page` — at this scale that COUNT has to walk hundreds of thousands of index entries, and it dominated request time (~400ms+ measured locally).

Three changes fixed this:

- **Cursor pagination instead of offset pagination** (`EventListingService::paginate()` now returns a `CursorPaginator`). This drops the per-request `COUNT(*)` entirely and also avoids the separate problem of `OFFSET` getting slower the deeper an infinite scroll goes — cursor pagination's `WHERE (created_time, id) < (?, ?)` stays equally cheap on page 1 or page 100. `id` (the primary key) is added as a tiebreaker in the `ORDER BY` because `created_time` isn't unique (~12k values are shared by more than one row), which cursor pagination needs to stay stable. A new composite index on `(created_time, id)` backs this directly.
- **The remaining `COUNT(*)`** — used only for the "N events match your filters" label, not for pagination itself — is cached per filter combination for 10 minutes (`EventListingService::count()`). The dataset is static seed data, not live user content, so this loses nothing in correctness: the same filter combination (say, `status=published`) shares one cached count across every visitor, turning a ~400ms query into a ~10ms cache hit for everyone after the first person hits it.
- **The count is fetched on a separate endpoint** (`GET /events/count`, `EventController::count()`), not bundled into `/events/data`. The first request for a brand-new filter combination still has a cold cache, and the count query is the slow part — bundling it into the same response meant the rows (which are fast — the cursor `SELECT` alone runs in single-digit milliseconds) sat waiting on it too. `useEventsFeed.ts` now calls `loadMore()` and `fetchTotal()` side by side without awaiting one before the other: rows render the moment they arrive, and the "N events match" label fills in a beat later whenever the count resolves. A request-id guard in `fetchTotal()` discards a stale response if the user changes filters again before the previous count finishes.

Measured against the full local dataset: rows render in single-digit milliseconds regardless of filter or cache state; the count is ~400ms on a cold cache / ~10ms warm, but never blocks the rows from showing; and paging deeper into the same filtered feed stays ~10ms regardless of depth (vs. growing linearly with offset before).

## Attendees, confirmation, and reminders

- Registering is a simple `name` + `email` form per event (`AttendeeController::store`), unique per `(event_id, email)` so re-submitting just shows "already registered" instead of erroring.
- Confirmation email is queued (`AttendeeConfirmed`, `ShouldQueue`) so the request doesn't block on mail delivery.
- Reminders run hourly (`Schedule::command('app:send-event-reminders')->hourly()`), but scan the small `attendees` table — not the 1.25M-row `events` table — and use two nullable guard timestamps (`reminder_3d_sent_at`, `reminder_24h_sent_at`) so reminders are sent exactly once regardless of how often the scheduler fires.

## Not done / explicitly out of scope

- No backfilled `event_images` rows for the seeded dataset (see above).
- No external mail/geocoding services configured — `MAIL_MAILER=log` locally, swap for a real driver in production `.env`.
