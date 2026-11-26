<?php

namespace Database\Seeders\SampleData;

use App\Models\Package;
use App\Models\Pool;
use App\Models\SkillLevel;
use Illuminate\Database\Seeder;

/** Skill levels, pools and one 10-class package per skill level. */
class ReferenceDataSeeder extends Seeder
{
    public const LEVELS = ['Beginner', 'Intermediate', 'Advanced'];

    public function run(): void
    {
        $levels = [
            'Beginner' => 'Water confidence, floating, kicking and basic freestyle.',
            'Intermediate' => 'Freestyle and backstroke over 25 metres, breathing technique.',
            'Advanced' => 'All four strokes, turns and endurance sets.',
        ];

        foreach ($levels as $name => $description) {
            SkillLevel::create(['name' => $name, 'description' => $description]);
        }

        foreach (['Pool A' => 6, 'Pool B' => 4, 'Pool C' => 8] as $name => $lanes) {
            Pool::create(['name' => $name, 'lane_count' => $lanes]);
        }

        $packages = [
            'Learn to Swim (Beginner)' => ['Beginner', '150.00'],
            'Learn to Swim (Intermediate)' => ['Intermediate', '200.00'],
            'Competitive Training (Advanced)' => ['Advanced', '250.00'],
        ];

        foreach ($packages as $name => [$level, $fee]) {
            Package::create([
                'name' => $name,
                'fee' => $fee,
                'total_classes' => 10,
                'skill_level_id' => SkillLevel::where('name', $level)->value('id'),
            ]);
        }
    }
}
