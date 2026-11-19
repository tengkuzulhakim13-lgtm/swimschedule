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
| Auth scaffolding | **No starter kit** (decided 2026-11-19). Login, sign-up, email verification, reset password and OTP screens are built by hand in Phase D from the Figma screens, using Laravel's built-in auth, verification and password broker. | Keeps the screens matching the design and avoids starter-kit files we would rewrite anyway. |
| OTP | **Custom, small**: `login_otps` table, hashed code, 60-second expiry, single use, throttled | The starter kit has no OTP step, so we add one after the password check. |
| Access control | `role` column on `users` + **route middleware** + **Policies** | Only 3 fixed roles (one admin account, instructors, members), so a permissions package is not needed. |
| Database | **MySQL** (SQLite in memory for automated tests) | Relational data fits the ERD; widely available on cheap hosting. |
| Data layer | **Eloquent** models + **migrations** + **seeders** | Schema is versioned in code; relationships map directly to the ERD. |
| Validation | **Form Request** classes | One place per form for rules and messages. |
| Business rules | Plain **Service classes** in `app/Services` | Conflict check, booking, waitlist, reschedule rule live outside controllers and are easy to test. |
| Email | Laravel Mail over SMTP, sent through the **database queue** | OTP, verification and notification emails without needing Redis. |
| Reminders | Laravel **scheduler** (one cron entry) | Class reminders and cleanup of expired OTPs. |
| Reports | Start with streamed **CSV** export; add Excel/PDF packages later if required | Keeps dependencies low until the club asks for Excel or PDF. |
| Testing | **Pest** or PHPUnit feature tests | Every business rule gets a test. |
| Code style | **Laravel Pint** (formatter) | One consistent style, zero config. |
| Version control | Git | Small commits per feature. |

## 2. Why this is the simplest robust choice
- **One deployable app.** No separate API, no Node server, no microservices. Fewer moving parts means fewer things to break.
- **Security comes with the framework.** Password hashing, CSRF protection, SQL parameter binding, session handling and rate limiting are defaults.
- **The hard part is business rules, not technology.** Conflict detection, capacity, waitlist and the one-day reschedule rule are plain PHP services backed by database constraints and tests.
- **Fits the team size and hosting.** Runs on any host with PHP and MySQL.

## 3. Deliberately NOT used (add later only if needed)

| Not used | Reason | Add later if |
|---|---|---|
| React/Vue single-page app or Inertia | Doubles the work (API, state, build) with no benefit here | The UI needs heavy client-side interaction |
| Separate REST API | Pages are server-rendered | A mobile app is built |
| Redis / queue workers on separate servers | Database queue is enough for this volume | Email volume grows |
| Permissions package (e.g. spatie/laravel-permission) | Only 3 fixed roles | Roles become configurable |
| Admin panel generators (e.g. Filament) | Would replace the designed Figma UI | Speed matters more than matching the design |
| Docker | Extra learning curve | Team needs identical environments |
| Payment gateway | Out of scope for version 1 (record payments only) | Online payment is required |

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
      Auth/              # login, OTP, register, reset
      Admin/             # one controller per admin module
      Instructor/
      Member/            # the "User" role in the report
    Middleware/          # EnsureRole, EnsureOtpVerified
    Requests/            # Form Requests, grouped by role
  Models/                # one Eloquent model per table
  Policies/              # BookingPolicy, SwimmerPolicy, ...
  Services/              # ConflictChecker, BookingService, WaitlistService, OtpService, ...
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
- Money: `decimal(8,2)`. Dates and times: stored in the database in the app time zone, set once in config.

## 7. Setup (first steps)
1. Install a local PHP + MySQL environment (for example Laravel Herd, Laragon or XAMPP) and Composer and Node.
2. `composer create-project laravel/laravel swimschedule`
3. (No auth starter kit; auth screens are built by hand in Phase D.)
4. Configure `.env`: database, mail (use a mail catcher such as Mailpit or Mailtrap in development), `APP_TIMEZONE`, and `OTP_EXPIRY_SECONDS=60`.
5. `php artisan migrate`, then `npm install` and `npm run dev`.
6. Run tests with `php artisan test` and format with `./vendor/bin/pint`.

## 8. Risks and how the stack handles them

| Risk | Mitigation |
|---|---|
| Two users book the last seat at the same time | Do the booking inside a DB transaction and lock the session row (`lockForUpdate`); add a unique index on (swimmer, session) |
| Double-booked instructor or pool | `ConflictChecker` service on create/edit plus database indexes on (instructor, date, time) and (pool, date, time) |
| OTP email delayed or lost | Resend button, throttle, 60-second expiry in config; SMS/authenticator later |
| A second admin is created by mistake or abuse | Admin is seeded once; sign-up rejects the admin role; unique database index on the admin role; test covers it |
| Users see each other's data | Policies on every controller action; swimmer queries always scoped to the signed-in member |
| Business rules drift over time | Every rule has a feature test; rules live in services, not controllers |

## 9. Decisions to confirm
1. Plain Blade + Alpine.js only, or add Livewire for the booking steps and calendar?
2. Table/model names `users`, `members`, `swimmers` as above?
3. Hosting target (shared hosting or VPS), which decides how queue and scheduler cron are run.
4. Pest or PHPUnit for tests.
