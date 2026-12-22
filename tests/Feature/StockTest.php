<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Dish;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\User;
use App\Services\Stock;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Voorraad voor de klant: uitverkocht, ingrediënten die wegvallen, bestellen, bezorgen en annuleren.
 * Pasta Carbonara = 100 gram spaghetti, 40 gram spekjes, 50 ml room (mag weg), 20 gram kaas (mag weg).
 */
class StockTest extends TestCase
{
    use RefreshDatabase;

    private Dish $carbonara;

    private Ingredient $spaghetti;

    private Ingredient $spekjes;

    private Ingredient $room;

    private Ingredient $kaas;

    private User $klant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->openEveryDay();

        $pasta = Category::create(['name' => 'Pasta']);
        $this->carbonara = Dish::create(['category_id' => $pasta->id, 'name' => 'Pasta Carbonara', 'price_cents' => 1250]);

        $this->spaghetti = Ingredient::create(['name' => 'Spaghetti', 'unit' => 'gram', 'stock' => 1000, 'low_stock_threshold' => 200]);
        $this->spekjes = Ingredient::create(['name' => 'Spekjes', 'unit' => 'gram', 'stock' => 1000, 'low_stock_threshold' => 100]);
        $this->room = Ingredient::create(['name' => 'Room', 'unit' => 'ml', 'stock' => 1000, 'low_stock_threshold' => 100]);
        $this->kaas = Ingredient::create(['name' => 'Kaas', 'unit' => 'gram', 'stock' => 1000, 'low_stock_threshold' => 100]);

        $this->carbonara->ingredients()->attach([
            $this->spaghetti->id => ['quantity' => 100, 'when_out' => 'gerecht'],
            $this->spekjes->id => ['quantity' => 40, 'when_out' => 'gerecht'],
            $this->room->id => ['quantity' => 50, 'when_out' => 'ingredient'],
            $this->kaas->id => ['quantity' => 20, 'when_out' => 'ingredient'],
        ]);

        $this->klant = User::factory()->create(['role' => 'klant']);
    }

    // Bestellen zoals de knop Bestellen dat doet: winkelmand + gecontroleerd adres in de sessie
    private function order(int $quantity = 1, ?User $klant = null)
    {
        return $this->actingAs($klant ?? $this->klant)
            ->withSession([
                'cart' => [$this->carbonara->id => $quantity],
                'checkout_address' => [
                    'postcode' => '1071DJ', 'huisnummer' => 6, 'toevoeging' => null,
                    'weergavenaam' => 'Museumplein 6, 1071DJ Amsterdam', 'meters' => 2363, 'fee_cents' => 250,
                ],
            ])
            ->post('/afrekenen/bestellen', [
                'postcode' => '1071DJ', 'huisnummer' => '6', 'toevoeging' => '',
                'expected_total_cents' => 1250 * $quantity + 250,
                'checkout_token' => (string) Str::uuid(),
            ]);
    }

    // Zet een bestelling door tot "onderweg" met deze bezorger
    private function onderweg(Order $order, User $bezorger): void
    {
        $order->status = 'onderweg';
        $order->courier_id = $bezorger->id;
        $order->ready_at = now();
        $order->save();
    }

    // --- Uitverkocht en ingrediënten die wegvallen ---

    public function test_uitverkocht_door_ingredient_met_keuze_gerecht(): void
    {
        // 30 gram spekjes, er is 40 nodig voor één portie
        $this->spekjes->update(['stock' => 30]);

        $this->get('/')
            ->assertSee('Pasta Carbonara')
            ->assertSee('Uitverkocht')
            ->assertDontSee('+ In winkelmand');

        // Ook niet in de winkelmand te krijgen met een eigen formulier
        $this->post('/winkelmand', ['dish_id' => $this->carbonara->id])
            ->assertSessionHasErrors(['dish_id' => 'Pasta Carbonara is uitverkocht.']);
        $this->assertNull(session('cart'));

        // En niet te bestellen
        $this->order()->assertSessionHasErrors(['order' => 'Pasta Carbonara is uitverkocht. Pas je winkelmand aan.']);
        $this->assertSame(0, Order::count());
    }

    public function test_alleen_ingredient_weg_en_wel_bestellen(): void
    {
        $this->room->update(['stock' => 0]);

        $this->get('/')
            ->assertSee('Pasta Carbonara, Room uitverkocht')
            ->assertSee('+ In winkelmand');

        $this->order()->assertRedirect();
        $order = Order::with('items')->sole();
        $this->assertSame(['Room'], $order->items->first()->missingIngredients());

        // De keuken ziet "zonder Room"
        $kok = User::factory()->create(['role' => 'keuken']);
        $this->actingAs($kok)->get('/keuken')->assertSee('zonder Room');

        // De klant ziet het ook
        $this->actingAs($this->klant)->get(route('orders.show', $order))->assertSee('zonder Room');
    }

    public function test_afrekenen_toont_zonder_ingredient(): void
    {
        $this->room->update(['stock' => 0]);

        $this->actingAs($this->klant)->withSession(['cart' => [$this->carbonara->id => 1]])
            ->get('/afrekenen')
            ->assertSee('zonder Room');
    }

    public function test_keuze_niet_ingesteld_is_hele_gerecht_uitverkocht(): void
    {
        $eigenaar = User::factory()->create(['role' => 'eigenaar']);
        $saus = Ingredient::create(['name' => 'Saus', 'unit' => 'ml', 'stock' => 10, 'low_stock_threshold' => 0]);

        // Toevoegen zonder te kiezen wat er gebeurt als het op is
        $this->actingAs($eigenaar)->post(route('eigenaar.gerechten.ingredients.store', $this->carbonara), [
            'ingredient_id' => $saus->id,
            'quantity' => 30,
        ])->assertSessionHasNoErrors();

        $this->assertSame('gerecht', $this->carbonara->ingredients()->whereKey($saus->id)->first()->pivot->when_out);

        // 10 ml is minder dan 30 per portie: het hele gerecht is uitverkocht
        auth()->logout();
        $this->get('/')->assertSee('Uitverkocht');
    }

    public function test_gerecht_zonder_recept_is_nooit_uitverkocht(): void
    {
        $this->carbonara->ingredients()->detach();

        $this->assertSame(['sold_out' => false, 'missing' => []], Stock::forDish($this->carbonara->fresh()));
    }

    // --- Bestellen met te weinig voorraad ---

    public function test_te_weinig_voorraad_voor_alle_aantallen(): void
    {
        // 250 gram spaghetti: genoeg voor 2 porties, niet voor 3
        $this->spaghetti->update(['stock' => 250]);

        $this->order(3)
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors(['order' => 'Er is niet genoeg Spaghetti voor Pasta Carbonara. Kies een kleiner aantal. Pas je winkelmand aan.']);

        $this->assertSame(0, Order::count());
        $this->assertSame([$this->carbonara->id => 3], session('cart'));

        // 2 porties lukt wel
        $this->order(2)->assertSessionHasNoErrors();
        $this->assertSame(1, Order::count());
    }

    public function test_afrekenen_met_te_weinig_voorraad_heeft_bestellen_uit(): void
    {
        $this->spaghetti->update(['stock' => 250]);

        $html = $this->actingAs($this->klant)
            ->withSession([
                'cart' => [$this->carbonara->id => 3],
                'checkout_address' => ['postcode' => '1071DJ', 'huisnummer' => 6, 'toevoeging' => null, 'weergavenaam' => 'Museumplein 6', 'meters' => 2363, 'fee_cents' => 250],
            ])
            ->get('/afrekenen')
            ->assertSee('Er is niet genoeg Spaghetti voor Pasta Carbonara.')
            ->getContent();

        $this->assertMatchesRegularExpression('/<button id="bestellen"[^>]*\sdisabled[\s>]/', $html);
    }

    public function test_optioneel_ingredient_valt_weg_als_er_te_weinig_is_voor_alle_porties(): void
    {
        // 120 ml room: genoeg voor 2 porties (100), niet voor 3 (150)
        $this->room->update(['stock' => 120]);

        $this->order(3)->assertSessionHasNoErrors();

        $this->assertSame(['Room'], Order::sole()->items->first()->missingIngredients());
    }

    public function test_open_bestellingen_tellen_mee(): void
    {
        // 250 gram: de eerste bestelling van 2 porties neemt er 200
        $this->spaghetti->update(['stock' => 250]);
        $this->order(2);
        $this->assertSame(250, $this->spaghetti->fresh()->stock);

        // Er is nog 50 vrij, minder dan één portie: uitverkocht
        auth()->logout();
        $this->get('/')->assertSee('Uitverkocht');

        $ander = User::factory()->create(['role' => 'klant']);
        $this->order(1, $ander)->assertSessionHasErrors('order');
        $this->assertSame(1, Order::count());
    }

    public function test_bezorgde_en_geannuleerde_bestellingen_tellen_niet_meer_mee(): void
    {
        $this->spaghetti->update(['stock' => 250]);
        $this->order(2);
        $order = Order::sole();

        // Geannuleerd: de 200 gram is weer vrij
        $order->cancel(User::factory()->create(['role' => 'eigenaar']));
        $this->assertSame(250, Stock::available()[$this->spaghetti->id]);
    }

    // --- Voorraad eraf bij bezorgen ---

    public function test_voorraad_gaat_bij_bezorgen_er_een_keer_af(): void
    {
        $this->order(2);
        $order = Order::sole();
        $bezorger = User::factory()->create(['role' => 'bezorger']);
        $this->onderweg($order, $bezorger);

        // Nog niet bezorgd: de voorraad is nog niet veranderd
        $this->assertSame(1000, $this->spaghetti->fresh()->stock);

        $this->actingAs($bezorger)->patch(route('bezorger.deliver', $order))->assertSessionHas('status');

        // 2 porties: 200 spaghetti, 80 spekjes, 100 room, 40 kaas
        $this->assertSame(800, $this->spaghetti->fresh()->stock);
        $this->assertSame(920, $this->spekjes->fresh()->stock);
        $this->assertSame(900, $this->room->fresh()->stock);
        $this->assertSame(960, $this->kaas->fresh()->stock);
        $this->assertNotNull($order->fresh()->stock_deducted_at);

        // Nog een keer op bezorgd klikken of nog een keer afboeken: er gaat niets meer af
        $this->actingAs($bezorger)->patch(route('bezorger.deliver', $order))->assertSessionHas('error');
        Stock::deduct($order->fresh());
        $this->assertSame(800, $this->spaghetti->fresh()->stock);
    }

    public function test_ontbrekend_ingredient_gaat_er_niet_af(): void
    {
        $this->room->update(['stock' => 0]);
        $this->order(1);
        $order = Order::sole();
        $bezorger = User::factory()->create(['role' => 'bezorger']);
        $this->onderweg($order, $bezorger);

        $this->actingAs($bezorger)->patch(route('bezorger.deliver', $order));

        $this->assertSame(0, $this->room->fresh()->stock);
        $this->assertSame(900, $this->spaghetti->fresh()->stock);
    }

    public function test_voorraad_gaat_nooit_onder_nul(): void
    {
        $this->order(1);
        $order = Order::sole();

        // Iemand heeft intussen de voorraad verkeerd ingevuld
        $this->spaghetti->update(['stock' => 30]);

        Stock::deduct($order);
        $this->assertSame(0, $this->spaghetti->fresh()->stock);
    }

    public function test_status_en_voorraad_in_een_transactie(): void
    {
        $this->order(1);
        $order = Order::sole();
        $bezorger = User::factory()->create(['role' => 'bezorger']);
        $ander = User::factory()->create(['role' => 'bezorger']);
        $this->onderweg($order, $bezorger);

        // De verkeerde bezorger: geen status en geen voorraad
        $this->actingAs($ander)->patch(route('bezorger.deliver', $order))->assertSessionHas('error');
        $this->assertSame('onderweg', $order->fresh()->status);
        $this->assertNull($order->fresh()->stock_deducted_at);
        $this->assertSame(1000, $this->spaghetti->fresh()->stock);
    }

    // --- Annuleren ---

    public function test_eigenaar_annuleert_en_iedereen_ziet_het(): void
    {
        $this->order(1);
        $order = Order::sole();
        $eigenaar = User::factory()->create(['role' => 'eigenaar']);

        $this->actingAs($eigenaar)->get('/eigenaar/bestellingen')->assertSee('#'.$order->id);
        $this->actingAs($eigenaar)->patch(route('eigenaar.bestellingen.cancel', $order))
            ->assertSessionHas('status', "Bestelling #{$order->id} is geannuleerd.");

        $order->refresh();
        $this->assertSame('geannuleerd', $order->status);
        $this->assertSame($eigenaar->id, $order->cancelled_by_id);
        $this->assertNotNull($order->cancelled_at);

        // De voorraad verandert niet
        $this->assertSame(1000, $this->spaghetti->fresh()->stock);
        $this->assertNull($order->stock_deducted_at);

        // De klant ziet het
        $this->actingAs($this->klant)->get(route('orders.show', $order))
            ->assertSee('Geannuleerd')
            ->assertSee('Deze bestelling is geannuleerd door het restaurant.')
            ->assertDontSee('http-equiv="refresh"', false);

        // De keuken ziet het, en kan niet meer beginnen met koken
        $kok = User::factory()->create(['role' => 'keuken']);
        $this->actingAs($kok)->get('/keuken')->assertSee("#{$order->id} is geannuleerd");
        $this->actingAs($kok)->patch(route('keuken.start', $order))
            ->assertSessionHas('error', "Dat lukte niet: bestelling #{$order->id} heeft nu de status \"Geannuleerd\". Misschien was een collega net eerder.");
    }

    public function test_bezorger_ziet_annulering_van_meegenomen_bestelling(): void
    {
        $this->order(1);
        $order = Order::sole();
        $bezorger = User::factory()->create(['role' => 'bezorger']);
        $this->onderweg($order, $bezorger);

        $order->cancel(User::factory()->create(['role' => 'eigenaar']));

        $this->actingAs($bezorger)->get('/bezorger')
            ->assertSee("#{$order->id} is geannuleerd")
            ->assertSee('Neem de bestelling mee terug naar het restaurant.');

        // Op bezorgd zetten kan niet meer, en de voorraad blijft staan
        $this->actingAs($bezorger)->patch(route('bezorger.deliver', $order))->assertSessionHas('error');
        $this->assertSame(1000, $this->spaghetti->fresh()->stock);
    }

    public function test_bezorgde_bestelling_kan_niet_geannuleerd_worden(): void
    {
        $this->order(1);
        $order = Order::sole();
        $order->status = 'bezorgd';
        $order->save();

        $this->actingAs(User::factory()->create(['role' => 'eigenaar']))
            ->patch(route('eigenaar.bestellingen.cancel', $order))
            ->assertSessionHas('error', "Bestelling #{$order->id} kan niet meer geannuleerd worden: de status is \"Bezorgd\".");

        $this->assertSame('bezorgd', $order->fresh()->status);
    }

    // --- Seeder ---

    public function test_seeder_maakt_recepten_voor_alle_tien_gerechten(): void
    {
        // Leeg beginnen met alleen de seeder
        Order::query()->delete();
        Dish::query()->delete();
        Ingredient::query()->delete();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(10, Dish::count());
        foreach (Dish::with('ingredients')->get() as $dish) {
            $this->assertNotEmpty($dish->ingredients, "{$dish->name} heeft geen recept");
            // Genoeg voorraad: niets uitverkocht
            $this->assertFalse(Stock::forDish($dish)['sold_out'], "{$dish->name} is uitverkocht");
        }

        $this->assertSame('8076800195057', Ingredient::where('name', 'Spaghetti')->value('barcode'));
    }

    public function test_opnieuw_seeden_laat_bestaande_gegevens_staan(): void
    {
        Order::query()->delete();
        Dish::query()->delete();
        Ingredient::query()->delete();

        $this->seed(DatabaseSeeder::class);

        // De eigenaar past voorraad en recept aan
        $spaghetti = Ingredient::where('name', 'Spaghetti')->sole();
        $spaghetti->update(['stock' => 123]);
        $carbonara = Dish::where('name', 'Pasta Carbonara')->sole();
        $carbonara->ingredients()->updateExistingPivot($spaghetti->id, ['quantity' => 150]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame(123, $spaghetti->fresh()->stock);
        $this->assertSame(150, $carbonara->ingredients()->whereKey($spaghetti->id)->first()->pivot->quantity);
        $this->assertSame(17, Ingredient::count());
    }
}
