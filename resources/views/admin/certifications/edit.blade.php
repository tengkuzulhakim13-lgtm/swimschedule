{{-- Edit (renew) one certification (F6). --}}
<x-layouts::app title="Edit certification" :subtitle="$certification->instructor->full_name" current-path="admin/instructors">
    @include('admin.certifications.partials.form', [
        'action' => route('admin.certifications.update', $certification),
        'method' => 'PUT',
        'submit' => 'Save certification',
        'instructorId' => $certification->instructor_id,
    ])
</x-layouts::app>
