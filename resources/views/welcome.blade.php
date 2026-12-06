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
        {{-- Align the desktop navbar with the borders of the background image. --}}
        <nav aria-label="{{ __('home.navigation') }}" class="flex min-h-16 flex-col items-center gap-2 border-b border-black/10 bg-[#008532] px-3 py-2 text-white sm:px-6 md:flex-row md:justify-between md:gap-4 lg:mr-[calc(100%*224/1470)] lg:ml-[calc(100%*225/1470)]">
            <a href="https://shishuacademy.gov.bd/" class="flex min-h-11 items-center rounded-md text-center text-sm font-semibold focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white md:text-left">{{ __('home.title') }}</a>

            <div class="grid w-full grid-cols-2 items-start gap-2 sm:flex sm:w-auto sm:flex-wrap sm:items-center sm:justify-center md:justify-end">
                @foreach (['home' => 'home.home', 'payments.make' => 'payments.make.title', 'payments.check' => 'payments.check.title'] as $menuPage => $label)
                    @if ($menuPage === 'payments.make')
                        <details class="group sm:relative">
                            <summary @class([
                                'flex min-h-11 cursor-pointer list-none items-center justify-center gap-2 rounded-md px-3 py-2 text-center text-sm font-medium hover:bg-black/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white group-open:bg-black/15 [&::-webkit-details-marker]:hidden',
                                'bg-black/15' => str_starts_with($page, 'payments.make'),
                            ])>
                                {{ __($label) }}
                                <span aria-hidden="true" class="size-1.5 shrink-0 rotate-45 border-r border-b border-current group-open:rotate-[225deg]"></span>
                            </summary>

                            <ul class="mt-1 rounded-md border border-gray-200 bg-white p-1 text-gray-900 shadow-lg sm:absolute sm:top-full sm:left-0 sm:z-10 sm:w-max">
                                @foreach (['payments.make.junior', 'payments.make.senior'] as $admissionPage)
                                    <li>
                                        <a href="{{ route($admissionPage) }}" @if ($page === $admissionPage) aria-current="page" @endif class="flex min-h-11 items-center rounded-sm px-3 py-2 text-sm font-medium hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-[#008532] aria-[current=page]:bg-gray-100">
                                            {{ __($admissionPage.'.title') }}
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </details>
                    @else
                        <a href="{{ route($menuPage) }}" @if ($page === $menuPage) aria-current="page" @endif class="flex min-h-11 items-center justify-center rounded-md px-3 py-2 text-center text-sm font-medium hover:bg-black/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white aria-[current=page]:bg-black/15">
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
                    <button type="submit" lang="{{ $nextLocale }}" class="min-h-11 w-full cursor-pointer rounded-md border border-white/60 px-3 py-2 text-sm font-semibold hover:bg-black/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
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
                <div @class(['flex max-w-xl flex-col gap-4', 'home-intro' => $page === 'home'])>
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
