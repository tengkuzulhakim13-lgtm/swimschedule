<?php

namespace App\Services\Profile;

/**
 * The profile tables keep one full_name; the profile form shows first and last name
 * (Figma 08). The split is at the first space, so splitting and joining give back the
 * same name (for example "Nur Aisha binti Ahmad" -> "Nur" + "Aisha binti Ahmad").
 */
final class PersonName
{
    /** @return array{0: string, 1: string} first name, last name */
    public static function split(?string $fullName): array
    {
        $parts = preg_split('/\s+/', trim((string) $fullName), 2);

        return [$parts[0] ?? '', $parts[1] ?? ''];
    }

    public static function join(string $first, ?string $last): string
    {
        return trim(trim($first).' '.trim((string) $last));
    }
}
