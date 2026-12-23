<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Wanneer kan een medewerker werken?
     */
    public function up(): void
    {
        // Per dag "kan" of "kan niet". Geen regel = kan niet.
        Schema::create('availabilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Datum als "2026-12-24"
            $table->string('date', 10);
            $table->boolean('available')->default(false);
            $table->timestamps();

            // Per medewerker per dag maar één regel
            $table->unique(['user_id', 'date']);
        });

        // Vaste nooit-dagen, bijvoorbeeld elke zondag, met een reden
        Schema::create('fixed_days_off', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // 1 = maandag ... 7 = zondag
            $table->unsignedTinyInteger('weekday');
            $table->string('reason');
            $table->timestamps();

            // Elke weekdag maar één keer per medewerker
            $table->unique(['user_id', 'weekday']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixed_days_off');
        Schema::dropIfExists('availabilities');
    }
};
