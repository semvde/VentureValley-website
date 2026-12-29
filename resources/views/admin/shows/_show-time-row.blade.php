@php
    /** @var int|string $i */
    /** @var array $time */
@endphp

<div class="flex gap-3 relative bg-gray-100 border rounded p-3 show-time-row"
     style="corner-shape: squircle">
    @isset($time['id'])
        <input type="hidden" name="show_times[{{ $i }}][id]" value="{{ $time['id'] }}">
    @endisset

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
