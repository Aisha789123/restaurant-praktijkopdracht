<?php

namespace App\Services;

use App\Models\Dish;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\OrderItem;

/**
 * Alle regels voor de voorraad staan hier.
 *
 * - De voorraad gaat er pas af als een bestelling bezorgd is.
 * - Daarom tellen bestellingen die nog bezig zijn mee: wat zij nodig hebben, is al "bezet".
 * - Beschikbaar = voorraad min wat open bestellingen nog gaan gebruiken.
 */
class Stock
{
    /**
     * Hoeveel is er nog vrij per ingrediënt? [ingredient_id => aantal]
     *
     * @return array<int, int>
     */
    public static function available(): array
    {
        $available = Ingredient::pluck('stock', 'id')->all();

        // Haal eraf wat open bestellingen nog gaan gebruiken (ontbrekende ingrediënten niet)
        $openItems = OrderItem::whereHas('order', fn ($query) => $query->whereIn('status', Order::OPEN_STATUSES))->get();

        foreach ($openItems as $item) {
            foreach ($item->ingredients ?? [] as $ingredient) {
                if (! $ingredient['missing'] && isset($available[$ingredient['ingredient_id']])) {
                    $available[$ingredient['ingredient_id']] -= $ingredient['quantity'] * $item->quantity;
                }
            }
        }

        return $available;
    }

    /**
     * Kan dit gerecht één portie maken? En welke ingrediënten vallen weg?
     * Voor het menu.
     *
     * @return array{sold_out: bool, missing: array<int, string>}
     */
    public static function forDish(Dish $dish, ?array $available = null): array
    {
        $available ??= self::available();
        $soldOut = false;
        $missing = [];

        foreach ($dish->ingredients as $ingredient) {
            // Is er minder dan één portie?
            if (($available[$ingredient->id] ?? 0) < $ingredient->pivot->quantity) {
                if ($ingredient->pivot->when_out === 'ingredient') {
                    $missing[] = $ingredient->name;
                } else {
                    // "gerecht" (ook als standaard): het hele gerecht is uitverkocht
                    $soldOut = true;
                }
            }
        }

        return ['sold_out' => $soldOut, 'missing' => $missing];
    }

    /**
     * Controleer de hele winkelmand, met alle aantallen samen.
     *
     * Per ingrediënt tellen we op wat alle regels nodig hebben. Is er te weinig:
     * - nodig voor een gerecht met keuze "gerecht": dan kan de bestelling niet (foutmelding)
     * - alleen nodig voor keuze "ingredient": dan valt het ingrediënt weg bij die gerechten
     *
     * @param  array<int, array{dish: Dish, quantity: int}>  $lines
     * @return array{errors: array<int, string>, missing: array<int, array<int, int>>, missing_names: array<int, array<int, string>>}
     *               missing is [dish_id => [ingredient_id, ...]], missing_names is [dish_id => ['room', ...]]
     */
    public static function forCart(array $lines, ?array $available = null): array
    {
        $available ??= self::available();

        // Per ingrediënt: wat moet er zeker zijn, en wat mag wegvallen?
        $needed = [];
        foreach ($lines as $line) {
            foreach ($line['dish']->ingredients as $ingredient) {
                $type = $ingredient->pivot->when_out === 'ingredient' ? 'optional' : 'required';
                $needed[$ingredient->id]['ingredient'] = $ingredient;
                $needed[$ingredient->id][$type][] = [
                    'dish' => $line['dish'],
                    'amount' => $ingredient->pivot->quantity * $line['quantity'],
                    'per_portion' => $ingredient->pivot->quantity,
                ];
            }
        }

        $errors = [];
        $missing = [];
        $missingNames = [];

        foreach ($needed as $ingredientId => $need) {
            $free = $available[$ingredientId] ?? 0;
            $required = array_sum(array_column($need['required'] ?? [], 'amount'));
            $optional = array_sum(array_column($need['optional'] ?? [], 'amount'));

            // Genoeg voor alles: niets aan de hand
            if ($required + $optional <= $free) {
                continue;
            }

            // Wat mag wegvallen, valt weg
            foreach ($need['optional'] ?? [] as $use) {
                $missing[$use['dish']->id][] = $ingredientId;
                $missingNames[$use['dish']->id][] = $need['ingredient']->name;
            }

            // Is er ook te weinig voor de gerechten die het echt nodig hebben? Dan niet bestellen.
            if ($required > $free) {
                foreach ($need['required'] as $use) {
                    $errors[] = $free < $use['per_portion']
                        ? "{$use['dish']->name} is uitverkocht."
                        : "Er is niet genoeg {$need['ingredient']->name} voor {$use['dish']->name}. Kies een kleiner aantal.";
                }
            }
        }

        return ['errors' => array_values(array_unique($errors)), 'missing' => $missing, 'missing_names' => $missingNames];
    }

    /**
     * Een kopie van het recept voor een bestelregel, met welke ingrediënten ontbreken.
     *
     * @param  array<int, int>  $missingIds
     */
    public static function snapshot(Dish $dish, array $missingIds): array
    {
        return $dish->ingredients->map(fn (Ingredient $ingredient) => [
            'ingredient_id' => $ingredient->id,
            'name' => $ingredient->name,
            'quantity' => $ingredient->pivot->quantity,
            'missing' => in_array($ingredient->id, $missingIds, true),
        ])->values()->all();
    }

    /**
     * Haal de voorraad van een bezorgde bestelling eraf. Maar één keer per bestelling.
     * Roep dit aan in dezelfde transactie als de status "bezorgd".
     */
    public static function deduct(Order $order): void
    {
        // Eerst "claimen": alleen als er nog geen tijd staat. Zo gebeurt het nooit twee keer.
        $claimed = Order::whereKey($order->id)
            ->whereNull('stock_deducted_at')
            ->update(['stock_deducted_at' => now()]);

        if ($claimed !== 1) {
            return;
        }

        foreach ($order->items()->get() as $item) {
            foreach ($item->ingredients ?? [] as $used) {
                // Een ingrediënt dat ontbrak, gaat er niet af
                if ($used['missing']) {
                    continue;
                }

                $ingredient = Ingredient::find($used['ingredient_id']);
                if ($ingredient) {
                    // Nooit onder 0
                    $ingredient->stock = max(0, $ingredient->stock - $used['quantity'] * $item->quantity);
                    $ingredient->save();
                }
            }
        }
    }
}
