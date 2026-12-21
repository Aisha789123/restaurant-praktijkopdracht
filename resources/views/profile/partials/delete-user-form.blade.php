<section class="space-y-6">
    <header>
        <h2 class="text-2xl font-black uppercase">Account verwijderen</h2>
        <p class="mt-1 font-semibold">
            Als je je account verwijdert, zijn al je gegevens voorgoed weg.
        </p>
    </header>

    <!-- Deze knop opent eerst een venster, zodat je niet per ongeluk alles weggooit -->
    <button type="button"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
        class="rounded-full bg-red-700 text-white font-black px-6 py-3 hover:bg-red-600">
        Account verwijderen
    </button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 border-4 border-black rounded-lg">
            @csrf
            @method('delete')

            <h2 class="text-2xl font-black uppercase">Weet je het zeker?</h2>

            <p class="mt-2 font-semibold">
                Al je gegevens worden voorgoed verwijderd. Vul je wachtwoord in om te bevestigen.
            </p>

            <!-- De fouten van dit formulier staan in een eigen groep: userDeletion -->
            <div class="mt-6">
                <label for="password" class="block font-extrabold mb-1">Wachtwoord</label>
                <input id="password" name="password" type="password"
                    class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                @error('password', 'userDeletion')
                    <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
                @enderror
            </div>

            <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                <button type="button" x-on:click="$dispatch('close')" class="rounded-full border-4 border-black font-bold px-6 py-2 hover:bg-yellow-300">
                    Annuleren
                </button>
                <button type="submit" class="rounded-full border-4 border-red-700 bg-red-700 text-white font-black px-6 py-2 hover:bg-red-600">
                    Account verwijderen
                </button>
            </div>
        </form>
    </x-modal>
</section>
