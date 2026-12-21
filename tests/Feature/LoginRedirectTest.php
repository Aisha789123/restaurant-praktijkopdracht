<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Dish;
use App\Models\User;
use App\Services\LoginRedirect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginRedirectTest extends TestCase
{
    use RefreshDatabase;

    // Inloggen met het standaardwachtwoord van de factory
    private function login(User $user)
    {
        return $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    }

    public function test_klant_die_inlogt_vanaf_afrekenen_komt_daar_terug(): void
    {
        $pasta = Category::create(['name' => 'Pasta']);
        $dish = Dish::create(['category_id' => $pasta->id, 'name' => 'Pasta Pesto', 'price_cents' => 1095]);
        $klant = User::factory()->create(['role' => 'klant']);

        $this->withSession(['cart' => [$dish->id => 1]])->get('/afrekenen')->assertRedirect(route('login'));

        $this->login($klant)->assertRedirect(route('checkout.show'));
    }

    public function test_eigenaar_die_inlogt_na_afrekenen_krijgt_geen_403(): void
    {
        // Als gast op /afrekenen geweest; Laravel onthoudt die pagina
        $this->get('/afrekenen');

        // De eigenaar logt in: niet naar /afrekenen (403), maar naar het eigen scherm
        $eigenaar = User::factory()->create(['role' => 'eigenaar']);
        $this->login($eigenaar)->assertRedirect(route('dashboard', absolute: false));
        $this->get('/dashboard')->assertRedirect(route('eigenaar.dashboard'));
    }

    public function test_keuken_die_inlogt_na_eigenaarspagina_gaat_naar_eigen_scherm(): void
    {
        $this->get('/eigenaar/gerechten');

        $this->login(User::factory()->create(['role' => 'keuken']))
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_klant_die_inlogt_na_keukenscherm_gaat_naar_eigen_scherm(): void
    {
        $this->get('/keuken');

        $this->login(User::factory()->create(['role' => 'klant']))
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_juiste_rol_komt_wel_terug_op_de_onthouden_pagina(): void
    {
        $this->get('/eigenaar/gerechten');
        $this->login(User::factory()->create(['role' => 'eigenaar']))->assertRedirect(route('eigenaar.gerechten.index'));

        auth()->logout();

        $this->get('/bezorger');
        $this->login(User::factory()->create(['role' => 'bezorger']))->assertRedirect(route('bezorger.dashboard'));
    }

    public function test_registreren_met_onthouden_pagina_van_andere_rol(): void
    {
        $this->get('/keuken');

        // Een nieuwe gebruiker is altijd klant, dus niet naar de keuken
        $this->post('/register', [
            'name' => 'Nieuwe Klant',
            'email' => 'nieuw@restaurant.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_onthouden_pagina_wordt_daarna_vergeten(): void
    {
        $this->get('/eigenaar/gerechten');
        $this->login(User::factory()->create(['role' => 'keuken']));

        $this->assertNull(session('url.intended'));
    }

    public function test_pagina_van_een_andere_site_wordt_genegeerd(): void
    {
        $this->withSession(['url.intended' => 'https://andere-site.example/eigenaar'])
            ->login(User::factory()->create(['role' => 'klant']))
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_rol_mag_pagina_openen(): void
    {
        $klant = User::factory()->make(['role' => 'klant']);
        $keuken = User::factory()->make(['role' => 'keuken']);
        $eigenaar = User::factory()->make(['role' => 'eigenaar']);

        // Pagina's met role:...
        $this->assertTrue(LoginRedirect::roleMayVisit($klant, url('/afrekenen')));
        $this->assertFalse(LoginRedirect::roleMayVisit($eigenaar, url('/afrekenen')));
        $this->assertTrue(LoginRedirect::roleMayVisit($keuken, url('/keuken')));
        $this->assertFalse(LoginRedirect::roleMayVisit($klant, url('/keuken')));
        $this->assertTrue(LoginRedirect::roleMayVisit($eigenaar, url('/eigenaar/medewerkers')));

        // De winkelmand is alleen voor klanten (en gasten)
        $this->assertTrue(LoginRedirect::roleMayVisit($klant, url('/winkelmand')));
        $this->assertFalse(LoginRedirect::roleMayVisit($keuken, url('/winkelmand')));

        // Pagina's voor iedereen
        $this->assertTrue(LoginRedirect::roleMayVisit($keuken, url('/')));
        $this->assertTrue(LoginRedirect::roleMayVisit($keuken, url('/profile')));

        // Onbekende pagina
        $this->assertFalse(LoginRedirect::roleMayVisit($klant, url('/bestaat-niet')));
    }
}
