<?php

namespace App\Http\Controllers;

use App\Models\Category;

class MenuController extends Controller
{
    /**
     * Laat het menu zien, per groep.
     */
    public function index()
    {
        // Haal alle groepen op, met alleen de gerechten die aan staan
        $categories = Category::with(['dishes' => function ($query) {
            $query->where('is_available', true)->orderBy('name');
        }])->orderBy('id')->get();

        return view('menu', ['categories' => $categories]);
    }
}
