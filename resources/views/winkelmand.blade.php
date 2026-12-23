<x-site-layout title="Winkelmand">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-3xl mx-auto px-4 py-8">
            <a href="{{ route('menu') }}" class="font-bold underline">← Verder kijken op het menu</a>
            <h1 class="mt-2 text-4xl sm:text-6xl font-black uppercase leading-none">Winkelmand</h1>
        </div>
    </section>

    <main class="max-w-3xl mx-auto px-4 py-10 space-y-6">
        <!-- Open of dicht. De winkelmand werkt altijd, ook als we dicht zijn. -->
        <x-opening-status />

        <!-- Gerechten die uit de winkelmand zijn gehaald, omdat ze uit staan of niet meer bestaan -->
        @foreach ($removed as $message)
            <p class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold">{{ $message }}</p>
        @endforeach

        <!-- Melding na aanpassen of weghalen -->
        @if (session('status'))
            <p class="rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">{{ session('status') }}</p>
        @endif

        <!-- Foutmelding, bijvoorbeeld een ongeldig aantal -->
        @if ($errors->any())
            <p class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold">{{ $errors->first() }}</p>
        @endif

        @if (empty($lines))
            <!-- Lege winkelmand -->
            <div class="bg-white border-4 border-black rounded-2xl p-6 text-center">
                <p class="text-5xl" aria-hidden="true">🛒</p>
                <p class="mt-2 text-2xl font-black uppercase">Je winkelmand is leeg</p>
                <p class="mt-1 font-semibold">Kies iets lekkers op het menu.</p>
                <a href="{{ route('menu') }}" class="mt-4 inline-block rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                    Naar het menu
                </a>
            </div>
        @else
            @if ($stock['errors'] !== [])
                <!-- Te weinig voorraad: dit moet de klant eerst aanpassen -->
                <div class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold space-y-1">
                    @foreach ($stock['errors'] as $message)
                        <p>{{ $message }}</p>
                    @endforeach
                </div>
            @endif

            <ul class="space-y-3">
                @foreach ($lines as $line)
                    @php
                        // Korte namen, zodat de knoppen hieronder beter te lezen zijn
                        $dish = $line['dish'];
                        $quantity = $line['quantity'];
                    @endphp

                    {{-- Het id zorgt dat je na een klik op − of + weer bij dit gerecht uitkomt --}}
                    <li id="regel-{{ $dish->id }}" class="scroll-mt-24 lg:scroll-mt-40 bg-white border-4 border-black rounded-2xl p-4 space-y-3">
                        <!-- Foto, naam en prijs -->
                        <div class="flex items-start gap-3">
                            @if ($dish->imageUrl())
                                <img src="{{ $dish->imageUrl() }}" alt="{{ $dish->name }}" class="w-16 h-16 rounded-xl object-cover shrink-0">
                            @else
                                <div class="w-16 h-16 rounded-xl bg-yellow-300 flex items-center justify-center text-2xl shrink-0" aria-hidden="true">🍽️</div>
                            @endif

                            <div class="flex-1 min-w-0">
                                <p class="text-lg font-extrabold">{{ $dish->name }}</p>
                                <p class="font-semibold">{{ $dish->formattedPrice() }} per stuk</p>
                                <!-- Ingrediënten die op zijn, vallen weg -->
                                @if (! empty($stock['missing_names'][$dish->id]))
                                    <p class="text-sm font-bold text-red-700">zonder {{ implode(', ', $stock['missing_names'][$dish->id]) }}</p>
                                @endif
                            </div>

                            <!-- Prijs van deze regel: prijs keer aantal -->
                            <p class="shrink-0 rounded-full bg-green-700 text-white font-black px-3 py-1">
                                {{ \App\Models\Dish::formatCents($line['subtotal_cents']) }}
                            </p>
                        </div>

                        <!-- Aantal aanpassen en weghalen -->
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex items-center gap-2">
                                <!-- Knop −: stuurt het aantal min 1 naar de server -->
                                <form method="POST" action="{{ route('cart.update', $dish->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="quantity" value="{{ $quantity - 1 }}">
                                    <!-- Bij 1 kan het niet lager, dan is de knop uitgeschakeld -->
                                    <button type="submit" aria-label="Eén {{ $dish->name }} minder" @disabled($quantity <= 1)
                                        class="w-12 h-12 rounded-full border-4 border-black text-2xl font-black hover:bg-yellow-300 disabled:opacity-30 disabled:hover:bg-transparent disabled:cursor-not-allowed">
                                        −
                                    </button>
                                </form>

                                <!-- Het aantal -->
                                <span class="w-10 text-center text-2xl font-black">
                                    <span class="sr-only">Aantal:</span> {{ $quantity }}
                                </span>

                                <!-- Knop +: stuurt het aantal plus 1 naar de server -->
                                <form method="POST" action="{{ route('cart.update', $dish->id) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="quantity" value="{{ $quantity + 1 }}">
                                    <!-- Bij 20 kan het niet hoger, dan is de knop uitgeschakeld -->
                                    <button type="submit" aria-label="Eén {{ $dish->name }} meer" @disabled($quantity >= \App\Services\Cart::MAX)
                                        class="w-12 h-12 rounded-full border-4 border-black bg-yellow-400 text-2xl font-black hover:bg-yellow-300 disabled:opacity-30 disabled:hover:bg-yellow-400 disabled:cursor-not-allowed">
                                        +
                                    </button>
                                </form>
                            </div>

                            <form method="POST" action="{{ route('cart.remove', $dish->id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="h-12 rounded-full border-4 border-black bg-black text-yellow-400 px-5 font-bold hover:bg-gray-800">
                                    Weghalen
                                </button>
                            </form>
                        </div>
                    </li>
                @endforeach
            </ul>

            <!-- Totaal -->
            <div class="bg-black text-yellow-400 rounded-2xl p-5 flex items-center justify-between">
                <span class="text-2xl font-black uppercase">Totaal</span>
                <span class="text-3xl font-black">{{ \App\Models\Dish::formatCents($totalCents) }}</span>
            </div>

            <!-- Naar afrekenen. Een gast moet eerst inloggen en komt daarna vanzelf terug. -->
            <a href="{{ route('checkout.show') }}" class="block w-full sm:w-auto sm:inline-block text-center rounded-full bg-green-700 text-white text-xl font-black uppercase px-8 py-4 hover:bg-green-600">
                Afrekenen
            </a>
            @guest
                <p class="font-semibold">Je logt eerst in of maakt een account aan. Je winkelmand blijft bewaard.</p>
            @endguest
        @endif
    </main>
</x-site-layout>
