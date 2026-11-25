# Architecture: SwimSchedule

> The AI must read this file before writing any code. It holds the **entire database schema**. Update it after every major feature or milestone (see AGENTS.md). Status: Phase A (project foundation) done; no SwimSchedule schema or pages yet.

## 1. Overview
Laravel MVC web app, server-rendered Blade pages, MySQL. Three roles: `admin`, `instructor`, `member` (the "User" in the report). **There is exactly one admin account.** One member account can manage many swimmers (children or self). See `web-design-document.md` for features and business rules and `tech-stack.md` for the stack.

## 2. Build status
| Milestone | Status |
|---|---|
| Phase A: project foundation (Laravel 13 scaffold, `.env` and `config/swimschedule.php`, MySQL, Mailpit, Tailwind 4 + Alpine via Vite, Pint, smoke test) | done (2026-11-19) |
| Design system and layouts (Phase B) | in progress (B1–B12 done) |
| Auth screens: register, verify email, reset password (Phase D) | not started |
| Migrations and seeders for the schema below | not started |
| Login with OTP, role middleware | not started |
| Seeder creates the single admin account; one-admin rule enforced | not started |
| Admin: users, instructors, class setup | not started |
| Admin: class sessions with conflict check | not started |
| Instructor: availability, schedule, roster, attendance, leave | not started |
| Member: swimmers, booking, waitlist, reschedule/cancel, payment | not started |
| Reports, announcements, notifications | not started |

## 3. Database schema

Conventions: `id` is an unsigned big integer primary key; every table also has `created_at` and `updated_at` unless noted. `FK` = foreign key (index added). `UQ` = unique. Enum values are lower-case strings backed by PHP Enums. Money is `decimal(8,2)`.

### users (ACCOUNT, Laravel default auth table)
| Column | Type | Notes |
|---|---|---|
| id | PK | |
| username | string | UQ |
| email | string | UQ |
| email_verified_at | timestamp null | |
| password | string | hashed |
| phone | string null | |
| role | enum | `admin`, `instructor`, `member`. Only one row may have `admin` (see Single admin rule) |
| status | enum | `pending`, `active`, `inactive` (the admin approves registrations) |
| remember_token | string null | |

### login_otps
| Column | Type | Notes |
|---|---|---|
| id | PK | |
| user_id | FK -> users | cascade on delete |
| code_hash | string | never store the plain code |
| expires_at | timestamp | now + `OTP_EXPIRY_SECONDS` (60) |
| attempts | unsigned tinyint | default 0, limit attempts |
| consumed_at | timestamp null | single use |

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
| id PK | name string UQ | fee decimal(8,2) | classes_per_month unsigned int |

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

Indexes: (`instructor_id`, `session_date`, `start_time`) and (`pool_id`, `session_date`, `start_time`) to support the conflict check.

### bookings
| Column | Type | Notes |
|---|---|---|
| id | PK | |
| swimmer_id | FK -> swimmers | |
| class_session_id | FK -> class_sessions | |
| package_id | FK -> packages | |
| status | enum | `pending`, `confirmed`, `cancelled` |
| attendance_status | enum null | `present`, `absent` |
| progress_remark | text null | |
| booked_at | timestamp | |

UQ (`swimmer_id`, `class_session_id`).

### reschedule_requests
| id PK | booking_id FK | requested_date date | requested_time time | status enum (`pending`, `approved`, `rejected`) |

### waitlist_entries
| id PK | swimmer_id FK | class_session_id FK | position unsigned int | status enum (`waiting`, `offered`, `removed`) |

UQ (`swimmer_id`, `class_session_id`).

### payments
| id PK | booking_id FK UQ | amount decimal(8,2) | method string null | status enum (`unpaid`, `pay_later`, `paid`) | paid_at timestamp null |

### announcements
| id PK | admin_id FK | title string | message text | event_date date null | audience enum (`all`, `instructors`, `members`) |

### notifications
Use Laravel's built-in database notifications table (`notifications`: uuid id, type, notifiable, data json, read_at) for the NOTIFICATION entity in the ERD.

### Laravel framework tables
`password_reset_tokens`, `sessions`, `jobs`, `failed_jobs`, `cache`, created by the default migrations.

## 4. Relationships (Eloquent)
- `User` hasOne `Admin` | `Instructor` | `Member` (by role); `User` hasMany `LoginOtp`.
- `Member` hasMany `Swimmer`. `Swimmer` belongsTo `SkillLevel`; hasMany `Booking`, `WaitlistEntry`.
- `Instructor` hasMany `Certification`, `Availability`, `LeaveRequest`, `ClassSession`.
- `ClassSession` belongsTo `Instructor`, `Pool`, `SkillLevel`, `Admin` (created_by); hasMany `Booking`, `WaitlistEntry`.
- `Booking` belongsTo `Swimmer`, `ClassSession`, `Package`; hasOne `Payment`; hasMany `RescheduleRequest`.
- `Admin` hasMany `Announcement`, `ClassSession`.

## 5. Where logic lives
| Concern | Location |
|---|---|
| Conflict check (instructor, pool, time) | `app/Services/ConflictChecker.php` |
| Booking, capacity, waitlist promotion | `app/Services/BookingService.php`, `WaitlistService.php` |
| One-day reschedule/cancel rule | `app/Services/RescheduleService.php` |
| OTP create/verify/expire | `app/Services/OtpService.php` |
| Role gate | `app/Http/Middleware/EnsureRole.php` |
| OTP gate | `app/Http/Middleware/EnsureOtpVerified.php` |
| Ownership checks (swimmer, booking) | `app/Policies/*` |

## 6. Single admin rule
- The system has **one admin only**. The admin user and the matching `admins` row are created by `DatabaseSeeder` from `ADMIN_EMAIL` and `ADMIN_PASSWORD` in `.env`.
- Sign-up and every Form Request reject `role = admin`. No route, form or API creates, promotes, demotes or deletes an admin; the admin cannot delete or deactivate their own account.
- Database guard: a nullable generated column on `users` (for example `admin_slot`, equal to 1 when `role = 'admin'`, otherwise NULL) with a **unique index**, so a second admin row is impossible. (SQLite tests may use an app-level check instead.)
- `admins` is kept as a profile table so the ERD and foreign keys (`class_sessions.created_by`, `announcements.admin_id`) stay the same; it always has one row.
- Test: creating a second admin, registering as admin and deleting the admin must all fail.

## 7. File purposes

Add one line per new file or folder as it is created (path: what it is for). Empty until the project is scaffolded.

| Path | Purpose |
|---|---|
| `memory-bank/` | AI context: design document, tech stack, plan, progress, architecture |
| `config/swimschedule.php` | App settings read via `config()`: `otp_expiry_seconds` (60), `admin.email`, `admin.password` (seeder only) |
| `resources/css/app.css` | Tailwind v4 entry; the `@theme` block holds design tokens; `[x-cloak]` rule for Alpine |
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
| `resources/views/components/banner.blade.php` | `<x-banner>`: info / warning / error message strip (conflicts, no instructor available, refused changes) |
| `resources/views/components/table.blade.php`, `components/table/` | `<x-table>` with empty state; `<x-table.cell>`, `<x-table.actions>`, `<x-table.action>` |
| `resources/views/components/chip.blade.php` | `<x-chip>`: filter chip / tab, active state |
| `resources/views/components/search-input.blade.php` | `<x-search-input>`: search box with a screen-reader label |
| `resources/views/components/filter-bar.blade.php` | `<x-filter-bar>`: GET form above tables holding search and chips |
| `tests/Feature/Components/` | Component tests: buttons, form fields, badges, cards and banners, table, chips and filter bar |
| `tests/Feature/StyleguideTest.php` | `/styleguide` is 200 locally and 404 in production |
| `tests/Unit/NoHardCodedColoursTest.php` | Fails if any Blade view (except the scaffold `welcome`) contains a hex colour |
| `resources/views/layouts/document.blade.php` | `<x-layouts::document>`: HTML shell for every layout (head, `@fonts`, `@vite`, optional extra `scripts`); attributes go on `<body>` |
| `resources/views/layouts/guest.blade.php` | `<x-layouts::guest>`: split screen for login, sign-up, OTP and reset password (brand panel left, card with heading, form slot and `footer` slot right) |
| `resources/views/layouts/app.blade.php` | `<x-layouts::app role title subtitle>`: role sidebar, page header with `actions` slot, content area |
| `resources/views/components/logo.blade.php` | `<x-logo tone size>`: round "S" mark and app name (dark for the sidebar, light on the brand panel) |
| `resources/views/components/sidebar.blade.php`, `components/sidebar/item.blade.php` | `<x-sidebar>` shell (logo, role label, nav, `bottom` slot) and `<x-sidebar.item href active>` (dot, active highlight, `aria-current`) |
| `resources/views/components/page-header.blade.php` | `<x-page-header>`: page title, subtitle and action buttons |
| `config/navigation.php` | The one list of sidebar links per role (label, path, optional active `match` patterns) |
| `app/View/Components/RoleSidebar.php` | `<x-role-sidebar role current>`: builds the role's links from `config/navigation.php` and marks the current page active; view `components/role-sidebar.blade.php` |
| `resources/views/styleguide/previews/` | Local-only full-page previews: `/styleguide/layouts/guest` and `/styleguide/layouts/app?role=…&page=…` |
| `tests/Feature/Layouts/` | Layout tests: guest layout, app layout, role sidebar (exact links per role, active page) |

## 8. Change log
| Date | Change |
|---|---|
| 2026-11-26 | B10–B12: guest (split screen) and app (sidebar) layouts on a shared `document` shell; `x-logo`, `x-sidebar`, `x-sidebar.item`, `x-page-header`; role sidebar links come from `config/navigation.php` (paths, because the role pages do not exist yet). Local-only layout previews under `/styleguide/layouts/`. No schema changes. |
| 2026-11-19 | B7–B9: card, stat card, banner, data table (empty state, row actions), chip, search input and filter bar components, all on `/styleguide`. No schema changes. |
| 2026-11-19 | B4–B6: button, form field (class components with a shared `FormField` base) and status badge components (`BadgeStatus` / `BadgeTone` enums), all on `/styleguide`. No schema changes. |
| 2026-11-19 | B1–B3: design tokens in the `@theme` block of `resources/css/app.css` (colours `primary accent ink muted page card border success warning danger`, tints `*-soft` derived with `color-mix` because the Figma file defines no tint values, radius `control` 8px / `card` 12px, Tailwind default spacing because section 8 lists none); Inter font; local-only `/styleguide`. Decisions: no auth starter kit (auth screens hand-built in Phase D); temporary admin credentials kept for now. |
| 2026-11-19 | Phase A done (A1–A5). Laravel 13.43.0 on PHP 8.3; PHPUnit; plain Blade + Alpine.js 3.17.5 (no Livewire); Tailwind 4.3.5 via Vite (tokens will live in the `@theme` block of `resources/css/app.css`, no `tailwind.config.js`). `.env`: SwimSchedule, Asia/Kuala_Lumpur, Laragon MySQL `swimschedule`, Mailpit SMTP 127.0.0.1:1025. `config/swimschedule.php` holds the OTP expiry (60 s) and admin seed values; `config/app.php` reads `APP_TIMEZONE`. Only Laravel's default tables exist (users, cache, jobs); no schema changes yet. Table, model and route names in this file confirmed final. |
| (one-admin update) | Added the single admin rule: one seeded admin, no way to create another. |
| (start) | Starter architecture and schema created from the ERD, updated for several swimmers per member account. |
