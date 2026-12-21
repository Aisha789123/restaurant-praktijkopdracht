<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Dish;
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
    }
}
