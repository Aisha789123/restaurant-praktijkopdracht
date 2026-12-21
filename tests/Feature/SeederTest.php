<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Dish;
use App\Models\User;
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

        $this->assertSame(3, User::count());
        $this->assertSame(10, Dish::count());
    }

    public function test_hoi_naam_is_een_link_naar_dashboard(): void
    {
        $user = User::factory()->create(['name' => 'Sam', 'role' => 'keuken']);

        $this->actingAs($user)
            ->get('/keuken')
            ->assertSee('href="'.route('dashboard').'"', false)
            ->assertSee('Hoi Sam');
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
