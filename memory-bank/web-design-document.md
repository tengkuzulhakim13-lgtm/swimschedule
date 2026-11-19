# Web Design Document: Web Based Swimming Instructor and Schedule Management System

> Purpose of this file: give an AI assistant (and any teammate) the context, structure and intent of the system before building it. It is a basic first version. Items marked **(confirm)** are assumptions to review.

---

## 1. Overview

**Product name:** SwimSchedule (working name) - Web Based Swimming Instructor and Schedule Management System

**One-line description:** A web application that lets a swimming school or club manage instructors, class schedules, bookings, attendance and payments in one place, with separate access for the admin, instructors and users. The system has **one admin only**.

**Problem:** Many swimming clubs still use paper files, spreadsheets and chat messages. This causes double-booked instructors or pools, scattered records, slow communication of schedule changes, and little visibility for management.

**Solution:** One secure web platform with a central database that checks for scheduling conflicts automatically, lets users book and pay online, and gives each role only the functions it needs.

## 2. Goals and non-goals

### Goals
1. Keep instructor, user, class, pool and booking data in one central database.
2. Detect scheduling conflicts (instructor, pool, time) before a class session is saved.
3. Let users book, reschedule, cancel and pay for classes online.
4. Protect accounts with one-time password (OTP) login and role-based access control.
5. Give the admin reports on bookings, attendance, class utilization, instructor workload and revenue.

### Non-goals (version 1)
- Native mobile apps.
- Real online payment gateway integration (only record payment method and status).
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
| Common01 | Register | Sign up and verify email |
| Common02 | Login | Username, password and OTP sent by email |
| Common03 | Reset password | Verify email and set a new password |
| Common04 | Profile | View and edit personal information, change password |
| Common05 | Notification | Booking confirmations, reminders, schedule-change alerts, announcements |
| Common06 | Logout | End the session |
| Admin01 | Dashboard | Summary of active instructors, today's classes, weekly bookings, pending payments |
| Admin02 | User management | View, edit, deactivate and delete instructors and users; approve registrations. The admin cannot add, delete or demote an admin account (there is only one). |
| Admin03 | Instructor management | Profiles, certifications, workload |
| Admin04 | Class setup | Skill levels, pools, packages and fees |
| Admin05 | Class session | Create, edit, cancel sessions; assign instructor; conflict check |
| Admin06 | Booking management | View, edit, cancel bookings; approve reschedule requests; manage waitlist |
| Admin07 | Payment | Record payments, update status, issue receipts (optional) |
| Admin08 | Announcement | Publish announcements; optional notification to users |
| Admin09 | Report | Generate reports; export to Excel or PDF (optional) |
| Instructor01 | Dashboard | Upcoming classes, alerts, announcements |
| Instructor02 | Availability | Set, edit, delete available date, time slot and quota |
| Instructor03 | Schedule | View own teaching schedule (week, month or list) |
| Instructor04 | Class roster | See swimmers booked in each class |
| Instructor05 | Attendance and progress | Mark attendance; add remark and update skill level (optional) |
| Instructor06 | Leave request | Submit and cancel leave requests |
| User01 | Dashboard | Upcoming classes, classes left, attendance, outstanding payments |
| User02 | Swimmer profile | Add and edit several swimmer profiles (children or self) under one account |
| User03 | Class booking | Select package, choose sessions, choose payment option, confirm |
| User04 | Reschedule and cancel | Change or cancel a booking |
| User05 | Payment | Pay now or later; payment status, history and receipts |
| User06 | Schedule | View upcoming classes; download or print (optional) |
| User07 | Progress and attendance | Attendance history and skill level progress for each swimmer |

"Optional" items are `<<extend>>` steps in the use case diagram. Everything else is required.

## 5. Business rules

1. **Conflict check:** A class session cannot be saved if the same instructor or the same pool is already booked at an overlapping time.
2. **Capacity:** A session cannot have more confirmed bookings than its capacity. When full, the user can join the **waitlist** instead.
3. **Reschedule and cancel:** Allowed only at least **one day before** the class. Otherwise the system refuses the change.
4. **Booking is made for one swimmer and requires a package and a payment option.** Payment option is **pay now** or **pay later**. Pay later bookings show as "Pay later" until the admin records the payment.
5. **Availability:** A user can only be shown instructors who have set availability for the chosen slot. If none, show "no instructor available for this slot".
6. **Attendance:** Only the assigned instructor (or the admin) can mark attendance and update progress remarks for a class.
7. **Access control (RBAC):**
   - Admin: full access.
   - Instructor: own availability, schedule, roster, attendance, leave.
   - User: the swimmers on their own account and those swimmers' bookings, payments and progress.
   - A user must never see another user's data.
8. **Registration:** New accounts are verified by email. The sign-up form only offers the Instructor and User roles. The admin approves or rejects new registrations.
9. **OTP:** Every login requires a one-time password sent to the registered email. The code is valid for **1 minute (60 seconds)**, is single-use, and the expiry is kept as a configurable setting. Wrong or expired codes allow requesting a new one, and repeated attempts are rate limited.
10. **Password policy:** At least 8 characters with upper and lower case letters, a number and a symbol. Passwords are stored hashed and salted, never in plain text.
11. **Several swimmers per account:** One User account can have many swimmer profiles (for example a parent and their children). Bookings, waitlist entries, attendance, progress and skill level belong to the **swimmer**, not to the account. A user can only see and book for the swimmers on their own account.
12. **One admin only:** The system has exactly one admin account. It is created once by a database seeder (email and password come from `.env`), never through sign-up. No page, form or API can create a second admin, promote another account to admin, or delete or demote the admin. This is enforced in the app (Policies and the user service) and by a unique database index on the admin role. The admin can change their own email and password from the profile page. Admin-only pages need the `admin` role.

## 6. Key user flows

### 6.1 Login (all roles)
Enter login details -> if not registered, sign up -> enter OTP from email -> if invalid, request new OTP -> redirect to the dashboard for the account's role.

### 6.2 Book a class (user)
Select swimmer -> select package -> choose sessions (date, time, instructor) -> if slot full, join waitlist and stop -> choose pay now or pay later -> (pay now: enter payment details) -> save booking -> show confirmation and send notification.

### 6.3 Reschedule or cancel (user)
Select class -> if less than one day before, refuse -> otherwise change or cancel -> update booking and send notification. Reschedules may create a pending request for the admin to approve.

### 6.4 Create class session (admin)
Open class sessions -> (optional search by date) -> create session: choose skill level, instructor, pool, date, start and end time, capacity -> conflict check -> if conflict, change details and check again -> save -> optionally notify users.

### 6.5 Mark attendance (instructor)
Open schedule -> select class -> view roster -> mark each swimmer present or absent -> (optional) add remark or update skill level -> save.

### 6.6 Leave request (instructor)
Select leave dates -> submit -> admin reviews -> classes on leave days are reassigned by the admin.

## 7. Pages and navigation

Layout pattern: **left sidebar + main content** for admin, instructor and user dashboards. The booking steps (package, sessions, payment) use a **top navigation bar with a 3-step progress indicator**. Login, sign-up, OTP and reset password use a **split screen** (brand panel left, form right).

### Public / common
`/login`, `/register`, `/verify-otp`, `/reset-password`, `/profile`, `/notifications`

### Admin
`/admin` (dashboard), `/admin/users`, `/admin/instructors`, `/admin/class-setup`, `/admin/sessions`, `/admin/bookings`, `/admin/payments`, `/admin/announcements`, `/admin/reports`

### Instructor
`/instructor` (dashboard), `/instructor/availability`, `/instructor/schedule`, `/instructor/roster`, `/instructor/leave`

### User
`/user` (dashboard), `/user/swimmers`, `/user/book/package`, `/user/book/sessions`, `/user/book/payment`, `/user/schedule`, `/user/progress`, `/user/payments`

(Route names are suggestions **(confirm)**.)

## 8. Interface design

A Figma file with 28 screens already exists: <https://www.figma.com/design/D6Iacl6UXs1XM3A0g9RFTG>. Follow it for layout. Screens are 1440 px wide desktop frames; the site should also work on a phone.

Update needed in Figma: the OTP screen still shows a 30-second timer; change it to 1 minute (01:00).

### Design tokens
| Token | Value |
|---|---|
| Primary | `#0B6E99` (water blue) |
| Accent | `#1FB5A8` (teal) |
| Text (ink) | `#0F2A3D` |
| Muted text | `#5B7083` |
| Page background | `#F3F7FA` |
| Card background | `#FFFFFF` |
| Border | `#D7E2EA` |
| Success / warning / danger | green `#1A8050`, amber `#996608`, red `#C73333` (text); light tints for badge backgrounds |
| Font | Inter (fallback: system sans-serif) |
| Corner radius | 8 px for inputs and buttons, 12 px for cards |

### Reusable components
Primary button, secondary button, text input with label, status badge (Confirmed, Pending, Paid, Unpaid, Pay later, Full, Waitlist, Cancelled, Active, Inactive), data table with search and filter chips, stat card, sidebar item, banner (info, warning, error), calendar, step indicator, announcement card.

### UI behaviour
- Show a clear error message for invalid input; validate on both client and server.
- Show the password-strength rule while the user types.
- Show a banner when a conflict is found or no instructor is available.
- Tables: search, filter chips, and actions (view, edit, delete, approve, reject) in the last column.
- Destructive actions (delete, cancel) ask for confirmation.

## 9. Data model (summary)

18 tables. The ERD image currently shows 17 tables with one USER per account; add the SWIMMER table below when the ERD is updated (see the ERD for the other columns and relationships):

| Table | Purpose |
|---|---|
| ACCOUNT | Login credentials, role, status |
| ADMIN, INSTRUCTOR, USER | Role profiles, each linked to one account (ADMIN has exactly one row) |
| SWIMMER | Swimmer profiles (children or self) under a User account; holds name, date of birth and skill level |
| CERTIFICATION | Instructor certificates and expiry dates |
| AVAILABILITY | Instructor available dates, times, quota |
| LEAVE_REQUEST | Instructor leave requests |
| SKILL_LEVEL | Beginner, intermediate, advanced, competitive |
| POOL | Pools and lane counts |
| PACKAGE | Package name, fee, classes per month |
| CLASS_SESSION | Scheduled classes (instructor, pool, level, date, time, capacity, status) |
| BOOKING | A swimmer's booking of a session under a package; booking and attendance status; progress remark |
| RESCHEDULE_REQUEST | Requested new date and time for a booking |
| WAITLIST | Swimmers waiting for a full session |
| PAYMENT | Amount, method, status, date for a booking |
| ANNOUNCEMENT | Admin announcements |
| NOTIFICATION | Messages sent to accounts |

Main relationships: one account has at most one role profile; one User has many swimmers; a swimmer makes many bookings and joins many waitlists; one instructor teaches many sessions; one session has many bookings; one booking has at most one payment.

Column changes for the shared account: `skill level` moves from USER to SWIMMER; BOOKING and WAITLIST point to `swimmer_id` instead of `user_id`; USER keeps the account holder's name, phone and emergency contact.

Naming in Laravel **(confirm)**: use plural `snake_case` table names and singular model names. ACCOUNT is Laravel's default `users` table (model `User`) with a `role` column. The "User" role profile is named `members` (model `Member`) in code so it does not clash with Laravel's `User` model. Other tables: `admins`, `instructors`, `swimmers`, `class_sessions`, `bookings`, `payments` and so on.

## 10. Requirements

### Functional (must have)
- Registration with email verification, login with OTP, password reset.
- Role-based dashboards and access control.
- CRUD for users, instructors, skill levels, pools, packages, class sessions.
- Conflict detection when creating or editing a session.
- Booking for a chosen swimmer with package selection, availability check, waitlist, pay now or later.
- Reschedule and cancel with the one-day rule.
- Attendance, progress remark and skill level update.
- Payment records and status; reports.
- Notifications and announcements.

### Non-functional
- **Security:** hashed and salted passwords (Laravel hashing), Eloquent or query builder with parameter binding (no string-built SQL), Form Request validation, CSRF protection, role middleware plus policies for access checks on every request, session ends on logout.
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
| Authentication | Laravel starter kit (for example Breeze) for register, login, email verification and password reset, plus a custom OTP step after the password check |
| Access control | `role` column on `users`, route middleware (admin, instructor, member) and Policies/Gates for per-record checks |
| Database | MySQL, built with migrations, Eloquent models and seeders |
| Validation | Form Request classes (server-side) |
| Email | Laravel Mail with an SMTP service for OTP, verification and notifications (queued) |
| Scheduled jobs | Laravel scheduler for class reminders |
| Reports and export | Excel and PDF export packages (for example Laravel Excel and DomPDF), optional |
| Testing | PHPUnit or Pest feature tests |
| Method | Agile, built and tested in small iterations |

### OTP implementation notes
- Generate a 6-digit code, store it **hashed** with `expires_at = now + 60 seconds`, and delete it after one successful use.
- Keep the expiry in config (for example `OTP_EXPIRY_SECONDS=60` in `.env`).
- Limit attempts and resend requests with Laravel rate limiting (throttle).
- Only after a valid OTP is the user fully logged in and redirected to the dashboard for their role.

## 12. Testing and acceptance

- **Functional tests:** register, login with OTP (valid, wrong, expired after 1 minute), book class for one of several swimmers on the same account, full class goes to waitlist, reschedule inside and outside the one-day rule, conflict detected, attendance saved, payment recorded.
- **Security tests:** a user cannot open admin pages or see another account's swimmers or bookings; passwords are not readable in the database; SQL injection attempts are rejected.
- **User acceptance:** short questionnaire for admin, instructors and users on ease of use and clarity.

## 13. Open questions

1. Package names, fees and number of classes per month (current values are sample content).
2. Should reschedule always need the admin's approval, or only after a limit?
3. Which reports and export formats does the club need?
4. Is a date of birth and emergency contact required for every swimmer, and can an adult book for themselves without a separate swimmer profile?
5. Confirm the Laravel table and model names (`users`, `members`, `swimmers`) and whether to use plain Blade, Livewire or Alpine.js.
6. How is the admin account replaced if the club changes administrator? Proposed: the admin changes their own email and password in the profile page; a future `php artisan` command can hand over the role.

## 14. Future work

SMS or authenticator app OTP, real payment gateway, mobile app, automatic instructor and time suggestions using a scheduling algorithm, email and push notifications, multi-branch support.

## 15. Rules for the AI assistant when building from this document

- Follow the roles, modules, business rules and ERD in this file; ask before adding new tables or roles.
- Keep code simple and readable; one feature at a time; explain what each file does.
- Use Laravel conventions: migrations, Eloquent models, Form Requests, policies, route middleware and resource-style controllers. Do not write raw SQL with string concatenation.
- Never store plain-text passwords; always validate input on the server.
- Keep the OTP expiry in config (60 seconds), not hard-coded.
- Bookings, waitlist entries, attendance and progress belong to a swimmer; one User account can have many swimmers.
- Reuse the Figma layout and the design tokens above; do not invent a new visual style.
- When something is unclear or marked **(confirm)**, ask instead of guessing.
