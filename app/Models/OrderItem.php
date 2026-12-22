<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Deze velden mogen in één keer worden ingevuld bij het bestellen
#[Fillable(['dish_id', 'dish_name', 'price_cents', 'quantity', 'ingredients'])]
class OrderItem extends Model
{
    /**
     * ingredients is een lijst (JSON in de database).
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ingredients' => 'array',
        ];
    }

    /**
     * De namen van de ingrediënten die er niet bij zitten, bijvoorbeeld ['room'].
     *
     * @return array<int, string>
     */
    public function missingIngredients(): array
    {
        return collect($this->ingredients ?? [])->where('missing', true)->pluck('name')->all();
    }

    /**
     * Bij welke bestelling deze regel hoort.
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Prijs van deze regel in centen: prijs keer aantal.
     */
    public function subtotalCents(): int
    {
        return $this->price_cents * $this->quantity;
    }
}
