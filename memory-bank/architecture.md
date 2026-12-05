# Architecture: SwimSchedule

> The AI must read this file before writing any code. It holds the **entire database schema**. Update it after every major feature or milestone (see AGENTS.md). Status: Milestone 1 done (Phase A foundation and Phase B design system and layouts, 2026-11-26); Milestone 2 done (Phase C: all 24 tables, the one-admin guard and sample data, 2026-11-26); Milestone 3 done (Phase D: the full login flow for all three roles, 2026-11-26); Phase E done (profile and notifications pages shared by all roles, 2026-11-26); Milestone 4 done (Phase F: the admin interface, F1–F18, 2026-11-26); Milestone 5 done (Phase G: the instructor interface, G1–G7, 2026-11-26); Milestone 6 done (Phase H: the member interface, H1–H12, 2026-11-26 to 2026-11-30). Milestone 7 done (Phase I: quality and finishing, I1–I9, 2026-11-30; tag `v0.7-interface-complete`): the web interface is complete. Milestone 7b done (Phase K: business rules, K1–K4, 2026-11-30; tag `v0.8-rules-complete`): conflict check, waitlist with automatic promotion, one-day rule. Milestone 8 done (Phase J: integrations, J1–J9, 2026-12-01 to 2026-12-02; tag `v1.0-integrations-complete`): Telegram sender, verified webhook and link flow, real Link Telegram page, OTP and reset codes over Telegram, day-before class reminders, the holidays API service, the holiday sync with the admin Sync button, payment and certificate messages over Telegram, and the end-to-end check with the real bot and API (J9). The plan has 100 steps.

## 1. Overview
Laravel MVC web app, server-rendered Blade pages, MySQL. Three roles: `admin`, `instructor`, `member` (the "User" in the report). **There is exactly one admin account.** One member account can manage many swimmers (children or self). See `web-design-document.md` for features and business rules and `tech-stack.md` for the stack.

## 2. Build status
| Milestone | Status |
|---|---|
| Phase A: project foundation (Laravel 13 scaffold, `.env` and `config/swimschedule.php`, MySQL, Mailpit, Tailwind 4 + Alpine via Vite, Pint, smoke test) | done (2026-11-19) |
| Design system and layouts (Phase B; Milestone 1 = A1 to B14) | done (2026-11-26) |
| Auth screens: register, link Telegram, reset password (Phase D; messages go to a local dev inbox until Phase J) | done (Milestone 3, 2026-11-26): D1 login, D2 sign-up, D3 Link Telegram and dev inbox, D4 status pages, D7 reset password by Telegram code |
| Migrations and seeders for the schema below (Phase C; Milestone 2) | done (2026-11-26): C1–C7 migrations (all 24 tables, checked column by column against this file by `SchemaMatchesArchitectureTest`), C8 admin seeder, C10 sample data for every table |
| Login with OTP, role middleware | Local-only `ADMIN_SKIP_OTP` lets the admin skip the code in `APP_ENV=local` (never elsewhere; 2026-12-01). OTP login done (D5, D6: hashed 6-digit code, 60 s, single use, 5 wrong tries lock it, 30 s / 5 per hour resend limits; `active` middleware for pending and inactive accounts, D4). D8 logout (POST), D9 redirect by role and `role` middleware on the admin, instructor and member route groups, D10 placeholder dashboards: done (Milestone 3) |
| Seeder creates the single admin account; one-admin rule enforced | data layer done (C8, C9): `AdminSeeder`, `users.admin_slot` unique guard and `SingleAdminGuard` observer. Sign-up offers only instructor or member (D2); the admin user management forms never accept a role and `UserPolicy` refuses every action on the admin account (F2–F4) |
| Admin: users, instructors, class setup | done (F1–F8, 2026-11-26): dashboard, user list, approve/reject, edit/deactivate/activate/delete, instructors page, certifications, class setup page and forms (no delete) |
| Admin: class sessions with conflict check | sessions list, cancel (members told in app and on Telegram), create and edit form with the holiday warning done (F9, F10, 2026-11-26); the conflict check is done (K1, 2026-11-30: same instructor or pool, same date, overlapping time; back-to-back allowed; the refused save names the other session) |
| Admin: bookings, reschedule requests, payments | done (F11–F14, 2026-11-26): bookings page with three tabs, edit/cancel bookings, approve/reject reschedule requests (seat checked under a row lock), payments page with numbers, search and chips, record a payment, view a proof through the protected route, mark paid or reject with a note. Waitlist promotion (K2) and the member one-day rule (K3): done |
| Admin: payment details and public holidays | done (F17, F18, 2026-11-26): one-row payment details with a private QR image (shown through `/payment-qr` to signed-in users) and a member preview; stored public holidays by year with the Sync button disabled until J7 |
| Instructor: availability, schedule, roster, attendance, leave | done (Milestone 5, G1–G7, 2026-11-26): dashboard, set availability (month calendar with holidays; add, edit, delete own slots), schedule (week, month, list), roster with class numbers and the final test, attendance, remarks and levels, Pass / Not passed with the certificate, leave requests (pending, cancel). Admin approval of leave: not in the plan yet |
| Member: swimmers, booking, waitlist, reschedule/cancel, payment | done (Milestone 6, H1–H12, 2026-11-26 to 2026-11-30): dashboard (own numbers, upcoming classes, announcements), My swimmers (add and edit own swimmers; the emergency contact is the account's), booking steps 1–3 (swimmer and package, up to the package's classes, Pay now or Pay later; confirm saves the enrolment, bookings and one payment in one transaction) and the confirmation, My schedule (tabs, print / Save as PDF, Book more classes for an active enrolment with room: bookings only, no new payment), reschedule request (pending, stores the exact class) and cancel (row kept), progress and attendance per swimmer, Payments (own totals and history, receipts), pay by bank transfer (bank details and QR, proof JPG/PNG/PDF up to 2 MB on the private disk, sets Pending; only the admin marks Paid), certificates (own swimmers only, one A4 landscape page). Conflict check (K1), waitlist (K2) and the one-day rule (K3): done |
| Pages shared by all roles (Phase E) | done (2026-11-26): E1 profile page (personal information, change password, Telegram link state; Unlink Telegram added 2026-12-01, an approved addition), E2 notifications and announcements page (own notifications, announcements by audience, mark all as read) |
| Reports, announcements (creation), notifications (sending) | admin side done (F15, F16, 2026-11-26): announcements published, edited and deleted (shown by audience on /notifications; no Telegram broadcast), read-only reports for a month and skill level (exports disabled). Member notices for booking, reschedule and payment changes and session cancellations are sent in the app and on Telegram (F9, F12, F14). Reminders and exports: later phases |
| Quality and finishing (Phase I; Milestone 7 = interface complete) | done (2026-11-30, tag `v0.7-interface-complete`): I1 one flash component, I2 friendly error pages, I3 empty states with next steps, I4 one accessible confirmation dialog, I5 phone layout (sidebar menu), I6 accessibility (contrast tokens incl. `field` and `accent-ink`, focus outlines, skip link, unique titles), I7 authorization matrix over every route (no holes found), I8 one-admin tests, I9 full walkthrough in the browser (17 of 17 steps, section 9). The conflict check, the waitlist and the one-day rule were added in Phase K (next row) |
| Business rules (Phase K; Milestone 7b): K1 conflict check, K2 waitlist, K3 one-day rule, K4 tests and walkthrough | done (2026-11-30, tag `v0.8-rules-complete`): `ConflictChecker` (sessions and swimmers), `WaitlistService` (join, leave, automatic promotion in the freeing transaction, no schema change), the one-day rule in `RescheduleService::ensureCanChange()` (`change_notice_hours`, admin exempt); extended walkthrough 23 of 23 (section 9) |
| Integrations: Telegram bot (link, OTP, reminders, payment messages) and Malaysia public holidays sync (Phase J) | J1–J5 done (2026-12-01, no schema change): `TelegramService` (Http facade) behind `MessageSender`, chosen by `TELEGRAM_SENDER` (auto / telegram / dev; no token = dev inbox); `POST /webhooks/telegram` (secret header first, CSRF-exempt, 120/min, idempotent by `update_id`) links `/start <token>`; real deep link on Link Telegram, Simulate local-only; `telegram:set-webhook`; OTP and reset codes over Telegram with a withdrawn, resendable failed send; `reminders:send` hourly 09:00–21:00, once per class and user. J6–J8 done (2026-12-01, no schema change): `HolidayService` (Malaysia Holiday API, whole year filtered to SGR or nationwide, never throws; no Nager fallback, as Nager.Date has no Malaysian data), `HolidaySyncService` + `holidays:sync` (all years fetched first, upsert on the date, removal of dates no longer listed, a failed sync keeps the rows; scheduled 1 January and the 1st of every month), admin Sync button (POST, admin only, 3 per 10 minutes); proof-upload notice to the admin on Telegram, paid / rejected / certificate messages to the member once per event (row lock). J9 done (2026-12-02): end-to-end check by the owner with the real bot over a cloudflared quick tunnel and the live holidays API, all checked steps pass (section 9, J9). Milestone 8 done, tag `v1.0-integrations-complete` |

## 3. Database schema

Conventions: `id` is an unsigned big integer primary key; every table also has `created_at` and `updated_at` unless noted. `FK` = foreign key (index added). `UQ` = unique. Enum values are lower-case strings backed by PHP Enums. Money is `decimal(8,2)`.

### users (ACCOUNT, Laravel default auth table)
| Column | Type | Notes |
|---|---|---|
| id | PK | |
| username | string | UQ |
| email | string | UQ |
| email_verified_at | timestamp null | Laravel default; not used (accounts are verified by linking Telegram) |
| password | string | hashed |
| phone | string null | |
| telegram_chat_id | string null | UQ. Telegram chat that receives OTP codes and reminders |
| telegram_linked_at | timestamp null | Set when the user presses Start in the bot; the account counts as verified |
| role | enum | `admin`, `instructor`, `member`. Only one row may have `admin` (see Single admin rule) |
| status | enum | `pending`, `active`, `inactive` (the admin approves registrations) |
| remember_token | string null | |
| admin_slot | tinyint null, generated | 1 when `role = admin`, otherwise NULL; UQ. Database guard for the single admin rule (section 6) |

### login_otps
| Column | Type | Notes |
|---|---|---|
| id | PK | |
| user_id | FK -> users | cascade on delete |
| purpose | enum | `login` or `reset`, default `login`. The same table holds login codes and password reset codes |
| code_hash | string | never store the plain code |
| expires_at | timestamp | now + `OTP_EXPIRY_SECONDS` (60) |
| attempts | unsigned tinyint | default 0, limit attempts |
| consumed_at | timestamp null | single use |

### telegram_link_tokens
| Column | Type | Notes |
|---|---|---|
| id | PK | |
| user_id | FK -> users | cascade on delete |
| token_hash | string | UQ; never store the plain token |
| expires_at | timestamp | short-lived (for example 15 minutes) |
| used_at | timestamp null | single use |

### admins
Exactly **one row** (the single admin), created by the seeder.
| id PK | user_id FK UQ -> users | full_name string |

### instructors
| id PK | user_id FK UQ -> users | full_name string | bio text null | status enum (`active`, `inactive`) |

### members (the "User" role profile)
| id PK | user_id FK UQ -> users | full_name string | emergency_contact string null |

### swimmers
| Column | Type | Notes |
|---|---|---|
| id | PK | |
| member_id | FK -> members | owner; all access is scoped by this |
| skill_level_id | FK -> skill_levels | |
| full_name | string | |
| date_of_birth | date | |

### skill_levels
| id PK | name string UQ | description string null |

### pools
| id PK | name string UQ | lane_count unsigned int |

### packages
| id PK | name string UQ | fee decimal(8,2) | total_classes unsigned int (default 10) | skill_level_id FK -> skill_levels (the difficulty shown on the certificate) |

### certifications
| id PK | instructor_id FK | name string | issued_date date | expiry_date date |

### availabilities
| id PK | instructor_id FK | available_date date | start_time time | end_time time | quota unsigned int |

### leave_requests
| id PK | instructor_id FK | start_date date | end_date date | reason string null | status enum (`pending`, `approved`, `rejected`, `cancelled`) |

### class_sessions
| Column | Type | Notes |
|---|---|---|
| id | PK | |
| instructor_id | FK -> instructors | |
| pool_id | FK -> pools | |
| skill_level_id | FK -> skill_levels | |
| created_by | FK -> admins | |
| session_date | date | |
| start_time / end_time | time | end must be after start |
| capacity | unsigned int | |
| status | enum | `scheduled`, `cancelled`, `completed` |

Indexes: (`instructor_id`, `session_date`, `start_time`) and (`pool_id`, `session_date`, `start_time`) to support the conflict check (named `class_sessions_instructor_conflict_index` and `class_sessions_pool_conflict_index`).
The database refuses `end_time <= start_time`: CHECK constraint `class_sessions_end_after_start` on MySQL, `BEFORE INSERT/UPDATE` triggers on SQLite (tests).

### bookings
| Column | Type | Notes |
|---|---|---|
| id | PK | |
| swimmer_id | FK -> swimmers | |
| class_session_id | FK -> class_sessions | |
| enrolment_id | FK -> enrolments | the package this class belongs to |
| status | enum | `pending`, `confirmed`, `cancelled` |
| attendance_status | enum null | `present`, `absent` |
| progress_remark | text null | |
| test_result | enum null | `passed`, `not_passed`; used only on the enrolment's final test class |
| booked_at | timestamp | |

UQ (`swimmer_id`, `class_session_id`).

### enrolments
| Column | Type | Notes |
|---|---|---|
| id | PK | |
| swimmer_id | FK -> swimmers | |
| package_id | FK -> packages | |
| status | enum | `active`, `completed`, `cancelled` |
| completed_at | timestamp null | set when the instructor ticks Pass |

A swimmer has at most one `active` enrolment per package (checked in the service). One payment per enrolment. The **final test class** (the enrolment's non-cancelled booking with the latest session date) and each **class number** are computed, not stored.

### swimmer_certificates
Named to avoid the instructor `certifications` table. One row per completed enrolment.
| Column | Type | Notes |
|---|---|---|
| id | PK | |
| enrolment_id | FK -> enrolments | UQ (one certificate per enrolment) |
| swimmer_id | FK -> swimmers | |
| swimmer_name | string | copy of the name at the time |
| level_name | string | copy of the package's skill level name (the difficulty) |
| package_name | string | copy of the package name |
| issued_on | date | |
| issued_by | FK -> users null | the instructor or admin who ticked Pass |

The certificate number shown is `SS-C-` plus the `id` padded to six digits. It is not stored.

### reschedule_requests
| id PK | booking_id FK | requested_session_id FK -> class_sessions null | requested_date date | requested_time time | status enum (`pending`, `approved`, `rejected`) |

`requested_session_id` is the exact class the member chose (H7; null on delete). Approval (F12) moves the booking to it when it is set; rows from before 2026-11-30 have NULL and are matched by level, date and time.

### waitlist_entries
| id PK | swimmer_id FK | class_session_id FK | position unsigned int | status enum (`waiting`, `offered`, `removed`) |

UQ (`swimmer_id`, `class_session_id`).

### payments
| Column | Type | Notes |
|---|---|---|
| id | PK | |
| enrolment_id | FK -> enrolments | UQ (one payment for the whole package) |
| amount | decimal(8,2) | ringgit; the package fee |
| method | string null | `bank_transfer`, `cash` or null |
| status | enum | `unpaid`, `pay_later`, `pending_verification`, `paid`. Only the admin can set `paid` |
| paid_at | timestamp null | set when the admin marks it paid |
| proof_path | string null | proof of transfer on the **private** disk, random file name |
| proof_uploaded_at | timestamp null | |
| admin_note | string null | reason when the admin rejects a proof (status goes back to `unpaid`) |

The payment reference shown to the member is `SS-` plus the payment `id` padded to six digits. It is not stored.

### payment_settings
Exactly **one row** (seeded with placeholder values, edited only by the admin).
| id PK | account_name string | bank_name string | account_number string | qr_image_path string null (private disk, random name; shown only through `GET /payment-qr` to signed-in users) | instructions text null |

### public_holidays
Reference data synced from the holidays API; pages read this table only. Only holidays that apply to the club's state (SGR) or to every state are stored, one row per date (two holidays on one date are stored as "A / B"; J7).
| Column | Type | Notes |
|---|---|---|
| id | PK | |
| holiday_date | date | |
| name | string | name as given by the API (Malay) |
| is_subject_to_change | boolean | the API says the date may change |

UQ (`holiday_date`, `name`).

### announcements
| id PK | admin_id FK | title string | message text | event_date date null | audience enum (`all`, `instructors`, `members`) |

### notifications
Use Laravel's built-in database notifications table (`notifications`: uuid id, type, notifiable, data json, read_at) for the NOTIFICATION entity in the ERD.

### Laravel framework tables
`password_reset_tokens`, `sessions`, `jobs`, `failed_jobs`, `cache`, created by the default migrations.

## 4. Relationships (Eloquent)
- `User` hasOne `Admin` | `Instructor` | `Member` (by role); `User` hasMany `LoginOtp` and `TelegramLinkToken`.
- `Member` hasMany `Swimmer`. `Swimmer` belongsTo `SkillLevel`; hasMany `Enrolment`, `Booking`, `WaitlistEntry`, `SwimmerCertificate`.
- `Instructor` hasMany `Certification`, `Availability`, `LeaveRequest`, `ClassSession`.
- `ClassSession` belongsTo `Instructor`, `Pool`, `SkillLevel`, `Admin` (created_by); hasMany `Booking`, `WaitlistEntry`.
- `Package` belongsTo `SkillLevel`; hasMany `Enrolment`.
- `Enrolment` belongsTo `Swimmer`, `Package`; hasMany `Booking`; hasOne `Payment` and `SwimmerCertificate`.
- `Booking` belongsTo `Swimmer`, `ClassSession`, `Enrolment`; hasMany `RescheduleRequest`.
- `Admin` hasMany `Announcement`, `ClassSession`.
- `PaymentSetting` (one row) and `PublicHoliday` have no relationships; they are read-only reference data for pages.

## 5. Where logic lives
| Concern | Location |
|---|---|
| Conflict check (instructor, pool, time; a swimmer's overlapping classes) | `app/Services/ConflictChecker.php` (K1: `sessionClash` on session create and edit, in a transaction with the instructor and pool rows locked; `swimmerClash` in booking step 2, confirm, book more, reschedule options and `BookingMover`) |
| Booking, capacity, waitlist promotion | `app/Services/BookingService.php`, `WaitlistService.php` (K2: join, leave, queue positions, `fillFreedSeats()` called inside the transaction that frees a seat: member cancel, admin cancel, `BookingMover`) |
| Enrolment, package class cap, final test, Pass and certificate | `app/Services/EnrolmentService.php`, `CertificateService.php` |
| One-day reschedule/cancel rule | `app/Services/RescheduleService.php` (`ensureCanChange()`, K3: a member may change a class only if it starts at least `config('swimschedule.change_notice_hours')` (24) hours from now; the refusal names the cut-off; `refusal()` for pages; the admin's actions never call it) |
| OTP create/verify/expire | `app/Services/OtpService.php` |
| Send messages (OTP, link, reminders): `MessageSender` interface (`send()` returns bool, never throws), Telegram sender, local dev-inbox sender | `app/Services/Messaging/` (interface, dev inbox), `app/Services/TelegramService.php` (Telegram), chosen in `MessagingServiceProvider` |
| Telegram link tokens | `app/Services/TelegramLinkService.php` (`createLink()`, `linkByToken()` for the webhook, `simulate()` local only) |
| Day-before class reminders | `app/Services/ClassReminderService.php` (command `reminders:send`, scheduled in `routes/console.php`) |
| Payment proof upload, admin mark paid or reject, payment reference | `app/Services/PaymentProofService.php` (member upload, H10), `app/Services/PaymentService.php` (admin record, mark paid, reject, stream the proof), `Payment::reference()` |
| Holidays API call and sync into `public_holidays` | `app/Services/HolidayService.php` (fetch and filter one year, J6), `app/Services/HolidaySyncService.php` (upsert, J7), command `holidays:sync`, button `Admin\HolidaySyncController` |
| Inbound webhook | `app/Http/Middleware/VerifyTelegramSecret.php` (secret header, first), `app/Http/Controllers/Webhooks/TelegramWebhookController.php` (thin), `app/Services/Telegram/TelegramUpdateHandler.php` (`/start <token>`, idempotent by `update_id`) |
| Role gate | `app/Http/Middleware/EnsureRole.php` |
| OTP gate | `app/Http/Middleware/EnsureOtpVerified.php` |
| Ownership checks (swimmer, booking) | `app/Policies/*` |

## 6. Single admin rule
- The system has **one admin only**. The admin user and the matching `admins` row are created by `DatabaseSeeder` from `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env`.
- Sign-up and every Form Request reject `role = admin`. No route, form or API creates, promotes, demotes or deletes an admin; the admin cannot delete or deactivate their own account.
- Database guard: a nullable generated column on `users` (for example `admin_slot`, equal to 1 when `role = 'admin'`, otherwise NULL) with a **unique index**, so a second admin row is impossible. (SQLite tests may use an app-level check instead.)
- `admins` is kept as a profile table so the ERD and foreign keys (`class_sessions.created_by`, `announcements.admin_id`) stay the same; it always has one row.
- Test: creating a second admin, registering as admin and deleting the admin must all fail.

## 7. External services and inbound endpoints

| Service | Outbound calls | Inbound endpoint | Verified by |
|---|---|---|---|
| Telegram Bot API | `sendMessage` (OTP, link confirmation, reset codes, reminders, payment messages); `setWebhook` (only from `telegram:set-webhook`) | `POST /webhooks/telegram` (receives `/start <token>`) | Secret-token header set when the webhook is registered |
| Malaysia Holiday API (malaysia-holiday.dydxsoft.my) | `GET /api/v1/holidays?year={year}` (current and next year; the whole year is fetched and an item kept if `state_codes` include `SGR` or all 16 codes; live answer checked 2026-12-01: `{data: [{name, date, day_name, state_codes, is_subject_to_change}], meta: {year, count}}`) | none | No key; read only; base URL and state code in config |

- Keys and tokens live in `.env`, read through `config/services.php`. They are never logged.
- The Telegram webhook is CSRF-exempt, rate limited, idempotent, and changes nothing unless verification passes (otherwise 403). It is the only inbound endpoint.
- There is no payment gateway. A payment becomes `paid` only when the admin marks it; a member's proof upload only sets `pending_verification`. Proof files are on the private disk and opened through a controller that checks the admin or the owner.
- Pages read `public_holidays`. The holidays API is called only by the sync (command `holidays:sync`, the yearly scheduler entry, or the admin Sync button), and a failed sync keeps the existing rows.
- Holidays (J6, J7): settings `HOLIDAYS_BASE_URL` (default https://malaysia-holiday.dydxsoft.my) and `HOLIDAY_STATE_CODE` (SGR) in `config/services.php` `holidays`, no key. `HolidayService::fetchYear()` never throws: a connection error, an HTTP error, an unexpected body or a year with no holidays for the state is a clear failure. No fallback source: Nager.Date answers 204 (no data) for Malaysia. `HolidaySyncService::sync()` fetches every year first, then in one transaction upserts on the date and removes the year's dates the API no longer lists; any failed year changes nothing. `php artisan holidays:sync [--year=]` prints the source and added / updated / unchanged / removed; scheduled `yearlyOn(1, 1, 02:00)` and `monthlyOn(1, 03:00)`, `withoutOverlapping`. The admin Sync button is `POST /admin/holidays/sync` (admin only, 3 per 10 minutes) with a flash of the counts or the error.
- Payment and certificate messages (J8): paid, rejected (with the admin note) and certificate ready go to the member, and a proof upload to the admin, through `MemberNotifier` (in the app always, on Telegram when linked). Mark paid and reject lock the payment row and act only while it waits for the check, and the certificate message is sent only when the certificate is created, so each event sends one message. Texts never carry bank details, account numbers or file names.
- Money is stored as `decimal(8,2)` ringgit.
- Telegram settings (all in `.env`, read only in `config/services.php` `telegram`): `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_WEBHOOK_SECRET` (letters, digits, `_`, `-`), `TELEGRAM_SENDER` (`auto` = Telegram when a token is set and the app is not local; `telegram` = force, also locally; `dev` = dev inbox). No token = the dev inbox, so the app keeps working. `phpunit.xml` forces all of them empty and `dev`, and `Tests\TestCase` calls `Http::preventStrayRequests()`, so no test reaches Telegram.
- Sending (J1): `TelegramService::send()` posts `sendMessage`; any failure returns false and logs only the method, HTTP status and Telegram error code (the token is in the URL, so requests, URLs and exception messages are never logged or rethrown). Notices ignore a failure; OTP and reset codes withdraw the code and show "could not send" with a resend (J4).
- Webhook (J2): `POST /webhooks/telegram` → `throttle:telegram-webhook` (120 a minute per IP) → `telegram.secret` (`hash_equals` on `X-Telegram-Bot-Api-Secret-Token`; missing, wrong or none configured = 403, nothing changes) → handler. Only `/start [token]` in a private chat; each `update_id` once (cache, 1 day); a valid, unexpired, unused token links the chat (token and user rows locked); a chat already on another account is refused; a short reply goes back to the chat. A verified request always gets 200.
- Checking the bot and webhook: `php artisan telegram:webhook-info` (bot username, token valid, webhook URL, pending updates, last error; never the token).
- Registering the webhook (J3): `php artisan telegram:set-webhook https://<public-address>` calls `setWebhook` with `<address>/webhooks/telegram`, the secret token and `allowed_updates=[message]`; it prints neither the token nor the secret.
- Reminders (J5): `php artisan reminders:send [--date=]`, scheduled hourly 09:00–21:00 (`schedule:work` locally, the cron entry in production). Recorded as a `ClassReminder` notification after a successful send, so nobody gets the same class twice; failed sends retry next run; never payment or bank details.
- Local development: a tunnel (ngrok or Cloudflare Tunnel) gives Telegram a public https URL (no explicit port). With the dev inbox as sender, messages go to `/dev/messages` (local only).

## 8. File purposes

Add one line per new file or folder as it is created (path: what it is for). Empty until the project is scaffolded.

| Path | Purpose |
|---|---|
| `memory-bank/` | AI context: design document, tech stack, plan, progress, architecture |
| `config/swimschedule.php` | App settings read via `config()`: `otp_expiry_seconds` (60), `change_notice_hours` (24, `CHANGE_NOTICE_HOURS`; K3), `admin.email`, `admin.password` (seeder only) |
| `resources/css/app.css` | Tailwind v4 entry; the `@theme` block holds design tokens (muted, success, warning, danger darkened in I6 for 4.5:1 text contrast; `accent-ink` for teal text, the bright `accent` for bars only; `field` for form field borders at 3:1); `[x-cloak]` rule for Alpine |
| `resources/js/app.js` | Vite JS entry; starts Alpine.js. Feature modules are imported from here |
| `tests/Feature/ConfigurationTest.php` | Confirms OTP expiry is 60 s, time zone is Asia/Kuala_Lumpur, admin seed keys exist |
| `tests/Feature/HomePageSmokeTest.php` | Smoke test: the home page returns 200 OK |
| `vite.config.js` | Vite inputs (`app.css`, `app.js`, `styleguide.js`) and the self-hosted Inter font (400–700, via the laravel-vite-plugin Bunny fonts helper; `@fonts` in layouts) |
| `app/Http/Middleware/EnsureLocalEnvironment.php` | `local.only` middleware: 404 outside the local environment (used by `/styleguide`) |
| `app/Providers/AppServiceProvider.php` | Registers `resources/views/layouts` as the `layouts` component namespace (`<x-layouts::name>`) |
| `resources/views/layouts/styleguide.blade.php` | Layout for the local-only style guide |
| `resources/views/styleguide/` | Style guide page (`index`) and one partial per section in `sections/` |
| `resources/views/components/styleguide/` | Style guide-only components: `section`, `swatch` |
| `resources/js/styleguide.js` | Style guide only: shows each swatch's rendered hex value and whether Inter loaded |
| `resources/views/components/button.blade.php` | `<x-button>`: primary / secondary / danger; renders `<a>` when `href` is given |
| `app/View/Components/Form/FormField.php` | Abstract base for form fields: id, label link, hint, validation error, `aria-describedby`, old input |
| `app/View/Components/Form/{Input,Select,Textarea,Checkbox}.php` | `<x-form.input>`, `<x-form.select>`, `<x-form.textarea>`, `<x-form.checkbox>`; views in `resources/views/components/form/` |
| `resources/views/components/form/field.blade.php` | `<x-form.field>` wrapper: label above, hint and error below |
| `app/Enums/BadgeStatus.php`, `app/Enums/BadgeTone.php` | The 15 badge statuses, their labels and colour (success / warning / danger) |
| `resources/views/components/badge.blade.php` | `<x-badge status="...">` pill badge |
| `resources/views/components/card.blade.php` | `<x-card>`: white panel with optional title and `actions` slot |
| `resources/views/components/stat-card.blade.php` | `<x-stat-card>`: label, big number, caption |
| `resources/views/components/banner.blade.php` | `<x-banner>`: info / success / warning / error message strip (conflicts, no instructor available, refused changes) |
| `resources/views/components/skip-link.blade.php` | I6 `<x-skip-link>`: first Tab stop in the guest, app and wizard layouts, jumps to `<main id="main">` |
| `tests/Feature/Rules/` | Phase K tests: `ConflictCheckTest` (K1), `WaitlistTest` (K2), `OneDayRuleTest` (K3) |
| `tests/Feature/Authorization/` | I7 authorization matrix: `AuthorizationMatrixTest` (every route x guest, admin, instructor, member, pending, inactive; other people's records), `RouteRules` (the rule of every route; a new route needs one), `MatrixWorld` (own and other fixtures) |
| `tests/Feature/Quality/` | Phase I tests: flash messages, error pages, empty database sweep, confirmation dialog, responsive markup, accessibility (titles, landmarks, labels), one admin (I8: sign-up with forged fields, no screen offers admin, no route changes the admin, database guard, no code path promotes or demotes); `VisitsRolePages` trait lists each role's pages from the route list. `tests/Unit/TokenContrastTest.php` checks the colour tokens |
| `resources/views/components/change-rule-banner.blade.php` | K3 `<x-change-rule-banner>`: "Classes can be rescheduled or cancelled up to N hours before they start" (N from config) on My schedule and the reschedule and cancel pages |
| `resources/views/components/flash.blade.php` | I1 `<x-flash>`: the only place session messages are shown (`status` = success, `error` = refused, plus a validation summary); in the guest, app and wizard layouts |
| `resources/views/components/empty-state.blade.php`, `tests/Feature/Quality/EmptyDatabasePagesTest.php` | I3 `<x-empty-state message>` (message and an optional next-step button) for non-table lists; empty messages carry `data-empty-state`. The test visits every parameter-free GET page of each role (from the route list) on an empty database |
| `resources/views/errors/{403,404,419,500}.blade.php`, `components/error-page.blade.php`, `app/Http/Controllers/FallbackController.php` | I2 friendly error pages (app layout when signed in, guest layout otherwise; no exception details); the fallback route sends unknown addresses through the web middleware (405 kept for other verbs) |
| `resources/views/components/table.blade.php`, `components/table/` | `<x-table>` with empty state; `<x-table.cell>`, `<x-table.actions>`, `<x-table.action>` |
| `resources/views/components/chip.blade.php` | `<x-chip>`: filter chip / tab, active state |
| `resources/views/components/search-input.blade.php` | `<x-search-input>`: search box with a screen-reader label |
| `resources/views/components/filter-bar.blade.php` | `<x-filter-bar>`: GET form above tables holding search and chips |
| `tests/Feature/Components/` | Component tests: buttons, form fields, badges, cards and banners, table, chips and filter bar, calendars |
| `tests/Feature/StyleguideTest.php` | `/styleguide` is 200 locally and 404 in production |
| `tests/Unit/NoHardCodedColoursTest.php` | Fails if any Blade view (except the scaffold `welcome`) contains a hex colour |
| `resources/views/layouts/document.blade.php` | `<x-layouts::document>`: HTML shell for every layout (head, `@fonts`, `@vite`, optional extra `scripts`); attributes go on `<body>` |
| `resources/views/layouts/guest.blade.php` | `<x-layouts::guest>`: split screen for login, sign-up, OTP and reset password (brand panel left, card with heading, form slot and `footer` slot right) |
| `resources/views/layouts/app.blade.php` | `<x-layouts::app role title subtitle>`: role sidebar, page header with `actions` slot, content area |
| `resources/views/components/logo.blade.php` | `<x-logo tone size>`: round "S" mark and app name (dark for the sidebar, light on the brand panel) |
| `resources/views/components/sidebar.blade.php`, `components/sidebar/item.blade.php` | `<x-sidebar>` shell (logo, role label, nav, `bottom` slot; below `lg` a top bar with a Menu button that opens the links, I5) and `<x-sidebar.item href active>` (dot, active highlight, `aria-current`) |
| `resources/views/components/page-header.blade.php` | `<x-page-header>`: page title, subtitle and action buttons |
| `config/navigation.php` | The one list of navigation links per role (label, path, optional active `match` patterns, optional `topbar` flag for the wizard top bar) |
| `app/View/Components/RoleSidebar.php` | `<x-role-sidebar role current>`: the role's sidebar from `NavigationMenu`; view `components/role-sidebar.blade.php` |
| `app/Navigation/NavigationMenu.php` | Reads a role's links from `config/navigation.php` and marks the current page active (shared by the sidebar and the wizard top bar) |
| `resources/views/layouts/wizard.blade.php` | `<x-layouts::wizard :step title subtitle user-name>`: booking wizard (top bar, three-step indicator, page header, 1000px column) |
| `app/View/Components/WizardTopbar.php` | `<x-wizard-topbar user-name current>`: logo, the member links flagged `topbar`, user initial; view `components/wizard-topbar.blade.php` |
| `resources/views/components/step-indicator.blade.php` | `<x-step-indicator :steps :current>`: done / active / upcoming steps (`data-state`, `aria-current="step"`) |
| `app/Calendar/HolidayList.php` | Public holidays by date for calendars; accepts a `date => name` map or rows with `date` and `name` |
| `app/View/Components/Calendar/{Month,Week}.php` | `<x-calendar.month>` (Sunday-first days, slot labels, selected day) and `<x-calendar.week>` (Monday-first, time rows, session cells); both mark holidays; views in `components/calendar/` with the shared `header` and `holiday-label` |
| `resources/views/styleguide/previews/` | Local-only full-page previews: `/styleguide/layouts/guest`, `/styleguide/layouts/app?role=…&page=…` and `/styleguide/layouts/wizard?step=1|2|3` |
| `database/migrations/2026_11_26_00000{1..8}_*.php` | C1 users (role, status, Telegram columns; `name` dropped), C2 role profiles, C3 reference tables, C4 instructor tables, C5 class sessions, C6 swimmers/enrolments/bookings/waitlist/payments/reschedule/certificates, C7 announcements/login OTPs/Telegram link tokens/payment settings/public holidays, 000008 Laravel notifications (`data` as json) |
| `app/Enums/{Role,UserStatus,InstructorStatus,LeaveStatus,ClassSessionStatus,EnrolmentStatus,BookingStatus,AttendanceStatus,TestResult,WaitlistStatus,PaymentStatus,RescheduleStatus,AnnouncementAudience,OtpPurpose}.php` | Status, role and purpose values, cast on the models |
| `app/Models/` | One model per table with the section 4 relationships: `User` (`role` and `status` not mass assignable), `Admin`, `Instructor`, `Member`, `Swimmer` (`member_id` not mass assignable; create through `$member->swimmers()`), `SkillLevel`, `Pool`, `Package`, `Certification`, `Availability`, `LeaveRequest`, `ClassSession`, `Enrolment`, `Booking`, `WaitlistEntry`, `Payment`, `RescheduleRequest`, `SwimmerCertificate`, `Announcement`, `LoginOtp`, `TelegramLinkToken` (hashes hidden), `PaymentSetting`, `PublicHoliday`. Status and outcome columns are set explicitly by services, never mass assigned |
| `database/factories/` | One factory per model (`UserFactory` states: `admin`, `instructor`, `pending`, `telegramLinked`) |
| `database/migrations/2026_11_26_000009_add_admin_slot_to_users_table.php` | C9 database guard: generated `users.admin_slot` (1 for the admin) with a unique index |
| `app/Observers/SingleAdminGuard.php`, `app/Exceptions/SingleAdminViolation.php` | C9 application check on `User` (`#[ObservedBy]`): no second admin (create or promote); the admin is never demoted, deactivated or deleted |
| `database/seeders/AdminSeeder.php` | C8: the only place an admin is created, from `config('swimschedule.admin.*')` (`ADMIN_USERNAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD`); does nothing if an admin exists |
| `database/seeders/SampleDataSeeder.php`, `database/seeders/SampleData/` | C10 development sample data (never in production): reference data, instructors, members, sessions, the finished enrolment, enrolments/bookings/payments/waitlist, announcements, settings and holidays. Sample accounts share `config('swimschedule.sample_password')` (`SAMPLE_PASSWORD`, set only in `.env`) |
| `routes/auth.php` | Login, sign-up and Link Telegram routes (guest), throttled; `telegram.simulate` is local only. Included from `routes/web.php`, which also holds the local-only `/dev/messages` |
| `app/Http/Controllers/Auth/` | Thin controllers: `LoginController`, `RegisterController`, `TelegramLinkController`, `SimulateTelegramLinkController` (local only) |
| `app/Http/Controllers/Dev/DevMessagesController.php` | Local-only dev inbox page (`/dev/messages`) |
| `app/Http/Requests/Auth/{Login,Register}Request.php` | Login (username or email, password) and sign-up rules; sign-up role must be `instructor` or `member` |
| `app/Services/Auth/` | `LoginService` (password step, same answer and timing for unknown accounts), `RegistrationService` (user + profile in one transaction, role from a fixed map, status pending), `UsernameGenerator` (username from the email), `PendingAccount` (session key for the account not yet logged in) |
| `app/Services/TelegramLinkService.php` | Telegram deep link with a hashed 15-minute single-use token; `linkByToken()` links the chat for the webhook (outcome enum `TelegramLinkOutcome` with the reply text); `simulate()` for local development with the dev inbox |
| `app/Services/TelegramService.php` | Telegram Bot API through the Http facade: `send()` (the `MessageSender`), `setWebhook()`; failures are false, secrets never logged |
| `app/Services/Telegram/TelegramUpdateHandler.php`, `app/Http/Middleware/VerifyTelegramSecret.php`, `app/Http/Controllers/Webhooks/TelegramWebhookController.php`, `routes/webhooks.php` | The inbound Telegram webhook (J2) |
| `app/Services/ClassReminderService.php`, `app/Notifications/ClassReminder.php` | Day-before class reminders (J5) |
| `app/Services/HolidayService.php`, `app/Services/HolidaySyncService.php`, `app/Services/Holidays/` (`HolidayData`, `HolidayFetchResult`, `HolidaySyncResult`) | The holidays API client and the sync into `public_holidays` (J6, J7) |
| `app/Http/Controllers/Admin/HolidaySyncController.php`, `app/Http/Requests/Admin/SyncHolidaysRequest.php` | The admin Sync button (`PublicHolidayPolicy::sync`) |
| `app/Console/Commands/` | `SetTelegramWebhook` (`telegram:set-webhook`), `TelegramWebhookInfo` (`telegram:webhook-info`: bot, token valid, webhook state; no secrets), `SendClassReminders` (`reminders:send`), `SyncHolidays` (`holidays:sync`) |
| `app/Exceptions/OtpNotSent.php` | A code Telegram did not take (withdrawn; the OTP page and reset page show it) |
| `app/Services/Messaging/` | `MessageSender` interface (`send(): bool`); `DevInboxSender` (local and testing only; false elsewhere) and `DevInbox` (newest 50 messages in the cache for `swimschedule.dev_inbox_minutes`, never logged) |
| `app/Providers/{RateLimit,Messaging}ServiceProvider.php` | Named `login`, `otp`, `password-reset`, `register` and `telegram-webhook` rate limits; the `MessageSender` binding (no token or `dev` = dev inbox; `telegram` = Telegram; `auto` = Telegram unless local) |
| `resources/views/auth/`, `resources/views/dev/messages.blade.php` | Login, sign-up and Link Telegram pages (guest layout); dev inbox page |
| `resources/js/password-rules.js` | Alpine `passwordRules`: live password checklist on sign-up |
| `tests/Feature/Auth/` | Login, sign-up and Link Telegram tests (including the production 404s and no logging of messages) |
| `app/Http/Middleware/EnsureAccountIsActive.php` | `active` middleware on every dashboard route: pending accounts go to `/account/pending`, inactive ones to `/account/inactive` |
| `app/Http/Controllers/Auth/{AccountStatus,Otp}Controller.php`, `app/Http/Controllers/DashboardController.php` | Status pages; OTP page (show, verify, resend; the account comes only from the session); temporary `/dashboard` until D9/D10 |
| `routes/dashboard.php` | Signed-in routes (`auth`; dashboards also `active`) |
| `app/Services/OtpService.php`, `app/Enums/OtpResult.php`, `app/Exceptions/OtpThrottled.php` | Issue and check one-time codes (hash only, expiry, single use, lock after `otp_max_attempts`, a new code replaces older ones) and the resend limits (`otp_resend_seconds`, `otp_max_per_hour`) |
| `app/Http/Requests/Auth/VerifyOtpRequest.php`, `resources/views/auth/verify-otp.blade.php`, `resources/js/{otp-input,countdown}.js` | OTP form (six boxes joined into one code), the Figma 06 page, box auto-advance and paste, live countdowns |
| `app/Services/Auth/PasswordResetService.php`, `app/Http/Controllers/Auth/PasswordResetController.php`, `app/Http/Requests/Auth/{SendResetCodeRequest,ResetPasswordRequest}.php`, `resources/views/auth/reset-password.blade.php` | D7 reset password (Figma 07): reset codes in `login_otps` (purpose reset) through `OtpService`; never reveals whether an email has an account |
| `app/Http/Controllers/Auth/LogoutController.php`, `resources/views/components/logout-button.blade.php` | D8 `POST /logout` and the Log out form (sidebar, top bar, status pages) |
| `app/Http/Middleware/EnsureRole.php` | `role` middleware (`role:admin`, `role:instructor`, `role:member` from `App\Enums\Role`); 403 for any other role |
| `routes/{admin,instructor,member}.php` | Role route groups (`/admin`, `/instructor`, `/user`), each `auth` + `active` + `role` |
| `app/Http/Controllers/DashboardController.php` | `/dashboard`: redirects each account to its role's dashboard (the target after the OTP) |
| `resources/views/{admin,instructor,member}/dashboard.blade.php` | D10 placeholder dashboards in the app layout (title only) |
| `tests/Feature/Database/` | Schema tests per step: columns, enums, uniques, relationships, defaults, end-after-start guard, conflict indexes, delete rules. `SchemaMatchesArchitectureTest` parses section 3 of this file and checks every table's columns, nullability and unique rules, and that no undocumented table exists |
| `tests/Feature/Layouts/` | Layout tests: guest layout, app layout, role sidebar (exact links per role, active page), wizard layout (step states, top bar) |
| `routes/profile.php`, `app/Http/Controllers/Profile/` | E1 `/profile` (`auth` + `active`; no account id in any route): `ProfileController` (show, update), `PasswordController` (PUT `/profile/password`, throttled), `ProfileTelegramController` (POST `/profile/telegram`: a one-time t.me link when Telegram is not linked) |
| `app/Http/Controllers/Profile/ProfileTelegramUnlinkController.php`, `app/Http/Requests/Profile/UnlinkTelegramRequest.php`, `app/Services/Profile/TelegramUnlinkService.php` | Unlink Telegram on the profile page (approved addition, 2026-12-01): current password, one transaction, farewell message |
| `app/Http/Requests/Profile/{UpdateProfileRequest,UpdatePasswordRequest}.php` | Profile rules: first/last name, email unique ignoring the user's own, phone, plus bio (instructor) or emergency contact (member); role, status and username are not accepted. Password: `current_password` and `Password::defaults()` |
| `app/Services/Profile/ProfileService.php`, `PersonName.php` | Saves the account (email, phone) and the role profile (`full_name`, bio / emergency contact) in one transaction; changes the password and the remember token. `PersonName` splits `full_name` at the first space for the form and joins it back |
| `app/Models/User.php` `roleProfile()` | The `Admin`, `Instructor` or `Member` row for the account's role |
| `resources/views/profile/` | Figma 08: `show` with partials `summary-card`, `details-form`, `password-form` |
| `resources/views/components/{avatar,password-rules}.blade.php` | `<x-avatar name size>` initials circle; `<x-password-rules>` password rule with the live checklist (sign-up and profile) |
| `routes/notifications.php`, `app/Http/Controllers/NotificationController.php` | E2 `/notifications` (index) and POST `/notifications/read-all` (`auth` + `active`; no notification id in any route) |
| `app/Services/NotificationService.php` | The user's own notifications (newest 50) and unread count, announcements by audience (instructor: all + instructors; member: all + members; admin: every one), mark all read for this user only. Notification `data` holds `title` and `message` |
| `resources/views/notifications/index.blade.php`, `components/{notification-item,announcement-card}.blade.php` | Figma 09 page; notification row (unread dot and "(unread)" text) and announcement card (event date or posted date) |
| `database/seeders/SampleData/NotificationSeeder.php` | Sample read and unread notifications for a member (farah, kumar), an instructor (aisha) and the admin |
| `tests/Feature/Profile/`, `tests/Feature/Notifications/` | E1 and E2 tests: profile save, unique email, role/status/username unchanged, password change rules and session renewal, Telegram link state; own notifications only, audience filter, mark all read for the signed-in user only |
| `routes/admin.php` (F1–F6) | `/admin` dashboard; `/admin/users` list, approve, reject, edit, update, delete, deactivate, activate; `/admin/instructors`; certifications create/store under `/admin/instructors/{instructor}`, edit/update/delete under `/admin/certifications/{certification}` |
| `app/Http/Controllers/Admin/` | Thin admin controllers: `DashboardController`, `UserController` (index, edit, update, destroy), `RegistrationReviewController` (approve, reject), `AccountStatusController` (deactivate, activate), `InstructorController`, `CertificationController` |
| `app/Http/Requests/Admin/` | `UserIndexRequest` (search, role chip), `UpdateUserRequest` (extends the profile rules with the edited account as subject), `InstructorIndexRequest` (`?instructor=`), `CertificationRequest` (expiry after issue) |
| `app/Policies/{User,Instructor,Certification}Policy.php` | Admin only. `UserPolicy` manages instructor and member accounts only (never the admin) and checks the status for review (pending), deactivate (active) and activate (inactive). Gate `access-admin` (AppServiceProvider) for the dashboard |
| `app/Services/Admin/` | `DashboardService` (stat numbers, today's classes; weeks Monday to Sunday; pending payments = `pending_verification`), `UserDirectory` (instructors and members, search, role filter, pending first), `AccountStatusService` (approve, reject = inactive, deactivate, activate; instructor profile status follows; Telegram message on approve/reject when linked), `UserDeletionService` (refuses accounts with history), `InstructorOverview` (certification summary, weekly workload, selected instructor), `CertificationService` |
| `app/Exceptions/UserHasHistory.php`, `app/Enums/CertificationStatus.php` | Delete refused because history refers to the account; computed certification state (valid, expiring soon within `swimschedule.certification_expiring_days` = 30, expired) |
| `resources/views/admin/{dashboard,users,instructors,certifications}/` | Figma 02, A1 (list, row, actions, edit), A2 (list row, detail panel, certification item) and the certification form pages |
| `resources/views/components/{confirm-action,session-status-badge}.blade.php` | `<x-confirm-action>` the one confirmation dialog for destructive actions (delete, cancel, reject, deactivate): holds the real form, or with no `action` confirms the form it sits in; `trigger` link or button (I4). `<x-session-status-badge>` Scheduled / Full / Cancelled / Completed |
| `resources/js/confirm-dialog.js` | I4 Alpine `confirmDialog`: focus to Cancel on open, Tab trapped inside, Escape / Cancel / click outside close and return focus |
| `database/seeders/SampleData/TodaySessionSeeder.php` | Three sample sessions today (one full) with bookings, for the dashboard |
| `tests/Feature/Admin/` | F1–F14 tests, and `AdminAccessTest`: every `admin.*` route gives 403 to instructors and members and sends guests to login |
| `app/Policies/{AdminOnly,SkillLevel,Pool,Package,ClassSession}Policy.php` | F7–F10: class setup reference data is admin only (`AdminOnlyPolicy`: viewAny, create, update; no delete). `ClassSessionPolicy`: admin only; update and cancel only while `scheduled` |
| `app/Http/Controllers/Admin/{ClassSetup,SkillLevel,Pool,Package,ClassSession,SessionCancellation}Controller.php` | `/admin/class-setup` page and the create/edit forms under it; `/admin/sessions` (index with the create form, store, edit, update) and `POST /admin/sessions/{session}/cancel` |
| `app/Http/Requests/Admin/{SkillLevel,Pool,Package,ClassSession}Request.php`, `app/Rules/UniqueName.php` | Class setup rules (names unique ignoring case; fee ≥ 0 with 2 decimals; classes ≥ 1; lanes 1–50) and the session rules (active instructor, end after start, capacity 1–100) |
| `app/Services/Admin/{ClassSetupService,PackageService,SessionList,SessionCancellationService,ClassSessionService}.php`, `app/Exceptions/PackageClassCountLocked.php` | Class setup lists and saves; packages (number of classes locked once a package has enrolments); sessions from today on; cancel (row and bookings kept, booked members told); create and edit sessions (admin stored as creator, holiday warning text) |
| `app/Services/HolidayLookup.php` | Reads `public_holidays` only (holiday on a date, holidays in a range); never calls the holidays API |
| `app/Notifications/SessionCancelled.php` | Database notification `{title, message, class_session_id}` for a member whose swimmer was booked on a cancelled class; the same text goes to Telegram through the `MessageSender` |
| `resources/views/admin/{class-setup,sessions}/`, `components/setup-item.blade.php`, `resources/js/holiday-warning.js` | Figma A3 cards and the three forms; Figma A4 sessions table, banner area (placeholder conflict banner, holiday warning), shared session form; live holiday warning in the form (Alpine `holidayWarning`) |
| `app/Http/Controllers/Admin/{Booking,BookingAction,RescheduleDecision}Controller.php` | F11, F12: `/admin/bookings?tab=all|reschedule|waitlist`; booking edit, update and `POST .../cancel`; `POST /admin/reschedule-requests/{rescheduleRequest}/approve|reject` |
| `app/Http/Controllers/Admin/{Payment,PaymentRecord,PaymentVerification,PaymentProof}Controller.php` | F13, F14: `/admin/payments` (search, status chips), `/admin/payments/{payment}/edit` and `PUT`, `POST .../mark-paid`, `POST .../reject`, `GET .../proof` (streams the private file after the policy check) |
| `app/Http/Requests/Admin/{BookingIndex,UpdateBooking,PaymentIndex,RecordPayment,RejectPayment}Request.php` | Tab and filter rules; booking edit (pending or confirmed, a class); record payment (amount ≥ 0, method, status unpaid / pay later / paid, date required for paid and not in the future); reject note required |
| `app/Policies/{Booking,RescheduleRequest,Payment}Policy.php` | Admin only. Booking edit only while not cancelled and no attendance; cancel while not cancelled. Reschedule decide only while pending. Payment verify only while `pending_verification`; `viewProof` for the admin or the owning member |
| `app/Services/Admin/{BookingOverview,BookingActionService,BookingMover,RescheduleDecisionService,PaymentOverview}.php`, `app/Exceptions/BookingMoveRefused.php` | One eager-loaded table per tab; booking edit and cancel; moving a booking into a scheduled class with a free seat under `lockForUpdate` (refuses with the reason); approve (class of the same level at the requested date and start time) or reject; payment numbers (received this month = paid with `paid_at` this month; outstanding = not paid; pay later; waiting for check) and search |
| `app/Services/PaymentService.php`, `app/Services/MemberNotifier.php` | Record a payment, mark paid, reject with a note, stream a proof; tell the member in the app and on Telegram when linked (text never logged) |
| `app/Notifications/{MemberMessage,BookingCancelled,RescheduleDecided,PaymentConfirmed,PaymentRejected}.php` | Base database notification `{title, message, ids}` for members and the four messages; `SessionCancelled` now extends it |
| `app/Models/Payment.php` `reference()`, `idFromReference()`; `app/Enums/PaymentStatus.php` `badge()` | "SS-" + id padded to 6 (not stored) and parsing it back for search; pending_verification shows the Pending badge |
| `resources/views/admin/{bookings,payments}/`, `components/date-time.blade.php` | Figma A5 tabs and tables, booking edit page; Figma A6 numbers, chips and table, payment page with the record form and proof panel; `<x-date-time>` slot label |
| `config/filesystems.php` | The private `local` disk has `serve` off: no `/storage/{path}` route for private files |
| `app/Http/Controllers/Admin/{Announcement,Report,PaymentSettings,Holiday}Controller.php`, `app/Http/Controllers/PaymentQrController.php` | F15–F18: `/admin/announcements` (resource without create/show), `/admin/reports`, `/admin/payment-settings` (edit, update), `/admin/holidays`; `GET /payment-qr` (in `routes/dashboard.php`, any signed-in active user) |
| `app/Http/Requests/Admin/{Announcement,Report,PaymentSettings,HolidayIndex}Request.php` | Announcement (title, plain-text message, optional event date, audience); report filters (`month` YYYY-MM, `level`); payment details (account number digits/spaces/dashes 6–30, QR jpg/png ≤ 2 MB by real content); holiday year |
| `app/Policies/{Announcement,PaymentSetting,PublicHoliday}Policy.php` | Admin only; `PaymentSettingPolicy::viewQr` allows any signed-in user |
| `app/Services/Admin/{AnnouncementService,ReportService}.php`, `app/Services/PaymentSettingsService.php`, `app/Services/HolidayLookup.php` (`forYear`, `years`) | Announcements (admin as author; Active until the event date passes, computed); report numbers for a month and level (definitions in the class comment); the one-row payment settings (locked update in place, private QR, old file removed); holidays per year from the table |
| `resources/views/admin/{announcements,reports,payment-settings,holidays}/` | Figma A8 and A7, the payment details form with the member preview, the holidays table |
| `resources/views/components/{bar-chart,meter-row,bank-transfer-details}.blade.php` | `<x-bar-chart>` single-series bars in plain HTML/CSS with a screen-reader table; `<x-meter-row>` labelled horizontal bar; `<x-bank-transfer-details>` what a member sees when paying by transfer (preview now, Pay now page in H10) |
| `app/Enums/AnnouncementAudience.php` `label()`, `options()` | All users / Instructors / Users |
| `routes/instructor.php` (G1–G7) | `/instructor` dashboard; `/instructor/availability` (index, store, `{availability}/edit`, update, destroy); `/instructor/schedule`; `/instructor/roster`, `POST /instructor/roster/{session}/attendance`, `POST /instructor/bookings/{booking}/test-result`; `/instructor/leave` (index, store, `{leaveRequest}/cancel`). No route takes an instructor id |
| `app/Http/Controllers/Instructor/` | `InstructorPageController` (base: the signed-in user's own instructor profile, 403 without one), `DashboardController`, `AvailabilityController`, `ScheduleController`, `RosterController`, `AttendanceController`, `TestResultController`, `LeaveController` |
| `app/Http/Requests/Instructor/` | `AvailabilityPageRequest`, `AvailabilityRequest` (date from today, end after start, quota 1–50), `ScheduleRequest` (view, date), `RosterRequest` (session id), `SaveAttendanceRequest`, `TestResultRequest` (passed or not_passed), `LeaveRequestRequest` (from today, to not before from) |
| `app/Policies/{Availability,LeaveRequest}Policy.php`, `ClassSessionPolicy::viewRoster` / `markAttendance` | Own slots and own pending leave only; roster for the assigned instructor or the admin; attendance and test results also only on a class that is not cancelled and has started |
| `app/Services/Instructor/` | `InstructorDashboardService` (own numbers and upcoming classes), `AvailabilityService` (own slots, month labels, holidays), `ScheduleService` (week, month, list), `RosterService` (own session chips, rows with class number, final test and Pass blocker), `AttendanceService` (attendance and remark on bookings, level on swimmers), `LeaveService` |
| `app/Services/EnrolmentService.php`, `app/Services/CertificateService.php`, `app/Exceptions/TestResultRefused.php` | Class numbers and the final test (computed from the enrolment's bookings not cancelled, by session date and time); Pass (all classes booked and Present, one locked transaction: result, enrolment completed, one certificate per enrolment, member told) and Not passed (result only, enrolment open) |
| `app/Notifications/CertificateIssued.php`, `app/Models/SwimmerCertificate.php` `number()` | "Certificate issued" to the member; the certificate number "SS-C-" + id padded to 6 |
| `resources/views/instructor/`, `components/attendance-toggle.blade.php` | Figma I1, 03, I3, I4, I5 pages and partials; Present / Absent radio pair |
| `app/View/Components/Calendar/Month.php` `day-href`, `Week.php` `cancelled` | Month days can link (`__DATE__` placeholder); week events can be shown as cancelled |
| `database/seeders/SampleData/AttendanceWalkthroughSeeder.php` | Iman Raj's ten-class course with Aisha on the ten previous Wednesdays (10:00, Pool C), no attendance yet, to walk from class 1 to a passed final test |
| `tests/Feature/Instructor/` | G1–G7 tests and `InstructorAccessTest` (every `instructor.*` route: 403 for members and the admin, login for guests, no instructor id) |
| `routes/member.php` (H1–H8) | `/user` dashboard; `/user/swimmers` (index, store, `{swimmer}/edit`, update; no delete); `/user/book/package` (show, store); `/user/book/sessions` (show) with `POST /user/book/sessions/select` and `/remove`; `/user/book/payment` (show, store); `/user/book/confirmation/{payment}`; `/user/schedule` and `/user/schedule/print` (`?tab=`); `/user/bookings/{booking}/reschedule` and `/cancel` (GET page, POST action); `/user/progress` (`?swimmer=`); `/user/enrolments/{enrolment}/book-more` (POST) and `/user/book/more` (POST); `/user/payments`, `/user/payments/{payment}/receipt`, `/user/payments/{payment}/pay` and `POST /user/payments/{payment}/proof`; `/user/certificates` and `/user/certificates/{certificate}`. All `auth` + `active` + `role:member`; no route takes a member id |
| `app/Http/Controllers/Member/` | `MemberPageController` (base: the signed-in user's own member profile, 403 without one), `BookingStepController` (base for steps 2 and 3: step 1's swimmer and package from the session, `SwimmerPolicy::book`), `DashboardController`, `SwimmerController`, `BookPackageController`, `BookSessionsController`, `BookPaymentController`, `BookingConfirmationController`, `ScheduleController` (index, print), `RescheduleController`, `CancelBookingController`, `ProgressController`, `BookMoreController` (start, store; H11), `PaymentController` (index, receipt), `PayByTransferController` (show, store), `CertificateController` (index, show) |
| `app/Http/Requests/Member/` | `SwimmerRequest` (name; date of birth not in the future; level; emergency contact phone), `PackagePageRequest` (`?swimmer=` only pre-selects an own swimmer), `ChoosePackageRequest` (own swimmer, a package), `SessionsPageRequest` (pool, date, time filters), `SelectSessionRequest`, `BookingStepRequest`, `ConfirmBookingRequest` (`payment_choice` = `PaymentChoice`), `ScheduleRequest` (`tab`), `BookingChangeRequest` (`BookingPolicy::change` on the route's booking) and `StoreRescheduleRequest` (`class_session_id`), `ProgressRequest` (`?swimmer=`: own only, 403 / 404), `BookMoreRequest` (`EnrolmentPolicy::bookMore`), `MemberPageRequest` (a member with a profile; pages without input), `UploadProofRequest` (`PaymentPolicy::uploadProof`; `proof` JPG/PNG/PDF by real content, at most 2 MB) |
| `app/Policies/SwimmerPolicy.php`, `BookingPolicy::change`, `PaymentPolicy::view` | Swimmer: viewAny / create for a member with a profile; `view`, update and `book` only for the swimmer's own member. `BookingPolicy::change` (H7): the member's own swimmer's booking, not cancelled, no attendance, session not cancelled. `PaymentPolicy::view` (H5 confirmation): the admin or the owning member; `PaymentPolicy::receipt` (own and paid), `pay` (own, any status) and `uploadProof` (own, `unpaid` or `pay_later`). `EnrolmentPolicy::bookMore` (own swimmer's active enrolment with classes left). `SwimmerCertificatePolicy::view` (own swimmer's certificate) |
| `app/Services/Member/` | `MemberDashboardService` (own numbers and upcoming classes), `SwimmerService` (own swimmers; the account's emergency contact), `BookingWizard` (swimmer, package and chosen session ids in the server-side session under `booking`; ownership re-checked on every read), `AvailableSessions` (scheduled future sessions at the package's level with an active instructor, seats, holidays), `SessionSelection` (select / remove rules), `BookSessionsPage` (step 2 page data), `BookPaymentPage` (step 3 summary), `BookingNotices` (after a booking: member via `MemberNotifier`, admin in-app), `MemberSchedule` (own bookings by tab with class numbers), `RescheduleOptions` (classes a booking may move to), `SwimmerProgress` (one swimmer's cards, level steps, package progress with the certificate link, attendance history), `MemberPayments` (own payments: history and totals). `BookingWizard` also carries the enrolment id when booking more classes (H11) and gives the limit (classes left or the package's classes) |
| `app/Services/PaymentProofService.php` | H10 member proof upload: file stored first on the private `local` disk (`payment-proofs/`, random name), then in a transaction with the payment row locked: status re-checked (`unpaid` or `pay_later`), `proof_path`, `proof_uploaded_at`, method `bank_transfer`, `pending_verification`, old admin note cleared; new file deleted if the save fails, replaced file deleted only after it succeeds; admin told in-app (`PaymentProofUploaded`); nothing logged |
| `app/Services/EnrolmentService.php` `classesLeft()` | H11: the package's classes minus bookings not cancelled and not absent (never below 0); used by the Book more button, the policy, the wizard limit and `BookingService::addClasses` (re-checked under the enrolment row lock) |
| `app/Services/BookingService.php` | H5 confirm in ONE transaction: swimmer re-loaded through the member and locked, 1 to the package's classes, no active enrolment for the same package, session rows locked and re-checked (available, seat, not booked by the swimmer); then the enrolment (`active`), one `confirmed` booking per class and exactly one payment (package fee; `unpaid` or `pay_later`). Any refusal (`BookingRefused`) rolls back everything |
| `app/Services/WaitlistService.php`, `app/Http/Controllers/Member/WaitlistController.php`, `app/Http/Requests/Member/JoinWaitlistRequest.php`, `app/Policies/WaitlistEntryPolicy.php`, `app/Exceptions/WaitlistRefused.php`, `app/Notifications/WaitlistPromoted.php`, `resources/views/member/schedule/partials/waitlist.blade.php` | K2 waitlist: `POST /user/waitlist` (join a full class from booking step 2 for the wizard's own swimmer) and `DELETE /user/waitlist/{waitlistEntry}` (leave; own swimmers only). No new column: the enrolment used on promotion is the swimmer's oldest active enrolment at the class's level with classes left. Leaving and promotion delete the entry (`offered` / `removed` are not used); the position shown is the rank among waiting entries of that class. Cancelling a whole session deletes its entries |
| `app/Services/ConflictChecker.php`, `app/Exceptions/SessionConflict.php` | K1 overlap rules: `sessionClash()` (same instructor or pool, same date, overlapping; back-to-back allowed) and `swimmerClash()` |
| `app/Services/RescheduleService.php` | H7 member reschedule request (pending, one per booking, target from `RescheduleOptions`) and cancel (status `cancelled`, row kept, pending request rejected), both with the booking row locked. `ensureCanChange()` is the only place for the timing rule (now: the class has not started; K3 adds the one-day rule here). Refusals: `BookingChangeRefused` |
| `app/Enums/PaymentChoice.php` | Pay now (`unpaid`) or Pay later (`pay_later`) in booking step 3 |
| `app/Notifications/{BookingConfirmed,RescheduleRequested,BookingCancelledByMember,ClassesAdded}.php`, `{PaymentCreated,PaymentProofUploaded}.php` | Member messages (in-app and Telegram via `MemberNotifier`, never logged); `PaymentCreated` and `PaymentProofUploaded` are the admin's in-app notices of a new package payment and of a proof to check (database only, no file names) |
| `app/Exceptions/{SessionSelectionRefused,BookingRefused,BookingChangeRefused,PaymentProofRefused}.php` | A class cannot be chosen in step 2 / a booking cannot be confirmed / a booking cannot be rescheduled or cancelled; the message says why |
| `resources/css/print.css`, `resources/js/print-page.js` | Print-only stylesheet (imported by app.css; hides the sidebar and `data-no-print`, A4, white) and the Alpine `printPage` module (`window.print()`, optional auto print). No PDF library |
| `resources/views/member/` | Figma S1, S2, 04, S3, S4, S5, S6 pages and partials (`dashboard`, `swimmers/`, `book/package`, `book/sessions`, `book/payment`, `book/confirmation`, `schedule/` with `print`, `bookings/reschedule`, `bookings/cancel`, `progress/`, `payments/` (index, receipt, pay), `certificates/` (index, printable show)); the print-only stylesheet has a named A4 landscape page for `[data-print-landscape]` (the certificate) |
| `tests/Feature/Member/` | H1–H12 tests and `MemberAccessTest` (every `member.*` route: 403 for instructors and the admin, login for guests, no member or user id) |

## 9. Walkthrough (I9)

Run on 2026-11-30 in headless Chrome, driven by a small Node script over the Chrome DevTools protocol (nothing installed), against a throwaway SQLite copy seeded with `migrate:fresh --seed` (sample data; never the MySQL database or `.env`; passwords for the copy set by environment variables). Messages went to the dev inbox; logins used the real flow (password, then the code from `/dev/messages`). One clean run, all 17 steps passed; no 5xx responses in the server log and no errors logged. No bugs found, so no fixes were needed.

| # | Step | Result |
|---|---|---|
| 1 | Admin logs in with password and OTP | Pass: `/admin` |
| 2 | Admin creates a class session (Beginner, Aisha, Pool A, in three days, 19:00–20:00, 6 seats) | Pass: "The session was created." and listed |
| 3 | Instructor (aisha) logs in | Pass: `/instructor` |
| 4 | Instructor sets availability (in four days, 08:00–09:00, quota 4) | Pass: "The time slot was saved." |
| 5 | A new member signs up | Pass: Link Telegram page, "Your account was created…" |
| 6 | The new member links Telegram (Simulate link, local only) | Pass: "Telegram linked (simulated)…" |
| 7 | Before approval, login leads only to "Waiting for approval" | Pass: `/account/pending` |
| 8 | Admin approves the registration | Pass: "walk.tester is approved and can now log in." |
| 9 | The member logs in with the OTP from `/dev/messages` | Pass: member dashboard `/user` |
| 10 | The member adds a swimmer | Pass: "Walk Junior was added." |
| 11 | The member books a class (Learn to Swim (Beginner), one class) and chooses Pay later | Pass: "Booking confirmed" |
| 12 | The member pays by bank transfer: Pay now, uploads a PNG proof | Pass: "Thanks, your proof was received…" (Pending) |
| 13 | Admin opens the payment waiting for check and marks it paid | Pass: "Payment SS-000010 is marked as paid…" |
| 14 | The member sees Paid and opens the receipt | Pass: "Payment receipt" |
| 15 | Instructor marks Iman Raj Present on all ten classes of the course (from the schedule list's Roster links) | Pass: 10 classes saved |
| 16 | Instructor ticks Pass on the final test | Pass: "Iman Raj passed. Certificate SS-C-000002 was issued…" |
| 17 | The parent (kumar) opens the certificate | Pass: certificate page with Iman Raj, Learn to Swim (Beginner), Beginner |

### K4: the walkthrough extended with the business rules (2026-11-30)

Same setup (headless Chrome, throwaway SQLite copy with the sample data, fresh database). The 17 I9 steps plus six new ones, in one run: **23 of 23 passed**, no 5xx responses in the server log. No bugs found.

| # | Step | Result |
|---|---|---|
| K-1 | Admin tries a session overlapping the one created in step 2 (same instructor, 19:30–20:30) | Pass: refused, "Conflict: Aisha Rahman already teaches Beginner on Thu 3 Dec, 19:00–20:00 in Pool A…" |
| K-2 | Admin creates a one-seat Beginner class (Daniel, Pool B, in six days, 20:00) | Pass: "The session was created." |
| K-3 | Farah books its only seat for Adam (Book more classes) | Pass: "1 class added to Learn to Swim (Beginner)." |
| K-4 | The new member opens Book more classes for Walk Junior and joins the full class's waitlist | Pass: "Walk Junior is on the waitlist (number 1)…"; My schedule shows the Waitlist card with #1 |
| K-5 | Farah cancels Adam's class (more than 24 hours ahead) | Pass: Walk Junior is booked on it automatically and has the notification "Waitlist: you have a place" |
| K-6 | Farah tries to cancel a class that starts in under 24 hours (My schedule shows "Too late to change"; the cancel page offers no action; a direct POST is sent anyway) | Pass: refused, "Too late to change: … This class starts Tue 1 Dec, 4:00 PM, so the cut-off was Mon 30 Nov, 4:00 PM…" |

### J9 end-to-end check (2026-12-02)

Run by the owner on the local app with the real Telegram bot and the live Malaysia Holiday API. No bugs were reported, so no fixes were needed.

Tunnel setup (local only; nothing in the code depends on it):

1. In `.env`: `TELEGRAM_BOT_TOKEN`, `TELEGRAM_BOT_USERNAME`, `TELEGRAM_WEBHOOK_SECRET` (letters, digits, `_`, `-`) and `TELEGRAM_SENDER=telegram` (`auto` uses the dev inbox when `APP_ENV=local`); then `php artisan config:clear`.
2. Start the app, then a cloudflared quick tunnel to it: `cloudflared tunnel --url <local app URL>`. It prints a random `https://….trycloudflare.com` address (no Cloudflare account needed).
3. `php artisan telegram:set-webhook https://….trycloudflare.com` registers `<address>/webhooks/telegram` with the secret token.
4. `php artisan telegram:webhook-info` confirms it: bot username, token valid, the webhook URL, pending_update_count and the last error (never the token).
5. A quick tunnel gets a new address every time it starts, so steps 3 and 4 are repeated after each restart.

| # | Step | Result |
|---|---|---|
| J9-1 | `php artisan holidays:sync` | Pass: "Source: Malaysia Holiday API (SGR). 2026 and 2027: 0 added, 0 updated, 36 unchanged, 0 removed." |
| J9-2 | `/admin/holidays` | Pass: 18 Selangor holidays for 2026 in date order, including 8 Nov, 11 Dec and 25 Dec; the 2026/2027 tabs, the "Date subject to change" notes and the footer note shown |
| J9-3 | Sign up, Link Telegram, approval message, login code over Telegram | Pass |
| J9-4 | Booking with Pay now (bank transfer) | Pass: the message for SS-000010 arrived in Telegram |
| J9-5 | Admin Mark as paid for SS-000010 | Pass: the payment page shows Paid and the "recorded as paid" message arrived in Telegram |
| J9-6 | 25 Dec holiday marker on the instructor availability calendar | Pass: the marker is shown |
| J9-7 | Reject a payment with a note | Not tested by hand; covered by the automated tests (`PaymentMessagesTest`: one message with the note, also after a double click) |

## 10. Change log
| Date | Change |
|---|---|
| 2026-12-05 | Trusted proxies narrowed: the hard-coded `trustProxies(at: '*')` is gone from `bootstrap/app.php`; new `config/trustedproxy.php` (`proxies` from `TRUSTED_PROXIES`, empty = none), read by Laravel's `TrustProxies` middleware. Without a listed proxy, `X-Forwarded-*` headers are ignored, so a visitor cannot fake an IP to get around the IP-based rate limits. `.env.example` gains `TRUSTED_PROXIES=`. `TrustedProxyTest` covers none trusted, a trusted proxy and an unlisted proxy. No schema change. 631 tests. |
| 2026-12-05 | Vercel dropped (owner decision). Removed `vercel.json`, `api/index.php`, `.vercelignore` and the `.vercel` link folder; `public/build` is ignored again and the built files are no longer committed (run `npm run build` on the server). The Telegram webhook (an old cloudflared tunnel URL) was deleted with `deleteWebhook`. Database cache and sessions stay: they were already the defaults in `config/cache.php`, `config/session.php` and `.env.example`. `bootstrap/app.php` still trusts all proxies (`at: '*'`), pending review for the chosen host. `.gitignore` gains `.env.local.bak`. No schema change. 629 tests. |
| 2026-12-05 | Vercel deployment config (owner request; no schema change, no Composer or npm package). `vercel.json` (runtime `vercel-php@0.8.0`, PHP 8.4; static routes for `public/build`, `favicon.ico`, `robots.txt`, everything else to `api/index.php`; production env with `CACHE_STORE=database` and `SESSION_DRIVER=database` so rate limits, locks and sessions persist between requests), `api/index.php` (requires `public/index.php`), `.vercelignore`. `public/build` is now committed (removed from `.gitignore`); run `npm run build` and commit after front-end changes. `bootstrap/app.php` trusts proxies (`at: '*'`) so URLs are https behind Vercel. Not yet working on Vercel (owner will handle): payment proof and QR uploads on the local disk, and the scheduler (`reminders:send`, `holidays:sync`). 629 tests. |
| 2026-12-02 | Milestone 8 done (tag `v1.0-integrations-complete`). J9 end-to-end check by the owner with the real bot (cloudflared quick tunnel, `telegram:set-webhook`, `telegram:webhook-info`) and the live holidays API: every checked step passes; reject-with-note not tested by hand (covered by tests). Recorded in section 9 (J9). The `ux-polish` branch was merged into master (fast-forward). No code or schema change. 627 tests. |
| 2026-12-02 | UX polish pass (owner-approved audit list, branch `ux-polish`, six commits; visual and usability only, no route, field, rule or schema change, no package). Shared components: tables pin an "Actions"/"Action" last column and scroll sideways on phones (scroll shadow in `app.css`), denser cells; `x-button` gains `size="sm"`, `danger-secondary` and `busy-label` (new `resources/js/submit-feedback.js`); badges show a dot, ring or cross (CSS) per tone; new `x-icon` (hand-drawn SVG paths) and `x-copy-button` (`resources/js/copy-text.js`); `x-stat-card` gains `icon`, `href`, `tone`; `x-empty-state` gains an icon. New `BadgeStatus::WaitingForCheck` ("Waiting for check", used by `PaymentStatus::PendingVerification`). `lang/en/validation.php` gives friendlier default messages (Form Request messages unchanged). Pagination view `resources/views/pagination/links.blade.php` (set in `AppServiceProvider`). Sidebar: icons, admin groups (`config/navigation.php` keys `icon`, `group`, `account`), Profile and Log out in an Account nav; labels "My swimmers", "Book a class", "Notifications". 12-hour times in admin and `x-date-time`. Availability calendar fits 390 px (dots plus a key on phones). Booking step 2: chosen-count bar, tinted chosen rows, compact step indicator on phones. Pay by bank transfer: steps, amount block, Copy buttons. Tests updated only where markup or wording changed (listed in each commit); one new sidebar test. 627 tests. |
| 2026-12-01 | Small addition: `php artisan telegram:webhook-info` (getMe + getWebhookInfo via `TelegramService::botInfo()` and `webhookInfo()`); prints the bot username, token valid yes/no, webhook URL, pending_update_count, last_error_date and last_error_message, never the token. No schema change. 626 tests. |
| 2026-12-01 | Addition outside the plan, approved by the owner: Unlink Telegram on the Profile page (all roles). `POST /profile/telegram/unlink` (`auth`, `active`, 6 a minute, signed-in user only), current password required (`unlink_password`, never flashed), `TelegramUnlinkService` clears `telegram_chat_id` and `telegram_linked_at` and deletes unused link tokens in one transaction, then sends one farewell message to the old chat (a failed send never blocks it). The user stays logged in; the next login needs Link Telegram again. Shared confirmation dialog. No schema change. 622 tests. |
| 2026-12-01 | Phase J, J6–J8 (no schema change, no new package). Fix: a failed reset-code send gives the same neutral answer as every other case. J6: `HolidayService` for the Malaysia Holiday API (live shape `{data, meta}`, differs from its docs page; whole year filtered to SGR or all 16 codes; never throws; no Nager fallback, since Nager.Date has no Malaysian data). J7: `HolidaySyncService` and `holidays:sync` (all years fetched first; upsert on the date, one row per date; dates no longer listed removed; a failed sync keeps the rows), scheduled yearly and monthly, admin Sync button `admin.holidays.sync` (matrix rule added). J8: proof-upload notice to the admin on Telegram via `MemberNotifier`; mark paid and reject lock the row and act once; the certificate message only on creation; no bank details or file names. 611 tests. |
| 2026-12-01 | Login: local-only development switch `ADMIN_SKIP_OTP` (`swimschedule.admin_skip_otp`, default false; forced false in `phpunit.xml`). `App\Services\Auth\AdminOtpSkip::allows()` is true only when the switch is on AND `APP_ENV=local` AND the account is the admin; then `LoginController` logs the admin in right after a correct password (session id renewed, no code created or sent, no Telegram link needed). Every other environment and role still needs the OTP; ignored in production even if true. Throttling, the neutral error and the `active` middleware unchanged. Rule wording updated in AGENTS.md and web-design-document.md. No schema change. `AdminSkipOtpTest` (6). |
| 2026-12-01 | Phase J, J1–J5 (no schema changes, no new package). J1: `TelegramService` (Http facade) implements `MessageSender`; `send()` now returns bool and never throws; sender chosen by `TELEGRAM_SENDER` (auto / telegram / dev), no token = dev inbox; `TELEGRAM_BOT_TOKEN`, `TELEGRAM_WEBHOOK_SECRET`, `TELEGRAM_SENDER` added to `.env.example` (empty) and forced empty in `phpunit.xml`; `Http::preventStrayRequests()` in every test. J2: `POST /webhooks/telegram` (secret header first, CSRF-exempt, rate limited, idempotent by `update_id`) links `/start <token>` via `TelegramLinkService::linkByToken()`; matrix rule `webhook`. J3: real deep link with linked status on refresh, Simulate only locally with the dev inbox, `telegram:set-webhook`. J4: OTP and reset codes over Telegram; a failed send withdraws the code (limits not used up) and asks to resend (`OtpNotSent`). J5: `ClassReminderService` and `reminders:send`, hourly 09:00–21:00, once per class and user (recorded as a `ClassReminder` notification), linked active users only, never bank details. 578 tests. |
| 2026-11-30 | Milestone 7b done: the business rules (Phase K, K1–K4; no schema changes; tag `v0.8-rules-complete`). K1: `ConflictChecker` refuses a session overlapping another (not cancelled) for the same instructor or pool on the same date (back-to-back allowed; an edit ignores itself), in a transaction with the instructor and pool rows locked, and names the other session in the banner (the F10 placeholder is gone); the same service refuses a class overlapping one the swimmer already has (booking step 2, confirm, book more, reschedule options, `BookingMover`). K2: waitlist on the existing table: join a full class from booking step 2 (own swimmer, one entry per class), leave from My schedule, positions shown to the member and on the admin tab; a freed seat (member cancel, admin cancel, a booking moved away) goes to the first waiting swimmer with an active enrolment at the class's level and classes left, inside the same transaction with the session row locked, under that enrolment (oldest first; a cancelled booking row of that swimmer and class is reused); the member is told after commit; others are skipped and kept; promotion deletes the entry; cancelling a session deletes its entries. New routes `member.waitlist.store`, `member.waitlist.destroy`. K3: `change_notice_hours` (24): a member's reschedule or cancel must be at least that far ahead, refused with the cut-off; "Too late to change" on My schedule; the admin exempt. K4: tests for every rule and the extended walkthrough (23 of 23). `php artisan test`: 540 tests pass; Pint clean; `npm run build` succeeds. |
| 2026-11-30 | Milestone 7 done: the web interface is complete (Phase I, I1–I9; no schema changes; tag `v0.7-interface-complete`). After the I1–I6 review: new `field` token `#868D92` (3:1) for input, select and textarea borders only; `accent` back to the bright `#1FB5A8` for bars and graphics and new `accent-ink` `#14746C` for teal text (web-design-document.md §8, style guide and `TokenContrastTest` updated). I7: `tests/Feature/Authorization/` tries every route as guest, admin, instructor, member, pending and inactive and every member or instructor route with another person's record; every route needs a rule in `RouteRules`; no holes found. I8: `OneAdminTest`; nothing needed fixing. I9: full walkthrough in headless Chrome on a throwaway SQLite copy, 17 of 17 steps (section 9); no bugs found. `php artisan test`: 520 tests pass; Pint clean; `npm run build` succeeds. |
| 2026-11-30 | I1–I6 (Phase I, no schema changes). I1: `<x-flash>` in the guest, app and wizard layouts is the only place session messages show (success, refused, validation summary; escaped); sign-up and booking step 1 now confirm the save. I2: friendly 403, 404, 419 and 500 pages in the app layout when signed in and the guest layout otherwise, no exception details; `Route::fallback(FallbackController)` keeps the session for unknown addresses and 405 for other verbs. I3: `<x-empty-state>`, every list says when it is empty and offers the next step; a test opens every GET page of each role on an empty database. I4: `<x-confirm-action>` with the `confirmDialog` Alpine module is the one dialog for delete, cancel, reject and deactivate (focus trapped and returned, Escape closes); Deactivate, Reject proof and the member's cancel now ask first. I5: below `lg` the sidebar is a top bar with a Menu button; the table scroll box is `relative`; no page scrolls sideways at 390 px. I6: tokens accent, muted, success, warning and danger darkened so all text reaches 4.5:1 (web-design-document.md §8 updated); 2 px primary focus outline on fields and booking cards; skip link; the role in the page title. Checked in headless Chrome on a throwaway SQLite copy (not MySQL). `php artisan test`: 502 tests pass; Pint clean; `npm run build` succeeds. |
| 2026-11-30 | Milestone 6 done: the member interface (Phase H, H1–H12). H9–H12 (no schema changes): Payments page (own totals: paid, outstanding = not paid of enrolments not cancelled, pay later; history with Receipt, Pay now, Upload again with the admin's note; printable receipt for a paid payment); pay by bank transfer (`PaymentProofService`: bank details and QR via the F17 component, proof JPG/PNG/PDF by real content up to 2 MB on the private disk with a random name, `pending_verification`, admin told; paid and pending payments refused; a rejected proof is replaced and the old file deleted only after the save); book remaining classes (`EnrolmentService::classesLeft`, `EnrolmentPolicy::bookMore`, `BookingService::addClasses` with the swimmer, enrolment and session rows locked; bookings only, no payment); certificates (own swimmers only, the stored copies, one A4 landscape page with the print-only stylesheet, sidebar item and a Progress link). `php artisan test`: 474 tests pass; Pint clean; `npm run build` succeeds. |
| 2026-11-30 | Schema change: `reschedule_requests.requested_session_id` (nullable FK -> `class_sessions`, null on delete; migration `2026_11_30_000001_add_requested_session_id_to_reschedule_requests_table`). The member's request stores the exact class; approval uses it and falls back to the level, date and time match for older rows, so two classes in the same slot (different pools) can no longer be confused. |
| 2026-11-30 | H5–H8 (member interface, part 2; no schema changes). H5: booking step 3 (summary, Pay now / Pay later) and `BookingService::confirm`, which saves the enrolment, its bookings and exactly one payment in one transaction with the rows locked and everything re-checked (refusal = nothing saved); confirmation page with the `SS-` reference (Pay now button disabled until H10); member and admin notified. H6: My schedule (Upcoming / Past / Cancelled, class numbers and the final test, one-day banner in words only, Print with a print-only stylesheet and Download = the print view to Save as PDF; no PDF library). H7: reschedule request (pending; the admin decides in F12) and cancel with a confirmation step (row kept as cancelled; a pending request of it rejected); `RescheduleService::ensureCanChange()` is where Phase I adds the one-day rule. H8: progress and attendance per own swimmer (chips, level, attendance rate, classes attended, level steps, package progress with the final test result, attendance history). New policies: `SwimmerPolicy::view`, `BookingPolicy::change`, `PaymentPolicy::view`. `php artisan test`: 455 tests pass; Pint clean. |
| 2026-11-26 | H1–H4 (member interface, part 1; no schema changes): member dashboard (Upcoming classes, Classes left = per active enrolment the package's classes minus its classes not marked Absent, Attendance = Present out of marked, Outstanding = payments not paid), My swimmers (add and edit own swimmers, no delete; `swimmers` has no emergency contact column, so the form edits `members.emergency_contact`), booking wizard steps 1 and 2 (swimmer, package and chosen classes kept in the session by `BookingWizard`, never trusted from the URL; listed classes are scheduled, in the future, at the package's level, with an active instructor; the server refuses more than the package's classes, full or already booked classes and overlapping choices; Join waitlist shown but inactive). New `SwimmerPolicy`. `php artisan test`: 431 tests pass; Pint clean. |
| 2026-11-26 | Milestone 5 done: the instructor interface (Phase G, G1–G7; no schema changes). Every page works on the signed-in instructor's own profile; another instructor's slot, roster or leave is 403. Dashboard numbers; set availability with a month calendar and the stored public holidays (no class type or location: no columns); schedule week / month / list (holidays marked, cancelled shown); roster with "Class N of M" and the computed final test; one Save attendance (from the day of the class); Pass only with all classes booked and Present, in one locked transaction that completes the enrolment and creates exactly one certificate, member told; Not passed stores `not_passed` (the existing value) and leaves the enrolment open; leave requests (pending, owner cancels pending; no leave type: no column; no admin approval yet). New sample data: Iman Raj's ten-class walkthrough course. `php artisan test`: 400 tests pass; Pint clean; `npm run build` succeeds. |
| 2026-11-26 | Milestone 4 done: the admin interface (Phase F, F1–F18). F15–F18 (no schema changes): announcements page (publish, edit, delete with confirmation; the admin is the author; each audience sees only its announcements on `/notifications`; no Telegram broadcast); reports page (month and skill level chips; total bookings, attendance rate, class utilization, revenue; bookings per week in plain HTML/CSS; instructor workload; attendance summary; exports disabled); payment details page (one row updated in place, QR image jpg/png ≤ 2 MB on the private disk under a random name, old file deleted on replace, shown only through `GET /payment-qr` to signed-in users; member preview); public holidays page (stored holidays by year, "date subject to change" marked, Sync disabled until J7, no API call). Admin sidebar gained "Payment details" and "Public holidays"; no Notifications link (not in the Figma admin sidebar). Documents: `payment_settings.qr_image_path` is now on the private disk (was "public disk"; also updated in web-design-document.md). `php artisan test`: 357 tests pass; Pint clean; `npm run build` succeeds. |
| 2026-11-26 | F11–F14 (no schema changes). Bookings page with three tabs, each loading only its own table; booking edit (status and class, not once attendance is marked) and cancel (row kept, any time); reschedule approve moves the booking only into a scheduled class of the same level with a free seat, checked under a row lock, otherwise refused with the reason; reject. Payments page: received this month (paid, `paid_at` this month), outstanding (all not paid), pay later, waiting for check; chips including Pending; search by reference, swimmer or member. Record or edit a payment (no separate create: each enrolment already has its payment); proofs open only through `GET /admin/payments/{payment}/proof` (admin or owner); mark paid sets `paid` and `paid_at`; reject sets `unpaid` and keeps the note. Members are told in the app and on Telegram (when linked) on booking cancel, reschedule decisions, payment paid and proof rejected (`MemberNotifier`). Security: private disk `serve` turned off. |
| 2026-11-26 | F7–F10 (no schema changes). Class setup page and add/edit forms for skill levels, pools and packages (no delete; names unique ignoring case; a package's number of classes is locked once it has enrolments, because enrolments read it from the package). Class sessions list (from today on) with Edit and Cancel; cancelling keeps the row and its bookings and tells each booked member once in the app (`SessionCancelled` notification) and on Telegram when linked. Create and edit session form: only active instructors, end after start, capacity above zero, the admin stored as creator; a date on a stored public holiday shows a warning (live in the form and after saving) and still saves. The conflict banner shows a placeholder until the Phase I conflict check. New services `HolidayLookup` (reads the table only) and the first notification class. |
| 2026-11-26 | F1–F6 (no schema changes). Admin dashboard from the database (`DashboardService`; "pending payments" counts `pending_verification` only); user management list with search, role chips and the pending banner (admin never listed); approve (account and instructor profile active) and reject (stored as `inactive`, no new status); edit with the profile form rules (role, status and username never accepted), deactivate, activate (added so deactivation can be undone) and delete behind a confirmation dialog, refused when history refers to the account; instructors page with certification state and weekly workload and a detail panel; add, edit and delete certifications (expiry after issue). New setting `swimschedule.certification_expiring_days` (30). New sample data: three sessions today. `session_date` comparisons use `whereDate` (SQLite stores the date cast with a time). |
| 2026-11-26 | Phase E done (E1, E2; no schema changes). E1: `/profile` for all roles (Figma 08), editing only the signed-in user; names stay in the role profile's `full_name` (shown as first and last name, split at the first space); the password change needs the current password, uses `Password::defaults()`, renews the remember token and the session id and keeps the user logged in; Link Telegram from the profile when not linked. Figma's Address field and Change photo button are not built (no columns). The Profile sidebar item and the wizard top-bar avatar now link to the profile. E2: `/notifications` for all roles (Figma 09) with the user's own notifications and announcements filtered by audience; "Mark all as read" is a POST that touches only the signed-in user's rows. Convention: notification `data` is `{title, message}`. No bell (the app layout has no top bar); the admin sidebar has no item for this page. Sample data: `NotificationSeeder` (notifications for each role) and a fourth members announcement. |
| 2026-11-26 | Milestone 3 done (D7–D10; no schema changes). D7: password reset by a Telegram code (`login_otps` purpose reset; the same answer whether or not the email has an account; every failure shows one message; all reset codes used up on success). D8: `POST /logout` in every sidebar, the top bar and the status pages. D9: `role` middleware and one route file per role (`auth` + `active` + `role`); `/dashboard` redirects by role. D10: placeholder dashboards; the app layout's `role` defaults to the signed-in user; the member sidebar label is now "User"; sidebar and top-bar items whose page has no route yet are shown as "(soon)" without a link (`NavigationMenu` checks the routes). New rate limit `password-reset` (5 a minute per IP). |
| 2026-11-26 | D4–D6 (no schema changes; uses `login_otps`). Login is now password, then a code sent through the `MessageSender`, then `Auth::login`. Decision: pending and inactive accounts also log in with a code, then the `active` middleware shows their status page instead of any dashboard. New settings in `config/swimschedule.php`: `otp_max_attempts` (5), `otp_resend_seconds` (30), `otp_max_per_hour` (5). Named rate limit `otp` (10 a minute) on verify and resend. `bootstrap/app.php` redirects guests to login and signed-in users away from guest pages. |
| 2026-11-26 | D1–D3 (no schema changes). Login password step (nobody is logged in before the OTP, D5); sign-up creates a pending instructor (profile inactive until approved) or member with a username generated from the email (decided: no username field); Link Telegram page; `MessageSender` with a local-only dev inbox in the cache. New settings: `services.telegram.bot_username` (`TELEGRAM_BOT_USERNAME`, Phase J) and `swimschedule.dev_inbox_minutes` (10). `Password::defaults()`: 8+ characters, mixed case, a number and a symbol. `<x-badge>` gained an optional `label`; the guest layout gained `brand-heading`, `brand-text` and `wide`. |
| 2026-11-26 | Milestone 2 done (C8–C10). C8: `AdminSeeder` (new setting `swimschedule.admin.username`, default `admin`). C9: `users.admin_slot` generated column with a unique index (works on MySQL and SQLite) plus the `SingleAdminGuard` observer; factories reuse the one admin. C10: `SampleDataSeeder` fills all 24 tables; sample passwords live only in `.env` (`SAMPLE_PASSWORD`, new setting `swimschedule.sample_password`), never in these files. `php artisan migrate:fresh --seed` runs cleanly on local MySQL. |
| 2026-11-26 | C6 and C7: the remaining 13 tables (swimmers, enrolments, bookings, waitlist_entries, payments, reschedule_requests, swimmer_certificates, announcements, login_otps with `purpose`, telegram_link_tokens, payment_settings, public_holidays, notifications), matching section 3 column by column on SQLite and MySQL. Delete rules: every foreign key restricts deletes except `login_otps` and `telegram_link_tokens` (cascade with the user, as documented). `payment_settings` "one row" is not a database constraint; F17 enforces it. Notifications `data` is a json column as documented (Laravel's stub uses text). |
| 2026-11-26 | `login_otps` gains `purpose` enum (`login`, `reset`; default `login`): the same table holds login codes and password reset codes, with the same rules for both (hashed, single use, valid 60 seconds). Documents only. |
| 2026-11-26 | C1–C5 migrations (5 files) run on MySQL and SQLite. `users`: added username, phone, telegram_chat_id, telegram_linked_at, role, status; dropped the scaffold `name` (not in this schema). Created admins, instructors, members, skill_levels, pools, packages, certifications, availabilities, leave_requests, class_sessions exactly as in section 3. Decisions (section 3 is silent): profile tables cascade on user delete, and certifications/availabilities/leave_requests cascade on instructor delete; packages and class_sessions foreign keys restrict deletes (keeps history); no column defaults except `packages.total_classes` = 10; the database enforces class session end after start. |
| 2026-11-26 | Holidays source changed from Nager.Date to the Malaysia Holiday API, Selangor (SGR). `public_holidays` loses `local_name` and `regions` and gains `is_subject_to_change`. Documents only. |
| 2026-11-26 | Milestone 1 done (A1 to B14): style guide shows every component (new "Navigation and page parts" and "Calendars" sections; full layouts on the preview pages); 64 tests pass; Pint clean. B13: booking wizard layout with top bar and step indicator; active-link matching moved to `App\Navigation\NavigationMenu`. B14: month calendar and week grid that mark public holidays (`App\Calendar\HolidayList`). Plan: F17, F18 and H12 now also add their sidebar links (Payment details, Public holidays, Certificates); admin Payments no longer highlights on `/admin/payment-settings`. No schema changes. |
| 2026-11-26 | B10–B12: guest (split screen) and app (sidebar) layouts on a shared `document` shell; `x-logo`, `x-sidebar`, `x-sidebar.item`, `x-page-header`; role sidebar links come from `config/navigation.php` (paths, because the role pages do not exist yet). Local-only layout previews under `/styleguide/layouts/`. No schema changes. |
| 2026-11-26 | Scope change (documents only; no code or schema changes yet): a package is a course of 10 classes at one difficulty level, paid once; the last class is the final test; the instructor ticks Pass and the swimmer gets a certificate (name, date, difficulty from the package), shown on a printable page. Schema (to be created in Phase C): `packages` gains `total_classes` and `skill_level_id` (replacing `classes_per_month`); new tables `enrolments` and `swimmer_certificates`; `bookings` replaces `package_id` with `enrolment_id` and gains `test_result`; `payments` now belongs to an enrolment (`enrolment_id` replaces `booking_id`). Plan changes: C3, C6, C10, F8, G5, G6, H3, H4, H5, H8, J8, new steps H11 and H12. |
| 2026-11-23 | Scope change (documents only; no code or schema changes yet), replacing the CHIP part of the 2026-11-19 scope row: no payment gateway; payment is a manual bank transfer. Schema changes (to be created in Phase C): `payments` drops the CHIP columns (they were never created) and gains `proof_path`, `proof_uploaded_at`, `admin_note` and the `pending_verification` status; new tables `payment_settings` (one row) and `public_holidays`. The Malaysia public holidays API (Nager.Date) feeds the calendars. Telegram stays. Only one inbound endpoint remains (`POST /webhooks/telegram`). Plan changes: F10, F13, F14, F17 and F18 (admin), G2, G4, H4, H5, H9, H10 (member) and a new Phase J. |
| 2026-11-19 | Scope change (documents only; no code or schema changes yet): OTP, verification and reminders go through a Telegram bot instead of email; online payment uses CHIP Collect. Schema additions (to be created in Phase C): `users.telegram_chat_id`, `users.telegram_linked_at`, table `telegram_link_tokens`, `payments.chip_purchase_id`, `payments.checkout_url`. Added section 7 (external services and inbound endpoints) and Phase J in the plan. |
| 2026-11-19 | B7–B9: card, stat card, banner, data table (empty state, row actions), chip, search input and filter bar components, all on `/styleguide`. No schema changes. |
| 2026-11-19 | B4–B6: button, form field (class components with a shared `FormField` base) and status badge components (`BadgeStatus` / `BadgeTone` enums), all on `/styleguide`. No schema changes. |
| 2026-11-19 | B1–B3: design tokens in the `@theme` block of `resources/css/app.css` (colours `primary accent ink muted page card border success warning danger`, tints `*-soft` derived with `color-mix` because the Figma file defines no tint values, radius `control` 8px / `card` 12px, Tailwind default spacing because section 8 lists none); Inter font; local-only `/styleguide`. Decisions: no auth starter kit (auth screens hand-built in Phase D); temporary admin credentials kept for now. |
| 2026-11-19 | Phase A done (A1–A5). Laravel 13.43.0 on PHP 8.3; PHPUnit; plain Blade + Alpine.js 3.17.5 (no Livewire); Tailwind 4.3.5 via Vite (tokens will live in the `@theme` block of `resources/css/app.css`, no `tailwind.config.js`). `.env`: SwimSchedule, Asia/Kuala_Lumpur, Laragon MySQL `swimschedule`, Mailpit SMTP 127.0.0.1:1025. `config/swimschedule.php` holds the OTP expiry (60 s) and admin seed values; `config/app.php` reads `APP_TIMEZONE`. Only Laravel's default tables exist (users, cache, jobs); no schema changes yet. Table, model and route names in this file confirmed final. |
| (one-admin update) | Added the single admin rule: one seeded admin, no way to create another. |
| (start) | Starter architecture and schema created from the ERD, updated for several swimmers per member account. |
