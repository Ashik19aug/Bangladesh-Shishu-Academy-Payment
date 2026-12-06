@php
    $isSenior = $division === 'senior';
    $online = config('services.sslcommerz.enabled');
    $savedReference = session('checkout_start_failed') ?? session('checkout_already_submitted');
@endphp

<form method="POST" action="{{ route('payments.admission.store', ['division' => $division]) }}" enctype="multipart/form-data" data-admission-form aria-labelledby="admission-form-title" class="styled-admission-form mx-auto grid w-full max-w-5xl gap-5 rounded-2xl border border-slate-200 bg-white p-4 text-slate-800 shadow-lg sm:p-8 lg:p-10">
    @csrf

    @if ($online)
        <input type="hidden" name="payment_reference" value="{{ $savedReference ?? 'BSA-'.strtoupper(bin2hex(random_bytes(12))) }}">
    @endif

    @if (session('checkout_unavailable'))
        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-sm text-rose-800">
            {{ __('admission-ui.checkout_unavailable') }}
        </div>
    @endif

    @if ($savedReference)
        <div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-sm text-amber-900">
            {{ __(session('checkout_start_failed') ? 'admission-ui.checkout_start_failed' : 'admission-ui.checkout_already_submitted', ['reference' => $savedReference]) }}
        </div>
    @endif

    @if ($errors->hasAny(['payment_reference', 'guardian_name', 'email', 'present_address', 'payment_city', 'payment_postcode', 'payment_phone']))
        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-sm text-rose-800">
            {{ __('admission-ui.checkout_details_invalid') }}
        </div>
    @endif

    @if (session('admission_saved'))
        <div role="alert" class="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-sm text-emerald-900">
            {{ __('admission-ui.submission_saved') }}
        </div>
    @endif

    @if ($errors->hasAny(['parents_photo', 'student_photo']))
        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-sm text-rose-800">
            {{ __('admission-ui.photo_upload_error') }}
        </div>
    @endif

    <header data-admission-reveal class="grid grid-cols-2 items-end gap-3 border-b-2 border-[#0f5132] pb-5 sm:gap-4 md:grid-cols-12">
        <div class="col-start-1 row-start-2 grid gap-2 md:col-span-3 md:row-start-1">
            <x-admission-field name="serial_number" :label="__('admission-form.serial_number')" class="bg-slate-50" />
            <x-admission-photo-box name="parents_photo" :label="__('admission-form.parents_photos')" />
        </div>

        <div class="col-span-2 row-start-1 grid justify-items-center gap-1 text-center md:col-span-6 md:col-start-4">
            <img src="{{ asset('academy-admission-logo.png') }}" alt="" width="54" height="67" class="mb-1 h-auto w-16 sm:w-20">
            <p class="text-2xl font-bold tracking-tight text-[#0f5132] sm:text-3xl">{{ __('home.title') }}</p>
            <p class="text-xs font-medium text-slate-700 sm:text-sm">{{ __('admission-form.academy_address') }}</p>
            <p class="text-xs text-slate-500">www.shishuacademy.gov.bd</p>
            <h1 id="admission-form-title" class="mt-2 rounded-full bg-[#0f5132] px-5 py-1.5 text-base font-bold text-white shadow-sm sm:text-lg">{{ __('admission-form.'.$division.'.title') }}</h1>

            <div class="mt-2 flex items-center justify-center gap-2 text-sm font-semibold">
                <label for="academic_year">{{ __('admission-form.academic_year') }} {{ __('admission-ui.year_century') }}</label>
                <input id="academic_year" name="academic_year" type="text" inputmode="numeric" maxlength="2" value="{{ __('admission-ui.year_suffix') }}" class="w-12 rounded border-b-2 border-[#0f5132] bg-emerald-50 px-1 text-center font-bold focus:outline-2 focus:outline-[#0f5132]">
            </div>
        </div>

        <div class="col-start-2 row-start-2 w-full max-w-36 justify-self-end md:col-span-3 md:col-start-10 md:row-start-1">
            <x-admission-photo-box name="student_photo" :label="__('admission-form.student_photos')" />
        </div>
    </header>

    <x-admission-form-section number="1" :title="__('admission-ui.course_section')" class="border-slate-200 bg-slate-50/70">
        <x-admission-form-options name="subject" :label="__('admission-form.select_subject')" :options="__('admission-form.'.$division.'.subjects')" layout="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4" />
        <x-admission-form-options name="course_year" :label="__('admission-form.course_year')" :options="__('admission-form.'.$division.'.course_years')" :hint="$isSenior ? null : __('admission-form.course_year_note')" />
    </x-admission-form-section>

    <x-admission-form-section number="2" :title="__('admission-form.student_details')" class="border-slate-200 bg-white">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-admission-field name="student_name_bn" :label="__('admission-form.student_name_bn')" lang="bn" />
            <x-admission-field name="student_name_en" :label="__('admission-form.student_name_en')" lang="en" class="uppercase" />
            <x-admission-field name="nationality" :label="__('admission-form.nationality')" :value="__('admission-ui.default_nationality')" />
            <x-admission-field name="date_of_birth" :label="__('admission-form.date_of_birth')" type="date" />
        </div>

        <div class="grid min-w-0 items-center gap-3 rounded-lg border border-amber-200 bg-amber-50/60 p-3 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
            <div class="grid min-w-0 gap-1.5">
                <label for="birth_registration_number" class="text-sm font-semibold">{{ __('admission-form.birth_registration_number') }}</label>
                <div class="birth-registration-blocks w-full overflow-clip rounded-lg border border-slate-300 bg-white focus-within:outline-2 focus-within:outline-[#0f5132]">
                    <input id="birth_registration_number" name="birth_registration_number" type="text" dir="ltr" inputmode="numeric" maxlength="17"
                        aria-describedby="birth-registration-hint" class="block bg-transparent py-2 font-mono text-base outline-none">
                </div>
            </div>
            <label class="flex items-start gap-2 text-sm text-amber-900">
                <input type="checkbox" name="birth_certificate_attached" class="mt-0.5 size-4 shrink-0 accent-[#0f5132]">
                <span>
                    {{ __('admission-ui.birth_certificate_attached') }}
                    <span id="birth-registration-hint" class="block text-xs text-slate-600">{{ __('admission-form.birth_certificate_note') }}</span>
                </span>
            </label>
        </div>
        @if ($isSenior)
            <x-admission-address-fields :payment-required="$online" />
            <x-admission-school-fields />
            <div class="grid gap-3 sm:grid-cols-2">
                <x-admission-field name="email" :label="__('admission-form.email')" type="email" :required="$online" :maxlength="$online ? 50 : null" />
                <x-admission-field name="whatsapp" :label="__('admission-form.whatsapp')" type="tel" />
            </div>
        @endif
    </x-admission-form-section>

    <x-admission-form-section number="3" :title="__($isSenior ? 'admission-ui.parents_and_guardian_section' : 'admission-ui.parents_section')" class="border-slate-200 bg-white">
        @foreach (['mother', 'father'] as $parent)
            <fieldset @class(['grid gap-3 sm:grid-cols-2 lg:grid-cols-4', 'border-b border-dashed border-slate-200 pb-4' => $parent === 'mother'])>
                <legend class="mb-2.5 text-xs font-bold tracking-wide text-slate-600 uppercase">{{ __('admission-form.'.$parent.'.heading') }}</legend>
                <x-admission-field :name="$parent.'_name_bn'" :label="__('admission-form.'.$parent.'.name_bn')" lang="bn" />
                <x-admission-field :name="$parent.'_name_en'" :label="__('admission-form.'.$parent.'.name_en')" lang="en" class="uppercase" />
                <x-admission-field :name="$parent.'_occupation'" :label="__('admission-form.occupation')" />
                <x-admission-field :name="$parent.'_mobile'" :label="__('admission-form.mobile')" type="tel" />
            </fieldset>
        @endforeach
        @if ($isSenior)
            <div class="grid gap-3 sm:grid-cols-2">
                <x-admission-field name="alternate_number" :label="__('admission-form.alternate_number')" type="tel" />
                <x-admission-field name="contact_relationship" :label="__('admission-form.contact_relationship')" />
            </div>
        @endif
    </x-admission-form-section>

    @unless ($isSenior)
        <x-admission-form-section number="4" :title="__('admission-form.contact_details')" class="border-slate-200 bg-white">
            <x-admission-address-fields :payment-required="$online" />
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <x-admission-field name="alternate_number" :label="__('admission-form.alternate_number')" type="tel" />
                <x-admission-field name="contact_relationship" :label="__('admission-form.contact_relationship')" />
                <x-admission-field name="whatsapp" :label="__('admission-form.whatsapp')" type="tel" />
                <x-admission-field name="email" :label="__('admission-form.email')" type="email" :required="$online" :maxlength="$online ? 50 : null" />
            </div>
        </x-admission-form-section>
    @endunless

    <x-admission-form-section :number="$isSenior ? 4 : 5" :title="__($isSenior ? 'admission-ui.schedule_and_training' : 'admission-ui.school_and_schedule')" class="border-slate-200 bg-white">
        @unless ($isSenior)
            <x-admission-school-fields />
        @endunless
        <div class="grid gap-3">
            <p class="justify-self-start rounded-full border border-red-200 bg-red-50 px-2.5 py-1 text-xs font-semibold text-red-800">{{ __('admission-ui.fixed_schedule') }}</p>
            <div class="grid gap-4 rounded-lg border border-slate-200 bg-slate-50 p-3 lg:grid-cols-2">
                @if ($isSenior)
                    <fieldset>
                        <legend class="mb-2 text-sm font-semibold">{{ __('admission-ui.class_days') }}</legend>
                        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2">
                            @foreach (['class_day_one' => 'first_day', 'class_day_two' => 'second_day'] as $field => $label)
                                <div class="grid gap-1.5">
                                    <label for="{{ $field }}" class="text-xs font-semibold">{{ __('admission-ui.'.$label) }}</label>
                                    <select id="{{ $field }}" name="{{ $field }}" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:outline-2 focus:outline-[#0f5132]">
                                        <option value="">{{ __('admission-ui.select_day') }}</option>
                                        @foreach (__('admission-ui.weekdays') as $value => $day)
                                            <option value="{{ $value }}">{{ $day }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                @else
                    <div class="group grid content-start gap-2">
                        <x-admission-form-options name="class_days" :label="__('admission-ui.class_days')" :options="__('admission-ui.day_options')" />
                        <div class="hidden group-has-[input[value=other]:checked]:block">
                            <x-admission-field name="custom_class_days" :label="__('admission-ui.custom_days')" />
                        </div>
                    </div>
                @endif
                <x-admission-form-options name="class_time" :label="__('admission-form.class_time')" :options="__('admission-form.'.$division.'.class_times')" :hint="__('admission-form.class_time_note')" />
            </div>
        </div>
        <div class="group grid gap-3 border-t border-slate-200 pt-4">
            <x-admission-form-options name="other_training" :label="__('admission-form.other_training')" :options="__('admission-form.yes_no')" />
            <div class="hidden gap-3 sm:grid-cols-2 group-has-[input[value=yes]:checked]:grid">
                <x-admission-field name="training_institution_1" :label="__('admission-form.institution_1')" />
                <x-admission-field name="training_institution_2" :label="__('admission-form.institution_2')" />
            </div>
        </div>
    </x-admission-form-section>

    <x-admission-form-section :number="$isSenior ? 5 : 6" :title="__('admission-ui.payment_section')" class="border-2 border-emerald-800/30 bg-emerald-50/60">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-12">
            <div class="lg:col-span-4">
                <x-admission-field name="fee_amount" :label="__('admission-ui.fee_amount')" type="number" step="0.01" required
                    :min="$online ? \App\AdmissionPaymentGateway::MINIMUM_AMOUNT : 0"
                    :max="$online ? \App\AdmissionPaymentGateway::MAXIMUM_AMOUNT : null"
                    :value="is_scalar(old('fee_amount')) ? old('fee_amount') : null"
                    :aria-invalid="$errors->has('fee_amount') ? 'true' : null"
                    :hint="$errors->has('fee_amount') ? __($online ? 'admission-ui.online_fee_amount_invalid' : 'admission-ui.fee_amount_invalid') : null" />
            </div>
            <div class="lg:col-span-8">
                <x-admission-field name="fee_amount_words" :label="__('admission-ui.fee_amount_words')" />
            </div>
        </div>
        @if ($online)
            <div class="grid gap-4 sm:grid-cols-3">
                <x-admission-field name="payment_phone" :label="__('admission-ui.payment_phone')" type="tel" autocomplete="tel" maxlength="20" pattern="\+?[0-9]{7,19}" required />
                <x-admission-field name="payment_city" :label="__('admission-ui.payment_city')" autocomplete="address-level2" maxlength="50" required />
                <x-admission-field name="payment_postcode" :label="__('admission-ui.payment_postcode')" autocomplete="postal-code" maxlength="30" required />
            </div>
        @endif
    </x-admission-form-section>

    <x-admission-form-section :number="$isSenior ? 6 : 7" :title="__('admission-form.guardian_section')" class="border-slate-300 bg-white">
        <div class="grid gap-3 rounded-lg border border-slate-200 bg-slate-50 p-3.5">
            <x-admission-field name="guardian_name" :label="__('admission-form.guardian_name')" class="sm:max-w-xs" :required="$online" :maxlength="$online ? 50 : null" />
            <p class="text-sm leading-relaxed">{{ __('admission-form.guardian_declaration') }}</p>
        </div>
    </x-admission-form-section>

    <div data-admission-reveal class="border-t border-slate-200 pt-5">
        <button type="submit" class="w-full cursor-pointer rounded-xl bg-[#0f5132] px-6 py-2.5 text-sm font-bold text-white hover:bg-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0f5132]">
            {{ __($online ? 'admission-ui.continue_to_payment' : 'admission-form.submit') }}
        </button>
    </div>
</form>
