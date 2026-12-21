<x-guest-layout>
    <h1 class="text-3xl sm:text-4xl font-black uppercase leading-none mb-4">E-mail bevestigen</h1>

    <p class="mb-6 font-semibold">
        Bedankt voor je registratie! Klik eerst op de link in de e-mail die we je net hebben gestuurd.
        Geen e-mail gekregen? Dan sturen we je graag een nieuwe.
    </p>

    <!-- Melding nadat er een nieuwe e-mail is verstuurd -->
    @if (session('status') == 'verification-link-sent')
        <p class="mb-4 rounded-xl border-4 border-green-700 bg-green-100 px-4 py-3 font-bold">
            Er is een nieuwe link gestuurd naar het e-mailadres waarmee je je hebt geregistreerd.
        </p>
    @endif

    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="w-full sm:w-auto rounded-full bg-green-700 text-white font-black px-6 py-3 hover:bg-green-600">
                Stuur de e-mail opnieuw
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="font-bold underline">Uitloggen</button>
        </form>
    </div>
</x-guest-layout>
