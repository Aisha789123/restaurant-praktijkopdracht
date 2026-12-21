<x-site-layout title="Medewerkers">
    <!-- Titel met knop voor een nieuwe medewerker -->
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-8 flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4">
            <div>
                <a href="{{ route('eigenaar.dashboard') }}" class="font-bold underline">← Eigenaarsscherm</a>
                <h1 class="mt-2 text-4xl sm:text-6xl font-black uppercase leading-none">Medewerkers</h1>
            </div>
            <a href="{{ route('eigenaar.medewerkers.create') }}" class="self-start sm:self-auto rounded-full bg-green-700 text-white font-black px-5 py-3 hover:bg-green-600">
                + Nieuwe medewerker
            </a>
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10 space-y-6">
        <!-- Melding na het toevoegen -->
        @if (session('status'))
            <p class="rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">{{ session('status') }}</p>
        @endif

        @if ($staff->isEmpty())
            <p class="text-xl font-bold">Er zijn nog geen medewerkers.</p>
        @else
            <ul class="space-y-3">
                @foreach ($staff as $user)
                    <li class="bg-white border-4 border-black rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <div class="min-w-0">
                            <p class="text-lg font-extrabold">{{ $user->name }}</p>
                            <!-- break-all: een lang e-mailadres past ook op een smal scherm -->
                            <p class="break-all">{{ $user->email }}</p>
                        </div>
                        <span class="self-start sm:self-auto rounded-full px-3 py-1 text-sm font-black uppercase {{ $user->role === 'keuken' ? 'bg-yellow-400 text-black' : 'bg-green-700 text-white' }}">
                            {{ $user->role }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </main>
</x-site-layout>
