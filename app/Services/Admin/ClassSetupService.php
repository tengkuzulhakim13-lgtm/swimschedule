<?php

namespace App\Services\Admin;

use App\Models\Package;
use App\Models\Pool;
use App\Models\SkillLevel;
use Illuminate\Database\Eloquent\Collection;

/** The class setup page (F7): skill levels, pools, and packages with their fee, classes and difficulty. */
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
}
