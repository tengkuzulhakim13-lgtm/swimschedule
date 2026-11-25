# Progress

Tracks completed steps of `implementation-plan.md`. After each step passes its Test, add a line here, then stop for review.

Format: `- [x] Step ID: short note (date)`

## Completed

- [x] A1: Laravel 13.43.0 scaffolded (PHP 8.3, PHPUnit) and moved into the repo root; the scaffold's own AGENTS.md/CLAUDE.md (generic Laravel Boost setup text) were discarded, project context files kept unchanged. Default suite passes (2 tests); `php artisan serve` returns the welcome page (HTTP 200). (2026-11-19)
- [x] A2: AGENTS.md, CLAUDE.md and the five memory-bank files confirmed in place; `git log` showed the first commit (24e95c9 "Add project context files"). A1's Laravel files committed in the next commit. (2026-11-19)
- [x] A3: `.env` set to SwimSchedule, Asia/Kuala_Lumpur, Laragon MySQL (`swimschedule`, root, no password), Mailpit SMTP (127.0.0.1:1025, inbox at http://127.0.0.1:8025), OTP 60 s and admin seed values; new `config/swimschedule.php` (OTP expiry, admin email/password); `config/app.php` timezone reads `APP_TIMEZONE` (default Asia/Kuala_Lumpur); `.env.example` has the same keys with placeholders. Default framework migrations run on MySQL; a test email reached Mailpit. `ConfigurationTest` passes (5 tests total). (2026-11-19)
- [x] A4: Tailwind CSS 4.3.5 (already in the scaffold via `@tailwindcss/vite`) and Alpine.js 3.17.5 (new, started in `resources/js/app.js`) load through Vite; `[x-cloak]` rule added to `app.css`. Temporary check block on the welcome page (blue Tailwind card + Alpine show/hide button). `npm run build` succeeds; served page loads the built CSS and JS. (2026-11-19)
- [x] A5: Pint run over the project (no style problems). Smoke test `HomePageSmokeTest` (home page returns OK) replaces the scaffold's Feature `ExampleTest`; the Unit `ExampleTest` is kept as the `tests/Unit` placeholder. (2026-11-19)
- [x] Phase A wrap-up: full suite passes (5 tests), Pint clean, `npm run build` succeeds, `architecture.md` build status and change log updated. Reviewed. (2026-11-19)
- [x] B1: Design tokens from web-design-document.md §8 in the `@theme` block of `resources/css/app.css`: colours (`bg-primary`, `text-ink`, `border-border`, ...), light tints `*-soft` (derived with `color-mix`; Figma has no tint values), radius `rounded-control` 8px / `rounded-card` 12px; spacing stays Tailwind's default 4px scale (section 8 lists none). Compiled CSS checked for every value; `NoHardCodedColoursTest` guards views against hex colours. (2026-11-19)
- [x] B2: Local-only `/styleguide` (route `styleguide`, `local.only` middleware) with colour swatches showing their rendered hex, typography and radius. `StyleguideTest`: 200 locally, 404 in production. (2026-11-19)
- [x] B3: Inter (400/500/600/700) self-hosted through the Vite fonts helper, set as `font-sans`; style guide shows whether Inter loaded. (2026-11-19)
- [x] B4: `<x-button>` (primary, secondary, danger; `href` renders a link; extra attributes/classes pass through; unknown variant throws). Styles from Figma "+ Create session" / "Calendar view". `ButtonComponentTest` passes. (2026-11-19)
- [x] B5: `<x-form.input|select|textarea|checkbox>` class components sharing `App\View\Components\Form\FormField` (id from name, label `for`, hint, error from the validator or an `error` prop, `aria-describedby`, `aria-invalid`, old input, passwords never echoed) plus the `<x-form.field>` wrapper. `FormFieldComponentsTest` passes. (2026-11-19)
- [x] B6: `<x-badge status="...">` backed by `App\Enums\BadgeStatus` (15 statuses) and `BadgeTone` (success/warning/danger), colours as in the Figma tables. `BadgeComponentTest` checks every status renders with a colour. All three added to `/styleguide`. (2026-11-19)
- [x] B7: `<x-card>` (title, optional `actions` slot, `:padded="false"` for tables), `<x-stat-card>` (label, big number, teal caption) and `<x-banner type="info|warning|error">` (error uses `role="alert"`). Styles from Figma 02 Admin Dashboard, A1 User Management and A4 Class Sessions. `CardComponentsTest` passes. (2026-11-19)
- [x] B8: `<x-table :headers empty-message>` with `<x-table.cell>`, `<x-table.actions>`, `<x-table.action>` (link or submit button, primary/danger text); shows the empty-state message, plus an optional `empty` slot for a next-step button, when the row loop renders nothing. `TableComponentTest` passes. (2026-11-19)
- [x] B9: `<x-chip>` (active = tinted blue, link with `aria-current` or toggle button with `aria-pressed`), `<x-search-input>` (visually hidden label) and `<x-filter-bar>` (GET form, `:keep` carries chosen filters through a search, `end` slot on the right). `FilterComponentsTest` passes. All three steps added to `/styleguide`. (2026-11-19)
- [x] B10: Guest layout `<x-layouts::guest title heading subheading>` (Figma 01 Login): blue brand panel (4/9 width, `<x-logo tone="light" size="lg">` and tagline) left, 440px `<x-card>` with heading, subheading, form slot and optional `footer` slot right; stacks on phones. New shared HTML shell `<x-layouts::document>` (head, `@fonts`, `@vite`, extra scripts) now also used by the style guide layout. Local-only preview at `/styleguide/layouts/guest`, linked from the new "Page layouts" style guide section. Look: screenshot at 1440px matches the Figma login frame. `GuestLayoutTest` passes (46 tests). (2026-11-26)
- [x] B11: App layout `<x-layouts::app title subtitle role-label>` (Figma 02 Admin Dashboard) with `nav` and `actions` slots: `<x-sidebar>` (240px white, sticky, logo, role label, `bottom` slot for Log out in D8; stacks above the content on phones until L-phase collapse), `<x-sidebar.item href active>` (dot + label, active = `bg-primary-soft` and `aria-current="page"`), `<x-page-header>` (title, subtitle, actions) and a content area with 24px gaps. Local-only preview at `/styleguide/layouts/app` (sample dashboard). Look: screenshot at 1440px matches the Figma dashboard frame. `AppLayoutTest` passes (47 tests). (2026-11-26)

## Current step

B12: Sidebar navigation by role

## Notes and blockers

- Decisions (2026-11-19): tests use PHPUnit via `php artisan test`; front end is plain Blade + Alpine.js, no Livewire; table, model and route names in `architecture.md` are final.
- App now uses Laragon MySQL; tests use in-memory SQLite (phpunit.xml). The leftover `database/database.sqlite` from the scaffold is unused and git-ignored. The `mysql` client is not on PATH (use HeidiSQL or `C:\laragon\bin\mysql`).
- Mail goes to Laragon's Mailpit; Laragon must be running for mail to be delivered.
- Decisions (2026-11-19): no auth starter kit, auth screens are hand-built in Phase D; temporary admin credentials kept for now.
- Figma vs. design rules (to fix in Figma, follow the rules in code): the Sign-up role placeholder says "Admin, Instructor or Swimmer" and the User management screen shows an "Admin" role chip and an admin row with Edit; the one-admin rule says sign-up offers only Instructor and User, and the admin is never listed with edit/delete. Figma has no solid danger button (only red text actions); `x-button variant="danger"` is solid red to match the other buttons.
- Figma 02 Admin Dashboard shows "Pending" as a blue badge; every other screen shows it amber. Code uses amber everywhere. The dashboard's sidebar also differs from the plan's B12 list ("Class management", "Notifications" items); B12 follows the plan.
- Blade gotcha: a named slot closes with `</x-slot>` (never `</x-slot:name>`), and in inline test templates the closing tag needs whitespace after it, otherwise `@endslot` is glued to the next word and the slot never closes.
- Badge colours not shown in Figma were inferred: Present and Approved = green; Absent and Rejected = red.
- Layouts are used as `<x-layouts::name>` (files in `resources/views/layouts/`).
- Tailwind is v4: there is no `tailwind.config.js`; the "Tailwind config" for design tokens (B1) is the `@theme` block in `resources/css/app.css`.
- Every page must include `@vite(['resources/css/app.css', 'resources/js/app.js'])`; the guest, app and wizard layouts (B10, B11, B13) will carry it. The welcome page's A4 check block is temporary.
- **TODO before any shared or production use:** the admin seed values in `.env` (`ADMIN_EMAIL=admin@swimschedule.test`, `ADMIN_PASSWORD`) are temporary development values and must be changed.
