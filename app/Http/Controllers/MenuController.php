<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\Stock;

class MenuController extends Controller
{
    /**
     * Laat het menu zien, per groep.
     */
    public function index()
    {
        // Haal alle groepen op, met alleen de gerechten die aan staan, en hun recept
        $categories = Category::with(['dishes' => function ($query) {
            $query->where('is_available', true)->orderBy('name')->with('ingredients');
        }])->orderBy('id')->get();

        // Per gerecht: uitverkocht, of vallen er ingrediënten weg? (één keer de voorraad uitrekenen)
        $available = Stock::available();
        $stock = [];
        foreach ($categories as $category) {
            foreach ($category->dishes as $dish) {
                $stock[$dish->id] = Stock::forDish($dish, $available);
            }
        }

        return view('menu', ['categories' => $categories, 'stock' => $stock]);
    }
}
