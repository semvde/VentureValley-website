@php
    /** @var int|string $i */
    /** @var array $time */
    $days = $time['days'] ?? [];
@endphp

<div class="flex flex-wrap gap-3 relative bg-gray-100 border rounded p-3 show-time-row"
     style="corner-shape: squircle">
    @isset($time['id'])
        <input type="hidden" name="show_times[{{ $i }}][id]" value="{{ $time['id'] }}">
    @endisset

    <fieldset class="flex flex-wrap items-center gap-x-4 gap-y-2 w-full pr-5 show-time-days">
        <legend class="font-[Amaranth]">Dagen</legend>
        @foreach(\App\Models\ShowTime::DAYS as $number => $day)
            <label class="flex items-center gap-2">
                <input type="checkbox" name="show_times[{{ $i }}][days][]" value="{{ $number }}" class="input"
                    @checked(in_array($number, $days))>
                {{ ucfirst($day) }}
            </label>
        @endforeach
    </fieldset>
    @foreach(["show_times.$i.days", "show_times.$i.days.*"] as $key)
        @error($key)
        <span class="text-red-700 w-full">{{ $message }}</span>
        @enderror
    @endforeach

    @foreach(['start_time' => ['Starttijd', 'time'], 'end_time' => ['Eindtijd', 'time'], 'edition' => ['Editie', 'text'], 'location' => ['Locatie', 'text']] as $field => [$label, $type])
        <div class="flex flex-col flex-1">
            <label for="show_times.{{ $i }}.{{ $field }}">{{ $label }}</label>
            <input type="{{ $type }}" name="show_times[{{ $i }}][{{ $field }}]" id="show_times.{{ $i }}.{{ $field }}"
                   value="{{ $time[$field] ?? '' }}" required
                   class="input">
            @error("show_times.$i.$field")
            <span class="text-red-700">{{ $message }}</span>
            @enderror
        </div>
    @endforeach

    <button type="button" class="absolute top-0 right-0 p-1 show-time-remove">
        <i class="fa-solid fa-xmark"></i>
    </button>
</div>
