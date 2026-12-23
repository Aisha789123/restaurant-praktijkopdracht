<?php

namespace Tests\Feature;

use App\Models\Availability;
use App\Models\FixedDayOff;
use App\Models\OpeningHour;
use App\Models\Order;
use App\Models\RosterDay;
use App\Models\Shift;
use App\Models\SpecialDay;
use App\Models\User;
use App\Services\Roster;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Het rooster. De tijd staat vast op woensdag 16 december 2026, 18:00.
 * Deze week loopt van maandag 14 tot en met zondag 20 december.
 */
class RosterTest extends TestCase
{
    use RefreshDatabase;

    private const MONDAY = '2026-12-14';

    protected function setUp(): void
    {
        parent::setUp();

        $this->openEveryDay();
    }

    private function eigenaar(): User
    {
        return User::factory()->create(['role' => 'eigenaar']);
    }

    private function staff(string $role, string $name): User
    {
        return User::factory()->create(['role' => $role, 'name' => $name]);
    }

    // Zet een medewerker op "kan" voor deze datums
    private function canOn(User $user, array $dates): void
    {
        foreach ($dates as $date) {
            Availability::create(['user_id' => $user->id, 'date' => $date, 'available' => true]);
        }
    }

    // Alle zeven dagen van deze week
    private function wholeWeek(): array
    {
        return Roster::weekDates(CarbonImmutable::parse(self::MONDAY, 'Europe/Amsterdam'));
    }

    // Een bestelling, besteld op dit moment (Nederlandse tijd)
    private function order(string $moment, string $status = 'bezorgd', array $extra = []): Order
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
        $order->created_at = CarbonImmutable::parse($moment, 'Europe/Amsterdam')->utc();
        foreach ($extra as $key => $value) {
            $order->{$key} = $value;
        }
        $order->save();

        return $order;
    }

    // Een bezorging van zoveel minuten door deze bezorger, een paar dagen geleden
    private function delivery(User $courier, int $minutes): void
    {
        $pickedUp = CarbonImmutable::parse('2026-12-10 19:00', 'Europe/Amsterdam');
        $this->order('2026-12-10 18:30', 'bezorgd', [
            'courier_id' => $courier->id,
            'picked_up_at' => $pickedUp,
            'delivered_at' => $pickedUp->addMinutes($minutes),
        ]);
    }

    // Een kookbeurt van zoveel minuten door deze kok
    private function cooking(User $cook, int $minutes): void
    {
        $started = CarbonImmutable::parse('2026-12-10 18:35', 'Europe/Amsterdam');
        $this->order('2026-12-10 18:30', 'bezorgd', [
            'cook_id' => $cook->id,
            'kitchen_started_at' => $started,
            'ready_at' => $started->addMinutes($minutes),
        ]);
    }

    private function propose(): void
    {
        $this->actingAs($this->eigenaar())
            ->post(route('eigenaar.rooster.propose'), ['week' => self::MONDAY])
            ->assertRedirect(route('eigenaar.rooster.index', ['week' => self::MONDAY]));
    }

    private function plannedDates(User $user): array
    {
        return Shift::where('user_id', $user->id)->orderBy('date')->pluck('date')->all();
    }

    // --- Medewerker: beschikbaarheid en nooit-dagen ---

    public function test_reden_bij_nooit_dag_is_verplicht(): void
    {
        $bezorger = $this->staff('bezorger', 'Bo');

        $this->actingAs($bezorger)
            ->post(route('rooster.nooit.store'), ['weekday' => 7, 'reason' => ''])
            ->assertSessionHasErrors(['reason' => 'Vul een reden in.']);

        // Minder dan 5 tekens (spaties tellen niet)
        $this->actingAs($bezorger)
            ->post(route('rooster.nooit.store'), ['weekday' => 7, 'reason' => '  kerk  '])
            ->assertSessionHasErrors(['reason' => 'De reden moet minstens 5 tekens zijn.']);

        $this->assertSame(0, FixedDayOff::count());

        // Met een goede reden lukt het wel
        $this->actingAs($bezorger)
            ->post(route('rooster.nooit.store'), ['weekday' => 7, 'reason' => 'Voetbaltraining'])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('fixed_days_off', ['user_id' => $bezorger->id, 'weekday' => 7, 'reason' => 'Voetbaltraining']);
    }

    public function test_op_een_nooit_dag_kun_je_geen_kan_kiezen(): void
    {
        $bezorger = $this->staff('bezorger', 'Bo');
        FixedDayOff::create(['user_id' => $bezorger->id, 'weekday' => 7, 'reason' => 'Voetbaltraining']);

        // Zondag 20 december is een nooit-dag
        $this->actingAs($bezorger)
            ->put(route('rooster.beschikbaarheid.update'), ['days' => ['2026-12-19' => 'kan', '2026-12-20' => 'kan']])
            ->assertSessionHasErrors('days.2026-12-20');

        // Er is niets opgeslagen, ook zaterdag niet
        $this->assertSame(0, Availability::where('available', true)->count());

        // De pagina laat de reden zien in plaats van de keuze
        $this->actingAs($bezorger)->get(route('rooster.beschikbaarheid'))
            ->assertOk()
            ->assertSee('Nooit: Voetbaltraining');
    }

    public function test_nieuwe_nooit_dag_zet_kan_op_die_dag_uit(): void
    {
        $bezorger = $this->staff('bezorger', 'Bo');
        $this->canOn($bezorger, ['2026-12-20']);

        $this->actingAs($bezorger)->post(route('rooster.nooit.store'), ['weekday' => 7, 'reason' => 'Voetbaltraining']);

        $this->assertFalse(Availability::where('user_id', $bezorger->id)->where('date', '2026-12-20')->value('available'));
    }

    public function test_beschikbaarheid_opslaan_voor_de_komende_twee_weken(): void
    {
        $kok = $this->staff('keuken', 'Kim');

        $this->actingAs($kok)
            ->put(route('rooster.beschikbaarheid.update'), ['days' => [
                '2026-12-17' => 'kan',
                '2026-12-18' => 'kan_niet',
                // Verder dan 2 weken of in het verleden: wordt genegeerd
                '2027-03-01' => 'kan',
                '2026-12-01' => 'kan',
            ]])
            ->assertRedirect(route('rooster.beschikbaarheid'));

        $this->assertTrue(Roster::canWork($kok, '2026-12-17'));
        $this->assertFalse(Roster::canWork($kok, '2026-12-18'));
        // Niet ingevuld = kan niet
        $this->assertFalse(Roster::canWork($kok, '2026-12-19'));
        $this->assertSame(2, Availability::count());
    }

    public function test_je_kunt_geen_nooit_dag_van_een_ander_weghalen(): void
    {
        $bo = $this->staff('bezorger', 'Bo');
        $dayOff = FixedDayOff::create(['user_id' => $bo->id, 'weekday' => 7, 'reason' => 'Voetbaltraining']);

        $this->actingAs($this->staff('bezorger', 'Ander'))
            ->delete(route('rooster.nooit.destroy', $dayOff))
            ->assertForbidden();

        $this->assertDatabaseHas('fixed_days_off', ['id' => $dayOff->id]);
    }

    // --- Hoeveel zijn er nodig? ---

    public function test_berekening_van_hoeveel_er_nodig_zijn(): void
    {
        // Woensdag 23 december: kijk naar de woensdagen 16, 9 en 2 december en 25 november.
        // 10 + 20 + 15 + 23 = 68 bezorgde bestellingen, gemiddeld 17.
        foreach (['2026-12-16' => 10, '2026-12-09' => 20, '2026-12-02' => 15, '2026-11-25' => 23] as $date => $count) {
            for ($i = 0; $i < $count; $i++) {
                $this->order("{$date} 17:30");
            }
        }

        // Deze tellen niet mee: niet bezorgd, geannuleerd, of een andere weekdag
        $this->order('2026-12-09 18:00', 'onderweg');
        $this->order('2026-12-09 18:00', Order::CANCELLED);
        $this->order('2026-12-08 18:00');
        // Net na middernacht Nederlandse tijd is al donderdag, ook al is het in UTC nog woensdag
        $this->order('2026-12-10 00:30');

        $need = Roster::calculatedNeed('2026-12-23');

        $this->assertEquals(17, $need['average']);
        // 17 / 8 = 2,1 → 3 bezorgers
        $this->assertSame(3, $need['bezorger']);
        // 17 / 12 = 1,4 → 2 koks
        $this->assertSame(2, $need['keuken']);
    }

    public function test_zonder_bestellingen_is_er_minimaal_een_nodig(): void
    {
        $need = Roster::calculatedNeed('2026-12-23');

        $this->assertSame(1, $need['bezorger']);
        $this->assertSame(1, $need['keuken']);
    }

    public function test_dichte_dag_heeft_nul_nodig(): void
    {
        for ($i = 0; $i < 40; $i++) {
            $this->order('2026-12-09 18:00');
        }

        // Woensdag is voortaan dicht
        OpeningHour::where('weekday', 3)->update(['opens_at' => null, 'closes_at' => null]);
        // Ook een met de hand gekozen aantal verandert dat niet
        RosterDay::create(['date' => '2026-12-23', 'couriers_needed' => 5, 'cooks_needed' => 5]);

        $need = Roster::need('2026-12-23');
        $this->assertFalse($need['open']);
        $this->assertSame(0, $need['bezorger']);
        $this->assertSame(0, $need['keuken']);

        // Eén dag anders: dicht op donderdag 24 december
        SpecialDay::create(['date' => '2026-12-24', 'reason' => 'Kerstavond vrij']);
        $this->assertSame(0, Roster::need('2026-12-24')['bezorger']);
    }

    public function test_eigenaar_past_aantal_met_de_hand_aan(): void
    {
        $this->actingAs($this->eigenaar())
            ->put(route('eigenaar.rooster.need', '2026-12-17'), ['couriers_needed' => 4, 'cooks_needed' => ''])
            ->assertRedirect(route('eigenaar.rooster.index', ['week' => self::MONDAY]));

        $need = Roster::need('2026-12-17');
        $this->assertSame(4, $need['bezorger']);
        // Leeg gelaten: de berekening (minimaal 1)
        $this->assertSame(1, $need['keuken']);
        $this->assertTrue($need['manual']['bezorger']);
        $this->assertFalse($need['manual']['keuken']);
    }

    // --- Het voorstel ---

    public function test_voorstel_kiest_de_snelste(): void
    {
        $traag = $this->staff('bezorger', 'Traag');
        $snel = $this->staff('bezorger', 'Snel');
        $this->delivery($traag, 30);
        $this->delivery($snel, 12);

        $kokTraag = $this->staff('keuken', 'Kok Traag');
        $kokSnel = $this->staff('keuken', 'Kok Snel');
        $this->cooking($kokTraag, 25);
        $this->cooking($kokSnel, 9);

        // Allebei kunnen ze op maandag. Er is 1 van elk nodig.
        foreach ([$traag, $snel, $kokTraag, $kokSnel] as $user) {
            $this->canOn($user, [self::MONDAY]);
        }

        $this->propose();

        $this->assertSame([self::MONDAY], $this->plannedDates($snel));
        $this->assertSame([], $this->plannedDates($traag));
        $this->assertSame([self::MONDAY], $this->plannedDates($kokSnel));
        $this->assertSame([], $this->plannedDates($kokTraag));
    }

    public function test_niemand_krijgt_meer_dan_het_maximum_per_week(): void
    {
        $snel = $this->staff('bezorger', 'Snel');
        $traag = $this->staff('bezorger', 'Traag');
        $this->delivery($snel, 10);
        $this->delivery($traag, 30);
        $this->canOn($snel, $this->wholeWeek());
        $this->canOn($traag, $this->wholeWeek());

        // Elke dag 1 bezorger nodig. Snel zit na 4 diensten op het maximum, dan is Traag aan de beurt.
        $this->propose();

        $this->assertCount(4, $this->plannedDates($snel));
        $this->assertSame(['2026-12-14', '2026-12-15', '2026-12-16', '2026-12-17'], $this->plannedDates($snel));
        $this->assertSame(['2026-12-18', '2026-12-19', '2026-12-20'], $this->plannedDates($traag));
    }

    public function test_het_maximum_komt_uit_de_config(): void
    {
        config(['rooster.max_diensten_per_week' => 2]);
        $bo = $this->staff('bezorger', 'Bo');
        $this->canOn($bo, $this->wholeWeek());

        $this->propose();

        $this->assertCount(2, $this->plannedDates($bo));
    }

    public function test_nieuwe_medewerker_krijgt_het_gemiddelde(): void
    {
        $snel = $this->staff('bezorger', 'Snel');
        $traag = $this->staff('bezorger', 'Traag');
        $nieuw = $this->staff('bezorger', 'Nieuw');
        $this->delivery($snel, 10);
        $this->delivery($traag, 30);

        // Nieuw telt als (10 + 30) / 2 = 20 minuten: tussen Snel en Traag in
        $speeds = Roster::speeds('bezorger');
        $this->assertEquals(20, $speeds[$nieuw->id]['minutes']);
        $this->assertTrue($speeds[$nieuw->id]['new']);
        $this->assertFalse($speeds[$snel->id]['new']);

        // Op maandag zijn er 2 nodig: Snel en Nieuw, niet Traag
        RosterDay::create(['date' => self::MONDAY, 'couriers_needed' => 2]);
        foreach ([$snel, $traag, $nieuw] as $user) {
            $this->canOn($user, [self::MONDAY]);
        }

        $this->propose();

        $this->assertSame([self::MONDAY], $this->plannedDates($snel));
        $this->assertSame([self::MONDAY], $this->plannedDates($nieuw));
        $this->assertSame([], $this->plannedDates($traag));

        // De eigenaar ziet "nieuw" bij die persoon
        $this->actingAs($this->eigenaar())
            ->get(route('eigenaar.rooster.index', ['week' => self::MONDAY]))
            ->assertSeeInOrder(['Nieuw', 'nieuw', 'Telt als gemiddelde: 20 min']);
    }

    public function test_alleen_mensen_die_kunnen_worden_ingepland(): void
    {
        $snel = $this->staff('bezorger', 'Snel');
        $nooit = $this->staff('bezorger', 'Nooit');
        $traag = $this->staff('bezorger', 'Traag');
        $this->delivery($snel, 5);
        $this->delivery($nooit, 6);
        $this->delivery($traag, 40);

        // Snel heeft niets ingevuld (= kan niet).
        // Nooit staat op "kan", maar maandag is zijn vaste nooit-dag.
        $this->canOn($nooit, [self::MONDAY]);
        FixedDayOff::create(['user_id' => $nooit->id, 'weekday' => 1, 'reason' => 'Elke maandag college']);
        $this->canOn($traag, [self::MONDAY]);

        $this->propose();

        $this->assertSame([], $this->plannedDates($snel));
        $this->assertSame([], $this->plannedDates($nooit));
        $this->assertSame([self::MONDAY], $this->plannedDates($traag));

        // Ook de eigenaar kan iemand die niet kan, niet toevoegen
        $this->actingAs($this->eigenaar())
            ->post(route('eigenaar.rooster.shifts.store'), ['user_id' => $snel->id, 'date' => self::MONDAY])
            ->assertSessionHas('error', 'Snel kan op die dag niet.');
        $this->assertSame([], $this->plannedDates($snel));
    }

    public function test_melding_als_er_te_weinig_mensen_zijn(): void
    {
        $bo = $this->staff('bezorger', 'Bo');
        $this->canOn($bo, [self::MONDAY]);
        RosterDay::create(['date' => self::MONDAY, 'couriers_needed' => 3]);

        $this->propose();

        // Maandag: 3 bezorgers nodig, 1 kan er. En er is geen enkele kok.
        $this->actingAs($this->eigenaar())
            ->get(route('eigenaar.rooster.index', ['week' => self::MONDAY]))
            ->assertOk()
            ->assertSee('2 bezorgers te weinig')
            ->assertSee('1 kok te weinig');

        $this->assertSame('1 bezorger te weinig', Roster::shortage('bezorger', 2, 1));
        $this->assertSame('2 koks te weinig', Roster::shortage('keuken', 2, 0));
        $this->assertNull(Roster::shortage('bezorger', 2, 2));
    }

    public function test_eigenaar_voegt_toe_en_haalt_weg(): void
    {
        $eigenaar = $this->eigenaar();
        $bo = $this->staff('bezorger', 'Bo');
        $this->canOn($bo, ['2026-12-17']);

        $this->actingAs($eigenaar)
            ->post(route('eigenaar.rooster.shifts.store'), ['user_id' => $bo->id, 'date' => '2026-12-17'])
            ->assertSessionHas('status', 'Bo is ingepland.');
        $this->assertSame(['2026-12-17'], $this->plannedDates($bo));

        $shift = Shift::first();
        $this->actingAs($eigenaar)->delete(route('eigenaar.rooster.shifts.destroy', $shift));
        $this->assertSame([], $this->plannedDates($bo));
    }

    public function test_eigenaar_mag_iemand_boven_het_maximum_toevoegen_met_waarschuwing(): void
    {
        $eigenaar = $this->eigenaar();
        $ali = $this->staff('bezorger', 'Ali');
        $this->canOn($ali, $this->wholeWeek());
        foreach (['2026-12-14', '2026-12-15', '2026-12-16', '2026-12-17'] as $date) {
            Shift::create(['user_id' => $ali->id, 'date' => $date]);
        }

        // Op het maximum: in de keuzelijst met "(max bereikt)", nog geen waarschuwing
        $this->actingAs($eigenaar)
            ->get(route('eigenaar.rooster.index', ['week' => self::MONDAY]))
            ->assertSee('Ali (4/4) (max bereikt)')
            ->assertDontSee('van max 4 diensten');

        // De eigenaar beslist: toevoegen mag wel
        $this->actingAs($eigenaar)
            ->post(route('eigenaar.rooster.shifts.store'), ['user_id' => $ali->id, 'date' => '2026-12-18'])
            ->assertSessionHas('status', 'Ali is ingepland. Let op: Ali heeft nu 5 van max 4 diensten deze week.');
        $this->assertCount(5, $this->plannedDates($ali));

        $this->actingAs($eigenaar)
            ->get(route('eigenaar.rooster.index', ['week' => self::MONDAY]))
            ->assertSee('Ali: 5 van max 4 diensten')
            ->assertSee('Ali (5/4) (max bereikt)');
    }

    public function test_melding_als_er_meer_mensen_staan_dan_nodig(): void
    {
        $bo = $this->staff('bezorger', 'Bo');
        $ali = $this->staff('bezorger', 'Ali');
        $this->canOn($bo, [self::MONDAY]);
        $this->canOn($ali, [self::MONDAY]);
        RosterDay::create(['date' => self::MONDAY, 'couriers_needed' => 1]);
        Shift::create(['user_id' => $bo->id, 'date' => self::MONDAY]);
        Shift::create(['user_id' => $ali->id, 'date' => self::MONDAY]);

        $this->actingAs($this->eigenaar())
            ->get(route('eigenaar.rooster.index', ['week' => self::MONDAY]))
            ->assertOk()
            ->assertSee('1 bezorger meer dan nodig');

        $this->assertSame('2 koks meer dan nodig', Roster::surplus('keuken', 1, 3));
        $this->assertNull(Roster::surplus('bezorger', 2, 2));
        $this->assertNull(Roster::surplus('bezorger', 2, 1));
    }

    // --- Vaststellen ---

    public function test_medewerker_ziet_rooster_pas_na_vaststellen(): void
    {
        $eigenaar = $this->eigenaar();
        $bo = $this->staff('bezorger', 'Bo');
        $this->canOn($bo, ['2026-12-17', '2026-12-18']);

        $this->propose();
        $this->assertContains('2026-12-17', $this->plannedDates($bo));

        // Nog een concept: Bo ziet niets
        $this->actingAs($bo)->get(route('rooster.mijn'))
            ->assertOk()
            ->assertDontSee('Donderdag 17 december')
            ->assertSee('Je hebt nog geen diensten');

        // De eigenaar stelt het rooster vast
        $this->actingAs($eigenaar)
            ->post(route('eigenaar.rooster.publish'), ['week' => self::MONDAY])
            ->assertSessionHas('status');

        $this->actingAs($bo)->get(route('rooster.mijn'))
            ->assertSee('Donderdag 17 december')
            ->assertSee('Vrijdag 18 december');

        // Na het vaststellen mag de eigenaar nog aanpassen, en Bo ziet dat meteen
        $shift = Shift::where('user_id', $bo->id)->where('date', '2026-12-18')->first();
        $this->actingAs($eigenaar)->delete(route('eigenaar.rooster.shifts.destroy', $shift));

        $this->actingAs($bo)->get(route('rooster.mijn'))
            ->assertSee('Donderdag 17 december')
            ->assertDontSee('Vrijdag 18 december');
    }

    public function test_nieuw_voorstel_maakt_er_weer_een_concept_van(): void
    {
        $bo = $this->staff('bezorger', 'Bo');
        $this->canOn($bo, ['2026-12-17']);

        $this->propose();
        $this->actingAs($this->eigenaar())->post(route('eigenaar.rooster.publish'), ['week' => self::MONDAY]);
        $this->propose();

        $this->actingAs($bo)->get(route('rooster.mijn'))->assertDontSee('Donderdag 17 december');
    }

    // --- Rollen ---

    public function test_klant_mag_niets_van_het_rooster(): void
    {
        $klant = User::factory()->create(['role' => 'klant']);

        $this->actingAs($klant)->get(route('eigenaar.rooster.index'))->assertForbidden();
        $this->actingAs($klant)->post(route('eigenaar.rooster.propose'), ['week' => self::MONDAY])->assertForbidden();
        $this->actingAs($klant)->post(route('eigenaar.rooster.publish'), ['week' => self::MONDAY])->assertForbidden();
        $this->actingAs($klant)->get(route('rooster.beschikbaarheid'))->assertForbidden();
        $this->actingAs($klant)->put(route('rooster.beschikbaarheid.update'), ['days' => ['2026-12-17' => 'kan']])->assertForbidden();
        $this->actingAs($klant)->post(route('rooster.nooit.store'), ['weekday' => 1, 'reason' => 'Geen zin'])->assertForbidden();
        $this->actingAs($klant)->get(route('rooster.mijn'))->assertForbidden();

        $this->assertSame(0, Availability::count() + FixedDayOff::count() + Shift::count());
    }

    public function test_alleen_de_eigenaar_mag_het_rooster_maken(): void
    {
        foreach (['keuken', 'bezorger'] as $role) {
            $medewerker = $this->staff($role, ucfirst($role));
            $this->canOn($medewerker, [self::MONDAY]);

            $this->actingAs($medewerker)->get(route('eigenaar.rooster.index'))->assertForbidden();
            $this->actingAs($medewerker)->post(route('eigenaar.rooster.propose'), ['week' => self::MONDAY])->assertForbidden();
            $this->actingAs($medewerker)->post(route('eigenaar.rooster.publish'), ['week' => self::MONDAY])->assertForbidden();
            $this->actingAs($medewerker)->put(route('eigenaar.rooster.need', self::MONDAY), ['couriers_needed' => 9])->assertForbidden();
            $this->actingAs($medewerker)
                ->post(route('eigenaar.rooster.shifts.store'), ['user_id' => $medewerker->id, 'date' => self::MONDAY])
                ->assertForbidden();

            // Hun eigen pagina's mogen ze wel zien
            $this->actingAs($medewerker)->get(route('rooster.beschikbaarheid'))->assertOk();
            $this->actingAs($medewerker)->get(route('rooster.mijn'))->assertOk();
        }

        $this->assertSame(0, Shift::count() + RosterDay::count());

        // Een gast moet eerst inloggen
        auth()->logout();
        $this->get(route('eigenaar.rooster.index'))->assertRedirect(route('login'));
        $this->get(route('rooster.mijn'))->assertRedirect(route('login'));
    }

    public function test_eigenaar_ziet_rooster_met_nooit_dagen_en_reden(): void
    {
        $bo = $this->staff('bezorger', 'Bo');
        $kim = $this->staff('keuken', 'Kim');
        FixedDayOff::create(['user_id' => $bo->id, 'weekday' => 7, 'reason' => 'Voetbaltraining']);

        $this->actingAs($this->eigenaar())->get('/eigenaar')->assertSee(route('eigenaar.rooster.index'));

        $this->actingAs($this->eigenaar())
            ->get(route('eigenaar.rooster.index', ['week' => self::MONDAY]))
            ->assertOk()
            ->assertSee('Wie kan er? Bezorgers')
            ->assertSee('Wie kan er? Keuken')
            ->assertSee('Bo')
            ->assertSee('Kim')
            ->assertSee('Nooit op zondag: Voetbaltraining');
    }
}
