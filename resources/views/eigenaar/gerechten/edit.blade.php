<x-site-layout title="Gerecht aanpassen">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-8">
            <a href="{{ route('eigenaar.gerechten.index') }}" class="font-bold underline">← Terug naar gerechten</a>
            <h1 class="mt-2 text-4xl sm:text-5xl font-black uppercase leading-none">{{ $dish->name }} aanpassen</h1>
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10 [&>*]:max-w-2xl">
        <!-- enctype is nodig om een foto mee te sturen -->
        <form method="POST" action="{{ route('eigenaar.gerechten.update', $dish) }}" enctype="multipart/form-data" class="bg-white border-4 border-black rounded-2xl p-6 space-y-5">
            @csrf
            <!-- Een HTML-formulier kent alleen POST, dus zo zeggen we dat het PUT is -->
            @method('PUT')

            @include('eigenaar.gerechten._form')

            <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                Wijzigingen opslaan
            </button>
        </form>

        <!-- Het recept: welke ingrediënten erin zitten, en hoeveel per portie -->
        <section id="recept" class="mt-8 bg-white border-4 border-black rounded-2xl p-6 space-y-5 scroll-mt-24 lg:scroll-mt-40">
            <h2 class="text-2xl font-black uppercase">Recept</h2>
            <p class="font-semibold">
                Hoeveel gaat er per portie in? En wat gebeurt er als een ingrediënt op is:
                is het <strong>hele gerecht uitverkocht</strong>, of gaat alleen <strong>dit ingrediënt eruit</strong>?
            </p>

            @if (session('status'))
                <p class="rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">{{ session('status') }}</p>
            @endif
            @foreach (['ingredient_id', 'quantity', 'when_out'] as $field)
                @error($field)
                    <p class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold">{{ $message }}</p>
                @enderror
            @endforeach

            @if ($dish->ingredients->isEmpty())
                <p class="font-bold">Er zitten nog geen ingrediënten in dit gerecht.</p>
            @else
                <ul class="space-y-3">
                    @foreach ($dish->ingredients as $ingredient)
                        <li class="border-4 border-black rounded-xl p-4 space-y-3">
                            <p class="text-lg font-extrabold">{{ $ingredient->name }}</p>

                            <!-- Hoeveelheid en keuze aanpassen -->
                            <form method="POST" action="{{ route('eigenaar.gerechten.ingredients.update', [$dish, $ingredient]) }}" class="flex flex-wrap items-end gap-3">
                                @csrf
                                @method('PUT')
                                <label class="block">
                                    <span class="block text-sm font-bold">Per portie ({{ $ingredient->unit }})</span>
                                    <input type="number" name="quantity" min="1" required value="{{ $ingredient->pivot->quantity }}"
                                        aria-label="{{ $ingredient->name }}: hoeveelheid per portie"
                                        class="w-28 rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                                </label>
                                <label class="block">
                                    <span class="block text-sm font-bold">Als het op is</span>
                                    <select name="when_out" aria-label="{{ $ingredient->name }}: als het op is"
                                        class="rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                                        <option value="gerecht" @selected($ingredient->pivot->when_out === 'gerecht')>Hele gerecht uitverkocht</option>
                                        <option value="ingredient" @selected($ingredient->pivot->when_out === 'ingredient')>Alleen dit ingrediënt eruit</option>
                                    </select>
                                </label>
                                <button type="submit" class="rounded-full border-4 border-black px-4 py-2 font-bold hover:bg-yellow-300">
                                    Opslaan
                                </button>
                            </form>

                            <form method="POST" action="{{ route('eigenaar.gerechten.ingredients.destroy', [$dish, $ingredient]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-full border-4 border-black bg-black text-yellow-400 px-4 py-2 font-bold hover:bg-gray-800">
                                    Weghalen
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif

            <!-- Ingrediënt toevoegen -->
            <form method="POST" action="{{ route('eigenaar.gerechten.ingredients.store', $dish) }}" class="border-t-4 border-black pt-5 space-y-4">
                @csrf
                <h3 class="text-xl font-black">Ingrediënt toevoegen</h3>

                @if ($ingredients->isEmpty())
                    <p class="font-bold">Er zijn nog geen ingrediënten. <a href="{{ route('eigenaar.voorraad.create') }}" class="underline">Maak eerst een ingrediënt aan.</a></p>
                @else
                    <div class="grid gap-4 sm:grid-cols-3">
                        <label class="block">
                            <span class="block font-extrabold mb-1">Ingrediënt</span>
                            <select name="ingredient_id" required class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                                <option value="">Kies</option>
                                @foreach ($ingredients as $option)
                                    <option value="{{ $option->id }}" @selected(old('ingredient_id') == $option->id)>{{ $option->name }} ({{ $option->unit }})</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="block">
                            <span class="block font-extrabold mb-1">Per portie</span>
                            <input type="number" name="quantity" min="1" required value="{{ old('quantity') }}" placeholder="bv. 50"
                                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                        </label>
                        <label class="block">
                            <span class="block font-extrabold mb-1">Als het op is</span>
                            <select name="when_out" class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                                <option value="gerecht">Hele gerecht uitverkocht</option>
                                <option value="ingredient" @selected(old('when_out') === 'ingredient')>Alleen dit ingrediënt eruit</option>
                            </select>
                        </label>
                    </div>

                    <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                        Toevoegen
                    </button>
                @endif
            </form>
        </section>
    </main>
</x-site-layout>
