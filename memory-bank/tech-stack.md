# Tech Stack: SwimSchedule (Web Based Swimming Instructor and Schedule Management System)

**Goal:** the simplest stack that is still robust. **Principle:** one codebase, one server language (PHP), server-rendered pages, very little JavaScript, and boring, proven tools. Laravel is already decided; this file decides everything around it.

## 1. Recommended stack

| Layer | Choice | Why this one |
|---|---|---|
| Framework | **Laravel** (current stable release, MVC) | Auth, validation, mail, queues, scheduler, ORM and security defaults are built in. Nothing to wire together. |
| Language | PHP (the version your Laravel release requires) | One language on the server. |
| Pages | **Blade** templates (server-rendered) | No separate front-end app and no API layer to build or secure. |
| Styling | **Tailwind CSS** via Vite | Matches the Figma tokens (colours, radius, spacing) with small utility classes and reusable Blade components. |
| Interactivity | **Alpine.js** (small, `x-data` style) | Enough for tabs, dropdowns, confirm dialogs and the booking steps. Add Livewire only if a screen needs live server updates. |
| Auth scaffolding | **No starter kit** (decided 2026-11-19). Login, sign-up, Telegram linking, reset password and OTP screens are built by hand in Phase D from the Figma screens, using Laravel's built-in auth and password broker. | Keeps the screens matching the design and avoids starter-kit files we would rewrite anyway. |
| OTP | **Custom, small**: `login_otps` table, hashed code, 60-second expiry, single use, throttled, sent through Telegram | Laravel has no OTP step, so we add one after the password check. |
| Access control | `role` column on `users` + **route middleware** + **Policies** | Only 3 fixed roles (one admin account, instructors, members), so a permissions package is not needed. |
| Database | **MySQL** (SQLite in memory for automated tests) | Relational data fits the ERD; widely available on cheap hosting. |
| Data layer | **Eloquent** models + **migrations** + **seeders** | Schema is versioned in code; relationships map directly to the ERD. |
| Validation | **Form Request** classes | One place per form for rules and messages. |
| Business rules | Plain **Service classes** in `app/Services` | Conflict check, booking, waitlist, reschedule rule live outside controllers and are easy to test. |
| Messaging | **Telegram Bot API** through Laravel's `Http` client, sent through the **database queue** | OTP, verification, reset codes and reminders without email and without needing Redis. The user links Telegram once (deep link). |
| Payment | **Manual bank transfer** (no gateway): bank details and QR set by the admin, proof upload, admin verifies | Simplest option for a small club; no merchant account, no callback, no tunnel for payments. |
| Calendar data | **Malaysia Holiday API** (malaysia-holiday.dydxsoft.my, `GET /api/v1/holidays?year={year}`, no key, Selangor `SGR`) through Laravel's `Http` client, stored in `public_holidays` | Holidays are marked on every calendar without typing them in. Pages read the table, not the API. |
| Email | Not used | Telegram replaces it for OTP, verification and reminders. |
| Reminders | Laravel **scheduler** (one cron entry) | Class reminders (sent through Telegram) and cleanup of expired OTPs and link tokens. |
| Reports | Start with streamed **CSV** export; add Excel/PDF packages later if required | Keeps dependencies low until the club asks for Excel or PDF. |
| Testing | **PHPUnit** feature tests (decided 2026-11-19); `Http::fake()` for Telegram and the holidays API | Every business rule gets a test, and automated tests never call the real services. |
| Code style | **Laravel Pint** (formatter) | One consistent style, zero config. |
| Version control | Git | Small commits per feature. |

## 1a. External services (updated 2026-11-23)

| Service | Used for | Direction | Protection |
|---|---|---|---|
| Telegram Bot API | OTP, verification link, reset codes, class reminders | Outbound `sendMessage`; inbound webhook `POST /webhooks/telegram` | Bot token in `.env`; webhook secret-token header |
| Malaysia Holiday API (malaysia-holiday.dydxsoft.my) | Selangor (`SGR`) holidays for the calendars (`GET /api/v1/holidays?year={year}`) | Outbound only, run by sync (command, yearly scheduler, admin button) | No key; base URL and state code (`SGR`) in config; the stored table is what pages read |

Only the Telegram webhook needs a public URL, so local development uses a tunnel (ngrok or Cloudflare Tunnel) for that. Keys live only in `.env` and are read through `config/services.php`. Payments have no outside service: they are a bank transfer checked by the admin.

## 2. Why this is the simplest robust choice
- **One deployable app.** No separate API, no Node server, no microservices. Fewer moving parts means fewer things to break.
- **Security comes with the framework.** Password hashing, CSRF protection, SQL parameter binding, session handling and rate limiting are defaults.
- **The hard part is business rules, not technology.** Conflict detection, capacity, waitlist and the one-day reschedule rule are plain PHP services backed by database constraints and tests.
- **Fits the team size and hosting.** Runs on any host with PHP and MySQL.

## 3. Deliberately NOT used (add later only if needed)

| Not used | Reason | Add later if |
|---|---|---|
| React/Vue single-page app or Inertia | Doubles the work (API, state, build) with no benefit here | The UI needs heavy client-side interaction |
| Public REST API | Pages are server-rendered. Only one inbound endpoint exists (the Telegram webhook) and it is verified | A mobile app is built |
| Redis / queue workers on separate servers | Database queue is enough for this volume | Message volume grows |
| Permissions package (e.g. spatie/laravel-permission) | Only 3 fixed roles | Roles become configurable |
| Admin panel generators (e.g. Filament) | Would replace the designed Figma UI | Speed matters more than matching the design |
| Docker | Extra learning curve | Team needs identical environments |
| Telegram SDK package, payment gateway (CHIP or others) | Laravel's HTTP client is enough for a few calls; payment is a manual bank transfer | The club wants automatic online payment |

## 4. Architecture pattern
**Laravel MVC with thin controllers.**
- **Route** -> **Middleware** (auth, OTP-verified, role) -> **Controller** (thin) -> **Form Request** (validate) -> **Policy** (authorize) -> **Service** (business rules, in a DB transaction) -> **Model** (Eloquent) -> **Blade view**.
- Statuses (booking, payment, leave, etc.) are PHP **Enums**, not loose strings.
- Controllers never contain business rules. Views never contain queries.

## 5. Project structure (modular, no giant files)

```
app/
  Enums/                 # BookingStatus, PaymentStatus, Role, ...
  Http/
    Controllers/
      Auth/              # login, OTP, register, reset, link Telegram
      Webhooks/          # Telegram webhook (verified, CSRF-exempt)
      Admin/             # one controller per admin module
      Instructor/
      Member/            # the "User" role in the report
    Middleware/          # EnsureRole, EnsureOtpVerified
    Requests/            # Form Requests, grouped by role
  Models/                # one Eloquent model per table
  Policies/              # BookingPolicy, SwimmerPolicy, ...
  Services/              # ConflictChecker, BookingService, WaitlistService, OtpService, TelegramLinkService, PaymentService, HolidayService, EnrolmentService, CertificateService, Messaging/ ...
  Notifications/         # booking confirmed, schedule changed, ...
database/
  migrations/ seeders/ factories/
resources/
  views/
    layouts/ components/ auth/ admin/ instructor/ member/
  js/                    # small ES modules, one per feature
routes/
  web.php                # includes the files below
  admin.php instructor.php member.php auth.php
tests/
  Feature/ Unit/
memory-bank/             # AI context files (design doc, architecture, tech stack)
```

## 6. Naming conventions
- Tables: plural `snake_case` (`class_sessions`). Models: singular `StudlyCase` (`ClassSession`).
- ACCOUNT = Laravel `users` table (`role` column). The "User" role profile is `members` / `Member` in code to avoid clashing with Laravel's `User` model. Swimmer profiles are `swimmers` and belong to a member.
- Routes: `admin.*`, `instructor.*`, `member.*`. Views mirror routes.
- Money: `decimal(8,2)` in ringgit. Dates and times: stored in the database in the app time zone, set once in config.

## 7. Setup (first steps)
1. Install a local PHP + MySQL environment (for example Laravel Herd, Laragon or XAMPP) and Composer and Node.
2. `composer create-project laravel/laravel swimschedule`
3. (No auth starter kit; auth screens are built by hand in Phase D.)
4. Configure `.env`: database, `APP_TIMEZONE`, and `OTP_EXPIRY_SECONDS=60`. The Telegram keys are added in Phase J (bot token and webhook secret). The holidays API needs no key, only a base URL setting and `HOLIDAY_STATE_CODE=SGR`.
5. `php artisan migrate`, then `npm install` and `npm run dev`.
6. Run tests with `php artisan test` and format with `./vendor/bin/pint`.
7. (Phase J only) Start a tunnel (ngrok or Cloudflare Tunnel) so Telegram can reach your computer (webhook only).

## 8. Risks and how the stack handles them

| Risk | Mitigation |
|---|---|
| Two users book the last seat at the same time | Do the booking inside a DB transaction and lock the session row (`lockForUpdate`); add a unique index on (swimmer, session) |
| Double-booked instructor or pool | `ConflictChecker` service on create/edit plus database indexes on (instructor, date, time) and (pool, date, time) |
| OTP message delayed or lost | Resend button, throttle, 60-second expiry in config; Telegram send errors are shown to the user; SMS/authenticator later |
| A second admin is created by mistake or abuse | Admin is seeded once; sign-up rejects the admin role; unique database index on the admin role; test covers it |
| Users see each other's data | Policies on every controller action; swimmer queries always scoped to the signed-in member |
| Business rules drift over time | Every rule has a feature test; rules live in services, not controllers |
| A user loses their Telegram account | The admin clears the Telegram link and the user links again (open question in the design document) |
| Forged webhook | Verify the Telegram secret-token header; return 403 and change nothing if it fails |
| Fake or wrong proof of transfer | Only the admin can mark a payment Paid, after checking the bank account; the member's upload only sets Pending |
| Wrong payment amount | Money stays `decimal(8,2)` in ringgit; the payment page shows the amount and a reference so the admin can match the transfer |
| Unsafe or leaked upload | Accept only jpg, png or pdf up to 2 MB, store with a random name on the private disk, open only through a controller that checks the admin or the owner |
| Holidays API is down or wrong (it is a small community project) | Pages read the stored `public_holidays` table, never the live API; a failed sync keeps the old rows and can be retried; moon-based dates can be synced again when announced |

## 9. Decisions to confirm
1. Decided 2026-11-19: plain Blade + Alpine.js, no Livewire.
2. Decided 2026-11-19: table and model names `users`, `members`, `swimmers` as above.
3. Hosting target (shared hosting or VPS), which decides how queue and scheduler cron are run.
4. Decided 2026-11-19: PHPUnit.
5. Telegram webhook or polling in production? Proposed: webhook.
6. Decided 2026-11-23: no payment gateway; payment is a manual bank transfer. The club's bank details and QR image are needed before the payment page (H10) is finished; a Telegram bot token from BotFather is needed before J1.
7. Which tunnel tool for local testing (ngrok or Cloudflare Tunnel)? It is needed only for the Telegram webhook.
8. Decided 2026-11-26 (replaces the 2026-11-23 choice of Nager.Date): Malaysia public holidays come from the Malaysia Holiday API for Selangor (SGR). Check the live endpoint at step J6; Nager.Date (nationwide only) is the fallback.
9. Decided 2026-11-26: the certificate is a printable HTML page (print or save as PDF from the browser). No PDF package is needed.
