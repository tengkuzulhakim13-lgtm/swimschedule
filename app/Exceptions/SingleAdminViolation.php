<?php

namespace App\Exceptions;

use DomainException;

/** Thrown when a change would break the one-admin rule (architecture.md, "Single admin rule"). */
class SingleAdminViolation extends DomainException
{
    public static function secondAdmin(): self
    {
        return new self('There is already an admin account. A second admin cannot be created or promoted.');
    }

    public static function adminProtected(string $action): self
    {
        return new self("The admin account cannot be {$action}.");
    }
}
