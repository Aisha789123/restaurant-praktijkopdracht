<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

// "Eén dag anders": andere tijden of dicht op één datum, met een reden
#[Fillable(['date', 'opens_at', 'closes_at', 'reason'])]
class SpecialDay extends Model
{
    /**
     * Dicht als er geen tijden zijn.
     */
    public function isClosed(): bool
    {
        return $this->opens_at === null;
    }
}
