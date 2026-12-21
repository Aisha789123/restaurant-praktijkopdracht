<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['category_id', 'name', 'price_cents', 'image', 'is_available'])]
class Dish extends Model
{
    /**
     * Zet is_available om naar true of false.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_available' => 'boolean',
        ];
    }

    /**
     * Een gerecht hoort bij één groep.
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Geef de prijs terug als tekst, bijvoorbeeld "€ 12,50".
     */
    public function formattedPrice(): string
    {
        return '€ '.number_format($this->price_cents / 100, 2, ',', '.');
    }
}
