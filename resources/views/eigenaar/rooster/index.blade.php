<x-site-layout title="Rooster">
    @php
        $weekKey = $monday->format('Y-m-d');
        $max = config('rooster.max_diensten_per_week');
    @endphp

    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-8 space-y-4">
            <a href="{{ route('eigenaar.dashboard') }}" class="font-bold underline">← Eigenaarsscherm</a>
            <h1 class="text-4xl sm:text-6xl font-black uppercase leading-none">Rooster</h1>

            <!-- Kies een week -->
            <div class="flex flex-wrap items-center gap-2 font-bold">
                <a href="{{ route('eigenaar.rooster.index', ['week' => $monday->subWeek()->format('Y-m-d')]) }}" class="rounded-full border-4 border-black bg-white px-4 py-2 hover:bg-yellow-300">← Vorige week</a>
                <span class="px-2 text-lg">
                    {{ $monday->locale('nl')->translatedFormat('j F') }} – {{ $monday->addDays(6)->locale('nl')->translatedFormat('j F Y') }}
                </span>
                <a href="{{ route('eigenaar.rooster.index', ['week' => $monday->addWeek()->format('Y-m-d')]) }}" class="rounded-full border-4 border-black bg-white px-4 py-2 hover:bg-yellow-300">Volgende week →</a>
            </div>

            <!-- Concept of vastgesteld, en de twee grote knoppen -->
            <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                @if ($week?->isPublished())
                    <span class="self-start rounded-full bg-green-700 text-white px-4 py-2 font-black uppercase">
                        Vastgesteld op {{ $week->published_at->timezone(config('openingstijden.tijdzone'))->format('d-m H:i') }}
                    </span>
                @else
                    <span class="self-start rounded-full bg-white border-4 border-black px-4 py-1 font-black uppercase">Concept: medewerkers zien dit nog niet</span>
                @endif

                <form method="POST" action="{{ route('eigenaar.rooster.propose') }}">
                    @csrf
                    <input type="hidden" name="week" value="{{ $weekKey }}">
                    <button type="submit" class="w-full sm:w-auto rounded-full bg-black text-yellow-400 font-black px-6 py-3 hover:bg-gray-800">
                        Maak voorstel
                    </button>
                </form>
                <form method="POST" action="{{ route('eigenaar.rooster.publish') }}">
                    @csrf
                    <input type="hidden" name="week" value="{{ $weekKey }}">
                    <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                        Rooster vaststellen
                    </button>
                </form>
            </div>
            <p class="text-sm font-semibold">"Maak voorstel" vervangt het rooster van deze week en maakt er weer een concept van.</p>
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10 space-y-10">
        @if (session('status'))
            <p class="rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold">{{ session('error') }}</p>
        @endif
        @if ($errors->any())
            <ul class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold list-disc list-inside">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif

        <!-- 1. Per dag: hoeveel nodig en wie er staat -->
        <section class="space-y-4">
            <h2 class="text-2xl font-black uppercase">Per dag</h2>

            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($dates as $date)
                    @php
                        $day = \Carbon\CarbonImmutable::parse($date);
                        $need = $needs[$date];
                        $planned = $shiftsByDate->get($date, collect());
                    @endphp

                    <article class="bg-white border-4 border-black rounded-2xl p-5 space-y-4 {{ $need['open'] ? '' : 'opacity-75' }}">
                        <div class="flex items-baseline justify-between gap-2">
                            <h3 class="text-xl font-black">{{ ucfirst($day->locale('nl')->translatedFormat('l j F')) }}</h3>
                            @unless ($need['open'])
                                <span class="rounded-full bg-black text-yellow-400 px-3 py-1 text-sm font-black uppercase">Dicht</span>
                            @endunless
                        </div>

                        @if ($need['open'])
                            <p class="text-sm font-semibold">
                                Gemiddeld {{ number_format($calculated[$date]['average'], 1, ',', '.') }} bezorgde bestellingen.
                                Berekend: {{ $calculated[$date]['bezorger'] }} bezorger(s), {{ $calculated[$date]['keuken'] }} kok(s).
                            </p>

                            <!-- Aantal nodig met de hand aanpassen. Leeg veld = de berekening (staat er lichtgrijs in). -->
                            <form method="POST" action="{{ route('eigenaar.rooster.need', $date) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                @method('PUT')
                                <label class="block">
                                    <span class="block text-sm font-bold">Bezorgers nodig</span>
                                    <input type="number" name="couriers_needed" min="0" max="50" value="{{ $need['manual']['bezorger'] ? $need['bezorger'] : '' }}" placeholder="{{ $calculated[$date]['bezorger'] }}"
                                        class="w-24 rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                                </label>
                                <label class="block">
                                    <span class="block text-sm font-bold">Koks nodig</span>
                                    <input type="number" name="cooks_needed" min="0" max="50" value="{{ $need['manual']['keuken'] ? $need['keuken'] : '' }}" placeholder="{{ $calculated[$date]['keuken'] }}"
                                        class="w-24 rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                                </label>
                                <button type="submit" class="rounded-full border-4 border-black px-4 py-2 font-bold hover:bg-yellow-300">Aanpassen</button>
                            </form>
                            @if ($need['manual']['bezorger'] || $need['manual']['keuken'])
                                <form method="POST" action="{{ route('eigenaar.rooster.need', $date) }}">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="text-sm font-bold underline">Met de hand aangepast. Terug naar de berekening</button>
                                </form>
                            @endif

                            @foreach (\App\Services\Roster::ROLES as $role => $words)
                                @php
                                    $roleShifts = $planned->filter(fn ($shift) => $shift->user->role === $role);
                                    $shortage = \App\Services\Roster::shortage($role, $need[$role], $roleShifts->count());
                                    $surplus = \App\Services\Roster::surplus($role, $need[$role], $roleShifts->count());
                                    // Wie kan nog worden toegevoegd? Alleen wie die dag kan en er nog niet staat.
                                    $addable = $roles[$role]['staff']->filter(fn ($user) => ($canWork[$user->id][$date] ?? false) && ! $roleShifts->contains('user_id', $user->id));
                                @endphp

                                <div class="border-t-2 border-gray-200 pt-3 space-y-2">
                                    <p class="font-black uppercase">{{ $words['title'] }}: {{ $roleShifts->count() }} van {{ $need[$role] }}</p>

                                    @if ($shortage)
                                        <p class="rounded-xl bg-red-100 border-4 border-red-700 px-3 py-1 font-black text-red-700">{{ $shortage }}</p>
                                    @endif
                                    <!-- Mag wel (de eigenaar beslist), maar laat het duidelijk zien -->
                                    @if ($surplus)
                                        <p class="rounded-xl bg-orange-100 border-4 border-orange-500 px-3 py-1 font-black text-orange-800">{{ $surplus }}</p>
                                    @endif

                                    <ul class="space-y-1">
                                        @foreach ($roleShifts as $shift)
                                            <li class="flex items-center justify-between gap-2">
                                                <span class="font-bold">
                                                    {{ $shift->user->name }}
                                                    @unless ($canWork[$shift->user_id][$date] ?? false)
                                                        <span class="text-red-700">(kan niet meer)</span>
                                                    @endunless
                                                    @if ($shiftCount->get($shift->user_id, 0) > $max)
                                                        <span class="block text-sm text-orange-700">⚠ {{ $shiftCount->get($shift->user_id) }} van max {{ $max }} diensten</span>
                                                    @endif
                                                </span>
                                                <form method="POST" action="{{ route('eigenaar.rooster.shifts.destroy', $shift) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="rounded-full border-2 border-black px-3 py-1 text-sm font-bold hover:bg-yellow-300" aria-label="{{ $shift->user->name }} weghalen">Weghalen</button>
                                                </form>
                                            </li>
                                        @endforeach
                                    </ul>

                                    @if ($addable->isNotEmpty())
                                        <form method="POST" action="{{ route('eigenaar.rooster.shifts.store') }}" class="flex gap-2">
                                            @csrf
                                            <input type="hidden" name="date" value="{{ $date }}">
                                            <select name="user_id" aria-label="{{ $words['title'] }} toevoegen" class="min-w-0 flex-1 rounded-xl border-4 border-black text-sm focus:border-green-700 focus:ring-green-700">
                                                @foreach ($addable as $user)
                                                    <option value="{{ $user->id }}">{{ $user->name }} ({{ $shiftCount->get($user->id, 0) }}/{{ $max }}){{ $shiftCount->get($user->id, 0) >= $max ? ' (max bereikt)' : '' }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit" class="rounded-full bg-green-700 text-white px-3 py-1 text-sm font-bold hover:bg-green-600">+ Toevoegen</button>
                                        </form>
                                    @endif
                                </div>
                            @endforeach
                        @else
                            <p class="font-semibold">De zaak is dicht. Er is niemand nodig.</p>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>

        <!-- 2. Per persoon: wanneer kan iemand, nooit-dagen en snelheid -->
        @foreach (\App\Services\Roster::ROLES as $role => $words)
            <section class="space-y-4">
                <h2 class="text-2xl font-black uppercase">Wie kan er? {{ $words['title'] }}</h2>

                @if ($roles[$role]['staff']->isEmpty())
                    <p class="font-bold">Er zijn nog geen {{ $words['many'] }}.</p>
                @else
                    <ul class="space-y-3">
                        @foreach ($roles[$role]['staff'] as $user)
                            @php($speed = $roles[$role]['speeds'][$user->id])
                            <li class="bg-white border-4 border-black rounded-2xl p-4 space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-lg font-extrabold">{{ $user->name }}</span>
                                    @if ($speed['new'])
                                        <span class="rounded-full bg-yellow-400 px-3 py-1 text-xs font-black uppercase">nieuw</span>
                                    @endif
                                    <span class="text-sm font-semibold">
                                        {{ $speed['new'] ? 'Telt als gemiddelde: ' : 'Gemiddeld ' }}{{ number_format($speed['minutes'], 0) }} min per {{ $role === 'bezorger' ? 'bezorging' : 'bestelling' }}
                                    </span>
                                    <span class="ml-auto rounded-full px-3 py-1 text-sm font-black {{ $shiftCount->get($user->id, 0) > $max ? 'bg-red-700 text-white' : 'bg-black text-yellow-400' }}">
                                        {{ $shiftCount->get($user->id, 0) }}/{{ $max }} diensten
                                    </span>
                                </div>

                                <!-- Per dag: kan of kan niet -->
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($dates as $date)
                                        @php($can = $canWork[$user->id][$date] ?? false)
                                        <span class="rounded-lg border-2 px-2 py-1 text-sm font-bold {{ $can ? 'border-green-700 bg-green-100' : 'border-gray-400 bg-gray-100 text-gray-600' }}">
                                            {{ ucfirst(\Carbon\CarbonImmutable::parse($date)->locale('nl')->translatedFormat('D j')) }}
                                            {{ $can ? '✓ kan' : '✗' }}
                                        </span>
                                    @endforeach
                                </div>

                                <!-- Meer diensten dan het maximum: mag, maar de eigenaar moet het zien -->
                                @if ($shiftCount->get($user->id, 0) > $max)
                                    <p role="alert" class="rounded-xl bg-orange-100 border-4 border-orange-500 px-3 py-1 font-black text-orange-800">
                                        ⚠ {{ $user->name }}: {{ $shiftCount->get($user->id) }} van max {{ $max }} diensten
                                    </p>
                                @endif

                                @foreach ($daysOff->get($user->id, collect()) as $dayOff)
                                    <p class="text-sm font-bold text-red-700">
                                        Nooit op {{ strtolower(\App\Services\OpeningHours::WEEKDAYS[$dayOff->weekday]) }}: {{ $dayOff->reason }}
                                    </p>
                                @endforeach
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @endforeach
    </main>
</x-site-layout>
