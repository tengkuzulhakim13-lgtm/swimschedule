# AGENTS.md: SwimSchedule

Web Based Swimming Instructor and Schedule Management System. Laravel (MVC), server-rendered Blade pages, MySQL. Three roles: `admin`, `instructor`, `member` (the "User" in the report; one member account can manage several swimmers). **There is only ONE admin account.** OTP, verification and reminders go through a Telegram bot (not email); online payment uses CHIP.

---

# IMPORTANT: ALWAYS RULES (apply to every task, before writing any code)

1. **Always read `memory-bank/architecture.md` before writing any code.** It contains the entire database schema.
2. **Always read `memory-bank/web-design-document.md` before writing any code.** It holds the features, roles, business rules, pages and design tokens.
3. **Always read `memory-bank/tech-stack.md` before adding a package, a library or a new kind of file.**
4. **After adding a major feature or completing a milestone, update `memory-bank/architecture.md`** (build status table, schema changes, change log) in the same change.
5. **Never change the database without a migration AND an update to the schema in `memory-bank/architecture.md`.**
6. **Ask before adding** a new table, role, package or framework that is not in these three files. Do not invent features that are not in the design document.
7. **Work in small steps:** plan, implement one feature, test it, update `memory-bank/`, then stop for review.
8. **Follow `memory-bank/implementation-plan.md` step by step, in order.** Do one step, run its Test, and only then start the next. Do not skip ahead or build anything the plan marks as out of scope.
9. **After each plan step passes its Test, add it to `memory-bank/progress.md`.** Read `progress.md` at the start of every session to see where to continue.

---

# ALWAYS: MODULARITY (no monoliths)

The code must be split into many small files. A giant single file is a failure, even if it works.

- **One class per file, one responsibility per file.**
- **Size limits (soft):** controller method at most 20 lines; controller file at most 150 lines; service class at most 250 lines; Blade view at most 200 lines. **Any file over 300 lines must be split** before continuing.
- **Controllers are thin:** Form Request validates, Policy authorizes, a Service does the work, the controller returns a view or redirect. Nothing else.
- **Business rules live only in `app/Services/`** (conflict check, booking and capacity, waitlist, one-day reschedule rule, OTP). Never in controllers, Blade views or routes.
- **Reusable UI is a Blade component** in `resources/views/components/` (button, input, badge, table, stat card, banner). Never copy and paste markup between pages.
- **JavaScript:** one small ES module per feature in `resources/js/`. No big inline `<script>` blocks and no single global script file.
- **Routes are split by role** (`routes/admin.php`, `instructor.php`, `member.php`, `auth.php`) and included from `routes/web.php`.
- **Statuses and roles are PHP Enums**, not loose strings.
- **No catch-all files** such as `Helpers.php`, `Utils.php`, `MiscController.php` or a `misc/` folder.

---

# WHEN WRITING PHP / LARAVEL CODE

- Use Form Request classes for validation and Policies for authorization on every controller action.
- Use named routes, route middleware (`auth`, `verified`, OTP check, role) and resource-style controllers.
- Avoid N+1 queries: use `with()` for relationships you loop over.
- Booking, capacity and waitlist changes run inside a database transaction and lock the session row (`lockForUpdate`).
- Never build SQL by string concatenation. Use Eloquent or query builder bindings.
- Define `$fillable` on every model. Use `casts` for enums, dates and decimals.
- Read configuration through `config()`. Do not call `env()` outside config files. OTP expiry is `config('swimschedule.otp_expiry_seconds')` and defaults to **60**.
- Format with Laravel Pint before finishing.

# WHEN TOUCHING THE DATABASE

- One migration per change. Never edit a migration that has already run.
- Match `memory-bank/architecture.md` exactly: column names, types, foreign keys, unique indexes (swimmer + session on bookings and waitlist) and the conflict-check indexes on `class_sessions`.
- Add factories for tests and seeders for roles and sample data.

# WHEN WRITING BLADE / UI

- Follow the Figma layout and the design tokens in `memory-bank/web-design-document.md` (section 8). Put tokens in the Tailwind config; do not hard-code hex colors in views.
- Pages are server-rendered. Use Alpine.js only for small interactions (tabs, dropdowns, confirm dialogs, step indicator).
- Always escape output with `{{ }}`. Every input has a label. Destructive actions ask for confirmation.
- Show a clear banner for conflicts, "no instructor available" and refused changes.

# WHEN WRITING SECURITY-SENSITIVE CODE (auth, OTP, payments, access control)

- Hash passwords and hash OTP codes. OTP is valid for **60 seconds**, single use, and rate limited.
- Never log passwords, OTP codes, bot tokens, API keys or webhook secrets.
- A member can only see and book for **their own swimmers**. Scope every swimmer and booking query to the signed-in member and test it.
- Admin-only and instructor-only routes are protected by role middleware **and** policies.
- **One admin only:** the admin is created by the seeder and nowhere else. Never write code that registers, creates, promotes, demotes or deletes an admin account. Sign-up and user-management forms must reject `role = admin`.

# WHEN WRITING TELEGRAM, HOLIDAY API OR PAYMENT CODE

- Call Telegram and the holidays API with Laravel's `Http` facade inside `app/Services/` (`TelegramService`, `HolidayService`). Do not add a Telegram SDK or a payment gateway package without asking.
- Keys and tokens live in `.env` and are read through `config/services.php` only.
- OTP, link and reminder messages go through the `MessageSender` interface: the Telegram sender in production, a local-only dev inbox locally. Never write message contents to the log.
- The only inbound endpoint is `POST /webhooks/telegram`. It is CSRF-exempt and rate limited, and it is verified first (Telegram's secret-token header). If verification fails, return 403 and change nothing. The handler must be idempotent.
- **Holidays:** pages read the `public_holidays` table and never call the holidays API. Only the sync (`holidays:sync`, the yearly scheduler entry, or the admin Sync button) calls the API, and a failed sync keeps the old rows.
- **Payments are a manual bank transfer. There is no payment gateway.** Bank details and the QR image come from the one-row `payment_settings` table (admin only), never hard-coded. A member's proof upload only sets `pending_verification`; a payment becomes `paid` only when the admin marks it.
- Payment proofs: accept only jpg, png or pdf up to 2 MB, store with a random name on the **private** disk, and open them only through a controller that checks the admin or the owning member.
- The database keeps money as `decimal(8,2)` in ringgit.
- Automated tests use `Http::fake()` and never call the real Telegram or holidays API.

# WHEN WRITING TESTS

- Every business rule has a feature test: conflict detection, capacity and waitlist, the one-day reschedule/cancel rule, OTP expiry and reuse, the Telegram secret check, payment proof upload rules, admin-only Paid status, holidays sync, the final test and certificate rules, swimmer ownership, and the one-admin rule (a second admin cannot be created).
- Run `php artisan test` before saying a task is done.

---

# BUSINESS RULES (summary; full list in `memory-bank/web-design-document.md`)

- A class session cannot overlap another session for the same instructor or the same pool.
- Bookings cannot exceed capacity. When full, the swimmer can join the waitlist.
- Reschedule or cancel only at least one day before the class.
- A package is a course of 10 classes (stored on the package) at one difficulty level. A swimmer enrolls in a package, books its classes, and pays once for the whole package (pay now by bank transfer with proof, or pay later). Booking is for one swimmer.
- Attendance and progress are per swimmer and can only be set by the assigned instructor or an admin.
- Every login needs a password and an OTP, except that the admin may skip the OTP when ADMIN_SKIP_OTP is on in the local environment (never in production). The OTP is sent through Telegram.
- There is exactly one admin account (seeded, never created through the app).
- A payment is Paid only when the admin marks it. Malaysia public holidays come from the stored holidays table and are marked on calendars (a session on a holiday shows a warning).
- The enrolment's last class is the final test (computed). Only the assigned instructor or the admin can tick Pass, and only if the swimmer was Present in every class. Pass completes the enrolment and creates one certificate (swimmer name, date, difficulty from the package) in the same transaction. A member can open only their own swimmers' certificates.

# COMMANDS (after the project is scaffolded)

```
php artisan serve                  # run locally
php artisan migrate                # apply migrations
php artisan migrate:fresh --seed   # reset local database with sample data
php artisan test                   # run tests
./vendor/bin/pint                  # format code
npm run dev                        # Vite dev server
npm run build                      # production assets
```

# DEFINITION OF DONE

A task is done only when: the code follows the modularity rules, tests pass, Pint is clean, `memory-bank/architecture.md` is updated if the schema or a milestone changed, and nothing outside the design document was added.

# DO NOT

- Do not put everything in one controller, service or view.
- Do not add React, Vue, a separate public API (the verified Telegram webhook is the only inbound endpoint), Redis, Docker, a permissions package or an admin-panel generator unless asked.
- Do not skip the Policy or Form Request "because it is a small change".

---

# WHEN EACH RULE GROUP APPLIES (for review)

| Rule group | Applies |
|---|---|
| Important: Always rules | Every task, before any code |
| Always: Modularity | Every task that creates or edits files |
| PHP / Laravel | Any `.php` file |
| Database | Migrations, models, seeders, factories |
| Blade / UI | Anything in `resources/views` or `resources/js` |
| Security-sensitive | Auth, OTP, payments, policies, middleware |
| Telegram, holidays and payment code | Phase J, the payment pages, and anything that calls Telegram or the holidays API |
| Tests | Every feature or bug fix |
