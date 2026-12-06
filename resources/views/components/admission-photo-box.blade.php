@props(['name', 'label'])

<label class="relative grid aspect-square w-full max-w-36 cursor-pointer place-items-center overflow-hidden rounded-xl border-2 border-dashed border-slate-400 bg-white p-2 text-center text-xs leading-tight text-slate-600 hover:border-[#0f5132] hover:bg-emerald-50 focus-within:outline-2 focus-within:outline-offset-2 focus-within:outline-[#0f5132]">
    <span class="grid justify-items-center gap-1.5">
        {{ $label }}
        <span class="font-semibold text-[#0f5132] underline">{{ __('admission-ui.choose_photo') }}</span>
    </span>
    <img data-photo-preview hidden alt="" class="pointer-events-none absolute inset-0 size-full rounded-lg object-cover">
    <input type="file" name="{{ $name }}" accept="image/jpeg,image/png,image/gif,image/bmp,image/webp" data-admission-photo class="sr-only">
</label>
