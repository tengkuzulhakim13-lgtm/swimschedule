<?php

namespace App\Services\Member;

use App\Models\Member;
use App\Models\Swimmer;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Swimmer profiles on one member's account (H2). A new swimmer is always created through
 * $member->swimmers(), so it can only belong to the signed-in member. The emergency contact
 * is the account's (members.emergency_contact; swimmers have no column for it), so saving
 * any swimmer form updates it for every swimmer on the account.
 */
class SwimmerService
{
    /** The member's swimmers, oldest profile first, with their level. */
    public function forMember(Member $member): Collection
    {
        return $member->swimmers()->with('skillLevel')->orderBy('id')->get();
    }

    /** @param  array{full_name: string, date_of_birth: string, skill_level_id: int, emergency_contact: string}  $data */
    public function create(Member $member, array $data): Swimmer
    {
        return DB::transaction(function () use ($member, $data) {
            $this->saveEmergencyContact($member, $data['emergency_contact']);

            return $member->swimmers()->create($this->swimmerFields($data));
        });
    }

    /** @param  array{full_name: string, date_of_birth: string, skill_level_id: int, emergency_contact: string}  $data */
    public function update(Swimmer $swimmer, array $data): Swimmer
    {
        return DB::transaction(function () use ($swimmer, $data) {
            $this->saveEmergencyContact($swimmer->member, $data['emergency_contact']);
            $swimmer->update($this->swimmerFields($data));

            return $swimmer;
        });
    }

    private function swimmerFields(array $data): array
    {
        return [
            'full_name' => trim($data['full_name']),
            'date_of_birth' => $data['date_of_birth'],
            'skill_level_id' => (int) $data['skill_level_id'],
        ];
    }

    private function saveEmergencyContact(Member $member, string $contact): void
    {
        $member->update(['emergency_contact' => trim($contact)]);
    }
}
