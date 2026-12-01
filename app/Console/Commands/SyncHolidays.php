<?php

namespace App\Console\Commands;

use App\Services\HolidaySyncService;
use Illuminate\Console\Command;

/**
 * php artisan holidays:sync [--year=YYYY]: saves the club's public holidays for the current and next
 * year (or one year) from the holidays API. A failed sync changes nothing and exits with a failure.
 * Scheduled on 1 January and on the 1st of every month (routes/console.php).
 */
class SyncHolidays extends Command
{
    protected $signature = 'holidays:sync {--year= : Sync only this year (YYYY); default this year and next year}';

    protected $description = 'Sync the club state\'s public holidays from the Malaysia Holiday API into public_holidays';

    public function handle(HolidaySyncService $sync): int
    {
        $option = $this->option('year');

        if ($option !== null && (! ctype_digit($option) || (int) $option < 2000 || (int) $option > 2100)) {
            $this->error('Use --year=YYYY (2000 to 2100).');

            return self::INVALID;
        }

        $years = $option !== null ? [(int) $option] : [now()->year, now()->year + 1];
        $result = $sync->sync($years);

        if (! $result->ok) {
            $this->error("Sync failed: {$result->error}. The existing holidays were kept.");

            return self::FAILURE;
        }

        $state = strtoupper((string) config('services.holidays.state_code'));
        $this->info("Source: {$result->source} ({$state}). {$result->yearsLabel()}: {$result->counts()}.");

        return self::SUCCESS;
    }
}
