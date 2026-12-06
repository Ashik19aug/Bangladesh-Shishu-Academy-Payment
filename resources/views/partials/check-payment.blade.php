@php
    $statusColors = [
        'paid' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        'partial' => 'border-amber-200 bg-amber-50 text-amber-800',
        'unpaid' => 'border-rose-200 bg-rose-50 text-rose-800',
    ];
@endphp

<main class="mx-auto grid w-full max-w-4xl flex-1 grid-cols-1 content-start gap-5 px-3 py-6 sm:px-6 sm:py-10 print:max-w-none print:p-0">
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-md print:hidden" aria-labelledby="payment-check-heading">
        <header class="payment-check-intro flex flex-col items-center gap-4 bg-linear-to-r from-[#0a3622] via-[#0f5132] to-emerald-800 px-4 py-5 text-center text-white sm:flex-row sm:px-8 sm:text-left">
            <div class="grid size-16 shrink-0 place-items-center rounded-xl bg-white shadow-sm">
                <img src="{{ asset('academy-admission-logo.png') }}" alt="" class="h-12 w-auto">
            </div>
            <div class="min-w-0 wrap-anywhere">
                <h1 id="payment-check-heading" class="text-xl font-bold tracking-tight sm:text-2xl">{{ __('home.title') }}</h1>
                <p class="mt-0.5 text-sm text-emerald-100">{{ __('payment-check.portal_title') }}</p>
                <p class="mt-1 text-xs text-emerald-100">{{ __('admission-form.academy_address') }} · www.shishuacademy.gov.bd</p>
            </div>
        </header>

        <div class="mx-auto max-w-2xl p-4 sm:p-7">
            <form method="GET" action="{{ route('payments.check') }}">
                <label for="payment-serial" class="mb-2 block text-sm font-bold text-slate-800">
                    {{ __($online || $realPayment ? 'payment-check.reference_label' : 'payment-check.serial_label') }} <span class="text-rose-600" aria-hidden="true">*</span>
                </label>
                <div class="flex flex-col gap-2.5 sm:flex-row">
                    <div class="relative min-w-0 flex-1">
                        <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-slate-400" aria-hidden="true">#</span>
                        <input id="payment-serial" name="serial" type="text" value="{{ $serial }}" @unless($online || $realPayment) placeholder="{{ __('payment-check.serial_example') }}" @endunless
                            autocomplete="off" maxlength="64" required
                            @if ($searched && ! $record && ! $realPayment) aria-invalid="true" aria-describedby="payment-search-error" @endif
                            class="w-full rounded-xl border-2 border-slate-300 bg-slate-50 py-3 pr-4 pl-10 text-base font-semibold focus:border-[#0f5132] focus:bg-white focus:outline-2 focus:outline-emerald-500/30">
                    </div>
                    <button type="submit" class="cursor-pointer rounded-xl bg-[#0f5132] px-6 py-3 text-sm font-bold text-white shadow-sm hover:bg-[#0a3622] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0f5132]">
                        {{ __('payments.check.title') }}
                    </button>
                </div>
            </form>

            @if ($searched && ! $record && ! $realPayment)
                <div id="payment-search-error" role="alert" class="mt-3 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-sm text-rose-800">
                    <p class="font-bold">{{ __($online ? 'payment-check.reference_not_found' : ($serial === '' ? 'payment-check.serial_required' : 'payment-check.not_found')) }}</p>
                    @if ($serial !== '' && ! $online)
                        <p class="mt-0.5">{{ __('payment-check.not_found_help') }}</p>
                    @endif
                </div>
            @endif

            @unless ($online || $realPayment)
                <div class="mt-4 border-t border-slate-200 pt-3.5">
                    <p class="mb-2 text-xs font-semibold text-slate-600">{{ __('payment-check.demo_label') }}</p>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($samples as $sample)
                            <a href="{{ route('payments.check', ['serial' => $sample['serial']]) }}"
                                class="flex min-h-11 max-w-full items-center rounded-lg border px-3 py-1.5 text-xs font-semibold wrap-anywhere hover:brightness-95 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0f5132] {{ $statusColors[$sample['status']] }}">
                                {{ $sample['serial'] }} · {{ __('payment-check.statuses.'.$sample['status']) }} ({{ __('payment-check.divisions.'.$sample['division']) }})
                            </a>
                        @endforeach
                    </div>
                </div>
            @endunless
        </div>
    </section>

    @if ($realPayment)
        <section class="payment-check-details grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-md sm:p-7" aria-labelledby="admission-payment-status">
            <h2 id="admission-payment-status" @class([
                'text-xl font-bold',
                'text-rose-800' => $realPayment->status === 'failed',
                'text-[#0f5132]' => $realPayment->status !== 'failed',
            ])>{{ __('payment-check.live_statuses.'.$realPayment->status) }}</h2>
            <dl class="grid gap-2 text-sm sm:grid-cols-2">
                <div>
                    <dt class="font-semibold text-slate-600">{{ __('payment-check.payment_reference') }}</dt>
                    <dd class="font-mono wrap-anywhere text-slate-900">{{ $realPayment->transaction_id }}</dd>
                </div>
                <div>
                    <dt class="font-semibold text-slate-600">{{ __('payment-check.form_fee') }}</dt>
                    <dd class="font-semibold text-slate-900">৳ {{ number_format($realPayment->amount_minor / 100, 2) }}</dd>
                </div>
                @if ($realPayment->paid_at)
                    <div>
                        <dt class="font-semibold text-slate-600">{{ __('payment-check.payment_date') }}</dt>
                        <dd>{{ \Illuminate\Support\Carbon::parse($realPayment->paid_at)->toDateString() }}</dd>
                    </div>
                @endif
            </dl>
            @if (in_array($realPayment->status, ['pending', 'review'], true))
                <p class="text-sm text-slate-600">{{ __('payment-check.check_again') }}</p>
            @endif
        </section>
    @elseif ($record)
        <div class="grid grid-cols-1 gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-xs sm:flex sm:flex-wrap sm:items-center sm:justify-between print:hidden">
            <p class="text-sm font-semibold text-emerald-800">{{ __('payment-check.found') }}</p>
            <div class="grid grid-cols-2 gap-2 sm:flex sm:flex-wrap">
                <a href="{{ route('payments.check') }}" class="grid min-h-11 place-items-center rounded-lg bg-slate-100 px-3.5 py-2 text-center text-sm font-semibold wrap-anywhere text-slate-700 hover:bg-slate-200">
                    {{ __('payment-check.clear') }}
                </a>
                <button type="button" data-print-payment class="min-h-11 cursor-pointer rounded-lg bg-[#0f5132] px-4 py-2 text-sm font-bold wrap-anywhere text-white hover:bg-[#0a3622]">
                    {{ __('payment-check.print') }}
                </button>
            </div>
        </div>
        @include('partials.payment-receipt', ['statusColor' => $statusColors[$record['status']]])
    @elseif (! $online)
        <section class="payment-check-details rounded-2xl border-2 border-dashed border-slate-300 bg-white/90 px-4 py-8 text-center sm:p-12">
            <span class="mx-auto mb-3 grid size-14 place-items-center rounded-full border border-emerald-200 bg-emerald-50 text-2xl font-semibold text-[#0f5132]" aria-hidden="true">৳</span>
            <h2 class="text-lg font-bold text-slate-800">{{ __('payment-check.empty_title') }}</h2>
            <p class="mx-auto mt-1 max-w-md text-sm text-slate-600">{{ __('payment-check.empty_help') }}</p>
        </section>
    @endif
</main>
