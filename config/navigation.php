<?php

/*
| Sidebar navigation per role (implementation plan B12). This is the only
| place the sidebar links are listed; <x-role-sidebar> renders them.
|
| Each item: label, path (URL path from web-design-document.md section 7)
| and optional "match" (request()->is() patterns that mark it active;
| default: the path itself and everything below it).
|
| Paths are used instead of route names because the pages are built in
| later phases; switch to route names once every route exists.
*/

return [

    'admin' => [
        'label' => 'Admin',
        'items' => [
            ['label' => 'Dashboard', 'path' => 'admin', 'match' => ['admin']],
            ['label' => 'User management', 'path' => 'admin/users'],
            ['label' => 'Instructors', 'path' => 'admin/instructors'],
            ['label' => 'Class setup', 'path' => 'admin/class-setup'],
            ['label' => 'Class sessions', 'path' => 'admin/sessions'],
            ['label' => 'Bookings', 'path' => 'admin/bookings'],
            ['label' => 'Payments', 'path' => 'admin/payments', 'match' => ['admin/payments', 'admin/payments/*', 'admin/payment-settings']],
            ['label' => 'Announcements', 'path' => 'admin/announcements'],
            ['label' => 'Reports', 'path' => 'admin/reports'],
            ['label' => 'Profile', 'path' => 'profile'],
        ],
    ],

    'instructor' => [
        'label' => 'Instructor',
        'items' => [
            ['label' => 'Dashboard', 'path' => 'instructor', 'match' => ['instructor']],
            ['label' => 'Set availability', 'path' => 'instructor/availability'],
            ['label' => 'My schedule', 'path' => 'instructor/schedule'],
            ['label' => 'Class roster', 'path' => 'instructor/roster'],
            ['label' => 'Request leave', 'path' => 'instructor/leave'],
            ['label' => 'Announcements', 'path' => 'notifications'],
            ['label' => 'Profile', 'path' => 'profile'],
        ],
    ],

    'member' => [
        'label' => 'Parent / Swimmer',
        'items' => [
            ['label' => 'Dashboard', 'path' => 'user', 'match' => ['user']],
            ['label' => 'Swimmers', 'path' => 'user/swimmers'],
            ['label' => 'Book class', 'path' => 'user/book/package', 'match' => ['user/book/*']],
            ['label' => 'My schedule', 'path' => 'user/schedule'],
            ['label' => 'Payments', 'path' => 'user/payments'],
            ['label' => 'Progress', 'path' => 'user/progress'],
            ['label' => 'Announcements', 'path' => 'notifications'],
            ['label' => 'Profile', 'path' => 'profile'],
        ],
    ],

];
