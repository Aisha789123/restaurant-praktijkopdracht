<x-site-layout title="Mijn beschikbaarheid">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-4xl mx-auto px-4 py-8">
            <h1 class="text-4xl sm:text-6xl font-black uppercase leading-none">Mijn beschikbaarheid</h1>
            @include('rooster._nav')
        </div>
    </section>

    <main class="max-w-4xl mx-auto px-4 py-10 space-y-10">
        @if (session('status'))
            <p class="rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">{{ session('status') }}</p>
        @endif

        <!-- 1. Per dag kan of kan niet -->
        <section class="bg-white border-4 border-black rounded-2xl p-6 space-y-5">
            <h2 class="text-2xl font-black uppercase">De komende 2 weken</h2>
            <p class="font-semibold">Kies per dag of je kunt werken. Niets gekozen is "kan niet": dan word je die dag niet ingepland.</p>

            @if ($errors->has('days') || $errors->has('days.*'))
                <ul class="rounded-xl border-4 border-red-700 bg-red-100 px-4 py-3 font-bold list-disc list-inside">
                    @foreach ($errors->get('days*') as $messages)
                        @foreach ((array) $messages as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('rooster.beschikbaarheid.update') }}" class="space-y-3">
                @csrf
                @method('PUT')

                @foreach ($dates as $date)
                    @php
                        $key = $date->format('Y-m-d');
                        $dayOff = $daysOff->get($date->isoWeekday());
                        // Na een fout: wat er net was gekozen. Anders: wat bewaard is.
                        $value = old("days.{$key}", ($chosen[$key] ?? false) ? 'kan' : 'kan_niet');
                    @endphp

                    <div class="grid grid-cols-2 sm:grid-cols-3 items-center gap-3 border-b-2 border-gray-200 pb-3">
                        <span class="col-span-2 sm:col-span-1 text-lg font-extrabold">{{ ucfirst($date->locale('nl')->translatedFormat('l j F')) }}</span>

                        @if ($dayOff)
                            <!-- Vaste nooit-dag: "kan" kiezen gaat niet -->
                            <p class="col-span-2 font-bold text-red-700">Nooit: {{ $dayOff->reason }}</p>
                            <input type="hidden" name="days[{{ $key }}]" value="kan_niet">
                        @else
                            <label class="inline-flex items-center gap-2 font-bold">
                                <input type="radio" name="days[{{ $key }}]" value="kan" @checked($value === 'kan')
                                    class="w-6 h-6 border-4 border-black text-green-700 focus:ring-green-700">
                                Kan
                            </label>
                            <label class="inline-flex items-center gap-2 font-bold">
                                <input type="radio" name="days[{{ $key }}]" value="kan_niet" @checked($value === 'kan_niet')
                                    class="w-6 h-6 border-4 border-black text-red-700 focus:ring-red-700">
                                Kan niet
                            </label>
                        @endif
                    </div>
                @endforeach

                <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                    Opslaan
                </button>
            </form>
        </section>

        <!-- 2. Vaste nooit-dagen -->
        <section class="bg-white border-4 border-black rounded-2xl p-6 space-y-5">
            <h2 class="text-2xl font-black uppercase">Vaste nooit-dagen</h2>
            <p class="font-semibold">Kun je op een weekdag nooit, bijvoorbeeld elke zondag? Kies de dag en schrijf erbij waarom.</p>

            @if ($daysOff->isNotEmpty())
                <ul class="space-y-3">
                    @foreach ($daysOff as $dayOff)
                        <li class="border-4 border-black rounded-xl p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <p class="font-extrabold">Elke {{ strtolower(\App\Services\OpeningHours::WEEKDAYS[$dayOff->weekday]) }}</p>
                                <p>{{ $dayOff->reason }}</p>
                            </div>
                            <form method="POST" action="{{ route('rooster.nooit.destroy', $dayOff) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-full border-4 border-black bg-black text-yellow-400 px-4 py-2 font-bold hover:bg-gray-800">
                                    Weghalen
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif

            <form method="POST" action="{{ route('rooster.nooit.store') }}" class="space-y-4 border-t-4 border-black pt-5">
                @csrf
                <label class="block">
                    <span class="block font-bold">Dag</span>
                    <select name="weekday" class="w-full sm:w-auto rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                        @foreach (\App\Services\OpeningHours::WEEKDAYS as $number => $name)
                            <option value="{{ $number }}" @selected(old('weekday') == $number)>Elke {{ strtolower($name) }}</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('weekday')" class="mt-2" />
                </label>
                <label class="block">
                    <span class="block font-bold">Reden (minstens 5 tekens)</span>
                    <input type="text" name="reason" value="{{ old('reason') }}" required minlength="5" maxlength="255"
                        class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                    <x-input-error :messages="$errors->get('reason')" class="mt-2" />
                </label>
                <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                    Nooit-dag toevoegen
                </button>
            </form>
        </section>
    </main>
</x-site-layout>
