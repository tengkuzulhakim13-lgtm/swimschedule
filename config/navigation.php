<?php

/*
| Navigation per role (implementation plan B12). This is the only place
| the links are listed; <x-role-sidebar> and <x-wizard-topbar> render them.
|
| Each item: label, path (URL path from web-design-document.md section 7),
| optional "match" (path patterns that mark it active; default: the path
| itself and everything below it) and optional "topbar" (also shown in the
| booking wizard top bar).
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
            ['label' => 'Payments', 'path' => 'admin/payments'],
            ['label' => 'Payment details', 'path' => 'admin/payment-settings'],
            ['label' => 'Announcements', 'path' => 'admin/announcements'],
            ['label' => 'Reports', 'path' => 'admin/reports'],
            ['label' => 'Public holidays', 'path' => 'admin/holidays'],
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
        'label' => 'User',
        'items' => [
            ['label' => 'Dashboard', 'path' => 'user', 'match' => ['user'], 'topbar' => true],
            ['label' => 'Swimmers', 'path' => 'user/swimmers'],
            ['label' => 'Book class', 'path' => 'user/book/package', 'match' => ['user/book/*'], 'topbar' => true],
            ['label' => 'My schedule', 'path' => 'user/schedule', 'topbar' => true],
            ['label' => 'Payments', 'path' => 'user/payments', 'topbar' => true],
            ['label' => 'Progress', 'path' => 'user/progress'],
            ['label' => 'Certificates', 'path' => 'user/certificates'],
            ['label' => 'Announcements', 'path' => 'notifications'],
            ['label' => 'Profile', 'path' => 'profile'],
        ],
    ],

];
