<x-site-layout title="Nieuw gerecht">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-8">
            <a href="{{ route('eigenaar.gerechten.index') }}" class="font-bold underline">← Terug naar gerechten</a>
            <h1 class="mt-2 text-4xl sm:text-5xl font-black uppercase leading-none">Nieuw gerecht</h1>
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10 [&>*]:max-w-2xl">
        <!-- enctype is nodig om een foto mee te sturen -->
        <form method="POST" action="{{ route('eigenaar.gerechten.store') }}" enctype="multipart/form-data" class="bg-white border-4 border-black rounded-2xl p-6 space-y-5">
            @csrf

            @include('eigenaar.gerechten._form')

            <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                Opslaan
            </button>
        </form>
    </main>
</x-site-layout>
