<x-site-layout title="Voorraad">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-4xl mx-auto px-4 py-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <a href="{{ route('eigenaar.dashboard') }}" class="font-bold underline">← Eigenaarsscherm</a>
                <h1 class="mt-2 text-4xl sm:text-6xl font-black uppercase leading-none">Voorraad</h1>
            </div>
            <a href="{{ route('eigenaar.voorraad.create') }}" class="self-start sm:self-auto rounded-full bg-green-700 text-white font-black px-5 py-3 hover:bg-green-600">
                + Nieuw ingrediënt
            </a>
        </div>
    </section>

    <main class="max-w-4xl mx-auto px-4 py-10 space-y-6">
        @if (session('status'))
            <p class="rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">{{ session('status') }}</p>
        @endif
        @error('amount')
            <p class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold">{{ $message }}</p>
        @enderror

        <p class="font-semibold">
            Wat op is of bijna op is, staat bovenaan. De voorraad gaat er pas af als een bestelling is bezorgd.
        </p>

        @if ($ingredients->isEmpty())
            <p class="text-xl font-bold">Er zijn nog geen ingrediënten.</p>
        @else
            <ul class="space-y-3">
                @foreach ($ingredients as $ingredient)
                    @php
                        // Kleur: rood als het op is, geel als het bijna op is
                        $color = $ingredient->isOut() ? 'border-red-700 bg-red-100' : ($ingredient->isLow() ? 'border-black bg-yellow-300' : 'border-black bg-white');
                    @endphp

                    <li class="border-4 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 {{ $color }}">
                        <div>
                            <p class="text-lg font-extrabold">
                                {{ $ingredient->name }}
                                @if ($ingredient->isOut())
                                    <span class="ml-1 rounded-full bg-red-700 text-white text-xs px-2 py-1 uppercase align-middle">Op</span>
                                @elseif ($ingredient->isLow())
                                    <span class="ml-1 rounded-full bg-black text-yellow-400 text-xs px-2 py-1 uppercase align-middle">Bijna op</span>
                                @endif
                            </p>
                            <p class="text-2xl font-black">{{ number_format($ingredient->stock, 0, ',', '.') }} {{ $ingredient->unit }}</p>
                            <p class="text-sm font-semibold">
                                Bijna op bij {{ number_format($ingredient->low_stock_threshold, 0, ',', '.') }} {{ $ingredient->unit }}
                                @if ($ingredient->barcode)
                                    · streepjescode {{ $ingredient->barcode }}
                                @endif
                            </p>
                        </div>

                        <!-- Levering: een aantal erbij optellen -->
                        <form method="POST" action="{{ route('eigenaar.voorraad.delivery', $ingredient) }}" class="flex items-end gap-2">
                            @csrf
                            <label class="block">
                                <span class="block text-sm font-bold">Levering ({{ $ingredient->unit }})</span>
                                <input type="number" name="amount" min="1" required inputmode="numeric"
                                    aria-label="Levering {{ $ingredient->name }} in {{ $ingredient->unit }}"
                                    class="w-32 rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                            </label>
                            <button type="submit" class="rounded-full bg-green-700 text-white font-black px-4 py-3 hover:bg-green-600">
                                Erbij
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </main>
</x-site-layout>
