<x-site-layout title="Gerechten beheren">
    <!-- Titel met knop voor een nieuw gerecht -->
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <a href="{{ route('eigenaar.dashboard') }}" class="font-bold underline">← Eigenaarsscherm</a>
                <h1 class="mt-2 text-4xl sm:text-6xl font-black uppercase leading-none">Gerechten</h1>
            </div>
            <a href="{{ route('eigenaar.gerechten.create') }}" class="self-start sm:self-auto rounded-full bg-green-700 text-white font-black px-5 py-3 hover:bg-green-600">
                + Nieuw gerecht
            </a>
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10 space-y-12">
        <!-- Melding na opslaan of aan/uit zetten -->
        @if (session('status'))
            <p class="rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">{{ session('status') }}</p>
        @endif

        @foreach ($categories as $category)
            <section>
                <h2 class="inline-block text-3xl font-black uppercase border-b-8 border-green-700 mb-4">
                    {{ $category->name }}
                </h2>

                @if ($category->dishes->isEmpty())
                    <p class="font-semibold">Nog geen gerechten in deze groep.</p>
                @else
                    <ul class="space-y-3">
                        @foreach ($category->dishes as $dish)
                            <!-- Een gerecht dat uit staat is wat lichter -->
                            <li class="bg-white border-4 border-black rounded-2xl p-3 flex flex-col sm:flex-row sm:items-center gap-3 {{ $dish->is_available ? '' : 'opacity-60' }}">
                                <div class="flex items-center gap-3 flex-1 min-w-0">
                                    @if ($dish->imageUrl())
                                        <img src="{{ $dish->imageUrl() }}" alt="{{ $dish->name }}" class="w-16 h-16 rounded-xl object-cover shrink-0">
                                    @else
                                        <div class="w-16 h-16 rounded-xl bg-yellow-300 flex items-center justify-center text-2xl shrink-0" aria-hidden="true">🍽️</div>
                                    @endif

                                    <div class="min-w-0">
                                        <p class="text-lg font-extrabold truncate">{{ $dish->name }}</p>
                                        <p class="font-bold">
                                            {{ $dish->formattedPrice() }}
                                            @if ($dish->is_available)
                                                <span class="ml-2 rounded-full bg-green-700 text-white text-xs px-2 py-1 uppercase">Aan</span>
                                            @else
                                                <span class="ml-2 rounded-full bg-black text-white text-xs px-2 py-1 uppercase">Uit</span>
                                            @endif
                                        </p>
                                    </div>
                                </div>

                                <div class="flex gap-2">
                                    <a href="{{ route('eigenaar.gerechten.edit', $dish) }}" class="rounded-full border-4 border-black px-4 py-2 font-bold hover:bg-yellow-300">
                                        Aanpassen
                                    </a>

                                    <!-- Aan/uit gaat met een formulier, zodat het niet per ongeluk via een link gebeurt -->
                                    <form method="POST" action="{{ route('eigenaar.gerechten.toggle', $dish) }}">
                                        @csrf
                                        @method('PATCH')
                                        <!-- Zelfde dikke rand als Aanpassen, zodat beide knoppen even hoog zijn -->
                                        <button type="submit" class="rounded-full border-4 border-black bg-black text-yellow-400 px-4 py-2 font-bold hover:bg-gray-800">
                                            {{ $dish->is_available ? 'Zet uit' : 'Zet aan' }}
                                        </button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </main>
</x-site-layout>
