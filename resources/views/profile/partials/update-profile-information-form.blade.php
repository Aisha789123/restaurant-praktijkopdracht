<section>
    <header>
        <h2 class="text-2xl font-black uppercase">Mijn gegevens</h2>
        <p class="mt-1 font-semibold">Pas je naam en e-mailadres aan.</p>
    </header>

    <!-- Apart formulier om de bevestigingsmail opnieuw te sturen -->
    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('patch')

        <!-- Naam -->
        <div>
            <label for="name" class="block font-extrabold mb-1">Naam</label>
            <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autofocus autocomplete="name"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
            @error('name')
                <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
            @enderror
        </div>

        <!-- E-mailadres -->
        <div>
            <label for="email" class="block font-extrabold mb-1">E-mailadres</label>
            <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
            @error('email')
                <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
            @enderror

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <p class="mt-2 font-semibold">
                    Je e-mailadres is nog niet bevestigd.
                    <button form="send-verification" class="font-bold underline">Stuur de bevestigingsmail opnieuw.</button>
                </p>

                @if (session('status') === 'verification-link-sent')
                    <p class="mt-2 font-bold text-green-700">Er is een nieuwe link naar je e-mailadres gestuurd.</p>
                @endif
            @endif
        </div>

        <div class="flex items-center gap-4">
            <button type="submit" class="rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                Opslaan
            </button>

            @if (session('status') === 'profile-updated')
                <p class="font-bold text-green-700">Opgeslagen.</p>
            @endif
        </div>
    </form>
</section>
