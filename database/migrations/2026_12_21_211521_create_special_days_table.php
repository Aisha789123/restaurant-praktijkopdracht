<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * "Eén dag anders": andere tijden of dicht op één datum.
     */
    public function up(): void
    {
        Schema::create('special_days', function (Blueprint $table) {
            $table->id();
            // Datum als "2026-12-24". Per datum maar één regel.
            $table->string('date', 10)->unique();
            // Allebei leeg betekent: die dag dicht
            $table->string('opens_at', 5)->nullable();
            $table->string('closes_at', 5)->nullable();
            // Verplicht: waarom is het anders?
            $table->string('reason');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('special_days');
    }
};
