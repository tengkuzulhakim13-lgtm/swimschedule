<?php

namespace App\Enums;

/** Colour family of a status badge: a light tint background with matching text. */
enum BadgeTone: string
{
    case Success = 'success';
    case Warning = 'warning';
    case Danger = 'danger';

    public function classes(): string
    {
        return match ($this) {
            self::Success => 'bg-success-soft text-success',
            self::Warning => 'bg-warning-soft text-warning',
            self::Danger => 'bg-danger-soft text-danger',
        };
    }
}
