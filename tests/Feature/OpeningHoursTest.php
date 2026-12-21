<?php

namespace Tests\Feature;

use App\Models\Holiday;
use App\Models\OpeningHour;
use App\Models\SpecialDay;
use App\Services\OpeningHours;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * De regels voor open of dicht. De vaste testtijd is woensdag 16 december 2026, 18:00.
 */
class OpeningHoursTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->openEveryDay('16:00', '22:00');
    }

    private function holiday(string $date, string $name, ?bool $isOpen): void
    {
        $holiday = new Holiday;
        $holiday->date = $date;
        $holiday->name = $name;
        $holiday->is_open = $isOpen;
        $holiday->save();
    }

    // --- Precies rond 16:00 en 22:00 ---

    public function test_1559_is_dicht(): void
    {
        $this->travelToLocal('2026-12-16 15:59');

        $this->assertFalse(OpeningHours::isOpen());
        $this->assertSame('Gesloten, vandaag open om 16:00', OpeningHours::status()['text']);
    }

    public function test_1600_is_open(): void
    {
        $this->travelToLocal('2026-12-16 16:00');

        $this->assertTrue(OpeningHours::isOpen());
        $this->assertSame('Nu open tot 22:00', OpeningHours::status()['text']);
    }

    public function test_2159_is_open(): void
    {
        $this->travelToLocal('2026-12-16 21:59');

        $this->assertTrue(OpeningHours::isOpen());
    }

    public function test_2200_is_dicht(): void
    {
        $this->travelToLocal('2026-12-16 22:00');

        $this->assertFalse(OpeningHours::isOpen());
        $this->assertSame('Gesloten, morgen open om 16:00', OpeningHours::status()['text']);
    }

    // --- Sluiten na middernacht ---

    public function test_sluiten_om_0100_open_om_0030(): void
    {
        $this->openEveryDay('16:00', '01:00');
        $this->travelToLocal('2026-12-17 00:30');

        $this->assertTrue(OpeningHours::isOpen());
        $this->assertSame('Nu open tot 01:00', OpeningHours::status()['text']);
    }

    public function test_sluiten_om_0100_dicht_om_0100(): void
    {
        $this->openEveryDay('16:00', '01:00');
        $this->travelToLocal('2026-12-17 01:00');

        $this->assertFalse(OpeningHours::isOpen());
        $this->assertSame('Gesloten, vandaag open om 16:00', OpeningHours::status()['text']);
    }

    public function test_dienst_van_gisteren_telt_ook_als_vandaag_dicht_is(): void
    {
        // Woensdag open tot 01:00, donderdag dicht. Donderdag 00:30 hoort nog bij woensdag.
        OpeningHour::where('weekday', 3)->update(['opens_at' => '16:00', 'closes_at' => '01:00']);
        OpeningHour::where('weekday', 4)->update(['opens_at' => null, 'closes_at' => null]);

        $this->travelToLocal('2026-12-17 00:30');
        $this->assertTrue(OpeningHours::isOpen());
    }

    public function test_gelijke_open_en_sluittijd_is_dicht(): void
    {
        $this->openEveryDay('16:00', '16:00');

        $this->assertFalse(OpeningHours::isOpen());
        $this->assertSame('Gesloten', OpeningHours::status()['text']);
    }

    // --- Eén dag anders ---

    public function test_een_dag_anders_geldt_alleen_die_dag(): void
    {
        SpecialDay::create(['date' => '2026-12-16', 'opens_at' => null, 'closes_at' => null, 'reason' => 'Verbouwing']);

        // Woensdag 18:00: dicht, met de reden
        $status = OpeningHours::status();
        $this->assertFalse($status['open']);
        $this->assertSame('Gesloten, morgen open om 16:00', $status['text']);
        $this->assertSame('Verbouwing', $status['reason']);

        // Donderdag 18:00: gewoon open
        $this->travelToLocal('2026-12-17 18:00');
        $this->assertTrue(OpeningHours::isOpen());
        $this->assertNull(OpeningHours::status()['reason']);
    }

    public function test_een_dag_anders_met_andere_tijden(): void
    {
        SpecialDay::create(['date' => '2026-12-16', 'opens_at' => '12:00', 'closes_at' => '17:00', 'reason' => 'Kerstmarkt']);

        $this->travelToLocal('2026-12-16 12:00');
        $this->assertSame(['open' => true, 'text' => 'Nu open tot 17:00', 'reason' => 'Kerstmarkt'], OpeningHours::status());

        $this->travelToLocal('2026-12-16 18:00');
        $this->assertFalse(OpeningHours::isOpen());
    }

    public function test_een_dag_anders_gaat_voor_een_feestdag(): void
    {
        $this->holiday('2026-12-25', 'Eerste Kerstdag', false);
        SpecialDay::create(['date' => '2026-12-25', 'opens_at' => '12:00', 'closes_at' => '15:00', 'reason' => 'Kerstlunch']);

        $this->travelToLocal('2026-12-25 13:00');
        $this->assertSame(['open' => true, 'text' => 'Nu open tot 15:00', 'reason' => 'Kerstlunch'], OpeningHours::status());
    }

    // --- Feestdagen ---

    public function test_feestdag_open_gebruikt_de_gewone_tijden(): void
    {
        $this->holiday('2026-12-25', 'Eerste Kerstdag', true);

        $this->travelToLocal('2026-12-25 18:00');
        $this->assertSame(['open' => true, 'text' => 'Nu open tot 22:00', 'reason' => 'Eerste Kerstdag'], OpeningHours::status());
    }

    public function test_feestdag_dicht(): void
    {
        $this->holiday('2026-12-25', 'Eerste Kerstdag', false);

        $this->travelToLocal('2026-12-25 18:00');
        $status = OpeningHours::status();
        $this->assertFalse($status['open']);
        $this->assertSame('Gesloten, morgen open om 16:00', $status['text']);
        $this->assertSame('Eerste Kerstdag', $status['reason']);
    }

    public function test_feestdag_niet_gekozen_is_dicht(): void
    {
        $this->holiday('2026-12-25', 'Eerste Kerstdag', null);

        $this->travelToLocal('2026-12-25 18:00');
        $this->assertFalse(OpeningHours::isOpen());
        $this->assertSame('Eerste Kerstdag', OpeningHours::status()['reason']);
    }

    // --- De teksten ---

    public function test_tekst_met_dag_en_datum(): void
    {
        // Alleen op vrijdag open. Woensdag 16 december: de eerstvolgende keer is vrijdag 18 december.
        OpeningHour::where('weekday', '!=', 5)->update(['opens_at' => null, 'closes_at' => null]);

        $this->assertSame('Gesloten, vrijdag 18 december open om 16:00', OpeningHours::status()['text']);
    }

    public function test_tekst_vrijdag_25_december(): void
    {
        // Dicht tot en met donderdag 24 december
        foreach (['2026-12-16', '2026-12-17', '2026-12-18', '2026-12-19', '2026-12-20', '2026-12-21', '2026-12-22', '2026-12-23', '2026-12-24'] as $date) {
            SpecialDay::create(['date' => $date, 'opens_at' => null, 'closes_at' => null, 'reason' => 'Vakantie']);
        }

        $status = OpeningHours::status();
        $this->assertSame('Gesloten, vrijdag 25 december open om 16:00', $status['text']);
        $this->assertSame('Vakantie', $status['reason']);
    }

    public function test_alle_weekdagen_dicht(): void
    {
        $this->openEveryDay(null, null);

        $this->assertFalse(OpeningHours::isOpen());
        $this->assertSame(['open' => false, 'text' => 'Gesloten', 'reason' => null], OpeningHours::status());
    }

    public function test_geen_tijden_ingesteld_is_dicht(): void
    {
        OpeningHour::query()->delete();

        $this->assertFalse(OpeningHours::isOpen());
    }

    public function test_rekent_in_nederlandse_tijd(): void
    {
        // 15:30 UTC is 16:30 in Nederland (winter): open
        $this->travelTo(\Carbon\CarbonImmutable::parse('2026-12-16 15:30', 'UTC'));

        $this->assertTrue(OpeningHours::isOpen());
    }

    // --- Wat de klant ziet ---

    public function test_menu_winkelmand_en_afrekenen_tonen_de_status(): void
    {
        $this->get('/')->assertSee('Nu open tot 22:00');
        $this->get('/winkelmand')->assertSee('Nu open tot 22:00');

        $this->travelToLocal('2026-12-16 23:00');
        $this->get('/')->assertSee('Gesloten, morgen open om 16:00');
        $this->get('/winkelmand')->assertSee('Gesloten, morgen open om 16:00');
    }

    public function test_reden_staat_op_het_menu(): void
    {
        SpecialDay::create(['date' => '2026-12-16', 'opens_at' => '16:00', 'closes_at' => '20:00', 'reason' => 'Personeelsfeest']);

        $this->get('/')->assertSee('Nu open tot 20:00')->assertSee('Personeelsfeest');
    }

    public function test_menu_toont_de_tijden_van_deze_week(): void
    {
        SpecialDay::create(['date' => '2026-12-18', 'opens_at' => null, 'closes_at' => null, 'reason' => 'Verbouwing']);

        $this->get('/')
            ->assertSee('Openingstijden deze week')
            ->assertSeeInOrder(['Vandaag', '16:00 – 22:00', 'Donderdag 17 december', 'Vrijdag 18 december', 'Dicht', 'Verbouwing', 'Dinsdag 22 december']);
    }
}
