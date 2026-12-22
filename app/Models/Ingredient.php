<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

// Een ingrediënt met voorraad, bijvoorbeeld "room" in ml
#[Fillable(['name', 'barcode', 'unit', 'stock', 'low_stock_threshold'])]
class Ingredient extends Model
{
    // De eenheden die mogen
    public const UNITS = ['stuks', 'gram', 'ml'];

    /**
     * De gerechten waar dit ingrediënt in zit.
     */
    public function dishes(): BelongsToMany
    {
        return $this->belongsToMany(Dish::class)->withPivot('quantity', 'when_out')->withTimestamps();
    }

    /**
     * Helemaal op?
     */
    public function isOut(): bool
    {
        return $this->stock <= 0;
    }

    /**
     * Bijna op (maar nog niet helemaal)?
     */
    public function isLow(): bool
    {
        return ! $this->isOut() && $this->stock <= $this->low_stock_threshold;
    }
}
