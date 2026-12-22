<?php

namespace App\Http\Controllers\Eigenaar;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Services\BarcodeLookup;
use App\Services\DeliveryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StockController extends Controller
{
    /**
     * De voorraad: wat op is bovenaan, dan wat bijna op is, dan de rest op naam.
     */
    public function index()
    {
        $ingredients = Ingredient::orderBy('name')->get()
            ->sortBy(fn (Ingredient $ingredient) => $ingredient->isOut() ? 0 : ($ingredient->isLow() ? 1 : 2))
            ->values();

        return view('eigenaar.voorraad.index', ['ingredients' => $ingredients]);
    }

    /**
     * Formulier voor een nieuw ingrediënt.
     * Met ?streepjescode=... zoekt de server het product op en vult de naam in.
     */
    public function create(Request $request, BarcodeLookup $lookup)
    {
        $code = preg_replace('/\D/', '', (string) $request->query('streepjescode'));
        $found = null;
        $error = null;

        if ($code !== '') {
            try {
                $found = $lookup->find($code);
            } catch (DeliveryException $e) {
                // Nette melding; de eigenaar typt de naam dan zelf
                $error = $e->getMessage();
            }
        }

        return view('eigenaar.voorraad.create', [
            'code' => $code,
            'found' => $found,
            'lookupError' => $error,
        ]);
    }

    /**
     * Sla een nieuw ingrediënt op.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'barcode' => [
                'nullable', 'string', 'unique:ingredients,barcode',
                // Alleen een streepjescode met een kloppend controlecijfer
                function ($attribute, $value, $fail) {
                    if (! BarcodeLookup::isValid($value)) {
                        $fail('Deze streepjescode klopt niet: 8, 12 of 13 cijfers met een kloppend laatste cijfer.');
                    }
                },
            ],
            'unit' => ['required', Rule::in(Ingredient::UNITS)],
            'stock' => ['required', 'integer', 'min:0', 'max:10000000'],
            'low_stock_threshold' => ['required', 'integer', 'min:0', 'max:10000000'],
        ], [
            'name.required' => 'Vul een naam in.',
            'barcode.unique' => 'Er is al een ingrediënt met deze streepjescode.',
            'unit.*' => 'Kies stuks, gram of ml.',
            'stock.*' => 'Vul de hoeveelheid in als heel getal van 0 of meer.',
            'low_stock_threshold.*' => 'Vul bij "bijna op" een heel getal van 0 of meer in.',
        ]);

        $ingredient = Ingredient::create($data);

        return redirect()->route('eigenaar.voorraad.index')->with('status', "{$ingredient->name} is toegevoegd.");
    }

    /**
     * Levering: een aantal bij de voorraad optellen.
     */
    public function delivery(Request $request, Ingredient $ingredient)
    {
        $data = $request->validate([
            'amount' => ['required', 'integer', 'min:1', 'max:1000000'],
        ], [
            'amount.*' => 'Vul bij de levering een heel getal van 1 of meer in.',
        ]);

        // increment telt op in de database zelf, zodat twee leveringen tegelijk allebei meetellen
        $ingredient->increment('stock', $data['amount']);

        return redirect()->route('eigenaar.voorraad.index')
            ->with('status', "Levering verwerkt: {$data['amount']} {$ingredient->unit} {$ingredient->name} erbij. Nu {$ingredient->stock} {$ingredient->unit}.");
    }
}
