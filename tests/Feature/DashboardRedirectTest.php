<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_eigenaar_gaat_naar_eigenaarsscherm(): void
    {
        $user = User::factory()->create(['role' => 'eigenaar']);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('eigenaar.dashboard'));
    }

    public function test_keuken_gaat_naar_keukenscherm(): void
    {
        $user = User::factory()->create(['role' => 'keuken']);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('keuken.dashboard'));
    }

    public function test_bezorger_gaat_naar_bezorgerscherm(): void
    {
        $user = User::factory()->create(['role' => 'bezorger']);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('bezorger.dashboard'));
    }

    public function test_klant_gaat_naar_het_menu(): void
    {
        $user = User::factory()->create(['role' => 'klant']);

        $this->actingAs($user)->get('/dashboard')->assertRedirect(route('menu'));
    }

    public function test_ingelogde_gebruiker_ziet_hoi_en_uitloggen_op_menu(): void
    {
        $user = User::factory()->create(['name' => 'Sam']);

        $response = $this->actingAs($user)->get('/');

        $response->assertSee('Hoi Sam');
        $response->assertSee('Uitloggen');
        $response->assertDontSee('Registreren');
    }
}
