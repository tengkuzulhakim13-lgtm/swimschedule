<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\PackageClassCountLocked;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PackageRequest;
use App\Models\Package;
use App\Models\SkillLevel;
use App\Services\Admin\PackageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Add and edit packages on the class setup page (F8). There is no delete. */
class PackageController extends Controller
{
    public function __construct(private readonly PackageService $packages) {}

    public function create(): View
    {
        Gate::authorize('create', Package::class);

        return $this->form(new Package(['total_classes' => 10]));
    }

    public function store(PackageRequest $request): RedirectResponse
    {
        $this->packages->create($request->validated());

        return redirect()->route('admin.class-setup')->with('status', __('Package added.'));
    }

    public function edit(Package $package): View
    {
        Gate::authorize('update', $package);

        return $this->form($package);
    }

    public function update(PackageRequest $request, Package $package): RedirectResponse
    {
        try {
            $this->packages->update($package, $request->validated());
        } catch (PackageClassCountLocked) {
            return back()->withInput()->withErrors(['total_classes' => __('This package already has enrolments, so its number of classes cannot change. Create a new package for a different number of classes.')]);
        }

        return redirect()->route('admin.class-setup')->with('status', __('Package saved.'));
    }

    private function form(Package $package): View
    {
        return view('admin.class-setup.package-form', [
            'package' => $package,
            'skillLevels' => SkillLevel::orderBy('id')->pluck('name', 'id')->all(),
            'classCountLocked' => $this->packages->classCountLocked($package),
        ]);
    }
}
