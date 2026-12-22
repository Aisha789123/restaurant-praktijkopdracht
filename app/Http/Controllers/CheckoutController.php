<?php

namespace App\Http\Controllers;

use App\Services\BikeDistance;
use App\Services\Cart;
use App\Services\CheckedAddress;
use App\Services\DeliveryException;
use App\Services\DeliveryFee;
use App\Services\OpeningHours;
use App\Services\PdokAddressLookup;
use App\Services\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    /**
     * De afrekenpagina: adres invullen en een overzicht met de bedragen.
     */
    public function show()
    {
        $summary = Cart::summary();

        // Lege winkelmand, of is er net iets weggehaald? Dan eerst terug naar de winkelmand.
        if ($summary['lines'] === [] || $summary['removed'] !== []) {
            return redirect()->route('cart.index')->with('removed', $summary['removed']);
        }

        // Alles komt van de server: het adres uit de sessie en de prijzen uit de database
        $address = CheckedAddress::get();
        $feeCents = $address['fee_cents'] ?? null;

        return view('afrekenen', [
            'lines' => $summary['lines'],
            'subtotalCents' => $summary['total_cents'],
            'address' => $address,
            // Hiermee ziet de JavaScript of de klant het adres heeft veranderd
            'checkedKey' => $address
                ? CheckedAddress::key($address['postcode'], $address['huisnummer'], $address['toevoeging'])
                : '',
            'feeCents' => $feeCents,
            // Alleen een totaal als we op dit adres bezorgen
            'totalCents' => $feeCents === null ? null : $summary['total_cents'] + $feeCents,
            // Nieuw nummer bij elke keer dat de pagina laadt. Twee keer klikken op Bestellen
            // stuurt hetzelfde nummer, zodat er maar één bestelling komt.
            'checkoutToken' => (string) Str::uuid(),
            // Open of dicht: bij dicht staat Bestellen uit
            'opening' => OpeningHours::status(),
            // Uitverkocht of ingrediënten die wegvallen. Bij een fout staat Bestellen uit.
            'stock' => Stock::forCart($summary['lines']),
        ]);
    }

    /**
     * Knop "Zoek adres": adres controleren, afstand en bezorgkosten berekenen.
     */
    public function lookup(Request $request, PdokAddressLookup $pdok, BikeDistance $bike)
    {
        if (Cart::count() === 0) {
            return redirect()->route('cart.index');
        }

        // Eerst het oude adres weghalen, ook als de nieuwe invoer fout is.
        // Zo laten we nooit een oud adres of bedrag zien naast een nieuw adres in het formulier.
        CheckedAddress::forget();

        [$postcode, $houseNumber, $addition] = $this->validateAddress($request);

        try {
            $address = $pdok->find($postcode, $houseNumber, $addition);
            $meters = $bike->fromRestaurant($address['lengtegraad'], $address['breedtegraad']);
        } catch (DeliveryException $e) {
            // Nette melding voor de klant, geen foutpagina
            return redirect()->route('checkout.show')
                ->withErrors(['address' => $e->getMessage()])
                ->withInput();
        }

        // Alleen wat de server zelf heeft berekend gaat de sessie in
        CheckedAddress::put([
            'postcode' => $postcode,
            'huisnummer' => $houseNumber,
            'toevoeging' => $addition,
            'weergavenaam' => $address['weergavenaam'],
            'meters' => $meters,
            'fee_cents' => DeliveryFee::forMeters($meters),
        ]);

        return redirect()->route('checkout.show');
    }

    /**
     * Voor de JavaScript op de pagina: geef straat en plaats als JSON.
     */
    public function preview(Request $request, PdokAddressLookup $pdok)
    {
        [$postcode, $houseNumber] = $this->validateAddress($request);

        try {
            // Alle adressen met dit huisnummer liggen aan dezelfde straat, dus het eerste is goed genoeg
            $doc = $pdok->search($postcode, $houseNumber)[0];
        } catch (DeliveryException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'straat' => $doc['straatnaam'] ?? '',
            'plaats' => $doc['woonplaatsnaam'] ?? '',
        ]);
    }

    /**
     * Controleer postcode, huisnummer en toevoeging.
     * "1071dj" en "1071 DJ" worden allebei "1071DJ".
     *
     * @return array{0: string, 1: int, 2: string|null}
     */
    private function validateAddress(Request $request): array
    {
        // Spaties weg en hoofdletters, voordat we controleren
        $request->merge([
            'postcode' => CheckedAddress::normalizePostcode($request->input('postcode')),
        ]);

        $data = $request->validate([
            'postcode' => ['required', 'regex:/^[1-9][0-9]{3}[A-Z]{2}$/'],
            'huisnummer' => ['required', 'integer', 'min:1', 'max:99999'],
            'toevoeging' => ['nullable', 'string', 'max:10', 'regex:/^[A-Za-z0-9 \-]+$/'],
        ], [
            'postcode.required' => 'Vul je postcode in.',
            'postcode.regex' => 'Vul een geldige postcode in, bijvoorbeeld 1071 DJ.',
            'huisnummer.required' => 'Vul je huisnummer in.',
            'huisnummer.*' => 'Vul alleen het huisnummer in. Een letter of extra nummer hoort bij de toevoeging.',
            'toevoeging.*' => 'Vul een geldige toevoeging in, bijvoorbeeld A, 2 of A-2.',
        ]);

        return [$data['postcode'], (int) $data['huisnummer'], $data['toevoeging'] ?? null];
    }
}
