<?php

namespace App\Services\Admin;

use App\Exceptions\PackageClassCountLocked;
use App\Models\Package;

/**
 * Adds and edits packages (F8). Enrolments do not store their own number of classes: they
 * read it from the package. So once a package has enrolments its number of classes is
 * locked; the admin creates a new package for a different course length. The name, fee
 * and difficulty can still change.
 */
class PackageService
{
    /** @param  array{name: string, fee: string, total_classes: int, skill_level_id: int}  $data */
    public function create(array $data): Package
    {
        return Package::create($data);
    }

    /**
     * @param  array{name: string, fee: string, total_classes: int, skill_level_id: int}  $data
     *
     * @throws PackageClassCountLocked
     */
    public function update(Package $package, array $data): void
    {
        if ((int) $data['total_classes'] !== $package->total_classes && $this->classCountLocked($package)) {
            throw new PackageClassCountLocked;
        }

        $package->update($data);
    }

    public function classCountLocked(Package $package): bool
    {
        return $package->exists && $package->enrolments()->exists();
    }
}
