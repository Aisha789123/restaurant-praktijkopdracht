{{-- Een foutpagina in de stijl van de site, met een knop terug --}}
@props(['code', 'title', 'message'])

<x-site-layout :title="$title">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-10">
            <p class="text-6xl sm:text-8xl font-black leading-none">{{ $code }}</p>
            <h1 class="mt-2 text-3xl sm:text-5xl font-black uppercase leading-none">{{ $title }}</h1>
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10 [&>*]:max-w-3xl">
        <div class="bg-white border-4 border-black rounded-2xl p-6 space-y-5">
            <p class="text-xl font-bold">{{ $message }}</p>

            <!-- Medewerkers gaan naar hun eigen scherm, gasten en klanten naar het menu -->
            @if (auth()->check() && auth()->user()->role !== 'klant')
                <a href="{{ route('dashboard') }}" class="inline-block rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                    Naar mijn scherm
                </a>
            @else
                <a href="{{ route('menu') }}" class="inline-block rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                    Naar het menu
                </a>
            @endif
        </div>
    </main>
</x-site-layout>
