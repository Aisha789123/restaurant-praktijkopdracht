<?php

namespace App\Http\Controllers\Eigenaar;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

/**
 * Bestellingen voor de eigenaar: overzicht en annuleren.
 */
class OrderManagementController extends Controller
{
    /**
     * Alle bestellingen die nog bezig zijn, oudste eerst.
     */
    public function index()
    {
        $orders = Order::with('items')
            ->whereIn('status', Order::OPEN_STATUSES)
            ->oldest()
            ->oldest('id')
            ->get();

        return view('eigenaar.bestellingen.index', ['orders' => $orders]);
    }

    /**
     * Annuleren. De voorraad verandert niet: die gaat er pas bij bezorgen af.
     */
    public function cancel(Request $request, Order $order)
    {
        if (! $order->cancel($request->user())) {
            return redirect()->route('eigenaar.bestellingen.index')
                ->with('error', "Bestelling #{$order->id} kan niet meer geannuleerd worden: de status is \"{$order->statusLabel()}\".");
        }

        return redirect()->route('eigenaar.bestellingen.index')->with('status', "Bestelling #{$order->id} is geannuleerd.");
    }
}
