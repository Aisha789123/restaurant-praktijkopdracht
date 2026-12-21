<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use RefreshDatabase;

    private User $kok;

    private User $bezorger;

    protected function setUp(): void
    {
        parent::setUp();

        $this->kok = User::factory()->create(['name' => 'Kok Kim', 'role' => 'keuken']);
        $this->bezorger = User::factory()->create(['name' => 'Bezorger Bo', 'role' => 'bezorger']);
    }

    // Een bestelling met een bepaalde status, direct in de database
    private function order(string $status = 'ontvangen', array $extra = []): Order
    {
        $klant = User::factory()->create(['name' => 'Kim Klant', 'role' => 'klant']);

        $order = new Order;
        $order->user_id = $klant->id;
        $order->customer_name = $klant->name;
        $order->status = $status;
        $order->postcode = '1071DJ';
        $order->huisnummer = 6;
        $order->address = 'Museumplein 6, 1071DJ Amsterdam';
        $order->distance_meters = 2363;
        $order->subtotal_cents = 1250;
        $order->delivery_fee_cents = 250;
        $order->total_cents = 1500;
        $order->checkout_token = (string) Str::uuid();
        foreach ($extra as $key => $value) {
            $order->{$key} = $value;
        }
        $order->save();

        $order->items()->create(['dish_id' => null, 'dish_name' => 'Pasta Carbonara', 'price_cents' => 1250, 'quantity' => 1]);

        return $order;
    }

    // --- Elke statusovergang, met tijd en wie het deed ---

    public function test_de_hele_route_van_ontvangen_tot_bezorgd(): void
    {
        $order = $this->order();
        $this->travelTo(now()->setTime(18, 0));

        // Ontvangen -> in de keuken
        $this->actingAs($this->kok)->patch(route('keuken.start', $order))
            ->assertRedirect(route('keuken.dashboard'))
            ->assertSessionHas('status');
        $order->refresh();
        $this->assertSame('in_de_keuken', $order->status);
        $this->assertSame($this->kok->id, $order->cook_id);
        $this->assertNotNull($order->kitchen_started_at);

        // In de keuken -> klaar (een andere kok mag ook)
        $this->travel(10)->minutes();
        $kok2 = User::factory()->create(['role' => 'keuken']);
        $this->actingAs($kok2)->patch(route('keuken.ready', $order))->assertSessionHas('status');
        $order->refresh();
        $this->assertSame('klaar', $order->status);
        $this->assertSame($kok2->id, $order->ready_by_id);
        $this->assertSame($this->kok->id, $order->cook_id);
        $this->assertTrue($order->ready_at->gt($order->kitchen_started_at));

        // Klaar -> onderweg
        $this->travel(5)->minutes();
        $this->actingAs($this->bezorger)->patch(route('bezorger.pickup', $order))->assertSessionHas('status');
        $order->refresh();
        $this->assertSame('onderweg', $order->status);
        $this->assertSame($this->bezorger->id, $order->courier_id);
        $this->assertNotNull($order->picked_up_at);

        // Onderweg -> bezorgd
        $this->travel(12)->minutes();
        $this->actingAs($this->bezorger)->patch(route('bezorger.deliver', $order))->assertSessionHas('status');
        $order->refresh();
        $this->assertSame('bezorgd', $order->status);
        $this->assertTrue($order->delivered_at->gt($order->picked_up_at));
    }

    // --- Overslaan en terugzetten ---

    public function test_status_overslaan_kan_niet(): void
    {
        // Klaar terwijl nog niet begonnen is met koken
        $order = $this->order('ontvangen');
        $this->actingAs($this->kok)->patch(route('keuken.ready', $order))->assertSessionHas('error');
        $this->assertSame('ontvangen', $order->fresh()->status);

        // Meenemen terwijl het nog in de keuken is
        $order = $this->order('in_de_keuken');
        $this->actingAs($this->bezorger)->patch(route('bezorger.pickup', $order))->assertSessionHas('error');
        $this->assertSame('in_de_keuken', $order->fresh()->status);

        // Bezorgd zetten terwijl het nog klaar staat (niet meegenomen)
        $order = $this->order('klaar');
        $this->actingAs($this->bezorger)->patch(route('bezorger.deliver', $order))->assertSessionHas('error');
        $this->assertSame('klaar', $order->fresh()->status);
    }

    public function test_status_terugzetten_kan_niet(): void
    {
        // Opnieuw beginnen met koken als het al klaar is
        $order = $this->order('klaar');
        $this->actingAs($this->kok)->patch(route('keuken.start', $order))->assertSessionHas('error');
        $this->assertSame('klaar', $order->fresh()->status);

        // Opnieuw klaar zetten als het al onderweg is
        $order = $this->order('onderweg', ['courier_id' => $this->bezorger->id]);
        $this->actingAs($this->kok)->patch(route('keuken.ready', $order))->assertSessionHas('error');
        $this->assertSame('onderweg', $order->fresh()->status);

        // Opnieuw meenemen als het al bezorgd is
        $order = $this->order('bezorgd', ['courier_id' => $this->bezorger->id]);
        $this->actingAs($this->bezorger)->patch(route('bezorger.pickup', $order))->assertSessionHas('error');
        $this->assertSame('bezorgd', $order->fresh()->status);
    }

    public function test_het_model_staat_alleen_de_volgende_stap_toe(): void
    {
        $order = $this->order('ontvangen');

        $this->expectException(LogicException::class);
        $order->moveStatus('ontvangen', 'klaar', []);
    }

    public function test_het_model_staat_geen_stap_terug_toe(): void
    {
        $order = $this->order('klaar');

        $this->expectException(LogicException::class);
        $order->moveStatus('klaar', 'in_de_keuken', []);
    }

    // --- Twee medewerkers tegelijk ---

    public function test_twee_koks_tegelijk_lukt_bij_een(): void
    {
        $order = $this->order();
        $kok2 = User::factory()->create(['name' => 'Kok Kees', 'role' => 'keuken']);

        // Allebei hadden het scherm open met status "ontvangen" en klikken vlak na elkaar
        $this->actingAs($this->kok)->patch(route('keuken.start', $order))->assertSessionHas('status');
        $this->actingAs($kok2)->patch(route('keuken.start', $order))
            ->assertSessionHas('error', "Dat lukte niet: bestelling #{$order->id} heeft nu de status \"In de keuken\". Misschien was een collega net eerder.");

        // De eerste kok blijft de kok
        $this->assertSame($this->kok->id, $order->fresh()->cook_id);
    }

    public function test_twee_bezorgers_tegelijk_lukt_bij_een(): void
    {
        $order = $this->order('klaar');
        $bezorger2 = User::factory()->create(['role' => 'bezorger']);

        $this->actingAs($this->bezorger)->patch(route('bezorger.pickup', $order))->assertSessionHas('status');
        $this->actingAs($bezorger2)->patch(route('bezorger.pickup', $order))->assertSessionHas('error');

        $this->assertSame($this->bezorger->id, $order->fresh()->courier_id);
    }

    public function test_verouderd_model_kan_de_database_niet_overschrijven(): void
    {
        $order = $this->order();
        $oud = Order::find($order->id);

        // Iemand anders zet hem intussen in de keuken
        $this->assertTrue($order->moveStatus('ontvangen', 'in_de_keuken', ['cook_id' => $this->kok->id]));

        // Het oude object denkt nog "ontvangen", maar de database zegt nee
        $this->assertFalse($oud->moveStatus('ontvangen', 'in_de_keuken', ['cook_id' => $this->bezorger->id]));
        $this->assertSame($this->kok->id, $order->fresh()->cook_id);
    }

    // --- De verkeerde bezorger ---

    public function test_alleen_de_bezorger_die_meenam_kan_bezorgd_zetten(): void
    {
        $order = $this->order('onderweg', ['courier_id' => $this->bezorger->id]);
        $ander = User::factory()->create(['role' => 'bezorger']);

        $this->actingAs($ander)->patch(route('bezorger.deliver', $order))
            ->assertRedirect(route('bezorger.dashboard'))
            ->assertSessionHas('error', 'Alleen de bezorger die deze bestelling meenam, kan hem op bezorgd zetten.');

        $order->refresh();
        $this->assertSame('onderweg', $order->status);
        $this->assertNull($order->delivered_at);
    }

    // --- Wat ziet de keuken, wat ziet de bezorger ---

    public function test_keuken_ziet_nieuwe_bestellingen_oudste_eerst_zonder_adres(): void
    {
        $this->travelTo(now()->setTime(17, 0));
        $oud = $this->order('ontvangen');
        $this->travel(5)->minutes();
        $nieuw = $this->order('in_de_keuken', ['cook_id' => $this->kok->id]);
        $klaar = $this->order('klaar');

        $this->actingAs($this->kok)->get('/keuken')
            ->assertOk()
            ->assertSeeInOrder(['#'.$oud->id, '#'.$nieuw->id])
            ->assertDontSee('#'.$klaar->id)
            ->assertSee('Pasta Carbonara')
            ->assertSee('Begin met koken')
            ->assertSee('Klaar')
            ->assertSee('Kok Kim')
            ->assertDontSee('Museumplein')
            ->assertDontSee('1071DJ')
            ->assertSee('<meta http-equiv="refresh" content="15">', false);
    }

    public function test_bezorger_ziet_klare_en_eigen_bestellingen_met_adres_en_bedrag(): void
    {
        $klaar = $this->order('klaar');
        $mijn = $this->order('onderweg', ['courier_id' => $this->bezorger->id]);
        $vanAnder = $this->order('onderweg', ['courier_id' => User::factory()->create(['role' => 'bezorger'])->id]);
        $inKeuken = $this->order('in_de_keuken');

        $this->actingAs($this->bezorger)->get('/bezorger')
            ->assertOk()
            ->assertSee('#'.$klaar->id)
            ->assertSee('#'.$mijn->id)
            ->assertDontSee('#'.$vanAnder->id)
            ->assertDontSee('#'.$inKeuken->id)
            ->assertSee('Kim Klant')
            ->assertSee('Museumplein 6, 1071DJ Amsterdam')
            ->assertSee('€ 15,00')
            ->assertSee('Neem mee')
            ->assertSee('Bezorgd')
            ->assertSee('<meta http-equiv="refresh" content="15">', false);
    }

    // --- Iedere rol alleen zijn eigen acties ---

    public function test_iedere_rol_kan_alleen_eigen_acties_doen(): void
    {
        $klant = User::factory()->create(['role' => 'klant']);
        $eigenaar = User::factory()->create(['role' => 'eigenaar']);

        $keukenActies = fn (Order $order) => [route('keuken.start', $order), route('keuken.ready', $order)];
        $bezorgActies = fn (Order $order) => [route('bezorger.pickup', $order), route('bezorger.deliver', $order)];

        $order = $this->order('ontvangen');

        // Klant, eigenaar en bezorger mogen niet koken
        foreach ([$klant, $eigenaar, $this->bezorger] as $user) {
            foreach ($keukenActies($order) as $url) {
                $this->actingAs($user)->patch($url)->assertForbidden();
            }
            $this->actingAs($user)->get('/keuken')->assertForbidden();
        }

        // Klant, eigenaar en keuken mogen niet bezorgen
        foreach ([$klant, $eigenaar, $this->kok] as $user) {
            foreach ($bezorgActies($order) as $url) {
                $this->actingAs($user)->patch($url)->assertForbidden();
            }
            $this->actingAs($user)->get('/bezorger')->assertForbidden();
        }

        // Een gast moet inloggen
        auth()->logout();
        foreach (array_merge($keukenActies($order), $bezorgActies($order)) as $url) {
            $this->patch($url)->assertRedirect(route('login'));
        }

        // Er is niets veranderd
        $this->assertSame('ontvangen', $order->fresh()->status);
    }

    public function test_tijden_worden_in_nederlandse_tijd_getoond(): void
    {
        // 16:30 UTC is in de winter 17:30 in Nederland
        $this->travelTo(now()->setDate(2026, 12, 21)->setTime(16, 30));
        $order = $this->order();

        $this->assertSame('17:30', $order->localTime('created_at'));
        $this->actingAs($this->kok)->get('/keuken')->assertSee('17:30');
    }
}
