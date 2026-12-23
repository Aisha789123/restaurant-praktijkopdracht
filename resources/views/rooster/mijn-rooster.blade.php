<x-site-layout title="Mijn rooster">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-4xl mx-auto px-4 py-8">
            <h1 class="text-4xl sm:text-6xl font-black uppercase leading-none">Mijn rooster</h1>
            @include('rooster._nav')
        </div>
    </section>

    <main class="max-w-4xl mx-auto px-4 py-10 space-y-6">
        @if ($shifts->isEmpty())
            <p class="text-xl font-bold">Je hebt nog geen diensten. Het rooster staat hier zodra de eigenaar het heeft vastgesteld.</p>
        @else
            <ul class="space-y-3">
                @foreach ($shifts as $shift)
                    @php($date = \Carbon\CarbonImmutable::parse($shift->date))
                    <li class="bg-white border-4 border-black rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                        <p class="text-lg font-extrabold">{{ ucfirst($date->locale('nl')->translatedFormat('l j F')) }}</p>
                        @php($day = \App\Services\OpeningHours::day($date))
                        <span class="self-start sm:self-auto rounded-full px-3 py-1 text-sm font-black uppercase bg-green-700 text-white">
                            {{ $day['opens'] ? $day['opens']->format('H:i').' – '.$day['closes']->format('H:i') : 'Dienst' }}
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    </main>
</x-site-layout>
