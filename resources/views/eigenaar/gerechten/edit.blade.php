<x-site-layout title="Gerecht aanpassen">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-2xl mx-auto px-4 py-8">
            <a href="{{ route('eigenaar.gerechten.index') }}" class="font-bold underline">← Terug naar gerechten</a>
            <h1 class="mt-2 text-4xl sm:text-5xl font-black uppercase leading-none">{{ $dish->name }} aanpassen</h1>
        </div>
    </section>

    <main class="max-w-2xl mx-auto px-4 py-10">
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
    </main>
</x-site-layout>
