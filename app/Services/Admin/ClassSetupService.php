<?php

namespace App\Services\Admin;

use App\Models\Package;
use App\Models\Pool;
use App\Models\SkillLevel;
use Illuminate\Database\Eloquent\Collection;

/**
 * Class setup (F7, F8): lists skill levels, pools, and packages with their fee, classes and
 * difficulty, and adds and edits skill levels and pools (packages: PackageService).
 */
class ClassSetupService
{
    public function skillLevels(): Collection
    {
        return SkillLevel::orderBy('id')->get();
    }

    public function pools(): Collection
    {
        return Pool::orderBy('name')->get();
    }

    public function packages(): Collection
    {
        return Package::with('skillLevel')->orderBy('name')->get();
    }

    /** @param  array{name: string, description?: ?string}  $data */
    public function saveSkillLevel(SkillLevel $level, array $data): SkillLevel
    {
        $level->fill($data)->save();

        return $level;
    }

    /** @param  array{name: string, lane_count: int}  $data */
    public function savePool(Pool $pool, array $data): Pool
    {
        $pool->fill($data)->save();

        return $pool;
    }
}
