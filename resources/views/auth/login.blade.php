<x-guest-layout>
    <h1 class="text-4xl font-black uppercase leading-none mb-6">Inloggen</h1>

    <!-- Melding, bijvoorbeeld nadat je wachtwoord is aangepast -->
    @if (session('status'))
        <p class="mb-4 rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <!-- E-mailadres -->
        <div>
            <label for="email" class="block font-extrabold mb-1">E-mailadres</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
            @error('email')
                <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
            @enderror
        </div>

        <!-- Wachtwoord -->
        <div>
            <label for="password" class="block font-extrabold mb-1">Wachtwoord</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
            @error('password')
                <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
            @enderror
        </div>

        <!-- Ingelogd blijven -->
        <label for="remember_me" class="inline-flex items-center gap-2 font-semibold">
            <input id="remember_me" type="checkbox" name="remember" class="rounded border-2 border-black text-green-700 focus:ring-green-700">
            Onthoud mij
        </label>

        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-4">
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="font-bold underline">Wachtwoord vergeten?</a>
            @endif

            <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                Inloggen
            </button>
        </div>
    </form>

    <p class="mt-6 font-semibold">
        Nog geen account? <a href="{{ route('register') }}" class="font-bold underline">Registreer hier</a>
    </p>
</x-guest-layout>
