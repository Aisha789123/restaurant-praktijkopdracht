<x-site-layout title="Afrekenen">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-8">
            <a href="{{ route('cart.index') }}" class="font-bold underline">← Terug naar winkelmand</a>
            <h1 class="mt-2 text-4xl sm:text-6xl font-black uppercase leading-none">Afrekenen</h1>
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10 space-y-6 [&>*]:max-w-3xl">
        <!-- Open of dicht -->
        <x-opening-status :status="$opening" />

        <!-- Stap 1: het adres -->
        <form id="adres-form" method="POST" action="{{ route('checkout.lookup') }}" data-preview-url="{{ route('checkout.preview') }}" data-checked-key="{{ $checkedKey }}"
            class="bg-white border-4 border-black rounded-2xl p-6 space-y-5">
            @csrf

            <h2 class="text-2xl font-black uppercase">Bezorgadres</h2>

            <!-- Melding als het adres niet gevonden is of de koppeling niet werkt -->
            @error('address')
                <p class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold">{{ $message }}</p>
            @enderror

            <div class="grid gap-4 sm:grid-cols-3">
                <!-- Postcode -->
                <div>
                    <label for="postcode" class="block font-extrabold mb-1">Postcode</label>
                    <input id="postcode" name="postcode" type="text" required autocomplete="postal-code" placeholder="1071 DJ"
                        value="{{ old('postcode', $address['postcode'] ?? '') }}"
                        class="w-full rounded-xl border-4 border-black uppercase focus:border-green-700 focus:ring-green-700">
                    @error('postcode')
                        <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Huisnummer -->
                <div>
                    <label for="huisnummer" class="block font-extrabold mb-1">Huisnummer</label>
                    <input id="huisnummer" name="huisnummer" type="text" inputmode="numeric" required placeholder="6"
                        value="{{ old('huisnummer', $address['huisnummer'] ?? '') }}"
                        class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                    @error('huisnummer')
                        <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
                    @enderror
                </div>

                <!-- Toevoeging -->
                <div>
                    <label for="toevoeging" class="block font-extrabold mb-1">Toevoeging <span class="font-semibold">(als je die hebt)</span></label>
                    <input id="toevoeging" name="toevoeging" type="text" placeholder="A of 2"
                        value="{{ old('toevoeging', $address['toevoeging'] ?? '') }}"
                        class="w-full rounded-xl border-4 border-black uppercase focus:border-green-700 focus:ring-green-700">
                    @error('toevoeging')
                        <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <!-- Hier zet de JavaScript straat en plaats neer. aria-live: een schermlezer leest het voor. -->
            <p id="adres-preview" aria-live="polite" class="font-bold text-green-700 min-h-6"></p>

            <!-- Deze knop werkt ook zonder JavaScript -->
            <button type="submit" class="w-full sm:w-auto rounded-full bg-black text-yellow-400 font-black px-6 py-3 hover:bg-gray-800">
                Zoek adres
            </button>
        </form>

        <!-- Stap 2: het overzicht -->
        <div class="bg-white border-4 border-black rounded-2xl p-6 space-y-4">
            <h2 class="text-2xl font-black uppercase">Overzicht</h2>

            <!-- De gerechten -->
            <ul class="space-y-1">
                @foreach ($lines as $line)
                    <li class="flex justify-between gap-3">
                        <span>
                            {{ $line['quantity'] }} × {{ $line['dish']->name }}
                            <!-- Ingrediënten die op zijn, vallen weg -->
                            @if (! empty($stock['missing_names'][$line['dish']->id]))
                                <span class="block text-sm font-bold text-red-700">zonder {{ implode(', ', $stock['missing_names'][$line['dish']->id]) }}</span>
                            @endif
                        </span>
                        <span class="shrink-0 font-semibold">{{ \App\Models\Dish::formatCents($line['subtotal_cents']) }}</span>
                    </li>
                @endforeach
            </ul>

            <dl class="border-t-4 border-black pt-4 space-y-2">
                <div class="flex justify-between gap-3">
                    <dt class="font-bold">Subtotaal</dt>
                    <dd class="font-bold">{{ \App\Models\Dish::formatCents($subtotalCents) }}</dd>
                </div>

                {{-- Alles met data-adres hoort bij het gecontroleerde adres. De JavaScript verbergt het als de klant het adres verandert. --}}
                @if ($address)
                    <div data-adres class="flex justify-between gap-3">
                        <dt class="font-bold">Adres</dt>
                        <dd class="text-right">{{ $address['weergavenaam'] }}</dd>
                    </div>
                    <div data-adres class="flex justify-between gap-3">
                        <dt class="font-bold">Fietsafstand</dt>
                        <!-- In km voor de klant; we rekenen met de echte meters -->
                        <dd>{{ number_format($address['meters'] / 1000, 1, ',', '.') }} km</dd>
                    </div>

                    @if ($feeCents !== null)
                        <div data-adres class="flex justify-between gap-3">
                            <dt class="font-bold">Bezorgkosten</dt>
                            <dd class="font-bold">{{ \App\Models\Dish::formatCents($feeCents) }}</dd>
                        </div>
                    @endif
                @endif
            </dl>

            <!-- Zonder gecontroleerd adres: uitleg wat de klant moet doen -->
            <p id="geen-adres" class="font-semibold {{ $address ? 'hidden' : '' }}">
                Klik op Zoek adres om de bezorgkosten te zien.
            </p>

            @if ($address && $feeCents === null)
                <!-- Te ver weg: hier kan de klant niet verder -->
                <p data-adres class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold">
                    Wij bezorgen hier niet. We bezorgen tot {{ \App\Services\DeliveryFee::FAR_METERS / 1000 }} km fietsen vanaf het restaurant.
                </p>
            @endif

            @if ($totalCents !== null)
                <div data-adres class="bg-black text-yellow-400 rounded-2xl p-5 flex items-center justify-between">
                    <span class="text-2xl font-black uppercase">Totaal</span>
                    <span class="text-3xl font-black">{{ \App\Models\Dish::formatCents($totalCents) }}</span>
                </div>
            @endif

            <!-- Melding als bestellen niet lukte, bijvoorbeeld omdat het totaal veranderd is -->
            @foreach (['order', 'checkout_token', 'expected_total_cents'] as $field)
                @error($field)
                    <p class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold">{{ $message }}</p>
                @enderror
            @endforeach

            {{--
                De knop Bestellen hoort bij het adresformulier (form="adres-form"), maar gaat naar een
                andere route (formaction). Zo stuurt hij de postcode, het huisnummer en de toevoeging mee
                zoals ze nu in de velden staan. De server controleert met CheckedAddress::matches()
                dat dit nog het gecontroleerde adres is.
            --}}
            <input type="hidden" form="adres-form" name="checkout_token" value="{{ $checkoutToken }}">
            @if ($totalCents !== null)
                <!-- Het totaal dat de klant ziet. De server rekent zelf en vergelijkt alleen. -->
                <input type="hidden" form="adres-form" name="expected_total_cents" value="{{ $totalCents }}">
            @endif

            @if (! $opening['open'])
                <!-- Dicht: daarom staat Bestellen uit. De winkelmand blijft bewaard. -->
                <p id="gesloten" class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 text-lg font-black">
                    We zijn nu gesloten, dus bestellen kan nu niet. {{ $opening['text'] }}. Je winkelmand blijft bewaard.
                </p>
            @endif

            @if ($stock['errors'] !== [])
                <!-- Te weinig voorraad: daarom staat Bestellen uit -->
                <div id="voorraad" class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold space-y-1">
                    @foreach ($stock['errors'] as $message)
                        <p>{{ $message }}</p>
                    @endforeach
                    <a href="{{ route('cart.index') }}" class="inline-block underline">Pas je winkelmand aan</a>
                </div>
            @endif

            <!-- Opvallend geel vak: waarom Bestellen uit staat. De JavaScript toont het ook als het adres verandert. -->
            <p id="zoek-eerst" class="rounded-xl border-4 border-black bg-yellow-300 px-4 py-3 text-lg font-black {{ $address ? 'hidden' : '' }}">
                Zoek eerst je adres, daarna kun je bestellen.
            </p>

            <button id="bestellen" type="submit" form="adres-form" formaction="{{ route('checkout.order') }}" @disabled($totalCents === null || ! $opening['open'] || $stock['errors'] !== [])
                class="w-full rounded-full bg-green-700 text-white text-xl font-black uppercase px-8 py-4 hover:bg-green-600 disabled:opacity-40 disabled:hover:bg-green-700 disabled:cursor-not-allowed">
                Bestellen
            </button>
            <p class="font-bold text-center">Je betaalt bij de bezorger.</p>
        </div>
    </main>

    <script>
        // Werkt de JavaScript niet? Dan kan de klant nog steeds op "Zoek adres" klikken.
        (function () {
            const form = document.getElementById('adres-form');
            const preview = document.getElementById('adres-preview');
            const geenAdres = document.getElementById('geen-adres');
            const zoekEerst = document.getElementById('zoek-eerst');
            const bestellen = document.getElementById('bestellen');
            const bestellenWasUit = bestellen.disabled;
            let timer;

            // Maak van de velden één tekst, net als CheckedAddress::key() op de server: "1071DJ|6|A2"
            function currentKey() {
                return form.postcode.value.replace(/\s/g, '').toUpperCase() + '|'
                    + form.huisnummer.value.trim() + '|'
                    + form.toevoeging.value.replace(/[^A-Za-z0-9]/g, '').toUpperCase();
            }

            // Is het adres anders dan het gecontroleerde adres? Dan het oude adres en de bedragen verbergen.
            function hideOldAddress() {
                const checked = form.dataset.checkedKey;
                if (checked === '') {
                    return;
                }

                const changed = currentKey() !== checked;
                document.querySelectorAll('[data-adres]').forEach(function (element) {
                    element.classList.toggle('hidden', changed);
                });
                geenAdres.classList.toggle('hidden', !changed);
                zoekEerst.classList.toggle('hidden', !changed);
                bestellen.disabled = changed || bestellenWasUit;
            }

            // Toon straat en plaats: groen als het adres gevonden is, rood bij een foutmelding
            function showPreview(text, found) {
                preview.textContent = text;
                preview.classList.toggle('text-green-700', found);
                preview.classList.toggle('text-red-700', !found);
            }

            // Zodra postcode en huisnummer zijn ingevuld, vragen we onze eigen server om straat en plaats
            function check() {
                const postcode = form.postcode.value.replace(/\s/g, '');
                const huisnummer = form.huisnummer.value.trim();

                // Pas zoeken als allebei de velden er goed uitzien
                if (!/^[1-9][0-9]{3}[a-zA-Z]{2}$/.test(postcode) || !/^[0-9]+$/.test(huisnummer)) {
                    preview.textContent = '';
                    return;
                }

                showPreview('Adres zoeken...', true);
                const params = new URLSearchParams({ postcode: postcode, huisnummer: huisnummer });

                fetch(form.dataset.previewUrl + '?' + params, { headers: { Accept: 'application/json' } })
                    .then(function (response) {
                        return response.json().then(function (data) {
                            if (response.ok) {
                                showPreview(data.straat + ', ' + data.plaats, true);
                            } else {
                                showPreview(data.message, false);
                            }
                        });
                    })
                    .catch(function () {
                        preview.textContent = '';
                    });
            }

            // Bij elke verandering: meteen het oude adres verbergen, en even wachten met zoeken
            ['postcode', 'huisnummer', 'toevoeging'].forEach(function (name) {
                form[name].addEventListener('input', function () {
                    hideOldAddress();

                    // De toevoeging verandert straat en plaats niet, dus dan hoeven we niet te zoeken
                    if (name !== 'toevoeging') {
                        clearTimeout(timer);
                        timer = setTimeout(check, 400);
                    }
                });
            });
        })();
    </script>
</x-site-layout>
