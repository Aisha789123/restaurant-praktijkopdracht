<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Dish;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    private Dish $carbonara;

    private Dish $tiramisu;

    protected function setUp(): void
    {
        parent::setUp();

        $pasta = Category::create(['name' => 'Pasta']);
        $desserts = Category::create(['name' => 'Desserts']);

        $this->carbonara = Dish::create(['category_id' => $pasta->id, 'name' => 'Pasta Carbonara', 'price_cents' => 1250]);
        $this->tiramisu = Dish::create(['category_id' => $desserts->id, 'name' => 'Tiramisu', 'price_cents' => 650]);
    }

    // --- Toevoegen ---

    public function test_gast_kan_gerecht_toevoegen(): void
    {
        $this->post('/winkelmand', ['dish_id' => $this->carbonara->id])
            ->assertRedirect(route('menu').'#gerecht-'.$this->carbonara->id)
            ->assertSessionHas('cart_status', 'Pasta Carbonara zit in je winkelmand.');

        // In de sessie staat alleen id => aantal, geen naam of prijs
        $this->assertSame([$this->carbonara->id => 1], session('cart'));
    }

    public function test_twee_keer_toevoegen_geeft_aantal_2(): void
    {
        $this->post('/winkelmand', ['dish_id' => $this->carbonara->id]);
        $this->post('/winkelmand', ['dish_id' => $this->carbonara->id]);

        $this->assertSame([$this->carbonara->id => 2], session('cart'));
        $this->get('/')->assertSee('Winkelmand (2)');
    }

    public function test_toevoegen_stopt_bij_20(): void
    {
        $this->withSession(['cart' => [$this->carbonara->id => 20]])
            ->post('/winkelmand', ['dish_id' => $this->carbonara->id])
            ->assertSessionHas('cart_status', 'Je kunt maximaal 20 keer Pasta Carbonara bestellen.');

        $this->assertSame(20, session('cart')[$this->carbonara->id]);
    }

    public function test_gerecht_dat_uit_staat_kan_niet_worden_toegevoegd(): void
    {
        $this->carbonara->update(['is_available' => false]);

        $this->post('/winkelmand', ['dish_id' => $this->carbonara->id])
            ->assertSessionHasErrors(['dish_id' => 'Dit gerecht is niet beschikbaar.']);

        $this->assertNull(session('cart'));
    }

    public function test_gerecht_dat_niet_bestaat_kan_niet_worden_toegevoegd(): void
    {
        $this->post('/winkelmand', ['dish_id' => 999])
            ->assertSessionHasErrors('dish_id');
    }

    // --- Winkelmand bekijken en totaal ---

    public function test_lege_winkelmand_heeft_nette_tekst_en_link_naar_menu(): void
    {
        $this->get('/winkelmand')
            ->assertOk()
            ->assertSee('Je winkelmand is leeg')
            ->assertSee(route('menu'));
    }

    public function test_winkelmand_toont_regelprijs_en_juist_totaal(): void
    {
        // 2 x 12,50 = 25,00 en 3 x 6,50 = 19,50, samen 44,50
        $this->withSession(['cart' => [$this->carbonara->id => 2, $this->tiramisu->id => 3]])
            ->get('/winkelmand')
            ->assertOk()
            ->assertSee('Pasta Carbonara')
            ->assertSee('€ 25,00')
            ->assertSee('Tiramisu')
            ->assertSee('€ 19,50')
            ->assertSee('€ 44,50');
    }

    public function test_prijs_komt_altijd_uit_de_database(): void
    {
        $this->withSession(['cart' => [$this->carbonara->id => 1]]);

        // De eigenaar verandert de prijs terwijl het gerecht al in de winkelmand zit
        $this->carbonara->update(['price_cents' => 1395]);

        $this->get('/winkelmand')->assertSee('€ 13,95')->assertDontSee('€ 12,50');
    }

    // --- Aantal aanpassen ---

    public function test_aantal_aanpassen(): void
    {
        // Terug naar dezelfde regel, en zonder melding "Het aantal is aangepast."
        $this->withSession(['cart' => [$this->carbonara->id => 1]])
            ->patch("/winkelmand/{$this->carbonara->id}", ['quantity' => 5])
            ->assertRedirect(route('cart.index').'#regel-'.$this->carbonara->id)
            ->assertSessionMissing('status');

        $this->assertSame(5, session('cart')[$this->carbonara->id]);
        $this->get('/winkelmand')->assertSee('€ 62,50')->assertDontSee('Het aantal is aangepast.');
    }

    public function test_plus_en_min_knoppen_sturen_het_juiste_aantal(): void
    {
        $response = $this->withSession(['cart' => [$this->carbonara->id => 3]])->get('/winkelmand');

        // De knop − stuurt 2 en de knop + stuurt 4, met een duidelijk aria-label
        $response->assertSee('name="quantity" value="2"', false)
            ->assertSee('name="quantity" value="4"', false)
            ->assertSee('aria-label="Eén Pasta Carbonara minder"', false)
            ->assertSee('aria-label="Eén Pasta Carbonara meer"', false)
            ->assertSee('id="regel-'.$this->carbonara->id.'"', false);
    }

    public function test_winkelmand_heeft_geen_keuzelijst_of_knop_aanpassen_meer(): void
    {
        $this->withSession(['cart' => [$this->carbonara->id => 3]])
            ->get('/winkelmand')
            ->assertDontSee('<select', false)
            ->assertDontSee('Aanpassen');
    }

    public function test_plus_en_min_werken_meteen_zonder_javascript(): void
    {
        $this->withSession(['cart' => [$this->carbonara->id => 3]]);

        // Klik op + (stuurt 4) en daarna op − (stuurt 3)
        $this->patch("/winkelmand/{$this->carbonara->id}", ['quantity' => 4]);
        $this->assertSame(4, session('cart')[$this->carbonara->id]);
        $this->get('/winkelmand')->assertSee('€ 50,00');

        $this->patch("/winkelmand/{$this->carbonara->id}", ['quantity' => 3]);
        $this->assertSame(3, session('cart')[$this->carbonara->id]);
        $this->get('/winkelmand')->assertSee('€ 37,50');
    }

    public function test_min_is_uit_bij_1_en_plus_is_uit_bij_20(): void
    {
        $this->withSession(['cart' => [$this->carbonara->id => 1, $this->tiramisu->id => 20]]);

        $html = $this->get('/winkelmand')->getContent();

        // Bij aantal 1: − uit, + aan
        $this->assertMatchesRegularExpression('/aria-label="Eén Pasta Carbonara minder" disabled/', $html);
        $this->assertDoesNotMatchRegularExpression('/aria-label="Eén Pasta Carbonara meer" disabled/', $html);

        // Bij aantal 20: + uit, − aan
        $this->assertMatchesRegularExpression('/aria-label="Eén Tiramisu meer" disabled/', $html);
        $this->assertDoesNotMatchRegularExpression('/aria-label="Eén Tiramisu minder" disabled/', $html);
    }

    public function test_ongeldig_aantal_wordt_geweigerd(): void
    {
        $this->withSession(['cart' => [$this->carbonara->id => 3]]);

        foreach ([0, 21, -1, 'abc', ''] as $quantity) {
            $this->patch("/winkelmand/{$this->carbonara->id}", ['quantity' => $quantity])
                ->assertSessionHasErrors(['quantity' => 'Kies een aantal van 1 tot en met 20.']);
        }

        // Het aantal is niet veranderd
        $this->assertSame(3, session('cart')[$this->carbonara->id]);
    }

    public function test_aanpassen_van_gerecht_dat_niet_in_winkelmand_zit_voegt_niets_toe(): void
    {
        $this->patch("/winkelmand/{$this->carbonara->id}", ['quantity' => 5]);

        $this->assertSame([], session('cart', []));
    }

    // --- Weghalen ---

    public function test_gerecht_weghalen(): void
    {
        $this->withSession(['cart' => [$this->carbonara->id => 2, $this->tiramisu->id => 1]])
            ->delete("/winkelmand/{$this->carbonara->id}")
            ->assertRedirect(route('cart.index'))
            ->assertSessionHas('status', 'Pasta Carbonara is uit je winkelmand gehaald.');

        $this->assertSame([$this->tiramisu->id => 1], session('cart'));
    }

    // --- Gerecht gaat uit of verdwijnt ---

    public function test_gerecht_dat_uit_gaat_wordt_weggehaald_met_melding(): void
    {
        $this->withSession(['cart' => [$this->carbonara->id => 2, $this->tiramisu->id => 1]]);

        $this->carbonara->update(['is_available' => false]);

        $this->get('/winkelmand')
            ->assertSee('Pasta Carbonara is niet meer beschikbaar en is uit je winkelmand gehaald.')
            ->assertSee('€ 6,50');

        $this->assertSame([$this->tiramisu->id => 1], session('cart'));
    }

    public function test_gerecht_dat_niet_meer_bestaat_wordt_weggehaald_met_melding(): void
    {
        $this->withSession(['cart' => [999 => 1, $this->tiramisu->id => 1]])
            ->get('/winkelmand')
            ->assertSee('Een gerecht bestaat niet meer en is uit je winkelmand gehaald.');

        $this->assertSame([$this->tiramisu->id => 1], session('cart'));
    }

    // --- Rollen ---

    public function test_klant_kan_winkelmand_gebruiken(): void
    {
        $klant = User::factory()->create(['role' => 'klant']);

        $this->actingAs($klant)->post('/winkelmand', ['dish_id' => $this->carbonara->id]);

        $this->actingAs($klant)->get('/winkelmand')->assertOk()->assertSee('Pasta Carbonara');
        $this->actingAs($klant)->get('/')->assertSee('Winkelmand (1)')->assertSee('In winkelmand');
    }

    public function test_medewerkers_zien_en_gebruiken_geen_winkelmand(): void
    {
        foreach (['eigenaar', 'keuken', 'bezorger'] as $rol) {
            $user = User::factory()->create(['role' => $rol]);

            // Geen link en geen knop op het menu
            $this->actingAs($user)->get('/')
                ->assertDontSee('Winkelmand (')
                ->assertDontSee('In winkelmand');

            // Ook niet door zelf een formulier te sturen
            $this->actingAs($user)->get('/winkelmand')->assertForbidden();
            $this->actingAs($user)->post('/winkelmand', ['dish_id' => $this->carbonara->id])->assertForbidden();
            $this->actingAs($user)->patch("/winkelmand/{$this->carbonara->id}", ['quantity' => 2])->assertForbidden();
            $this->actingAs($user)->delete("/winkelmand/{$this->carbonara->id}")->assertForbidden();
        }

        $this->assertNull(session('cart'));
    }

    // --- Inloggen en registreren ---

    public function test_winkelmand_blijft_bewaard_na_inloggen(): void
    {
        $klant = User::factory()->create(['role' => 'klant']);

        // Als gast iets in de winkelmand leggen
        $this->post('/winkelmand', ['dish_id' => $this->carbonara->id]);

        $this->post('/login', ['email' => $klant->email, 'password' => 'password']);
        $this->assertAuthenticatedAs($klant);

        $this->assertSame([$this->carbonara->id => 1], session('cart'));
        $this->get('/winkelmand')->assertSee('Pasta Carbonara');
    }

    public function test_winkelmand_blijft_bewaard_na_registreren(): void
    {
        $this->post('/winkelmand', ['dish_id' => $this->tiramisu->id]);

        $this->post('/register', [
            'name' => 'Nieuwe Klant',
            'email' => 'nieuw@restaurant.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
        $this->assertAuthenticated();

        $this->get('/winkelmand')->assertSee('Tiramisu');
    }
}
