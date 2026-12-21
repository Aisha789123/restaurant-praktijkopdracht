<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Dish;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    private Dish $carbonara;

    private Dish $tiramisu;

    private User $klant;

    protected function setUp(): void
    {
        parent::setUp();

        $pasta = Category::create(['name' => 'Pasta']);
        $this->carbonara = Dish::create(['category_id' => $pasta->id, 'name' => 'Pasta Carbonara', 'price_cents' => 1250]);
        $this->tiramisu = Dish::create(['category_id' => $pasta->id, 'name' => 'Tiramisu', 'price_cents' => 650]);
        $this->klant = User::factory()->create(['name' => 'Kim Klant', 'role' => 'klant']);

        // De zaak is open: de vaste testtijd (woensdag 18:00) valt tussen 16:00 en 22:00
        $this->openEveryDay();
    }

    // Een gecontroleerd adres zoals de server het in de sessie zet
    private function checkedAddress(?int $feeCents = 250): array
    {
        return [
            'postcode' => '1071DJ',
            'huisnummer' => 6,
            'toevoeging' => null,
            'weergavenaam' => 'Museumplein 6, 1071DJ Amsterdam',
            'meters' => 2363,
            'fee_cents' => $feeCents,
        ];
    }

    // Klant met 2 x carbonara en 1 x tiramisu en een gecontroleerd adres
    private function klantMetWinkelmand(?int $feeCents = 250): static
    {
        return $this->actingAs($this->klant)->withSession([
            'cart' => [$this->carbonara->id => 2, $this->tiramisu->id => 1],
            'checkout_address' => $this->checkedAddress($feeCents),
        ]);
    }

    // Het formulier zoals de knop Bestellen het stuurt
    private function form(array $changes = []): array
    {
        return $changes + [
            'postcode' => '1071 dj',
            'huisnummer' => '6',
            'toevoeging' => '',
            // 2 x 12,50 + 6,50 + 2,50 bezorgen = 34,00
            'expected_total_cents' => 3400,
            'checkout_token' => (string) Str::uuid(),
        ];
    }

    // --- Een goede bestelling ---

    public function test_goede_bestelling_met_de_juiste_bedragen(): void
    {
        $response = $this->klantMetWinkelmand()->post('/afrekenen/bestellen', $this->form());

        $order = Order::with('items')->sole();
        $response->assertRedirect(route('orders.show', $order))
            ->assertSessionHas('status', 'Bedankt voor je bestelling! Je betaalt bij de bezorger.');

        $this->assertSame('ontvangen', $order->status);
        $this->assertSame($this->klant->id, $order->user_id);
        $this->assertSame('Kim Klant', $order->customer_name);
        $this->assertSame('Museumplein 6, 1071DJ Amsterdam', $order->address);
        $this->assertSame('1071DJ', $order->postcode);
        $this->assertSame(6, $order->huisnummer);
        $this->assertSame(2363, $order->distance_meters);
        $this->assertSame(3150, $order->subtotal_cents);
        $this->assertSame(250, $order->delivery_fee_cents);
        $this->assertSame(3400, $order->total_cents);

        // De regels zijn een kopie van naam en prijs
        $this->assertCount(2, $order->items);
        $carbonara = $order->items->firstWhere('dish_id', $this->carbonara->id);
        $this->assertSame('Pasta Carbonara', $carbonara->dish_name);
        $this->assertSame(1250, $carbonara->price_cents);
        $this->assertSame(2, $carbonara->quantity);

        // Winkelmand en gecontroleerd adres zijn leeg
        $this->assertNull(session('cart'));
        $this->assertNull(session('checkout_address'));
    }

    public function test_afrekenpagina_heeft_knop_bestellen_en_betalen_bij_bezorger(): void
    {
        $this->klantMetWinkelmand()
            ->get('/afrekenen')
            ->assertSee('formaction="'.route('checkout.order').'"', false)
            ->assertSee('name="expected_total_cents" value="3400"', false)
            ->assertSee('name="checkout_token"', false)
            ->assertSee('Je betaalt bij de bezorger.');
    }

    public function test_oude_prijs_blijft_staan_als_de_eigenaar_hem_verandert(): void
    {
        $this->klantMetWinkelmand()->post('/afrekenen/bestellen', $this->form());
        $order = Order::sole();

        // De eigenaar verandert later de prijs en de naam
        $this->carbonara->update(['price_cents' => 1595, 'name' => 'Carbonara Deluxe']);

        $item = $order->items()->where('dish_id', $this->carbonara->id)->sole();
        $this->assertSame(1250, $item->price_cents);
        $this->assertSame('Pasta Carbonara', $item->dish_name);
        $this->assertSame(3400, $order->fresh()->total_cents);

        $this->actingAs($this->klant)->get(route('orders.show', $order))
            ->assertSee('Pasta Carbonara')
            ->assertSee('€ 34,00')
            ->assertDontSee('Carbonara Deluxe');
    }

    public function test_bestelling_blijft_als_het_gerecht_wordt_verwijderd(): void
    {
        $this->klantMetWinkelmand()->post('/afrekenen/bestellen', $this->form());

        $this->carbonara->delete();

        $item = Order::sole()->items()->where('dish_name', 'Pasta Carbonara')->sole();
        $this->assertNull($item->dish_id);
    }

    public function test_bestelling_blijft_als_de_klant_zijn_account_verwijdert(): void
    {
        $this->klantMetWinkelmand()->post('/afrekenen/bestellen', $this->form());

        $this->actingAs($this->klant)->delete('/profile', ['password' => 'password']);

        $order = Order::sole();
        $this->assertNull($order->user_id);
        $this->assertSame('Kim Klant', $order->customer_name);
        $this->assertSame(2, $order->items()->count());
    }

    // --- Niet bestellen als er iets niet klopt ---

    public function test_gerecht_dat_net_uit_gaat_wordt_niet_besteld(): void
    {
        $this->carbonara->update(['is_available' => false]);

        $this->klantMetWinkelmand()
            ->post('/afrekenen/bestellen', $this->form())
            ->assertRedirect(route('cart.index'));

        $this->assertSame(0, Order::count());
        $this->get('/winkelmand')->assertSee('Pasta Carbonara is niet meer beschikbaar en is uit je winkelmand gehaald.');
    }

    public function test_ander_adres_dan_gecontroleerd_wordt_niet_besteld(): void
    {
        $this->klantMetWinkelmand()
            ->post('/afrekenen/bestellen', $this->form(['postcode' => '1078GZ', 'huisnummer' => '24']))
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors(['order' => 'Je adres is veranderd. Klik op Zoek adres om de bezorgkosten opnieuw te berekenen.']);

        $this->assertSame(0, Order::count());
    }

    public function test_andere_toevoeging_is_ook_een_ander_adres(): void
    {
        $this->klantMetWinkelmand()
            ->post('/afrekenen/bestellen', $this->form(['toevoeging' => 'H']))
            ->assertSessionHasErrors('order');

        $this->assertSame(0, Order::count());
    }

    public function test_zonder_gecontroleerd_adres_wordt_niet_besteld(): void
    {
        $this->actingAs($this->klant)
            ->withSession(['cart' => [$this->carbonara->id => 1]])
            ->post('/afrekenen/bestellen', $this->form())
            ->assertSessionHasErrors('order');

        $this->assertSame(0, Order::count());
    }

    public function test_te_ver_weg_wordt_niet_besteld(): void
    {
        $this->klantMetWinkelmand(feeCents: null)
            ->post('/afrekenen/bestellen', $this->form())
            ->assertSessionHasErrors(['order' => 'Wij bezorgen niet op dit adres.']);

        $this->assertSame(0, Order::count());
    }

    public function test_te_ver_weg_heeft_een_uitgeschakelde_knop(): void
    {
        $this->klantMetWinkelmand(feeCents: null)
            ->get('/afrekenen')
            ->assertSee('id="bestellen" type="submit" form="adres-form" formaction="'.route('checkout.order').'" disabled', false);
    }

    public function test_veranderd_totaal_wordt_niet_besteld_en_toont_nieuw_totaal(): void
    {
        // De eigenaar verandert de prijs nadat de klant de pagina zag (die toonde 34,00)
        $this->carbonara->update(['price_cents' => 1300]);

        $this->klantMetWinkelmand()
            ->post('/afrekenen/bestellen', $this->form())
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors([
                'order' => 'Let op: het totaal is veranderd naar € 35,00. Controleer je bestelling en klik nog een keer op Bestellen.',
            ]);

        $this->assertSame(0, Order::count());

        // De pagina toont nu het nieuwe totaal, en daarmee kan de klant wel bestellen
        $this->get('/afrekenen')->assertSee('€ 35,00');
        $this->post('/afrekenen/bestellen', $this->form(['expected_total_cents' => 3500]));
        $this->assertSame(3500, Order::sole()->total_cents);
    }

    public function test_een_bedrag_uit_de_browser_wordt_nooit_gebruikt(): void
    {
        // Iemand stuurt zelf een lager totaal: dat klopt niet, dus geen bestelling
        $this->klantMetWinkelmand()
            ->post('/afrekenen/bestellen', $this->form(['expected_total_cents' => 1, 'total_cents' => 1, 'delivery_fee_cents' => 0]))
            ->assertSessionHasErrors('order');

        $this->assertSame(0, Order::count());
    }

    public function test_lege_winkelmand_gaat_terug_naar_winkelmand(): void
    {
        $this->actingAs($this->klant)
            ->withSession(['checkout_address' => $this->checkedAddress()])
            ->post('/afrekenen/bestellen', $this->form())
            ->assertRedirect(route('cart.index'));

        $this->assertSame(0, Order::count());
    }

    public function test_zonder_token_wordt_niet_besteld(): void
    {
        $this->klantMetWinkelmand()
            ->post('/afrekenen/bestellen', $this->form(['checkout_token' => '']))
            ->assertSessionHasErrors(['checkout_token' => 'Er ging iets mis. Laad de pagina opnieuw en probeer het nog een keer.']);

        $this->assertSame(0, Order::count());
    }

    // --- Dubbel klikken ---

    public function test_twee_keer_klikken_geeft_een_bestelling(): void
    {
        $form = $this->form();

        $first = $this->klantMetWinkelmand()->post('/afrekenen/bestellen', $form);

        // Tweede klik met dezelfde token, net als de browser zou doen (winkelmand nog in die aanvraag)
        $second = $this->klantMetWinkelmand()->post('/afrekenen/bestellen', $form);

        $order = Order::sole();
        $first->assertRedirect(route('orders.show', $order));
        $second->assertRedirect(route('orders.show', $order));
        $this->assertSame(2, $order->items()->count());
    }

    public function test_nieuwe_afrekenpagina_geeft_nieuwe_token(): void
    {
        $first = $this->klantMetWinkelmand()->get('/afrekenen')->getContent();
        $second = $this->klantMetWinkelmand()->get('/afrekenen')->getContent();

        preg_match('/name="checkout_token" value="([^"]+)"/', $first, $a);
        preg_match('/name="checkout_token" value="([^"]+)"/', $second, $b);

        $this->assertTrue(Str::isUuid($a[1]));
        $this->assertNotSame($a[1], $b[1]);
    }

    public function test_token_van_iemand_anders_geeft_geen_bestelling(): void
    {
        $this->klantMetWinkelmand()->post('/afrekenen/bestellen', $form = $this->form());

        // Een andere klant probeert dezelfde token
        $ander = User::factory()->create(['role' => 'klant']);
        $this->actingAs($ander)
            ->withSession([
                'cart' => [$this->carbonara->id => 1],
                'checkout_address' => $this->checkedAddress(),
            ])
            ->post('/afrekenen/bestellen', ['expected_total_cents' => 1500] + $form)
            ->assertStatus(409);

        $this->assertSame(1, Order::count());
    }

    // --- Wie mag bestellen ---

    public function test_gast_moet_eerst_inloggen(): void
    {
        $this->withSession(['cart' => [$this->carbonara->id => 1]])
            ->post('/afrekenen/bestellen', $this->form())
            ->assertRedirect(route('login'));

        $this->assertSame(0, Order::count());
    }

    public function test_medewerkers_kunnen_niet_bestellen(): void
    {
        foreach (['eigenaar', 'keuken', 'bezorger'] as $rol) {
            $this->actingAs(User::factory()->create(['role' => $rol]))
                ->withSession(['cart' => [$this->carbonara->id => 1], 'checkout_address' => $this->checkedAddress()])
                ->post('/afrekenen/bestellen', $this->form())
                ->assertForbidden();
        }

        $this->assertSame(0, Order::count());
    }

    // --- De klant ziet zijn bestellingen ---

    public function test_klant_ziet_status_van_eigen_bestelling(): void
    {
        $this->klantMetWinkelmand()->post('/afrekenen/bestellen', $this->form());
        $order = Order::sole();

        $this->actingAs($this->klant)->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Bestelling #'.$order->id)
            ->assertSee('aria-current="step"', false)
            ->assertSee('<meta http-equiv="refresh" content="15">', false)
            ->assertSee('Je betaalt bij de bezorger.');
    }

    public function test_bezorgde_bestelling_ververst_niet_meer(): void
    {
        $this->klantMetWinkelmand()->post('/afrekenen/bestellen', $this->form());
        Order::query()->update(['status' => 'bezorgd']);

        $this->actingAs($this->klant)->get(route('orders.show', Order::sole()))
            ->assertDontSee('http-equiv="refresh"', false);
    }

    public function test_mijn_bestellingen_toont_alleen_eigen_bestellingen(): void
    {
        $this->klantMetWinkelmand()->post('/afrekenen/bestellen', $this->form());
        $mijn = Order::sole();

        $ander = User::factory()->create(['role' => 'klant']);
        $this->actingAs($ander)
            ->withSession(['cart' => [$this->tiramisu->id => 1], 'checkout_address' => $this->checkedAddress()])
            ->post('/afrekenen/bestellen', $this->form(['expected_total_cents' => 900]));
        $vanAnder = Order::where('user_id', $ander->id)->sole();

        $this->actingAs($this->klant)->get('/bestellingen')
            ->assertOk()
            ->assertSee('Bestelling #'.$mijn->id)
            ->assertDontSee('Bestelling #'.$vanAnder->id);

        // De bestelling van iemand anders openen kan niet
        $this->actingAs($this->klant)->get(route('orders.show', $vanAnder))->assertNotFound();
    }

    public function test_link_mijn_bestellingen_alleen_voor_klant(): void
    {
        $this->actingAs($this->klant)->get('/')->assertSee('Mijn bestellingen');

        foreach (['eigenaar', 'keuken', 'bezorger'] as $rol) {
            $user = User::factory()->create(['role' => $rol]);
            $this->actingAs($user)->get('/')->assertDontSee('Mijn bestellingen');
            $this->actingAs($user)->get('/bestellingen')->assertForbidden();
        }
    }
}
