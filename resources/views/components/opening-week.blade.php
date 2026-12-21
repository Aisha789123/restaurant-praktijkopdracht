{{-- De openingstijden van vandaag en de zes dagen daarna --}}
<section {{ $attributes->merge(['class' => 'bg-white border-4 border-black rounded-2xl p-6']) }}>
    <h2 class="text-2xl font-black uppercase mb-4">Openingstijden deze week</h2>

    <dl class="space-y-2">
        @foreach (\App\Services\OpeningHours::week() as $day)
            <div class="flex flex-wrap justify-between gap-x-3 {{ $loop->first ? 'font-black' : '' }}">
                <dt>
                    {{ $loop->first ? 'Vandaag' : ucfirst($day['date']->locale('nl')->translatedFormat('l j F')) }}
                </dt>
                <dd class="text-right">
                    {{ $day['opens'] ? $day['opens']->format('H:i').' – '.$day['closes']->format('H:i') : 'Dicht' }}
                    @if ($day['reason'])
                        <span class="block text-sm font-semibold">{{ $day['reason'] }}</span>
                    @endif
                </dd>
            </div>
        @endforeach
    </dl>
</section>
