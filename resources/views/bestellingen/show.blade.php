{{-- Vanzelf verversen elke 15 seconden, tot de bestelling bezorgd is --}}
<x-site-layout title="Bestelling #{{ $order->id }}" :refresh="in_array($order->status, ['bezorgd', 'geannuleerd']) ? null : 15">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-8">
            <a href="{{ route('orders.index') }}" class="font-bold underline">← Mijn bestellingen</a>
            <h1 class="mt-2 text-4xl sm:text-6xl font-black uppercase leading-none">Bestelling #{{ $order->id }}</h1>
            <p class="mt-2 font-semibold">Besteld om {{ $order->localTime('created_at') }}</p>
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10 space-y-6 [&>*]:max-w-3xl">
        @if (session('status'))
            <p class="rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">{{ session('status') }}</p>
        @endif

        <!-- De status, groot en duidelijk -->
        <div class="bg-white border-4 border-black rounded-2xl p-6 space-y-4">
            <p class="text-sm font-bold uppercase">Status</p>
            <p class="text-3xl sm:text-4xl font-black uppercase {{ $order->isCancelled() ? 'text-red-700' : 'text-green-800' }}">{{ $order->statusLabel() }}</p>
            <x-order-status :order="$order" />
            @if (! in_array($order->status, ['bezorgd', 'geannuleerd']))
                <p class="text-sm font-semibold">Deze pagina ververst zichzelf elke 15 seconden.</p>
            @endif
        </div>

        <!-- Wat er besteld is -->
        <div class="bg-white border-4 border-black rounded-2xl p-6 space-y-4">
            <h2 class="text-2xl font-black uppercase">Je bestelling</h2>

            <ul class="space-y-1">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-3">
                        <span>
                            {{ $item->quantity }} × {{ $item->dish_name }}
                            @if ($item->missingIngredients() !== [])
                                <span class="block text-sm font-bold text-red-700">zonder {{ implode(', ', $item->missingIngredients()) }}</span>
                            @endif
                        </span>
                        <span class="shrink-0 font-semibold">{{ \App\Models\Dish::formatCents($item->subtotalCents()) }}</span>
                    </li>
                @endforeach
            </ul>

            <dl class="border-t-4 border-black pt-4 space-y-2">
                <div class="flex justify-between gap-3">
                    <dt class="font-bold">Subtotaal</dt>
                    <dd class="font-bold">{{ \App\Models\Dish::formatCents($order->subtotal_cents) }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="font-bold">Bezorgkosten</dt>
                    <dd class="font-bold">{{ \App\Models\Dish::formatCents($order->delivery_fee_cents) }}</dd>
                </div>
                <div class="flex justify-between gap-3">
                    <dt class="font-bold">Adres</dt>
                    <dd class="text-right">{{ $order->address }}</dd>
                </div>
            </dl>

            <div class="bg-black text-yellow-400 rounded-2xl p-5 flex items-center justify-between">
                <span class="text-2xl font-black uppercase">Totaal</span>
                <span class="text-3xl font-black">{{ \App\Models\Dish::formatCents($order->total_cents) }}</span>
            </div>
            <p class="font-bold text-center">Je betaalt bij de bezorger.</p>
        </div>
    </main>
</x-site-layout>
