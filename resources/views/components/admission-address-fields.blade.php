@props(['paymentRequired' => false])

<div class="grid gap-4 sm:grid-cols-2">
    <x-admission-field name="present_address" :label="__('admission-form.present_address')" type="textarea" :required="$paymentRequired" />
    <div class="grid content-start gap-1.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <label for="permanent_address" class="text-sm font-semibold">{{ __('admission-form.permanent_address') }}</label>
            <label class="flex items-center gap-1 text-xs font-medium text-[#0f5132]">
                <input type="checkbox" name="same_address" class="accent-[#0f5132]">
                {{ __('admission-ui.same_address') }}
            </label>
        </div>
        <textarea id="permanent_address" name="permanent_address" rows="2" class="rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-2 focus:outline-[#0f5132]"></textarea>
    </div>
</div>
