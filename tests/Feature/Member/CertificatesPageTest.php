<?php

namespace Tests\Feature\Member;

use App\Enums\EnrolmentStatus;
use App\Models\Enrolment;
use App\Models\Member;
use App\Models\Package;
use App\Models\SkillLevel;
use App\Models\Swimmer;
use App\Models\SwimmerCertificate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** H12: a member sees and prints only the certificates of their own swimmers, with the stored (copied) details. */
class CertificatesPageTest extends TestCase
{
    use RefreshDatabase;

    private Member $me;

    private Swimmer $aina;

    private SwimmerCertificate $certificate;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->me = Member::factory()->create();
        $this->aina = Swimmer::factory()->for($this->me)->create(['full_name' => 'Nur Aina']);
        $this->certificate = $this->certificateFor($this->aina, 'Nur Aina binti Ahmad', '2026-11-21');
    }

    public function test_the_list_shows_only_own_swimmers_certificates(): void
    {
        $adams = $this->certificateFor(Swimmer::factory()->for($this->me)->create(), 'Adam Aziz', '2026-10-01');
        $theirs = $this->certificateFor(Swimmer::factory()->create(), 'Someone Else', '2026-11-01');

        $html = $this->actingAs($this->me->user)->get(route('member.certificates.index'))->assertOk()->getContent();

        $this->assertStringContainsString('data-certificate="'.$this->certificate->id.'"', $html);
        $this->assertStringContainsString('data-certificate="'.$adams->id.'"', $html);
        $this->assertStringNotContainsString('data-certificate="'.$theirs->id.'"', $html);
        $this->assertStringNotContainsString('Someone Else', $html);
        $this->assertStringContainsString('href="'.url('user/certificates').'"', $html); // sidebar item
    }

    public function test_the_certificate_page_shows_the_stored_name_date_level_package_and_number(): void
    {
        $this->aina->update(['full_name' => 'Renamed Later']); // the certificate keeps its copy

        $this->actingAs($this->me->user)->get(route('member.certificates.show', $this->certificate))->assertOk()
            ->assertSee('Nur Aina binti Ahmad')->assertDontSee('Renamed Later')
            ->assertSee('21 November 2026')->assertSee('Beginner')->assertSee('Learn to Swim (Beginner)')
            ->assertSee(sprintf('SS-C-%06d', $this->certificate->id))
            ->assertSee('Print or save as PDF')->assertSee('data-print-landscape', false);
    }

    public function test_another_members_certificate_is_403(): void
    {
        $theirs = $this->certificateFor(Swimmer::factory()->create(), 'Someone Else', '2026-11-01');

        $this->actingAs($this->me->user)->get(route('member.certificates.show', $theirs))->assertForbidden();
    }

    public function test_the_progress_page_links_to_the_certificate(): void
    {
        $this->actingAs($this->me->user)->get(route('member.progress', ['swimmer' => $this->aina->id]))
            ->assertSee('href="'.route('member.certificates.show', $this->certificate).'"', false)
            ->assertSee('View certificate '.$this->certificate->number());
    }

    private function certificateFor(Swimmer $swimmer, string $name, string $date): SwimmerCertificate
    {
        $package = Package::factory()->for(SkillLevel::firstOrCreate(['name' => 'Beginner']))->create(['name' => 'Learn to Swim ('.$name.')']);
        $enrolment = Enrolment::factory()->create(['swimmer_id' => $swimmer->id, 'package_id' => $package->id]);
        $enrolment->forceFill(['status' => EnrolmentStatus::Completed, 'completed_at' => $date])->save();

        return SwimmerCertificate::create([
            'enrolment_id' => $enrolment->id,
            'swimmer_id' => $swimmer->id,
            'swimmer_name' => $name,
            'level_name' => 'Beginner',
            'package_name' => 'Learn to Swim (Beginner)',
            'issued_on' => $date,
        ]);
    }
}
