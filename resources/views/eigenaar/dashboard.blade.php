<x-app-layout>
    <div class="p-8">
        <h1 class="text-2xl font-bold">Hoi {{ auth()->user()->name }}</h1>
        <p>Dit is het scherm van de eigenaar.</p>

        <!-- Link naar het menubeheer -->
        <a href="{{ route('eigenaar.gerechten.index') }}" class="mt-4 inline-block rounded-full bg-green-700 text-white font-bold px-5 py-3 hover:bg-green-600">
            Gerechten beheren
        </a>
    </div>
</x-app-layout>