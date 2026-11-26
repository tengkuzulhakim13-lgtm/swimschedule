<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CertificationRequest;
use App\Models\Certification;
use App\Models\Instructor;
use App\Services\Admin\CertificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

/** Add, edit and delete an instructor's certifications (F6); back to that instructor's detail panel. */
class CertificationController extends Controller
{
    public function __construct(private readonly CertificationService $certifications) {}

    public function create(Instructor $instructor): View
    {
        Gate::authorize('create', Certification::class);

        return view('admin.certifications.create', ['instructor' => $instructor]);
    }

    public function store(CertificationRequest $request, Instructor $instructor): RedirectResponse
    {
        $this->certifications->create($instructor, $request->validated());

        return $this->backToPanel($instructor->id, __('Certification added.'));
    }

    public function edit(Certification $certification): View
    {
        Gate::authorize('update', $certification);

        return view('admin.certifications.edit', ['certification' => $certification->load('instructor')]);
    }

    public function update(CertificationRequest $request, Certification $certification): RedirectResponse
    {
        $this->certifications->update($certification, $request->validated());

        return $this->backToPanel($certification->instructor_id, __('Certification saved.'));
    }

    public function destroy(Certification $certification): RedirectResponse
    {
        Gate::authorize('delete', $certification);
        $this->certifications->delete($certification);

        return $this->backToPanel($certification->instructor_id, __('Certification deleted.'));
    }

    private function backToPanel(int $instructorId, string $message): RedirectResponse
    {
        return redirect()->route('admin.instructors.index', ['instructor' => $instructorId])->with('status', $message);
    }
}
