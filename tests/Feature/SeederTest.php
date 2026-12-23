<?php

namespace Tests\Feature;

use App\Models\Availability;
use App\Models\Category;
use App\Models\Dish;
use App\Models\FixedDayOff;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\User;
use App\Services\Roster;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_koppelt_fotos_die_echt_bestaan(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(10, Dish::count());

        // Elk gerecht heeft een foto, en dat bestand staat echt in de map public
        foreach (Dish::all() as $dish) {
            $this->assertNotNull($dish->image, $dish->name.' heeft geen foto');
            $this->assertFileExists(public_path($dish->image));
        }

        $this->assertSame(
            'images/gerechten/pasta-carbonara.jpg',
            Dish::where('name', 'Pasta Carbonara')->value('image'),
        );
    }

    public function test_bestaand_gerecht_zonder_foto_krijgt_alleen_een_foto(): void
    {
        // Gerecht bestaat al: andere prijs, uitgezet en zonder foto
        $pasta = Category::create(['name' => 'Pasta']);
        $carbonara = Dish::create([
            'category_id' => $pasta->id,
            'name' => 'Pasta Carbonara',
            'price_cents' => 1395,
            'is_available' => false,
        ]);

        $this->seed(DatabaseSeeder::class);

        $carbonara->refresh();
        $this->assertSame('images/gerechten/pasta-carbonara.jpg', $carbonara->image);
        // De rest is niet veranderd
        $this->assertSame(1395, $carbonara->price_cents);
        $this->assertFalse($carbonara->is_available);
    }

    public function test_eigen_foto_van_de_eigenaar_blijft_staan(): void
    {
        $pasta = Category::create(['name' => 'Pasta']);
        $carbonara = Dish::create([
            'category_id' => $pasta->id,
            'name' => 'Pasta Carbonara',
            'price_cents' => 1250,
            'image' => 'gerechten/eigen-foto.jpg',
        ]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame('gerechten/eigen-foto.jpg', $carbonara->refresh()->image);
    }

    public function test_demo_accounts_van_keuken_en_bezorger_kunnen_inloggen(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->post('/login', ['email' => 'keuken@restaurant.test', 'password' => 'demo-keuken']);
        $this->assertAuthenticatedAs(User::where('email', 'keuken@restaurant.test')->first());
        $this->get('/dashboard')->assertRedirect(route('keuken.dashboard'));

        auth()->logout();

        $this->post('/login', ['email' => 'bezorger@restaurant.test', 'password' => 'demo-bezorger']);
        $this->assertAuthenticatedAs(User::where('email', 'bezorger@restaurant.test')->first());
        $this->get('/dashboard')->assertRedirect(route('bezorger.dashboard'));
    }

    public function test_twee_keer_seeden_geeft_geen_dubbele_accounts(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        // Eigenaar, keuken, bezorger en 7 extra medewerkers voor het rooster
        $this->assertSame(10, User::count());
        $this->assertSame(10, Dish::count());
    }

    public function test_rooster_demo_gegevens_kloppen_en_worden_niet_dubbel(): void
    {
        $this->seed(DatabaseSeeder::class);

        $orders = Order::count();
        $availabilities = Availability::count();
        $stock = Ingredient::pluck('stock', 'name')->all();

        // 4 extra bezorgers en 3 extra koks
        $this->assertSame(5, User::where('role', 'bezorger')->count());
        $this->assertSame(4, User::where('role', 'keuken')->count());

        // Beschikbaarheid voor 2 weken voor alle 9 medewerkers, en één nooit-dag met reden
        $this->assertSame(9 * 14, $availabilities);
        $this->assertSame(1, FixedDayOff::count());
        $this->assertGreaterThanOrEqual(5, mb_strlen(FixedDayOff::first()->reason));

        // Alle demo-bestellingen zijn bezorgd en hebben tijden
        $this->assertGreaterThan(0, $orders);
        $this->assertSame(0, Order::where('status', '!=', 'bezorgd')->orWhereNull('delivered_at')->orWhereNull('ready_at')->count());

        // De berekening komt echt uit: op vrijdag waren er 18 bestellingen per dag → 3 bezorgers, 2 koks
        $need = Roster::calculatedNeed('2026-12-11');
        $this->assertSame(3, $need['bezorger']);
        $this->assertSame(2, $need['keuken']);

        // Nieuwe medewerkers zonder bezorgingen of kookbeurten
        $this->assertTrue(Roster::speeds('bezorger')[User::where('email', 'sem@restaurant.test')->value('id')]['new']);
        $this->assertTrue(Roster::speeds('keuken')[User::where('email', 'noor@restaurant.test')->value('id')]['new']);

        // Nog een keer seeden: niets dubbel, en de voorraad is niet veranderd
        $this->seed(DatabaseSeeder::class);

        $this->assertSame($orders, Order::count());
        $this->assertSame($availabilities, Availability::count());
        $this->assertSame(1, FixedDayOff::count());
        $this->assertSame($stock, Ingredient::pluck('stock', 'name')->all());
        $this->assertSame(0, Order::whereNotNull('stock_deducted_at')->count());
    }

    public function test_hoi_naam_is_tekst_en_logo_gaat_naar_eigen_scherm(): void
    {
        $user = User::factory()->create(['name' => 'Sam', 'role' => 'keuken']);

        $this->actingAs($user)
            ->get('/keuken')
            ->assertSee('<span class="px-3 py-2 text-white">Hoi Sam</span>', false)
            ->assertSee('href="'.route('keuken.dashboard').'"', false);
    }

    public function test_profielpagina_is_in_het_nederlands(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee('Mijn gegevens')
            ->assertSee('Wachtwoord wijzigen')
            ->assertSee('Account verwijderen')
            ->assertSee('Bakkie Pasta');
    }
}
