{{-- "Nu open tot 22:00" of "Gesloten, morgen open om 16:00", met de reden als die er is --}}
@props(['status' => null])

@php($status ??= \App\Services\OpeningHours::status())

<div {{ $attributes->merge(['class' => 'rounded-2xl border-4 px-4 py-3 '.($status['open'] ? 'border-green-700 bg-green-100' : 'border-black bg-white')]) }}>
    <p class="text-lg font-black">
        <!-- Een bolletje: groen als we open zijn, rood als we dicht zijn -->
        <span class="inline-block w-3 h-3 rounded-full align-middle mr-1 {{ $status['open'] ? 'bg-green-700' : 'bg-red-700' }}" aria-hidden="true"></span>
        {{ $status['text'] }}
    </p>
    @if ($status['reason'])
        <p class="font-semibold">{{ $status['reason'] }}</p>
    @endif
</div>
