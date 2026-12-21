<section>
    <header>
        <h2 class="text-2xl font-black uppercase">Wachtwoord wijzigen</h2>
        <p class="mt-1 font-semibold">Kies een lang wachtwoord dat moeilijk te raden is.</p>
    </header>

    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        @method('put')

        <!-- De fouten van dit formulier staan in een eigen groep: updatePassword -->
        <div>
            <label for="update_password_current_password" class="block font-extrabold mb-1">Huidig wachtwoord</label>
            <input id="update_password_current_password" name="current_password" type="password" autocomplete="current-password"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
            @error('current_password', 'updatePassword')
                <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="update_password_password" class="block font-extrabold mb-1">Nieuw wachtwoord (minstens 8 tekens)</label>
            <input id="update_password_password" name="password" type="password" autocomplete="new-password"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
            @error('password', 'updatePassword')
                <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="update_password_password_confirmation" class="block font-extrabold mb-1">Nieuw wachtwoord nog een keer</label>
            <input id="update_password_password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"
                class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
        </div>

        <div class="flex items-center gap-4">
            <button type="submit" class="rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                Opslaan
            </button>

            @if (session('status') === 'password-updated')
                <p class="font-bold text-green-700">Opgeslagen.</p>
            @endif
        </div>
    </form>
</section>
