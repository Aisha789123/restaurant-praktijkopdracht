<x-site-layout title="Bezorger">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-10">
            <h1 class="text-4xl sm:text-6xl font-black uppercase leading-none">Hoi {{ auth()->user()->name }}</h1>
            <p class="mt-3 text-lg font-semibold">Dit is het scherm van de bezorger.</p>
        </div>
    </section>
</x-site-layout>
