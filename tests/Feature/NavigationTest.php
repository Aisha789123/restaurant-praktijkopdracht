<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * De vaste balk bovenaan: per rol de juiste links, de huidige pagina gemarkeerd.
 */
class NavigationTest extends TestCase
{
    use RefreshDatabase;

    // Alleen de bovenbalk uit de pagina, zodat knoppen elders op de pagina niet meetellen
    private function header(TestResponse $response): string
    {
        $html = $response->assertOk()->getContent();
        $start = strpos($html, '<header');

        return substr($html, $start, strpos($html, '</header>') - $start);
    }

    // Bovenste rij: logo en (op een groot scherm) naam, profiel en uitloggen
    private function topRow(string $header): string
    {
        return substr($header, 0, strpos($header, '<nav'));
    }

    // Tweede rij: alleen de links van de rol (zonder het stukje voor mobiel onderaan)
    private function roleRow(string $header): string
    {
        $nav = substr($header, strpos($header, '<nav'));

        return substr($nav, 0, strpos($nav, 'lg:hidden flex flex-col'));
    }

    // Onderaan het uitgeklapte menu op mobiel
    private function mobileBottom(string $header): string
    {
        return substr($header, strpos($header, 'lg:hidden flex flex-col'));
    }

    // De tekst van alle links, in volgorde
    private function links(string $header): array
    {
        preg_match_all('/<a [^>]*>(.*?)<\/a>/s', $header, $matches);

        return array_map(fn ($text) => trim(html_entity_decode(strip_tags($text))), $matches[1]);
    }

    // De link die als "huidige pagina" is gemarkeerd
    private function current(string $header): ?string
    {
        preg_match('/<a [^>]*aria-current="page"[^>]*>(.*?)<\/a>/s', $header, $match);

        return isset($match[1]) ? trim(html_entity_decode(strip_tags($match[1]))) : null;
    }

    public function test_gast_ziet_menu_winkelmand_inloggen_en_registreren(): void
    {
        $header = $this->header($this->get('/'));

        $this->assertSame(['Bakkie Pasta', 'Inloggen', 'Registreren'], $this->links($this->topRow($header)));
        $this->assertSame(['Menu', '🛒 Winkelmand (0)'], $this->links($this->roleRow($header)));
        $this->assertSame(['Inloggen', 'Registreren'], $this->links($this->mobileBottom($header)));
        $this->assertSame('Menu', $this->current($header));
        $this->assertStringNotContainsString('Uitloggen', $header);
        $this->assertStringContainsString('Menu ☰', $header);
    }

    public function test_klant_ziet_eigen_links_en_geen_eigenaarslinks(): void
    {
        $klant = User::factory()->create(['role' => 'klant', 'name' => 'Kim']);

        $header = $this->header($this->actingAs($klant)->get('/'));

        $this->assertSame(['Bakkie Pasta', 'Profiel'], $this->links($this->topRow($header)));
        $this->assertSame(['Menu', '🛒 Winkelmand (0)', 'Mijn bestellingen'], $this->links($this->roleRow($header)));
        $this->assertStringContainsString('Uitloggen', $this->topRow($header));
        $this->assertStringContainsString('Hoi Kim', $this->topRow($header));

        // Geen enkele link van de eigenaar of de medewerkers
        foreach (['Overzicht', 'Gerechten', 'Voorraad', 'Rooster', 'Openingstijden', 'Medewerkers', 'Keuken', 'Bezorgen'] as $label) {
            $this->assertNotContains($label, $this->links($header));
        }
        $this->assertStringNotContainsString('/eigenaar', $header);
        $this->assertStringNotContainsString('Inloggen', $header);
        $this->assertStringNotContainsString('Registreren', $header);
    }

    public function test_eigenaar_ziet_alle_beheerlinks(): void
    {
        $eigenaar = User::factory()->create(['role' => 'eigenaar']);

        $header = $this->header($this->actingAs($eigenaar)->get(route('eigenaar.dashboard')));

        $this->assertSame([
            'Overzicht', 'Gerechten', 'Voorraad', 'Bestellingen', 'Rooster',
            'Openingstijden', 'Medewerkers', 'Menu bekijken',
        ], $this->links($this->roleRow($header)));
        $this->assertSame('Overzicht', $this->current($header));

        // Profiel en uitloggen staan in de bovenste rij, niet tussen de links van de rol
        $this->assertSame(['Bakkie Pasta', 'Profiel'], $this->links($this->topRow($header)));
        $this->assertStringContainsString('Hoi', $this->topRow($header));
        $this->assertStringContainsString('Uitloggen', $this->topRow($header));
        $this->assertStringNotContainsString('Uitloggen', $this->roleRow($header));
        $this->assertStringNotContainsString('Winkelmand', $header);
    }

    public function test_keuken_ziet_keuken_beschikbaarheid_en_rooster(): void
    {
        $kok = User::factory()->create(['role' => 'keuken']);

        $header = $this->header($this->actingAs($kok)->get(route('keuken.dashboard')));

        $this->assertSame(['Keuken', 'Mijn beschikbaarheid', 'Mijn rooster'], $this->links($this->roleRow($header)));
        $this->assertSame(['Bakkie Pasta', 'Profiel'], $this->links($this->topRow($header)));
        $this->assertSame('Keuken', $this->current($header));
        $this->assertStringContainsString('Uitloggen', $this->topRow($header));
    }

    public function test_bezorger_ziet_bezorgen_beschikbaarheid_en_rooster(): void
    {
        $bezorger = User::factory()->create(['role' => 'bezorger']);

        $header = $this->header($this->actingAs($bezorger)->get(route('bezorger.dashboard')));

        $this->assertSame(['Bezorgen', 'Mijn beschikbaarheid', 'Mijn rooster'], $this->links($this->roleRow($header)));
        $this->assertSame(['Bakkie Pasta', 'Profiel'], $this->links($this->topRow($header)));
        $this->assertSame('Bezorgen', $this->current($header));
    }

    public function test_op_mobiel_staan_profiel_en_uitloggen_onderaan_het_menu(): void
    {
        $eigenaar = User::factory()->create(['role' => 'eigenaar', 'name' => 'Eva']);

        $header = $this->header($this->actingAs($eigenaar)->get(route('eigenaar.dashboard')));
        $nav = substr($header, strpos($header, '<nav'));

        // In het uitklapmenu: eerst de links van de rol, daarna naam, Profiel en Uitloggen
        $this->assertSame(['Profiel'], $this->links($this->mobileBottom($header)));
        $this->assertStringContainsString('Hoi Eva', $this->mobileBottom($header));
        $this->assertStringContainsString('Uitloggen', $this->mobileBottom($header));
        $this->assertLessThan(strpos($nav, 'Hoi Eva'), strpos($nav, 'Menu bekijken'));
        $this->assertStringContainsString('Menu ☰', $header);
    }

    public function test_huidige_pagina_is_gemarkeerd_ook_op_subpaginas(): void
    {
        $eigenaar = User::factory()->create(['role' => 'eigenaar']);
        $bezorger = User::factory()->create(['role' => 'bezorger']);

        $this->assertSame('Gerechten', $this->current($this->header($this->actingAs($eigenaar)->get(route('eigenaar.gerechten.create')))));
        $this->assertSame('Rooster', $this->current($this->header($this->actingAs($eigenaar)->get(route('eigenaar.rooster.index')))));
        $this->assertSame('Profiel', $this->current($this->header($this->actingAs($eigenaar)->get(route('profile.edit')))));
        $this->assertSame('Mijn rooster', $this->current($this->header($this->actingAs($bezorger)->get(route('rooster.mijn')))));
        $this->assertSame('Mijn beschikbaarheid', $this->current($this->header($this->actingAs($bezorger)->get(route('rooster.beschikbaarheid')))));
    }

    public function test_logo_gaat_naar_het_eigen_startscherm(): void
    {
        $logo = fn (string $header) => preg_match('/<a href="([^"]+)"[^>]*>\s*Bakkie Pasta/', $header, $m) ? $m[1] : null;

        $this->assertSame(route('menu'), $logo($this->header($this->get('/'))));
        $this->assertSame(route('menu'), $logo($this->header($this->actingAs(User::factory()->create(['role' => 'klant']))->get('/'))));
        $this->assertSame(route('eigenaar.dashboard'), $logo($this->header($this->actingAs(User::factory()->create(['role' => 'eigenaar']))->get('/'))));
        $this->assertSame(route('keuken.dashboard'), $logo($this->header($this->actingAs(User::factory()->create(['role' => 'keuken']))->get('/'))));
        $this->assertSame(route('bezorger.dashboard'), $logo($this->header($this->actingAs(User::factory()->create(['role' => 'bezorger']))->get('/'))));
    }

    public function test_hoi_naam_is_geen_link(): void
    {
        $klant = User::factory()->create(['role' => 'klant', 'name' => 'Kim']);

        $header = $this->header($this->actingAs($klant)->get('/'));

        $this->assertStringContainsString('Hoi Kim', $header);
        $this->assertNotContains('Hoi Kim', $this->links($header));
    }

    public function test_geen_losse_roosterknoppen_meer_buiten_de_balk(): void
    {
        $kok = User::factory()->create(['role' => 'keuken']);

        // "Mijn rooster" staat maar één keer op de pagina: in de balk
        $html = $this->actingAs($kok)->get(route('rooster.beschikbaarheid'))->getContent();
        $this->assertSame(1, substr_count($html, 'href="'.route('rooster.mijn').'"'));
    }
}
