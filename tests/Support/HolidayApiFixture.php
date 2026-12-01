<?php

namespace Tests\Support;

/**
 * A small Malaysia Holiday API answer in the live shape (checked 2026-12-01):
 * {"data": [{name, date, day_name, state_codes, is_subject_to_change}], "meta": {year, count}}.
 * For a year: 5 holidays apply to SGR (2 of them nationwide with all 16 codes), 1 is NSN only.
 */
final class HolidayApiFixture
{
    public const ALL = ['JHR', 'KDH', 'KTN', 'KUL', 'LBN', 'MLK', 'NSN', 'PHG', 'PJY', 'PLS', 'PNG', 'PRK', 'SBH', 'SGR', 'SWK', 'TRG'];

    /**
     * @param  list<array<string, mixed>>  $extra  more items
     * @param  list<string>  $without  month-day keys (e.g. "12-11") to leave out
     * @return array{data: list<array<string, mixed>>, meta: array<string, int>}
     */
    public static function year(int $year, array $extra = [], array $without = []): array
    {
        $noPerlis = array_values(array_diff(self::ALL, ['PLS']));
        $items = [
            '01-01' => ['Tahun Baharu', ['KUL', 'LBN', 'MLK', 'NSN', 'PHG', 'PJY', 'PNG', 'PRK', 'SBH', 'SGR', 'SWK'], false],
            '01-14' => ['Hari Keputeraan Yang di-Pertuan Besar Negeri Sembilan', ['NSN'], false],
            '03-21' => ['Hari Raya Puasa', $noPerlis, true],
            '08-31' => ['Hari Kebangsaan', self::ALL, false],
            '09-16' => ['Hari Malaysia', self::ALL, false],
            '12-11' => ['Hari Keputeraan Sultan Selangor', ['SGR'], false],
        ];

        $data = [];
        foreach ($items as $monthDay => [$name, $codes, $changes]) {
            if (! in_array($monthDay, $without, true)) {
                $data[] = ['name' => $name, 'date' => "{$year}-{$monthDay}", 'day_name' => 'Monday', 'state_codes' => $codes, 'is_subject_to_change' => $changes];
            }
        }
        $data = [...$data, ...$extra];

        return ['data' => $data, 'meta' => ['year' => $year, 'count' => count($data)]];
    }
}
