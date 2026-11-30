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

**Reminders from the design:** one admin only (seeded, never created in the app); three roles (`admin`, `instructor`, `member`); a member account manages several swimmers; OTP is valid for 60 seconds. OTP, verification and reminders go through **Telegram** (not email), connected in Phase J (until then, messages go to a local-only dev inbox). Payment is a **manual bank transfer** with no payment gateway. Malaysia public holidays come from a public holidays API (synced in Phase J) and are marked on the calendars.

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
Do: Create a month calendar component (days with small slot labels) and a week grid component (days across, time rows down). Both can mark days as public holidays when given a list of holidays (a small label with the holiday name).
Test: Look: matches the Figma availability calendar and the schedule grid. Auto: a day passed as a holiday shows its name.

**Milestone 1:** A1 to B14 done. Style guide shows all components. Run the test suite and Pint, update `architecture.md`, commit.

---

## Phase C: Database and sample data

Goal: the schema from `architecture.md` exists, and sample data fills every screen.

**C1. Prepare the users table.**
Do: Extend the default users table to match `architecture.md` (username, phone, Telegram chat ID and linked time, role, status). Create the role and status values as PHP enums.
Test: Auto: the migration runs on a fresh database; a test confirms the columns and that the role cannot be an unknown value.

**C2. Role profile tables.**
Do: Create the admins, instructors and members tables and their models, each linked to one user.
Test: Auto: a user can reach its profile through the relationship for each role.

**C3. Reference tables.**
Do: Create skill levels, pools and packages with models and factories. A package has a fee, a number of classes (default 10) and a skill level (its difficulty).
Test: Auto: migrations run; unique names are enforced (a duplicate name is rejected).

**C4. Instructor tables.**
Do: Create certifications, availabilities and leave requests.
Test: Auto: an instructor has many of each; the models load them.

**C5. Class sessions table.**
Do: Create class sessions with the indexes listed in `architecture.md`.
Test: Auto: a session belongs to an instructor, pool, skill level and the admin; end time must be after start time.

**C6. Swimmers, enrolments, bookings, waitlist, payments, reschedule requests and certificates.**
Do: Create these tables with the unique rules (one booking and one waitlist entry per swimmer per session; one payment and one certificate per enrolment). Bookings belong to an enrolment and have a `test_result` column; payments belong to an enrolment; certificates are `swimmer_certificates` (a copy of the name, level and package name, and the issue date). Payments include the proof columns (`proof_path`, `proof_uploaded_at`, `admin_note`) and the `pending_verification` status.
Test: Auto: a duplicate booking for the same swimmer and session is rejected; a member has many swimmers; a second payment or a second certificate for the same enrolment is rejected.

**C7. Announcements, notifications, login OTP, Telegram link token, payment settings and public holiday tables.**
Do: Create the announcements table, Laravel's notifications table, the login OTP table, the Telegram link tokens table, the one-row payment settings table and the public holidays table.
Test: Auto: migrations run; the full schema matches `architecture.md` column by column.

**C8. Seed the single admin.**
Do: Create a seeder that makes the one admin user and admin profile from the `.env` values.
Test: Auto: after seeding there is exactly one admin; running the seeder again does not create a second one.

**C9. Guard against a second admin.**
Do: Add the database guard and an application check so that no second admin can exist (see the "Single admin rule" in `architecture.md`).
Test: Auto: trying to save a second admin fails.

**C10. Seed sample data.**
Do: Create seeders for skill levels, pools, packages (each 10 classes, one per difficulty level), 3 instructors with certifications and availability, 5 members with 1 to 2 swimmers each, 20 class sessions over the next two weeks, and a spread of enrolments, bookings, payments (one per enrolment), waitlist entries and announcements, including one finished enrolment with a passed final test and its certificate. Also add one payment settings row with placeholder bank details (the admin replaces them later) and a few sample Malaysia public holidays.
Test: Auto: the fresh migrate-and-seed command runs without errors. Look: a database viewer shows rows in every table.

**Milestone 2:** Schema and sample data done. Update `architecture.md` and commit.

---

## Phase D: Authentication screens

**D1. Login page.**
Do: Build the login page in the guest layout: username or email, password, role is **not** asked (the account already has a role). Show a link to sign up.
Test: Look: matches the Figma login. Auto: a wrong password shows an error and does not log in.

**D2. Sign-up page.**
Do: Build the sign-up page: first name, last name, email, phone, role (**only Instructor or User**), password and confirm password, with the password rule shown. New accounts start as pending. After sign-up the user goes to the Link Telegram page (D3).
Test: Auto: sign-up works for Instructor and User, then redirects to the Link Telegram page; submitting the role admin is rejected; a weak password is rejected.

**D3. Link Telegram page and local dev inbox.**
Do: After sign-up, show a page with a Link Telegram button and the link status. All OTP, link and reminder messages are sent through a message sender interface. For now use a local-only dev inbox at `/dev/messages` that shows the messages (kept in the cache for a few minutes, never written to the log), and a local-only "Simulate link" button that marks the account as linked. The real bot comes in Phase J.
Test: Auto: the simulated link sets the linked time; a user without a linked Telegram is told to link before logging in; `/dev/messages` is "not found" in production.
Look: sign up locally and see the Link Telegram page.

**D4. Pending approval page.**
Do: If Telegram is linked but the admin has not approved the account, logging in shows a clear "waiting for approval" page instead of a dashboard. Inactive accounts see a "your account is inactive" page.
Test: Auto: a pending and an inactive user are each blocked from every dashboard and see the right page.

**D5. OTP page.**
Do: After a correct password, send a 6-digit code to the user's Telegram chat (through the message sender, so the dev inbox until Phase J) and show the OTP page: six boxes, a visible 60-second countdown, a Verify button and a Resend link. Store only a hash of the code. A code works once.
Test: Auto: a correct code logs the user in; a wrong code does not; a code older than 60 seconds is rejected; a used code cannot be used again; too many wrong tries lock the attempt.

**D6. Resend OTP rules.**
Do: Limit how often a new code can be requested.
Test: Auto: requesting codes too quickly is refused with a message.

**D7. Forgot and reset password pages.**
Do: Build the two pages from the Figma reset screen: request a reset code (sent to the user's linked Telegram chat through the message sender), then set a new password.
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
Do: Add and edit forms for skill levels, pools and packages (fee, number of classes with default 10, and the difficulty chosen from the skill levels).
Test: Auto: each can be created and edited; duplicate names are rejected; a fee cannot be negative; the number of classes must be at least 1.

**F9. Class sessions list.**
Do: Show the scheduled sessions table with a status badge and Edit and Cancel actions, plus a banner area for conflict messages.
Test: Look: matches the Figma class sessions screen. Auto: cancelling a session changes its status and keeps the row.

**F10. Create and edit class session form.**
Do: Build the form: skill level, instructor, pool, date, start time, end time, capacity. Save the data with basic validation (required fields, end after start, capacity above zero). Show the conflict banner component with a placeholder message, ready for the later conflict check. If the chosen date is a public holiday, show a warning banner (the session can still be saved).
Test: Auto: a valid session saves with the admin as creator; invalid input shows errors; a date on a seeded holiday shows the warning and still saves. Look: the banner appears in the right place.

**F11. Bookings page.**
Do: Show three tables on one page with filter chips: all bookings, reschedule requests, waitlist.
Test: Look: matches the Figma bookings screen. Auto: each tab shows only its own data.

**F12. Booking actions.**
Do: Add edit and cancel for bookings, and approve and reject for reschedule requests.
Test: Auto: cancelling sets the booking status to cancelled; approving or rejecting a request updates its status.

**F13. Payments page.**
Do: Show four stat cards and a payment table with search and status chips, including a Pending chip for payments waiting for the admin's check.
Test: Look: matches the Figma payments screen. Auto: the totals equal the sum of the seeded payments.

**F14. Record payment and check proofs.**
Do: Add a form to record or edit a payment (amount, method, status, date). For a Pending payment, show the uploaded proof (opened through a protected route) with Mark as paid and Reject (with a note) buttons.
Test: Auto: saving updates the status shown in the table; Mark as paid sets `paid` and the paid time; Reject sets `unpaid` and keeps the note; only the admin can do these; the proof file cannot be reached by a direct URL.

**F15. Announcements page.**
Do: Build the create form and the published list with edit and delete.
Test: Auto: a new announcement appears for the chosen audience only.

**F16. Reports page (read-only).**
Do: Build the filter chips, four stat cards, a bookings-per-week bar chart, an instructor workload list and an attendance summary table from the database.
Test: Look: matches the Figma reports screen. Auto: the totals match the seeded data. (Export buttons are shown but disabled for now.)

**F17. Payment details page.**
Do: Build `/admin/payment-settings`: a form for account name, bank name, account number, optional instructions and a QR image upload (jpg or png, at most 2 MB), with a preview of what members will see. Also add the sidebar link in config/navigation.php (admin link "Payment details", path `/admin/payment-settings`).
Test: Auto: only the admin can open and save it; the QR is checked by type and size; saving updates the single row and never creates a second one. Look: the preview shows the details and the QR.

**F18. Public holidays page.**
Do: Build `/admin/holidays`: a table of the stored holidays with a year filter and a Sync button that is disabled for now (it is connected in J7). Also add the sidebar link in config/navigation.php (admin link "Public holidays", path `/admin/holidays`).
Test: Auto: the table lists the seeded holidays for the chosen year in date order; only the admin can open it.

**Milestone 4:** Admin interface complete. Update `architecture.md` and commit.

---

## Phase G: Instructor interface

**G1. Instructor dashboard.**
Do: Show stat cards, the upcoming classes table and the alerts and announcements panel.
Test: Auto: the instructor sees only their own classes.

**G2. Set availability page.**
Do: Show the month calendar with the instructor's slots and the add-availability form (date, class type, time slot, quota). Public holidays are marked on the calendar.
Test: Look: matches the Figma set availability screen. Auto: a seeded holiday date shows its name on the calendar.

**G3. Save, edit and delete availability.**
Do: Make the form save a slot, and allow editing and deleting existing slots.
Test: Auto: a slot saves for the signed-in instructor; end must be after start; another instructor's slot cannot be edited.

**G4. My schedule page.**
Do: Show the week grid of the instructor's own sessions, with Week, Month and List chips. Holidays are marked in the Month view and in the week header.
Test: Look: matches the Figma schedule. Auto: only the signed-in instructor's sessions appear.

**G5. Class roster page.**
Do: Let the instructor pick one of their sessions and see the booked swimmers, each with the class number (for example Class 4 of 10) and a Final test tag on the swimmer's last class.
Test: Auto: an instructor cannot open the roster of another instructor's session; the Final test tag appears only on the enrolment's last class.

**G6. Attendance and progress.**
Do: Add Present and Absent buttons, a remark field and a skill level update for each swimmer, with one Save attendance button. On a swimmer's final test class, also show Pass and Not passed. Pass is enabled only when the swimmer is Present and was Present in all the package's classes; ticking it completes the enrolment and creates the certificate.
Test: Auto: attendance and remark save on the booking; the skill level updates on the swimmer; an unassigned instructor is refused; Pass is refused if any class was missed or the test class is absent; passing creates exactly one certificate with the swimmer's name, the date and the package's difficulty; passing twice creates no second certificate.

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
Do: In the wizard layout, show the three package cards with price, number of classes (10) and difficulty, and a Continue button. Remember the chosen swimmer and package between steps.
Test: Look: matches the Figma select package screen. Auto: continuing without a package is refused.

**H4. Booking step 2: choose sessions.**
Do: Show filters (swimmer, pool, date, time) and a table of available sessions with instructor, seats left and Select or Remove. Show the "no instructor available" banner when the table is empty. Show Join waitlist for full sessions as a button (the waitlist logic comes later). A session date that is a public holiday shows a small holiday label. The member can choose up to the package's number of classes now and book the rest later (H11); the last class by date is the final test.
Test: Look: matches the Figma choose sessions screen. Auto: only sessions with an instructor are listed; the number selected cannot exceed the package's classes.

**H5. Booking step 3: payment and confirm.**
Do: Show the booking summary and the pay now or pay later option. Save the enrolment, the chosen bookings and one payment for the whole package with the chosen status, then show a confirmation page. Pay now saves the payment as unpaid and sends the member to the bank transfer page (H10).
Test: Auto: confirming creates bookings only for the member's own swimmer; pay later creates a "Pay later" payment; exactly one payment is created per package.

**H6. My schedule page.**
Do: Show upcoming, past and cancelled tabs, a Reschedule and Cancel action per class, and the one-day banner. Add Download and Print buttons (print uses the browser print style).
Test: Look: matches the Figma my schedule screen. Auto: the member only sees their own swimmers' classes.

**H7. Reschedule and cancel screens.**
Do: Build a simple page to request another slot and a confirmation step for cancel. Save a reschedule request as pending; cancel changes the booking status.
Test: Auto: cancel changes the status; a reschedule request is saved as pending. (The one-day rule is enforced in the next plan.)

**H8. Progress and attendance page.**
Do: Show a swimmer switcher chip, stat cards, the level steps bar, the package progress (for example 6 of 10 classes attended, with the final test marked) and the attendance history table.
Test: Auto: switching swimmers shows only that swimmer's data and only for swimmers on this account.

**H9. Payments page.**
Do: Show stat cards and the payment history with Receipt and Pay now actions. Pay now (and Upload again after a rejection) opens the bank transfer page (H10). A payment waiting for the admin shows the Pending badge; a rejected one shows the admin's note.
Test: Auto: the totals match the member's own payments.

**H10. Pay by bank transfer page.**
Do: Build `/user/payments/{payment}/pay`: show the amount, the payment reference (`SS-` plus the payment ID padded to six digits), and the account name, bank, account number and QR image from the payment settings, with an upload form for the proof (jpg, png or pdf, at most 2 MB). Saving stores the file on the private disk, sets the payment to `pending_verification` and shows a "waiting for the admin" message.
Test: Auto: a member can open the page only for their own payment; a valid upload sets Pending and stores the file privately; a wrong file type or a file over 2 MB is refused; a paid payment cannot receive another upload. Look: the bank details and QR are clear on the page.

**H11. Book remaining classes.**
Do: On My schedule (H6), add a Book more classes button for an active enrolment that has fewer classes booked than the package allows. It opens the choose-sessions screen (H4) for that enrolment, with no new payment.
Test: Auto: a member can add classes only to their own swimmer's active enrolment; the bookings that are not cancelled or absent never exceed the package's classes.

**H12. Certificates page.**
Do: Build `/user/certificates` (the certificates of the member's swimmers) and `/user/certificates/{certificate}`: a printable certificate page showing the swimmer's name, the date and the difficulty, plus the package name and the certificate number (`SS-C-` and six digits), with a Print or Save as PDF button (browser print and a print-only stylesheet). Also add the sidebar link in config/navigation.php (member link "Certificates", path `/user/certificates`).
Test: Auto: a member can open only certificates of their own swimmers; the page shows the stored name, date and level. Look: it prints on one A4 landscape page.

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
Do: Walk through each role's main journey in the browser: admin creates a session; instructor sets availability and marks attendance; member signs up, links Telegram, is approved, logs in with OTP, adds a swimmer and books a class.
Test: Look: every step works without errors. Write the result in `architecture.md`.

**Milestone 7 (interface complete):** Full test suite and Pint pass, `architecture.md` is up to date, commit and tag the release.

---

## Phase K: Business rules (conflict check, waitlist, one-day rule)

Added 2026-11-30, done before Phase J. These rules were shown on screen but not enforced. Each rule lives in one service in `app/Services/`; seats are never over capacity (the session row is locked).

**K1. Conflict check.**
Do: When a class session is created or edited, refuse it if it overlaps another session that is not cancelled, for the same instructor or the same pool, on the same date (back-to-back is allowed; editing ignores the session itself). Run the check and the save in one transaction that locks the rows checked. Replace the placeholder banner on the sessions page with the real message naming the conflicting session. With the same service, refuse a class that overlaps a class the swimmer already has booked (booking steps 2 and 3, the reschedule request, and booking more classes), not only among the newly chosen classes.
Test: Auto: instructor overlap and pool overlap refused with the conflicting session named; back-to-back allowed; cancelled sessions ignored; an edit does not conflict with itself; a swimmer cannot choose a class that overlaps one already booked.

**K2. Waitlist.** (Plan mode first; ask before adding any column.)
Do: A member can Join the waitlist of a full class for their own swimmer (one entry per swimmer per class, position shown) and Leave it. When a seat is freed (member cancel, admin cancel, an approved reschedule that frees a seat), the first waiting swimmer who can take it is booked automatically in the same transaction (the session row locked, never over capacity), the entry is removed and the member is told in the app and on Telegram (text never logged); entries that cannot be promoted are skipped and kept. The admin's Waitlist tab shows the positions.
Test: Auto: join, leave, one entry per swimmer, another member's entry 403, promotion order and skipping, promotion inside the same transaction, capacity never exceeded.

**K3. One-day rule.**
Do: A member can reschedule or cancel a class only if it starts at least `config('swimschedule.change_notice_hours')` (default 24) hours from now; the check lives only in `RescheduleService::ensureCanChange()` and the refusal names the cut-off time. The admin is exempt. My schedule's banner and the Reschedule and Cancel buttons show "Too late to change" once the cut-off has passed.
Test: Auto: just inside and just outside 24 hours, for reschedule and cancel; the admin can still cancel.

**K4. Tests and walkthrough.**
Do: Complete the feature tests for K1–K3 and add any new routes to the authorization matrix rules. Rerun the I9 browser walkthrough, extended with: a conflicting session is refused, a full class is joined on the waitlist, a cancellation promotes the swimmer, and a late cancel is refused.
Test: Auto: full suite passes, including the authorization matrix. Look: the extended walkthrough passes; record it in `architecture.md`.

**Milestone 7b (business rules complete):** Full test suite and Pint pass, `architecture.md` is up to date, commit and tag `v0.8-rules-complete`.

---

## Phase J: Integrations (Telegram and public holidays)

Do this after the interface (Phases B to I) and the business rules (Phase K). It needs a Telegram bot token (BotFather) and a tunnel (ngrok or Cloudflare Tunnel) so Telegram can reach your computer (webhook only). The holidays API needs no key. Automated tests never call the real services; they use fakes.

**J1. Telegram configuration and message sending.**
Do: Add the bot token and webhook secret to `.env` and `config/services.php`. Build the Telegram sender behind the message sender interface and choose it through configuration (Telegram in production, dev inbox locally).
Test: Auto: with the HTTP client faked, sending a message calls Telegram with the right chat ID and text; the token never appears in the log. Look: send a test message to your own Telegram chat.

**J2. Telegram webhook and link flow.**
Do: Add the inbound webhook route (no CSRF, rate limited) that checks Telegram's secret-token header, reads `/start <token>`, and links the chat ID to the account. Link tokens are stored hashed, short-lived and single use.
Test: Auto: a valid token links the chat and sets the linked time; an expired, used or unknown token does not; a wrong or missing secret returns 403 and changes nothing.

**J3. Real Link Telegram page.**
Do: Replace the "Simulate link" button with the real deep link (`t.me/<bot>?start=<token>`) and show the linked status when the page is refreshed. Remove the simulate button outside local use.
Test: Auto: the page shows a fresh link and creates a hashed token. Look: tap the link, press Start in Telegram, and see the account become linked.

**J4. OTP and reset codes over Telegram.**
Do: Switch OTP and reset-code messages to the Telegram sender. If sending fails, show a clear message and allow a resend.
Test: Auto: the OTP is sent to the user's chat; the 60-second expiry and single use still hold; a failed send shows the message. Look: log in and receive the code in Telegram.

**J5. Class reminders.**
Do: Add a scheduled job that sends each member and instructor a reminder about their class the day before, to their linked chat.
Test: Auto: with the clock faked, a reminder is sent once per class and not sent to unlinked users.

**J6. Public holidays API service.**
Do: First check the live Malaysia Holiday API (<https://malaysia-holiday.dydxsoft.my/api/v1/holidays?year=2026>): the response fields, and that `SGR` and next year are present. Add the base URL and `HOLIDAY_STATE_CODE=SGR` to `.env` and `config/services.php`. Build `HolidayService` to fetch one year and return plain data (date, name, whether it may change), keeping only holidays whose `state_codes` include the club's state code. If the site is down or has no Selangor data, ask before switching to Nager.Date (nationwide only).
Test: Auto: with the HTTP client faked, a year's holidays are parsed; a holiday for another state (for example only `NSN`) is dropped and one that includes `SGR` is kept; an error response gives a clear failure and no exception reaches a page.

**J7. Holiday sync.**
Do: Add `php artisan holidays:sync` (current and next year) that saves holidays into `public_holidays` without duplicates, schedule it once a year, and connect the Sync button on `/admin/holidays` with a result message. A failed sync keeps the existing rows.
Test: Auto: syncing twice creates no duplicates; a failed sync keeps the old rows and shows an error message; a holiday the API no longer lists is removed for the synced year; a Negeri Sembilan-only holiday is never stored. Look: after a real sync, the holidays appear on the availability calendar.

**J8. Payment messages over Telegram.**
Do: Send the member a Telegram message when the admin marks a payment Paid or rejects it (with the note), send the admin a message when a member uploads a proof, and send the member a message when their swimmer's certificate is ready. Messages never contain bank details or file names.
Test: Auto: each event sends one message to the right linked chat; users without a linked chat get none and nothing fails.

**J9. End-to-end check.**
Do: With the tunnel running: sign up, link Telegram, be approved, log in with the OTP from Telegram, book a class, pay by bank transfer (upload a proof), and see the admin mark it Paid and the member get the Telegram message. Check that a public holiday is marked on the calendars.
Test: Look: every step works without errors. Record the result and the tunnel setup in `architecture.md`.

**Milestone 8 (integrations complete):** Full test suite and Pint pass, `architecture.md` is up to date (external services section and build status), commit and tag the release.

---

## Out of scope for this plan (next plan)

These are shown on screen but not fully built yet:

- Telegram messages beyond OTP, link, reset codes and class reminders (booking confirmations and schedule-change alerts can be added after Phase J).
- Excel and PDF export of reports, and receipt generation.
- An online payment gateway (for example CHIP), automatic bank matching, refunds and recurring billing.
- A downloadable certificate PDF, certificate verification by number, and retake rules for a failed test.
- Multi-language, SMS OTP, email as a fallback channel, mobile app.

## Quick reference: pages checklist

| Area | Pages |
|---|---|
| Guest | Login, Sign-up, Link Telegram, Pending approval, OTP, Forgot password, Reset password |
| Shared | Profile, Notifications and announcements |
| Admin | Dashboard, Users, Instructors, Class setup, Class sessions, Bookings, Payments, Payment details, Public holidays, Announcements, Reports |
| Instructor | Dashboard, Set availability, My schedule, Class roster and attendance, Request leave |
| Member | Dashboard, My swimmers, Select package, Choose sessions, Payment and confirmation, My schedule, Reschedule and cancel, Progress, Payments, Pay by bank transfer, Certificates |
| Inbound (not pages) | Telegram webhook |
