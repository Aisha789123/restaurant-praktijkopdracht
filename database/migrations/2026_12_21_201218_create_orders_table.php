<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Maak de tabel voor bestellingen.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            // De klant. Wordt het account verwijderd, dan blijft de bestelling bestaan zonder klant.
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            // Kopie van de naam, zodat keuken en bezorger hem altijd zien
            $table->string('customer_name');

            // ontvangen, in_de_keuken, klaar, onderweg of bezorgd
            $table->string('status')->default('ontvangen');

            // Het adres zoals de server het heeft gecontroleerd
            $table->string('postcode', 6);
            $table->unsignedInteger('huisnummer');
            $table->string('toevoeging')->nullable();
            $table->string('address');
            $table->unsignedInteger('distance_meters');

            // Bedragen in centen
            $table->unsignedInteger('subtotal_cents');
            $table->unsignedInteger('delivery_fee_cents');
            $table->unsignedInteger('total_cents');

            // Wie deed wat (nodig voor het rooster in stap 5)
            $table->foreignId('cook_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ready_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('courier_id')->nullable()->constrained('users')->nullOnDelete();

            // Uniek per afrekenpagina: twee keer klikken geeft geen twee bestellingen
            $table->string('checkout_token')->unique();

            // Wanneer elke stap gebeurde. created_at is de besteltijd.
            $table->timestamp('kitchen_started_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('picked_up_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            // Keuken en bezorger zoeken steeds op status
            $table->index('status');
        });
    }

    /**
     * Haal de tabel weer weg.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
