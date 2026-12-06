@php
    $admissionDivision = match ($page) {
        'payments.make.junior' => 'junior',
        'payments.make.senior' => 'senior',
        default => null,
    };
    $isPaymentCheck = $page === 'payments.check';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ __($admissionDivision ? 'admission-form.'.$admissionDivision.'.title' : $page.'.title') }}</title>

        @fonts
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite('resources/css/app.css')
            @if ($admissionDivision || $isPaymentCheck)
                @vite('resources/js/app.js')
            @endif
        @endif
    </head>
    <body @class(['flex min-h-dvh flex-col text-gray-900 antialiased', 'payment-check-page' => $isPaymentCheck])>
        {{-- Match the 225 px left and 224 px right borders of the 1470 px background image. --}}
        <nav aria-label="{{ __('home.navigation') }}" class="relative mr-[calc(100%*224/1470)] ml-[calc(100%*225/1470)] flex min-h-16 flex-wrap items-center justify-between gap-2 border-b border-black/10 bg-[#008532] px-3 py-2 text-white sm:gap-4 sm:px-6">
            <a href="https://shishuacademy.gov.bd/" class="w-full text-center text-sm font-semibold sm:w-auto sm:text-left">{{ __('home.title') }}</a>

            <div class="ml-auto flex flex-wrap items-center justify-end gap-2">
                @foreach (['home' => 'home.home', 'payments.make' => 'payments.make.title', 'payments.check' => 'payments.check.title'] as $menuPage => $label)
                    @if ($menuPage === 'payments.make')
                        <details class="group sm:relative">
                            <summary @class([
                                'flex cursor-pointer list-none items-center gap-2 rounded-md px-3 py-2 text-sm font-medium hover:bg-black/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white group-open:bg-black/15 [&::-webkit-details-marker]:hidden',
                                'bg-black/15' => str_starts_with($page, 'payments.make'),
                            ])>
                                {{ __($label) }}
                                <span aria-hidden="true" class="size-1.5 rotate-45 border-r border-b border-current group-open:rotate-[225deg]"></span>
                            </summary>

                            <ul class="absolute inset-x-0 top-full z-10 rounded-md border border-gray-200 bg-white p-1 text-gray-900 shadow-lg sm:right-auto sm:w-max">
                                @foreach (['payments.make.junior', 'payments.make.senior'] as $admissionPage)
                                    <li>
                                        <a href="{{ route($admissionPage) }}" @if ($page === $admissionPage) aria-current="page" @endif class="block rounded-sm px-3 py-2 text-sm font-medium hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-[#008532] aria-[current=page]:bg-gray-100">
                                            {{ __($admissionPage.'.title') }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @else
                        <a href="{{ route($menuPage) }}" @if ($page === $menuPage) aria-current="page" @endif class="rounded-md px-3 py-2 text-sm font-medium hover:bg-black/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white aria-[current=page]:bg-black/15">
                            {{ __($label) }}
                        </a>
                    @endif
                @endforeach

                @php($nextLocale = app()->isLocale('bn') ? 'en' : 'bn')
                <form method="POST" action="{{ route('language.update', ['locale' => $nextLocale, 'page' => $page]) }}">
                    @csrf
                    @if ($isPaymentCheck && $serial !== '')
                        <input type="hidden" name="serial" value="{{ $serial }}">
                    @endif
                    <button type="submit" lang="{{ $nextLocale }}" class="cursor-pointer rounded-md border border-white/60 px-3 py-2 text-sm font-semibold hover:bg-black/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        {{ $nextLocale === 'bn' ? 'বাংলা' : 'English' }}
                    </button>
                </form>
            </div>
        </nav>

        @if ($admissionDivision)
            <main class="flex-1 px-3 py-6 sm:px-6 sm:py-10">
                @include('partials.admission-form', ['division' => $admissionDivision])
            </main>
        @elseif ($isPaymentCheck)
            @include('partials.check-payment')
        @else
            <main class="grid flex-1 place-items-center px-6 py-12 text-center">
                <div class="flex max-w-xl flex-col gap-4">
                    <h1 class="text-3xl font-semibold tracking-tight sm:text-5xl">
                        {{ __($page.'.title') }}
                    </h1>
                    <p class="text-base text-gray-600 sm:text-lg">
                        {{ __($page.'.description') }}
                    </p>
                </div>
            </main>
        @endif
    </body>
</html>
