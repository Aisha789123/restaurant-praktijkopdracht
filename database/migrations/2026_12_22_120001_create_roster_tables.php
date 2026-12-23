<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Het rooster van de eigenaar.
     */
    public function up(): void
    {
        // Een week in het rooster. Pas met published_at zien de medewerkers hun diensten.
        Schema::create('roster_weeks', function (Blueprint $table) {
            $table->id();
            // De maandag van de week, bijvoorbeeld "2026-12-21"
            $table->string('week_start', 10)->unique();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        // Aantal nodig per dag, met de hand aangepast door de eigenaar. Leeg = de berekening.
        Schema::create('roster_days', function (Blueprint $table) {
            $table->id();
            $table->string('date', 10)->unique();
            $table->unsignedInteger('couriers_needed')->nullable();
            $table->unsignedInteger('cooks_needed')->nullable();
            $table->timestamps();
        });

        // Een dienst: deze medewerker werkt op deze dag. Keuken of bezorger volgt uit zijn rol.
        Schema::create('shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('date', 10);
            $table->timestamps();

            // Iemand staat maar één keer per dag op het rooster
            $table->unique(['user_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shifts');
        Schema::dropIfExists('roster_days');
        Schema::dropIfExists('roster_weeks');
    }
};
