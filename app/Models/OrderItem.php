<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// Deze velden mogen in één keer worden ingevuld bij het bestellen
#[Fillable(['dish_id', 'dish_name', 'price_cents', 'quantity'])]
class OrderItem extends Model
{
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
