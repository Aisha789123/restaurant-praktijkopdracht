{{-- Velden voor "Eén dag anders", bij toevoegen en bij aanpassen --}}
@php
    // Bij een fout tonen we wat er net was ingevuld, anders wat er al bewaard is
    $closed = old('reason') !== null ? (bool) old('closed') : ($specialDay?->exists && $specialDay->isClosed());
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    <div>
        <label for="date" class="block font-extrabold mb-1">Datum</label>
        <input id="date" name="date" type="date" required value="{{ old('date', $specialDay?->date) }}"
            min="{{ \App\Services\OpeningHours::now()->format('Y-m-d') }}"
            class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
        @error('date')
            <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="reason" class="block font-extrabold mb-1">Reden (verplicht)</label>
        <input id="reason" name="reason" type="text" required maxlength="255" placeholder="Bijvoorbeeld Kerstavond"
            value="{{ old('reason', $specialDay?->reason) }}"
            class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
        @error('reason')
            <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
        @enderror
    </div>
</div>

<label class="inline-flex items-center gap-2 font-bold">
    <input type="checkbox" name="closed" value="1" @checked($closed) class="w-6 h-6 rounded border-4 border-black text-green-700 focus:ring-green-700">
    Deze dag dicht
</label>

<!-- De tijden tellen alleen als "dicht" niet is aangevinkt -->
<div class="grid grid-cols-2 gap-4">
    <div>
        <label for="opens_at" class="block font-extrabold mb-1">Open om</label>
        <input id="opens_at" name="opens_at" type="time" value="{{ old('opens_at', $specialDay?->opens_at) }}"
            class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
        @error('opens_at')
            <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
        @enderror
    </div>
    <div>
        <label for="closes_at" class="block font-extrabold mb-1">Dicht om</label>
        <input id="closes_at" name="closes_at" type="time" value="{{ old('closes_at', $specialDay?->closes_at) }}"
            class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
        @error('closes_at')
            <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
        @enderror
    </div>
</div>
<p class="text-sm font-semibold">Is de sluittijd vroeger dan de opentijd, bijvoorbeeld 16:00 tot 01:00? Dan sluit de zaak de volgende nacht.</p>
