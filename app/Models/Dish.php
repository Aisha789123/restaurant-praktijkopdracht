<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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
     * Het recept: de ingrediënten met hoeveel per portie (quantity) en wat er gebeurt als het op is (when_out).
     */
    public function ingredients(): BelongsToMany
    {
        return $this->belongsToMany(Ingredient::class)->withPivot('quantity', 'when_out')->withTimestamps();
    }

    /**
     * Geef de prijs terug als tekst, bijvoorbeeld "€ 12,50".
     */
    public function formattedPrice(): string
    {
        return self::formatCents($this->price_cents);
    }

    /**
     * Maak van een aantal centen een prijs als tekst: 2500 wordt "€ 25,00".
     * Handig voor een regelprijs of het totaal in de winkelmand.
     */
    public static function formatCents(int $cents): string
    {
        return '€ '.number_format($cents / 100, 2, ',', '.');
    }

    /**
     * Is de foto een vaste foto uit public/images/gerechten?
     */
    public function hasFixedImage(): bool
    {
        return str_starts_with((string) $this->image, 'images/');
    }

    /**
     * Geef de link naar de foto, of null als er geen foto is.
     */
    public function imageUrl(): ?string
    {
        if (! $this->image) {
            return null;
        }

        // Vaste foto, bijvoorbeeld "images/gerechten/carbonara.jpg" in de map public
        if ($this->hasFixedImage()) {
            return asset($this->image);
        }

        // Geüploade foto op de public disk, bereikbaar via de link public/storage
        return asset('storage/'.$this->image);
    }
}
