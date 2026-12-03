<div class="grid gap-3 border-b border-slate-200 pb-4 sm:grid-cols-6">
    <div class="sm:col-span-3">
        <x-admission-field name="school_name_and_address" :label="__('admission-form.school_name_and_address')" />
    </div>
    @foreach (['school_class', 'school_section', 'school_roll'] as $field)
        <x-admission-field :name="$field" :label="__('admission-form.'.$field)" />
    @endforeach
</div>
