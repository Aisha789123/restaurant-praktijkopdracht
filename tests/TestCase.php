<?php

namespace Tests;

use App\Models\OpeningHour;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Elke test begint op hetzelfde vaste moment: woensdag 16 december 2026, 18:00 Nederlandse tijd.
     * Zo hangt geen enkele test af van de echte tijd. Een test kan zelf een ander moment kiezen.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-12-16 18:00', 'Europe/Amsterdam'));
    }

    /**
     * Zet de zaak elke dag open, standaard van 16:00 tot 22:00.
     */
    protected function openEveryDay(?string $opens = '16:00', ?string $closes = '22:00'): void
    {
        foreach (range(1, 7) as $weekday) {
            OpeningHour::updateOrCreate(['weekday' => $weekday], ['opens_at' => $opens, 'closes_at' => $closes]);
        }
    }

    /**
     * Ga naar een moment in Nederlandse tijd, bijvoorbeeld '2026-12-16 21:59'.
     */
    protected function travelToLocal(string $moment): void
    {
        $this->travelTo(CarbonImmutable::parse($moment, 'Europe/Amsterdam'));
    }
}
