<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Zoekt een adres op bij PDOK (de Locatieserver van de overheid).
 */
class PdokAddressLookup
{
    /**
     * Alle adressen met deze postcode en dit huisnummer, zoals PDOK ze teruggeeft.
     * De postcode moet al zonder spaties en in hoofdletters zijn, bv. 1071DJ.
     *
     * @return array<int, array<string, mixed>>
     */
    public function search(string $postcode, int $houseNumber): array
    {
        try {
            // Http controleert het SSL-certificaat altijd; dat zetten we nooit uit
            $response = Http::timeout(config('bezorging.timeout'))->get(config('bezorging.pdok_url'), [
                'q' => "postcode:{$postcode} AND huisnummer:{$houseNumber}",
                'fq' => 'type:adres',
                // Grote gebouwen hebben veel adressen met hetzelfde huisnummer
                'rows' => 100,
            ]);
        } catch (ConnectionException) {
            // Timeout of geen verbinding. We loggen geen adres en geen url (daar staat de postcode in).
            Log::warning('PDOK: geen verbinding of timeout');

            throw new DeliveryException('Het opzoeken van je adres lukt nu even niet. Probeer het over een paar minuten opnieuw.');
        }

        $docs = $response->json('response.docs');

        if ($response->failed() || ! is_array($docs)) {
            Log::warning('PDOK: onverwacht antwoord', ['status' => $response->status()]);

            throw new DeliveryException('Het opzoeken van je adres lukt nu even niet. Probeer het over een paar minuten opnieuw.');
        }

        if ($docs === []) {
            throw new DeliveryException('We kunnen dit adres niet vinden. Controleer je postcode en huisnummer.');
        }

        return $docs;
    }

    /**
     * Zoek precies één adres. Bij meerdere adressen met dit huisnummer moet de toevoeging kloppen.
     * We kiezen nooit zomaar een ander adres.
     *
     * @return array{weergavenaam: string, straat: string, plaats: string, lengtegraad: float, breedtegraad: float}
     */
    public function find(string $postcode, int $houseNumber, ?string $addition): array
    {
        $docs = $this->search($postcode, $houseNumber);
        $wanted = CheckedAddress::normalizeAddition($addition);

        // Zoek het adres waarvan huisletter + toevoeging precies gelijk is aan wat de klant typte
        foreach ($docs as $doc) {
            $docAddition = CheckedAddress::normalizeAddition(($doc['huisletter'] ?? '').($doc['huisnummertoevoeging'] ?? ''));

            if ($docAddition === $wanted) {
                return $this->toAddress($doc);
            }
        }

        // Geen exacte match: vertel welke toevoegingen er wel zijn
        $options = collect($docs)
            // "1A-2" wordt "A-2": het deel na het huisnummer
            ->map(fn ($doc) => ltrim(substr($doc['huis_nlt'] ?? '', strlen((string) $houseNumber)), '-'))
            ->map(fn ($option) => $option === '' ? 'geen' : $option)
            ->take(12)
            ->implode(', ');

        if ($wanted === '') {
            throw new DeliveryException("Er zijn meerdere adressen met dit huisnummer. Vul ook de toevoeging in, bijvoorbeeld: {$options}.");
        }

        throw new DeliveryException("Deze toevoeging bestaat niet bij dit huisnummer. Kies bijvoorbeeld: {$options}.");
    }

    /**
     * Haal de velden die we nodig hebben uit het PDOK-antwoord.
     */
    private function toAddress(array $doc): array
    {
        // centroide_ll ziet eruit als "POINT(4.88132267 52.35792475)": eerst lengtegraad, dan breedtegraad
        if (! preg_match('/^POINT\(([-\d.]+) ([-\d.]+)\)$/', $doc['centroide_ll'] ?? '', $match)) {
            Log::warning('PDOK: adres zonder bruikbare coördinaten');

            throw new DeliveryException('Het opzoeken van je adres lukt nu even niet. Probeer het over een paar minuten opnieuw.');
        }

        return [
            'weergavenaam' => $doc['weergavenaam'],
            'straat' => $doc['straatnaam'] ?? '',
            'plaats' => $doc['woonplaatsnaam'] ?? '',
            'lengtegraad' => (float) $match[1],
            'breedtegraad' => (float) $match[2],
        ];
    }
}
