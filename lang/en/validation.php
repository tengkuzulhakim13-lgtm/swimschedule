<?php

/*
 * Friendlier wording for Laravel's default validation messages (UX pass, approved). Only the lines below are
 * replaced; every other rule keeps the framework's message. Form Requests with their own messages() win over
 * these, so business-rule messages (conflicts, the one-day rule, swimmer ownership, ...) are unchanged.
 */
return [
    'required' => 'Please fill in :attribute.',
    'email' => 'Enter an email address like name@example.com.',
    'confirmed' => 'The passwords do not match. Type the same one in both boxes.',
    'unique' => ':Attribute is already used by another account.',
    'numeric' => ':Attribute must be a number.',
    'integer' => ':Attribute must be a whole number.',
    'date' => 'Enter a valid date.',
    'in' => 'That choice is not available. Please choose again.',
    'exists' => 'That choice is not available. Please choose again.',
    'mimes' => 'Choose a file of type :values.',
    'min' => [
        'string' => ':Attribute needs at least :min characters.',
        'numeric' => ':Attribute must be at least :min.',
    ],
    'max' => [
        'string' => ':Attribute can be at most :max characters.',
        'numeric' => ':Attribute can be at most :max.',
        'file' => 'The file is too big. Choose one up to :max KB.',
    ],

    'custom' => [
        'role' => ['required' => 'Choose Instructor or User.'],
        'skill_level_id' => ['required' => 'Choose a skill level.'],
        'pool_id' => ['required' => 'Choose a pool.'],
        'instructor_id' => ['required' => 'Choose an instructor.'],
        'package_id' => ['required' => 'Choose a package.'],
        'method' => ['required' => 'Choose how it was paid.'],
        'status' => ['required' => 'Choose a status.'],
        'proof' => ['required' => 'Choose the screenshot or PDF of your transfer.'],
    ],

    'attributes' => [
        'login' => 'your username or email',
        'first_name' => 'your first name',
        'last_name' => 'your last name',
        'email' => 'your email address',
        'phone' => 'your phone number',
        'password' => 'a password',
        'password_confirmation' => 'the password again',
        'emergency_contact' => 'an emergency contact',
        'name' => 'a name',
        'title' => 'a title',
        'message' => 'a message',
        'reason' => 'a reason',
        'session_date' => 'a date',
        'start_date' => 'a start date',
        'date' => 'a date',
        'start_time' => 'a start time',
        'end_time' => 'an end time',
        'quota' => 'the quota',
        'capacity' => 'the capacity',
        'amount' => 'the amount',
        'paid_on' => 'the date received',
        'total_classes' => 'the number of classes',
        'lane_count' => 'the number of lanes',
        'issued_date' => 'the issue date',
    ],
];
