<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    private function eigenaar(): User
    {
        return User::factory()->create(['role' => 'eigenaar']);
    }

    // Gegevens voor een nieuw account, met een rol naar keuze
    private function formulier(string $rol, string $email): array
    {
        return [
            'name' => 'Medewerker',
            'email' => $email,
            'role' => $rol,
            'password' => 'geheim-wachtwoord',
            'password_confirmation' => 'geheim-wachtwoord',
        ];
    }

    public function test_eigenaar_ziet_alleen_medewerkers_in_het_overzicht(): void
    {
        User::factory()->create(['name' => 'Kok Kim', 'role' => 'keuken']);
        User::factory()->create(['name' => 'Bezorger Bo', 'role' => 'bezorger']);
        User::factory()->create(['name' => 'Klant Kees', 'role' => 'klant']);

        $this->actingAs($this->eigenaar())
            ->get('/eigenaar/medewerkers')
            ->assertOk()
            ->assertSee('Kok Kim')
            ->assertSee('Bezorger Bo')
            ->assertDontSee('Klant Kees');
    }

    public function test_eigenaarsscherm_heeft_knoppen_gerechten_en_medewerkers(): void
    {
        $this->actingAs($this->eigenaar())
            ->get('/eigenaar')
            ->assertSee(route('eigenaar.gerechten.index'))
            ->assertSee(route('eigenaar.medewerkers.index'));
    }

    public function test_eigenaar_maakt_keuken_en_bezorger_en_die_kunnen_inloggen(): void
    {
        $eigenaar = $this->eigenaar();

        $this->actingAs($eigenaar)->post('/eigenaar/medewerkers', $this->formulier('keuken', 'kok@restaurant.test'))
            ->assertRedirect(route('eigenaar.medewerkers.index'));
        $this->actingAs($eigenaar)->post('/eigenaar/medewerkers', $this->formulier('bezorger', 'bezorger@restaurant.test'))
            ->assertRedirect(route('eigenaar.medewerkers.index'));

        $kok = User::where('email', 'kok@restaurant.test')->first();
        $this->assertSame('keuken', $kok->role);
        // Het wachtwoord is gehasht, dus niet als gewone tekst opgeslagen
        $this->assertNotSame('geheim-wachtwoord', $kok->password);
        $this->assertTrue(Hash::check('geheim-wachtwoord', $kok->password));

        $this->assertSame('bezorger', User::where('email', 'bezorger@restaurant.test')->value('role'));

        // Uitloggen als eigenaar en inloggen als kok: die komt op het keukenscherm
        auth()->logout();
        $this->post('/login', ['email' => 'kok@restaurant.test', 'password' => 'geheim-wachtwoord']);
        $this->assertAuthenticatedAs($kok);
        $this->get('/dashboard')->assertRedirect(route('keuken.dashboard'));

        // En nu de bezorger
        auth()->logout();
        $this->post('/login', ['email' => 'bezorger@restaurant.test', 'password' => 'geheim-wachtwoord']);
        $this->assertAuthenticated();
        $this->get('/dashboard')->assertRedirect(route('bezorger.dashboard'));
    }

    public function test_rol_eigenaar_wordt_geweigerd(): void
    {
        $this->actingAs($this->eigenaar())
            ->post('/eigenaar/medewerkers', $this->formulier('eigenaar', 'nep@restaurant.test'))
            ->assertSessionHasErrors(['role' => 'Kies keuken of bezorger.']);

        $this->assertDatabaseMissing('users', ['email' => 'nep@restaurant.test']);
    }

    public function test_rol_klant_wordt_ook_geweigerd(): void
    {
        $this->actingAs($this->eigenaar())
            ->post('/eigenaar/medewerkers', $this->formulier('klant', 'klant@restaurant.test'))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'klant@restaurant.test']);
    }

    public function test_wachtwoorden_moeten_hetzelfde_zijn(): void
    {
        $data = $this->formulier('keuken', 'kok@restaurant.test');
        $data['password_confirmation'] = 'iets-anders';

        $this->actingAs($this->eigenaar())
            ->post('/eigenaar/medewerkers', $data)
            ->assertSessionHasErrors(['password' => 'De twee wachtwoorden zijn niet hetzelfde.']);
    }

    public function test_e_mailadres_mag_niet_dubbel_zijn(): void
    {
        $eigenaar = $this->eigenaar();

        $this->actingAs($eigenaar)
            ->post('/eigenaar/medewerkers', $this->formulier('keuken', $eigenaar->email))
            ->assertSessionHasErrors(['email' => 'Dit e-mailadres is al in gebruik.']);
    }

    public function test_klant_kan_geen_accounts_maken(): void
    {
        $klant = User::factory()->create(['role' => 'klant']);

        $this->actingAs($klant)->get('/eigenaar/medewerkers')->assertForbidden();
        $this->actingAs($klant)->get('/eigenaar/medewerkers/nieuw')->assertForbidden();
        $this->actingAs($klant)
            ->post('/eigenaar/medewerkers', $this->formulier('keuken', 'kok@restaurant.test'))
            ->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'kok@restaurant.test']);
    }

    public function test_gast_kan_geen_accounts_maken(): void
    {
        $this->get('/eigenaar/medewerkers')->assertRedirect(route('login'));
        $this->post('/eigenaar/medewerkers', $this->formulier('keuken', 'kok@restaurant.test'))
            ->assertRedirect(route('login'));

        $this->assertDatabaseMissing('users', ['email' => 'kok@restaurant.test']);
    }

    public function test_registreren_met_role_eigenaar_maakt_toch_een_klant(): void
    {
        $this->post('/register', [
            'name' => 'Slimme Gast',
            'email' => 'slim@restaurant.test',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => 'eigenaar',
        ]);

        $this->assertSame('klant', User::where('email', 'slim@restaurant.test')->value('role'));
    }

    public function test_role_staat_niet_in_fillable(): void
    {
        $this->assertNotContains('role', (new User)->getFillable());
    }

    public function test_mislukt_inloggen_geeft_nederlandse_melding(): void
    {
        $this->post('/login', ['email' => 'niemand@restaurant.test', 'password' => 'fout'])
            ->assertSessionHasErrors(['email' => 'Dit e-mailadres of wachtwoord klopt niet.']);
    }

    public function test_inlogpaginas_zijn_in_het_nederlands_zonder_laravel_logo(): void
    {
        $this->get('/login')->assertOk()->assertSee('Wachtwoord vergeten?')->assertSee('Bakkie Pasta');
        $this->get('/register')->assertOk()->assertSee('Wachtwoord nog een keer');
        $this->get('/forgot-password')->assertOk()->assertSee('Stuur de link');
    }
}
