<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\OpeningHour;
use App\Models\SpecialDay;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Het scherm Openingstijden van de eigenaar, en het ophalen van feestdagen.
 * De vaste testtijd is woensdag 16 december 2026, 18:00.
 */
class OpeningHoursOwnerTest extends TestCase
{
    use RefreshDatabase;

    private User $eigenaar;

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        $this->openEveryDay();
        $this->eigenaar = User::factory()->create(['role' => 'eigenaar']);
    }

    // Nep-antwoord van Nager.Date voor 2026 en 2027
    private function fakeHolidays(string $kerstNaam = 'Eerste Kerstdag'): void
    {
        Http::fake([
            'date.nager.at/api/v3/PublicHolidays/2026/NL' => Http::response([
                ['date' => '2026-12-25', 'localName' => $kerstNaam, 'name' => 'Christmas Day'],
                ['date' => '2026-12-26', 'localName' => 'Tweede Kerstdag', 'name' => 'St. Stephen\'s Day'],
            ]),
            'date.nager.at/api/v3/PublicHolidays/2027/NL' => Http::response([
                ['date' => '2027-01-01', 'localName' => 'Nieuwjaarsdag', 'name' => 'New Year\'s Day'],
            ]),
        ]);
    }

    private function holiday(string $date, string $name, ?bool $isOpen): Holiday
    {
        $holiday = new Holiday;
        $holiday->date = $date;
        $holiday->name = $name;
        $holiday->is_open = $isOpen;
        $holiday->save();

        return $holiday;
    }

    // Het weekformulier: elke dag 16:00 tot 22:00, met wijzigingen
    private function weekForm(array $changes = []): array
    {
        $days = [];
        foreach (range(1, 7) as $day) {
            $days[$day] = ['opens' => '16:00', 'closes' => '22:00'];
        }

        return ['days' => array_replace_recursive($days, $changes)];
    }

    // --- Weektijden ---

    public function test_eigenaar_ziet_het_scherm_en_de_knop_op_het_eigenaarsscherm(): void
    {
        $this->fakeHolidays();

        $this->actingAs($this->eigenaar)->get('/eigenaar')->assertSee(route('eigenaar.openingstijden.index'));
        $this->actingAs($this->eigenaar)->get('/eigenaar/openingstijden')
            ->assertOk()
            ->assertSee('Gewone tijden')
            ->assertSee('Eén dag anders')
            ->assertSee('Feestdagen');
    }

    public function test_eigenaar_stelt_weektijden_in(): void
    {
        $this->actingAs($this->eigenaar)
            ->put('/eigenaar/openingstijden/week', $this->weekForm([
                1 => ['closed' => '1'],
                5 => ['opens' => '17:00', 'closes' => '01:00'],
            ]))
            ->assertRedirect(route('eigenaar.openingstijden.index'))
            ->assertSessionHasNoErrors();

        $this->assertNull(OpeningHour::where('weekday', 1)->value('opens_at'));
        $vrijdag = OpeningHour::where('weekday', 5)->first();
        $this->assertSame(['17:00', '01:00'], [$vrijdag->opens_at, $vrijdag->closes_at]);
    }

    public function test_gelijke_tijden_zijn_ongeldig(): void
    {
        $this->actingAs($this->eigenaar)
            ->put('/eigenaar/openingstijden/week', $this->weekForm([3 => ['opens' => '16:00', 'closes' => '16:00']]))
            ->assertSessionHasErrors(['days.3.closes' => 'Woensdag: de sluittijd mag niet gelijk zijn aan de opentijd.']);

        $this->assertSame('22:00', OpeningHour::where('weekday', 3)->value('closes_at'));
    }

    public function test_ontbrekende_tijd_geeft_melding_met_de_dag(): void
    {
        $this->actingAs($this->eigenaar)
            ->put('/eigenaar/openingstijden/week', $this->weekForm([2 => ['opens' => '']]))
            ->assertSessionHasErrors(['days.2.opens' => 'Dinsdag: vul een opentijd in, of kies dicht.']);
    }

    // --- Eén dag anders ---

    public function test_een_dag_anders_toevoegen_aanpassen_en_weghalen(): void
    {
        $this->actingAs($this->eigenaar)
            ->post('/eigenaar/openingstijden/dagen', ['date' => '2026-12-24', 'opens_at' => '16:00', 'closes_at' => '20:00', 'reason' => 'Kerstavond'])
            ->assertSessionHasNoErrors();

        $day = SpecialDay::sole();
        $this->assertSame(['2026-12-24', '16:00', '20:00', 'Kerstavond'], [$day->date, $day->opens_at, $day->closes_at, $day->reason]);

        // Aanpassen: toch dicht
        $this->actingAs($this->eigenaar)->get(route('eigenaar.openingstijden.days.edit', $day))->assertOk()->assertSee('Kerstavond');
        $this->actingAs($this->eigenaar)
            ->put(route('eigenaar.openingstijden.days.update', $day), ['date' => '2026-12-24', 'closed' => '1', 'reason' => 'Kerstavond, dicht'])
            ->assertSessionHasNoErrors();
        $this->assertTrue($day->fresh()->isClosed());

        // Weghalen
        $this->actingAs($this->eigenaar)->delete(route('eigenaar.openingstijden.days.destroy', $day));
        $this->assertSame(0, SpecialDay::count());
    }

    public function test_een_dag_anders_heeft_een_reden_nodig(): void
    {
        $this->actingAs($this->eigenaar)
            ->post('/eigenaar/openingstijden/dagen', ['date' => '2026-12-24', 'closed' => '1', 'reason' => ''])
            ->assertSessionHasErrors(['reason' => 'Vul een reden in, bijvoorbeeld "Kerstavond".']);
    }

    public function test_een_dag_anders_niet_in_het_verleden_en_niet_dubbel(): void
    {
        $this->actingAs($this->eigenaar)
            ->post('/eigenaar/openingstijden/dagen', ['date' => '2026-12-15', 'closed' => '1', 'reason' => 'Te laat'])
            ->assertSessionHasErrors(['date' => 'Kies vandaag of een datum in de toekomst.']);

        SpecialDay::create(['date' => '2026-12-24', 'opens_at' => null, 'closes_at' => null, 'reason' => 'Dicht']);
        $this->actingAs($this->eigenaar)
            ->post('/eigenaar/openingstijden/dagen', ['date' => '2026-12-24', 'closed' => '1', 'reason' => 'Nog een keer'])
            ->assertSessionHasErrors(['date' => 'Voor deze datum is er al een andere dag. Pas die aan.']);
    }

    // --- Feestdagen ophalen ---

    public function test_feestdagen_worden_opgehaald_als_ze_ontbreken(): void
    {
        $this->fakeHolidays();

        $this->actingAs($this->eigenaar)->get('/eigenaar/openingstijden')
            ->assertOk()
            ->assertSee('Eerste Kerstdag')
            ->assertSee('Nog niet gekozen (dan dicht)');

        $this->assertSame(3, Holiday::count());
        $this->assertNull(Holiday::where('date', '2026-12-25')->value('is_open'));
        Http::assertSentCount(2);

        // De tweede keer zijn ze er al: niet opnieuw ophalen
        $this->actingAs($this->eigenaar)->get('/eigenaar/openingstijden');
        Http::assertSentCount(2);
    }

    public function test_eigenaar_kiest_open_of_dicht(): void
    {
        $kerst = $this->holiday('2026-12-25', 'Eerste Kerstdag', null);

        $this->actingAs($this->eigenaar)->patch(route('eigenaar.openingstijden.holidays.set', $kerst), ['is_open' => '1'])
            ->assertSessionHas('status', 'Eerste Kerstdag: open met de gewone tijden.');
        $this->assertTrue($kerst->fresh()->is_open);

        $this->actingAs($this->eigenaar)->patch(route('eigenaar.openingstijden.holidays.set', $kerst), ['is_open' => '0']);
        $this->assertFalse($kerst->fresh()->is_open);
    }

    public function test_opnieuw_ophalen_overschrijft_nooit_de_keuze_van_de_eigenaar(): void
    {
        $this->holiday('2026-12-25', 'Kerstmis', true);
        $this->holiday('2026-12-26', 'Tweede Kerstdag', false);

        // Nager geeft nu een andere naam terug
        $this->fakeHolidays('Eerste Kerstdag');

        $this->actingAs($this->eigenaar)->post('/eigenaar/openingstijden/feestdagen/ophalen')
            ->assertSessionHas('status', 'De feestdagen zijn opnieuw opgehaald. Je keuzes zijn blijven staan.');

        $kerst = Holiday::where('date', '2026-12-25')->sole();
        $this->assertSame('Eerste Kerstdag', $kerst->name);
        $this->assertTrue($kerst->is_open);
        $this->assertFalse(Holiday::where('date', '2026-12-26')->sole()->is_open);
        // Nieuwjaarsdag 2027 is erbij gekomen, zonder keuze
        $this->assertNull(Holiday::where('date', '2027-01-01')->sole()->is_open);
    }

    public function test_storing_bij_ophalen_geeft_nette_melding_en_bestaande_feestdagen_blijven(): void
    {
        $this->holiday('2026-12-25', 'Eerste Kerstdag', true);
        Http::fake(['date.nager.at/*' => Http::response('kapot', 500)]);

        // Bij het openen ontbreekt 2027: ophalen mislukt, maar het scherm werkt
        $this->actingAs($this->eigenaar)->get('/eigenaar/openingstijden')
            ->assertOk()
            ->assertSee('De feestdagen ophalen lukte nu niet.')
            ->assertSee('Eerste Kerstdag');

        $this->actingAs($this->eigenaar)->post('/eigenaar/openingstijden/feestdagen/ophalen')
            ->assertSessionHas('error');

        $this->assertTrue(Holiday::sole()->is_open);
    }

    public function test_timeout_bij_ophalen_geeft_nette_melding(): void
    {
        Http::fake(['date.nager.at/*' => Http::failedConnection()]);

        $this->actingAs($this->eigenaar)->get('/eigenaar/openingstijden')
            ->assertOk()
            ->assertSee('De feestdagen ophalen lukte nu niet.');
    }

    public function test_command_haalt_feestdagen_op(): void
    {
        $this->fakeHolidays();

        $this->artisan('feestdagen:ophalen')
            ->expectsOutput('Feestdagen opgehaald voor 2026 en 2027.')
            ->assertSuccessful();

        $this->assertSame(3, Holiday::count());
    }

    public function test_command_bij_storing(): void
    {
        Http::fake(['date.nager.at/*' => Http::response('kapot', 503)]);

        $this->artisan('feestdagen:ophalen')->assertFailed();
    }

    public function test_command_staat_elke_dag_in_de_scheduler(): void
    {
        Artisan::call('schedule:list');

        $this->assertStringContainsString('feestdagen:ophalen', Artisan::output());
    }

    public function test_een_klant_wacht_nooit_op_de_feestdagen(): void
    {
        Http::fake();

        $this->get('/');
        $this->get('/winkelmand');

        Http::assertNothingSent();
    }

    // --- Waarschuwing op het eigenaarsscherm ---

    public function test_waarschuwing_voor_feestdag_zonder_keuze_in_30_dagen(): void
    {
        $this->holiday('2026-12-25', 'Eerste Kerstdag', null);
        $this->holiday('2026-12-26', 'Tweede Kerstdag', true);
        $this->holiday('2027-04-27', 'Koningsdag', null);

        $this->actingAs($this->eigenaar)->get('/eigenaar')
            ->assertSee('Let op: kies open of dicht')
            ->assertSee('Eerste Kerstdag, vrijdag 25 december')
            ->assertDontSee('Tweede Kerstdag')
            ->assertDontSee('Koningsdag');
    }

    public function test_geen_waarschuwing_als_alles_gekozen_is(): void
    {
        $this->holiday('2026-12-25', 'Eerste Kerstdag', false);

        $this->actingAs($this->eigenaar)->get('/eigenaar')->assertDontSee('Let op: kies open of dicht');
    }

    // --- Alleen de eigenaar ---

    public function test_alleen_de_eigenaar_mag_tijden_aanpassen(): void
    {
        Http::fake();
        $day = SpecialDay::create(['date' => '2026-12-24', 'opens_at' => '16:00', 'closes_at' => '20:00', 'reason' => 'Kerstavond']);
        $kerst = $this->holiday('2026-12-25', 'Eerste Kerstdag', null);

        $requests = [
            ['get', '/eigenaar/openingstijden', []],
            ['put', '/eigenaar/openingstijden/week', $this->weekForm([1 => ['closed' => '1']])],
            ['post', '/eigenaar/openingstijden/dagen', ['date' => '2026-12-30', 'closed' => '1', 'reason' => 'Nep']],
            ['get', route('eigenaar.openingstijden.days.edit', $day), []],
            ['put', route('eigenaar.openingstijden.days.update', $day), ['date' => '2026-12-24', 'closed' => '1', 'reason' => 'Nep']],
            ['delete', route('eigenaar.openingstijden.days.destroy', $day), []],
            ['patch', route('eigenaar.openingstijden.holidays.set', $kerst), ['is_open' => '1']],
            ['post', '/eigenaar/openingstijden/feestdagen/ophalen', []],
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

        // Er is niets veranderd en er is niets opgehaald
        $this->assertSame('16:00', OpeningHour::where('weekday', 1)->value('opens_at'));
        $this->assertSame('Kerstavond', $day->fresh()->reason);
        $this->assertSame(1, SpecialDay::count());
        $this->assertNull($kerst->fresh()->is_open);
        Http::assertNothingSent();
    }
}
