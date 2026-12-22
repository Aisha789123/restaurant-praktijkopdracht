<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Zoekt een product op bij Open Food Facts met de streepjescode.
 */
class BarcodeLookup
{
    /**
     * Klopt de streepjescode? 8, 12 of 13 cijfers en een kloppend controlecijfer.
     *
     * Het controlecijfer is het laatste cijfer. Je rekent het zo uit:
     * vanaf rechts (zonder het laatste cijfer) om en om keer 3 en keer 1, alles optellen,
     * en dan aanvullen tot het volgende tiental.
     */
    public static function isValid(string $code): bool
    {
        if (! preg_match('/^(\d{8}|\d{12}|\d{13})$/', $code)) {
            return false;
        }

        $digits = array_map('intval', str_split($code));
        $check = array_pop($digits);

        $sum = 0;
        foreach (array_reverse($digits) as $i => $digit) {
            // Het cijfer naast het controlecijfer telt 3 keer, het volgende 1 keer, enzovoort
            $sum += $i % 2 === 0 ? $digit * 3 : $digit;
        }

        return (10 - $sum % 10) % 10 === $check;
    }

    /**
     * Zoek het product. Geeft naam, merk en hoeveelheid, of gooit een DeliveryException
     * met een nette Nederlandse melding.
     *
     * @return array{name: string, brand: string, quantity: string}
     */
    public function find(string $code): array
    {
        if (! self::isValid($code)) {
            throw new DeliveryException('Deze streepjescode klopt niet. Een streepjescode heeft 8, 12 of 13 cijfers, en het laatste cijfer moet kloppen. Controleer het nummer, of typ de naam zelf.');
        }

        try {
            $response = Http::timeout(config('voorraad.timeout'))
                ->withUserAgent(config('voorraad.user_agent'))
                ->get(config('voorraad.openfoodfacts_url')."/{$code}.json", [
                    'fields' => 'product_name,product_name_nl,brands,quantity',
                ]);
        } catch (ConnectionException) {
            Log::warning('Open Food Facts: geen verbinding of timeout');

            throw new DeliveryException('Het opzoeken van de streepjescode lukt nu even niet. Typ de naam zelf.');
        }

        // Onbekend product: Open Food Facts geeft dan 404 met status 0
        if ($response->status() === 404 || $response->json('status') === 0) {
            throw new DeliveryException('Dit product kennen we niet. Typ de naam zelf.');
        }

        if ($response->failed()) {
            Log::warning('Open Food Facts: onverwacht antwoord', ['status' => $response->status()]);

            throw new DeliveryException('Het opzoeken van de streepjescode lukt nu even niet. Typ de naam zelf.');
        }

        // Liefst de Nederlandse naam, anders de gewone naam (een lege tekst telt als "geen naam")
        $name = trim((string) ($response->json('product.product_name_nl') ?: $response->json('product.product_name')));

        if ($name === '') {
            throw new DeliveryException('Dit product heeft bij Open Food Facts geen naam. Typ de naam zelf.');
        }

        return [
            'name' => $name,
            'brand' => trim((string) $response->json('product.brands')),
            'quantity' => trim((string) $response->json('product.quantity')),
        ];
    }
}
