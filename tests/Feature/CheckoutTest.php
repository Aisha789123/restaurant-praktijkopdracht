<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Dish;
use App\Models\User;
use App\Services\CheckedAddress;
use App\Services\DeliveryFee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    private Dish $carbonara;

    private User $klant;

    protected function setUp(): void
    {
        parent::setUp();

        // Nooit echt internet in de tests: elke niet-nagemaakte aanvraag geeft een fout
        Http::preventStrayRequests();

        // De zaak is open: de vaste testtijd (woensdag 18:00) valt tussen 16:00 en 22:00
        $this->openEveryDay();

        $pasta = Category::create(['name' => 'Pasta']);
        $this->carbonara = Dish::create(['category_id' => $pasta->id, 'name' => 'Pasta Carbonara', 'price_cents' => 1250]);
        $this->klant = User::factory()->create(['role' => 'klant']);
    }

    // --- Hulpjes voor nep-antwoorden ---

    // Een PDOK-adres zoals de echte server het teruggeeft
    private function pdokDoc(string $nlt = '6', ?string $letter = null, ?string $addition = null): array
    {
        return array_filter([
            'weergavenaam' => "Museumplein {$nlt}, 1071DJ Amsterdam",
            'straatnaam' => 'Museumplein',
            'woonplaatsnaam' => 'Amsterdam',
            'huisnummer' => 6,
            'huisletter' => $letter,
            'huisnummertoevoeging' => $addition,
            'huis_nlt' => $nlt,
            'centroide_ll' => 'POINT(4.88132267 52.35792475)',
        ], fn ($value) => $value !== null);
    }

    private function fakePdok(array $docs): array
    {
        return ['api.pdok.nl/*' => Http::response(['response' => ['numFound' => count($docs), 'docs' => $docs]])];
    }

    private function fakeOsrm(float $meters): array
    {
        return ['routing.openstreetmap.de/*' => Http::response([
            'code' => 'Ok',
            'routes' => [['distance' => $meters, 'duration' => 600]],
        ])];
    }

    // Klant met iets in de winkelmand die een adres zoekt
    private function lookup(array $form = ['postcode' => '1071DJ', 'huisnummer' => '6'])
    {
        return $this->actingAs($this->klant)
            ->withSession(['cart' => [$this->carbonara->id => 1]])
            ->post('/afrekenen/adres', $form);
    }

    // --- Bezorgkosten op de grenzen ---

    public function test_bezorgkosten_per_afstand(): void
    {
        // Precies op de grens en 1 meter erover
        $this->assertSame(250, DeliveryFee::forMeters(0));
        $this->assertSame(250, DeliveryFee::forMeters(3000));
        $this->assertSame(350, DeliveryFee::forMeters(3001));
        $this->assertSame(350, DeliveryFee::forMeters(6000));
        $this->assertNull(DeliveryFee::forMeters(6001));
    }

    public function test_3000_meter_kost_250_cent(): void
    {
        Http::fake($this->fakePdok([$this->pdokDoc()]) + $this->fakeOsrm(3000));

        $this->lookup()->assertRedirect(route('checkout.show'));

        $this->assertSame(3000, session('checkout_address.meters'));
        $this->assertSame(250, session('checkout_address.fee_cents'));

        // 12,50 + 2,50 = 15,00
        $this->get('/afrekenen')
            ->assertSee('Museumplein 6, 1071DJ Amsterdam')
            ->assertSee('3,0 km')
            ->assertSee('€ 12,50')
            ->assertSee('€ 2,50')
            ->assertSee('€ 15,00');
    }

    public function test_3001_meter_kost_350_cent(): void
    {
        Http::fake($this->fakePdok([$this->pdokDoc()]) + $this->fakeOsrm(3001));

        $this->lookup();

        $this->assertSame(350, session('checkout_address.fee_cents'));
        $this->get('/afrekenen')->assertSee('€ 3,50')->assertSee('€ 16,00');
    }

    public function test_6000_meter_kost_350_cent(): void
    {
        Http::fake($this->fakePdok([$this->pdokDoc()]) + $this->fakeOsrm(6000));

        $this->lookup();

        $this->assertSame(350, session('checkout_address.fee_cents'));
        $this->get('/afrekenen')->assertDontSee('Wij bezorgen hier niet');
    }

    public function test_6001_meter_bezorgen_we_niet(): void
    {
        Http::fake($this->fakePdok([$this->pdokDoc()]) + $this->fakeOsrm(6001));

        $this->lookup();

        $this->assertSame(6001, session('checkout_address.meters'));
        $this->assertNull(session('checkout_address.fee_cents'));

        // Geen totaal en de knop Bestellen blijft uit
        $this->get('/afrekenen')
            ->assertSee('Wij bezorgen hier niet')
            ->assertDontSee('Totaal');
    }

    public function test_we_rekenen_met_echte_meters_niet_met_kilometers(): void
    {
        // 3000,4 meter wordt 3000 meter (afgerond op hele meters), niet 3 km
        Http::fake($this->fakePdok([$this->pdokDoc()]) + $this->fakeOsrm(3000.4));
        $this->lookup();
        $this->assertSame(250, session('checkout_address.fee_cents'));
    }

    public function test_bedragen_uit_de_browser_worden_genegeerd(): void
    {
        Http::fake($this->fakePdok([$this->pdokDoc()]) + $this->fakeOsrm(5000));

        // Iemand stuurt zelf een afstand en bezorgkosten mee
        $this->lookup(['postcode' => '1071DJ', 'huisnummer' => '6', 'meters' => 10, 'fee_cents' => 0]);

        $this->assertSame(5000, session('checkout_address.meters'));
        $this->assertSame(350, session('checkout_address.fee_cents'));
    }

    // --- Wat we naar PDOK en OSRM sturen ---

    public function test_postcode_met_kleine_letters_en_spatie_wordt_goed_gezocht(): void
    {
        Http::fake($this->fakePdok([$this->pdokDoc()]) + $this->fakeOsrm(2000));

        foreach (['1071dj', '1071 DJ', ' 1071 dj '] as $postcode) {
            $this->lookup(['postcode' => $postcode, 'huisnummer' => '6'])->assertSessionHasNoErrors();
            $this->assertSame('1071DJ', session('checkout_address.postcode'));
        }

        // De juiste vraag aan PDOK
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'api.pdok.nl')
            && $request['q'] === 'postcode:1071DJ AND huisnummer:6'
            && $request['fq'] === 'type:adres');

        // De fietsroute (routed-bike) van de Dam naar het adres: eerst lengtegraad, dan breedtegraad
        Http::assertSent(fn (Request $request) => str_contains(
            $request->url(),
            'routing.openstreetmap.de/routed-bike/route/v1/driving/4.8937175,52.3732926;4.88132267,52.35792475?overview=false'
        ));
    }

    // --- Toevoegingen ---

    public function test_ontbrekende_toevoeging_wordt_gevraagd(): void
    {
        Http::fake($this->fakePdok([
            $this->pdokDoc('6-1', null, '1'),
            $this->pdokDoc('6A-2', 'A', '2'),
            $this->pdokDoc('6-H', null, 'H'),
        ]));

        $this->lookup()
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors(['address' => 'Er zijn meerdere adressen met dit huisnummer. Vul ook de toevoeging in, bijvoorbeeld: 1, A-2, H.']);

        // Geen adres gekozen en OSRM is niet gevraagd
        $this->assertNull(session('checkout_address'));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'routing.openstreetmap.de'));
    }

    public function test_toevoeging_kiest_precies_het_goede_adres(): void
    {
        Http::fake($this->fakePdok([
            $this->pdokDoc('6-1', null, '1'),
            $this->pdokDoc('6A-2', 'A', '2'),
        ]) + $this->fakeOsrm(2000));

        // "a 2" moet 6A-2 worden, niet 6-1
        $this->lookup(['postcode' => '1071DJ', 'huisnummer' => '6', 'toevoeging' => 'a 2'])->assertSessionHasNoErrors();

        $this->assertSame('Museumplein 6A-2, 1071DJ Amsterdam', session('checkout_address.weergavenaam'));
    }

    public function test_verkeerde_toevoeging_kiest_geen_ander_adres(): void
    {
        Http::fake($this->fakePdok([$this->pdokDoc()]));

        // Alleen nummer 6 bestaat; 6B mag niet stilletjes nummer 6 worden
        $this->lookup(['postcode' => '1071DJ', 'huisnummer' => '6', 'toevoeging' => 'B'])
            ->assertSessionHasErrors(['address' => 'Deze toevoeging bestaat niet bij dit huisnummer. Kies bijvoorbeeld: geen.']);

        $this->assertNull(session('checkout_address'));
    }

    // --- Fouten en storingen ---

    public function test_onbekende_postcode_geeft_nette_melding(): void
    {
        Http::fake($this->fakePdok([]));

        $this->lookup(['postcode' => '9999ZZ', 'huisnummer' => '1'])
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors(['address' => 'We kunnen dit adres niet vinden. Controleer je postcode en huisnummer.']);
    }

    public function test_ongeldige_invoer_geeft_nederlandse_fouten(): void
    {
        Http::fake();

        $this->lookup(['postcode' => '107DJ', 'huisnummer' => '6a'])
            ->assertSessionHasErrors([
                'postcode' => 'Vul een geldige postcode in, bijvoorbeeld 1071 DJ.',
                'huisnummer' => 'Vul alleen het huisnummer in. Een letter of extra nummer hoort bij de toevoeging.',
            ]);

        // Met foute invoer vragen we PDOK niets
        Http::assertNothingSent();
    }

    public function test_storing_bij_pdok_geeft_nette_melding_en_logt_geen_adres(): void
    {
        Log::spy();
        Http::fake(['api.pdok.nl/*' => Http::response('Service Unavailable', 503)]);

        $this->lookup()
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors(['address' => 'Het opzoeken van je adres lukt nu even niet. Probeer het over een paar minuten opnieuw.']);

        // Wel gelogd, maar zonder postcode of huisnummer
        Log::shouldHaveReceived('warning')->withArgs(
            fn ($message, $context = []) => ! str_contains(json_encode([$message, $context]), '1071')
        );
    }

    public function test_timeout_bij_pdok_geeft_nette_melding(): void
    {
        Log::spy();
        Http::fake(['api.pdok.nl/*' => Http::failedConnection()]);

        $this->lookup()->assertSessionHasErrors(['address' => 'Het opzoeken van je adres lukt nu even niet. Probeer het over een paar minuten opnieuw.']);

        Log::shouldHaveReceived('warning')->with('PDOK: geen verbinding of timeout');
    }

    public function test_storing_bij_osrm_geeft_nette_melding(): void
    {
        Log::spy();
        Http::fake($this->fakePdok([$this->pdokDoc()]) + [
            'routing.openstreetmap.de/*' => Http::response(['code' => 'NoRoute'], 400),
        ]);

        $this->lookup()
            ->assertRedirect(route('checkout.show'))
            ->assertSessionHasErrors(['address' => 'Het berekenen van de afstand lukt nu even niet. Probeer het over een paar minuten opnieuw.']);

        $this->assertNull(session('checkout_address'));
        Log::shouldHaveReceived('warning')->withArgs(
            fn ($message, $context = []) => ! str_contains(json_encode([$message, $context]), '4.881')
        );
    }

    public function test_timeout_bij_osrm_geeft_nette_melding(): void
    {
        Http::fake($this->fakePdok([$this->pdokDoc()]) + ['routing.openstreetmap.de/*' => Http::failedConnection()]);

        $this->lookup()->assertSessionHasErrors(['address' => 'Het berekenen van de afstand lukt nu even niet. Probeer het over een paar minuten opnieuw.']);
    }

    public function test_een_storing_is_nooit_een_foutpagina(): void
    {
        Http::fake(['api.pdok.nl/*' => Http::response('kapot', 500)]);

        $this->lookup();

        // Na de storing laat de pagina gewoon de melding zien
        $this->get('/afrekenen')
            ->assertOk()
            ->assertSee('Het opzoeken van je adres lukt nu even niet.');
    }

    // --- Nooit een oud adres ---

    public function test_oud_adres_verdwijnt_ook_bij_ongeldige_invoer(): void
    {
        Http::fake();

        // Eerst een gecontroleerd adres, dan een fout huisnummer
        $this->actingAs($this->klant)
            ->withSession([
                'cart' => [$this->carbonara->id => 1],
                'checkout_address' => $this->checkedAddress(),
            ])
            ->post('/afrekenen/adres', ['postcode' => '1071DJ', 'huisnummer' => 'zes'])
            ->assertSessionHasErrors('huisnummer');

        $this->assertNull(session('checkout_address'));

        // Het overzicht toont geen oud adres of bedrag meer, alleen het subtotaal
        $this->get('/afrekenen')
            ->assertDontSee('Museumplein 6, 1071DJ Amsterdam')
            ->assertDontSee('€ 2,50')
            ->assertSee('€ 12,50')
            ->assertSee('Klik op Zoek adres om de bezorgkosten te zien.');
    }

    public function test_pagina_geeft_de_javascript_het_gecontroleerde_adres_mee(): void
    {
        $html = $this->actingAs($this->klant)
            ->withSession([
                'cart' => [$this->carbonara->id => 1],
                'checkout_address' => $this->checkedAddress(toevoeging: 'a-2'),
            ])
            ->get('/afrekenen')
            ->assertSee('data-checked-key="1071DJ|6|A2"', false)
            ->getContent();

        // Adres, afstand, bezorgkosten en totaal zijn te verbergen; het subtotaal niet
        $this->assertSame(4, substr_count($html, 'data-adres '));
        $this->assertMatchesRegularExpression('/<p id="geen-adres" class="[^"]*hidden/', $html);
    }

    public function test_geel_vak_legt_uit_waarom_bestellen_uit_staat(): void
    {
        // Zonder adres: geel vak zichtbaar en Bestellen uit
        $html = $this->actingAs($this->klant)
            ->withSession(['cart' => [$this->carbonara->id => 1]])
            ->get('/afrekenen')
            ->assertSee('Zoek eerst je adres, daarna kun je bestellen.')
            ->getContent();

        $this->assertMatchesRegularExpression('/<p id="zoek-eerst" class="[^"]*bg-yellow-300[^"]*"/', $html);
        $this->assertDoesNotMatchRegularExpression('/<p id="zoek-eerst" class="[^"]*hidden/', $html);
        $this->assertMatchesRegularExpression('/<button id="bestellen"[^>]*\sdisabled[\s>]/', $html);

        // Het gele vak staat boven de knop
        $this->assertLessThan(strpos($html, 'id="bestellen"'), strpos($html, 'id="zoek-eerst"'));
    }

    public function test_met_gecontroleerd_adres_is_het_gele_vak_verborgen(): void
    {
        $html = $this->actingAs($this->klant)
            ->withSession([
                'cart' => [$this->carbonara->id => 1],
                'checkout_address' => $this->checkedAddress(),
            ])
            ->get('/afrekenen')
            ->getContent();

        $this->assertMatchesRegularExpression('/<p id="zoek-eerst" class="[^"]*hidden/', $html);
        $this->assertDoesNotMatchRegularExpression('/<button id="bestellen"[^>]*\sdisabled[\s>]/', $html);
    }

    public function test_zonder_adres_staat_de_uitleg_er_meteen(): void
    {
        $html = $this->actingAs($this->klant)
            ->withSession(['cart' => [$this->carbonara->id => 1]])
            ->get('/afrekenen')
            ->assertSee('data-checked-key=""', false)
            ->getContent();

        $this->assertDoesNotMatchRegularExpression('/<p id="geen-adres" class="[^"]*hidden/', $html);
        $this->assertSame(0, substr_count($html, 'data-adres '));
    }

    public function test_server_kan_controleren_of_het_adres_hetzelfde_is(): void
    {
        // Nog geen gecontroleerd adres: nooit hetzelfde
        $this->assertFalse(CheckedAddress::matches('1071DJ', 6, null));

        session(['checkout_address' => $this->checkedAddress(toevoeging: 'A-2')]);

        // Zelfde adres, anders getypt
        $this->assertTrue(CheckedAddress::matches('1071DJ', 6, 'A-2'));
        $this->assertTrue(CheckedAddress::matches('1071 dj', '6', 'a2'));
        $this->assertTrue(CheckedAddress::matches(' 1071dj ', ' 6 ', 'a 2'));

        // Ander adres
        $this->assertFalse(CheckedAddress::matches('1071DK', 6, 'A-2'));
        $this->assertFalse(CheckedAddress::matches('1071DJ', 7, 'A-2'));
        $this->assertFalse(CheckedAddress::matches('1071DJ', 6, 'A-3'));
        $this->assertFalse(CheckedAddress::matches('1071DJ', 6, null));
    }

    public function test_zonder_javascript_vervangt_zoek_adres_het_oude_adres(): void
    {
        Http::fake($this->fakePdok([$this->pdokDoc('24')]) + $this->fakeOsrm(4000));

        // Eerst stond er een ander adres in de sessie; de klant klikt op Zoek adres met nieuwe velden
        $this->actingAs($this->klant)
            ->withSession([
                'cart' => [$this->carbonara->id => 1],
                'checkout_address' => $this->checkedAddress(),
            ])
            ->post('/afrekenen/adres', ['postcode' => '1078GZ', 'huisnummer' => '24']);

        $this->assertTrue(CheckedAddress::matches('1078GZ', 24, null));
        $this->assertFalse(CheckedAddress::matches('1071DJ', 6, null));
        $this->assertSame(350, session('checkout_address.fee_cents'));
    }

    // Een gecontroleerd adres zoals de server het in de sessie zet
    private function checkedAddress(?string $toevoeging = null): array
    {
        return [
            'postcode' => '1071DJ',
            'huisnummer' => 6,
            'toevoeging' => $toevoeging,
            'weergavenaam' => 'Museumplein 6, 1071DJ Amsterdam',
            'meters' => 2363,
            'fee_cents' => 250,
        ];
    }

    public function test_oud_adres_verdwijnt_als_nieuw_adres_mislukt(): void
    {
        Http::fake($this->fakePdok([]));

        $this->actingAs($this->klant)
            ->withSession([
                'cart' => [$this->carbonara->id => 1],
                'checkout_address' => ['meters' => 1000, 'fee_cents' => 250],
            ])
            ->post('/afrekenen/adres', ['postcode' => '9999ZZ', 'huisnummer' => '1']);

        $this->assertNull(session('checkout_address'));
    }

    // --- Straat en plaats voor de JavaScript ---

    public function test_preview_geeft_straat_en_plaats(): void
    {
        Http::fake($this->fakePdok([$this->pdokDoc('6-1', null, '1'), $this->pdokDoc('6-2', null, '2')]));

        $this->actingAs($this->klant)
            ->getJson('/afrekenen/adres?postcode=1071+dj&huisnummer=6')
            ->assertOk()
            ->assertExactJson(['straat' => 'Museumplein', 'plaats' => 'Amsterdam']);
    }

    public function test_preview_met_onbekende_postcode_geeft_melding(): void
    {
        Http::fake($this->fakePdok([]));

        $this->actingAs($this->klant)
            ->getJson('/afrekenen/adres?postcode=9999ZZ&huisnummer=1')
            ->assertStatus(422)
            ->assertJson(['message' => 'We kunnen dit adres niet vinden. Controleer je postcode en huisnummer.']);
    }

    // --- Toegang en de winkelmand ---

    public function test_winkelmand_heeft_knop_afrekenen(): void
    {
        $this->withSession(['cart' => [$this->carbonara->id => 1]])
            ->get('/winkelmand')
            ->assertSee(route('checkout.show'))
            ->assertSee('Afrekenen');
    }

    public function test_klant_ziet_afrekenpagina_met_uitgeschakelde_knop_bestellen(): void
    {
        $this->actingAs($this->klant)
            ->withSession(['cart' => [$this->carbonara->id => 2]])
            ->get('/afrekenen')
            ->assertOk()
            ->assertSee('Zoek adres')
            ->assertSee('€ 25,00')
            ->assertSee('Klik op Zoek adres om de bezorgkosten te zien.')
            ->assertSeeInOrder(['disabled', 'Bestellen'], false);
    }

    public function test_lege_winkelmand_gaat_terug_naar_winkelmand(): void
    {
        $this->actingAs($this->klant)->get('/afrekenen')->assertRedirect(route('cart.index'));
    }

    public function test_gerecht_dat_uit_staat_stuurt_terug_naar_winkelmand_met_melding(): void
    {
        $this->carbonara->update(['is_available' => false]);

        $this->actingAs($this->klant)
            ->withSession(['cart' => [$this->carbonara->id => 1]])
            ->get('/afrekenen')
            ->assertRedirect(route('cart.index'));

        $this->get('/winkelmand')->assertSee('Pasta Carbonara is niet meer beschikbaar en is uit je winkelmand gehaald.');
    }

    public function test_gast_moet_inloggen_en_komt_terug_op_afrekenen(): void
    {
        // Als gast iets in de winkelmand en dan naar afrekenen
        $this->withSession(['cart' => [$this->carbonara->id => 1]])
            ->get('/afrekenen')
            ->assertRedirect(route('login'));

        // Na het inloggen terug naar /afrekenen, met de winkelmand er nog in
        $this->post('/login', ['email' => $this->klant->email, 'password' => 'password'])
            ->assertRedirect(route('checkout.show'));

        $this->get('/afrekenen')->assertOk()->assertSee('Pasta Carbonara');
    }

    public function test_gast_die_registreert_komt_ook_terug_op_afrekenen(): void
    {
        $this->withSession(['cart' => [$this->carbonara->id => 1]])->get('/afrekenen');

        $this->post('/register', [
            'name' => 'Nieuwe Klant',
            'email' => 'nieuw@restaurant.test',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('checkout.show'));
    }

    public function test_gast_kan_geen_adres_zoeken(): void
    {
        Http::fake();

        $this->post('/afrekenen/adres', ['postcode' => '1071DJ', 'huisnummer' => '6'])->assertRedirect(route('login'));
        $this->getJson('/afrekenen/adres?postcode=1071DJ&huisnummer=6')->assertUnauthorized();

        Http::assertNothingSent();
    }

    public function test_medewerkers_kunnen_niet_afrekenen(): void
    {
        Http::fake();

        foreach (['eigenaar', 'keuken', 'bezorger'] as $rol) {
            $user = User::factory()->create(['role' => $rol]);

            $this->actingAs($user)->get('/afrekenen')->assertForbidden();
            $this->actingAs($user)->post('/afrekenen/adres', ['postcode' => '1071DJ', 'huisnummer' => '6'])->assertForbidden();
            $this->actingAs($user)->getJson('/afrekenen/adres?postcode=1071DJ&huisnummer=6')->assertForbidden();
        }

        Http::assertNothingSent();
    }
}
