<x-guest-layout>
    <h1 class="text-3xl sm:text-4xl font-black uppercase leading-none mb-4">Wachtwoord bevestigen</h1>

    <p class="mb-6 font-semibold">
        Dit is een beveiligd deel van de site. Vul eerst je wachtwoord in om verder te gaan.
    </p>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf

        <!-- Wachtwoord -->
        <div>
            <label for="password" class="block font-extrabold mb-1">Wachtwoord</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
            @error('password')
                <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
            Bevestigen
        </button>
    </form>
</x-guest-layout>
