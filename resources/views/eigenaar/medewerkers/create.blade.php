<x-site-layout title="Nieuwe medewerker">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-8">
            <a href="{{ route('eigenaar.medewerkers.index') }}" class="font-bold underline">← Terug naar medewerkers</a>
            <h1 class="mt-2 text-4xl sm:text-5xl font-black uppercase leading-none">Nieuwe medewerker</h1>
        </div>
    </section>

    <main class="max-w-6xl mx-auto px-4 py-10 [&>*]:max-w-2xl">
        <form method="POST" action="{{ route('eigenaar.medewerkers.store') }}" class="bg-white border-4 border-black rounded-2xl p-6 space-y-5">
            @csrf

            <!-- Naam -->
            <div>
                <label for="name" class="block font-extrabold mb-1">Naam</label>
                <input id="name" name="name" type="text" value="{{ old('name') }}" required class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                @error('name')
                    <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
                @enderror
            </div>

            <!-- E-mailadres -->
            <div>
                <label for="email" class="block font-extrabold mb-1">E-mailadres</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                @error('email')
                    <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
                @enderror
            </div>

            <!-- Rol: alleen keuken of bezorger (de server controleert dit ook) -->
            <div>
                <label for="role" class="block font-extrabold mb-1">Rol</label>
                <select id="role" name="role" required class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                    <option value="">Kies een rol</option>
                    <option value="keuken" @selected(old('role') === 'keuken')>Keuken</option>
                    <option value="bezorger" @selected(old('role') === 'bezorger')>Bezorger</option>
                </select>
                @error('role')
                    <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
                @enderror
            </div>

            <!-- Wachtwoord, twee keer invullen -->
            <div>
                <label for="password" class="block font-extrabold mb-1">Wachtwoord (minstens 8 tekens)</label>
                <input id="password" name="password" type="password" required autocomplete="new-password" class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
                @error('password')
                    <p class="mt-1 text-red-700 font-bold">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="block font-extrabold mb-1">Wachtwoord nog een keer</label>
                <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" class="w-full rounded-xl border-4 border-black focus:border-green-700 focus:ring-green-700">
            </div>

            <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                Account aanmaken
            </button>
        </form>
    </main>
</x-site-layout>
