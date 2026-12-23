<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

// Het aantal nodig op een dag, met de hand aangepast door de eigenaar. Leeg = de berekening.
#[Fillable(['date', 'couriers_needed', 'cooks_needed'])]
class RosterDay extends Model
{
    protected function casts(): array
    {
        return ['couriers_needed' => 'integer', 'cooks_needed' => 'integer'];
    }
}
