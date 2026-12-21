<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ErrorPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_403_pagina_in_stijl_met_tekst_en_knop_naar_eigen_scherm(): void
    {
        $keuken = User::factory()->create(['role' => 'keuken']);

        $this->actingAs($keuken)->get('/eigenaar')
            ->assertForbidden()
            ->assertSee('Geen toegang')
            ->assertSee('Hier mag je niet komen.')
            ->assertSee('Bakkie Pasta')
            ->assertSee('Naar mijn scherm')
            ->assertSee(route('dashboard'));
    }

    public function test_403_voor_een_klant_heeft_knop_naar_het_menu(): void
    {
        $klant = User::factory()->create(['role' => 'klant']);

        $this->actingAs($klant)->get('/keuken')
            ->assertForbidden()
            ->assertSee('Hier mag je niet komen.')
            ->assertSee('Naar het menu')
            ->assertDontSee('Naar mijn scherm');
    }

    public function test_403_toont_de_eigen_tekst_van_de_winkelmand(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'bezorger']))
            ->get('/winkelmand')
            ->assertForbidden()
            ->assertSee('De winkelmand is alleen voor klanten.');
    }

    public function test_404_pagina_in_stijl_voor_een_gast(): void
    {
        $this->get('/bestaat-niet')
            ->assertNotFound()
            ->assertSee('Niet gevonden')
            ->assertSee('Bakkie Pasta')
            ->assertSee('Naar het menu')
            ->assertSee('Inloggen');
    }

    public function test_404_pagina_weet_wie_er_is_ingelogd(): void
    {
        $eigenaar = User::factory()->create(['name' => 'Eva Eigenaar', 'role' => 'eigenaar']);

        // Ook bij een onbekende url zie je je naam en de knop naar je eigen scherm
        $this->actingAs($eigenaar)->get('/bestaat-niet')
            ->assertNotFound()
            ->assertSee('Hoi Eva Eigenaar')
            ->assertSee('Naar mijn scherm');
    }

    public function test_bestelling_van_iemand_anders_geeft_de_404_pagina(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'klant']))
            ->get('/bestellingen/999')
            ->assertNotFound()
            ->assertSee('Niet gevonden');
    }
}
