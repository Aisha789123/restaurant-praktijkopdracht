<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Berekent de fietsafstand vanaf het restaurant met OSRM (fietsprofiel).
 */
class BikeDistance
{
    /**
     * Fietsafstand in hele meters van het restaurant naar dit punt.
     */
    public function fromRestaurant(float $longitude, float $latitude): int
    {
        $from = config('bezorging.restaurant.lengtegraad').','.config('bezorging.restaurant.breedtegraad');
        $to = $longitude.','.$latitude;

        try {
            // OSRM wil eerst de lengtegraad en dan de breedtegraad, gescheiden door een puntkomma
            $response = Http::timeout(config('bezorging.timeout'))
                ->get(config('bezorging.osrm_url')."/{$from};{$to}", ['overview' => 'false']);
        } catch (ConnectionException) {
            // Geen url loggen: daar staat de plek van de klant in
            Log::warning('OSRM: geen verbinding of timeout');

            throw new DeliveryException('Het berekenen van de afstand lukt nu even niet. Probeer het over een paar minuten opnieuw.');
        }

        $distance = $response->json('routes.0.distance');

        if ($response->failed() || $response->json('code') !== 'Ok' || ! is_numeric($distance)) {
            Log::warning('OSRM: onverwacht antwoord', [
                'status' => $response->status(),
                'code' => $response->json('code'),
            ]);

            throw new DeliveryException('Het berekenen van de afstand lukt nu even niet. Probeer het over een paar minuten opnieuw.');
        }

        // OSRM geeft meters met decimalen, bv. 2363.3. We ronden af op hele meters (geen kilometers!).
        return (int) round($distance);
    }
}
