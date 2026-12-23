<x-site-layout title="Eigenaar">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-10">
            <h1 class="text-4xl sm:text-6xl font-black uppercase leading-none">Hoi {{ auth()->user()->name }}</h1>
            <p class="mt-3 text-lg font-semibold">Dit is het scherm van de eigenaar.</p>
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10 space-y-6">
        <!-- Opvallende waarschuwing: feestdagen in de komende 30 dagen zonder keuze zijn dicht -->
        @php
            $withoutChoice = \App\Services\OpeningHours::holidaysWithoutChoice(30);
        @endphp
        @if ($withoutChoice->isNotEmpty())
            <div role="alert" class="rounded-2xl border-4 border-red-700 bg-red-100 p-5 space-y-2">
                <p class="text-xl font-black uppercase text-red-800">Let op: kies open of dicht</p>
                <p class="font-semibold">Voor deze feestdagen heb je nog niets gekozen. Dan is de zaak die dag dicht.</p>
                <ul class="list-disc list-inside font-bold">
                    @foreach ($withoutChoice as $holiday)
                        <li>{{ $holiday->name }}, {{ \Carbon\CarbonImmutable::parse($holiday->date)->locale('nl')->translatedFormat('l j F') }}</li>
                    @endforeach
                </ul>
                <a href="{{ route('eigenaar.openingstijden.index') }}" class="inline-block rounded-full bg-red-700 text-white font-black px-5 py-2 hover:bg-red-600">
                    Nu kiezen
                </a>
            </div>
        @endif

        @php
            // Kleine getallen op de kaarten
            $openOrders = \App\Models\Order::whereIn('status', \App\Models\Order::OPEN_STATUSES)->count();
            $outCount = \App\Models\Ingredient::where('stock', '<=', 0)->count();
            $lowCount = \App\Models\Ingredient::where('stock', '>', 0)->whereColumn('stock', '<=', 'low_stock_threshold')->count();
            $nextMonday = \App\Services\Roster::weekStart()->addWeek();
            $nextWeekPublished = \App\Models\RosterWeek::where('week_start', $nextMonday->format('Y-m-d'))->whereNotNull('published_at')->exists();
        @endphp

        <!-- Grote knoppen: onder elkaar op mobiel, naast elkaar op een groter scherm -->
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <a href="{{ route('eigenaar.gerechten.index') }}" class="block rounded-2xl border-4 border-black bg-green-700 text-white p-6 hover:bg-green-600">
                <span class="block text-3xl font-black uppercase">Gerechten</span>
                <span class="block mt-1 font-semibold">Menu aanpassen, gerechten aan of uit zetten</span>
            </a>
            <a href="{{ route('eigenaar.medewerkers.index') }}" class="block rounded-2xl border-4 border-black bg-black text-yellow-400 p-6 hover:bg-gray-800">
                <span class="block text-3xl font-black uppercase">Medewerkers</span>
                <span class="block mt-1 font-semibold text-white">Accounts voor keuken en bezorgers</span>
            </a>
            <a href="{{ route('eigenaar.openingstijden.index') }}" class="block rounded-2xl border-4 border-black bg-white p-6 hover:bg-yellow-300">
                <span class="block text-3xl font-black uppercase">Openingstijden</span>
                <span class="block mt-1 font-semibold">Weektijden, één dag anders en feestdagen</span>
            </a>
            <a href="{{ route('eigenaar.voorraad.index') }}" class="block rounded-2xl border-4 border-black bg-yellow-400 p-6 hover:bg-yellow-300">
                <span class="block text-3xl font-black uppercase">Voorraad</span>
                <!-- Rood als er iets helemaal op is -->
                <span class="inline-block mt-2 rounded-full px-3 py-1 text-sm font-black {{ $outCount > 0 ? 'bg-red-700 text-white' : 'bg-black text-yellow-400' }}">
                    {{ $outCount + $lowCount }} op of bijna op
                </span>
                <span class="block mt-1 font-semibold">Ingrediënten, leveringen en streepjescodes</span>
            </a>
            <a href="{{ route('eigenaar.bestellingen.index') }}" class="block rounded-2xl border-4 border-black bg-white p-6 hover:bg-yellow-300">
                <span class="block text-3xl font-black uppercase">Bestellingen</span>
                <span class="inline-block mt-2 rounded-full bg-black text-yellow-400 px-3 py-1 text-sm font-black">
                    {{ $openOrders }} open
                </span>
                <span class="block mt-1 font-semibold">Open bestellingen bekijken en annuleren</span>
            </a>
            <a href="{{ route('eigenaar.rooster.index') }}" class="block rounded-2xl border-4 border-black bg-green-700 text-white p-6 hover:bg-green-600">
                <span class="block text-3xl font-black uppercase">Rooster</span>
                <span class="inline-block mt-2 rounded-full px-3 py-1 text-sm font-black {{ $nextWeekPublished ? 'bg-white text-black' : 'bg-yellow-400 text-black' }}">
                    Volgende week: {{ $nextWeekPublished ? 'vastgesteld' : 'concept' }}
                </span>
                <span class="block mt-1 font-semibold">Wie werkt wanneer in de keuken en op de fiets</span>
            </a>
        </div>
    </main>
</x-site-layout>
