<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Pool;
use App\Models\SkillLevel;
use App\Services\Admin\ClassSetupService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/** GET /admin/class-setup (Figma A3): skill levels, pools, and packages and fees. */
class ClassSetupController extends Controller
{
    public function __invoke(ClassSetupService $setup): View
    {
        foreach ([SkillLevel::class, Pool::class, Package::class] as $model) {
            Gate::authorize('viewAny', $model);
        }

        return view('admin.class-setup.index', [
            'skillLevels' => $setup->skillLevels(),
            'pools' => $setup->pools(),
            'packages' => $setup->packages(),
        ]);
    }
}
