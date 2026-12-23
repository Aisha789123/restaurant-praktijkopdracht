<x-site-layout title="Profiel">
    <section class="bg-yellow-400 border-b-8 border-black">
        <div class="max-w-6xl mx-auto px-4 py-8">
            <h1 class="text-4xl sm:text-5xl font-black uppercase leading-none">Mijn profiel</h1>
        </div>
    </section>

    <!-- Drie blokken onder elkaar: gegevens, wachtwoord en account verwijderen -->
    <main class="max-w-6xl mx-auto px-4 py-10 space-y-6 [&>*]:max-w-2xl">
        <div class="bg-white border-4 border-black rounded-2xl p-6">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div class="bg-white border-4 border-black rounded-2xl p-6">
            @include('profile.partials.update-password-form')
        </div>

        <div class="bg-white border-4 border-black rounded-2xl p-6">
            @include('profile.partials.delete-user-form')
        </div>
    </main>
</x-site-layout>
