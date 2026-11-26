<?php

namespace App\Services\Admin;

use App\Models\Certification;
use App\Models\Instructor;

/** Adds, edits and deletes an instructor's certifications (F6). */
class CertificationService
{
    /** @param  array{name: string, issued_date: string, expiry_date: string}  $data */
    public function create(Instructor $instructor, array $data): Certification
    {
        return $instructor->certifications()->create($data);
    }

    /** @param  array{name: string, issued_date: string, expiry_date: string}  $data */
    public function update(Certification $certification, array $data): void
    {
        $certification->update($data);
    }

    public function delete(Certification $certification): void
    {
        $certification->delete();
    }
}
