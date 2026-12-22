<x-site-layout title="Bestellingen" refresh="30">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-4xl mx-auto px-4 py-8">
            <a href="{{ route('eigenaar.dashboard') }}" class="font-bold underline">← Eigenaarsscherm</a>
            <h1 class="mt-2 text-4xl sm:text-6xl font-black uppercase leading-none">Bestellingen</h1>
            <p class="mt-2 font-semibold">Bestellingen die nog bezig zijn, oudste eerst.</p>
        </div>
    </section>

    <main class="max-w-4xl mx-auto px-4 py-10 space-y-6">
        @if (session('status'))
            <p class="rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold">{{ session('error') }}</p>
        @endif

        @if ($orders->isEmpty())
            <p class="text-xl font-bold">Er zijn geen open bestellingen.</p>
        @else
            <ul class="space-y-3">
                @foreach ($orders as $order)
                    <li class="bg-white border-4 border-black rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <p class="text-xl font-black">#{{ $order->id }} · {{ $order->customer_name }}</p>
                            <p class="font-semibold">
                                {{ $order->localTime('created_at') }} · {{ $order->statusLabel() }} · {{ \App\Models\Dish::formatCents($order->total_cents) }}
                            </p>
                            <p class="text-sm">
                                {{ $order->items->map(fn ($item) => $item->quantity.'× '.$item->dish_name)->implode(', ') }}
                            </p>
                        </div>

                        <!-- Annuleren: de voorraad verandert niet, die gaat er pas bij bezorgen af -->
                        <form method="POST" action="{{ route('eigenaar.bestellingen.cancel', $order) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" aria-label="Bestelling {{ $order->id }} annuleren"
                                class="rounded-full border-4 border-red-700 bg-red-700 text-white font-black px-5 py-2 hover:bg-red-600">
                                Annuleren
                            </button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif
    </main>
</x-site-layout>
