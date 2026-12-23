{{-- Rechts in de balk (of onderaan het mobiele menu): naam, profiel en uitloggen, of inloggen en registreren --}}
@auth
    <!-- Gewone tekst, geen link -->
    <span class="px-3 py-2 text-white">Hoi {{ auth()->user()->name }}</span>

    @if (request()->routeIs('profile.*'))
        <a href="{{ route('profile.edit') }}" aria-current="page" class="whitespace-nowrap rounded-full bg-yellow-400 text-black px-4 py-2 ring-2 ring-white">Profiel</a>
    @else
        <a href="{{ route('profile.edit') }}" class="whitespace-nowrap rounded-full px-4 py-2 hover:bg-gray-800 hover:text-white">Profiel</a>
    @endif

    <!-- Uitloggen moet met een POST-formulier (met csrf) -->
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="w-full lg:w-auto whitespace-nowrap rounded-full bg-yellow-400 text-black px-4 py-2 hover:bg-yellow-300">
            Uitloggen
        </button>
    </form>
@else
    @if (request()->routeIs('login'))
        <a href="{{ route('login') }}" aria-current="page" class="whitespace-nowrap rounded-full bg-yellow-400 text-black px-4 py-2 ring-2 ring-white">Inloggen</a>
    @else
        <a href="{{ route('login') }}" class="whitespace-nowrap rounded-full px-4 py-2 hover:bg-gray-800 hover:text-white">Inloggen</a>
    @endif

    @if (request()->routeIs('register'))
        <a href="{{ route('register') }}" aria-current="page" class="whitespace-nowrap rounded-full bg-green-700 text-white px-4 py-2 ring-2 ring-white">Registreren</a>
    @else
        <a href="{{ route('register') }}" class="whitespace-nowrap rounded-full bg-green-700 text-white px-4 py-2 hover:bg-green-600">Registreren</a>
    @endif
@endauth
