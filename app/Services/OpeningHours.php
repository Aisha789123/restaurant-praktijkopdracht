<?php

namespace App\Services;

use App\Models\Holiday;
use App\Models\OpeningHour;
use App\Models\SpecialDay;
use Carbon\CarbonImmutable;

/**
 * Alle regels voor open of dicht staan hier, op één plek.
 *
 * Welke tijden gelden op een datum? In deze volgorde:
 * 1. "Eén dag anders" van de eigenaar
 * 2. Een feestdag (open = gewone tijden, dicht of niet gekozen = dicht)
 * 3. De gewone tijden van die weekdag
 *
 * We rekenen altijd in Nederlandse tijd (Europe/Amsterdam).
 */
class OpeningHours
{
    public const WEEKDAYS = [
        1 => 'Maandag',
        2 => 'Dinsdag',
        3 => 'Woensdag',
        4 => 'Donderdag',
        5 => 'Vrijdag',
        6 => 'Zaterdag',
        7 => 'Zondag',
    ];

    /**
     * Het huidige moment in Nederlandse tijd.
     */
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('openingstijden.tijdzone'));
    }

    /**
     * De dienst die op deze datum begint.
     * 'opens' en 'closes' zijn leeg als de zaak die dag dicht is.
     * 'reason' is de reden van "Eén dag anders" of de naam van de feestdag.
     *
     * @return array{opens: ?CarbonImmutable, closes: ?CarbonImmutable, reason: ?string}
     */
    public static function day(CarbonImmutable $date): array
    {
        $date = $date->setTimezone(config('openingstijden.tijdzone'))->startOfDay();
        $dateString = $date->format('Y-m-d');

        // 1. Eén dag anders gaat voor alles
        $special = SpecialDay::where('date', $dateString)->first();
        if ($special) {
            return self::shift($date, $special->opens_at, $special->closes_at, $special->reason);
        }

        // 2. Feestdag: alleen open als de eigenaar "open" koos
        $reason = null;
        $holiday = Holiday::where('date', $dateString)->first();
        if ($holiday) {
            if ($holiday->is_open !== true) {
                return self::shift($date, null, null, $holiday->name);
            }
            $reason = $holiday->name;
        }

        // 3. De gewone tijden van deze weekdag (isoWeekday: maandag = 1)
        $week = OpeningHour::where('weekday', $date->isoWeekday())->first();

        return self::shift($date, $week?->opens_at, $week?->closes_at, $reason);
    }

    /**
     * Is de zaak open op dit moment?
     */
    public static function isOpen(?CarbonImmutable $moment = null): bool
    {
        return self::currentShift($moment ?? self::now()) !== null;
    }

    /**
     * Alles wat de klant moet zien: open of dicht, de tekst en eventueel een reden.
     *
     * @return array{open: bool, text: string, reason: ?string}
     */
    public static function status(?CarbonImmutable $now = null): array
    {
        $now ??= self::now();

        // Nu open?
        $current = self::currentShift($now);
        if ($current) {
            return [
                'open' => true,
                'text' => 'Nu open tot '.$current['closes']->format('H:i'),
                'reason' => $current['reason'],
            ];
        }

        // Dicht: wanneer gaan we weer open?
        $today = self::day($now);
        $next = self::nextOpening($now);

        if (! $next) {
            $text = 'Gesloten';
        } elseif ($next->isSameDay($now)) {
            $text = 'Gesloten, vandaag open om '.$next->format('H:i');
        } elseif ($next->isSameDay($now->addDay())) {
            $text = 'Gesloten, morgen open om '.$next->format('H:i');
        } else {
            // Bijvoorbeeld "vrijdag 25 december"
            $text = 'Gesloten, '.$next->locale('nl')->translatedFormat('l j F').' open om '.$next->format('H:i');
        }

        return ['open' => false, 'text' => $text, 'reason' => $today['reason']];
    }

    /**
     * De tijden van vandaag en de zes dagen daarna, voor onderaan het menu.
     *
     * @return array<int, array{date: CarbonImmutable, opens: ?CarbonImmutable, closes: ?CarbonImmutable, reason: ?string}>
     */
    public static function week(?CarbonImmutable $now = null): array
    {
        $start = ($now ?? self::now())->startOfDay();
        $days = [];

        for ($i = 0; $i < 7; $i++) {
            $date = $start->addDays($i);
            $days[] = ['date' => $date] + self::day($date);
        }

        return $days;
    }

    /**
     * Feestdagen in de komende dagen waarvoor de eigenaar nog niets koos.
     */
    public static function holidaysWithoutChoice(int $days = 30): \Illuminate\Support\Collection
    {
        $today = self::now();

        return Holiday::whereNull('is_open')
            ->whereBetween('date', [$today->format('Y-m-d'), $today->addDays($days)->format('Y-m-d')])
            ->orderBy('date')
            ->get();
    }

    /**
     * De dienst waarin dit moment valt, of null.
     * We kijken ook naar gisteren: een dienst tot na middernacht hoort bij de dag ervoor.
     */
    private static function currentShift(CarbonImmutable $moment): ?array
    {
        $moment = $moment->setTimezone(config('openingstijden.tijdzone'));

        foreach ([$moment->subDay(), $moment] as $date) {
            $shift = self::day($date);

            // Open vanaf de opentijd; precies op de sluittijd is de zaak dicht
            if ($shift['opens'] && $moment->gte($shift['opens']) && $moment->lt($shift['closes'])) {
                return $shift;
            }
        }

        return null;
    }

    /**
     * Het eerstvolgende moment dat de zaak opengaat, binnen 30 dagen.
     */
    private static function nextOpening(CarbonImmutable $now): ?CarbonImmutable
    {
        for ($i = 0; $i <= 30; $i++) {
            $shift = self::day($now->addDays($i));

            if ($shift['opens'] && $shift['opens']->gt($now)) {
                return $shift['opens'];
            }
        }

        return null;
    }

    /**
     * Maak van een datum en twee tijden een dienst met begin en eind.
     */
    private static function shift(CarbonImmutable $date, ?string $opens, ?string $closes, ?string $reason): array
    {
        // Geen tijden, of gelijke tijden (ongeldig): dicht
        if (! $opens || ! $closes || $opens === $closes) {
            return ['opens' => null, 'closes' => null, 'reason' => $reason];
        }

        $open = $date->setTimeFromTimeString($opens);
        $close = $date->setTimeFromTimeString($closes);

        // Sluittijd vroeger dan de opentijd? Dan sluit de zaak de volgende dag (bv. 16:00 tot 01:00)
        if ($close->lt($open)) {
            $close = $close->addDay();
        }

        return ['opens' => $open, 'closes' => $close, 'reason' => $reason];
    }
}
