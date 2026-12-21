<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Feestdagen, opgehaald bij Nager.Date, met de keuze van de eigenaar.
     */
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->string('date', 10)->unique();
            // De Nederlandse naam, bijvoorbeeld "Eerste Kerstdag"
            $table->string('name');
            // true = open (gewone tijden), false = dicht, leeg = nog niet gekozen (dan dicht)
            $table->boolean('is_open')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
