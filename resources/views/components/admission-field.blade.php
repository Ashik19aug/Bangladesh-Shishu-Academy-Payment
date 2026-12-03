@props(['name', 'label', 'type' => 'text', 'hint' => null])

@php($controlClasses = 'w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-base text-gray-900 focus:border-[#008532] focus:outline-2 focus:-outline-offset-2 focus:outline-[#008532]')

<div class="admission-field grid content-start gap-1.5">
    <label for="{{ $name }}" class="text-sm font-medium text-gray-900">{{ $label }}</label>
    @if ($type === 'textarea')
        <textarea id="{{ $name }}" name="{{ $name }}" rows="2" {{ $attributes->class($controlClasses) }}
            @if ($hint) aria-describedby="{{ $name }}-hint" @endif></textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" {{ $attributes->class($controlClasses) }}
            @if ($hint) aria-describedby="{{ $name }}-hint" @endif>
    @endif
    @if ($hint)
        <p id="{{ $name }}-hint" class="text-sm text-gray-600">{{ $hint }}</p>
    @endif
</div>
