<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Ingrediënten met hun voorraad.
     */
    public function up(): void
    {
        Schema::create('ingredients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Streepjescode (EAN): mag leeg, maar elke code maar één keer
            $table->string('barcode', 13)->nullable()->unique();
            // stuks, gram of ml
            $table->string('unit', 5);
            // Hele getallen, nooit onder 0 (unsigned)
            $table->unsignedInteger('stock')->default(0);
            // Bij deze voorraad of minder is het "bijna op"
            $table->unsignedInteger('low_stock_threshold')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingredients');
    }
};
