<?php

namespace App\Console\Commands;

use App\Services\HolidayFetcher;
use Illuminate\Console\Command;

/**
 * php artisan feestdagen:ophalen
 * Staat elke dag in de scheduler (routes/console.php).
 */
class FetchHolidays extends Command
{
    protected $signature = 'feestdagen:ophalen';

    protected $description = 'Haal de Nederlandse feestdagen van dit en volgend jaar op';

    public function handle(HolidayFetcher $fetcher): int
    {
        if (! $fetcher->fetchAll()) {
            $this->error('Feestdagen ophalen lukte niet. De feestdagen die al in de database staan, blijven gewoon werken.');

            return self::FAILURE;
        }

        $this->info('Feestdagen opgehaald voor '.implode(' en ', $fetcher->years()).'.');

        return self::SUCCESS;
    }
}
