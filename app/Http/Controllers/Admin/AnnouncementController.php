<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AnnouncementRequest;
use App\Models\Announcement;
use App\Services\Admin\AnnouncementService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Announcements (Figma A8): the create form and the published list; edit and delete. */
class AnnouncementController extends Controller
{
    public function __construct(private readonly AnnouncementService $announcements) {}

    public function index(): View
    {
        Gate::authorize('viewAny', Announcement::class);

        return view('admin.announcements.index', ['announcements' => $this->announcements->published()]);
    }

    public function store(AnnouncementRequest $request): RedirectResponse
    {
        $this->announcements->publish($request->validated(), $request->user()->admin);

        return redirect()->route('admin.announcements.index')->with('status', __('The announcement was published.'));
    }

    public function edit(Announcement $announcement): View
    {
        Gate::authorize('update', $announcement);

        return view('admin.announcements.edit', ['announcement' => $announcement]);
    }

    public function update(AnnouncementRequest $request, Announcement $announcement): RedirectResponse
    {
        $this->announcements->update($announcement, $request->validated());

        return redirect()->route('admin.announcements.index')->with('status', __('The announcement was saved.'));
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        Gate::authorize('delete', $announcement);
        $this->announcements->delete($announcement);

        return redirect()->route('admin.announcements.index')->with('status', __('The announcement was deleted.'));
    }
}
