<x-site-layout title="Menu">
    <!-- Grote titel met de naam van het restaurant -->
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-10 sm:py-14">
            <h1 class="text-5xl sm:text-7xl font-black uppercase leading-none">{{ config('app.name') }}</h1>
            <p class="mt-3 text-lg font-semibold">Kies je favoriet.</p>
            <!-- Open of dicht, met de reden als die er is -->
            <x-opening-status class="mt-4 max-w-md" />
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10 space-y-12">
        @foreach ($categories as $category)
            <!-- Een groep zonder gerechten die aan staan slaan we over -->
            @if ($category->dishes->isNotEmpty())
                <section>
                    <h2 class="inline-block text-3xl sm:text-4xl font-black uppercase border-b-8 border-green-700 mb-6">
                        {{ $category->name }}
                    </h2>

                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($category->dishes as $dish)
                            {{-- Het id zorgt dat je na "In winkelmand" weer bij dit gerecht uitkomt --}}
                            <article id="gerecht-{{ $dish->id }}" class="scroll-mt-24 lg:scroll-mt-40 bg-white border-4 border-black rounded-2xl overflow-hidden flex flex-col">
                                @if ($dish->imageUrl())
                                    <!-- Het plaatje van het gerecht -->
                                    <img src="{{ $dish->imageUrl() }}" alt="{{ $dish->name }}" class="w-full aspect-[4/3] object-cover">
                                @else
                                    <!-- Geen plaatje: een nette placeholder -->
                                    <div class="w-full aspect-[4/3] bg-yellow-300 flex flex-col items-center justify-center text-black/70">
                                        <span class="text-5xl" aria-hidden="true">🍽️</span>
                                        <span class="mt-2 text-sm font-bold uppercase">Nog geen foto</span>
                                    </div>
                                @endif

                                <div class="p-4 flex items-start justify-between gap-3 border-t-4 border-black">
                                    <h3 class="text-xl font-extrabold">{{ $dish->name }}</h3>
                                    <span class="shrink-0 rounded-full bg-green-700 text-white font-black px-3 py-1">
                                        {{ $dish->formattedPrice() }}
                                    </span>
                                </div>

                                <!-- Valt er een ingrediënt weg? Bijvoorbeeld "Pasta Carbonara, room uitverkocht" -->
                                @if ($stock[$dish->id]['missing'] !== [] && ! $stock[$dish->id]['sold_out'])
                                    <p class="mx-4 mb-3 rounded-xl bg-yellow-300 px-3 py-2 text-sm font-bold">
                                        {{ $dish->name }}, {{ implode(', ', $stock[$dish->id]['missing']) }} uitverkocht
                                    </p>
                                @endif

                                @if ($stock[$dish->id]['sold_out'])
                                    <!-- Uitverkocht: geen knop, je kunt het niet bestellen -->
                                    <p class="mx-4 mb-4 mt-auto rounded-full bg-gray-300 text-center font-black uppercase px-4 py-3">
                                        Uitverkocht
                                    </p>
                                @elseif (\App\Services\Cart::canUse())
                                    <!-- Knop voor de winkelmand: alleen voor gasten en klanten -->
                                    <!-- mt-auto: de knop staat altijd onderaan, ook als de naam twee regels is -->
                                    <form method="POST" action="{{ route('cart.add') }}" class="px-4 pb-4 mt-auto">
                                        @csrf
                                        <input type="hidden" name="dish_id" value="{{ $dish->id }}">
                                        <button type="submit" class="w-full rounded-full bg-black text-yellow-400 font-black uppercase px-4 py-3 hover:bg-gray-800">
                                            + In winkelmand
                                        </button>
                                    </form>
                                @endif
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        @endforeach

        <!-- Als er helemaal niets op het menu staat -->
        @if ($categories->every(fn ($category) => $category->dishes->isEmpty()))
            <p class="text-xl font-bold">Er staat nog niets op het menu.</p>
        @endif

        <!-- De tijden van deze week, onderaan het menu -->
        <x-opening-week class="max-w-md" />
    </main>

    {{-- Melding onderin beeld na "In winkelmand", zodat je hem ook ziet als je ver naar beneden bent gescrold --}}
    <!-- cart_status is een eigen naam, zodat meldingen van andere pagina's hier niet verschijnen -->
    @if (session('cart_status') || $errors->any())
        <div class="fixed bottom-4 inset-x-4 sm:left-auto sm:right-4 sm:w-96 z-10 rounded-2xl border-4 border-black bg-white p-4 shadow-lg">
            <p class="font-bold {{ $errors->any() ? 'text-red-700' : '' }}">{{ session('cart_status') ?? $errors->first() }}</p>
            @if (session('cart_status'))
                <a href="{{ route('cart.index') }}" class="mt-2 inline-block rounded-full bg-green-700 text-white font-black px-4 py-2 hover:bg-green-600">
                    Bekijk winkelmand
                </a>
            @endif
        </div>
    @endif
</x-site-layout>
