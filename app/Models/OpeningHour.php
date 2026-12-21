<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

// De gewone tijden van één weekdag
#[Fillable(['weekday', 'opens_at', 'closes_at'])]
class OpeningHour extends Model
{
}
