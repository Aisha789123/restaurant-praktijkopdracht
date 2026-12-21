<x-guest-layout>
    <h1 class="text-3xl sm:text-4xl font-black uppercase leading-none mb-4">Wachtwoord vergeten</h1>

    <p class="mb-6 font-semibold">
        Geen probleem. Vul je e-mailadres in, dan sturen we je een link waarmee je een nieuw wachtwoord kunt kiezen.
    </p>

    <!-- Melding nadat de e-mail is verstuurd -->
    @if (session('status'))
        <p class="mb-4 rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <!-- E-mailadres -->
        <div>
            <label for="email" class="block font-extrabold mb-1">E-mailadres</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
            @error('email')
                <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-4">
            <a href="{{ route('login') }}" class="font-bold underline">Terug naar inloggen</a>

            <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                Stuur de link
            </button>
        </div>
    </form>
</x-guest-layout>
