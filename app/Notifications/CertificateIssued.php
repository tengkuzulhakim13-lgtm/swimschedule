<?php

namespace App\Notifications;

use App\Models\SwimmerCertificate;

/** A swimmer passed the final test and their certificate was issued (G6). */
class CertificateIssued extends MemberMessage
{
    public function __construct(private readonly SwimmerCertificate $certificate) {}

    public function title(): string
    {
        return 'Certificate issued';
    }

    public function message(): string
    {
        return sprintf(
            'Congratulations! %s passed the %s final test (%s). Certificate %s was issued on %s.',
            $this->certificate->swimmer_name,
            $this->certificate->level_name,
            $this->certificate->package_name,
            $this->certificate->number(),
            $this->certificate->issued_on->format('j M Y'),
        );
    }

    protected function extra(): array
    {
        return ['swimmer_certificate_id' => $this->certificate->id];
    }
}
