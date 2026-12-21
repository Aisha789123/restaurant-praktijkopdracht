<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Dish;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DishManagementTest extends TestCase
{
    use RefreshDatabase;

    private Category $pasta;

    private Dish $carbonara;

    protected function setUp(): void
    {
        parent::setUp();

        // Elke test begint met één groep en één gerecht
        $this->pasta = Category::create(['name' => 'Pasta']);
        $this->carbonara = Dish::create([
            'category_id' => $this->pasta->id,
            'name' => 'Pasta Carbonara',
            'price_cents' => 1250,
        ]);
    }

    private function eigenaar(): User
    {
        return User::factory()->create(['role' => 'eigenaar']);
    }

    private function klant(): User
    {
        return User::factory()->create(['role' => 'klant']);
    }

    // --- De eigenaar ---

    public function test_eigenaar_ziet_ook_gerechten_die_uit_staan(): void
    {
        $this->carbonara->update(['is_available' => false]);

        $this->actingAs($this->eigenaar())
            ->get('/eigenaar/gerechten')
            ->assertOk()
            ->assertSee('Pasta Carbonara')
            ->assertSee('Zet aan');
    }

    public function test_eigenaarsscherm_heeft_link_naar_gerechten(): void
    {
        $this->actingAs($this->eigenaar())
            ->get('/eigenaar')
            ->assertSee(route('eigenaar.gerechten.index'));
    }

    public function test_eigenaar_kan_gerecht_toevoegen_met_foto(): void
    {
        Storage::fake('public');

        $response = $this->actingAs($this->eigenaar())->post('/eigenaar/gerechten', [
            'category_id' => $this->pasta->id,
            'name' => 'Pasta Pesto',
            'price' => '10,95',
            'image' => UploadedFile::fake()->create('pesto.jpg', 100, 'image/jpeg'),
        ]);

        $response->assertRedirect(route('eigenaar.gerechten.index'));

        $dish = Dish::where('name', 'Pasta Pesto')->first();
        $this->assertSame(1095, $dish->price_cents);
        $this->assertTrue($dish->is_available);
        Storage::disk('public')->assertExists($dish->image);
    }

    public function test_prijs_met_punt_en_een_cijfer_wordt_goed_omgerekend(): void
    {
        $this->actingAs($this->eigenaar())->post('/eigenaar/gerechten', [
            'category_id' => $this->pasta->id,
            'name' => 'Pasta Pesto',
            'price' => '12.5',
        ]);

        $this->assertSame(1250, Dish::where('name', 'Pasta Pesto')->value('price_cents'));
    }

    public function test_lastige_prijs_geeft_geen_afrondfout(): void
    {
        // 0,29 * 100 is met kommagetallen 28,999..., wij moeten 29 krijgen
        $this->actingAs($this->eigenaar())->post('/eigenaar/gerechten', [
            'category_id' => $this->pasta->id,
            'name' => 'Pasta Mini',
            'price' => '0,29',
        ]);

        $this->assertSame(29, Dish::where('name', 'Pasta Mini')->value('price_cents'));
    }

    public function test_eigenaar_kan_gerecht_aanpassen(): void
    {
        $this->actingAs($this->eigenaar())->put("/eigenaar/gerechten/{$this->carbonara->id}", [
            'category_id' => $this->pasta->id,
            'name' => 'Pasta Carbonara Speciaal',
            'price' => '13,95',
        ])->assertRedirect(route('eigenaar.gerechten.index'));

        $this->carbonara->refresh();
        $this->assertSame('Pasta Carbonara Speciaal', $this->carbonara->name);
        $this->assertSame(1395, $this->carbonara->price_cents);
    }

    public function test_nieuwe_prijs_is_meteen_zichtbaar_op_het_menu(): void
    {
        $this->actingAs($this->eigenaar())->put("/eigenaar/gerechten/{$this->carbonara->id}", [
            'category_id' => $this->pasta->id,
            'name' => 'Pasta Carbonara',
            'price' => '13,95',
        ]);

        $this->get('/')
            ->assertSee('€ 13,95')
            ->assertDontSee('€ 12,50');
    }

    public function test_eigenaar_kan_gerecht_uit_en_weer_aan_zetten(): void
    {
        $eigenaar = $this->eigenaar();

        // Uitzetten: niet meer op het menu
        $this->actingAs($eigenaar)->patch("/eigenaar/gerechten/{$this->carbonara->id}/aan-uit");
        $this->assertFalse($this->carbonara->refresh()->is_available);
        $this->get('/')->assertDontSee('Pasta Carbonara');

        // Weer aanzetten: wel op het menu
        $this->actingAs($eigenaar)->patch("/eigenaar/gerechten/{$this->carbonara->id}/aan-uit");
        $this->assertTrue($this->carbonara->refresh()->is_available);
        $this->get('/')->assertSee('Pasta Carbonara');
    }

    // --- Controle van de invoer ---

    public function test_lege_naam_en_foute_prijs_geven_nederlandse_fouten(): void
    {
        $this->actingAs($this->eigenaar())->post('/eigenaar/gerechten', [
            'category_id' => $this->pasta->id,
            'name' => '',
            'price' => 'twaalf',
        ])->assertSessionHasErrors([
            'name' => 'Vul een naam in.',
            'price' => 'Typ de prijs als 12,50 of 12.50.',
        ]);

        $this->assertSame(1, Dish::count());
    }

    public function test_prijs_van_nul_mag_niet(): void
    {
        $this->actingAs($this->eigenaar())->post('/eigenaar/gerechten', [
            'category_id' => $this->pasta->id,
            'name' => 'Gratis Pasta',
            'price' => '0,00',
        ])->assertSessionHasErrors(['price' => 'De prijs moet hoger zijn dan 0.']);
    }

    public function test_naam_moet_uniek_zijn_binnen_de_groep(): void
    {
        $this->actingAs($this->eigenaar())->post('/eigenaar/gerechten', [
            'category_id' => $this->pasta->id,
            'name' => 'Pasta Carbonara',
            'price' => '9,00',
        ])->assertSessionHasErrors(['name' => 'Er bestaat al een gerecht met deze naam in deze groep.']);
    }

    public function test_zelfde_naam_in_andere_groep_mag_wel(): void
    {
        $stokbrood = Category::create(['name' => 'Stokbrood']);

        $this->actingAs($this->eigenaar())->post('/eigenaar/gerechten', [
            'category_id' => $stokbrood->id,
            'name' => 'Pasta Carbonara',
            'price' => '9,00',
        ])->assertSessionHasNoErrors();

        $this->assertSame(2, Dish::where('name', 'Pasta Carbonara')->count());
    }

    public function test_aanpassen_met_eigen_naam_geeft_geen_dubbel_fout(): void
    {
        $this->actingAs($this->eigenaar())->put("/eigenaar/gerechten/{$this->carbonara->id}", [
            'category_id' => $this->pasta->id,
            'name' => 'Pasta Carbonara',
            'price' => '12,50',
        ])->assertSessionHasNoErrors();
    }

    public function test_foto_moet_jpg_png_of_webp_zijn(): void
    {
        $this->actingAs($this->eigenaar())->post('/eigenaar/gerechten', [
            'category_id' => $this->pasta->id,
            'name' => 'Pasta Pesto',
            'price' => '10,95',
            'image' => UploadedFile::fake()->create('menu.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors(['image' => 'De foto moet een jpg, png of webp zijn.']);
    }

    public function test_foto_mag_niet_groter_zijn_dan_2_mb(): void
    {
        $this->actingAs($this->eigenaar())->post('/eigenaar/gerechten', [
            'category_id' => $this->pasta->id,
            'name' => 'Pasta Pesto',
            'price' => '10,95',
            'image' => UploadedFile::fake()->create('groot.jpg', 3000, 'image/jpeg'),
        ])->assertSessionHasErrors(['image' => 'De foto mag maximaal 2 MB zijn.']);
    }

    // --- Klant en gast mogen niets ---

    public function test_klant_kan_beheer_niet_openen(): void
    {
        $klant = $this->klant();

        $this->actingAs($klant)->get('/eigenaar/gerechten')->assertForbidden();
        $this->actingAs($klant)->get('/eigenaar/gerechten/nieuw')->assertForbidden();
        $this->actingAs($klant)->get("/eigenaar/gerechten/{$this->carbonara->id}/bewerken")->assertForbidden();
    }

    public function test_klant_kan_niet_zelf_een_formulier_versturen(): void
    {
        $klant = $this->klant();

        $this->actingAs($klant)->post('/eigenaar/gerechten', [
            'category_id' => $this->pasta->id,
            'name' => 'Nep Gerecht',
            'price' => '1,00',
        ])->assertForbidden();

        $this->actingAs($klant)->put("/eigenaar/gerechten/{$this->carbonara->id}", [
            'category_id' => $this->pasta->id,
            'name' => 'Pasta Carbonara',
            'price' => '0,01',
        ])->assertForbidden();

        $this->actingAs($klant)->patch("/eigenaar/gerechten/{$this->carbonara->id}/aan-uit")->assertForbidden();

        // Er is niets veranderd
        $this->assertSame(1, Dish::count());
        $this->carbonara->refresh();
        $this->assertSame(1250, $this->carbonara->price_cents);
        $this->assertTrue($this->carbonara->is_available);
    }

    public function test_gast_kan_niets_en_moet_inloggen(): void
    {
        $this->get('/eigenaar/gerechten')->assertRedirect(route('login'));

        $this->post('/eigenaar/gerechten', [
            'category_id' => $this->pasta->id,
            'name' => 'Nep Gerecht',
            'price' => '1,00',
        ])->assertRedirect(route('login'));

        $this->put("/eigenaar/gerechten/{$this->carbonara->id}", [
            'category_id' => $this->pasta->id,
            'name' => 'Pasta Carbonara',
            'price' => '0,01',
        ])->assertRedirect(route('login'));

        $this->patch("/eigenaar/gerechten/{$this->carbonara->id}/aan-uit")->assertRedirect(route('login'));

        // Er is niets veranderd
        $this->assertSame(1, Dish::count());
        $this->carbonara->refresh();
        $this->assertSame(1250, $this->carbonara->price_cents);
        $this->assertTrue($this->carbonara->is_available);
    }

    // --- Seeder en foto's ---

    public function test_opnieuw_seeden_zet_de_prijs_van_de_eigenaar_niet_terug(): void
    {
        $this->seed(DatabaseSeeder::class);

        // De eigenaar verandert de prijs
        $this->carbonara->update(['price_cents' => 1395]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(1395, $this->carbonara->refresh()->price_cents);
        $this->assertSame(1, Dish::where('name', 'Pasta Carbonara')->count());
    }

    public function test_image_url_werkt_voor_vaste_en_geuploade_fotos(): void
    {
        $this->assertNull($this->carbonara->imageUrl());

        $this->carbonara->image = 'images/gerechten/carbonara.jpg';
        $this->assertSame(asset('images/gerechten/carbonara.jpg'), $this->carbonara->imageUrl());

        $this->carbonara->image = 'gerechten/abc.jpg';
        $this->assertSame(asset('storage/gerechten/abc.jpg'), $this->carbonara->imageUrl());
    }

    public function test_menu_toont_de_naam_van_het_restaurant(): void
    {
        $this->get('/')
            ->assertSee('Bakkie Pasta')
            ->assertSee('Kies je favoriet.');
    }
}
