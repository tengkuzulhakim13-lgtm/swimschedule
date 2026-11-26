<?php

namespace App\Enums;

/** Account role (users.role). There is exactly one admin account. */
enum Role: string
{
    case Admin = 'admin';
    case Instructor = 'instructor';
    case Member = 'member';
}
