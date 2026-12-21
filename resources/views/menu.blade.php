<x-site-layout title="Menu">
    <!-- Grote titel met de naam van het restaurant -->
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-10 sm:py-14">
            <h1 class="text-5xl sm:text-7xl font-black uppercase leading-none">{{ config('app.name') }}</h1>
            <p class="mt-3 text-lg font-semibold">Kies je favoriet.</p>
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
                            <article class="bg-white border-4 border-black rounded-2xl overflow-hidden">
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
    </main>
</x-site-layout>
