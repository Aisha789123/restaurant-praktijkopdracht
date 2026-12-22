<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Extra kolommen voor voorraad en annuleren.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Wanneer de voorraad eraf ging. Staat hier een tijd, dan gaat het nooit nog een keer.
            $table->timestamp('stock_deducted_at')->nullable();
            // Annuleren door de eigenaar
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by_id')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('order_items', function (Blueprint $table) {
            // Kopie van het recept op het moment van bestellen, met welke ingrediënten ontbreken.
            // Bijvoorbeeld: [{"ingredient_id":3,"name":"room","quantity":50,"missing":true}]
            $table->json('ingredients')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('ingredients');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cancelled_by_id');
            $table->dropColumn(['stock_deducted_at', 'cancelled_at']);
        });
    }
};
