# Implementation Plan: SwimSchedule web interface

> For the AI developer. Built from `web-design-document.md` and `tech-stack.md`; the database schema is in `architecture.md`.
> This plan covers the **web-based interface** (pages, layouts, forms, navigation, login flow). The deeper business logic comes in a later plan (see "Out of scope" at the end).
> No code is written here: each step says what to build and how to prove it works.

## How to use this plan

1. Do **one step at a time**, in order. Do not start a step until the previous step's test passes.
2. Before every step, read `memory-bank/architecture.md` and `memory-bank/web-design-document.md` (Always rules in `AGENTS.md`).
3. Every step ends with a **Test**. Run it. There are two kinds:
   - **Auto** = an automated test (`php artisan test`).
   - **Look** = open the page in a browser and check it by eye against the Figma screen (<https://www.figma.com/design/D6Iacl6UXs1XM3A0g9RFTG>).
4. Keep files small and modular (no file over 300 lines; reusable Blade components; thin controllers).
5. After every **Milestone**, run the full test suite and Pint, update `memory-bank/architecture.md` (build status table and change log), commit, and stop for review.
6. If something in a step is unclear or conflicts with the design document, ask. Do not invent features.

**Reminders from the design:** one admin only (seeded, never created in the app); three roles (`admin`, `instructor`, `member`); a member account manages several swimmers; OTP is valid for 60 seconds.

---

## Phase A: Project foundation

**A1. Create the Laravel project.**
Do: Scaffold a new Laravel application named `swimschedule` and start the local server.
Test (Look): The default welcome page opens in the browser. (Auto) The default test suite passes.

**A2. Add the AI context files and start Git.**
Do: Put `AGENTS.md` and `CLAUDE.md` in the project root and the three memory-bank files in `memory-bank/`. Initialize Git and make the first commit.
Test: Look: all five files exist in the right places. `git log` shows one commit.

**A3. Configure the environment.**
Do: In `.env`, set the app name, MySQL connection, time zone to Asia/Kuala_Lumpur, a development mail catcher, the OTP expiry as 60 seconds, and the admin email and password. Create a small config file named `swimschedule` that reads the OTP expiry and admin values.
Test: Auto: a test reads the config and confirms the OTP expiry is 60 and the app time zone is Asia/Kuala_Lumpur.

**A4. Install Tailwind CSS and Alpine.js.**
Do: Make sure Tailwind and Alpine.js are installed through Vite and load on every page.
Test: Look: the welcome page shows a Tailwind style change and an Alpine toggle works. The production build finishes without errors.

**A5. Set up code style and the test baseline.**
Do: Run Laravel Pint over the project and add one smoke test (home page returns OK).
Test: Auto: the smoke test passes. Pint reports no style problems.

---

## Phase B: Design system and layouts

Goal: all colours, components and layouts exist once, so every page is built from them.

**B1. Add design tokens.**
Do: Put the colours, font, corner radius and spacing from section 8 of the design document into the Tailwind configuration. No hex colours may be written inside pages later.
Test: Look: a temporary list of colour swatches matches the design document values.

**B2. Create a local-only style guide page.**
Do: Add a page at `/styleguide` that is available only in the local environment. It will show every component built in this phase.
Test: Auto: the page is reachable locally and returns "not found" in the production environment.

**B3. Load the Inter font.**
Do: Use Inter for all text, with a system sans-serif fallback.
Test: Look: the style guide text renders in Inter.

**B4. Button components.**
Do: Create primary, secondary and danger buttons that also work as links. Add them to the style guide.
Test: Look: each button matches the Figma button (colour, radius, text weight). Auto: a component test renders each variant.

**B5. Form field components.**
Do: Create a labelled text input, select, textarea and checkbox. Each shows a label, an optional hint and an error message.
Test: Look: the error state shows a red message under the field. Auto: a component test confirms the label is linked to the input.

**B6. Status badge component.**
Do: Create one badge component that maps these statuses to colours: Confirmed, Pending, Paid, Unpaid, Pay later, Full, Waitlist, Cancelled, Present, Absent, Active, Inactive, Approved, Rejected, Conflict.
Test: Auto: a test renders every status and fails if one has no colour. Look: compare with the Figma badges.

**B7. Card, stat card and banner components.**
Do: Create a white card, a stat card (label, big number, small caption), and a banner with info, warning and error styles.
Test: Look: matches the Figma dashboard cards and banners.

**B8. Data table component.**
Do: Create a table component with a header row, body rows, an actions column and an empty-state message.
Test: Look: matches the Figma tables. Auto: with no rows, the empty-state message is shown.

**B9. Chip and filter bar components.**
Do: Create the filter chips and the search box used above tables.
Test: Look: matches the Figma filter bar.

**B10. Guest layout (split screen).**
Do: Create the layout used by login, sign-up, OTP and reset password: brand panel on the left, form card on the right.
Test: Look: matches the Figma login screen at 1440 px wide.

**B11. App layout (sidebar).**
Do: Create the layout with a left sidebar, a page header (title, subtitle, action buttons) and a content area.
Test: Look: matches the Figma dashboard frame.

**B12. Sidebar navigation by role.**
Do: Make the sidebar show the correct links per role, taken from one list in the configuration: admin (Dashboard, User management, Instructors, Class setup, Class sessions, Bookings, Payments, Announcements, Reports, Profile), instructor (Dashboard, Set availability, My schedule, Class roster, Request leave, Announcements, Profile) and member (Dashboard, Swimmers, Book class, My schedule, Payments, Progress, Announcements, Profile). The active page is highlighted.
Test: Auto: for each role, rendering the sidebar shows exactly those links and no others.

**B13. Wizard layout (top bar and steps).**
Do: Create the layout for the three booking steps: top navigation bar and a three-step progress indicator (Select package, Choose sessions, Payment) with done, active and upcoming states.
Test: Look: matches the Figma booking screens. Auto: step 2 marks step 1 done and step 3 upcoming.

**B14. Calendar and week-grid components.**
Do: Create a month calendar component (days with small slot labels) and a week grid component (days across, time rows down).
Test: Look: matches the Figma availability calendar and the schedule grid.

**Milestone 1:** A1 to B14 done. Style guide shows all components. Run the test suite and Pint, update `architecture.md`, commit.

---

## Phase C: Database and sample data

Goal: the schema from `architecture.md` exists, and sample data fills every screen.

**C1. Prepare the users table.**
Do: Extend the default users table to match `architecture.md` (username, phone, role, status). Create the role and status values as PHP enums.
Test: Auto: the migration runs on a fresh database; a test confirms the columns and that the role cannot be an unknown value.

**C2. Role profile tables.**
Do: Create the admins, instructors and members tables and their models, each linked to one user.
Test: Auto: a user can reach its profile through the relationship for each role.

**C3. Reference tables.**
Do: Create skill levels, pools and packages with models and factories.
Test: Auto: migrations run; unique names are enforced (a duplicate name is rejected).

**C4. Instructor tables.**
Do: Create certifications, availabilities and leave requests.
Test: Auto: an instructor has many of each; the models load them.

**C5. Class sessions table.**
Do: Create class sessions with the indexes listed in `architecture.md`.
Test: Auto: a session belongs to an instructor, pool, skill level and the admin; end time must be after start time.

**C6. Swimmers, bookings, waitlist, payments and reschedule requests.**
Do: Create these tables with the unique rules (one booking and one waitlist entry per swimmer per session).
Test: Auto: a duplicate booking for the same swimmer and session is rejected; a member has many swimmers.

**C7. Announcements, notifications, login OTP table.**
Do: Create the announcements table, Laravel's notifications table and the login OTP table.
Test: Auto: migrations run; the full schema matches `architecture.md` column by column.

**C8. Seed the single admin.**
Do: Create a seeder that makes the one admin user and admin profile from the `.env` values.
Test: Auto: after seeding there is exactly one admin; running the seeder again does not create a second one.

**C9. Guard against a second admin.**
Do: Add the database guard and an application check so that no second admin can exist (see the "Single admin rule" in `architecture.md`).
Test: Auto: trying to save a second admin fails.

**C10. Seed sample data.**
Do: Create seeders for skill levels, pools, packages, 3 instructors with certifications and availability, 5 members with 1 to 2 swimmers each, 20 class sessions over the next two weeks, and a spread of bookings, payments, waitlist entries and announcements.
Test: Auto: the fresh migrate-and-seed command runs without errors. Look: a database viewer shows rows in every table.

**Milestone 2:** Schema and sample data done. Update `architecture.md` and commit.

---

## Phase D: Authentication screens

**D1. Login page.**
Do: Build the login page in the guest layout: username or email, password, role is **not** asked (the account already has a role). Show a link to sign up.
Test: Look: matches the Figma login. Auto: a wrong password shows an error and does not log in.

**D2. Sign-up page.**
Do: Build the sign-up page: first name, last name, email, phone, role (**only Instructor or User**), password and confirm password, with the password rule shown. New accounts start as pending.
Test: Auto: sign-up works for Instructor and User; submitting the role admin is rejected; a weak password is rejected.

**D3. Email verification notice.**
Do: After sign-up, show a page asking the person to check their email, with a resend button. Use the mail catcher in development.
Test: Auto: sign-up sends a verification email; the resend button sends another.

**D4. Pending approval page.**
Do: If the email is verified but the admin has not approved the account, logging in shows a clear "waiting for approval" page instead of a dashboard. Inactive accounts see a "your account is inactive" page.
Test: Auto: a pending and an inactive user are each blocked from every dashboard and see the right page.

**D5. OTP page.**
Do: After a correct password, send a 6-digit code by email and show the OTP page: six boxes, a visible 60-second countdown, a Verify button and a Resend link. Store only a hash of the code. A code works once.
Test: Auto: a correct code logs the user in; a wrong code does not; a code older than 60 seconds is rejected; a used code cannot be used again; too many wrong tries lock the attempt.

**D6. Resend OTP rules.**
Do: Limit how often a new code can be requested.
Test: Auto: requesting codes too quickly is refused with a message.

**D7. Forgot and reset password pages.**
Do: Build the two pages from the Figma reset screen: request a link or code by email, then set a new password.
Test: Auto: a valid reset changes the password and the old password stops working.

**D8. Logout.**
Do: Add the Log out item in every sidebar and the top bar.
Test: Auto: after logout the dashboard redirects to login.

**D9. Redirect by role and role protection.**
Do: After OTP, send each user to their own dashboard. Protect the admin, instructor and member route groups with role checks.
Test: Auto: a member who opens an admin URL gets "forbidden"; an instructor cannot open member pages; an anonymous visitor is sent to login.

**D10. Empty role dashboards.**
Do: Create three placeholder dashboard pages (title only) in the app layout so the flow can be walked end to end.
Test: Look: log in as the seeded admin, an instructor and a member; each lands on the right dashboard with the right sidebar.

**Milestone 3:** Full login flow works for all three roles. Update `architecture.md` and commit.

---

## Phase E: Pages shared by all roles

**E1. Profile page.**
Do: Build the profile page: summary card, personal information form, change password form.
Test: Auto: updating name and phone saves; changing the password needs the current password; email must stay unique. Look: matches the Figma profile.

**E2. Notifications and announcements page.**
Do: Show the signed-in user's notifications (unread marked) and the announcements for their audience, with "Mark all as read".
Test: Auto: a user only sees their own notifications; an announcement for instructors is not shown to members.

---

## Phase F: Admin interface

Build each page read-only from the seeded data first, then add its forms.

**F1. Admin dashboard.**
Do: Show four stat cards (active instructors, classes today, bookings this week, pending payments) and the "Today's classes" table from the database.
Test: Auto: the numbers equal counts from the seeded data. Look: matches the Figma dashboard.

**F2. User management list.**
Do: Show instructors and members in a table with search, role chips and a status badge. Show a banner with the number of pending registrations.
Test: Auto: search by name works; role filter works; the admin account is never listed with edit or delete actions.

**F3. Approve and reject registrations.**
Do: Add Approve and Reject actions for pending accounts.
Test: Auto: approving makes the user active and able to log in; rejecting keeps them blocked.

**F4. Edit, deactivate and delete users.**
Do: Add edit, deactivate and delete for instructors and members, with a confirmation step for delete.
Test: Auto: each action works; there is no way to edit the role to admin; the admin account cannot be deleted or deactivated.

**F5. Instructors page.**
Do: Show the instructor list with certification status and weekly workload, and a detail panel for the selected instructor with their certifications.
Test: Look: matches the Figma instructors screen. Auto: the detail panel shows only that instructor's certifications.

**F6. Add and edit certifications.**
Do: Add a form to add, edit and delete certifications.
Test: Auto: validation rejects an expiry date before the issue date.

**F7. Class setup page.**
Do: Show three cards (skill levels, pools, packages and fees) listing the seeded rows with Edit links.
Test: Look: matches the Figma class setup screen.

**F8. Class setup forms.**
Do: Add and edit forms for skill levels, pools and packages.
Test: Auto: each can be created and edited; duplicate names are rejected; a fee cannot be negative.

**F9. Class sessions list.**
Do: Show the scheduled sessions table with a status badge and Edit and Cancel actions, plus a banner area for conflict messages.
Test: Look: matches the Figma class sessions screen. Auto: cancelling a session changes its status and keeps the row.

**F10. Create and edit class session form.**
Do: Build the form: skill level, instructor, pool, date, start time, end time, capacity. Save the data with basic validation (required fields, end after start, capacity above zero). Show the conflict banner component with a placeholder message, ready for the later conflict check.
Test: Auto: a valid session saves with the admin as creator; invalid input shows errors. Look: the banner appears in the right place.

**F11. Bookings page.**
Do: Show three tables on one page with filter chips: all bookings, reschedule requests, waitlist.
Test: Look: matches the Figma bookings screen. Auto: each tab shows only its own data.

**F12. Booking actions.**
Do: Add edit and cancel for bookings, and approve and reject for reschedule requests.
Test: Auto: cancelling sets the booking status to cancelled; approving or rejecting a request updates its status.

**F13. Payments page.**
Do: Show four stat cards and a payment table with search and status chips.
Test: Look: matches the Figma payments screen. Auto: the totals equal the sum of the seeded payments.

**F14. Record payment form.**
Do: Add a form to record or edit a payment (amount, method, status, date).
Test: Auto: saving updates the payment status shown in the table.

**F15. Announcements page.**
Do: Build the create form and the published list with edit and delete.
Test: Auto: a new announcement appears for the chosen audience only.

**F16. Reports page (read-only).**
Do: Build the filter chips, four stat cards, a bookings-per-week bar chart, an instructor workload list and an attendance summary table from the database.
Test: Look: matches the Figma reports screen. Auto: the totals match the seeded data. (Export buttons are shown but disabled for now.)

**Milestone 4:** Admin interface complete. Update `architecture.md` and commit.

---

## Phase G: Instructor interface

**G1. Instructor dashboard.**
Do: Show stat cards, the upcoming classes table and the alerts and announcements panel.
Test: Auto: the instructor sees only their own classes.

**G2. Set availability page.**
Do: Show the month calendar with the instructor's slots and the add-availability form (date, class type, time slot, quota).
Test: Look: matches the Figma set availability screen.

**G3. Save, edit and delete availability.**
Do: Make the form save a slot, and allow editing and deleting existing slots.
Test: Auto: a slot saves for the signed-in instructor; end must be after start; another instructor's slot cannot be edited.

**G4. My schedule page.**
Do: Show the week grid of the instructor's own sessions, with Week, Month and List chips.
Test: Look: matches the Figma schedule. Auto: only the signed-in instructor's sessions appear.

**G5. Class roster page.**
Do: Let the instructor pick one of their sessions and see the booked swimmers.
Test: Auto: an instructor cannot open the roster of another instructor's session.

**G6. Attendance and progress.**
Do: Add Present and Absent buttons, a remark field and a skill level update for each swimmer, with one Save attendance button.
Test: Auto: attendance and remark save on the booking; the skill level updates on the swimmer; an unassigned instructor is refused.

**G7. Request leave page.**
Do: Build the leave form and the leave history table with a Cancel action for pending requests.
Test: Auto: a request saves as pending; end date cannot be before start date; only the owner can cancel it.

**Milestone 5:** Instructor interface complete. Update `architecture.md` and commit.

---

## Phase H: Member (user) interface

**H1. Member dashboard.**
Do: Show stat cards (upcoming classes, classes left, attendance, outstanding) and the upcoming classes table and announcements.
Test: Auto: the numbers cover only this member's swimmers.

**H2. My swimmers page.**
Do: Show one card per swimmer (name, age, level, Edit, Book class buttons) and an Add swimmer form (name, date of birth, skill level, emergency contact).
Test: Auto: a member can add and edit swimmers; they cannot see or edit another member's swimmers.

**H3. Booking step 1: select package.**
Do: In the wizard layout, show the three package cards with price and benefits and a Continue button. Remember the chosen swimmer and package between steps.
Test: Look: matches the Figma select package screen. Auto: continuing without a package is refused.

**H4. Booking step 2: choose sessions.**
Do: Show filters (swimmer, pool, date, time) and a table of available sessions with instructor, seats left and Select or Remove. Show the "no instructor available" banner when the table is empty. Show Join waitlist for full sessions as a button (the waitlist logic comes later).
Test: Look: matches the Figma choose sessions screen. Auto: only sessions with an instructor are listed; the number selected cannot exceed the package's classes.

**H5. Booking step 3: payment and confirm.**
Do: Show the booking summary, the pay now or pay later option and a payment method field. Save a booking and a payment record with the chosen status, then show a confirmation page.
Test: Auto: confirming creates bookings only for the member's own swimmer; pay later creates a "Pay later" payment.

**H6. My schedule page.**
Do: Show upcoming, past and cancelled tabs, a Reschedule and Cancel action per class, and the one-day banner. Add Download and Print buttons (print uses the browser print style).
Test: Look: matches the Figma my schedule screen. Auto: the member only sees their own swimmers' classes.

**H7. Reschedule and cancel screens.**
Do: Build a simple page to request another slot and a confirmation step for cancel. Save a reschedule request as pending; cancel changes the booking status.
Test: Auto: cancel changes the status; a reschedule request is saved as pending. (The one-day rule is enforced in the next plan.)

**H8. Progress and attendance page.**
Do: Show a swimmer switcher chip, stat cards, the level steps bar and the attendance history table.
Test: Auto: switching swimmers shows only that swimmer's data and only for swimmers on this account.

**H9. Payments page.**
Do: Show stat cards and the payment history with Receipt and Pay now actions (Pay now only changes the status for now).
Test: Auto: the totals match the member's own payments.

**Milestone 6:** Member interface complete. Update `architecture.md` and commit.

---

## Phase I: Quality and finishing

**I1. Flash messages.**
Do: Show a clear success or error message after every save, delete and approval.
Test: Look: do one action on each role's dashboard and see the message.

**I2. Error pages.**
Do: Create friendly 403, 404, 419 (expired page) and 500 pages in the guest or app layout.
Test: Look: open a forbidden, a missing and an expired page.

**I3. Empty states.**
Do: Make sure every table and list shows a helpful message and a next-step button when there is no data.
Test: Look: empty the database and open every page without errors.

**I4. Confirmation dialogs.**
Do: Use the same Alpine confirmation dialog for every destructive action (delete, cancel, reject).
Test: Look: each destructive button asks first and does nothing when cancelled.

**I5. Responsive check.**
Do: Make the sidebar collapse into a menu on phones and tables scroll sideways. Check each layout at phone width.
Test: Look: no page needs sideways scrolling of the whole page at 390 px wide.

**I6. Accessibility check.**
Do: Check labels, keyboard navigation, visible focus, colour contrast and page titles on the login, booking and table pages.
Test: Look: the booking flow can be completed with the keyboard only.

**I7. Authorization matrix test.**
Do: Write one test file that tries every role against every route group and every page that shows another person's data.
Test: Auto: each forbidden combination returns forbidden or not found; each allowed one works.

**I8. One-admin test.**
Do: Write tests that confirm: sign-up cannot create an admin; no screen offers the admin role; the admin cannot be deleted or deactivated; the database guard rejects a second admin.
Test: Auto: all pass.

**I9. Full walkthrough.**
Do: Walk through each role's main journey in the browser: admin creates a session; instructor sets availability and marks attendance; member signs up, is approved, logs in with OTP, adds a swimmer and books a class.
Test: Look: every step works without errors. Write the result in `architecture.md`.

**Milestone 7 (final for this plan):** Full test suite and Pint pass, `architecture.md` is up to date, commit and tag the release.

---

## Out of scope for this plan (next plan)

These are shown on screen but not fully built yet:

- Conflict checking for instructor, pool and time when a session is saved.
- Capacity limits, waitlist joining and promotion, and the one-day reschedule and cancel rule.
- Sending real notifications and class reminders; email delivery beyond OTP and verification.
- Excel and PDF export of reports, and receipt generation.
- Real online payment.
- Multi-language, SMS OTP, mobile app.

## Quick reference: pages checklist

| Area | Pages |
|---|---|
| Guest | Login, Sign-up, Verify email, Pending approval, OTP, Forgot password, Reset password |
| Shared | Profile, Notifications and announcements |
| Admin | Dashboard, Users, Instructors, Class setup, Class sessions, Bookings, Payments, Announcements, Reports |
| Instructor | Dashboard, Set availability, My schedule, Class roster and attendance, Request leave |
| Member | Dashboard, My swimmers, Select package, Choose sessions, Payment and confirmation, My schedule, Reschedule and cancel, Progress, Payments |
