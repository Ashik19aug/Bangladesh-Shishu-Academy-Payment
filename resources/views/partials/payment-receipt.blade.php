@php
    $digits = app()->isLocale('bn')
        ? ['0' => '০', '1' => '১', '2' => '২', '3' => '৩', '4' => '৪', '5' => '৫', '6' => '৬', '7' => '৭', '8' => '৮', '9' => '৯']
        : [];
    $currency = fn (int $amount) => '৳ '.strtr(number_format($amount), $digits);
    $course = 'admission-form.'.$record['division'];
    $status = __('payment-check.statuses.'.$record['status']);
    $invoiceDetails = [
        'trainee_course' => [
            'serial' => $record['serial'],
            'applicant' => __('payment-check.sample_applicant', ['number' => strtr((string) $record['number'], $digits)]),
            'division' => __('payment-check.divisions.'.$record['division']),
            'subject' => __($course.'.subjects.'.$record['subject']),
            'course_year' => __($course.'.course_years.'.$record['year']),
            'schedule' => __('payment-check.weekend').' · '.__($course.'.class_times.'.$record['time']),
            'guardian' => __('payment-check.sample_guardian'),
        ],
        'invoice_payment' => [
            'invoice_number' => 'DEMO-2026-'.$record['number'],
            'academic_year' => strtr('2026', $digits),
            'payment_date' => $record['date'] ? strtr($record['date'], $digits) : '—',
            'transaction_number' => $record['paid'] > 0 ? 'DEMO-TXN-'.$record['number'] : '—',
            'status' => $status,
        ],
    ];
@endphp

<article aria-labelledby="payment-invoice-heading" class="relative isolate overflow-hidden rounded-2xl border-2 border-[#0f5132]/80 bg-white p-4 shadow-lg sm:p-8 print:rounded-none print:p-4 print:shadow-none">
    <span aria-hidden="true" class="pointer-events-none absolute top-1/2 left-1/2 -z-10 -translate-x-1/2 -translate-y-1/2 -rotate-30 text-center text-4xl font-extrabold whitespace-nowrap text-[#0f5132]/10 sm:text-6xl">
        {{ __('payment-check.sample_only') }}
    </span>

    <header class="mb-5 flex flex-wrap items-center justify-between gap-4 border-b-2 border-[#0f5132] pb-4">
        <div class="flex items-center gap-3">
            <img src="{{ asset('academy-admission-logo.png') }}" alt="" class="h-16 w-auto shrink-0">
            <div>
                <h2 id="payment-invoice-heading" class="text-lg font-bold text-[#0f5132] sm:text-xl">{{ __('home.title') }}</h2>
                <p class="text-xs text-slate-600">{{ __('admission-form.academy_address') }}</p>
                <p class="text-xs text-slate-600">www.shishuacademy.gov.bd</p>
            </div>
        </div>
        <div class="grid justify-items-start gap-2 sm:justify-items-end">
            <p class="rounded-lg bg-[#0f5132] px-3 py-1.5 text-sm font-bold text-white">{{ __('payment-check.receipt_title') }}</p>
            <p class="rounded-md border-2 px-3 py-1 text-xs font-bold uppercase {{ $statusColor }}">{{ $status }}</p>
        </div>
    </header>

    <div class="mb-5 grid gap-4 md:grid-cols-2 print:grid-cols-2">
        @foreach ($invoiceDetails as $group => $details)
            <section class="min-w-0 rounded-xl border border-slate-200 bg-slate-50/90 p-3.5 break-inside-avoid">
                <h3 class="mb-2.5 border-b border-slate-200 pb-1.5 text-xs font-bold tracking-wide text-[#0f5132] uppercase">
                    {{ __('payment-check.'.$group) }}
                </h3>
                <dl class="grid gap-1.5 text-xs sm:text-sm print:text-xs">
                    @foreach ($details as $label => $value)
                        <div class="grid grid-cols-[minmax(0,2fr)_minmax(0,3fr)] gap-2">
                            <dt class="text-slate-600">{{ __('payment-check.'.$label) }}</dt>
                            <dd class="text-right font-semibold wrap-break-word text-slate-900">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>
        @endforeach
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-300">
        <table class="w-full text-left text-xs sm:text-sm">
            <thead class="bg-[#0f5132] text-white">
                <tr>
                    <th scope="col" class="px-2 py-2.5 text-center sm:px-3">{{ __('payment-check.row_number') }}</th>
                    <th scope="col" class="px-2 py-2.5 sm:px-3">{{ __('payment-check.fee_description') }}</th>
                    <th scope="col" class="px-2 py-2.5 text-right sm:px-4">{{ __('payment-check.amount') }}</th>
                </tr>
            </thead>
            <tbody class="bg-white">
                <tr>
                    <td class="px-2 py-2 text-center text-slate-600 sm:px-3">{{ strtr('1', $digits) }}</td>
                    <td class="px-2 py-2 text-slate-800 sm:px-3">{{ __('payment-check.form_fee') }}</td>
                    <td class="px-2 py-2 text-right font-semibold whitespace-nowrap sm:px-4">{{ $currency($record['fees']['form']) }}</td>
                </tr>
            </tbody>
            <tfoot class="border-t border-slate-300 bg-slate-50 font-semibold">
                @foreach (['total' => 'text-slate-800', 'paid' => 'bg-emerald-50 text-emerald-800', 'due' => $record['due'] > 0 ? 'bg-rose-50 text-rose-800' : 'text-slate-600'] as $balance => $tone)
                    <tr class="{{ $tone }}">
                        <th scope="row" colspan="2" class="px-2 py-2 text-right sm:px-3">{{ __('payment-check.'.$balance) }}</th>
                        <td class="px-2 py-2 text-right font-bold whitespace-nowrap sm:px-4">{{ $currency($record[$balance]) }}</td>
                    </tr>
                @endforeach
                <tr class="border-t border-slate-300">
                    <td colspan="3" class="px-3 py-2.5 text-slate-800">
                        <span class="font-bold text-[#0f5132]">{{ __('payment-check.amount_in_words') }}</span>
                        {{ __('payment-check.paid_words.'.$record['paid']) }}
                    </td>
                </tr>
            </tfoot>
        </table>
    </div>

    <footer class="mt-5 rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-700">
        <strong>{{ __('payment-check.sample_only') }}</strong>
        <p>{{ __('payment-check.receipt_disclaimer') }}</p>
    </footer>
</article>
