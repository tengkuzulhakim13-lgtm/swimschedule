# Web Design Document: Web Based Swimming Instructor and Schedule Management System

> Purpose of this file: give an AI assistant (and any teammate) the context, structure and intent of the system before building it. It is a basic first version. Items marked **(confirm)** are assumptions to review.

---

## 1. Overview

**Product name:** SwimSchedule (working name) - Web Based Swimming Instructor and Schedule Management System

**One-line description:** A web application that lets a swimming school or club manage instructors, class schedules, bookings, attendance and payments in one place, with separate access for the admin, instructors and users. The system has **one admin only**.

**Problem:** Many swimming clubs still use paper files, spreadsheets and chat messages. This causes double-booked instructors or pools, scattered records, slow communication of schedule changes, and little visibility for management.

**Solution:** One secure web platform with a central database that checks for scheduling conflicts automatically, lets users book classes and pay by bank transfer, and gives each role only the functions it needs.

## 2. Goals and non-goals

### Goals
1. Keep instructor, user, class, pool and booking data in one central database.
2. Detect scheduling conflicts (instructor, pool, time) before a class session is saved.
3. Let users book, reschedule, cancel and pay for classes (payment is a bank transfer that the admin checks).
4. Protect accounts with one-time password (OTP) login (codes sent through Telegram) and role-based access control.
5. Give the admin reports on bookings, attendance, class utilization, instructor workload and revenue.
6. Send OTP codes, account verification and class reminders through a Telegram bot, and mark Malaysia public holidays on the calendars (data from a public holidays API).

### Non-goals (version 1)
- Native mobile apps.
- Online payment gateways, refunds and recurring (subscription) billing; payments are one-off bank transfers checked by the admin.
- AI-based automatic timetable generation.
- Multi-branch or multi-club support.

## 3. Users and roles

| Role | Who | Main purpose |
|---|---|---|
| **Admin** | The one club administrator (**only one admin account exists**) | Manage users, instructors, class setup, sessions, bookings, payments, announcements and reports |
| **Instructor** | Coach | Set availability, view own schedule and roster, mark attendance and progress, request leave |
| **User** | Parent, guardian or adult swimmer | Add swimmer profiles (children or self) under one account, book classes, pay, reschedule or cancel, view schedule, progress and payments |

All three roles log in through the same login page and are redirected to their own dashboard. Each person has one **ACCOUNT**, linked to exactly one of the role tables (ADMIN, INSTRUCTOR, USER). The ADMIN table holds exactly one record. A **User** account can hold several **swimmer profiles**, so a parent and their children share one account. An adult who swims adds themselves as a swimmer profile.

## 4. Modules and main functions

| ID | Module | Main function |
|---|---|---|
| Common01 | Register | Sign up, then link Telegram to verify the account |
| Common02 | Login | Username, password and OTP sent through Telegram |
| Common03 | Reset password | Receive a reset code through Telegram and set a new password |
| Common04 | Profile | View and edit personal information, change password |
| Common05 | Notification | Booking confirmations, reminders, schedule-change alerts, announcements (reminders go through Telegram) |
| Common06 | Logout | End the session |
| Common07 | Public holidays | Malaysia public holidays are marked on every calendar |
| Admin01 | Dashboard | Summary of active instructors, today's classes, weekly bookings, pending payments |
| Admin02 | User management | View, edit, deactivate and delete instructors and users; approve registrations. The admin cannot add, delete or demote an admin account (there is only one). |
| Admin03 | Instructor management | Profiles, certifications, workload |
| Admin04 | Class setup | Skill levels, pools, packages (fee, number of classes and difficulty) |
| Admin05 | Class session | Create, edit, cancel sessions; assign instructor; conflict check |
| Admin06 | Booking management | View, edit, cancel bookings; approve reschedule requests; manage waitlist |
| Admin07 | Payment | Record payments, check uploaded proofs of transfer, mark Paid or reject with a note, update status, issue receipts (optional) |
| Admin08 | Announcement | Publish announcements; optional notification to users |
| Admin09 | Report | Generate reports; export to Excel or PDF (optional) |
| Admin10 | Payment details | Set the account name, bank, account number and QR code that users see when they pay |
| Admin11 | Public holidays | See the stored Malaysia public holidays and sync them from the API |
| Instructor01 | Dashboard | Upcoming classes, alerts, announcements |
| Instructor02 | Availability | Set, edit, delete available date, time slot and quota |
| Instructor03 | Schedule | View own teaching schedule (week, month or list) |
| Instructor04 | Class roster | See swimmers booked in each class |
| Instructor05 | Attendance and progress | Mark attendance; add remark and update skill level (optional); on the final test class, tick Pass or Not passed |
| Instructor06 | Leave request | Submit and cancel leave requests |
| User01 | Dashboard | Upcoming classes, classes left, attendance, outstanding payments |
| User02 | Swimmer profile | Add and edit several swimmer profiles (children or self) under one account |
| User03 | Class booking | Select package, choose sessions, choose payment option, confirm |
| User04 | Reschedule and cancel | Change or cancel a booking |
| User05 | Payment | Pay now by bank transfer (see bank details and QR, upload proof) or pay later; payment status, history and receipts |
| User06 | Schedule | View upcoming classes; download or print (optional) |
| User07 | Progress and attendance | Attendance history, skill level progress and package progress (for example 6 of 10 classes) for each swimmer |
| User08 | Certificates | View and print a swimmer's certificate after the final test is passed |

"Optional" items are `<<extend>>` steps in the use case diagram. Everything else is required.

## 5. Business rules

1. **Conflict check:** A class session cannot be saved if the same instructor or the same pool is already booked at an overlapping time.
2. **Capacity:** A session cannot have more confirmed bookings than its capacity. When full, the user can join the **waitlist** instead.
3. **Reschedule and cancel:** Allowed only at least **one day before** the class. Otherwise the system refuses the change.
4. **Booking is made for one swimmer and requires a package and a payment option.** Payment option is **pay now** or **pay later**. Pay later packages show as "Pay later" until the admin records the payment. The payment is for the whole package, not for each class. Pay now shows the club's bank details and QR code; the user transfers the money and uploads proof, and the payment shows as Pending until the admin checks the bank account and marks it Paid.
5. **Availability:** A user can only be shown instructors who have set availability for the chosen slot. If none, show "no instructor available for this slot".
6. **Attendance:** Only the assigned instructor (or the admin) can mark attendance and update progress remarks for a class.
7. **Access control (RBAC):**
   - Admin: full access.
   - Instructor: own availability, schedule, roster, attendance, leave.
   - User: the swimmers on their own account and those swimmers' bookings, payments and progress.
   - A user must never see another user's data.
8. **Registration:** New accounts are verified by linking Telegram (the user opens the bot and presses Start). The sign-up form only offers the Instructor and User roles. The admin approves or rejects new registrations.
9. **OTP:** Every login needs a password and an OTP, except that the admin may skip the OTP when ADMIN_SKIP_OTP is on in the local environment (never in production). The one-time password is sent to the user's linked Telegram chat. The code is valid for **1 minute (60 seconds)**, is single-use, and the expiry is kept as a configurable setting. Wrong or expired codes allow requesting a new one, and repeated attempts are rate limited.
10. **Password policy:** At least 8 characters with upper and lower case letters, a number and a symbol. Passwords are stored hashed and salted, never in plain text.
11. **Several swimmers per account:** One User account can have many swimmer profiles (for example a parent and their children). Bookings, waitlist entries, attendance, progress and skill level belong to the **swimmer**, not to the account. A user can only see and book for the swimmers on their own account.
12. **One admin only:** The system has exactly one admin account. It is created once by a database seeder (email and password come from `.env`), never through sign-up. No page, form or API can create a second admin, promote another account to admin, or delete or demote the admin. This is enforced in the app (Policies and the user service) and by a unique database index on the admin role. The admin can change their own email and password from the profile page. Admin-only pages need the `admin` role.
13. **Telegram linking:** Verification, OTP codes, password-reset codes and reminders go through a Telegram bot, not email. A bot cannot message a person first, so after sign-up the user opens a one-time link (`t.me/<bot>?start=<token>`) and presses Start. The bot then saves the chat ID on the account and the account counts as verified. The link token is hashed, short-lived and single use. A user who has not linked Telegram cannot receive an OTP and cannot log in.
14. **Manual payment (bank transfer):** There is no online payment gateway. The admin enters the club's account name, bank, account number and QR image once; every Pay now page shows them with the amount and a payment reference (for example `SS-000123`). The user uploads proof of transfer (jpg, png or pdf, size limited), which sets the payment to Pending. Only the admin can mark a payment Paid, or reject it with a note (it returns to Unpaid and the user can upload again). A user or the browser can never mark a payment Paid. Proofs are private: only the admin and the payment's own user can open them.
15. **Public holidays:** Malaysia public holidays come from a public holidays API, are stored locally, and are marked on every calendar (availability, schedule, session list, booking). A session created on a public holiday shows a warning, but the admin can still save it. Pages read the stored holidays and never call the live API.
16. **Packages, enrolment and the final test:** A package is a course of a fixed number of classes (**10 for every package**, stored on the package) at one difficulty level (a skill level). Choosing a package creates an **enrolment** for the swimmer, and the swimmer books the package's classes under it, never more than the package allows (cancelled and absent classes do not count, so a missed class can be booked again). **One payment covers the whole package.** The enrolment's last class (the one with the latest date) is the **final test**.
17. **Certificate:** On the final test class, the assigned instructor (or the admin) can tick **Pass** for a swimmer, but only if the swimmer was marked Present in all of the package's classes, including the test. Ticking Pass completes the enrolment and creates the swimmer's certificate automatically, showing the **swimmer's name, the date and the difficulty (the package's skill level)**. Not passed leaves the enrolment open. The user opens the certificate on a page and prints it or saves it as a PDF from the browser. A user can only open the certificates of their own swimmers, and a swimmer gets one certificate per enrolment.

## 6. Key user flows

### 6.1 Login (all roles)
Enter login details -> if not registered, sign up -> enter OTP from Telegram -> if invalid, request new OTP -> redirect to the dashboard for the account's role.

### 6.2 Book a class (user)
Select swimmer -> select package -> choose sessions (date, time, instructor; up to the package's number of classes) -> if slot full, join waitlist and stop -> choose pay now or pay later -> (pay now: see the bank details and QR, transfer the money and upload proof; the admin checks and marks it Paid) -> save the enrolment and bookings -> show confirmation and send notification.

### 6.3 Reschedule or cancel (user)
Select class -> if less than one day before, refuse -> otherwise change or cancel -> update booking and send notification. Reschedules may create a pending request for the admin to approve.

### 6.4 Create class session (admin)
Open class sessions -> (optional search by date) -> create session: choose skill level, instructor, pool, date, start and end time, capacity -> conflict check and holiday warning -> if conflict, change details and check again -> save -> optionally notify users.

### 6.5 Mark attendance (instructor)
Open schedule -> select class -> view roster -> mark each swimmer present or absent -> (optional) add remark or update skill level -> (final test class) tick Pass or Not passed -> save. Passing creates the certificate.

### 6.9 View a certificate (user)
Open Certificates -> choose the swimmer's certificate -> see the certificate page (name, date, difficulty) -> print it or save it as PDF from the browser.

### 6.6 Leave request (instructor)
Select leave dates -> submit -> admin reviews -> classes on leave days are reassigned by the admin.

### 6.7 Link Telegram (new accounts)
Sign up -> open the Link Telegram page -> tap the link, open the bot and press Start -> the account is verified -> wait for the admin to approve -> log in with password and OTP (sent to Telegram).

### 6.8 Check a payment (admin)
Open payments -> filter Pending -> open the uploaded proof -> check the bank account -> mark Paid, or reject with a note -> the user is told through Telegram (the booking stays; a rejected payment returns to Unpaid and the user can upload again).

## 7. Pages and navigation

Layout pattern: **left sidebar + main content** for admin, instructor and user dashboards. The booking steps (package, sessions, payment) use a **top navigation bar with a 3-step progress indicator**. Login, sign-up, OTP and reset password use a **split screen** (brand panel left, form right).

### Public / common
`/login`, `/register`, `/register/telegram` (link Telegram), `/verify-otp`, `/reset-password`, `/profile`, `/notifications`

### Admin
`/admin` (dashboard), `/admin/users`, `/admin/instructors`, `/admin/class-setup`, `/admin/sessions`, `/admin/bookings`, `/admin/payments`, `/admin/payment-settings`, `/admin/holidays`, `/admin/announcements`, `/admin/reports`

### Instructor
`/instructor` (dashboard), `/instructor/availability`, `/instructor/schedule`, `/instructor/roster`, `/instructor/leave`

### User
`/user` (dashboard), `/user/swimmers`, `/user/book/package`, `/user/book/sessions`, `/user/book/payment`, `/user/payments/{payment}/pay` (bank details, QR and proof upload), `/user/schedule`, `/user/progress`, `/user/certificates`, `/user/certificates/{certificate}`, `/user/payments`

### Inbound (called by Telegram, not by people)
`POST /webhooks/telegram`. It skips CSRF protection and is verified before it does anything. There is no other inbound endpoint.

(Route names are suggestions **(confirm)**.)

## 8. Interface design

A Figma file with 28 screens already exists: <https://www.figma.com/design/D6Iacl6UXs1XM3A0g9RFTG>. Follow it for layout. Screens are 1440 px wide desktop frames; the site should also work on a phone.

Figma updated 2026-11-19: the OTP timer now reads 01:00, the sign-up role field offers only Instructor or User, and the User management screen no longer shows an admin chip or row. Still to update in Figma: the OTP and sign-up wording (email becomes Telegram), a new Link Telegram screen, the login screen's role selector (login does not ask for a role), a new Pay by bank transfer screen (bank details, QR, proof upload), an Admin payment details screen, holiday markers on the calendars, a Pass / Not passed control on the final test class, package progress on the progress page, and a Certificates page with the certificate design.

### Design tokens
| Token | Value |
|---|---|
| Primary | `#0B6E99` (water blue) |
| Accent | `#1FB5A8` (teal) for bars and graphics only |
| Accent text | `#14746C` (darker teal, token `accent-ink`) for teal TEXT such as stat-card captions; 5.61:1 on white |
| Text (ink) | `#0F2A3D` |
| Muted text | `#576C7E` (Figma `#5B7083`, darkened in I6 for 4.5:1 on tinted backgrounds) |
| Page background | `#F3F7FA` |
| Card background | `#FFFFFF` |
| Border | `#D7E2EA` for cards, tables and dividers |
| Field border | `#868D92` (token `field`) for input, select and textarea borders only; 3.37:1 on white, 3.12:1 on the page background |
| Success / warning / danger | green `#18784B`, amber `#916008`, red `#C13131` (text; Figma `#1A8050`, `#996608`, `#C73333`, darkened in I6 so badge and banner text reaches 4.5:1 on its tint); light tints for badge backgrounds |
| Font | Inter (fallback: system sans-serif) |
| Corner radius | 8 px for inputs and buttons, 12 px for cards |

### Reusable components
Primary button, secondary button, text input with label, status badge (Confirmed, Pending, Paid, Unpaid, Pay later, Full, Waitlist, Cancelled, Active, Inactive), data table with search and filter chips, stat card, sidebar item, banner (info, warning, error), calendar (with holiday markers), step indicator, announcement card.

### UI behaviour
- Show a clear error message for invalid input; validate on both client and server.
- Show the password-strength rule while the user types.
- Show a banner when a conflict is found or no instructor is available.
- Tables: search, filter chips, and actions (view, edit, delete, approve, reject) in the last column.
- Destructive actions (delete, cancel) ask for confirmation.

## 9. Data model (summary)

23 tables (the 18 below plus TELEGRAM_LINK_TOKEN, PAYMENT_SETTING, PUBLIC_HOLIDAY, ENROLMENT and SWIMMER_CERTIFICATE). The ERD image currently shows 17 tables with one USER per account; add the SWIMMER table below when the ERD is updated (see the ERD for the other columns and relationships):

| Table | Purpose |
|---|---|
| ACCOUNT | Login credentials, role, status, linked Telegram chat |
| ADMIN, INSTRUCTOR, USER | Role profiles, each linked to one account (ADMIN has exactly one row) |
| SWIMMER | Swimmer profiles (children or self) under a User account; holds name, date of birth and skill level |
| CERTIFICATION | Instructor certificates and expiry dates |
| AVAILABILITY | Instructor available dates, times, quota |
| LEAVE_REQUEST | Instructor leave requests |
| SKILL_LEVEL | Beginner, intermediate, advanced, competitive |
| POOL | Pools and lane counts |
| PACKAGE | Package name, fee, number of classes (10) and the difficulty (a skill level) |
| CLASS_SESSION | Scheduled classes (instructor, pool, level, date, time, capacity, status) |
| BOOKING | A swimmer's booking of a session under an enrolment; booking and attendance status; progress remark; test result on the final class |
| RESCHEDULE_REQUEST | Requested new date and time for a booking |
| WAITLIST | Swimmers waiting for a full session |
| PAYMENT | Amount, method, status (unpaid, pay later, pending, paid), date for an enrolment (the whole package), the uploaded proof of transfer and the admin's note |
| ANNOUNCEMENT | Admin announcements |
| NOTIFICATION | Messages sent to accounts |
| TELEGRAM_LINK_TOKEN | One-time, short-lived token used to link an account to a Telegram chat |
| PAYMENT_SETTING | One row: the club's account name, bank, account number and QR image shown on the payment page |
| PUBLIC_HOLIDAY | The club's (Selangor) public holidays: date, name and whether the date may change, synced from the holidays API |
| ENROLMENT | A swimmer's place on a package: its bookings, its one payment, and whether it is active, completed or cancelled |
| SWIMMER_CERTIFICATE | The certificate issued when a swimmer passes the final test: swimmer name, level and date |

Main relationships: one account has at most one role profile; one User has many swimmers; a swimmer makes many bookings and joins many waitlists; one instructor teaches many sessions; one session has many bookings; one booking has at most one payment.

Column changes for the shared account: `skill level` moves from USER to SWIMMER; BOOKING and WAITLIST point to `swimmer_id` instead of `user_id`; USER keeps the account holder's name, phone and emergency contact.

Naming in Laravel **(confirm)**: use plural `snake_case` table names and singular model names. ACCOUNT is Laravel's default `users` table (model `User`) with a `role` column. The "User" role profile is named `members` (model `Member`) in code so it does not clash with Laravel's `User` model. Other tables: `admins`, `instructors`, `swimmers`, `class_sessions`, `bookings`, `payments` and so on.

## 10. Requirements

### Functional (must have)
- Registration with Telegram linking, login with OTP sent through Telegram, password reset by Telegram code.
- Role-based dashboards and access control.
- CRUD for users, instructors, skill levels, pools, packages, class sessions.
- Conflict detection when creating or editing a session.
- Booking for a chosen swimmer with package selection (10 classes, one payment), availability check, waitlist, pay now or later.
- Reschedule and cancel with the one-day rule.
- Attendance, progress remark, skill level update, final test result and certificate.
- Payment records and status, payment by bank transfer with proof upload and admin check; public holidays on the calendars; reports.
- Notifications and announcements.

### Non-functional
- **Security:** hashed and salted passwords (Laravel hashing), Eloquent or query builder with parameter binding (no string-built SQL), Form Request validation, CSRF protection, role middleware plus policies for access checks on every request, session ends on logout. The Telegram webhook is verified before it changes anything, payment proofs are stored privately and checked by file type and size, and API keys live only in `.env`.
- **Usability:** simple, clear interface for non-technical users; consistent layout across roles.
- **Performance:** pages load in a few seconds on normal connections.
- **Compatibility:** latest Chrome and other common browsers; responsive layout.
- **Reliability:** regular database backups.

## 11. Technology

The stack is **Laravel** (PHP, MVC).

| Layer | Choice |
|---|---|
| Framework | **Laravel** (current stable release), MVC |
| Front end | Blade templates with Tailwind CSS and a little JavaScript **(confirm: Livewire or Alpine.js are optional)** |
| Authentication | Laravel's built-in auth (no starter kit) for register, login and password reset, Telegram linking for verification, plus a custom OTP step after the password check |
| Access control | `role` column on `users`, route middleware (admin, instructor, member) and Policies/Gates for per-record checks |
| Database | MySQL, built with migrations, Eloquent models and seeders |
| Validation | Form Request classes (server-side) |
| Messaging | **Telegram Bot API** (Laravel HTTP client) for OTP, verification, password-reset codes and reminders (queued). Email is not used. |
| Payment | **Manual bank transfer**: the club's bank details and QR (set by the admin) are shown to the user, who uploads proof; the admin verifies. No payment gateway. |
| Calendar data | **Malaysia public holidays API** (malaysia-holiday.dydxsoft.my, Laravel HTTP client), Selangor holidays stored in the `public_holidays` table |
| Scheduled jobs | Laravel scheduler for class reminders |
| Reports and export | Excel and PDF export packages (for example Laravel Excel and DomPDF), optional |
| Testing | PHPUnit or Pest feature tests |
| Method | Agile, built and tested in small iterations |

### OTP implementation notes
- Generate a 6-digit code, store it **hashed** with `expires_at = now + 60 seconds`, and delete it after one successful use.
- Keep the expiry in config (for example `OTP_EXPIRY_SECONDS=60` in `.env`).
- Limit attempts and resend requests with Laravel rate limiting (throttle).
- The code is sent to the user's linked Telegram chat. Without a linked chat, no OTP can be sent and the user is told to link Telegram.
- Only after a valid OTP is the user fully logged in and redirected to the dashboard for their role.

### Telegram notes
- Create the bot with BotFather; keep the bot token and a webhook secret token in `.env`, read through `config/services.php`.
- Linking: create a random token, store only its hash with a short expiry, and show `t.me/<bot>?start=<token>`. The webhook receives `/start <token>`, saves `telegram_chat_id` and sets `telegram_linked_at`.
- The webhook route checks Telegram's secret-token header before doing anything.
- Messages are sent through a `MessageSender` interface. Production uses the Telegram sender; local development uses a local-only dev inbox, so the screens can be built before the bot exists.
- Never log message contents (they contain OTP codes).

### Payment notes
- The details live in the one-row `payment_settings` table, edited by the admin: account name, bank, account number, optional instructions and the QR image (private disk under a random name, shown to signed-in users only through the `/payment-qr` route; decided in F17).
- The page shows a payment reference, `SS-` plus the payment ID padded to six digits, so the admin can match the transfer. It is not stored.
- Proof upload: jpg, png or pdf, at most 2 MB, saved with a random file name on the **private** disk and opened only through a controller that checks the admin or the owning member.
- Statuses: `unpaid` -> `pending_verification` (after the upload) -> `paid` (admin only), or back to `unpaid` with an `admin_note` (rejected). `pay_later` stays until the member pays or the admin records a payment. The Pending badge is reused for `pending_verification`.
- Money stays `decimal(8,2)` in ringgit.

### Package, final test and certificate notes
- A package has `total_classes` (10) and a `skill_level_id` (the difficulty). An enrolment belongs to one swimmer and one package, and its bookings are the classes.
- The final test class and each class number (for example Class 4 of 10) are computed from the enrolment's bookings by session date; they are not stored. The booking cap counts bookings that are not cancelled and not marked absent.
- Pass can be ticked only on the final test booking, only by the assigned instructor or the admin, and only if the swimmer was Present in every class of the enrolment, including the test. The test result is saved on that booking (`passed` or `not_passed`).
- Passing runs in one database transaction: save the result, set the enrolment to `completed`, and create the certificate. Passing twice never creates a second certificate.
- The certificate stores a copy of the swimmer's name, the level name and the package name, plus the issue date, so it does not change if the swimmer is renamed or the package is edited later. The certificate number shown is `SS-C-` plus the certificate ID padded to six digits (not stored).
- The certificate page is plain HTML with a print stylesheet (A4 landscape). The user prints it or saves it as PDF from the browser, so no PDF package is needed.

### Public holidays API notes
- Source: the free Malaysia Holiday API (<https://malaysia-holiday.dydxsoft.my>, no key), `GET /api/v1/holidays?year=2026`. Dates are ISO (`2026-05-30`). Each holiday has a `name` (in Malay), `state_codes` (the states it applies to; Selangor is `SGR`) and `is_subject_to_change`. It is a small community project (data collected from officeholidays.com and reviewed by hand), so the base URL is a setting and pages never depend on it live.
- The `state_code` filter did not clearly filter in a test, so `HolidayService` fetches the whole year and keeps only holidays whose `state_codes` include the club's state. The club is in Selangor: `HOLIDAY_STATE_CODE=SGR`.
- Store the club's holidays in `public_holidays` (date, name, `is_subject_to_change`). Sync the current and next year with `php artisan holidays:sync`, once a year from the scheduler, and from the admin Sync button.
- Pages read the table only. The API is never called while a page is being shown, and a failed sync keeps the existing rows.
- Holidays flagged `is_subject_to_change`, and moon-based dates such as Hari Raya, can change at short notice, so the admin syncs again when a date is announced. A sync updates existing rows and removes rows the API no longer lists for the synced year.
- Before step J6, check the live endpoint again (fields, `SGR` present, next year present). If the site is down or the data is wrong, ask before switching to Nager.Date (nationwide only, no key).

## 12. Testing and acceptance

- **Functional tests:** register, login with OTP sent through Telegram (valid, wrong, expired after 1 minute), book class for one of several swimmers on the same account, full class goes to waitlist, reschedule inside and outside the one-day rule, conflict detected, attendance saved, final test passed and the certificate created (and refused when a class was missed), payment recorded, a proof upload accepted (jpg, png, pdf) and refused (other types, too large), only the admin can mark a payment Paid, holidays synced into the table (HTTP faked), and a session on a holiday shows the warning.
- **Security tests:** a user cannot open admin pages or see another account's swimmers or bookings, or another member's payment proof or certificate; passwords are not readable in the database; SQL injection attempts are rejected.
- **User acceptance:** short questionnaire for admin, instructors and users on ease of use and clarity.

## 13. Open questions

1. Package names, fees and difficulty levels (the number of classes is 10 for every package; current values are sample content).
2. Should reschedule always need the admin's approval, or only after a limit?
3. Which reports and export formats does the club need?
4. Is a date of birth and emergency contact required for every swimmer, and can an adult book for themselves without a separate swimmer profile?
5. Confirm the Laravel table and model names (`users`, `members`, `swimmers`) and whether to use plain Blade, Livewire or Alpine.js.
6. How is the admin account replaced if the club changes administrator? Proposed: the admin changes their own email and password in the profile page; a future `php artisan` command can hand over the role.
7. How does a user who loses their Telegram account get back in? Proposed: the admin clears the user's Telegram link and the user links again (the admin is the single recovery path).
8. Webhook or polling for the Telegram bot in production? Proposed: webhook (needs a public HTTPS URL); local development uses a tunnel.
9. The club's account name, bank, account number and QR image (for example DuitNow QR) are needed for the payment page. Is proof upload required for every Pay now? Proposed: yes.
10. Is the password-reset code also sent through Telegram? Proposed: yes (email is not used anywhere).
11. Decided 2026-11-26: the club is in Selangor (state code `SGR`), so calendars show nationwide and Selangor holidays.
12. Should the admin be able to add or remove holidays by hand (for example a state holiday announced late)? Proposed: not in version 1; use Sync.
13. Should a session on a public holiday be blocked or only warned? Proposed: warn only.
14. What happens if a swimmer does not pass the test? Proposed: the enrolment stays open and the admin books another test class (no retake flow in version 1).
15. Can a swimmer who missed a class still get the certificate? Proposed: only after the missed class is booked again and attended (all classes must be Present).
16. Should the certificate show anything else (the club name or logo, the instructor's name, a signature)? Proposed: club name, the three fields you asked for, the package name and a certificate number.

## 14. Future work

SMS or authenticator app OTP, email as a fallback channel, an online payment gateway (for example CHIP), automatic bank matching, refunds and recurring billing, mobile app, automatic instructor and time suggestions using a scheduling algorithm, push notifications, multi-branch support.

## 15. Rules for the AI assistant when building from this document

- Follow the roles, modules, business rules and ERD in this file; ask before adding new tables or roles.
- Keep code simple and readable; one feature at a time; explain what each file does.
- Use Laravel conventions: migrations, Eloquent models, Form Requests, policies, route middleware and resource-style controllers. Do not write raw SQL with string concatenation.
- Never store plain-text passwords; always validate input on the server.
- Keep the OTP expiry in config (60 seconds), not hard-coded.
- OTP, verification and reminders go through Telegram; payment is a manual bank transfer. Keep keys in `.env`, verify the Telegram webhook, never log tokens or OTP codes, and mark a payment Paid only when the admin does it.
- Public holidays come from the stored `public_holidays` table; never call the holidays API while a page is being shown.
- The final test class is computed (the enrolment's latest-dated booking). Only the assigned instructor or the admin can tick Pass, and passing creates the certificate in the same database transaction.
- Bookings, waitlist entries, attendance and progress belong to a swimmer; one User account can have many swimmers.
- Reuse the Figma layout and the design tokens above; do not invent a new visual style.
- When something is unclear or marked **(confirm)**, ask instead of guessing.
