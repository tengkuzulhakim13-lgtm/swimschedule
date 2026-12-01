<?php

/*
| Navigation per role (implementation plan B12). This is the only place
| the links are listed; <x-role-sidebar> and <x-wizard-topbar> render them.
|
| Each item: label, path (URL path from web-design-document.md section 7),
| optional "match" (path patterns that mark it active; default: the path
| itself and everything below it), optional "topbar" (also shown in the
| booking wizard top bar), "icon" (an <x-icon> name) and optional "group"
| (a small heading in the sidebar; items without one sit under the previous
| heading). Items with "account" => true (Profile) are shown in the account
| block at the bottom of the sidebar, next to Log out.
|
| UX pass: labels match the page titles ("My swimmers", "Book a class",
| "Notifications") and the admin links are grouped.
|
| Paths are used instead of route names because the pages are built in
| later phases; switch to route names once every route exists.
*/

return [

    'admin' => [
        'label' => 'Admin',
        'items' => [
            ['label' => 'Dashboard', 'path' => 'admin', 'match' => ['admin'], 'icon' => 'home', 'group' => 'Overview'],
            ['label' => 'Reports', 'path' => 'admin/reports', 'icon' => 'chart'],
            ['label' => 'User management', 'path' => 'admin/users', 'icon' => 'users', 'group' => 'People'],
            ['label' => 'Instructors', 'path' => 'admin/instructors', 'icon' => 'badge'],
            ['label' => 'Class setup', 'path' => 'admin/class-setup', 'icon' => 'sliders', 'group' => 'Classes'],
            ['label' => 'Class sessions', 'path' => 'admin/sessions', 'icon' => 'calendar'],
            ['label' => 'Bookings', 'path' => 'admin/bookings', 'icon' => 'clipboard'],
            ['label' => 'Public holidays', 'path' => 'admin/holidays', 'icon' => 'calendar-star'],
            ['label' => 'Payments', 'path' => 'admin/payments', 'icon' => 'wallet', 'group' => 'Money'],
            ['label' => 'Payment details', 'path' => 'admin/payment-settings', 'icon' => 'bank'],
            ['label' => 'Announcements', 'path' => 'admin/announcements', 'icon' => 'megaphone', 'group' => 'Club'],
            ['label' => 'Profile', 'path' => 'profile', 'icon' => 'user', 'account' => true],
        ],
    ],

    'instructor' => [
        'label' => 'Instructor',
        'items' => [
            ['label' => 'Dashboard', 'path' => 'instructor', 'match' => ['instructor'], 'icon' => 'home'],
            ['label' => 'Set availability', 'path' => 'instructor/availability', 'icon' => 'calendar-clock'],
            ['label' => 'My schedule', 'path' => 'instructor/schedule', 'icon' => 'calendar'],
            ['label' => 'Class roster', 'path' => 'instructor/roster', 'icon' => 'list-check'],
            ['label' => 'Request leave', 'path' => 'instructor/leave', 'icon' => 'plane'],
            ['label' => 'Notifications', 'path' => 'notifications', 'icon' => 'bell'],
            ['label' => 'Profile', 'path' => 'profile', 'icon' => 'user', 'account' => true],
        ],
    ],

    'member' => [
        'label' => 'User',
        'items' => [
            ['label' => 'Dashboard', 'path' => 'user', 'match' => ['user'], 'topbar' => true, 'icon' => 'home'],
            ['label' => 'My swimmers', 'path' => 'user/swimmers', 'icon' => 'swimmer'],
            ['label' => 'Book a class', 'path' => 'user/book/package', 'match' => ['user/book/*'], 'topbar' => true, 'icon' => 'calendar-plus'],
            ['label' => 'My schedule', 'path' => 'user/schedule', 'topbar' => true, 'icon' => 'calendar'],
            ['label' => 'Payments', 'path' => 'user/payments', 'topbar' => true, 'icon' => 'wallet'],
            ['label' => 'Progress', 'path' => 'user/progress', 'icon' => 'trending-up'],
            ['label' => 'Certificates', 'path' => 'user/certificates', 'icon' => 'award'],
            ['label' => 'Notifications', 'path' => 'notifications', 'icon' => 'bell'],
            ['label' => 'Profile', 'path' => 'profile', 'icon' => 'user', 'account' => true],
        ],
    ],

];
