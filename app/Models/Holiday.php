<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Een feestdag. is_open is de keuze van de eigenaar; leeg = nog niet gekozen.
// Er is bewust geen Fillable: alleen de code die feestdagen ophaalt of de keuze opslaat, vult velden.
class Holiday extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_open' => 'boolean',
        ];
    }
}
