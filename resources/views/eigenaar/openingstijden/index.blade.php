<x-site-layout title="Openingstijden">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-4xl mx-auto px-4 py-8">
            <a href="{{ route('eigenaar.dashboard') }}" class="font-bold underline">← Eigenaarsscherm</a>
            <h1 class="mt-2 text-4xl sm:text-6xl font-black uppercase leading-none">Openingstijden</h1>
        </div>
    </section>

    <main class="max-w-4xl mx-auto px-4 py-10 space-y-10">
        @if (session('status'))
            <p class="rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold">{{ session('error') }}</p>
        @endif
        @if ($fetchFailed)
            <p class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold">
                De feestdagen ophalen lukte nu niet. Probeer het later opnieuw met de knop onderaan. De rest van dit scherm werkt gewoon.
            </p>
        @endif

        <!-- 1. Gewone tijden per weekdag -->
        <section class="bg-white border-4 border-black rounded-2xl p-6 space-y-5">
            <h2 class="text-2xl font-black uppercase">Gewone tijden</h2>

            <!-- Alle fouten van de weektijden bij elkaar, met de naam van de dag erin -->
            @if ($errors->has('days.*'))
                <ul class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold list-disc list-inside">
                    @foreach ($errors->get('days.*') as $messages)
                        @foreach ($messages as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('eigenaar.openingstijden.week') }}" class="space-y-3">
                @csrf
                @method('PUT')

                @foreach (\App\Services\OpeningHours::WEEKDAYS as $day => $name)
                    @php
                        $row = $week->get($day);
                        // Na een fout: wat er net was ingevuld. Anders: wat bewaard is. Geen rij = dicht.
                        $closed = old('days') !== null ? (bool) old("days.{$day}.closed") : ($row === null || $row->opens_at === null);
                    @endphp

                    <!-- Op een telefoon onder elkaar, op een groot scherm naast elkaar -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 items-center gap-3 border-b-2 border-gray-200 pb-3">
                        <span class="col-span-2 sm:col-span-1 text-lg font-extrabold">{{ $name }}</span>

                        <label class="col-span-2 sm:col-span-1 inline-flex items-center gap-2 font-bold">
                            <input type="checkbox" name="days[{{ $day }}][closed]" value="1" @checked($closed)
                                class="w-6 h-6 rounded border-4 border-black text-green-700 focus:ring-green-700">
                            Dicht
                        </label>

                        <label class="block">
                            <span class="block text-sm font-bold">Open om</span>
                            <input type="time" name="days[{{ $day }}][opens]" aria-label="{{ $name }} open om"
                                value="{{ old("days.{$day}.opens", $row?->opens_at) }}"
                                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                        </label>
                        <label class="block">
                            <span class="block text-sm font-bold">Dicht om</span>
                            <input type="time" name="days[{{ $day }}][closes]" aria-label="{{ $name }} dicht om"
                                value="{{ old("days.{$day}.closes", $row?->closes_at) }}"
                                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                        </label>
                    </div>
                @endforeach

                <p class="text-sm font-semibold">Is de sluittijd vroeger dan de opentijd, bijvoorbeeld 16:00 tot 01:00? Dan sluit de zaak de volgende nacht.</p>

                <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                    Tijden opslaan
                </button>
            </form>
        </section>

        <!-- 2. Eén dag anders -->
        <section class="bg-white border-4 border-black rounded-2xl p-6 space-y-5">
            <h2 class="text-2xl font-black uppercase">Eén dag anders</h2>
            <p class="font-semibold">Andere tijden of dicht op één datum. Dit gaat voor een feestdag en voor de gewone tijden.</p>

            @if ($specialDays->isNotEmpty())
                <ul class="space-y-3">
                    @foreach ($specialDays as $specialDay)
                        <li class="border-4 border-black rounded-xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <p class="font-extrabold">{{ \Carbon\CarbonImmutable::parse($specialDay->date)->locale('nl')->translatedFormat('l j F Y') }}</p>
                                <p>
                                    <span class="font-bold">{{ $specialDay->isClosed() ? 'Dicht' : $specialDay->opens_at.' – '.$specialDay->closes_at }}</span>
                                    · {{ $specialDay->reason }}
                                </p>
                            </div>
                            <div class="flex gap-2">
                                <a href="{{ route('eigenaar.openingstijden.days.edit', $specialDay) }}" class="rounded-full border-4 border-black px-4 py-2 font-bold hover:bg-yellow-300">
                                    Aanpassen
                                </a>
                                <form method="POST" action="{{ route('eigenaar.openingstijden.days.destroy', $specialDay) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-full border-4 border-black bg-black text-yellow-400 px-4 py-2 font-bold hover:bg-gray-800">
                                        Weghalen
                                    </button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('eigenaar.openingstijden.days.store') }}" class="space-y-4 border-t-4 border-black pt-5">
                @csrf
                <h3 class="text-xl font-black">Dag toevoegen</h3>

                @include('eigenaar.openingstijden._dag-form', ['specialDay' => null])

                <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                    Dag toevoegen
                </button>
            </form>
        </section>

        <!-- 3. Feestdagen -->
        <section class="bg-white border-4 border-black rounded-2xl p-6 space-y-5">
            <h2 class="text-2xl font-black uppercase">Feestdagen</h2>
            <p class="font-semibold">Kies per feestdag: open met de gewone tijden van die weekdag, of dicht. Kies je niets, dan is de zaak die dag dicht.</p>

            @if ($holidays->isEmpty())
                <p class="font-bold">Er zijn nog geen feestdagen opgehaald.</p>
            @else
                <ul class="space-y-3">
                    @foreach ($holidays as $holiday)
                        <li class="border-4 rounded-xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 {{ $holiday->is_open === null ? 'border-red-700 bg-red-50' : 'border-black' }}">
                            <div>
                                <p class="font-extrabold">{{ $holiday->name }}</p>
                                <p>{{ \Carbon\CarbonImmutable::parse($holiday->date)->locale('nl')->translatedFormat('l j F Y') }}</p>
                                <p class="font-bold {{ $holiday->is_open === null ? 'text-red-700' : '' }}">
                                    @if ($holiday->is_open === null)
                                        Nog niet gekozen (dan dicht)
                                    @elseif ($holiday->is_open)
                                        Open met de gewone tijden
                                    @else
                                        Dicht
                                    @endif
                                </p>
                            </div>

                            <!-- Twee knoppen; de gekozen knop is gevuld -->
                            <div class="flex gap-2">
                                @foreach ([1 => 'Open', 0 => 'Dicht'] as $value => $label)
                                    @php($chosen = $holiday->is_open === (bool) $value)
                                    <form method="POST" action="{{ route('eigenaar.openingstijden.holidays.set', $holiday) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="is_open" value="{{ $value }}">
                                        <button type="submit" aria-pressed="{{ $chosen ? 'true' : 'false' }}"
                                            aria-label="{{ $holiday->name }}: {{ $label }}"
                                            class="rounded-full border-4 border-black px-5 py-2 font-bold {{ $chosen ? 'bg-black text-yellow-400' : 'hover:bg-yellow-300' }}">
                                            {{ $label }}
                                        </button>
                                    </form>
                                @endforeach
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('eigenaar.openingstijden.holidays.refresh') }}">
                @csrf
                <button type="submit" class="rounded-full border-4 border-black px-5 py-2 font-bold hover:bg-yellow-300">
                    Feestdagen opnieuw ophalen
                </button>
                <span class="block mt-1 text-sm font-semibold">Je keuzes blijven staan.</span>
            </form>
        </section>
    </main>
</x-site-layout>
