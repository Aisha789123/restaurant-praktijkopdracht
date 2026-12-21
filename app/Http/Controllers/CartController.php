<?php

namespace App\Http\Controllers;

use App\Models\Dish;
use App\Services\Cart;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CartController extends Controller
{
    /**
     * Laat de winkelmand zien, met prijs per regel en het totaal.
     */
    public function index()
    {
        $items = Cart::items();

        // Naam en prijs komen altijd uit de database, niet uit de sessie
        $dishes = Dish::whereIn('id', array_keys($items))->get()->keyBy('id');

        $lines = [];
        $removed = [];

        foreach ($items as $dishId => $quantity) {
            $dish = $dishes->get($dishId);

            // Bestaat het gerecht niet meer? Dan weghalen (de naam weten we niet)
            if (! $dish) {
                Cart::remove($dishId);
                $removed[] = 'Een gerecht bestaat niet meer en is uit je winkelmand gehaald.';

                continue;
            }

            // Staat het gerecht uit? Dan weghalen en de naam noemen
            if (! $dish->is_available) {
                Cart::remove($dishId);
                $removed[] = $dish->name.' is niet meer beschikbaar en is uit je winkelmand gehaald.';

                continue;
            }

            $lines[] = [
                'dish' => $dish,
                'quantity' => $quantity,
                // Prijs per regel in centen: prijs keer aantal
                'subtotal_cents' => $dish->price_cents * $quantity,
            ];
        }

        // Het totaal is alle regelprijzen bij elkaar
        $totalCents = array_sum(array_column($lines, 'subtotal_cents'));

        return view('winkelmand', [
            'lines' => $lines,
            'removed' => $removed,
            'totalCents' => $totalCents,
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
