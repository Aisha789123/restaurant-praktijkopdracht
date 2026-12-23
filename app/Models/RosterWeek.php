<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

// Een week in het rooster. Is published_at ingevuld, dan is het rooster vastgesteld.
#[Fillable(['week_start', 'published_at'])]
class RosterWeek extends Model
{
    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    /**
     * Is het rooster van deze week vastgesteld?
     */
    public function isPublished(): bool
    {
        return $this->published_at !== null;
    }
}
