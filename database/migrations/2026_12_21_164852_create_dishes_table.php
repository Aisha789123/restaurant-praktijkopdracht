<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Maak de tabel voor de gerechten.
     */
    public function up(): void
    {
        Schema::create('dishes', function (Blueprint $table) {
            $table->id();
            // Bij welke groep hoort dit gerecht
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            // Prijs in centen, dus € 12,50 wordt 1250 (geen afrondfouten)
            $table->integer('price_cents');
            // Pad naar het plaatje, mag leeg zijn
            $table->string('image')->nullable();
            // Staat het gerecht aan op het menu?
            $table->boolean('is_available')->default(true);
            $table->timestamps();

            // Binnen één groep mag een naam maar één keer voorkomen
            $table->unique(['category_id', 'name']);
        });
    }

    /**
     * Haal de tabel weer weg.
     */
    public function down(): void
    {
        Schema::dropIfExists('dishes');
    }
};
