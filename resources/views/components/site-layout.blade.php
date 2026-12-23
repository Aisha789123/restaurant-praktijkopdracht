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
        @php
            $role = auth()->user()?->role;

            // De links van de rol: [tekst, route, welke pagina's horen erbij]. Profiel en uitloggen staan apart.
            $cartLabel = '🛒 Winkelmand ('.\App\Services\Cart::count().')';
            $links = match ($role) {
                'eigenaar' => [
                    ['Overzicht', 'eigenaar.dashboard', 'eigenaar.dashboard'],
                    ['Gerechten', 'eigenaar.gerechten.index', 'eigenaar.gerechten.*'],
                    ['Voorraad', 'eigenaar.voorraad.index', 'eigenaar.voorraad.*'],
                    ['Bestellingen', 'eigenaar.bestellingen.index', 'eigenaar.bestellingen.*'],
                    ['Rooster', 'eigenaar.rooster.index', 'eigenaar.rooster.*'],
                    ['Openingstijden', 'eigenaar.openingstijden.index', 'eigenaar.openingstijden.*'],
                    ['Medewerkers', 'eigenaar.medewerkers.index', 'eigenaar.medewerkers.*'],
                    ['Menu bekijken', 'menu', 'menu'],
                ],
                'keuken' => [
                    ['Keuken', 'keuken.dashboard', 'keuken.*'],
                    ['Mijn beschikbaarheid', 'rooster.beschikbaarheid', 'rooster.beschikbaarheid*'],
                    ['Mijn rooster', 'rooster.mijn', 'rooster.mijn'],
                ],
                'bezorger' => [
                    ['Bezorgen', 'bezorger.dashboard', 'bezorger.*'],
                    ['Mijn beschikbaarheid', 'rooster.beschikbaarheid', 'rooster.beschikbaarheid*'],
                    ['Mijn rooster', 'rooster.mijn', 'rooster.mijn'],
                ],
                'klant' => [
                    ['Menu', 'menu', 'menu'],
                    [$cartLabel, 'cart.index', ['cart.*', 'checkout.*']],
                    ['Mijn bestellingen', 'orders.index', 'orders.*'],
                ],
                // Gast (niet ingelogd)
                default => [
                    ['Menu', 'menu', 'menu'],
                    [$cartLabel, 'cart.index', 'cart.*'],
                ],
            };

            // Het logo: gast en klant naar het menu, medewerkers naar hun eigen startscherm
            $home = match ($role) {
                'eigenaar' => route('eigenaar.dashboard'),
                'keuken' => route('keuken.dashboard'),
                'bezorger' => route('bezorger.dashboard'),
                default => route('menu'),
            };
        @endphp

        <!-- Vaste bovenbalk: zwart met gele tekst, blijft bovenaan staan bij scrollen -->
        <header x-data="{ open: false }" class="sticky top-0 z-40 bg-black text-yellow-400 border-b-4 border-yellow-400">
            <div class="max-w-6xl mx-auto px-4 py-3 space-y-3">
                <!-- Bovenste rij: logo links, op een groot scherm rechts naam, profiel en uitloggen op één regel -->
                <div class="flex items-center justify-between gap-4">
                    <a href="{{ $home }}" class="shrink-0 text-2xl sm:text-3xl font-black uppercase tracking-tight">
                        {{ config('app.name') }}
                    </a>

                    <div class="hidden lg:flex items-center gap-2 font-bold">
                        <x-site-account />
                    </div>

                    <!-- Alleen op een smal scherm: links open- en dichtklappen -->
                    <button type="button" x-on:click="open = ! open" x-bind:aria-expanded="open.toString()" aria-expanded="false" aria-controls="hoofdmenu"
                        class="lg:hidden shrink-0 rounded-full border-2 border-yellow-400 px-4 py-2 font-black hover:bg-yellow-400 hover:text-black">
                        Menu ☰
                    </button>
                </div>

                <!-- Tweede rij: alleen de links van de rol. Op een smal scherm dicht tot je op "Menu ☰" drukt. -->
                <nav id="hoofdmenu" aria-label="Hoofdmenu" x-bind:class="{ 'hidden': ! open }"
                    class="flex hidden lg:flex flex-col lg:flex-row lg:flex-wrap lg:items-center gap-2 font-bold">
                    @foreach ($links as [$label, $route, $active])
                        @if (request()->routeIs($active))
                            <!-- De pagina waar je nu bent: geel blok -->
                            <a href="{{ route($route) }}" aria-current="page" class="whitespace-nowrap rounded-full bg-yellow-400 text-black px-4 py-2 ring-2 ring-white">
                                {{ $label }}
                            </a>
                        @else
                            <a href="{{ route($route) }}" class="whitespace-nowrap rounded-full px-4 py-2 hover:bg-gray-800 hover:text-white">
                                {{ $label }}
                            </a>
                        @endif
                    @endforeach

                    <!-- Alleen op een smal scherm, onderaan het menu: naam, profiel en uitloggen -->
                    <div class="lg:hidden flex flex-col gap-2 border-t-2 border-gray-700 pt-3">
                        <x-site-account />
                    </div>
                </nav>
            </div>
        </header>

        {{ $slot }}
    </body>
</html>
