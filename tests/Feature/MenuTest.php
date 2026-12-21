<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Dish;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    public function test_gast_ziet_het_menu(): void
    {
        $pasta = Category::create(['name' => 'Pasta']);
        Dish::create(['category_id' => $pasta->id, 'name' => 'Pasta Carbonara', 'price_cents' => 1250]);

        // Niet ingelogd naar de homepage
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Pasta');
        $response->assertSee('Pasta Carbonara');
        $response->assertSee('€ 12,50');
        $response->assertSee('Inloggen');
        $response->assertSee('Registreren');
    }

    public function test_uitgezet_gerecht_is_niet_zichtbaar(): void
    {
        $desserts = Category::create(['name' => 'Desserts']);
        Dish::create(['category_id' => $desserts->id, 'name' => 'Tiramisu', 'price_cents' => 650]);
        Dish::create(['category_id' => $desserts->id, 'name' => 'Geheime Taart', 'price_cents' => 700, 'is_available' => false]);

        $response = $this->get('/');

        $response->assertSee('Tiramisu');
        $response->assertDontSee('Geheime Taart');
    }
}
