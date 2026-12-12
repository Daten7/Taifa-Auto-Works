# Taifa Auto Works: Car Repair & Maintenance Website

A modern website and workshop management app for **Taifa Auto Works**, a car repair and
maintenance garage in Taifa, Accra (Ghana).

- **Customers** can browse services, check what maintenance their car needs, book a time slot
  online, and keep a "garage" of their cars with service history.
- **Technicians** clock in and out and work through the day's job board.
- **Admins** manage bookings, messages, customers, staff accounts, timesheets, holidays and
  closures, and privacy requests.
- Built to comply with Ghana's **Data Protection Act, 2012 (Act 843)** and **Cybersecurity Act,
  2020 (Act 1038)**: see **[docs/COMPLIANCE.md](docs/COMPLIANCE.md)**.

**Opening hours:** Monday–Friday 09:00–17:00, Saturday 09:00–13:00, closed on Sundays and Ghana's
public holidays. Customers can book hourly slots from 09:00 to 15:00 on weekdays and 09:00 to 11:00
on Saturdays.

> This is a full rebuild of the earlier static Bootstrap template and its PHP/MySQL scripts.
> The old site's links (`main.html`, `booking.html`, …) redirect to the new pages.

> The company was called CareKar until December 2026. The repository, PHP namespace, database file
> and Docker names still use it, so existing installs keep working.

---

## Contents

1. [Features](#features)
2. [Tech stack](#tech-stack)
3. [Project structure](#project-structure)
4. [Setup](#setup)
5. [Running locally](#running-locally)
6. [Using the site](#using-the-site)
7. [Configuration](#configuration)
8. [Testing & pre-deployment checklist](#testing--pre-deployment-checklist)
9. [Deployment](#deployment)
10. [Troubleshooting](#troubleshooting)
11. [Security & privacy](#security--privacy)
12. [Data protection & legal compliance](#data-protection--legal-compliance)
13. [Before going live](#before-going-live)
14. [More documentation](#more-documentation)

---

## Features

### Public website
| Page | What it does |
|---|---|
| **Home** `/` | Hero with quick booking, featured services, "how it works", maintenance-planner teaser, reviews, FAQ |
| **Services** `/services` | 10 services with what's included and typical time, each with a "Book" button |
| **Book a service** `/book` | 4-step booking form: live slot availability, opening hours, Ghana public holidays (calculated, including Easter and Farmers' Day), staff-set closures listed in advance, per-slot capacity, a **service check** that stops the booking when the problem described belongs to another service (and offers to switch), consent to the privacy notice and terms, instant reference (e.g. `TA-7F3K9Q`), confirmation email |
| **Maintenance planner** `/maintenance` | Enter your mileage → see what is due now, due soon or not yet due (tuned for hot, dusty conditions) |
| **About** `/about` | Promise, team, workshop |
| **Contact** `/contact` | Call / WhatsApp / email cards, contact form, OpenStreetMap map that loads only when clicked |
| **Privacy** `/privacy` | Full privacy notice under Act 843 (what, why, legal basis, recipients, retention, rights) and a **data-rights request form** |
| **Terms** `/terms` | Customer rights **and responsibilities**, booking, quotes, late jobs, cancellation, warranty and company details |
| Newsletter (footer) | Car-care tips sign-up with **double opt-in** and one-click unsubscribe (`/newsletter/unsubscribe`) |
| `/.well-known/security.txt` | Where to report security issues (RFC 9116) |

### Customer accounts ("My garage")
- Register / sign in / sign out, profile and password change
- Save cars (make, model, year, plate, mileage, last service date)
- Per-car **maintenance plan**: what is due, worked out from mileage and last service
- Book for a saved car in one click; the visit then counts toward that car's **service history**
- See upcoming bookings and cancel them online (until the day before)
- Service history with the technicians' work notes, or the reason a booking was cancelled
- **Late jobs**: see the reason, question it, then accept or reject the workshop's answer
- **Download my data** (JSON) and **delete my account** in *Account settings*

### Staff portal (`/staff`)
- **Clock in / clock out**, with today's and this week's hours
- **Job board**: today's bookings, plus unfinished earlier ones, with customer, car and notes
- The header shows who is signed in on every page; tabs left open under another account refresh
- Only the **person assigned** can start and complete a job. Any technician can take an
  unassigned one.
- A job over its usual time needs a **reason**, which is emailed to the customer. It can't be
  completed without one.
- Start a job, add work notes and the odometer reading, then **complete & notify**. This emails
  the customer and updates their car's mileage and last-service date.
- Tomorrow's schedule

### Admin (`/admin`)
- Overview: today's bookings, bookings awaiting confirmation, bookings in progress, unread
  messages, customers, newsletter subscribers, who is on the clock, popular services this month,
  and **Delays to deal with** (late jobs without a reason, customers' questions)
- **Bookings**: search (reference, name, phone, email, plate), filter (status, dates), paginate,
  **CSV export**. Completed and cancelled bookings leave the list after a day; search or filter
  to find them.
- Booking detail: confirm or cancel, assign a technician, add work notes, email the customer
  automatically. Cancelling needs a **reason**, which the customer receives. The date and time are
  the customer's choice and can't be edited. Starting and completing is the technician's job.
- Explain the delay on unassigned late jobs, and answer customers' questions about delays
- **Messages** inbox (mark read or unread, delete)
- **Customers** list with car and booking counts
- **Staff**: create technician or admin accounts, deactivate or re-activate them
- **Timesheets**: by date range and staff member, with totals and CSV export
- Subscriber CSV export (confirmed sign-ups only, with consent date and source)
- **Calendar** (`/admin/calendar`): the next 12 months of public holidays and closures. Close
  extra days (Eid, staff training) or reopen a holiday that was moved, with a warning about
  bookings already on that day.
- **Privacy** (`/admin/privacy`): data-rights requests with their legal deadlines (40 days, 21
  for objections), look up / export / erase a person's data (a customer account only after
  2 years without a sign-in or booking), the **compliance checklist**,
  *Run clean-up now* for retention, and the **audit log** (`/admin/audit`)

### Under the hood
- Mobile-first, accessible layout (skip link, labels, focus states, `aria-live` updates,
  reduced-motion support) with no CSS or JS framework
- Works without JavaScript; JS only enhances (live slot availability, live service check, mobile
  menu, confirmations)
- Notifications disappear by themselves after 5 seconds (they wait while hovered or focused)
- SEO: unique titles and descriptions, canonical URLs, Open Graph, `AutoRepair` JSON-LD,
  `sitemap.xml`, `robots.txt`
- Email notifications (customer and workshop), logged locally or sent through any SMTP provider
- JSON-lines application log (one file per day, emails masked, IPs truncated), `/health`
  endpoint, security headers, rate limiting
- Versioned database migrations (`database/migrations/`)
- Daily **data-retention clean-up** that de-identifies or deletes data past its retention period

---

## Tech stack

| Kind | Name | Version | Purpose |
|---|---|---|---|
| **Languages (5)** | PHP | 8.6.0 (supports ≥ 8.4) | Server-side app |
| | SQL | SQLite / MySQL dialects | Schema & queries |
| | HTML | 5 | Templates |
| | CSS | modern CSS (custom properties, grid, `:has`) | Styling (`public/assets/css/app.css`) |
| | JavaScript | ES2022, no build step | Progressive enhancement (`public/assets/js/app.js`) |
| **Package manager (1)** | Composer | 2.11.3 | PHP dependencies & scripts |
| **Runtime libraries (2 direct, 19 incl. dependencies)** | symfony/mailer | 8.2.0 | Sending email (SMTP and other transports) |
| | vlucas/phpdotenv | 5.8.1 | Loads `.env` |
| **Dev libraries (1 direct)** | phpunit/phpunit | 13.5.1 | Unit tests |
| **Framework** | None (a small in-house kernel in `src/`) | – | Router, sessions, CSRF, views, validation (about 1,500 lines, easy to read) |
| **Databases (choose 1)** | SQLite | 3.x (tested 3.51) | Default: zero setup, a single file |
| | MySQL / MariaDB | MySQL 8.4+ / MariaDB 11.8 LTS (also tested 13.1) | Optional, for hosts that provide MySQL |
| **Web servers (2)** | PHP built-in server | – | Local development |
| | Apache (in Docker image) | 2.4 (tested 2.4.71) | Production |
| **Container images (4)** | php | `8.6-apache-bookworm` | App image |
| | composer | `2` | Build stage |
| | axllent/mailpit | `v1.34` | Catches email locally |
| | mariadb (optional) | `11.8` | MySQL-compatible database |
| **CI actions (3)** | actions/checkout | v7 | |
| | shivammathur/setup-php | v2 | |
| | actions/cache | v6 | |
| **Assets** | Lato font (self-hosted WOFF2) | 2.0, OFL | Typography |
| | Icons adapted from Lucide | ISC | Inline SVG sprite |
| **VS Code extensions (6)** | Intelephense, EditorConfig, PHPUnit, SQLite Viewer, Container Tools, GitHub Actions | see `.vscode/extensions.json` | Editing & tooling |

**Why this stack?** A local garage's website needs to be fast, cheap to host and easy to look
after. PHP runs on almost every host in Ghana and worldwide, from shared cPanel hosting to
Docker on a VPS. SQLite means no database server to manage, and switching to MySQL is a
one-line change. Without a heavy framework there are only 2 runtime dependencies to keep updated.

---

## Project structure

```
├── bin/                  Command-line scripts
│   ├── migrate.php         create/update database tables and apply migrations (idempotent)
│   ├── retention.php       delete or de-identify data past its retention period
│   ├── seed.php            first admin + optional demo data
│   ├── create-admin.php    create an admin or reset an admin's password
│   ├── lint.php            syntax-check every PHP file
│   └── smoke-test.php      end-to-end HTTP test of all key flows
├── config/site.php       ★ Business content: phone, hours, holidays, legal details, retention, services, team, FAQs
├── database/             schema.sqlite.sql, schema.mysql.sql, migrations/
├── docker/               Apache vhost, php.ini, container entrypoint
├── docs/                 Architecture, deployment and legal-compliance guides
├── public/               Web root (only this folder is served)
│   ├── index.php           front controller
│   ├── .htaccess           Apache rewrites & caching
│   └── assets/             css, js, fonts, images (WebP)
├── src/                  Application code (namespace CareKar\)
│   ├── App.php             kernel: services, middleware, security headers, errors
│   ├── Routes.php          every URL in one place
│   ├── Controllers/        Page, Booking, Contact, Auth, Account, Staff, Admin, Calendar, Privacy
│   ├── Repositories/       SQL for users, vehicles, bookings, messages, time entries, calendar, audit log, privacy requests, delay questions
│   ├── Services/           Auth, BookingService (slots/rules/late jobs), ServiceMatcher, HolidayCalendar, MaintenancePlanner,
│   │                       PrivacyService (export/erase), RetentionService, ComplianceChecker
│   ├── Http/               Request, Response, Router, Session
│   └── Support/            Validator, View, Mailer, Logger, Throttle
├── storage/              SQLite DB, logs, sessions (git-ignored, writable)
├── templates/            PHP templates: layouts, pages, auth, account, staff, admin, emails
├── tests/Unit/           PHPUnit tests
├── compose.yaml          Docker: app + Mailpit   (compose.mysql.yaml adds MariaDB)
├── Dockerfile            Production image
├── start.sh / start.ps1  One-command local start (macOS/Linux, Windows)
└── .env.example          All configuration options, documented
```

---

## Setup

### Prerequisites

| | macOS | Windows | Linux (Ubuntu/Debian) |
|---|---|---|---|
| PHP 8.4+ with `pdo_sqlite`, `mbstring`, `curl` | `brew install php` | `winget install PHP.PHP.8.4` (or download from windows.php.net), then enable `extension=pdo_sqlite`, `mbstring`, `curl`, `openssl` in `php.ini` | `sudo apt install php8.4-cli php8.4-sqlite3 php8.4-mbstring php8.4-curl php8.4-xml` (use the [ondrej/php PPA](https://launchpad.net/~ondrej/+archive/ubuntu/php) if your release lacks 8.4) |
| Composer 2 | `brew install composer` | [Composer-Setup.exe](https://getcomposer.org/Composer-Setup.exe) | [getcomposer.org/download](https://getcomposer.org/download/) |
| *Optional* Docker | Docker Desktop | Docker Desktop (WSL 2) | Docker Engine + Compose plugin |

### Install

```bash
git clone https://github.com/Daten7/CareKar-Incorporation-Website.git
cd CareKar-Incorporation-Website
composer setup        # composer install + copy .env + create tables + seed admin & demo data
```

`composer setup` runs `composer install`, copies `.env.example` to `.env`, creates the database
in `storage/database/carekar.sqlite`, and seeds:

| Role | Email | Password |
|---|---|---|
| Admin | `admin@taifaautoworks.example` | `change-me-please-123` (from `ADMIN_PASSWORD` in `.env`) |
| Staff | `tech@taifaautoworks.example` | `demo-password-123` |
| Customer | `customer@taifaautoworks.example` | `demo-password-123` |

Databases created before the rename keep their `@carekar.example` sign-ins.

Demo data is for local use only. With `APP_ENV=production` the seeder skips it and logs a warning
(the site still starts, with only your admin account).

---

## Running locally

### Option A: one command (recommended)

```bash
./start.sh                 # macOS / Linux
.\start.ps1                # Windows PowerShell
```
Then open **http://127.0.0.1:8000**. The script installs dependencies, creates `.env`, migrates
and seeds if needed, then starts the server.

**Test on your phone:** `./start.sh --lan` (or `.\start.ps1 -Lan`) listens on your network
and prints the address to open on a phone connected to the same Wi-Fi.

### Option B: Composer scripts

```bash
composer start             # http://127.0.0.1:8000
composer start:lan         # 0.0.0.0:8000 for phones on the same network
```

### Option C: Docker (closest to production)

```bash
docker compose up --build
```
- App: **http://localhost:8080** (Apache + PHP 8.6, the same image as production)
- Mailpit (every email the app sends): **http://localhost:8025**

To use MariaDB instead of SQLite:
`docker compose -f compose.yaml -f compose.mysql.yaml up --build`

Stop with `Ctrl+C`, or run `docker compose down`. Add `-v` to also delete the data volume.

Run the end-to-end smoke test against the running container (needs a fresh volume, since it
registers accounts):
```bash
docker compose exec -u www-data -e ADMIN_PASSWORD=smoke-admin-password-1 app \
  php bin/create-admin.php "Smoke Admin" smoke-admin@example.com
SMOKE_BASE_URL=http://localhost:8080 composer smoke      # 91 checks (the newsletter-confirmation and PHP-warning checks need a local server)
docker compose logs app | grep -i "php warning"          # should print nothing
```
Tested with Docker Desktop 29.10 and Compose v5.8, on both SQLite and MariaDB 11.8.

### Where do emails go locally?

By default `MAILER_DSN=log://default` writes every email to `storage/logs/mail-YYYY-MM-DD.log`, so you can
read booking confirmations without any mail server. Under Docker Compose, emails go to Mailpit.

---

## Using the site

1. **Book as a guest:** *Book a service* → pick a service, date and time → details → confirm.
   The reference appears on screen and in `storage/logs/mail-YYYY-MM-DD.log`.
2. **Customer:** register (or use the demo customer) → *My garage* → *Add a car* → see its
   maintenance plan → *Book for this car* → cancel from *Upcoming bookings*.
   To see the service check, choose *Oil & Filter Change* and write "the brakes squeal".
3. **Staff:** sign in as the technician → *Clock in* → *Start job* → *Complete & notify*. If the
   job is over its usual time, give the reason first.
4. **Admin:** sign in as admin → *Overview* → open a booking → set it to *Confirmed* and assign
   a technician (the customer is emailed), or to *Cancelled* with a reason → *Export CSV* → *Staff* to add real technicians.
5. **Holidays:** *Admin → Calendar* → close a day (for example Eid once it is announced) → try to
   book it as a customer: it is refused and listed under "Closed days coming up".
6. **Privacy:** submit a request on `/privacy` → *Admin → Privacy* shows it with its deadline →
   look the person up, export their data, then close the request. *Account settings* lets a
   customer download or delete their own data.

Create a real admin from the command line at any time:
```bash
php bin/create-admin.php "Your Name" you@yourdomain.com     # prompts for the password
```

---

## Configuration

All settings live in `.env` (copy from `.env.example`, where each option is documented):

| Variable | Default | Notes |
|---|---|---|
| `APP_ENV` | `local` | Use `production` live |
| `APP_DEBUG` | `true` | **Must be `false` in production** (hides error details) |
| `APP_URL` | `http://127.0.0.1:8000` | Public URL, used in emails, the sitemap and canonical links |
| `APP_TIMEZONE` | `Africa/Accra` | |
| `TRUST_PROXY` | `false` | `true` only behind a reverse proxy or load balancer you control |
| `DB_CONNECTION` | `sqlite` | `sqlite` or `mysql` |
| `DB_DATABASE` | `storage/database/carekar.sqlite` | SQLite file path, or the MySQL database name |
| `DB_HOST` / `DB_PORT` / `DB_USERNAME` / `DB_PASSWORD` | | MySQL only |
| `MAILER_DSN` | `log://default` | `smtp://user:pass@host:587` for real email |
| `MAIL_FROM`, `MAIL_FROM_NAME` | | Sender address |
| `SHOP_NOTIFY_EMAIL` | | Receives new bookings and contact messages |
| `SESSION_SECURE` | `auto` | Secure cookies over HTTPS |
| `SESSION_IDLE_MINUTES` | `120` | Auto sign-out after inactivity |
| `BOOKING_SLOT_CAPACITY` | `3` | Cars per time slot |
| `BOOKING_DAYS_AHEAD` | `60` | Booking window |
| `LOG_CHANNEL` / `LOG_LEVEL` | `file` / `debug` | `stderr` in containers. `file` writes `storage/logs/app-YYYY-MM-DD.log` |
| `HOSTING_PROVIDER` / `HOSTING_COUNTRY` | empty | Shown in the privacy notice (Act 843 s.27, s.30). **Set before going live** |
| `EMAIL_PROVIDER` / `EMAIL_PROVIDER_COUNTRY` | empty | Same, for your SMTP provider |
| `RETENTION_AUTO` | `true` | Run the retention clean-up on the first request each day. Set `false` if you schedule `php bin/retention.php` with cron |
| `SEED_DEMO_DATA` | `true` | Never `true` in production |
| `ADMIN_NAME` / `ADMIN_EMAIL` / `ADMIN_PASSWORD` | | First admin, created by the seeder |

Real environment variables take priority over values in `.env`.

**Business content** (phone number, address, opening hours, booking slot length, public holidays,
legal details, retention periods, services, maintenance intervals, team, reviews, FAQs) is all in
**`config/site.php`**. Edit that one file; no code changes are needed.

| `config/site.php` key | What it controls |
|---|---|
| `hours` | Opening hours per weekday (`null` = closed). Currently Mon–Fri 09:00–17:00, Sat 09:00–13:00 |
| `slot_minutes`, `last_slot_before_close` | Slot length (60) and how long before closing the last slot starts (120) |
| `holidays` | Ghana's fixed holidays, Easter offsets, Farmers' Day and the weekend → Monday rule. One-off closures and Eid go in *Admin → Calendar* |
| `legal` | Company name, registration number, TIN, **DPC registration number and expiry**, privacy and security email, Data Protection Supervisor |
| `services` → `max_minutes` | Longest usual time, in opening hours, before a job counts as late (`null` = never) |
| `services` → `keywords`, `accepts_any_problem` | Words that tie a problem to a service, used by the service check on the booking form |
| `admin` | `closed_bookings_visible_days` (1): how long closed bookings stay on the Bookings page. `erase_after_inactive_years` (2): how long a customer must be inactive before an admin can erase the account |
| `retention` | How long each kind of data is kept (see [docs/COMPLIANCE.md](docs/COMPLIANCE.md#retention-periods)) |

---

## Testing & pre-deployment checklist

```bash
composer check      # = composer lint + composer test + composer smoke
```

| Command | What it checks |
|---|---|
| `composer lint` | Every PHP file parses (`php -l`) |
| `composer test` | 81 PHPUnit tests: validation, service check, who may start, complete or cancel a job, late jobs and customer questions, admin erasure rule, booking slots and hours, Ghana holidays (Easter, Farmers' Day, weekend → Monday), calendar overrides, consent, capacity, vehicle ownership, data export and erasure, retention, newsletter double opt-in, privacy-request deadlines, log redaction, maintenance planner, password hashing, login throttling, routing |
| `composer smoke` | **96 end-to-end checks** over real HTTP against a temporary database: every page, 404s, legacy redirects, `/health`, `security.txt`, security headers, cookie flags, hours, holidays, booking (CSRF, validation, closed days, consent, capacity, honeypot, HTML escaping), registration, cars, cancellation with a reason, service check, access control (403/404), admin, job start and completion, staff closures, clock in/out, contact, newsletter double opt-in and unsubscribe, privacy requests, data export, account deletion, retention, audit log, CSV exports, and **no PHP warnings or deprecations** |

Smoke-test against MariaDB/MySQL (the database must be **empty**):
`DB_CONNECTION=mysql DB_HOST=127.0.0.1 DB_DATABASE=carekar_test DB_USERNAME=… DB_PASSWORD=… composer smoke`

**Before every deployment, run locally:**

- [ ] `composer check` passes (lint, unit tests, smoke test)
- [ ] `docker compose up --build` starts and `http://localhost:8080/health` returns `{"status":"ok"}`
- [ ] Every page loads: `/`, `/services`, `/book`, `/maintenance`, `/about`, `/contact`, `/privacy`, `/terms`, `/login`, `/register`
- [ ] Make a booking end to end; the confirmation email appears in Mailpit
- [ ] Sign in as customer, staff and admin and click through each area
- [ ] Browser dev tools console shows no errors (pages load with a strict Content-Security-Policy)
- [ ] Check the layout on a phone (`./start.sh --lan`) and on desktop
- [ ] `.env` for production has `APP_ENV=production`, `APP_DEBUG=false`, `SEED_DEMO_DATA=false`, a real `MAILER_DSN`, a strong `ADMIN_PASSWORD`, and `HOSTING_*` / `EMAIL_PROVIDER*` filled in
- [ ] *Admin → Privacy → Compliance checklist* shows no warnings you haven't dealt with
- [ ] *Admin → Calendar* has this year's Eid dates and any moved holidays

CI (`.github/workflows/ci.yml`) runs all of this on every push and pull request against PHP 8.4
and 8.6. It also smoke-tests on MariaDB 11.8, then builds the Docker image, waits for `/health`
and runs the smoke test against the container (Apache + OPcache).

---

## Deployment

Recommended: **Docker on a small VPS** (for example DigitalOcean, Hetzner or Vultr from about
US$5–6 a month) with **Caddy** in front for automatic HTTPS. You get full control, low cost, and the
SQLite database persists in a Docker volume. Shared cPanel hosting also works.

Full step-by-step guides (VPS + Docker, cPanel shared hosting, Render/Fly.io, backups, SMTP) are
in **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)**.

Quick version (VPS with Docker):
```bash
docker build -t carekar .
docker run -d --name carekar --restart unless-stopped -p 127.0.0.1:8080:80 \
  --env-file .env.production -v carekar-storage:/var/www/html/storage carekar
```
The container runs migrations on start, creates the admin from `ADMIN_EMAIL` and `ADMIN_PASSWORD`,
reports health at `/health`, and logs to stdout and stderr (`docker logs carekar`).

---

## Troubleshooting

| Problem | Fix |
|---|---|
| `Dependencies are missing. Run: composer install` | Run `composer install` in the project folder. |
| `could not find driver` | The PDO driver is missing. **macOS:** `brew reinstall php`. **Ubuntu:** `sudo apt install php8.4-sqlite3` (or `php8.4-mysql`). **Windows:** in `php.ini` uncomment `extension=pdo_sqlite` (and `extension=pdo_mysql`), then restart the terminal. Run `php -m` to confirm. |
| `Your requirements could not be resolved… php >=8.4` | Your PHP is too old: `php -v`. Upgrade (see Prerequisites). On macOS make sure `/opt/homebrew/bin` comes before `/usr/bin` in `PATH`. |
| Port 8000 already in use | **macOS/Linux:** `lsof -i :8000`, then stop that process, or run `php -S 127.0.0.1:8001 -t public public/index.php`. **Windows:** `netstat -ano \| findstr :8000`, then `taskkill /PID <pid> /F`. |
| `Permission denied` on `start.sh` | `chmod +x start.sh` (macOS/Linux). |
| PowerShell: "running scripts is disabled" | `powershell -ExecutionPolicy Bypass -File start.ps1` |
| `unable to open database file` / `attempt to write a readonly database` | The `storage/` folder must be writable. **macOS/Linux:** `chmod -R u+rwX storage`. **Docker:** the entrypoint fixes ownership; on a shared host, set `storage/` to 755 or 775. **Windows:** make sure the folder isn't read-only or inside a synced OneDrive folder that is locking it. |
| "Your session expired. Please try again." on every form | The session cookie isn't being kept. Use the same host you started with (`127.0.0.1` vs `localhost`), check `storage/sessions` is writable, and behind HTTPS keep `SESSION_SECURE=auto`. Behind a proxy that terminates TLS, set `TRUST_PROXY=true`. |
| Styles or JS missing in production | Point the web server's document root at `public/`, not the project root. On Apache, `mod_rewrite` must be enabled and `AllowOverride All` set. |
| Every page except `/` returns 404 on Apache | Enable rewrites: `sudo a2enmod rewrite && sudo systemctl reload apache2`, and allow `.htaccess` (`AllowOverride All`). On **nginx** use `try_files $uri /index.php?$query_string;` (see docs/DEPLOYMENT.md). |
| Emails not arriving | Locally they're in `storage/logs/mail-YYYY-MM-DD.log` (or Mailpit). In production check `MAILER_DSN` (URL-encode special characters in the password) and look for "Email failed" in the logs. Use your provider's SMTP port 587. |
| Can't sign in: "Too many sign-in attempts" | Wait 15 minutes, or clear the limiter: `sqlite3 storage/database/carekar.sqlite "DELETE FROM throttles;"` |
| Forgot the admin password | `php bin/create-admin.php "Name" admin@yourdomain.com` resets it. |
| Docker: `Cannot connect to the Docker daemon` | Docker isn't running. **macOS/Windows:** start Docker Desktop (`open -a Docker` on macOS) and wait for it to say *running*. **Linux:** `sudo systemctl start docker`; add yourself to the `docker` group to skip `sudo`. |
| Docker build: `cp: cannot stat 'modules/*'` while installing `opcache` | OPcache is built into PHP 8.5+, so don't `docker-php-ext-install opcache`. The Dockerfile already only installs `pdo_mysql`. |
| Docker: container keeps restarting | Run `docker compose logs app`. Usually the database is unreachable (`Database not reachable, giving up`) or `.env` has a bad value. |
| Docker: forgot the admin password | `docker compose exec -u www-data app php bin/create-admin.php "Name" admin@yourdomain.com` (it prompts for a new password). |
| Docker: `port is already allocated` | Change `"8080:80"` in `compose.yaml`, or stop whatever is using the port. |
| Docker on Windows is very slow | Keep the project inside the WSL 2 filesystem (`\\wsl$\…`), not on `C:\`. |
| `no such table: booking_concerns` / `no such column: terms_accepted_at` (or similar) | The database was created before the migrations were added. Run `php bin/migrate.php` (Docker runs it on start). |
| A booking date says "We're closed on … (Eid al-Fitr …)" but you are open | It comes from *Admin → Calendar*. Delete that entry, or add an *Open* entry for a moved holiday. |
| A booking is refused: "Your description sounds like …" | The problem matches another service. Choose that service, or *Computer Diagnostics* if unsure. If the check is wrong, adjust that service's `keywords` in `config/site.php`. |
| A completed or cancelled booking isn't on the Bookings page | It leaves the list after a day. Search the customer's name, phone, plate or reference, or filter by status. |
| *Start* or *Complete* is missing on the job board | Only the person assigned to the job sees them (the job says "(you)" next to your name). Admins assign the job from the booking page; the account must have the *staff* role. |
| *Erase* is missing for a customer | The account is still active. The page shows the date it can be erased from. The customer can delete it at any time in *Account settings*. |
| Newsletter subscribers missing from the CSV | Only **confirmed** sign-ups are exported. The person must click the link in the confirmation email (locally it's in `storage/logs/mail-YYYY-MM-DD.log` or Mailpit). Unconfirmed sign-ups are deleted after 30 days. |
| Admin overview shows "compliance items need attention" | Open *Admin → Privacy*: each warning says which setting to fill in. They are expected locally until you add your DPC number, contact details and providers. |
| Retention never seems to run | It runs on the first request of the day unless `RETENTION_AUTO=false`. Run it by hand: `php bin/retention.php` (**Docker:** `docker compose exec -u www-data app php bin/retention.php`). `storage/` must be writable for its `retention.json` state file. |
| Map on the contact page doesn't appear | It loads only after clicking *Show map* (privacy). If nothing happens, check your internet connection or ad blocker, or use the "Open the map" link. |
| MySQL: `SQLSTATE[HY000] [2002]` | The database isn't reachable: check `DB_HOST`/`DB_PORT`, and that the database exists (`CREATE DATABASE carekar CHARACTER SET utf8mb4;`). With Docker, wait for the healthcheck; the entrypoint retries for 60 s. |

Logs: `storage/logs/app-YYYY-MM-DD.log` (local) or `docker logs carekar` (container).

---

## Security & privacy

- Passwords hashed with **Argon2id** (bcrypt fallback) and rehashed automatically when settings change
- **CSRF tokens** on every form, **SameSite=Lax HttpOnly** session cookies (`__Host-` prefix + `Secure` over HTTPS), session ID regenerated on sign-in, idle timeout
- **Prepared statements** everywhere (the old site was vulnerable to SQL injection)
- All output HTML-escaped; strict **Content-Security-Policy** (no inline scripts), `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, HSTS on HTTPS
- **Rate limiting**: sign-in (5 per 15 min per IP + email), bookings, contact, registration, newsletter; honeypot field against bots
- Role-based access (customer / staff / admin); customers can only see and change their own cars and bookings
- CSV exports protected against formula injection
- Only `public/` is web-accessible; `.env`, code, database and logs are outside the web root
- Generic sign-in errors (no account enumeration); throttle keys are hashed (no raw IPs/emails stored)
- **Audit log** of sign-ins, failed sign-ins, profile changes, exports, erasures, closures and staff changes, with IPs truncated
- SQLite `secure_delete` so deleted personal data is overwritten on disk
- No analytics, advertising or third-party scripts; fonts and icons self-hosted; the map loads only when clicked

---

## Data protection & legal compliance

The site is built around Ghana's **Data Protection Act, 2012 (Act 843)**, the **Cybersecurity Act,
2020 (Act 1038)**, the **Electronic Transactions Act, 2008 (Act 772)** and the record-keeping rules
of the **Revenue Administration Act, 2016 (Act 915)**. It works the same whether it is hosted in
Ghana or abroad.

| Requirement | Feature |
|---|---|
| Tell people what you collect and why (s.23, s.27) | Privacy notice at `/privacy`, short notices on every form |
| Consent to marketing (s.40, Act 772 s.50) | Newsletter double opt-in, one-click unsubscribe |
| Access, correction, deletion (s.32–35) | *Download my data*, profile editing, *Delete my account*; request form with 40-day deadlines |
| Objection (s.39) | Request type with a 21-day deadline |
| Retention (s.24) | Daily clean-up: bookings de-identified after 6 years (tax records), messages deleted after 2 years, and more |
| Security (s.28) | See above |
| Processors (s.30) | Hosting and email providers named in the notice; reminder to sign DPAs |
| Breach notification (s.31; Act 1038 s.47(5)) | Written response plan: CERT-GH within 24 hours, then the DPC and the people affected |
| Children (s.37) | 18+ or guardian permission confirmed at booking and registration |

**The code can't do everything.** Before launch the business must register with the Data
Protection Commission, appoint a Data Protection Supervisor, sign processor agreements, and have
a lawyer review the privacy notice and terms. The full mapping, operator checklist, breach plan,
retention table and sources are in **[docs/COMPLIANCE.md](docs/COMPLIANCE.md)**. *This is not
legal advice.*

---

## Before going live

These are **placeholders** that must be replaced with real details:

- [ ] Phone number, WhatsApp number, email and exact address in `config/site.php` (currently `+233 20 000 0000` and `hello@taifaautoworks.example`)
- [ ] Map coordinates (`geo`) in `config/site.php`
- [ ] Opening hours (`hours` in `config/site.php`), and this year's Eid dates in *Admin → Calendar*
- [ ] Legal details in `config/site.php → legal`: company registration number, TIN, **DPC registration number and expiry**, privacy and security emails, Data Protection Supervisor
- [ ] `HOSTING_PROVIDER`, `HOSTING_COUNTRY`, `EMAIL_PROVIDER`, `EMAIL_PROVIDER_COUNTRY` in the production `.env`, with signed data-processing agreements
- [ ] Everything in the [operator checklist](docs/COMPLIANCE.md#what-the-business-must-do-operator-checklist)
- [ ] **Reviews** in `config/site.php` are sample text: replace them with genuine reviews (with the customers' permission) or remove them
- [ ] Team names and bios, company stats ("15+ years", "9,000+ cars") and about-page claims: make sure they are accurate
- [ ] Social media links
- [ ] Privacy notice and terms: have a Ghanaian lawyer review them against Act 843 and Act 772
- [ ] Photos: several come from iStock. Confirm you hold a licence for web use, or replace them with your own workshop photos (`public/assets/img/`, WebP, about 600–1,600 px wide)

---

## More documentation

- **[docs/ARCHITECTURE.md](docs/ARCHITECTURE.md)**: how a request flows, data model, booking rules, how to add a page or service
- **[docs/DEPLOYMENT.md](docs/DEPLOYMENT.md)**: production deployment, HTTPS, email, backups, retention cron, updates
- **[docs/COMPLIANCE.md](docs/COMPLIANCE.md)**: Ghana's data-protection and cybersecurity laws mapped to features, operator checklist, breach plan, retention periods, hours and holidays
