<?php

namespace App\Http\Controllers;

use App\Models\Dish;
use App\Services\Cart;
use App\Services\Stock;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CartController extends Controller
{
    /**
     * Laat de winkelmand zien, met prijs per regel en het totaal.
     */
    public function index()
    {
        // Regels, weggehaalde gerechten en totaal komen uit de Cart-klasse
        $summary = Cart::summary();

        return view('winkelmand', [
            'lines' => $summary['lines'],
            // Ook meldingen die het afrekenen heeft doorgestuurd
            'removed' => array_merge($summary['removed'], session('removed', [])),
            'totalCents' => $summary['total_cents'],
            // Uitverkocht of ingrediënten die wegvallen
            'stock' => Stock::forCart($summary['lines']),
        ]);
    }

    /**
     * Leg een gerecht in de winkelmand (vanaf het menu).
     */
    public function add(Request $request)
    {
        $data = $request->validate([
            // Het gerecht moet bestaan en aan staan
            'dish_id' => ['required', 'integer', Rule::exists('dishes', 'id')->where('is_available', true)],
        ], [
            'dish_id.*' => 'Dit gerecht is niet beschikbaar.',
        ]);

        $dish = Dish::find($data['dish_id']);

        // Uitverkocht? Dan niet in de winkelmand
        if (Stock::forDish($dish)['sold_out']) {
            return redirect()->to(route('menu').'#gerecht-'.$dish->id)
                ->withErrors(['dish_id' => $dish->name.' is uitverkocht.']);
        }

        // Zit het maximum er al in? Dan niets toevoegen en dat melden
        if ((Cart::items()[$dish->id] ?? 0) >= Cart::MAX) {
            return redirect()->to(route('menu').'#gerecht-'.$dish->id)
                ->with('cart_status', 'Je kunt maximaal '.Cart::MAX.' keer '.$dish->name.' bestellen.');
        }

        Cart::add($dish->id);

        // Terug naar hetzelfde gerecht op het menu, zodat je niet hoeft te scrollen
        return redirect()->to(route('menu').'#gerecht-'.$dish->id)
            ->with('cart_status', $dish->name.' zit in je winkelmand.');
    }

    /**
     * Pas het aantal van een gerecht aan (1 tot en met 20).
     */
    public function update(Request $request, int $dishId)
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:'.Cart::MAX],
        ], [
            'quantity.*' => 'Kies een aantal van 1 tot en met '.Cart::MAX.'.',
        ]);

        Cart::set($dishId, $data['quantity']);

        // Geen melding nodig: de klant ziet het nieuwe aantal meteen.
        // Met #regel-... kom je terug bij hetzelfde gerecht in plaats van bovenaan.
        return redirect()->to(route('cart.index').'#regel-'.$dishId);
    }

    /**
     * Haal een gerecht uit de winkelmand.
     */
    public function remove(int $dishId)
    {
        Cart::remove($dishId);

        // De naam erbij als we die kennen
        $name = Dish::whereKey($dishId)->value('name');
        $status = $name ? $name.' is uit je winkelmand gehaald.' : 'Het gerecht is uit je winkelmand gehaald.';

        return redirect()->route('cart.index')->with('status', $status);
    }
}
