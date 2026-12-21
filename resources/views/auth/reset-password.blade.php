<x-guest-layout>
    <h1 class="text-3xl sm:text-4xl font-black uppercase leading-none mb-6">Nieuw wachtwoord</h1>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf

        <!-- Code uit de e-mail, zodat de server weet dat de link echt is -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- E-mailadres -->
        <div>
            <label for="email" class="block font-extrabold mb-1">E-mailadres</label>
            <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
            @error('email')
                <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
            @enderror
        </div>

        <!-- Nieuw wachtwoord, twee keer invullen -->
        <div>
            <label for="password" class="block font-extrabold mb-1">Nieuw wachtwoord (minstens 8 tekens)</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
            @error('password')
                <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block font-extrabold mb-1">Nieuw wachtwoord nog een keer</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
        </div>

        <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
            Wachtwoord opslaan
        </button>
    </form>
</x-guest-layout>
