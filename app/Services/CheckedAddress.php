<?php

namespace App\Services;

/**
 * Het adres dat de server heeft gecontroleerd, met de meters en de bezorgkosten.
 * Het staat in de sessie. Met matches() kan de volgende stap (bestellen) op de server
 * controleren dat het adres in het formulier nog hetzelfde is.
 */
class CheckedAddress
{
    // De plek in de sessie
    private const KEY = 'checkout_address';

    /**
     * Het gecontroleerde adres, of null als er nog geen is.
     */
    public static function get(): ?array
    {
        return session(self::KEY);
    }

    /**
     * Bewaar een adres dat de server zelf heeft gecontroleerd en berekend.
     */
    public static function put(array $address): void
    {
        session([self::KEY => $address]);
    }

    /**
     * Gooi het gecontroleerde adres weg.
     */
    public static function forget(): void
    {
        session()->forget(self::KEY);
    }

    /**
     * Is dit hetzelfde adres als het gecontroleerde adres in de sessie?
     * "1071 dj" en "1071DJ" tellen als hetzelfde, net als "a-2" en "A2".
     */
    public static function matches(?string $postcode, mixed $houseNumber, ?string $addition): bool
    {
        $checked = self::get();

        if (! $checked) {
            return false;
        }

        return self::key($postcode, $houseNumber, $addition)
            === self::key($checked['postcode'], $checked['huisnummer'], $checked['toevoeging']);
    }

    /**
     * Eén tekst waarmee je twee adressen kunt vergelijken, bijvoorbeeld "1071DJ|6|A2".
     * De JavaScript op de afrekenpagina maakt deze tekst op dezelfde manier.
     */
    public static function key(?string $postcode, mixed $houseNumber, ?string $addition): string
    {
        return self::normalizePostcode($postcode).'|'.trim((string) $houseNumber).'|'.self::normalizeAddition($addition);
    }

    /**
     * "1071 dj" wordt "1071DJ".
     */
    public static function normalizePostcode(?string $postcode): string
    {
        return strtoupper(str_replace(' ', '', (string) $postcode));
    }

    /**
     * "a-2", "A 2" en "A2" worden allemaal "A2".
     */
    public static function normalizeAddition(?string $addition): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) $addition));
    }
}
