<?php

namespace App\Http\Controllers;

use App\Models\Availability;
use App\Models\FixedDayOff;
use App\Services\OpeningHours;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AvailabilityController extends Controller
{
    /**
     * Pagina "Mijn beschikbaarheid": per dag kan of kan niet, en de vaste nooit-dagen.
     */
    public function index(Request $request)
    {
        $user = $request->user();

        return view('rooster.beschikbaarheid', [
            'dates' => $this->dates(),
            'chosen' => $user->availabilities()->pluck('available', 'date'),
            'daysOff' => $user->fixedDaysOff()->orderBy('weekday')->get()->keyBy('weekday'),
        ]);
    }

    /**
     * Kan of kan niet opslaan voor de komende dagen.
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'days' => ['required', 'array'],
            'days.*' => ['in:kan,kan_niet'],
        ], [
            'days.required' => 'Kies per dag kan of kan niet.',
            'days.*.in' => 'Kies kan of kan niet.',
        ]);

        $user = $request->user();
        $daysOff = $user->fixedDaysOff()->pluck('reason', 'weekday');

        // Op een vaste nooit-dag mag "kan" niet
        $errors = [];
        foreach ($this->dates() as $date) {
            if (($data['days'][$date->format('Y-m-d')] ?? null) === 'kan' && $daysOff->has($date->isoWeekday())) {
                $errors['days.'.$date->format('Y-m-d')] = $this->label($date).' is een vaste nooit-dag. Dan kun je niet op "kan" zetten.';
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        // Alleen de komende dagen opslaan; andere datums uit het formulier negeren we
        foreach ($this->dates() as $date) {
            $key = $date->format('Y-m-d');
            if (isset($data['days'][$key])) {
                Availability::updateOrCreate(
                    ['user_id' => $user->id, 'date' => $key],
                    ['available' => $data['days'][$key] === 'kan'],
                );
            }
        }

        return redirect()->route('rooster.beschikbaarheid')->with('status', 'Je beschikbaarheid is opgeslagen.');
    }

    /**
     * Een vaste nooit-dag toevoegen, met een verplichte reden.
     */
    public function storeDayOff(Request $request)
    {
        $user = $request->user();

        $data = $request->validate([
            'weekday' => ['required', 'integer', 'between:1,7',
                Rule::unique('fixed_days_off')->where('user_id', $user->id)],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ], [
            'weekday.required' => 'Kies een dag.',
            'weekday.between' => 'Kies een dag.',
            'weekday.unique' => 'Deze dag staat al bij je nooit-dagen.',
            'reason.required' => 'Vul een reden in.',
            'reason.min' => 'De reden moet minstens 5 tekens zijn.',
            'reason.max' => 'De reden mag maximaal 255 tekens zijn.',
        ]);

        $user->fixedDaysOff()->create($data);

        // Stond je op die weekdag al op "kan"? Dat wordt nu "kan niet".
        foreach ($this->dates() as $date) {
            if ($date->isoWeekday() === (int) $data['weekday']) {
                Availability::updateOrCreate(
                    ['user_id' => $user->id, 'date' => $date->format('Y-m-d')],
                    ['available' => false],
                );
            }
        }

        return redirect()->route('rooster.beschikbaarheid')
            ->with('status', 'Elke '.strtolower(OpeningHours::WEEKDAYS[$data['weekday']]).' staat nu op "nooit".');
    }

    /**
     * Een vaste nooit-dag weghalen. Alleen je eigen.
     */
    public function destroyDayOff(Request $request, FixedDayOff $fixedDayOff)
    {
        abort_unless($fixedDayOff->user_id === $request->user()->id, 403, 'Hier mag je niet komen.');

        $fixedDayOff->delete();

        return redirect()->route('rooster.beschikbaarheid')->with('status', 'De nooit-dag is weggehaald.');
    }

    /**
     * De komende dagen, vanaf vandaag.
     *
     * @return array<int, CarbonImmutable>
     */
    private function dates(): array
    {
        $today = OpeningHours::now()->startOfDay();

        return array_map(fn ($i) => $today->addDays($i), range(0, config('rooster.dagen_beschikbaarheid') - 1));
    }

    /**
     * Een datum als tekst, bijvoorbeeld "Zondag 27 december".
     */
    private function label(CarbonImmutable $date): string
    {
        return ucfirst($date->locale('nl')->translatedFormat('l j F'));
    }
}
