<x-site-layout title="Nieuw ingrediënt">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-8">
            <a href="{{ route('eigenaar.voorraad.index') }}" class="font-bold underline">← Terug naar voorraad</a>
            <h1 class="mt-2 text-4xl sm:text-5xl font-black uppercase leading-none">Nieuw ingrediënt</h1>
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10 space-y-6 [&>*]:max-w-2xl">
        <!-- Stap 1: streepjescode typen of scannen. De server zoekt het product op. -->
        <form id="zoek-form" method="GET" action="{{ route('eigenaar.voorraad.create') }}" class="bg-white border-4 border-black rounded-2xl p-6 space-y-4">
            <h2 class="text-2xl font-black uppercase">Streepjescode</h2>

            <label for="streepjescode" class="block font-extrabold">Typ het nummer of scan het</label>
            <div class="flex flex-wrap gap-2">
                <input id="streepjescode" name="streepjescode" type="text" inputmode="numeric" autocomplete="off" placeholder="8715700110622"
                    value="{{ $code }}"
                    class="flex-1 min-w-0 rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                <button type="submit" class="rounded-full bg-black text-yellow-400 font-black px-5 py-2 hover:bg-gray-800">
                    Zoek
                </button>
            </div>

            <!-- Alleen zichtbaar als de browser zelf streepjescodes kan lezen (BarcodeDetector) -->
            <button id="scan-knop" type="button" hidden class="w-full rounded-full border-4 border-black font-black px-5 py-3 hover:bg-yellow-300">
                📷 Scan met de camera
            </button>
            <video id="scan-video" hidden playsinline muted class="w-full rounded-xl border-4 border-black"></video>
            <p id="scan-melding" aria-live="polite" class="font-bold"></p>

            @if ($found)
                <p class="rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">
                    Gevonden: {{ $found['name'] }}{{ $found['brand'] ? ' ('.$found['brand'].')' : '' }}{{ $found['quantity'] ? ', '.$found['quantity'] : '' }}.
                    De naam staat hieronder al ingevuld.
                </p>
            @endif
            @if ($lookupError)
                <p class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold">{{ $lookupError }}</p>
            @endif
        </form>

        <!-- Stap 2: de gegevens. Na het zoeken staat de naam er al. -->
        <form method="POST" action="{{ route('eigenaar.voorraad.store') }}" class="bg-white border-4 border-black rounded-2xl p-6 space-y-5">
            @csrf
            <h2 class="text-2xl font-black uppercase">Gegevens</h2>

            <div>
                <label for="name" class="block font-extrabold mb-1">Naam</label>
                <input id="name" name="name" type="text" required maxlength="255" value="{{ old('name', $found['name'] ?? '') }}"
                    class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                @error('name')
                    <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="barcode" class="block font-extrabold mb-1">Streepjescode (mag leeg)</label>
                <!-- Alleen een code met een kloppend controlecijfer gaat mee -->
                <input id="barcode" name="barcode" type="text" inputmode="numeric"
                    value="{{ old('barcode', \App\Services\BarcodeLookup::isValid($code) ? $code : '') }}"
                    class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                @error('barcode')
                    <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
                @enderror
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div>
                    <label for="stock" class="block font-extrabold mb-1">Hoeveelheid</label>
                    <input id="stock" name="stock" type="number" min="0" required inputmode="numeric" value="{{ old('stock') }}"
                        class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                    @error('stock')
                        <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
                    @enderror
                </div>
                <div>
                    <label for="unit" class="block font-extrabold mb-1">Eenheid</label>
                    <select id="unit" name="unit" class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                        @foreach (\App\Models\Ingredient::UNITS as $unit)
                            <option value="{{ $unit }}" @selected(old('unit', 'gram') === $unit)>{{ $unit }}</option>
                        @endforeach
                    </select>
                    @error('unit')
                        <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label for="low_stock_threshold" class="block font-extrabold mb-1">Bijna op bij</label>
                <input id="low_stock_threshold" name="low_stock_threshold" type="number" min="0" required inputmode="numeric"
                    value="{{ old('low_stock_threshold', 0) }}"
                    class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                @error('low_stock_threshold')
                    <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                Ingrediënt opslaan
            </button>
        </form>
    </main>

    <script>
        // Scannen met de camera via de BarcodeDetector van de browser (geen extra pakket).
        // Kan de browser dat niet, dan blijft de scanknop verborgen en typt de eigenaar het nummer.
        (function () {
            if (!('BarcodeDetector' in window) || !navigator.mediaDevices) {
                return;
            }

            const knop = document.getElementById('scan-knop');
            const video = document.getElementById('scan-video');
            const melding = document.getElementById('scan-melding');
            const veld = document.getElementById('streepjescode');
            knop.hidden = false;

            knop.addEventListener('click', async function () {
                let stream;
                try {
                    const detector = new BarcodeDetector({ formats: ['ean_13', 'ean_8', 'upc_a'] });
                    // De camera aan de achterkant
                    stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
                    video.srcObject = stream;
                    video.hidden = false;
                    await video.play();
                    melding.textContent = 'Houd de streepjescode voor de camera...';

                    // Elke 300 milliseconden kijken of er een code in beeld is
                    const timer = setInterval(async function () {
                        const codes = await detector.detect(video);
                        if (codes.length > 0) {
                            clearInterval(timer);
                            stream.getTracks().forEach(function (track) { track.stop(); });
                            veld.value = codes[0].rawValue;
                            melding.textContent = 'Gescand: ' + codes[0].rawValue;
                            // Meteen opzoeken
                            document.getElementById('zoek-form').submit();
                        }
                    }, 300);
                } catch (error) {
                    if (stream) {
                        stream.getTracks().forEach(function (track) { track.stop(); });
                    }
                    video.hidden = true;
                    melding.textContent = 'De camera werkt niet. Typ het nummer zelf.';
                }
            });
        })();
    </script>
</x-site-layout>
