{{-- De opmaak voor het menu en de beheerpagina's (werkt ook zonder inloggen) --}}
@props(['title' => null, 'refresh' => null])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <!-- Paginatitel, met de naam van het restaurant erachter -->
        <title>{{ $title ? $title.' - ' : '' }}{{ config('app.name') }}</title>

        @if ($refresh)
            <!-- Ververs deze pagina vanzelf na zoveel seconden (zonder JavaScript) -->
            <meta http-equiv="refresh" content="{{ $refresh }}">
        @endif

        <!-- Lettertype, ook in extra dik (800 en 900) voor de koppen -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,600,800,900&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-yellow-50 text-black">
        <!-- Bovenbalk: zwart met gele tekst -->
        <header class="bg-black text-yellow-400">
            <!-- flex-wrap: op een smal scherm gaan de links netjes naar een nieuwe regel -->
            <div class="max-w-6xl mx-auto px-4 py-4 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                <a href="{{ route('menu') }}" class="text-2xl sm:text-3xl font-black uppercase tracking-tight">
                    {{ config('app.name') }}
                </a>

                <nav class="flex flex-wrap items-center gap-3 text-sm sm:text-base font-bold">
                    <!-- Winkelmand met aantal: alleen voor gasten en klanten -->
                    @if (\App\Services\Cart::canUse())
                        <a href="{{ route('cart.index') }}" class="rounded-full border-2 border-yellow-400 px-3 py-1 hover:bg-yellow-400 hover:text-black">
                            🛒 Winkelmand ({{ \App\Services\Cart::count() }})
                        </a>
                    @endif

                    @auth
                        <!-- Iemand is ingelogd -->
                        <!-- Via /dashboard kom je op je eigen scherm (klant gaat naar het menu) -->
                        <a href="{{ route('dashboard') }}" class="text-white underline decoration-yellow-400 decoration-2 underline-offset-4 hover:text-yellow-300">
                            Hoi {{ auth()->user()->name }}
                        </a>

                        @if (auth()->user()->role === 'klant')
                            <a href="{{ route('orders.index') }}" class="hover:text-white">Mijn bestellingen</a>
                        @endif

                        <a href="{{ route('profile.edit') }}" class="hover:text-white">Profiel</a>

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
                        <a href="{{ route('register') }}" class="rounded-full bg-green-700 text-white px-4 py-2 hover:bg-green-600">
                            Registreren
                        </a>
                    @endauth
                </nav>
            </div>
        </header>

        {{ $slot }}
    </body>
</html>
