{{-- Knoppen voor medewerkers: naar het eigen scherm, beschikbaarheid en rooster --}}
<nav class="mt-4 flex flex-wrap gap-2 font-bold">
    <a href="{{ route('dashboard') }}" class="rounded-full border-4 border-black bg-white px-4 py-2 hover:bg-yellow-300">
        {{ auth()->user()->role === 'keuken' ? 'Keuken' : 'Bezorgen' }}
    </a>
    <a href="{{ route('rooster.beschikbaarheid') }}" class="rounded-full border-4 border-black px-4 py-2 {{ request()->routeIs('rooster.beschikbaarheid') ? 'bg-black text-yellow-400' : 'bg-white hover:bg-yellow-300' }}">
        Mijn beschikbaarheid
    </a>
    <a href="{{ route('rooster.mijn') }}" class="rounded-full border-4 border-black px-4 py-2 {{ request()->routeIs('rooster.mijn') ? 'bg-black text-yellow-400' : 'bg-white hover:bg-yellow-300' }}">
        Mijn rooster
    </a>
</nav>
