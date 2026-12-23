<?php

namespace App\Http\Controllers;

use App\Models\RosterWeek;
use App\Services\OpeningHours;
use App\Services\Roster;
use Illuminate\Http\Request;

class MyRosterController extends Controller
{
    /**
     * Pagina "Mijn rooster": mijn diensten vanaf vandaag.
     * Alleen uit weken die de eigenaar heeft vastgesteld.
     */
    public function index(Request $request)
    {
        $published = RosterWeek::whereNotNull('published_at')->pluck('week_start')->all();

        $shifts = $request->user()->shifts()
            ->where('date', '>=', OpeningHours::now()->format('Y-m-d'))
            ->orderBy('date')
            ->get()
            // Een concept-rooster blijft geheim
            ->filter(fn ($shift) => in_array(Roster::weekStart($shift->date)->format('Y-m-d'), $published, true));

        return view('rooster.mijn-rooster', ['shifts' => $shifts]);
    }
}
