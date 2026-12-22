<?php

namespace App\Http\Controllers;

use App\Models\Dish;
use App\Models\Order;
use App\Services\Cart;
use App\Services\CheckedAddress;
use App\Services\OpeningHours;
use App\Services\Stock;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Knop "Bestellen": alles op de server opnieuw controleren en de bestelling opslaan.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'checkout_token' => ['required', 'uuid'],
            // Het totaal dat de klant zag. We rekenen er niet mee, we vergelijken alleen.
            'expected_total_cents' => ['required', 'integer'],
            'postcode' => ['nullable', 'string'],
            'huisnummer' => ['nullable', 'string'],
            'toevoeging' => ['nullable', 'string'],
        ], [
            'checkout_token.*' => 'Er ging iets mis. Laad de pagina opnieuw en probeer het nog een keer.',
            'expected_total_cents.*' => 'Er ging iets mis. Laad de pagina opnieuw en probeer het nog een keer.',
        ]);

        $user = $request->user();

        // Is er met deze afrekenpagina al besteld (twee keer geklikt)? Dan naar die bestelling.
        if ($existing = $this->findByToken($data['checkout_token'], $user->id)) {
            return redirect()->route('orders.show', $existing);
        }

        // Opnieuw controleren of we open zijn: een oude pagina of een zelfgemaakt formulier mag niet werken.
        // We maken de winkelmand niet leeg, zodat de klant later gewoon kan bestellen.
        $opening = OpeningHours::status();
        if (! $opening['open']) {
            return $this->backToCheckout('We zijn nu gesloten, dus bestellen kan nu niet. '.$opening['text'].'. Je winkelmand blijft bewaard.');
        }

        // De winkelmand opnieuw opbouwen met de prijzen uit de database
        $summary = Cart::summary();

        if ($summary['lines'] === [] || $summary['removed'] !== []) {
            // Leeg, of er staat net een gerecht uit: terug naar de winkelmand met de melding
            return redirect()->route('cart.index')->with('removed', $summary['removed']);
        }

        // Het adres in het formulier moet het gecontroleerde adres zijn
        if (! CheckedAddress::matches($data['postcode'] ?? null, $data['huisnummer'] ?? null, $data['toevoeging'] ?? null)) {
            return $this->backToCheckout('Je adres is veranderd. Klik op Zoek adres om de bezorgkosten opnieuw te berekenen.');
        }

        $address = CheckedAddress::get();

        if ($address['fee_cents'] === null) {
            return $this->backToCheckout('Wij bezorgen niet op dit adres.');
        }

        $totalCents = $summary['total_cents'] + $address['fee_cents'];

        // Is het totaal veranderd sinds de klant de pagina zag? Dan nog niet bestellen.
        if ($totalCents !== (int) $data['expected_total_cents']) {
            return $this->backToCheckout(
                'Let op: het totaal is veranderd naar '.Dish::formatCents($totalCents).'. Controleer je bestelling en klik nog een keer op Bestellen.'
            );
        }

        try {
            // Alles of niets: de bestelling en alle regels samen opslaan
            $order = DB::transaction(function () use ($user, $address, $summary, $totalCents, $data) {
                // Is er genoeg voorraad voor alle aantallen? Open bestellingen tellen mee.
                // We controleren binnen de transactie, vlak voor het opslaan.
                $stock = Stock::forCart($summary['lines']);
                if ($stock['errors'] !== []) {
                    // Geen bestelling: we geven de meldingen terug in plaats van een bestelling
                    return $stock['errors'];
                }

                $order = new Order;
                $order->user_id = $user->id;
                $order->customer_name = $user->name;
                $order->status = 'ontvangen';
                $order->postcode = $address['postcode'];
                $order->huisnummer = $address['huisnummer'];
                $order->toevoeging = $address['toevoeging'];
                $order->address = $address['weergavenaam'];
                $order->distance_meters = $address['meters'];
                $order->subtotal_cents = $summary['total_cents'];
                $order->delivery_fee_cents = $address['fee_cents'];
                $order->total_cents = $totalCents;
                $order->checkout_token = $data['checkout_token'];
                $order->save();

                foreach ($summary['lines'] as $line) {
                    // Kopie van naam en prijs: verandert de eigenaar later de prijs, dan blijft deze staan
                    $order->items()->create([
                        'dish_id' => $line['dish']->id,
                        'dish_name' => $line['dish']->name,
                        'price_cents' => $line['dish']->price_cents,
                        'quantity' => $line['quantity'],
                        // Kopie van het recept, met welke ingrediënten er niet bij zitten
                        'ingredients' => Stock::snapshot($line['dish'], $stock['missing'][$line['dish']->id] ?? []),
                    ]);
                }

                return $order;
            });
        } catch (UniqueConstraintViolationException) {
            // Twee klikken tegelijk: de andere was net eerder. Toon die bestelling.
            $order = $this->findByToken($data['checkout_token'], $user->id) ?? abort(409);
        }

        // Te weinig voorraad? Dan niets besteld en een duidelijke melding
        if (is_array($order)) {
            return $this->backToCheckout(implode(' ', $order).' Pas je winkelmand aan.');
        }

        // Klaar: winkelmand en adres leegmaken
        Cart::clear();
        CheckedAddress::forget();

        return redirect()->route('orders.show', $order)
            ->with('status', 'Bedankt voor je bestelling! Je betaalt bij de bezorger.');
    }

    /**
     * Mijn bestellingen: alleen de eigen bestellingen, nieuwste eerst.
     */
    public function index(Request $request)
    {
        $orders = $request->user()->orders()->latest()->latest('id')->get();

        return view('bestellingen.index', ['orders' => $orders]);
    }

    /**
     * Eén bestelling met de status. Een klant ziet nooit de bestelling van iemand anders.
     */
    public function show(Request $request, Order $order)
    {
        // 404 in plaats van 403: zo verraden we niet eens dat de bestelling bestaat
        abort_unless($order->user_id === $request->user()->id, 404);

        return view('bestellingen.show', ['order' => $order->load('items')]);
    }

    /**
     * Zoek een bestelling van deze klant met deze token.
     */
    private function findByToken(string $token, int $userId): ?Order
    {
        return Order::where('checkout_token', $token)->where('user_id', $userId)->first();
    }

    /**
     * Terug naar afrekenen met een duidelijke melding, en de ingevulde velden.
     */
    private function backToCheckout(string $message)
    {
        return redirect()->route('checkout.show')->withErrors(['order' => $message])->withInput();
    }
}
