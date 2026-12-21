<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Dish;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bestellen en de winkelmand rond sluitingstijd. Open van 16:00 tot 22:00.
 */
class ClosedOrderingTest extends TestCase
{
    use RefreshDatabase;

    private Dish $carbonara;

    private User $klant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->openEveryDay('16:00', '22:00');

        $pasta = Category::create(['name' => 'Pasta']);
        $this->carbonara = Dish::create(['category_id' => $pasta->id, 'name' => 'Pasta Carbonara', 'price_cents' => 1250]);
        $this->klant = User::factory()->create(['role' => 'klant']);
    }

    // Klant met 1 x carbonara en een gecontroleerd adres (12,50 + 2,50 = 15,00)
    private function klantMetWinkelmand(): static
    {
        return $this->actingAs($this->klant)->withSession([
            'cart' => [$this->carbonara->id => 1],
            'checkout_address' => [
                'postcode' => '1071DJ', 'huisnummer' => 6, 'toevoeging' => null,
                'weergavenaam' => 'Museumplein 6, 1071DJ Amsterdam', 'meters' => 2363, 'fee_cents' => 250,
            ],
        ]);
    }

    // Lees de token van de afrekenpagina, zoals de browser hem zou meesturen
    private function tokenFromCheckout(): string
    {
        $html = $this->klantMetWinkelmand()->get('/afrekenen')->getContent();
        preg_match('/name="checkout_token" value="([^"]+)"/', $html, $match);

        return $match[1];
    }

    private function form(string $token): array
    {
        return ['postcode' => '1071DJ', 'huisnummer' => '6', 'toevoeging' => '', 'expected_total_cents' => 1500, 'checkout_token' => $token];
    }

    public function test_oude_pagina_na_sluitingstijd_bestelt_niet_en_winkelmand_blijft(): void
    {
        // Om 21:58 opent de klant de afrekenpagina (nog open)
        $this->travelToLocal('2026-12-16 21:58');
        $token = $this->tokenFromCheckout();

        // Om 22:00 klikt hij pas op Bestellen
        $this->travelToLocal('2026-12-16 22:00');
        $this->klantMetWinkelmand()
            ->post('/afrekenen/bestellen', $this->form($token))
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors(['order' => 'We zijn nu gesloten, dus bestellen kan nu niet. Gesloten, morgen open om 16:00. Je winkelmand blijft bewaard.']);

        $this->assertSame(0, Order::count());
        $this->assertSame([$this->carbonara->id => 1], session('cart'));
        $this->assertNotNull(session('checkout_address'));
    }

    public function test_zelfgemaakt_formulier_buiten_openingstijden_werkt_niet(): void
    {
        $this->travelToLocal('2026-12-16 10:00');

        $this->klantMetWinkelmand()
            ->post('/afrekenen/bestellen', $this->form('6f2b1c1e-1111-4222-8333-944455556666'))
            ->assertSessionHasErrors('order');

        $this->assertSame(0, Order::count());
    }

    public function test_dubbele_klik_na_sluitingstijd_gaat_naar_de_gelukte_bestelling(): void
    {
        $this->travelToLocal('2026-12-16 21:59');
        $token = $this->tokenFromCheckout();
        $this->klantMetWinkelmand()->post('/afrekenen/bestellen', $this->form($token));
        $order = Order::sole();

        // De tweede klik komt pas binnen als we dicht zijn
        $this->travelToLocal('2026-12-16 22:00');
        $this->klantMetWinkelmand()
            ->post('/afrekenen/bestellen', $this->form($token))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame(1, Order::count());
    }

    public function test_dicht_dan_staat_bestellen_uit_met_uitleg(): void
    {
        $this->travelToLocal('2026-12-16 23:00');

        $html = $this->klantMetWinkelmand()->get('/afrekenen')
            ->assertOk()
            ->assertSee('Gesloten, morgen open om 16:00')
            ->assertSee('We zijn nu gesloten, dus bestellen kan nu niet.')
            ->assertSee('Je winkelmand blijft bewaard.')
            ->getContent();

        $this->assertMatchesRegularExpression('/<button id="bestellen"[^>]*\sdisabled[\s>]/', $html);
    }

    public function test_open_dan_staat_bestellen_aan(): void
    {
        $html = $this->klantMetWinkelmand()->get('/afrekenen')
            ->assertSee('Nu open tot 22:00')
            ->assertDontSee('We zijn nu gesloten')
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/<button id="bestellen"[^>]*\sdisabled[\s>]/', $html);
    }

    public function test_winkelmand_werkt_ook_als_we_dicht_zijn(): void
    {
        $this->travelToLocal('2026-12-16 23:00');

        $this->post('/winkelmand', ['dish_id' => $this->carbonara->id])->assertSessionHasNoErrors();
        $this->patch("/winkelmand/{$this->carbonara->id}", ['quantity' => 3]);

        $this->assertSame([$this->carbonara->id => 3], session('cart'));
        $this->get('/winkelmand')->assertOk()->assertSee('€ 37,50')->assertSee('Gesloten, morgen open om 16:00');
    }

    public function test_alle_weekdagen_dicht_dan_kan_niemand_bestellen(): void
    {
        $this->openEveryDay(null, null);

        $this->klantMetWinkelmand()->get('/afrekenen')->assertSee('Gesloten');
        $this->klantMetWinkelmand()
            ->post('/afrekenen/bestellen', $this->form('6f2b1c1e-1111-4222-8333-944455556666'))
            ->assertSessionHasErrors(['order' => 'We zijn nu gesloten, dus bestellen kan nu niet. Gesloten. Je winkelmand blijft bewaard.']);

        $this->assertSame(0, Order::count());
    }

    public function test_keuken_en_bezorger_maken_bestellingen_af_na_sluitingstijd(): void
    {
        // Om 21:55 besteld
        $this->travelToLocal('2026-12-16 21:55');
        $this->klantMetWinkelmand()->post('/afrekenen/bestellen', $this->form($this->tokenFromCheckout()));
        $order = Order::sole();

        // Na sluitingstijd gewoon afmaken
        $this->travelToLocal('2026-12-16 22:30');
        $kok = User::factory()->create(['role' => 'keuken']);
        $bezorger = User::factory()->create(['role' => 'bezorger']);

        $this->actingAs($kok)->get('/keuken')->assertOk()->assertSee('#'.$order->id);
        $this->actingAs($kok)->patch(route('keuken.start', $order))->assertSessionHas('status');
        $this->actingAs($kok)->patch(route('keuken.ready', $order))->assertSessionHas('status');
        $this->actingAs($bezorger)->patch(route('bezorger.pickup', $order))->assertSessionHas('status');

        $this->travelToLocal('2026-12-16 23:10');
        $this->actingAs($bezorger)->patch(route('bezorger.deliver', $order))->assertSessionHas('status');

        $this->assertSame('bezorgd', $order->fresh()->status);
    }
}
