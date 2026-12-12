# Architecture

Taifa Auto Works is a server-rendered PHP 8.4+ application with no framework. It has a small kernel,
plain PHP templates, and PDO repositories. Everything is meant to be readable top to bottom.

## Request flow

```
Browser ──► public/index.php ──► App::handle(Request)
                                   │
                                   ├─ legacy .html URL? → 301 redirect
                                   ├─ Router::match()   → 404 / 405
                                   ├─ start session (unless route is 'stateless')
                                   ├─ daily retention clean-up, if due (RETENTION_AUTO)
                                   ├─ middleware: CSRF on POST · idle timeout · guest/auth/role
                                   ├─ Controller method → Response (HTML via View, JSON, CSV, redirect)
                                   ├─ exceptions → logged + friendly 500 page (details only if APP_DEBUG)
                                   └─ security headers (CSP, nosniff, frame, HSTS…)
```

- **Routes**: `src/Routes.php` lists every URL with its middleware (`stateless`, `guest`, `auth`,
  `role:customer`, `role:staff,admin`, `role:admin`).
- **Controllers** (`src/Controllers`) stay thin: they validate input, call a service or
  repository, then render or redirect.
  Each successful POST ends in a redirect (Post/Redirect/Get). Validation errors and old input are
  flashed into the session for one request.
- **Services** (`src/Services`) hold the business rules: `BookingService` (opening hours, slots,
  capacity, consent, references, allowed status changes, late jobs), `ServiceMatcher` (does the
  problem fit the service?), `HolidayCalendar` (Ghana public holidays plus staff overrides),
  `PrivacyService` (export and erase a person's data), `RetentionService` (delete or de-identify
  expired data), `ComplianceChecker` (go-live reminders), `MaintenancePlanner` and `Auth`.
- **Repositories** (`src/Repositories`) are the only place with SQL. Every query uses prepared
  statements, and dates are computed in PHP so the same SQL runs on SQLite and MySQL.
- **Views** (`templates/`) are plain PHP. A template can set `$title`, `$description`, `$noindex`,
  `$layout`, `$bodyClass` and `$portal` to talk to the layout. Always escape with `e()`.
- **Emails** are plain-text templates in `templates/emails/`, sent by `Support\Mailer`
  (Symfony Mailer). A failed email is logged and never breaks the request.

## Data model

```
users ──< vehicles
  │          │
  │          └──< bookings >── users (technician_id)
  └──< bookings (user_id, null for guests)
users ──< time_entries
users ──< audit_log (user_id, null for system actions)
bookings ──1 booking_concerns
messages ──< privacy_requests (message_id)
subscribers · calendar_overrides · throttles · schema_migrations
```

| Table | Key columns |
|---|---|
| `users` | `role` ∈ customer/staff/admin, `password_hash` (Argon2id), `is_active`, `last_login_at`, `terms_accepted_at` |
| `vehicles` | owner `user_id`, make, model, year, plate, mileage, last_service_date |
| `bookings` | `reference` (TA-XXXXXX), contact + vehicle snapshot, `service` slug, date, time, `status` ∈ pending/confirmed/in_progress/completed/cancelled, `technician_id`, `work_notes`, `cancellation_reason`, `started_at`, `closed_at`, `delay_reason` (+ `_at`, `_by`), `terms_accepted_at`, `anonymised_at` (set when personal details were removed) |
| `booking_concerns` | a customer's question about a late job (one per booking): `message`, `status` ∈ open/answered/resolved/disputed, `response`, `responded_at`, `responded_by` |
| `time_entries` | `clock_in`, `clock_out` (NULL while on shift) |
| `messages` | contact-form messages, `is_read` |
| `subscribers` | newsletter emails (unique), `token` (confirm/unsubscribe), `confirmed_at` (NULL until double opt-in), `consent_source` |
| `throttles` | hashed rate-limit keys + timestamps |
| `calendar_overrides` | `day` (unique), `is_open` (0 = extra closure, 1 = open on a holiday), `reason`, `created_by` |
| `privacy_requests` | name, email, `type` ∈ access/correction/deletion/objection/marketing/other, `status` ∈ open/completed/refused, `received_at`, `due_at` (40 days, 21 for objections), `outcome` |
| `audit_log` | `action` (e.g. `auth.login`, `privacy.erase`), `user_id`, `subject`, JSON `details`, truncated `ip` |
| `schema_migrations` | which files in `database/migrations/` have been applied |

Bookings keep a **copy** of the customer and vehicle details, so history stays correct even if
a car is later edited or deleted. When a customer is erased, or the retention period ends, those
details are blanked (`name = 'Removed'`) and the job record itself is kept for the tax-record period.

### Schema and migrations

`database/schema.sqlite.sql` / `schema.mysql.sql` create the base tables (`CREATE TABLE IF NOT
EXISTS`). Later changes are **migrations** in `database/migrations/`, one PHP file each, named
`YYYY_MM_DD_NNNNNN_description.php`, returning a function:

```php
return static function (PDO $db, string $driver): void {
    // ALTER TABLE … / CREATE TABLE … (check $driver for SQLite vs MySQL differences)
};
```

`php bin/migrate.php` (and the Docker entrypoint) runs the base schema, then every migration not
yet listed in `schema_migrations`, in filename order. Use `Database::hasColumn()` to keep a
migration safe to re-run.

## Booking rules (BookingService)

- Bookings are allowed from **tomorrow** up to `BOOKING_DAYS_AHEAD` days.
- Slots come from `config/site.php → hours`: one every `slot_minutes` (60), with the last slot
  `last_slot_before_close` (120) minutes before closing. Weekdays (open 09:00–17:00) have slots
  09:00–15:00; Saturdays (09:00–13:00) have 09:00–11:00.
- The workshop is closed on Sundays and on any day `HolidayCalendar::closedReason()` returns a
  reason for:
  1. a **calendar override** from *Admin → Calendar* wins: closed (Eid, training) or open
     (a holiday the government moved);
  2. otherwise Ghana's **statutory holidays** from `config/site.php → holidays`: fixed dates,
     Good Friday and Easter Monday (Easter by the Meeus/Jones/Butcher algorithm), Farmers' Day
     (first Friday of December), and a Monday (or next free weekday) for a fixed holiday that
     falls on a weekend.
- Closed days in the booking window are listed on `/book`, and `/api/slots` returns the reason.
- The customer must tick that they have read the privacy notice and accept the terms
  (`accept_terms`); the time is stored in `terms_accepted_at`.
- Each slot takes up to `BOOKING_SLOT_CAPACITY` cars. Pending, confirmed and in-progress
  bookings count; cancelled and completed ones don't.
- When a signed-in customer picks a saved car, its details come from the database, and only if
  that customer owns the car.
- `ServiceMatcher::mismatch()` scores the description against each service's `keywords`. The
  booking is refused only if another service matches and the chosen one doesn't. Text it doesn't
  recognise is accepted, and *Computer Diagnostics* accepts anything. `POST /api/service-check`
  runs the same check while the customer types.
- Customers can cancel pending or confirmed bookings until the day before.
- Nobody can edit a booking's date or time: `BookingRepository::update()` ignores both.

### Who can change a status

| From | Admin can set | Technician can set |
|---|---|---|
| pending, confirmed | pending, confirmed, cancelled (reason required) | in progress |
| in progress | cancelled (reason required) | completed |
| cancelled | confirmed, if the slot is still free | - |
| completed | - | - |

"Technician" means the person assigned to the job, or any `staff` user for an unassigned job (they
take it). New jobs can only be assigned to `staff`, but an admin who is already assigned to one can
still work on it (`BookingService::canWorkOn()`).

### Who is signed in

The user is read from the session and database on every request, and the header shows their name on
every page, including "not found" pages. One browser holds one session: when a tab signs out or
changes account, `app.js` tells the other tabs (`BroadcastChannel`, nothing is stored) and those
showing the previous user reload. Signing out also replaces the CSRF token, so a form left open
under the old account is refused.

### Names in the code

The company was called CareKar until December 2026. The PHP namespace (`CareKar\`), database name
and file, Docker names and session cookie keep that name: customers never see them, and renaming
them would disconnect existing databases and volumes.

### Late jobs

- A job is due `max_minutes` after `started_at`, or after the booked time if nobody started it.
  `BookingService::dueAt()` counts opening hours only, so nights, Sundays and holidays don't count.
- A late job needs a reason of at least 10 characters from the assigned technician, or from an
  admin if it is unassigned. The customer is emailed, and the job can't be completed without it.
- The customer can question a late job once (`booking_concerns`). The workshop is emailed, an admin
  answers, and the customer marks it resolved or disputed. `/terms#delays` explains the next steps.
- When a job is completed, the linked car's mileage (it never goes down) and last-service date
  are updated.

## Data protection

See [COMPLIANCE.md](COMPLIANCE.md) for the legal side. In the code:

- `PrivacyService::export($email)` gathers the account, cars, bookings, messages, privacy
  requests, newsletter sign-up (and timesheets for staff) with purposes and recipients. It is
  used by *Download my data* and *Admin → Privacy → Export*.
- `PrivacyService::erase($email)` runs in one transaction. It cancels upcoming bookings,
  de-identifies all bookings, then deletes messages, the newsletter sign-up and the account (cars
  cascade). Staff and admin accounts are refused.
- `PrivacyService::adminEraseAllowedFrom($email)` gives the date an admin may erase a customer
  account: `admin.erase_after_inactive_years` after the last sign-in or booking. People without an
  account can be erased once their identity is checked.
- `RetentionService::run()` applies `config/site.php → retention`, purges old dated log files,
  checkpoints SQLite's WAL (with `secure_delete=ON`, deleted rows are zeroed), records an audit
  entry and writes `storage/retention.json`. `runIfDue()` uses a lock file so only one request
  runs it per day.
- `App::audit()` writes to `audit_log` with the signed-in user and a truncated IP.
- `Logger` masks emails and truncates IPs in context, and writes one file per day.

## Maintenance planner

`config/site.php → maintenance` lists each item with an interval in km and in months. For a
mileage reading, each item is marked:

- **due** if a km interval was just passed (within 5%), or if the months since the last service
  reach its interval
- **soon** if it's within 1,500 km of the next interval
- **ok** otherwise

Results are sorted most urgent first.

## Front end

- `public/assets/css/app.css`: one stylesheet in sections (tokens, base, layout, components,
  pages, portal, utilities). Colour tokens meet WCAG AA contrast.
- `public/assets/js/app.js`: progressive enhancement only (mobile nav, slot availability from
  `/api/slots`, service check, 5-second notifications, saved-car fields, confirm dialogs, double-submit guard, reveal animation).
- No inline scripts or styles, so the strict CSP works. Icons are an inline SVG sprite
  (`templates/partials/icons.php`), used via `icon('name')`.
- Asset URLs are versioned by file modification time (`asset()`), and Apache caches them for a
  year.

## Common changes

| I want to… | Do this |
|---|---|
| Change phone, hours, services, team, FAQs, legal details, retention periods | Edit `config/site.php` |
| Close the workshop on a day / reopen a moved holiday | *Admin → Calendar* (no code) |
| Add or change a statutory holiday | `config/site.php → holidays` (and update `tests/Unit/HolidayCalendarTest.php`) |
| Add a service | Add an entry to `services` in `config/site.php` with its `max_minutes` and `keywords` (pick an `icon` from the sprite and an `image` in `public/assets/img/`) |
| Add a page | Add a route in `src/Routes.php`, a method in `PageController`, a template in `templates/pages/`, and a nav link in `templates/layouts/main.php` |
| Add a database column or table | Add a new file in `database/migrations/` (see above), then update the repository and, if it holds personal data, `PrivacyService::export()`/`erase()` and the retention rules |
| Change email wording | Edit `templates/emails/*.php` |
| Change colours | Edit the custom properties at the top of `app.css` |
