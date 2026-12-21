<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Zet de startgegevens in de database.
     */
    public function run(): void
    {
        // Zoek de eigenaar op e-mail, of maak een nieuwe als hij nog niet bestaat
        $eigenaar = User::firstOrNew(['email' => 'eigenaar@restaurant.test']);

        $eigenaar->name = 'Eigenaar';
        $eigenaar->password = 'demo-eigenaar';
        $eigenaar->role = 'eigenaar';
        $eigenaar->save();
    }
}