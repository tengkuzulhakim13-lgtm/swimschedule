<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SkillLevelRequest;
use App\Models\SkillLevel;
use App\Services\Admin\ClassSetupService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Add and edit skill levels on the class setup page (F8). There is no delete. */
class SkillLevelController extends Controller
{
    public function __construct(private readonly ClassSetupService $setup) {}

    public function create(): View
    {
        Gate::authorize('create', SkillLevel::class);

        return view('admin.class-setup.skill-level-form', ['skillLevel' => new SkillLevel]);
    }

    public function store(SkillLevelRequest $request): RedirectResponse
    {
        $this->setup->saveSkillLevel(new SkillLevel, $request->validated());

        return redirect()->route('admin.class-setup')->with('status', __('Skill level added.'));
    }

    public function edit(SkillLevel $skillLevel): View
    {
        Gate::authorize('update', $skillLevel);

        return view('admin.class-setup.skill-level-form', ['skillLevel' => $skillLevel]);
    }

    public function update(SkillLevelRequest $request, SkillLevel $skillLevel): RedirectResponse
    {
        $this->setup->saveSkillLevel($skillLevel, $request->validated());

        return redirect()->route('admin.class-setup')->with('status', __('Skill level saved.'));
    }
}
