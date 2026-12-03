@php($divisionKey = 'admission-form.'.$division)

<article aria-labelledby="admission-form-title" class="mx-auto grid w-full max-w-5xl gap-8 rounded-lg border border-gray-200 bg-white p-4 sm:p-8 lg:p-10">
    <header class="grid grid-cols-2 items-start gap-3 sm:gap-5 md:grid-cols-[minmax(0,1fr)_minmax(0,2fr)_minmax(0,1fr)]">
        <p class="col-start-1 row-start-1 grid aspect-square w-full max-w-36 place-items-center justify-self-start border border-gray-400 p-2 text-center text-xs leading-snug wrap-break-word text-gray-700 sm:p-3 sm:text-sm">{{ __('admission-form.parents_photos') }}</p>

        <div class="col-span-2 row-start-2 grid justify-items-center gap-2 text-center md:col-span-1 md:col-start-2 md:row-start-1">
            <img src="{{ asset('academy-admission-logo.png') }}" alt="" width="54" height="67" class="h-auto w-14">
            <p class="text-xl font-semibold sm:text-2xl">{{ __('home.title') }}</p>
            <p class="text-sm text-gray-600">{{ __('admission-form.academy_address') }}</p>
            <p class="text-sm text-gray-600">www.shishuacademy.gov.bd</p>
            <h1 id="admission-form-title" class="mt-2 text-2xl leading-tight font-semibold sm:text-3xl">{{ __($divisionKey.'.title') }}</h1>
        </div>

        <p class="col-start-2 row-start-1 grid aspect-square w-full max-w-36 place-items-center justify-self-end border border-gray-400 p-2 text-center text-xs leading-snug wrap-break-word text-gray-700 sm:p-3 sm:text-sm md:col-start-3">{{ __('admission-form.student_photos') }}</p>
    </header>

    <div class="grid gap-4 border-t border-gray-200 pt-6 sm:grid-cols-2">
        <x-admission-field name="serial_number" :label="__('admission-form.serial_number')" />
        <x-admission-field name="academic_year" :label="__('admission-form.academic_year')" :placeholder="__('admission-form.academic_year_prefix')" inputmode="numeric" />

        <div class="grid gap-1.5 sm:col-span-2">
            <label for="subject" class="text-sm font-medium">{{ __('admission-form.subject') }}</label>
            <select id="subject" name="subject" class="w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-base focus:border-[#008532] focus:outline-2 focus:-outline-offset-2 focus:outline-[#008532]">
                <option value="">{{ __('admission-form.select_subject') }}</option>
                @foreach (__($divisionKey.'.subjects') as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <fieldset class="grid gap-2 sm:col-span-2" @if ($division === 'junior') aria-describedby="course-year-note" @endif>
            <legend class="mb-2 text-sm font-medium">{{ __('admission-form.course_year') }}</legend>
            <div class="flex flex-wrap gap-x-5 gap-y-2">
                @foreach (__($divisionKey.'.course_years') as $value => $label)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="radio" name="course_year" value="{{ $value }}" class="accent-[#008532]">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            @if ($division === 'junior')
                <p id="course-year-note" class="text-sm text-gray-600">{{ __('admission-form.course_year_note') }}</p>
            @endif
        </fieldset>
    </div>

    <section aria-labelledby="student-heading" class="grid gap-4 border-t border-gray-200 pt-6 sm:grid-cols-2">
        <h2 id="student-heading" class="text-lg font-semibold sm:col-span-2">{{ __('admission-form.student_details') }}</h2>
        <x-admission-field name="student_name_bn" :label="__('admission-form.student_name_bn')" lang="bn" />
        <x-admission-field name="student_name_en" :label="__('admission-form.student_name_en')" lang="en" />
        <x-admission-field name="nationality" :label="__('admission-form.nationality')" />
        <x-admission-field name="date_of_birth" :label="__('admission-form.date_of_birth')" type="date" />
        <div class="grid min-w-0 gap-1.5 sm:col-span-2">
            <label for="birth_registration_number" class="text-sm font-medium">{{ __('admission-form.birth_registration_number') }}</label>
            <div class="birth-registration-blocks w-full max-w-[34rem] overflow-clip border border-gray-400 bg-white focus-within:outline-2 focus-within:outline-[#008532]">
                <input id="birth_registration_number" name="birth_registration_number" type="text" dir="ltr" inputmode="numeric" maxlength="17"
                    aria-describedby="birth-registration-hint" class="block bg-transparent py-2 font-mono text-base outline-none">
            </div>
            <p id="birth-registration-hint" class="text-sm text-gray-600">{{ __('admission-form.birth_certificate_note') }}</p>
        </div>
    </section>

    @foreach (['mother', 'father'] as $parent)
        <section aria-labelledby="{{ $parent }}-heading" class="grid gap-4 border-t border-gray-200 pt-6 sm:grid-cols-2">
            <h2 id="{{ $parent }}-heading" class="text-lg font-semibold sm:col-span-2">{{ __('admission-form.'.$parent.'.heading') }}</h2>
            <x-admission-field :name="$parent.'_name_bn'" :label="__('admission-form.'.$parent.'.name_bn')" lang="bn" />
            <x-admission-field :name="$parent.'_name_en'" :label="__('admission-form.'.$parent.'.name_en')" lang="en" />
            <x-admission-field :name="$parent.'_occupation'" :label="__('admission-form.occupation')" />
            <x-admission-field :name="$parent.'_mobile'" :label="__('admission-form.mobile')" type="tel" />
        </section>
    @endforeach

    <section aria-labelledby="contact-heading" class="grid gap-4 border-t border-gray-200 pt-6 sm:grid-cols-2">
        <h2 id="contact-heading" class="text-lg font-semibold sm:col-span-2">{{ __('admission-form.contact_details') }}</h2>
        <x-admission-field name="present_address" :label="__('admission-form.present_address')" type="textarea" />
        <x-admission-field name="permanent_address" :label="__('admission-form.permanent_address')" type="textarea" />
        <x-admission-field name="alternate_number" :label="__('admission-form.alternate_number')" type="tel" />
        <x-admission-field name="contact_relationship" :label="__('admission-form.contact_relationship')" />
        <x-admission-field name="email" :label="__('admission-form.email')" type="email" />
        <x-admission-field name="whatsapp" :label="__('admission-form.whatsapp')" type="tel" />
    </section>

    <section aria-labelledby="school-heading" class="grid gap-4 border-t border-gray-200 pt-6 sm:grid-cols-6">
        <h2 id="school-heading" class="text-lg font-semibold sm:col-span-6">{{ __('admission-form.school_details') }}</h2>
        <div class="sm:col-span-6">
            <x-admission-field name="school_name_and_address" :label="__('admission-form.school_name_and_address')" type="textarea" />
        </div>
        @foreach (['school_class', 'school_section', 'school_roll'] as $field)
            <div class="sm:col-span-2">
                <x-admission-field :name="$field" :label="__('admission-form.'.$field)" />
            </div>
        @endforeach
    </section>

    <section aria-labelledby="classes-heading" class="grid gap-5 border-t border-gray-200 pt-6">
        <h2 id="classes-heading" class="text-lg font-semibold">{{ __('admission-form.class_and_training') }}</h2>

        <fieldset class="grid gap-2" aria-describedby="class-time-note">
            <legend class="mb-2 text-sm font-medium">{{ __('admission-form.class_time') }}</legend>
            <div class="flex flex-wrap gap-x-5 gap-y-2">
                @foreach (__($divisionKey.'.class_times') as $value => $label)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="radio" name="class_time" value="{{ $value }}" class="accent-[#008532]">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <p id="class-time-note" class="text-sm text-gray-600">{{ __('admission-form.class_time_note') }}</p>
        </fieldset>

        <fieldset aria-describedby="other-training-note">
            <legend class="mb-2 text-sm font-medium">{{ __('admission-form.other_training') }}</legend>
            <div class="flex flex-wrap gap-x-5 gap-y-2">
                @foreach (__('admission-form.yes_no') as $value => $label)
                    <label class="flex items-center gap-2 text-sm">
                        <input type="radio" name="other_training" value="{{ $value }}" class="accent-[#008532]">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
            <p id="other-training-note" class="mt-2 text-sm text-gray-600">{{ __('admission-form.other_training_note') }}</p>
        </fieldset>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-admission-field name="training_institution_1" :label="__('admission-form.institution_1')" />
            <x-admission-field name="training_institution_2" :label="__('admission-form.institution_2')" />
            <x-admission-field name="student_signature" :label="__('admission-form.student_signature')" />
            <x-admission-field name="student_signature_date" :label="__('admission-form.signature_date')" type="date" />
        </div>
    </section>

    <section aria-labelledby="guardian-heading" class="grid gap-4 border-t border-gray-200 pt-6 sm:grid-cols-2">
        <h2 id="guardian-heading" class="text-lg font-semibold sm:col-span-2">{{ __('admission-form.guardian_section') }}</h2>
        <div class="sm:col-span-2">
            <x-admission-field name="guardian_name" :label="__('admission-form.guardian_name')" />
        </div>
        <p class="text-sm leading-relaxed text-gray-700 sm:col-span-2">{{ __('admission-form.guardian_declaration') }}</p>
        <x-admission-field name="guardian_signature" :label="__('admission-form.guardian_signature')" />
        <x-admission-field name="guardian_signature_date" :label="__('admission-form.signature_date')" type="date" />
    </section>

    <div class="border-t border-gray-200 pt-6">
        <button type="submit" disabled class="w-full cursor-not-allowed rounded-md bg-[#008532] px-6 py-2.5 text-sm font-semibold text-white opacity-60">
            {{ __('admission-form.submit') }}
        </button>
    </div>
</article>
