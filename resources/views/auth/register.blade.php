<x-guest-layout>
    <h1 class="text-4xl font-black uppercase leading-none mb-6">Registreren</h1>

    <form method="POST" action="{{ route('register') }}" class="space-y-5">
        @csrf

        <!-- Naam -->
        <div>
            <label for="name" class="block font-extrabold mb-1">Naam</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus autocomplete="name"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
            @error('name')
                <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
            @enderror
        </div>

        <!-- E-mailadres -->
        <div>
            <label for="email" class="block font-extrabold mb-1">E-mailadres</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
            @error('email')
                <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
            @enderror
        </div>

        <!-- Wachtwoord, twee keer invullen -->
        <div>
            <label for="password" class="block font-extrabold mb-1">Wachtwoord (minstens 8 tekens)</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
            @error('password')
                <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block font-extrabold mb-1">Wachtwoord nog een keer</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-4">
            <a href="{{ route('login') }}" class="font-bold underline">Heb je al een account?</a>

            <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                Registreren
            </button>
        </div>
    </form>
</x-guest-layout>
