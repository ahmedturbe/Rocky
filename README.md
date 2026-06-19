# Event Visuals — Coding Test

Two distinct, modern layouts for browsing events from a realistic, fully-seeded
dataset (1.25M `events` rows by default), plus end-to-end attendee
registration with confirmation and reminder emails.

The reasoning behind every non-obvious choice — why images aren't backfilled,
why geocoding is offline, how timezones are handled, how filtering stays fast
at 1.25M rows, how the backend is layered into Requests/Services/Resources —
is written up in **[DECISIONS.md](DECISIONS.md)**. This file is just "how to
run it."

## What's here

- **`/events-visual-1`** — card grid, infinite scroll, staggered entrance animation.
- **`/events-visual-2`** — chronological timeline grouped by local date.
- **`/events/{event}`** — event detail page with image gallery, resolved
  address, local date/time, attendee list, and a registration form.
- **`/events`** — a minimal table view used during development (kept for
  comparison against the two visual pages above).

Both visual pages share the same filter bar (status / date range / location),
the same infinite-scroll data feed, and the same timezone-aware date
formatting — they're styled differently, not built twice.

Registering for an event (`POST /events/{event}/attendees`) queues a
confirmation email immediately, and `app:send-event-reminders` (scheduled
hourly) sends a reminder 3 days and again 24 hours before the event starts,
guarded so each reminder only ever sends once.

## Running it locally

Requirements: PHP 8.4+, Composer, Node 20+, and a database (MySQL or SQLite —
anything Laravel supports).

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Edit `.env` and point `DB_*` at your own database (SQLite works out of the
box with no edits if you'd rather skip MySQL setup — just set
`DB_CONNECTION=sqlite` and create an empty `database/database.sqlite` file).

```bash
php artisan migrate
php artisan db:seed
```

Seeding generates **1.25M events** by default, which takes a few minutes. For
a quick local check, scale it down first:

```bash
SEED_ROWS=5000 php artisan db:seed
```

Then start everything (PHP server + queue worker + log tailer + Vite) in one
go:

```bash
composer run dev
```

Visit `http://localhost:8000/events-visual-1`.

`MAIL_MAILER=log` by default (see `.env.example`), so confirmation/reminder
emails land in `storage/logs/laravel.log` instead of actually sending — swap
in a real driver (or something like Mailtrap) to see rendered emails.

## Verifying the build

```bash
php artisan test          # Pest — feature tests for listing, filtering, attendees, reminders
npm run types:check       # vue-tsc
npm run lint:check        # ESLint
npm run format:check      # Prettier
./vendor/bin/pint --test  # PHP style
./vendor/bin/phpstan analyse  # static analysis (not part of CI, used as an extra gate)
```
