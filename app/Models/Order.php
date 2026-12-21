<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class Order extends Model
{
    /**
     * Alle statussen, in de vaste volgorde, met de tekst voor op het scherm.
     */
    public const STATUSES = [
        'ontvangen' => 'Ontvangen',
        'in_de_keuken' => 'In de keuken',
        'klaar' => 'Klaar',
        'onderweg' => 'Onderweg',
        'bezorgd' => 'Bezorgd',
    ];

    /**
     * Zet de tijden om naar datums.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kitchen_started_at' => 'datetime',
            'ready_at' => 'datetime',
            'picked_up_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    /**
     * De gerechten in deze bestelling.
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * De klant die bestelde.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * De medewerker die begon met koken.
     */
    public function cook(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cook_id');
    }

    /**
     * De bezorger die de bestelling meenam.
     */
    public function courier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'courier_id');
    }

    /**
     * De status als tekst, bijvoorbeeld "In de keuken".
     */
    public function statusLabel(): string
    {
        return self::STATUSES[$this->status];
    }

    /**
     * Op welke plek in de volgorde staat de status? Ontvangen is 0, bezorgd is 4.
     */
    public function statusIndex(): int
    {
        return array_search($this->status, array_keys(self::STATUSES));
    }

    /**
     * Een tijd in Nederlandse tijd, bijvoorbeeld "18:05". De database bewaart UTC.
     */
    public function localTime(string $column): string
    {
        return $this->{$column}?->timezone(config('bezorging.tijdzone'))->format('H:i') ?? '';
    }

    /**
     * Zet de status één stap verder, van $from naar $to.
     *
     * Dit gebeurt in één update met "WHERE status = $from". Klikken twee medewerkers
     * tegelijk, dan past de database maar één keer iets aan; de ander krijgt false terug.
     */
    public function moveStatus(string $from, string $to, array $changes, array $extraConditions = []): bool
    {
        // Alleen naar de volgende status: overslaan of terugzetten kan nooit
        $order = array_keys(self::STATUSES);
        if (array_search($to, $order) !== array_search($from, $order) + 1) {
            throw new LogicException("Van {$from} naar {$to} mag niet.");
        }

        $updated = static::whereKey($this->id)
            ->where('status', $from)
            ->where($extraConditions)
            ->update(['status' => $to, 'updated_at' => now()] + $changes);

        // Altijd de nieuwste gegevens laden, ook als het niet lukte
        $this->refresh();

        return $updated === 1;
    }
}
