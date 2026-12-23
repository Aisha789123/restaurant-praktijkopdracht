{{-- Het bezorgerscherm ververst zichzelf elke 15 seconden --}}
<x-site-layout title="Bezorger" refresh="15">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-8">
            <h1 class="text-4xl sm:text-6xl font-black uppercase leading-none">Bezorgen</h1>
            <p class="mt-2 font-semibold">Ververst elke 15 seconden.</p>
            @include('rooster._nav')
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10 space-y-6">
        @if (session('status'))
            <p class="rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold">{{ session('error') }}</p>
        @endif

        <!-- Net geannuleerd door de eigenaar: niet (meer) bezorgen -->
        @foreach ($cancelled as $order)
            <div role="alert" class="rounded-2xl border-4 border-red-700 bg-red-100 p-4">
                <p class="text-2xl font-black">#{{ $order->id }} is geannuleerd</p>
                <p class="font-bold">Niet (meer) bezorgen. {{ $order->courier_id ? 'Neem de bestelling mee terug naar het restaurant.' : '' }}</p>
            </div>
        @endforeach

        @if ($orders->isEmpty())
            <p class="text-2xl font-black uppercase">Niets om te bezorgen. 🚲</p>
        @else
            <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($orders as $order)
                    <article class="bg-white border-4 border-black rounded-2xl p-5 flex flex-col gap-4">
                        <div class="flex items-baseline justify-between gap-2">
                            <h2 class="text-3xl font-black">#{{ $order->id }}</h2>
                            <span class="rounded-full px-3 py-1 text-sm font-black uppercase {{ $order->status === 'klaar' ? 'bg-yellow-400' : 'bg-green-700 text-white' }}">
                                {{ $order->statusLabel() }}
                            </span>
                        </div>

                        <!-- Naam en adres van de klant -->
                        <div>
                            <p class="text-xl font-extrabold">{{ $order->customer_name }}</p>
                            <p class="text-lg">{{ $order->address }}</p>
                            <p class="text-sm font-semibold">{{ number_format($order->distance_meters / 1000, 1, ',', '.') }} km fietsen</p>
                        </div>

                        <ul class="space-y-1">
                            @foreach ($order->items as $item)
                                <li>
                                    <span class="font-black">{{ $item->quantity }}×</span> {{ $item->dish_name }}
                                    <!-- Ingrediënten die op waren: niet gebruiken -->
                                    @if ($item->missingIngredients() !== [])
                                        <span class="block text-base font-black text-red-700 uppercase">zonder {{ implode(', ', $item->missingIngredients()) }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>

                        <!-- Wat de klant aan de deur betaalt -->
                        <div class="bg-black text-yellow-400 rounded-xl px-4 py-3 flex items-center justify-between">
                            <span class="font-black uppercase">Klant betaalt</span>
                            <span class="text-2xl font-black">{{ \App\Models\Dish::formatCents($order->total_cents) }}</span>
                        </div>

                        <!-- Eén grote knop: de volgende stap -->
                        @if ($order->status === 'klaar')
                            <form method="POST" action="{{ route('bezorger.pickup', $order) }}" class="mt-auto">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="w-full rounded-2xl bg-black text-yellow-400 text-2xl font-black uppercase px-4 py-5 hover:bg-gray-800">
                                    Neem mee
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('bezorger.deliver', $order) }}" class="mt-auto">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="w-full rounded-2xl bg-green-700 text-white text-2xl font-black uppercase px-4 py-5 hover:bg-green-600">
                                    Bezorgd
                                </button>
                            </form>
                        @endif
                    </article>
                @endforeach
            </div>
        @endif
    </main>
</x-site-layout>
