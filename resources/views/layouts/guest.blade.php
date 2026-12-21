{{-- Opmaak voor inloggen, registreren en wachtwoord vergeten: dezelfde stijl als de rest van de site --}}
<x-site-layout :title="$title ?? null">
    <main class="px-4 py-10 sm:py-16">
        <!-- Witte kaart in het midden, op mobiel over de hele breedte -->
        <div class="w-full max-w-md mx-auto bg-white border-4 border-black rounded-2xl p-6">
            {{ $slot }}
        </div>
    </main>
</x-site-layout>
