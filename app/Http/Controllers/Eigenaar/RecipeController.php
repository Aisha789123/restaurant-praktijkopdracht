<?php

namespace App\Http\Controllers\Eigenaar;

use App\Http\Controllers\Controller;
use App\Models\Dish;
use App\Models\Ingredient;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Het recept van een gerecht: welke ingrediënten erin zitten.
 */
class RecipeController extends Controller
{
    private const MESSAGES = [
        'ingredient_id.required' => 'Kies een ingrediënt.',
        'ingredient_id.exists' => 'Dit ingrediënt bestaat niet.',
        'ingredient_id.unique' => 'Dit ingrediënt zit al in het gerecht. Pas de hoeveelheid aan.',
        'quantity.*' => 'Vul de hoeveelheid per portie in als heel getal van 1 of meer.',
        'when_out.*' => 'Kies wat er gebeurt als het op is.',
    ];

    /**
     * Een ingrediënt aan het gerecht toevoegen.
     */
    public function store(Request $request, Dish $dish)
    {
        $data = $request->validate([
            'ingredient_id' => [
                'required', 'integer', 'exists:ingredients,id',
                // Een ingrediënt maar één keer per gerecht
                Rule::unique('dish_ingredient')->where('dish_id', $dish->id),
            ],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            // Niets gekozen? Dan is het standaard "gerecht"
            'when_out' => ['nullable', Rule::in(['gerecht', 'ingredient'])],
        ], self::MESSAGES);

        $dish->ingredients()->attach($data['ingredient_id'], [
            'quantity' => $data['quantity'],
            'when_out' => $data['when_out'] ?? 'gerecht',
        ]);

        return $this->back($dish, 'Het ingrediënt is toegevoegd.');
    }

    /**
     * Hoeveelheid en de keuze bij "op" aanpassen.
     */
    public function update(Request $request, Dish $dish, Ingredient $ingredient)
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'when_out' => ['required', Rule::in(['gerecht', 'ingredient'])],
        ], self::MESSAGES);

        $dish->ingredients()->updateExistingPivot($ingredient->id, $data);

        return $this->back($dish, "{$ingredient->name} is aangepast.");
    }

    /**
     * Een ingrediënt uit het gerecht halen.
     */
    public function destroy(Dish $dish, Ingredient $ingredient)
    {
        $dish->ingredients()->detach($ingredient->id);

        return $this->back($dish, "{$ingredient->name} is uit het gerecht gehaald.");
    }

    /**
     * Terug naar de pagina van het gerecht, bij het recept.
     */
    private function back(Dish $dish, string $message)
    {
        return redirect()->to(route('eigenaar.gerechten.edit', $dish).'#recept')->with('status', $message);
    }
}
