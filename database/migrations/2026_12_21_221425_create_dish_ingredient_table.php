<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Het recept: welke ingrediënten in een gerecht zitten, en hoeveel per portie.
     */
    public function up(): void
    {
        Schema::create('dish_ingredient', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dish_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ingredient_id')->constrained()->cascadeOnDelete();
            // Hoeveel per portie, in de eenheid van het ingrediënt
            $table->unsignedInteger('quantity');
            // Is het op? "gerecht" = hele gerecht uitverkocht, "ingredient" = alleen dit ingrediënt weg
            $table->string('when_out', 10)->default('gerecht');
            $table->timestamps();

            // Een ingrediënt maar één keer per gerecht
            $table->unique(['dish_id', 'ingredient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dish_ingredient');
    }
};
