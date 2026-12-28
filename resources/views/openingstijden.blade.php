<x-default-layout title="Openingstijden • VentureValley">
    @push('head')
        <meta name="description"
              content="Ben jij er klaar voor om hét virtuele dagje uit in Minecraft zelf te ervaren? Hier vind je alle informatie over onze openingstijden!">
    @endpush

    <x-slot name="header">
        <x-header height="medium" image="{{ asset('/images/EntranceWithForest.webp') }}">
            <h1>Openingstijden</h1>
        </x-header>
    </x-slot>

    <section class="flex flex-col gap-8 text-center pt-14">
        <div>
            <h2>Eindeloos plezier!</h2>
            <p class="text-lg">Ben jij er klaar voor om hét virtuele dagje uit in Minecraft zelf te ervaren? Hier vind
                je alle informatie over onze openingstijden!</p>
        </div>
        <hr>
    </section>

    {{-- Op mobiel en tablet staat het detailpaneel boven de kalender, daarom scrollen we er na een klik naartoe --}}
    <section class="grid grid-cols-1 gap-8 lg:grid-cols-2 pt-8 pb-14"
             x-data="{
                selected: '{{ today()->toDateString() }}',
                select(date) {
                    this.selected = date;
                    if (window.matchMedia('(max-width: 1023px)').matches) this.$refs.details.scrollIntoView();
                }
             }">
        <div id="kalender">
            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 pb-5">
                @if($previousMonth)
                    <a href="{{ route('openingstijden', ['maand' => $previousMonth->format('Y-m')]) }}#kalender"
                       class="text-[--color-primary] font-semibold"
                       aria-label="Vorige maand">
                        <i class="fa-solid fa-angle-left"></i>
                        <span
                            class="max-sm:hidden">{{ ucfirst($previousMonth->locale('nl')->translatedFormat('F')) }}</span>
                    </a>
                @else
                    <span></span>
                @endif

                <h3 class="mb-0 text-center">{{ ucfirst($month->locale('nl')->translatedFormat('F Y')) }}</h3>

                @if($nextMonth)
                    <a href="{{ route('openingstijden', ['maand' => $nextMonth->format('Y-m')]) }}#kalender"
                       class="text-[--color-primary] font-semibold justify-self-end"
                       aria-label="Volgende maand">
                        <span
                            class="max-sm:hidden">{{ ucfirst($nextMonth->locale('nl')->translatedFormat('F')) }}</span>
                        <i class="fa-solid fa-angle-right"></i>
                    </a>
                @else
                    <span></span>
                @endif
            </div>

            {{-- Desktop: maandkalender --}}
            <div class="grid grid-cols-7 gap-2 max-md:hidden">
                @foreach(['Ma', 'Di', 'Wo', 'Do', 'Vr', 'Za', 'Zo'] as $weekday)
                    <div class="text-center font-semibold pb-1">{{ $weekday }}</div>
                @endforeach

                @foreach($weeks->flatten(1) as $day)
                    @if($day === null)
                        <div></div>
                    @else
                        @php
                            $classes = \Illuminate\Support\Arr::toCssClasses([
                                'flex flex-col items-center gap-1 rounded-lg px-0.5 py-2 border-2 text-center hover:border-[--color-primary]',
                                'bg-gray-100 text-gray-400' => $day['date']->isPast() && !$day['date']->isToday(),
                                'bg-white' => !$day['date']->isPast() || $day['date']->isToday(),
                                'border-[--color-primary]' => $day['date']->isToday(),
                                'border-transparent' => !$day['date']->isToday(),
                            ]);
                            $date = $day['date']->toDateString();
                        @endphp
                        <button type="button" class="{{ $classes }}"
                                aria-label="{{ $day['date']->locale('nl')->translatedFormat('l j F') }}, {{ $day['is_closed'] ? 'gesloten' : "open van {$day['open']} tot {$day['close']} uur" }}"
                                x-on:click="select('{{ $date }}')"
                                x-bind:aria-pressed="selected === '{{ $date }}'"
                                x-bind:class="{ 'border-[--color-primary]': selected === '{{ $date }}', 'border-transparent': selected !== '{{ $date }}' }"
                                style="box-shadow: 0 0 10px 0 rgba(0, 0, 0, 0.1); corner-shape: scoop">
                            <span @class(['font-semibold', 'text-[--color-primary]' => $day['date']->isToday()])>{{ $day['date']->day }}</span>
                            @if($day['is_closed'])
                                <span class="text-red-700 text-xs lg:max-xl:text-[10px]">Gesloten</span>
                            @else
                                <span @class(['text-xs lg:max-xl:text-[10px] whitespace-nowrap', 'text-yellow-700 font-semibold' => $day['is_exception']])>
                                    {{ $day['open'] }}u – {{ $day['close'] }}u
                                </span>
                            @endif
                        </button>
                    @endif
                @endforeach
            </div>

            {{-- Mobiel: lijst --}}
            <ul class="flex flex-col gap-2 md:hidden">
                @foreach($weeks->flatten(1)->filter() as $day)
                    @php
                        $classes = \Illuminate\Support\Arr::toCssClasses([
                            'flex justify-between items-center gap-3 w-full rounded-lg px-3 py-2 border-2 text-left',
                            'bg-gray-100 text-gray-400' => $day['date']->isPast() && !$day['date']->isToday(),
                            'bg-white' => !$day['date']->isPast() || $day['date']->isToday(),
                            'border-[--color-primary]' => $day['date']->isToday(),
                            'border-transparent' => !$day['date']->isToday(),
                        ]);
                        $date = $day['date']->toDateString();
                    @endphp
                    <li>
                        <button type="button" class="{{ $classes }}"
                                x-on:click="select('{{ $date }}')"
                                x-bind:aria-pressed="selected === '{{ $date }}'"
                                x-bind:class="{ 'border-[--color-primary]': selected === '{{ $date }}', 'border-transparent': selected !== '{{ $date }}' }"
                                style="box-shadow: 0 0 10px 0 rgba(0, 0, 0, 0.1); corner-shape: scoop">
                            <span @class(['font-semibold', 'text-[--color-primary]' => $day['date']->isToday()])>{{ ucfirst($day['date']->locale('nl')->translatedFormat('l j F')) }}</span>
                            @if($day['is_closed'])
                                <span class="text-red-700">Gesloten</span>
                            @else
                                <span @class(['text-yellow-700 font-semibold' => $day['is_exception']])>
                                    {{ $day['open'] }}u – {{ $day['close'] }}u
                                </span>
                            @endif
                        </button>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="max-lg:order-first scroll-mt-5" x-ref="details">
            <div class="bg-white rounded-lg p-5" aria-live="polite"
                 style="box-shadow: 0 0 10px 0 rgba(0, 0, 0, 0.1); corner-shape: squircle">
                @foreach($days as $day)
                    <div x-show="selected === '{{ $day['date']->toDateString() }}'"
                         @if(!$day['date']->isToday()) style="display: none" @endif>
                        <h3>{{ ucfirst($day['date']->locale('nl')->translatedFormat('l j F Y')) }}</h3>

                        @if($day['is_closed'])
                            <p class="text-lg text-red-700">Gesloten</p>
                        @else
                            <p class="text-lg">Geopend van {{ $day['open'] }}:00 tot {{ $day['close'] }}:00</p>
                            @if($day['is_exception'])
                                <p class="text-yellow-700">Let op: afwijkende openingstijden!</p>
                            @endif
                        @endif

                        @if($day['note'])
                            <p class="mt-2.5">{{ $day['note'] }}</p>
                        @endif

                        <hr class="my-5">

                        {{-- Placeholder: toont later de attracties die op deze dag in onderhoud zijn (onderhoudskalender) --}}
                        <h4 class="text-lg mb-2">Attracties in onderhoud</h4>
                        <p>Binnenkort zie je hier welke attracties op {{ $day['date']->locale('nl')->translatedFormat('l j F') }}
                            in onderhoud zijn.</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
</x-default-layout>
