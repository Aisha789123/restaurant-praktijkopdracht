<?php

namespace App\Http\Controllers\Eigenaar;

use App\Http\Controllers\Controller;
use App\Models\FixedDayOff;
use App\Models\RosterDay;
use App\Models\RosterWeek;
use App\Models\Shift;
use App\Models\User;
use App\Services\Roster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class RosterController extends Controller
{
    /**
     * Het rooster van één week: per dag wie er nodig is en wie er staat,
     * en per persoon wanneer hij kan.
     */
    public function index(Request $request)
    {
        $monday = Roster::weekStart($this->validWeek($request->query('week')));
        $dates = Roster::weekDates($monday);

        $shifts = Shift::with('user')->whereIn('date', $dates)->get();

        // Per rol: de mensen, hun snelheid en hoeveel diensten ze deze week hebben
        $roles = [];
        foreach (Roster::ROLES as $role => $words) {
            $roles[$role] = [
                'staff' => Roster::staff($role),
                'speeds' => Roster::speeds($role),
            ];
        }

        return view('eigenaar.rooster.index', [
            'monday' => $monday,
            'dates' => $dates,
            'week' => RosterWeek::where('week_start', $monday->format('Y-m-d'))->first(),
            'needs' => array_combine($dates, array_map(fn ($date) => Roster::need($date), $dates)),
            'calculated' => array_combine($dates, array_map(fn ($date) => Roster::calculatedNeed($date), $dates)),
            'canWork' => Roster::canWorkMap($dates),
            'shiftsByDate' => $shifts->groupBy('date'),
            'shiftCount' => $shifts->countBy('user_id'),
            'daysOff' => FixedDayOff::orderBy('weekday')->get()->groupBy('user_id'),
            'roles' => $roles,
        ]);
    }

    /**
     * Knop "Maak voorstel". Het rooster wordt weer een concept, tot de eigenaar het vaststelt.
     */
    public function propose(Request $request)
    {
        $monday = Roster::weekStart($this->validWeek($request->input('week')));

        DB::transaction(function () use ($monday) {
            Roster::propose($monday);
            RosterWeek::updateOrCreate(['week_start' => $monday->format('Y-m-d')], ['published_at' => null]);
        });

        return $this->back($monday->format('Y-m-d'), 'Het voorstel is klaar. Pas het aan als je wilt, en klik dan op "Rooster vaststellen".');
    }

    /**
     * Knop "Rooster vaststellen": nu zien de medewerkers hun diensten.
     */
    public function publish(Request $request)
    {
        $monday = Roster::weekStart($this->validWeek($request->input('week')));

        RosterWeek::updateOrCreate(['week_start' => $monday->format('Y-m-d')], ['published_at' => now()]);

        return $this->back($monday->format('Y-m-d'), 'Het rooster is vastgesteld. De medewerkers zien nu hun diensten.');
    }

    /**
     * Het aantal nodig voor één dag met de hand aanpassen. Leeg = terug naar de berekening.
     */
    public function updateNeed(Request $request, string $date)
    {
        $data = $request->validate([
            'couriers_needed' => ['nullable', 'integer', 'between:0,50'],
            'cooks_needed' => ['nullable', 'integer', 'between:0,50'],
        ], [
            'integer' => 'Vul een heel getal in.',
            'between' => 'Vul een getal van 0 tot 50 in.',
        ]);

        RosterDay::updateOrCreate(['date' => $date], $data);

        return $this->back($date, 'Het aantal is aangepast.');
    }

    /**
     * Een medewerker op een dag inplannen. Alleen als hij die dag kan.
     */
    public function addShift(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', Rule::exists('users', 'id')->whereIn('role', array_keys(Roster::ROLES))],
            'date' => ['required', 'date_format:Y-m-d'],
        ], [
            'user_id.required' => 'Kies een medewerker.',
            'user_id.exists' => 'Kies een medewerker.',
        ]);

        $user = User::find($data['user_id']);

        if (! Roster::canWork($user, $data['date'])) {
            return $this->back($data['date'], "{$user->name} kan op die dag niet.", 'error');
        }

        Shift::firstOrCreate(['user_id' => $user->id, 'date' => $data['date']]);

        // Boven het maximum mag (de eigenaar beslist), maar dan met een waarschuwing
        $max = config('rooster.max_diensten_per_week');
        $count = Shift::where('user_id', $user->id)->whereIn('date', Roster::weekDates(Roster::weekStart($data['date'])))->count();
        if ($count > $max) {
            return $this->back($data['date'], "{$user->name} is ingepland. Let op: {$user->name} heeft nu {$count} van max {$max} diensten deze week.");
        }

        return $this->back($data['date'], "{$user->name} is ingepland.");
    }

    /**
     * Een medewerker van een dag weghalen.
     */
    public function removeShift(Shift $shift)
    {
        $shift->delete();

        return $this->back($shift->date, "{$shift->user->name} is weggehaald.");
    }

    /**
     * Een week uit de url of het formulier. Is het geen geldige datum, dan deze week.
     */
    private function validWeek(?string $week): ?string
    {
        return $week && preg_match('/^\d{4}-\d{2}-\d{2}$/', $week) && strtotime($week) ? $week : null;
    }

    /**
     * Terug naar de week van deze datum, met een melding.
     */
    private function back(string $date, string $message, string $type = 'status')
    {
        return redirect()
            ->route('eigenaar.rooster.index', ['week' => Roster::weekStart($date)->format('Y-m-d')])
            ->with($type, $message);
    }
}
