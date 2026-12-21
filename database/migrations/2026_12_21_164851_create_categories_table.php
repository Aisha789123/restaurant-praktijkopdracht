<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Maak de tabel voor de groepen op het menu (zoals Pasta of Drinken).
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            // Elke groepsnaam mag maar één keer voorkomen
            $table->string('name')->unique();
            $table->timestamps();
        });
    }

    /**
     * Haal de tabel weer weg.
     */
    public function down(): void
    {
        Schema::dropIfExists('categories');
    }
};
