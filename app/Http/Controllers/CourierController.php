<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;

class CourierController extends Controller
{
    /**
     * Het bezorgerscherm: bestellingen die klaar zijn, en mijn eigen bestellingen onderweg.
     */
    public function index(Request $request)
    {
        $orders = Order::with('items')
            ->where(function ($query) use ($request) {
                $query->where('status', 'klaar')
                    ->orWhere(fn ($query) => $query->where('status', 'onderweg')->where('courier_id', $request->user()->id));
            })
            ->oldest()
            ->oldest('id')
            ->get();

        return view('bezorger.dashboard', ['orders' => $orders]);
    }

    /**
     * Knop "Neem mee": van klaar naar onderweg. Deze bezorger is nu verantwoordelijk.
     */
    public function pickUp(Request $request, Order $order)
    {
        $done = $order->moveStatus('klaar', 'onderweg', [
            'courier_id' => $request->user()->id,
            'picked_up_at' => now(),
        ]);

        if (! $done) {
            return $this->error("Dat lukte niet: bestelling #{$order->id} heeft nu de status \"{$order->statusLabel()}\". Misschien was een collega net eerder.");
        }

        return redirect()->route('bezorger.dashboard')->with('status', "Je hebt bestelling #{$order->id} meegenomen.");
    }

    /**
     * Knop "Bezorgd": van onderweg naar bezorgd. Alleen door de bezorger die hem meenam.
     */
    public function deliver(Request $request, Order $order)
    {
        if ($order->courier_id !== $request->user()->id) {
            return $this->error('Alleen de bezorger die deze bestelling meenam, kan hem op bezorgd zetten.');
        }

        // De extra voorwaarde courier_id zit ook in de update zelf, voor de zekerheid
        $done = $order->moveStatus('onderweg', 'bezorgd', [
            'delivered_at' => now(),
        ], ['courier_id' => $request->user()->id]);

        if (! $done) {
            return $this->error("Dat lukte niet: bestelling #{$order->id} heeft nu de status \"{$order->statusLabel()}\".");
        }

        return redirect()->route('bezorger.dashboard')->with('status', "Bestelling #{$order->id} is bezorgd. Goed gedaan!");
    }

    /**
     * Terug naar het bezorgerscherm met een nette rode melding.
     */
    private function error(string $message)
    {
        return redirect()->route('bezorger.dashboard')->with('error', $message);
    }
}
