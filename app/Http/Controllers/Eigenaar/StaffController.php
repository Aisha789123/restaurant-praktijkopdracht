<?php

namespace App\Http\Controllers\Eigenaar;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StaffController extends Controller
{
    /**
     * De rollen die de eigenaar mag geven. Eigenaar en klant horen hier niet bij.
     */
    private const ROLES = ['keuken', 'bezorger'];

    /**
     * Overzicht van alle medewerkers (keuken en bezorger).
     */
    public function index()
    {
        $staff = User::whereIn('role', self::ROLES)->orderBy('role')->orderBy('name')->get();

        return view('eigenaar.medewerkers.index', ['staff' => $staff]);
    }

    /**
     * Formulier om een medewerker toe te voegen.
     */
    public function create()
    {
        return view('eigenaar.medewerkers.create');
    }

    /**
     * Sla een nieuwe medewerker op.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:users,email'],
            // Alleen keuken of bezorger, ook als iemand het formulier zelf aanpast
            'role' => ['required', Rule::in(self::ROLES)],
            // confirmed: het wachtwoord moet twee keer hetzelfde zijn ingevuld
            'password' => ['required', 'confirmed', Password::defaults()],
        ], [
            'role.in' => 'Kies keuken of bezorger.',
        ]);

        $user = new User;
        // name, email en password staan in fillable, dus die mogen via fill()
        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            // Het model hasht het wachtwoord zelf (cast 'hashed')
            'password' => $data['password'],
        ]);
        // De rol staat bewust niet in fillable, daarom vullen we hem apart in
        $user->role = $data['role'];
        $user->save();

        return redirect()->route('eigenaar.medewerkers.index')
            ->with('status', $user->name.' is toegevoegd als '.$user->role.'.');
    }
}
