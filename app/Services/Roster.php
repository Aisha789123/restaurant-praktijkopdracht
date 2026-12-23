<?php

namespace App\Services;

use App\Models\Availability;
use App\Models\FixedDayOff;
use App\Models\Order;
use App\Models\RosterDay;
use App\Models\Shift;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Alle regels voor het rooster staan hier.
 *
 * - Hoeveel bezorgers en koks zijn er nodig op een dag?
 * - Wie kan er op een dag werken?
 * - Wie is het snelst?
 * - Het voorstel: de snelste mensen die kunnen, met een maximum per week.
 *
 * Datums zijn tekst zoals "2026-12-24", in Nederlandse tijd.
 */
class Roster
{
    // De twee rollen in het rooster, met de woorden voor op het scherm
    public const ROLES = [
        'bezorger' => ['title' => 'Bezorgers', 'one' => 'bezorger', 'many' => 'bezorgers'],
        'keuken' => ['title' => 'Keuken', 'one' => 'kok', 'many' => 'koks'],
    ];

    /**
     * De maandag van de week waarin deze datum valt. Zonder datum: deze week.
     */
    public static function weekStart(?string $date = null): CarbonImmutable
    {
        $day = $date ? CarbonImmutable::parse($date, config('openingstijden.tijdzone')) : OpeningHours::now();

        return $day->startOfWeek(CarbonImmutable::MONDAY)->startOfDay();
    }

    /**
     * De zeven datums van een week, als tekst.
     *
     * @return array<int, string>
     */
    public static function weekDates(CarbonImmutable $monday): array
    {
        return array_map(fn ($i) => $monday->addDays($i)->format('Y-m-d'), range(0, 6));
    }

    /**
     * Alle medewerkers met deze rol, op naam.
     */
    public static function staff(string $role): Collection
    {
        return User::where('role', $role)->orderBy('name')->get();
    }

    /**
     * Wie kan er werken? [user_id => [datum => true/false]]
     * Alleen "kan" telt, en nooit op een vaste nooit-dag.
     *
     * @param  array<int, string>  $dates
     * @return array<int, array<string, bool>>
     */
    public static function canWorkMap(array $dates): array
    {
        $chosen = Availability::whereIn('date', $dates)->where('available', true)->get()
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->pluck('date')->all());

        $daysOff = FixedDayOff::all()->groupBy('user_id')
            ->map(fn ($rows) => $rows->pluck('weekday')->all());

        $map = [];
        foreach (User::whereIn('role', array_keys(self::ROLES))->pluck('id') as $userId) {
            foreach ($dates as $date) {
                $weekday = CarbonImmutable::parse($date)->isoWeekday();
                $map[$userId][$date] = in_array($date, $chosen[$userId] ?? [], true)
                    && ! in_array($weekday, $daysOff[$userId] ?? [], true);
            }
        }

        return $map;
    }

    /**
     * Kan deze medewerker op deze dag werken?
     */
    public static function canWork(User $user, string $date): bool
    {
        return self::canWorkMap([$date])[$user->id][$date] ?? false;
    }

    /**
     * Wat de berekening zegt voor een dag: het gemiddelde aantal bezorgde bestellingen
     * en hoeveel bezorgers en koks er nodig zijn. Dicht = 0 nodig.
     *
     * @return array{open: bool, average: float, bezorger: int, keuken: int}
     */
    public static function calculatedNeed(string $date): array
    {
        $day = CarbonImmutable::parse($date, config('openingstijden.tijdzone'))->startOfDay();

        // Dicht op die dag (openingstijden uit stap 3)? Dan is er niemand nodig.
        if (OpeningHours::day($day)['opens'] === null) {
            return ['open' => false, 'average' => 0.0, 'bezorger' => 0, 'keuken' => 0];
        }

        // Tel de bezorgde bestellingen op dezelfde weekdag in de afgelopen weken
        $weeks = config('rooster.weken_terug');
        $total = 0;
        for ($i = 1; $i <= $weeks; $i++) {
            $start = $day->subWeeks($i);
            // De database bewaart UTC, dus de grenzen van de dag ook in UTC
            $total += Order::where('status', 'bezorgd')
                ->where('created_at', '>=', $start->utc())
                ->where('created_at', '<', $start->addDay()->utc())
                ->count();
        }
        $average = $total / $weeks;

        // Delen, naar boven afronden, en minstens het minimum
        $minimum = config('rooster.minimaal');

        return [
            'open' => true,
            'average' => $average,
            'bezorger' => max($minimum, (int) ceil($average / config('rooster.bestellingen_per_bezorger'))),
            'keuken' => max($minimum, (int) ceil($average / config('rooster.bestellingen_per_kok'))),
        ];
    }

    /**
     * Hoeveel er echt nodig zijn: de berekening, of het getal dat de eigenaar zelf koos.
     *
     * 'manual' zegt per rol of de eigenaar het getal zelf koos.
     *
     * @return array{open: bool, average: float, bezorger: int, keuken: int, manual: array{bezorger: bool, keuken: bool}}
     */
    public static function need(string $date): array
    {
        $need = self::calculatedNeed($date) + ['manual' => ['bezorger' => false, 'keuken' => false]];

        // Dicht blijft altijd 0
        if (! $need['open']) {
            return $need;
        }

        $day = RosterDay::where('date', $date)->first();
        if ($day?->couriers_needed !== null) {
            $need['bezorger'] = $day->couriers_needed;
            $need['manual']['bezorger'] = true;
        }
        if ($day?->cooks_needed !== null) {
            $need['keuken'] = $day->cooks_needed;
            $need['manual']['keuken'] = true;
        }

        return $need;
    }

    /**
     * Hoe snel is iedereen met deze rol? Gemiddeld aantal minuten, de laatste dagen.
     * Bezorgers: van meenemen tot bezorgd. Koks: van beginnen met koken tot klaar.
     * Wie nog niets deed, krijgt het gemiddelde van iedereen en is "nieuw".
     *
     * @return array<int, array{minutes: float, new: bool}> [user_id => ...]
     */
    public static function speeds(string $role): array
    {
        [$userColumn, $from, $to] = $role === 'bezorger'
            ? ['courier_id', 'picked_up_at', 'delivered_at']
            : ['cook_id', 'kitchen_started_at', 'ready_at'];

        $orders = Order::whereNotNull($from)
            ->whereNotNull($to)
            ->whereNotNull($userColumn)
            ->where($to, '>=', now()->subDays(config('rooster.dagen_snelheid')))
            ->get([$userColumn, $from, $to]);

        // Per persoon het gemiddelde in minuten
        $averages = $orders->groupBy($userColumn)
            ->map(fn ($rows) => $rows->avg(fn ($order) => $order->{$from}->diffInSeconds($order->{$to}) / 60))
            ->all();

        // Het gemiddelde van iedereen die al iets deed (niemand: 0)
        $everyone = $averages === [] ? 0.0 : array_sum($averages) / count($averages);

        $speeds = [];
        foreach (self::staff($role) as $user) {
            $speeds[$user->id] = isset($averages[$user->id])
                ? ['minutes' => (float) $averages[$user->id], 'new' => false]
                : ['minutes' => $everyone, 'new' => true];
        }

        return $speeds;
    }

    /**
     * Knop "Maak voorstel": plan voor elke dag van de week de snelste mensen in.
     *
     * - Alleen wie op die dag kan.
     * - Niemand meer dan het maximum per week. Zit iemand op het maximum, dan is de volgende aan de beurt.
     * - Het oude rooster van deze week wordt vervangen.
     */
    public static function propose(CarbonImmutable $monday): void
    {
        $dates = self::weekDates($monday);
        $canWork = self::canWorkMap($dates);
        $needs = array_combine($dates, array_map(fn ($date) => self::need($date), $dates));
        $max = config('rooster.max_diensten_per_week');

        // Begin opnieuw: haal de diensten van deze week weg
        Shift::whereIn('date', $dates)->delete();

        foreach (array_keys(self::ROLES) as $role) {
            // Snelste eerst (minste minuten). Even snel? Dan op naam.
            $staff = self::staff($role);
            $speeds = self::speeds($role);
            $ranked = $staff->sortBy([
                fn ($a, $b) => $speeds[$a->id]['minutes'] <=> $speeds[$b->id]['minutes'],
                fn ($a, $b) => $a->name <=> $b->name,
            ])->values();

            // Hoeveel diensten heeft iedereen al deze week?
            $count = array_fill_keys($staff->pluck('id')->all(), 0);

            foreach ($dates as $date) {
                $planned = 0;
                foreach ($ranked as $user) {
                    if ($planned >= $needs[$date][$role]) {
                        break;
                    }
                    if (($canWork[$user->id][$date] ?? false) && $count[$user->id] < $max) {
                        Shift::create(['user_id' => $user->id, 'date' => $date]);
                        $count[$user->id]++;
                        $planned++;
                    }
                }
            }
        }
    }

    /**
     * De rode melding als er te weinig mensen zijn, bijvoorbeeld "1 bezorger te weinig".
     * Genoeg mensen: null.
     */
    public static function shortage(string $role, int $needed, int $planned): ?string
    {
        $missing = $needed - $planned;
        if ($missing <= 0) {
            return null;
        }

        $word = $missing === 1 ? self::ROLES[$role]['one'] : self::ROLES[$role]['many'];

        return "{$missing} {$word} te weinig";
    }

    /**
     * De oranje melding als er meer mensen staan dan nodig, bijvoorbeeld "1 bezorger meer dan nodig".
     * Niet te veel: null.
     */
    public static function surplus(string $role, int $needed, int $planned): ?string
    {
        $extra = $planned - $needed;
        if ($extra <= 0) {
            return null;
        }

        $word = $extra === 1 ? self::ROLES[$role]['one'] : self::ROLES[$role]['many'];

        return "{$extra} {$word} meer dan nodig";
    }
}
