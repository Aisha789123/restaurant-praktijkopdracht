<?php

namespace App\Services;

use App\Models\Holiday;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Haalt Nederlandse feestdagen op bij Nager.Date en bewaart ze in de database.
 * Zo maakt een storing later niets uit: de site leest altijd uit de database.
 */
class HolidayFetcher
{
    /**
     * Dit jaar en volgend jaar (in Nederlandse tijd).
     *
     * @return array<int, int>
     */
    public function years(): array
    {
        $year = OpeningHours::now()->year;

        return [$year, $year + 1];
    }

    /**
     * Haal alle jaren op. Geeft false als er iets misging.
     */
    public function fetchAll(): bool
    {
        $ok = true;
        foreach ($this->years() as $year) {
            $ok = $this->fetch($year) && $ok;
        }

        return $ok;
    }

    /**
     * Haal alleen de jaren op die nog helemaal ontbreken.
     */
    public function fetchMissing(): bool
    {
        $ok = true;
        foreach ($this->years() as $year) {
            $exists = Holiday::whereBetween('date', ["{$year}-01-01", "{$year}-12-31"])->exists();
            if (! $exists) {
                $ok = $this->fetch($year) && $ok;
            }
        }

        return $ok;
    }

    /**
     * Haal één jaar op en bewaar het. Geeft false bij een storing.
     */
    public function fetch(int $year): bool
    {
        try {
            $response = Http::timeout(config('openingstijden.timeout'))
                ->get(config('openingstijden.feestdagen_url')."/{$year}/NL");
        } catch (ConnectionException) {
            Log::warning('Feestdagen: geen verbinding of timeout', ['jaar' => $year]);

            return false;
        }

        $data = $response->json();

        if ($response->failed() || ! is_array($data)) {
            Log::warning('Feestdagen: onverwacht antwoord', ['jaar' => $year, 'status' => $response->status()]);

            return false;
        }

        // Per datum één feestdag (de sleutel is de datum, dus dubbele vallen weg)
        $rows = [];
        foreach ($data as $holiday) {
            $date = $holiday['date'] ?? '';
            $name = $holiday['localName'] ?? '';

            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) && $name !== '') {
                $rows[$date] = ['date' => $date, 'name' => $name, 'created_at' => now(), 'updated_at' => now()];
            }
        }

        // Nieuwe feestdagen erbij. Bestaat de datum al, dan alleen de naam bijwerken.
        // is_open staat er bewust niet bij: de keuze van de eigenaar blijft altijd staan.
        Holiday::upsert(array_values($rows), ['date'], ['name', 'updated_at']);

        return true;
    }
}
