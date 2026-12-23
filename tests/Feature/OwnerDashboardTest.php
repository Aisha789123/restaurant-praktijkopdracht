<?php

namespace Tests\Feature;

use App\Models\Ingredient;
use App\Models\Order;
use App\Models\RosterWeek;
use App\Models\User;
use App\Services\Roster;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Het eigenaarsscherm: kleine getallen op de kaarten.
 */
class OwnerDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function order(string $status): void
    {
        $order = new Order;
        $order->customer_name = 'Kim Klant';
        $order->status = $status;
        $order->postcode = '1071DJ';
        $order->huisnummer = 6;
        $order->address = 'Museumplein 6, 1071DJ Amsterdam';
        $order->distance_meters = 2363;
        $order->subtotal_cents = 1250;
        $order->delivery_fee_cents = 250;
        $order->total_cents = 1500;
        $order->checkout_token = (string) Str::uuid();
        $order->save();
    }

    private function dashboard(): string
    {
        $eigenaar = User::factory()->create(['role' => 'eigenaar']);

        return $this->actingAs($eigenaar)->get(route('eigenaar.dashboard'))->assertOk()->getContent();
    }

    public function test_aantal_open_bestellingen(): void
    {
        $this->order('ontvangen');
        $this->order('onderweg');
        $this->order('bezorgd');
        $this->order('geannuleerd');

        $this->assertStringContainsString('2 open', $this->dashboard());
    }

    public function test_voorraad_telt_op_en_bijna_op_en_is_rood_als_iets_op_is(): void
    {
        Ingredient::create(['name' => 'Aardappel', 'unit' => 'stuks', 'stock' => 100, 'low_stock_threshold' => 10]);
        Ingredient::create(['name' => 'Kaas', 'unit' => 'gram', 'stock' => 50, 'low_stock_threshold' => 100]);

        $html = $this->dashboard();
        $this->assertStringContainsString('1 op of bijna op', $html);
        $this->assertDoesNotMatchRegularExpression('/bg-red-700 text-white">\s*1 op of bijna op/', $html);

        Ingredient::create(['name' => 'Spekjes', 'unit' => 'gram', 'stock' => 0, 'low_stock_threshold' => 100]);

        $html = $this->dashboard();
        $this->assertStringContainsString('2 op of bijna op', $html);
        $this->assertMatchesRegularExpression('/bg-red-700 text-white">\s*2 op of bijna op/', $html);
    }

    public function test_rooster_van_volgende_week_concept_of_vastgesteld(): void
    {
        $this->assertStringContainsString('Volgende week: concept', $this->dashboard());

        $nextMonday = Roster::weekStart()->addWeek()->format('Y-m-d');
        RosterWeek::create(['week_start' => $nextMonday, 'published_at' => now()]);

        $this->assertStringContainsString('Volgende week: vastgesteld', $this->dashboard());
    }

    public function test_geen_terug_link_naar_eigenaarsscherm_op_paginas_in_de_balk(): void
    {
        $eigenaar = User::factory()->create(['role' => 'eigenaar']);

        foreach (['gerechten', 'voorraad', 'bestellingen', 'rooster', 'openingstijden', 'medewerkers'] as $page) {
            $html = $this->actingAs($eigenaar)->get(route("eigenaar.$page.index"))->assertOk()->getContent();
            $this->assertStringNotContainsString('← Eigenaarsscherm', $html, $page);
        }
    }
}
