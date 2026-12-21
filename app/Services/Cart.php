<?php

namespace App\Services;

use App\Models\Dish;

/**
 * De winkelmand. Hij staat in de sessie als een lijst: id van het gerecht => aantal.
 * Naam en prijs bewaren we hier bewust niet: die halen we altijd uit de database,
 * zodat een nieuwe prijs van de eigenaar meteen klopt.
 */
class Cart
{
    // Meer dan 20 van hetzelfde gerecht mag niet
    public const MAX = 20;

    // De naam van de plek in de sessie
    private const KEY = 'cart';

    /**
     * Mag deze bezoeker de winkelmand gebruiken? Alleen gasten en klanten.
     */
    public static function canUse(): bool
    {
        return ! auth()->check() || auth()->user()->role === 'klant';
    }

    /**
     * Alle regels uit de sessie: [id van het gerecht => aantal].
     *
     * @return array<int, int>
     */
    public static function items(): array
    {
        return session(self::KEY, []);
    }

    /**
     * Hoeveel gerechten zitten er in totaal in de winkelmand?
     */
    public static function count(): int
    {
        return array_sum(self::items());
    }

    /**
     * Leg één gerecht erbij. Zit het er al in, dan gaat het aantal 1 omhoog (max 20).
     */
    public static function add(int $dishId): void
    {
        $items = self::items();
        $items[$dishId] = min(($items[$dishId] ?? 0) + 1, self::MAX);
        session([self::KEY => $items]);
    }

    /**
     * Zet het aantal van een gerecht dat al in de winkelmand zit.
     */
    public static function set(int $dishId, int $quantity): void
    {
        $items = self::items();

        if (isset($items[$dishId])) {
            $items[$dishId] = $quantity;
            session([self::KEY => $items]);
        }
    }

    /**
     * Maak een overzicht: regels met prijs uit de database, en het totaal.
     * Gerechten die uit staan of niet meer bestaan, halen we meteen weg.
     *
     * @return array{lines: array, removed: array<int, string>, total_cents: int}
     */
    public static function summary(): array
    {
        $items = self::items();

        // Naam en prijs komen altijd uit de database, niet uit de sessie
        $dishes = Dish::whereIn('id', array_keys($items))->get()->keyBy('id');

        $lines = [];
        $removed = [];

        foreach ($items as $dishId => $quantity) {
            $dish = $dishes->get($dishId);

            // Bestaat het gerecht niet meer? Dan weghalen (de naam weten we niet)
            if (! $dish) {
                self::remove($dishId);
                $removed[] = 'Een gerecht bestaat niet meer en is uit je winkelmand gehaald.';

                continue;
            }

            // Staat het gerecht uit? Dan weghalen en de naam noemen
            if (! $dish->is_available) {
                self::remove($dishId);
                $removed[] = $dish->name.' is niet meer beschikbaar en is uit je winkelmand gehaald.';

                continue;
            }

            $lines[] = [
                'dish' => $dish,
                'quantity' => $quantity,
                // Prijs per regel in centen: prijs keer aantal
                'subtotal_cents' => $dish->price_cents * $quantity,
            ];
        }

        return [
            'lines' => $lines,
            'removed' => $removed,
            // Het totaal is alle regelprijzen bij elkaar
            'total_cents' => array_sum(array_column($lines, 'subtotal_cents')),
        ];
    }

    /**
     * Maak de hele winkelmand leeg (na het bestellen).
     */
    public static function clear(): void
    {
        session()->forget(self::KEY);
    }

    /**
     * Haal een gerecht helemaal uit de winkelmand.
     */
    public static function remove(int $dishId): void
    {
        $items = self::items();
        unset($items[$dishId]);
        session([self::KEY => $items]);
    }
}
