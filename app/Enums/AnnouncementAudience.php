<?php

namespace App\Enums;

/** Values of announcements.audience. "Members" are shown as "Users" in the interface. */
enum AnnouncementAudience: string
{
    case All = 'all';
    case Instructors = 'instructors';
    case Members = 'members';

    public function label(): string
    {
        return match ($this) {
            self::All => 'All users',
            self::Instructors => 'Instructors',
            self::Members => 'Users',
        };
    }

    /** @return array<string, string> value => label, for a select */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $audience) {
            $options[$audience->value] = $audience->label();
        }

        return $options;
    }
}
