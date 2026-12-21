<?php

namespace App\Http\Controllers\Eigenaar;

use App\Http\Controllers\Controller;
use App\Models\Holiday;
use App\Models\OpeningHour;
use App\Models\SpecialDay;
use App\Services\HolidayFetcher;
use App\Services\OpeningHours;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OpeningHoursController extends Controller
{
    /**
     * Het scherm met de weektijden, "Eén dag anders" en de feestdagen.
     */
    public function index(HolidayFetcher $fetcher)
    {
        // Ontbreken de feestdagen van dit of volgend jaar? Dan nu ophalen (alleen hier, nooit bij een klant).
        $fetchFailed = ! $fetcher->fetchMissing();

        $today = OpeningHours::now()->format('Y-m-d');

        return view('eigenaar.openingstijden.index', [
            'week' => OpeningHour::all()->keyBy('weekday'),
            'specialDays' => SpecialDay::where('date', '>=', $today)->orderBy('date')->get(),
            'holidays' => Holiday::where('date', '>=', $today)->orderBy('date')->get(),
            'fetchFailed' => $fetchFailed,
        ]);
    }

    /**
     * De gewone tijden per weekdag opslaan.
     */
    public function updateWeek(Request $request)
    {
        $rules = [];
        $messages = [];

        foreach (OpeningHours::WEEKDAYS as $day => $name) {
            // Is "dicht" aangevinkt, dan slaan we de tijden over
            $rules["days.{$day}.closed"] = ['nullable', 'boolean'];
            $rules["days.{$day}.opens"] = ["exclude_if:days.{$day}.closed,1", 'required', 'date_format:H:i'];
            $rules["days.{$day}.closes"] = ["exclude_if:days.{$day}.closed,1", 'required', 'date_format:H:i', "different:days.{$day}.opens"];

            $messages["days.{$day}.opens.required"] = "{$name}: vul een opentijd in, of kies dicht.";
            $messages["days.{$day}.closes.required"] = "{$name}: vul een sluittijd in, of kies dicht.";
            $messages["days.{$day}.opens.date_format"] = "{$name}: vul een tijd in zoals 16:00.";
            $messages["days.{$day}.closes.date_format"] = "{$name}: vul een tijd in zoals 22:00.";
            $messages["days.{$day}.closes.different"] = "{$name}: de sluittijd mag niet gelijk zijn aan de opentijd.";
        }

        $data = $request->validate($rules, $messages);

        foreach (OpeningHours::WEEKDAYS as $day => $name) {
            $closed = (bool) ($data['days'][$day]['closed'] ?? false);

            OpeningHour::updateOrCreate(['weekday' => $day], [
                // Dicht = geen tijden
                'opens_at' => $closed ? null : $data['days'][$day]['opens'],
                'closes_at' => $closed ? null : $data['days'][$day]['closes'],
            ]);
        }

        return redirect()->route('eigenaar.openingstijden.index')->with('status', 'De openingstijden zijn opgeslagen.');
    }

    /**
     * Eén dag anders toevoegen.
     */
    public function storeDay(Request $request)
    {
        SpecialDay::create($this->validateDay($request));

        return redirect()->route('eigenaar.openingstijden.index')->with('status', 'De dag is toegevoegd.');
    }

    /**
     * Formulier om één dag anders aan te passen.
     */
    public function editDay(SpecialDay $specialDay)
    {
        return view('eigenaar.openingstijden.dag', ['specialDay' => $specialDay]);
    }

    /**
     * Eén dag anders aanpassen.
     */
    public function updateDay(Request $request, SpecialDay $specialDay)
    {
        $specialDay->update($this->validateDay($request, $specialDay));

        return redirect()->route('eigenaar.openingstijden.index')->with('status', 'De dag is aangepast.');
    }

    /**
     * Eén dag anders weghalen: dan gelden weer de gewone regels.
     */
    public function destroyDay(SpecialDay $specialDay)
    {
        $specialDay->delete();

        return redirect()->route('eigenaar.openingstijden.index')->with('status', 'De dag is weggehaald. Nu gelden weer de gewone tijden.');
    }

    /**
     * Bij een feestdag kiezen: open (gewone tijden) of dicht.
     */
    public function setHoliday(Request $request, Holiday $holiday)
    {
        $data = $request->validate(['is_open' => ['required', 'boolean']]);

        $holiday->is_open = (bool) $data['is_open'];
        $holiday->save();

        $keuze = $holiday->is_open ? 'open met de gewone tijden' : 'dicht';

        return redirect()->route('eigenaar.openingstijden.index')->with('status', "{$holiday->name}: {$keuze}.");
    }

    /**
     * Knop "Feestdagen opnieuw ophalen". De keuzes van de eigenaar blijven staan.
     */
    public function refreshHolidays(HolidayFetcher $fetcher)
    {
        if (! $fetcher->fetchAll()) {
            return redirect()->route('eigenaar.openingstijden.index')
                ->with('error', 'De feestdagen ophalen lukte nu niet. Probeer het later opnieuw. De feestdagen die er al staan, blijven gewoon werken.');
        }

        return redirect()->route('eigenaar.openingstijden.index')->with('status', 'De feestdagen zijn opnieuw opgehaald. Je keuzes zijn blijven staan.');
    }

    /**
     * Controleer een "Eén dag anders", met Nederlandse foutmeldingen.
     */
    private function validateDay(Request $request, ?SpecialDay $specialDay = null): array
    {
        $data = $request->validate([
            'date' => [
                'required', 'date_format:Y-m-d',
                'after_or_equal:'.OpeningHours::now()->format('Y-m-d'),
                Rule::unique('special_days', 'date')->ignore($specialDay),
            ],
            'closed' => ['nullable', 'boolean'],
            'opens_at' => ['exclude_if:closed,1', 'required', 'date_format:H:i'],
            'closes_at' => ['exclude_if:closed,1', 'required', 'date_format:H:i', 'different:opens_at'],
            'reason' => ['required', 'string', 'max:255'],
        ], [
            'date.required' => 'Kies een datum.',
            'date.date_format' => 'Kies een geldige datum.',
            'date.after_or_equal' => 'Kies vandaag of een datum in de toekomst.',
            'date.unique' => 'Voor deze datum is er al een andere dag. Pas die aan.',
            'opens_at.required' => 'Vul een opentijd in, of kies dicht.',
            'closes_at.required' => 'Vul een sluittijd in, of kies dicht.',
            'opens_at.date_format' => 'Vul een tijd in zoals 16:00.',
            'closes_at.date_format' => 'Vul een tijd in zoals 22:00.',
            'closes_at.different' => 'De sluittijd mag niet gelijk zijn aan de opentijd.',
            'reason.required' => 'Vul een reden in, bijvoorbeeld "Kerstavond".',
            'reason.max' => 'De reden mag maximaal 255 tekens lang zijn.',
        ]);

        $closed = (bool) ($data['closed'] ?? false);

        return [
            'date' => $data['date'],
            // Dicht = geen tijden
            'opens_at' => $closed ? null : $data['opens_at'],
            'closes_at' => $closed ? null : $data['closes_at'],
            'reason' => $data['reason'],
        ];
    }
}
