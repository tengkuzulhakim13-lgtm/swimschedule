# Progress

Tracks completed steps of `implementation-plan.md`. After each step passes its Test, add a line here, then stop for review.

Format: `- [x] Step ID: short note (date)`

## Completed

- [x] A1: Laravel 13.43.0 scaffolded (PHP 8.3, PHPUnit) and moved into the repo root; the scaffold's own AGENTS.md/CLAUDE.md (generic Laravel Boost setup text) were discarded, project context files kept unchanged. Default suite passes (2 tests); `php artisan serve` returns the welcome page (HTTP 200). (2026-11-19)
- [x] A2: AGENTS.md, CLAUDE.md and the five memory-bank files confirmed in place; `git log` showed the first commit (24e95c9 "Add project context files"). A1's Laravel files committed in the next commit. (2026-11-19)
- [x] A3: `.env` set to SwimSchedule, Asia/Kuala_Lumpur, Laragon MySQL (`swimschedule`, root, no password), Mailpit SMTP (127.0.0.1:1025, inbox at http://127.0.0.1:8025), OTP 60 s and admin seed values; new `config/swimschedule.php` (OTP expiry, admin email/password); `config/app.php` timezone reads `APP_TIMEZONE` (default Asia/Kuala_Lumpur); `.env.example` has the same keys with placeholders. Default framework migrations run on MySQL; a test email reached Mailpit. `ConfigurationTest` passes (5 tests total). (2026-11-19)

## Current step

A4: Install Tailwind CSS and Alpine.js

## Notes and blockers

- Decisions (2026-11-19): tests use PHPUnit via `php artisan test`; front end is plain Blade + Alpine.js, no Livewire; table, model and route names in `architecture.md` are final.
- App now uses Laragon MySQL; tests use in-memory SQLite (phpunit.xml). The leftover `database/database.sqlite` from the scaffold is unused and git-ignored. The `mysql` client is not on PATH (use HeidiSQL or `C:\laragon\bin\mysql`).
- Mail goes to Laragon's Mailpit; Laragon must be running for mail to be delivered.
- **TODO before any shared or production use:** the admin seed values in `.env` (`ADMIN_EMAIL=admin@swimschedule.test`, `ADMIN_PASSWORD`) are temporary development values and must be changed.
