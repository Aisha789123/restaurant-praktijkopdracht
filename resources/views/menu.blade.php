<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Menu</title>

        <!-- Lettertype, ook in extra dik (800 en 900) voor de koppen -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,600,800,900&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-yellow-50 text-black">
        <!-- Bovenbalk: zwart met gele tekst -->
        <header class="bg-black text-yellow-400">
            <div class="max-w-6xl mx-auto px-4 py-4 flex items-center justify-between gap-4">
                <a href="{{ route('menu') }}" class="text-2xl sm:text-3xl font-black uppercase tracking-tight">
                    Menu
                </a>

                <nav class="flex items-center gap-3 text-sm sm:text-base font-bold">
                    @auth
                        <!-- Iemand is ingelogd -->
                        <span class="text-white">Hoi {{ auth()->user()->name }}</span>

                        <!-- Uitloggen moet met een POST-formulier (met csrf) -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-full bg-yellow-400 text-black px-4 py-2 hover:bg-yellow-300">
                                Uitloggen
                            </button>
                        </form>
                    @else
                        <!-- Een gast ziet inloggen en registreren -->
                        <a href="{{ route('login') }}" class="hover:text-white">Inloggen</a>
                        <a href="{{ route('register') }}" class="rounded-full bg-green-600 text-white px-4 py-2 hover:bg-green-500">
                            Registreren
                        </a>
                    @endauth
                </nav>
            </div>
        </header>

        <!-- Grote titel -->
        <section class="bg-yellow-400 border-b-8 border-black">
            <div class="max-w-6xl mx-auto px-4 py-10 sm:py-14">
                <h1 class="text-5xl sm:text-7xl font-black uppercase leading-none">Ons menu</h1>
                <p class="mt-3 text-lg font-semibold">Kies je favoriet uit onze groepen.</p>
            </div>
        </section>

        <main class="max-w-6xl mx-auto px-4 py-10 space-y-12">
            @foreach ($categories as $category)
                <!-- Een groep zonder gerechten die aan staan slaan we over -->
                @if ($category->dishes->isNotEmpty())
                    <section>
                        <h2 class="inline-block text-3xl sm:text-4xl font-black uppercase border-b-8 border-green-600 mb-6">
                            {{ $category->name }}
                        </h2>

                        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($category->dishes as $dish)
                                <article class="bg-white border-4 border-black rounded-2xl overflow-hidden">
                                    @if ($dish->image)
                                        <!-- Het plaatje van het gerecht -->
                                        <img src="{{ asset('storage/'.$dish->image) }}" alt="{{ $dish->name }}" class="w-full aspect-[4/3] object-cover">
                                    @else
                                        <!-- Geen plaatje: een nette placeholder -->
                                        <div class="w-full aspect-[4/3] bg-yellow-300 flex flex-col items-center justify-center text-black/70">
                                            <span class="text-5xl" aria-hidden="true">🍽️</span>
                                            <span class="mt-2 text-sm font-bold uppercase">Nog geen foto</span>
                                        </div>
                                    @endif

                                    <div class="p-4 flex items-start justify-between gap-3 border-t-4 border-black">
                                        <h3 class="text-xl font-extrabold">{{ $dish->name }}</h3>
                                        <span class="shrink-0 rounded-full bg-green-600 text-white font-black px-3 py-1">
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
    </body>
</html>
