{{-- Add a certification for one instructor (F6). --}}
<x-layouts::app title="Add certification" :subtitle="$instructor->full_name" current-path="admin/instructors">
    @include('admin.certifications.partials.form', [
        'action' => route('admin.certifications.store', $instructor),
        'method' => 'POST',
        'submit' => 'Add certification',
        'instructorId' => $instructor->id,
        'certification' => null,
    ])
</x-layouts::app>
