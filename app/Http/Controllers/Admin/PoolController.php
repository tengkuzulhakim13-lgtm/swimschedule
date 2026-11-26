<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PoolRequest;
use App\Models\Pool;
use App\Services\Admin\ClassSetupService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Add and edit pools on the class setup page (F8). There is no delete. */
class PoolController extends Controller
{
    public function __construct(private readonly ClassSetupService $setup) {}

    public function create(): View
    {
        Gate::authorize('create', Pool::class);

        return view('admin.class-setup.pool-form', ['pool' => new Pool]);
    }

    public function store(PoolRequest $request): RedirectResponse
    {
        $this->setup->savePool(new Pool, $request->validated());

        return redirect()->route('admin.class-setup')->with('status', __('Pool added.'));
    }

    public function edit(Pool $pool): View
    {
        Gate::authorize('update', $pool);

        return view('admin.class-setup.pool-form', ['pool' => $pool]);
    }

    public function update(PoolRequest $request, Pool $pool): RedirectResponse
    {
        $this->setup->savePool($pool, $request->validated());

        return redirect()->route('admin.class-setup')->with('status', __('Pool saved.'));
    }
}
