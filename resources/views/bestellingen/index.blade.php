<x-site-layout title="Mijn bestellingen">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-8">
            <h1 class="text-4xl sm:text-6xl font-black uppercase leading-none">Mijn bestellingen</h1>
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10 space-y-4 [&>*]:max-w-3xl">
        @if ($orders->isEmpty())
            <div class="bg-white border-4 border-black rounded-2xl p-6 text-center">
                <p class="text-2xl font-black uppercase">Nog geen bestellingen</p>
                <a href="{{ route('menu') }}" class="mt-4 inline-block rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                    Naar het menu
                </a>
            </div>
        @else
            <ul class="space-y-4">
                @foreach ($orders as $order)
                    <li>
                        <!-- De hele kaart is een link naar de bestelling -->
                        <a href="{{ route('orders.show', $order) }}" class="block bg-white border-4 border-black rounded-2xl p-5 space-y-3 hover:bg-yellow-100">
                            <div class="flex flex-wrap items-baseline justify-between gap-2">
                                <span class="text-xl font-black">Bestelling #{{ $order->id }}</span>
                                <span class="font-semibold">{{ $order->created_at->timezone(config('bezorging.tijdzone'))->format('d-m-Y H:i') }}</span>
                            </div>
                            <x-order-status :order="$order" />
                            <p class="font-bold">Totaal {{ \App\Models\Dish::formatCents($order->total_cents) }}</p>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </main>
</x-site-layout>
