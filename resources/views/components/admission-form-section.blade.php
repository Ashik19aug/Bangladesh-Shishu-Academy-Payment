@props(['number', 'title'])

<section data-admission-reveal {{ $attributes->class(['grid min-w-0 gap-4 rounded-xl border p-4 sm:p-5']) }}>
    <h2 class="flex items-center gap-2 border-b border-slate-200 pb-2 text-base font-bold text-[#0f5132]">
        <span aria-hidden="true" class="grid size-6 shrink-0 place-items-center rounded-full bg-[#0f5132] text-xs text-white">{{ __('admission-ui.section_numbers.'.$number) }}</span>
        {{ $title }}
    </h2>
    {{ $slot }}
</section>
