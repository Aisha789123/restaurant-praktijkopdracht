<x-site-layout title="Eigenaar">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-10">
            <h1 class="text-4xl sm:text-6xl font-black uppercase leading-none">Hoi {{ auth()->user()->name }}</h1>
            <p class="mt-3 text-lg font-semibold">Dit is het scherm van de eigenaar.</p>
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10">
        <!-- Twee grote knoppen: onder elkaar op mobiel, naast elkaar op een groter scherm -->
        <div class="grid gap-4 sm:grid-cols-2">
            <a href="{{ route('eigenaar.gerechten.index') }}" class="block rounded-2xl border-4 border-black bg-green-700 text-white p-6 hover:bg-green-600">
                <span class="block text-3xl font-black uppercase">Gerechten</span>
                <span class="block mt-1 font-semibold">Menu aanpassen, gerechten aan of uit zetten</span>
            </a>
            <a href="{{ route('eigenaar.medewerkers.index') }}" class="block rounded-2xl border-4 border-black bg-black text-yellow-400 p-6 hover:bg-gray-800">
                <span class="block text-3xl font-black uppercase">Medewerkers</span>
                <span class="block mt-1 font-semibold text-white">Accounts voor keuken en bezorgers</span>
            </a>
        </div>
    </main>
</x-site-layout>
