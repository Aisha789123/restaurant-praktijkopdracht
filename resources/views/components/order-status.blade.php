{{-- De statusbalk: vijf stappen, de stappen die al gebeurd zijn worden groen --}}
@props(['order'])

<ol class="grid grid-cols-5 gap-1" aria-label="Status van je bestelling">
    @foreach (\App\Models\Order::STATUSES as $status => $label)
        @php
            $index = $loop->index;
            $done = $index <= $order->statusIndex();
            $current = $status === $order->status;
        @endphp

        <li @if ($current) aria-current="step" @endif class="text-center">
            <!-- Het balkje: groen als deze stap gebeurd is, anders grijs -->
            <div class="h-3 rounded-full {{ $done ? 'bg-green-700' : 'bg-gray-300' }}"></div>
            <!-- Op een telefoon is het smal, daarom kleine tekst; de huidige stap is dik en groot -->
            <p class="mt-1 text-xs sm:text-sm leading-tight {{ $current ? 'font-black text-green-800' : ($done ? 'font-bold' : 'text-gray-500') }}">
                {{ $label }}
            </p>
        </li>
    @endforeach
</ol>
