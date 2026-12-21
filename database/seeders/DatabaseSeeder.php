<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Dish;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Zet de startgegevens in de database.
     */
    public function run(): void
    {
        // Zoek de eigenaar op e-mail, of maak een nieuwe als hij nog niet bestaat
        $eigenaar = User::firstOrNew(['email' => 'eigenaar@restaurant.test']);

        $eigenaar->name = 'Eigenaar';
        $eigenaar->password = 'demo-eigenaar';
        $eigenaar->role = 'eigenaar';
        $eigenaar->save();

        // Het menu: per groep de gerechten met hun prijs in centen
        $menu = [
            'Pasta' => [
                'Pasta Carbonara' => 1250,
                'Pasta Bolognese' => 1195,
                'Pasta Pesto' => 1095,
            ],
            'Stokbrood' => [
                'Stokbrood Kruidenboter' => 595,
                'Stokbrood Tomaat Mozzarella' => 750,
                'Stokbrood Kip Pesto' => 850,
            ],
            'Desserts' => [
                'Tiramisu' => 650,
                'Chocolademousse' => 595,
            ],
            'Drinken' => [
                'Cola' => 300,
                'Verse Jus d\'Orange' => 395,
            ],
        ];

        foreach ($menu as $categoryName => $dishes) {
            // firstOrCreate: maak de groep alleen als hij nog niet bestaat
            $category = Category::firstOrCreate(['name' => $categoryName]);

            foreach ($dishes as $dishName => $priceCents) {
                // firstOrCreate: bestaat het gerecht al, dan blijft het zoals de eigenaar het heeft ingesteld
                Dish::firstOrCreate(
                    ['category_id' => $category->id, 'name' => $dishName],
                    ['price_cents' => $priceCents],
                );
            }
        }
    }
}
