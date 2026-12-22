<?php

namespace App\Http\Controllers\Eigenaar;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Dish;
use App\Models\Ingredient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DishController extends Controller
{
    /**
     * Overzicht van alle gerechten per groep, ook de gerechten die uit staan.
     */
    public function index()
    {
        $categories = Category::with(['dishes' => function ($query) {
            $query->orderBy('name');
        }])->orderBy('id')->get();

        return view('eigenaar.gerechten.index', ['categories' => $categories]);
    }

    /**
     * Formulier om een nieuw gerecht toe te voegen.
     */
    public function create()
    {
        return view('eigenaar.gerechten.create', [
            'dish' => new Dish,
            'categories' => Category::orderBy('id')->get(),
        ]);
    }

    /**
     * Sla een nieuw gerecht op.
     */
    public function store(Request $request)
    {
        $data = $this->validateDish($request);

        $dish = new Dish;
        $dish->category_id = $data['category_id'];
        $dish->name = $data['name'];
        $dish->price_cents = $this->toCents($data['price']);

        // Foto opslaan in storage/app/public/gerechten
        if ($request->hasFile('image')) {
            $dish->image = $request->file('image')->store('gerechten', 'public');
        }

        $dish->save();

        return redirect()->route('eigenaar.gerechten.index')
            ->with('status', $dish->name.' is toegevoegd.');
    }

    /**
     * Formulier om een gerecht aan te passen.
     */
    public function edit(Dish $dish)
    {
        return view('eigenaar.gerechten.edit', [
            'dish' => $dish->load('ingredients'),
            'categories' => Category::orderBy('id')->get(),
            // Voor het recept: alle ingrediënten om uit te kiezen
            'ingredients' => Ingredient::orderBy('name')->get(),
        ]);
    }

    /**
     * Sla de wijzigingen van een gerecht op.
     */
    public function update(Request $request, Dish $dish)
    {
        $data = $this->validateDish($request, $dish);

        $dish->category_id = $data['category_id'];
        $dish->name = $data['name'];
        $dish->price_cents = $this->toCents($data['price']);

        // Nieuwe foto? Dan de oude geüploade foto weggooien en de nieuwe opslaan
        if ($request->hasFile('image')) {
            if ($dish->image && ! $dish->hasFixedImage()) {
                Storage::disk('public')->delete($dish->image);
            }

            $dish->image = $request->file('image')->store('gerechten', 'public');
        }

        $dish->save();

        return redirect()->route('eigenaar.gerechten.index')
            ->with('status', $dish->name.' is aangepast.');
    }

    /**
     * Zet een gerecht aan of uit met één knop.
     */
    public function toggle(Dish $dish)
    {
        // Was het aan, dan wordt het uit, en andersom
        $dish->is_available = ! $dish->is_available;
        $dish->save();

        $status = $dish->is_available ? 'staat nu aan.' : 'staat nu uit.';

        return redirect()->route('eigenaar.gerechten.index')
            ->with('status', $dish->name.' '.$status);
    }

    /**
     * Controleer de invoer van het formulier, met Nederlandse foutmeldingen.
     * Bij aanpassen geven we het gerecht mee, zodat de eigen naam niet als dubbel telt.
     */
    private function validateDish(Request $request, ?Dish $dish = null): array
    {
        return $request->validate([
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => [
                'required',
                'string',
                'max:255',
                // Uniek binnen dezelfde groep
                Rule::unique('dishes', 'name')
                    ->where('category_id', $request->input('category_id'))
                    ->ignore($dish),
            ],
            'price' => [
                'bail',
                'required',
                // Alleen cijfers, eventueel met komma of punt en 1 of 2 cijfers erachter
                'regex:/^\d{1,4}([.,]\d{1,2})?$/',
                function ($attribute, $value, $fail) {
                    if ($this->toCents($value) <= 0) {
                        $fail('De prijs moet hoger zijn dan 0.');
                    }
                },
            ],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'category_id.required' => 'Kies een groep.',
            'category_id.integer' => 'Kies een groep uit de lijst.',
            'category_id.exists' => 'Deze groep bestaat niet.',
            'name.required' => 'Vul een naam in.',
            'name.string' => 'De naam moet tekst zijn.',
            'name.max' => 'De naam mag maximaal 255 tekens lang zijn.',
            'name.unique' => 'Er bestaat al een gerecht met deze naam in deze groep.',
            'price.required' => 'Vul een prijs in.',
            'price.regex' => 'Typ de prijs als 12,50 of 12.50.',
            'image.file' => 'De foto is niet goed geüpload.',
            'image.uploaded' => 'De foto is niet goed geüpload. Is hij kleiner dan 2 MB?',
            'image.mimes' => 'De foto moet een jpg, png of webp zijn.',
            'image.max' => 'De foto mag maximaal 2 MB zijn.',
        ]);
    }

    /**
     * Maak van "12,50" of "12.5" een aantal centen (1250).
     * We rekenen met hele getallen, zodat er geen afrondfouten ontstaan.
     */
    private function toCents(string $price): int
    {
        // Komma wordt punt, en dan splitsen in euro's en centen
        $parts = explode('.', str_replace(',', '.', $price));

        $euros = (int) $parts[0];

        // "5" achter de komma betekent 50 cent, dus aanvullen met een 0
        $cents = isset($parts[1]) ? (int) str_pad($parts[1], 2, '0') : 0;

        return $euros * 100 + $cents;
    }
}
