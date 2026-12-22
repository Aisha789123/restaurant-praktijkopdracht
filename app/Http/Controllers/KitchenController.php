<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class KitchenController extends Controller
{
    /**
     * Het keukenscherm: nieuwe bestellingen en bestellingen in de keuken, oudste eerst.
     * Zonder adres: dat heeft de keuken niet nodig.
     */
    public function index()
    {
        $orders = Order::with(['items', 'cook'])
            ->whereIn('status', ['ontvangen', 'in_de_keuken'])
            ->oldest()
            ->oldest('id')
            ->get();

        // Net geannuleerd (laatste uur) en nog niet klaar: zodat de keuken stopt met koken
        $cancelled = Order::with('items')
            ->where('status', Order::CANCELLED)
            ->whereNull('ready_at')
            ->where('cancelled_at', '>=', now()->subHour())
            ->latest('cancelled_at')
            ->get();

        return view('keuken.dashboard', ['orders' => $orders, 'cancelled' => $cancelled]);
    }

    /**
     * Knop "Begin met koken": van ontvangen naar in de keuken.
     */
    public function start(Request $request, Order $order)
    {
        $done = $order->moveStatus('ontvangen', 'in_de_keuken', [
            'cook_id' => $request->user()->id,
            'kitchen_started_at' => now(),
        ]);

        return $this->result($done, $order, "Bestelling #{$order->id} staat in de keuken.");
    }

    /**
     * Knop "Klaar": van in de keuken naar klaar.
     */
    public function ready(Request $request, Order $order)
    {
        $done = $order->moveStatus('in_de_keuken', 'klaar', [
            'ready_by_id' => $request->user()->id,
            'ready_at' => now(),
        ]);

        return $this->result($done, $order, "Bestelling #{$order->id} is klaar voor de bezorger.");
    }

    /**
     * Terug naar het keukenscherm met een groene of een nette rode melding.
     */
    private function result(bool $done, Order $order, string $message)
    {
        if (! $done) {
            // Iemand anders was net eerder, of de status klopt niet meer
            return redirect()->route('keuken.dashboard')
                ->with('error', "Dat lukte niet: bestelling #{$order->id} heeft nu de status \"{$order->statusLabel()}\". Misschien was een collega net eerder.");
        }

        return redirect()->route('keuken.dashboard')->with('status', $message);
    }
}
