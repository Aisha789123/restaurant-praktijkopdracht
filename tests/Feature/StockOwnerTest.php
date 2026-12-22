<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Dish;
use App\Models\Ingredient;
use App\Models\Order;
use App\Models\User;
use App\Services\BarcodeLookup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Menubeheer en voorraad voor de eigenaar, en de streepjescodes.
 */
class StockOwnerTest extends TestCase
{
    use RefreshDatabase;

    private User $eigenaar;

    private Dish $carbonara;

    private Ingredient $room;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();

        $this->eigenaar = User::factory()->create(['role' => 'eigenaar']);
        $pasta = Category::create(['name' => 'Pasta']);
        $this->carbonara = Dish::create(['category_id' => $pasta->id, 'name' => 'Pasta Carbonara', 'price_cents' => 1250]);
        $this->room = Ingredient::create(['name' => 'Room', 'unit' => 'ml', 'stock' => 500, 'low_stock_threshold' => 100]);
    }

    // Nep-antwoorden van Open Food Facts
    private function fakeOpenFoodFacts(): void
    {
        Http::fake([
            'world.openfoodfacts.org/api/v2/product/8715700110622.json*' => Http::response([
                'code' => '8715700110622',
                'product' => ['product_name' => 'Ketchup à la tomate', 'product_name_nl' => '', 'brands' => 'Heinz', 'quantity' => '650 g'],
                'status' => 1,
            ]),
            'world.openfoodfacts.org/api/v2/product/8076809513753.json*' => Http::response([
                'product' => ['product_name' => 'Barilla PESTO alla GENOVESE', 'product_name_nl' => 'Pesto alla Genovese', 'brands' => 'Barilla', 'quantity' => '190 g'],
                'status' => 1,
            ]),
            'world.openfoodfacts.org/api/v2/product/8710605022018.json*' => Http::response([
                'code' => '8710605022018', 'status' => 0, 'status_verbose' => 'product not found',
            ], 404),
        ]);
    }

    // --- Het recept ---

    public function test_recept_toevoegen_aanpassen_en_weghalen(): void
    {
        $this->actingAs($this->eigenaar)->get(route('eigenaar.gerechten.edit', $this->carbonara))
            ->assertOk()
            ->assertSee('Recept')
            ->assertSee('Room (ml)');

        // Toevoegen: 50 ml room, alleen room eruit als het op is
        $this->actingAs($this->eigenaar)
            ->post(route('eigenaar.gerechten.ingredients.store', $this->carbonara), ['ingredient_id' => $this->room->id, 'quantity' => 50, 'when_out' => 'ingredient'])
            ->assertRedirect(route('eigenaar.gerechten.edit', $this->carbonara).'#recept');
        $pivot = $this->carbonara->ingredients()->sole()->pivot;
        $this->assertSame([50, 'ingredient'], [$pivot->quantity, $pivot->when_out]);

        // Aanpassen
        $this->actingAs($this->eigenaar)
            ->put(route('eigenaar.gerechten.ingredients.update', [$this->carbonara, $this->room]), ['quantity' => 60, 'when_out' => 'gerecht'])
            ->assertSessionHasNoErrors();
        $pivot = $this->carbonara->ingredients()->sole()->pivot;
        $this->assertSame([60, 'gerecht'], [$pivot->quantity, $pivot->when_out]);

        // Weghalen
        $this->actingAs($this->eigenaar)->delete(route('eigenaar.gerechten.ingredients.destroy', [$this->carbonara, $this->room]));
        $this->assertSame(0, $this->carbonara->ingredients()->count());
    }

    public function test_recept_controles(): void
    {
        $this->carbonara->ingredients()->attach($this->room->id, ['quantity' => 50]);

        $this->actingAs($this->eigenaar)
            ->post(route('eigenaar.gerechten.ingredients.store', $this->carbonara), ['ingredient_id' => $this->room->id, 'quantity' => 10])
            ->assertSessionHasErrors(['ingredient_id' => 'Dit ingrediënt zit al in het gerecht. Pas de hoeveelheid aan.']);

        $this->actingAs($this->eigenaar)
            ->put(route('eigenaar.gerechten.ingredients.update', [$this->carbonara, $this->room]), ['quantity' => 0, 'when_out' => 'gerecht'])
            ->assertSessionHasErrors(['quantity' => 'Vul de hoeveelheid per portie in als heel getal van 1 of meer.']);

        $this->actingAs($this->eigenaar)
            ->put(route('eigenaar.gerechten.ingredients.update', [$this->carbonara, $this->room]), ['quantity' => 10, 'when_out' => 'iets'])
            ->assertSessionHasErrors('when_out');
    }

    // --- Voorraad en levering ---

    public function test_levering_telt_op(): void
    {
        $this->actingAs($this->eigenaar)
            ->post(route('eigenaar.voorraad.delivery', $this->room), ['amount' => 250])
            ->assertSessionHas('status', 'Levering verwerkt: 250 ml Room erbij. Nu 750 ml.');

        $this->assertSame(750, $this->room->fresh()->stock);
    }

    public function test_levering_moet_een_positief_getal_zijn(): void
    {
        foreach ([0, -5, 'veel', ''] as $amount) {
            $this->actingAs($this->eigenaar)
                ->post(route('eigenaar.voorraad.delivery', $this->room), ['amount' => $amount])
                ->assertSessionHasErrors(['amount' => 'Vul bij de levering een heel getal van 1 of meer in.']);
        }

        $this->assertSame(500, $this->room->fresh()->stock);
    }

    public function test_op_en_bijna_op_staan_bovenaan(): void
    {
        Ingredient::create(['name' => 'Aardappel', 'unit' => 'stuks', 'stock' => 100, 'low_stock_threshold' => 10]);
        Ingredient::create(['name' => 'Spekjes', 'unit' => 'gram', 'stock' => 0, 'low_stock_threshold' => 100]);
        Ingredient::create(['name' => 'Kaas', 'unit' => 'gram', 'stock' => 50, 'low_stock_threshold' => 100]);

        $this->actingAs($this->eigenaar)->get('/eigenaar/voorraad')
            ->assertOk()
            // Eerst op (rood), dan bijna op (geel), dan de rest op naam
            ->assertSeeInOrder(['Spekjes', 'Op', 'Kaas', 'Bijna op', 'Aardappel', 'Room'])
            ->assertSee('border-red-700 bg-red-100', false)
            ->assertSee('border-black bg-yellow-300', false);
    }

    public function test_nieuw_ingredient_opslaan(): void
    {
        $this->actingAs($this->eigenaar)->post('/eigenaar/voorraad', [
            'name' => 'Ketchup', 'barcode' => '8715700110622', 'unit' => 'ml', 'stock' => 570, 'low_stock_threshold' => 100,
        ])->assertRedirect(route('eigenaar.voorraad.index'));

        $this->assertSame('8715700110622', Ingredient::where('name', 'Ketchup')->value('barcode'));
    }

    public function test_nieuw_ingredient_controles(): void
    {
        Ingredient::create(['name' => 'Ketchup', 'barcode' => '8715700110622', 'unit' => 'ml', 'stock' => 1, 'low_stock_threshold' => 0]);

        $this->actingAs($this->eigenaar)->post('/eigenaar/voorraad', [
            'name' => '', 'barcode' => '8715700110622', 'unit' => 'liter', 'stock' => -1, 'low_stock_threshold' => 0,
        ])->assertSessionHasErrors([
            'name' => 'Vul een naam in.',
            'barcode' => 'Er is al een ingrediënt met deze streepjescode.',
            'unit' => 'Kies stuks, gram of ml.',
            'stock' => 'Vul de hoeveelheid in als heel getal van 0 of meer.',
        ]);

        $this->actingAs($this->eigenaar)->post('/eigenaar/voorraad', [
            'name' => 'Nep', 'barcode' => '1234567890123', 'unit' => 'ml', 'stock' => 1, 'low_stock_threshold' => 0,
        ])->assertSessionHasErrors(['barcode' => 'Deze streepjescode klopt niet: 8, 12 of 13 cijfers met een kloppend laatste cijfer.']);
    }

    // --- Streepjescodes ---

    public function test_controlecijfer(): void
    {
        $this->assertTrue(BarcodeLookup::isValid('8715700110622'));  // Heinz ketchup
        $this->assertTrue(BarcodeLookup::isValid('8710605022018'));  // geldig, maar onbekend product
        $this->assertTrue(BarcodeLookup::isValid('12345670'));       // EAN-8
        $this->assertTrue(BarcodeLookup::isValid('036000291452'));   // UPC-A, 12 cijfers

        $this->assertFalse(BarcodeLookup::isValid('1234567890123')); // verkeerd controlecijfer
        $this->assertFalse(BarcodeLookup::isValid('8710605022017')); // verkeerd controlecijfer
        $this->assertFalse(BarcodeLookup::isValid('871570011062'));  // 12 cijfers, klopt niet
        $this->assertFalse(BarcodeLookup::isValid('12345'));         // te kort
        $this->assertFalse(BarcodeLookup::isValid('87157001106AB')); // letters
    }

    public function test_streepjescode_gevonden_vult_de_naam_in(): void
    {
        $this->fakeOpenFoodFacts();

        $this->actingAs($this->eigenaar)->get('/eigenaar/voorraad/nieuw?streepjescode=8715700110622')
            ->assertOk()
            ->assertSee('Gevonden: Ketchup à la tomate (Heinz), 650 g.')
            ->assertSee('value="Ketchup à la tomate"', false)
            ->assertSee('name="barcode" type="text" inputmode="numeric"', false);

        // Met een eigen User-Agent, de juiste velden en een timeout
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://world.openfoodfacts.org/api/v2/product/8715700110622.json')
            && $request['fields'] === 'product_name,product_name_nl,brands,quantity'
            && $request->header('User-Agent')[0] === 'BakkiePasta/1.0 (stageproject)');
    }

    public function test_nederlandse_naam_gaat_voor(): void
    {
        $this->fakeOpenFoodFacts();

        $this->actingAs($this->eigenaar)->get('/eigenaar/voorraad/nieuw?streepjescode=8076809513753')
            ->assertSee('value="Pesto alla Genovese"', false);
    }

    public function test_onbekende_streepjescode(): void
    {
        $this->fakeOpenFoodFacts();

        $this->actingAs($this->eigenaar)->get('/eigenaar/voorraad/nieuw?streepjescode=8710605022018')
            ->assertOk()
            ->assertSee('Dit product kennen we niet. Typ de naam zelf.')
            ->assertSee('id="name" name="name" type="text" required maxlength="255" value=""', false);
    }

    public function test_verkeerd_controlecijfer_vraagt_niets_aan_open_food_facts(): void
    {
        Http::fake();

        $this->actingAs($this->eigenaar)->get('/eigenaar/voorraad/nieuw?streepjescode=1234567890123')
            ->assertOk()
            ->assertSee('Deze streepjescode klopt niet.');

        Http::assertNothingSent();
    }

    public function test_storing_bij_open_food_facts(): void
    {
        Http::fake(['world.openfoodfacts.org/*' => Http::response('kapot', 503)]);

        $this->actingAs($this->eigenaar)->get('/eigenaar/voorraad/nieuw?streepjescode=8715700110622')
            ->assertOk()
            ->assertSee('Het opzoeken van de streepjescode lukt nu even niet. Typ de naam zelf.');
    }

    public function test_timeout_bij_open_food_facts(): void
    {
        Http::fake(['world.openfoodfacts.org/*' => Http::failedConnection()]);

        $this->actingAs($this->eigenaar)->get('/eigenaar/voorraad/nieuw?streepjescode=8715700110622')
            ->assertOk()
            ->assertSee('Het opzoeken van de streepjescode lukt nu even niet. Typ de naam zelf.');
    }

    public function test_scanknop_staat_klaar_maar_is_verborgen(): void
    {
        // De knop is standaard verborgen; de JavaScript toont hem alleen als BarcodeDetector bestaat
        $this->actingAs($this->eigenaar)->get('/eigenaar/voorraad/nieuw')
            ->assertSee('<button id="scan-knop" type="button" hidden', false)
            ->assertSee("'BarcodeDetector' in window", false);
    }

    // --- Alleen de eigenaar ---

    public function test_alleen_de_eigenaar_mag_dit(): void
    {
        Http::fake();
        $this->openEveryDay();

        $klant = User::factory()->create(['role' => 'klant']);
        $order = new Order;
        $order->user_id = $klant->id;
        $order->customer_name = 'Kim';
        $order->postcode = '1071DJ';
        $order->huisnummer = 6;
        $order->address = 'Museumplein 6';
        $order->distance_meters = 1000;
        $order->subtotal_cents = 1250;
        $order->delivery_fee_cents = 250;
        $order->total_cents = 1500;
        $order->checkout_token = (string) Str::uuid();
        $order->save();

        $this->carbonara->ingredients()->attach($this->room->id, ['quantity' => 50]);

        $requests = [
            ['get', '/eigenaar/voorraad', []],
            ['get', '/eigenaar/voorraad/nieuw?streepjescode=8715700110622', []],
            ['post', '/eigenaar/voorraad', ['name' => 'Nep', 'unit' => 'ml', 'stock' => 1, 'low_stock_threshold' => 0]],
            ['post', route('eigenaar.voorraad.delivery', $this->room), ['amount' => 1000]],
            ['post', route('eigenaar.gerechten.ingredients.store', $this->carbonara), ['ingredient_id' => $this->room->id, 'quantity' => 1]],
            ['put', route('eigenaar.gerechten.ingredients.update', [$this->carbonara, $this->room]), ['quantity' => 1, 'when_out' => 'ingredient']],
            ['delete', route('eigenaar.gerechten.ingredients.destroy', [$this->carbonara, $this->room]), []],
            ['get', '/eigenaar/bestellingen', []],
            ['patch', route('eigenaar.bestellingen.cancel', $order), []],
        ];

        foreach (['klant', 'keuken', 'bezorger'] as $rol) {
            $user = User::factory()->create(['role' => $rol]);
            foreach ($requests as [$method, $url, $data]) {
                $this->actingAs($user)->{$method}($url, $data)->assertForbidden();
            }
        }

        auth()->logout();
        foreach ($requests as [$method, $url, $data]) {
            $this->{$method}($url, $data)->assertRedirect(route('login'));
        }

        // Er is niets veranderd
        $this->assertSame(500, $this->room->fresh()->stock);
        $this->assertSame(1, Ingredient::count());
        $this->assertSame(50, $this->carbonara->ingredients()->sole()->pivot->quantity);
        $this->assertSame('ontvangen', $order->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_eigenaarsscherm_heeft_knoppen_voorraad_en_bestellingen(): void
    {
        $this->actingAs($this->eigenaar)->get('/eigenaar')
            ->assertSee(route('eigenaar.voorraad.index'))
            ->assertSee(route('eigenaar.bestellingen.index'));
    }
}
