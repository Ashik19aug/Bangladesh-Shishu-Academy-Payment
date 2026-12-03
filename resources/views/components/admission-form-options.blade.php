@props(['name', 'label', 'options', 'layout' => 'flex flex-wrap', 'hint' => null])

<fieldset class="min-w-0" @if ($hint) aria-describedby="{{ $name }}-note" @endif>
    <legend class="mb-2 text-sm font-semibold text-slate-800">{{ $label }}</legend>
    <div class="{{ $layout }} gap-2.5">
        @foreach ($options as $value => $option)
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 hover:border-[#0f5132] has-checked:border-[#0f5132] has-checked:bg-emerald-50 has-checked:font-semibold">
                <input type="radio" name="{{ $name }}" value="{{ $value }}" class="size-4 shrink-0 accent-[#0f5132]">
                <span class="wrap-break-word">{{ $option }}</span>
            </label>
        @endforeach
    </div>
    @if ($hint)
        <p id="{{ $name }}-note" class="mt-2 text-xs text-slate-600">{{ $hint }}</p>
    @endif
</fieldset>
