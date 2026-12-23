<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Dish;
use App\Models\Ingredient;
use App\Models\OpeningHour;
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

        // Demo-accounts voor de medewerkers: e-mail => [naam, wachtwoord, rol]
        $medewerkers = [
            'keuken@restaurant.test' => ['Keuken', 'demo-keuken', 'keuken'],
            'bezorger@restaurant.test' => ['Bezorger', 'demo-bezorger', 'bezorger'],
        ];

        foreach ($medewerkers as $email => [$naam, $wachtwoord, $rol]) {
            // Zelfde aanpak als bij de eigenaar: zoeken op e-mail, anders nieuw
            $medewerker = User::firstOrNew(['email' => $email]);

            $medewerker->name = $naam;
            $medewerker->password = $wachtwoord;
            $medewerker->role = $rol;
            $medewerker->save();
        }

        // Openingstijden: elke dag 16:00 tot 22:00.
        // firstOrCreate: bestaat een weekdag al, dan blijven de tijden van de eigenaar staan.
        foreach (range(1, 7) as $weekday) {
            OpeningHour::firstOrCreate(
                ['weekday' => $weekday],
                ['opens_at' => '16:00', 'closes_at' => '22:00'],
            );
        }

        // Het menu: per groep de gerechten met [prijs in centen, vaste foto]
        $menu = [
            'Pasta' => [
                'Pasta Carbonara' => [1250, 'images/gerechten/pasta-carbonara.jpg'],
                'Pasta Bolognese' => [1195, 'images/gerechten/pasta-bolognese.jpg'],
                'Pasta Pesto' => [1095, 'images/gerechten/pasta-pesto.jpg'],
            ],
            'Stokbrood' => [
                'Stokbrood Kruidenboter' => [595, 'images/gerechten/stokbrood-kruidenboter.jpg'],
                'Stokbrood Tomaat Mozzarella' => [750, 'images/gerechten/stokbrood-tomaat-mozzarella.jpg'],
                'Stokbrood Kip Pesto' => [850, 'images/gerechten/stokbrood-kip-pesto.jpg'],
            ],
            'Desserts' => [
                'Tiramisu' => [650, 'images/gerechten/tiramisu.jpg'],
                'Chocolademousse' => [595, 'images/gerechten/chocolademousse.jpg'],
            ],
            'Drinken' => [
                'Cola' => [300, 'images/gerechten/cola.jpg'],
                'Verse Jus d\'Orange' => [395, 'images/gerechten/jus-d-orange.jpg'],
            ],
        ];

        foreach ($menu as $categoryName => $dishes) {
            // firstOrCreate: maak de groep alleen als hij nog niet bestaat
            $category = Category::firstOrCreate(['name' => $categoryName]);

            foreach ($dishes as $dishName => [$priceCents, $image]) {
                // firstOrCreate: bestaat het gerecht al, dan blijft het zoals de eigenaar het heeft ingesteld
                $dish = Dish::firstOrCreate(
                    ['category_id' => $category->id, 'name' => $dishName],
                    ['price_cents' => $priceCents, 'image' => $image],
                );

                // Bestond het gerecht al zonder foto? Dan alleen de foto invullen
                if (! $dish->image) {
                    $dish->image = $image;
                    $dish->save();
                }
            }
        }

        // Ingrediënten: naam => [eenheid, voorraad, bijna op bij, streepjescode]
        // Alleen streepjescodes die bij Open Food Facts gecontroleerd zijn; de rest blijft leeg.
        $ingredients = [
            'Spaghetti' => ['gram', 20000, 2000, '8076800195057'],
            'Spekjes' => ['gram', 5000, 800, null],
            'Room' => ['ml', 5000, 800, null],
            'Parmezaanse kaas' => ['gram', 3000, 400, null],
            'Rundergehakt' => ['gram', 6000, 1000, null],
            'Tomatensaus' => ['ml', 8000, 1000, null],
            'Pesto' => ['gram', 3000, 400, '8076809513753'],
            'Basilicum' => ['gram', 500, 50, null],
            'Stokbrood' => ['stuks', 60, 10, null],
            'Kruidenboter' => ['gram', 3000, 300, null],
            'Tomaat' => ['stuks', 80, 10, null],
            'Mozzarella' => ['gram', 4000, 500, null],
            'Kipfilet' => ['gram', 5000, 800, null],
            'Tiramisu (portie)' => ['stuks', 30, 5, null],
            'Chocolademousse (portie)' => ['stuks', 30, 5, null],
            'Cola (blikje)' => ['stuks', 96, 12, '5449000000996'],
            'Sinaasappel' => ['stuks', 120, 20, null],
        ];

        foreach ($ingredients as $name => [$unit, $stock, $low, $barcode]) {
            // firstOrCreate: bestaat het ingrediënt al, dan blijven naam, voorraad en grens staan
            Ingredient::firstOrCreate(
                ['name' => $name],
                ['unit' => $unit, 'stock' => $stock, 'low_stock_threshold' => $low, 'barcode' => $barcode],
            );
        }

        // Recepten: gerecht => [ingrediënt => [hoeveel per portie, als het op is]]
        // "gerecht" = hele gerecht uitverkocht, "ingredient" = alleen dit ingrediënt eruit
        $recipes = [
            'Pasta Carbonara' => [
                'Spaghetti' => [100, 'gerecht'],
                'Spekjes' => [40, 'gerecht'],
                'Room' => [50, 'ingredient'],
                'Parmezaanse kaas' => [20, 'ingredient'],
            ],
            'Pasta Bolognese' => [
                'Spaghetti' => [100, 'gerecht'],
                'Rundergehakt' => [80, 'gerecht'],
                'Tomatensaus' => [100, 'gerecht'],
                'Parmezaanse kaas' => [10, 'ingredient'],
            ],
            'Pasta Pesto' => [
                'Spaghetti' => [100, 'gerecht'],
                'Pesto' => [40, 'gerecht'],
                'Parmezaanse kaas' => [10, 'ingredient'],
                'Basilicum' => [2, 'ingredient'],
            ],
            'Stokbrood Kruidenboter' => [
                'Stokbrood' => [1, 'gerecht'],
                'Kruidenboter' => [30, 'gerecht'],
            ],
            'Stokbrood Tomaat Mozzarella' => [
                'Stokbrood' => [1, 'gerecht'],
                'Tomaat' => [1, 'gerecht'],
                'Mozzarella' => [60, 'gerecht'],
                'Basilicum' => [2, 'ingredient'],
            ],
            'Stokbrood Kip Pesto' => [
                'Stokbrood' => [1, 'gerecht'],
                'Kipfilet' => [80, 'gerecht'],
                'Pesto' => [20, 'gerecht'],
            ],
            'Tiramisu' => ['Tiramisu (portie)' => [1, 'gerecht']],
            'Chocolademousse' => ['Chocolademousse (portie)' => [1, 'gerecht']],
            'Cola' => ['Cola (blikje)' => [1, 'gerecht']],
            'Verse Jus d\'Orange' => ['Sinaasappel' => [3, 'gerecht']],
        ];

        foreach ($recipes as $dishName => $recipe) {
            $dish = Dish::where('name', $dishName)->first();
            if (! $dish) {
                continue;
            }

            foreach ($recipe as $ingredientName => [$quantity, $whenOut]) {
                $ingredient = Ingredient::where('name', $ingredientName)->first();

                // Alleen toevoegen als het nog niet in het recept zit: wat de eigenaar aanpaste, blijft staan
                if ($ingredient && ! $dish->ingredients()->whereKey($ingredient->id)->exists()) {
                    $dish->ingredients()->attach($ingredient->id, ['quantity' => $quantity, 'when_out' => $whenOut]);
                }
            }
        }

        // Stap 5: extra medewerkers, beschikbaarheid en oude bestellingen voor het rooster
        $this->call(RosterSeeder::class);
    }
}
