<?php

namespace App\Services;

/**
 * Rekent de bezorgkosten uit met de echte fietsafstand in meters.
 */
class DeliveryFee
{
    // Tot en met 3000 meter: 250 cent
    public const NEAR_METERS = 3000;

    public const NEAR_CENTS = 250;

    // Tot en met 6000 meter: 350 cent. Verder weg bezorgen we niet.
    public const FAR_METERS = 6000;

    public const FAR_CENTS = 350;

    /**
     * Geef de bezorgkosten in centen, of null als we daar niet bezorgen.
     */
    public static function forMeters(int $meters): ?int
    {
        if ($meters <= self::NEAR_METERS) {
            return self::NEAR_CENTS;
        }

        if ($meters <= self::FAR_METERS) {
            return self::FAR_CENTS;
        }

        return null;
    }
}
