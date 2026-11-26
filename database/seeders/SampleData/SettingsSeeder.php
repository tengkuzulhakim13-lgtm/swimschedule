<?php

namespace Database\Seeders\SampleData;

use App\Models\PaymentSetting;
use App\Models\PublicHoliday;
use Illuminate\Database\Seeder;

/**
 * The one payment settings row (placeholder bank details the admin replaces) and sample
 * Selangor public holidays for this year and next. Only fixed-date holidays are used, so
 * no moon-based date is guessed; the holidays sync (Phase J) replaces these rows.
 */
class SettingsSeeder extends Seeder
{
    /** month-day => name (Malay, as the holidays API gives it) */
    private const FIXED_HOLIDAYS = [
        '01-01' => 'Tahun Baharu',
        '05-01' => 'Hari Pekerja',
        '08-31' => 'Hari Kebangsaan',
        '09-16' => 'Hari Malaysia',
        '12-11' => 'Hari Keputeraan Sultan Selangor',
        '12-25' => 'Hari Krismas',
    ];

    public function run(): void
    {
        PaymentSetting::create([
            'account_name' => 'SwimSchedule Swimming Club',
            'bank_name' => 'Example Bank',
            'account_number' => '000000000000',
            'qr_image_path' => null,
            'instructions' => 'Placeholder details: the admin replaces them on the Payment details page. Use your payment reference (SS-000000) as the transfer reference.',
        ]);

        foreach ([now()->year, now()->year + 1] as $year) {
            foreach (self::FIXED_HOLIDAYS as $monthDay => $name) {
                PublicHoliday::create(['holiday_date' => "{$year}-{$monthDay}", 'name' => $name, 'is_subject_to_change' => false]);
            }
        }
    }
}
