<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Maak de tabel voor de gerechten in een bestelling.
     */
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // Het gerecht mag later verdwijnen; de bestelling blijft dan kloppen
            $table->foreignId('dish_id')->nullable()->constrained()->nullOnDelete();
            // Kopie van naam en prijs op het moment van bestellen
            $table->string('dish_name');
            $table->unsignedInteger('price_cents');
            $table->unsignedInteger('quantity');
            $table->timestamps();
        });
    }

    /**
     * Haal de tabel weer weg.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
