<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

// Een vaste nooit-dag, bijvoorbeeld elke zondag, met een reden
#[Fillable(['user_id', 'weekday', 'reason'])]
class FixedDayOff extends Model
{
    protected $table = 'fixed_days_off';

    protected function casts(): array
    {
        return ['weekday' => 'integer'];
    }
}
