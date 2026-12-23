<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

// Per dag: kan deze medewerker werken? Geen regel = kan niet.
#[Fillable(['user_id', 'date', 'available'])]
class Availability extends Model
{
    protected function casts(): array
    {
        return ['available' => 'boolean'];
    }
}
