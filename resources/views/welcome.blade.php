<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ __('home.title') }}</title>

        @fonts
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite('resources/css/app.css')
        @endif
    </head>
    <body class="flex min-h-dvh flex-col text-gray-900 antialiased">
        {{-- Match the 225 px left and 224 px right borders of the 1470 px background image. --}}
        <nav aria-label="{{ __('home.navigation') }}" class="mr-[calc(100%*224/1470)] ml-[calc(100%*225/1470)] flex min-h-16 flex-wrap items-center justify-between gap-2 border-b border-black/10 bg-[#008532] px-3 py-2 text-white sm:gap-4 sm:px-6">
            <span class="w-full text-center text-sm font-semibold sm:w-auto sm:text-left">{{ __('home.title') }}</span>

            <div class="mx-auto flex items-center gap-2 sm:mx-0">
                <a href="{{ route('home') }}" aria-current="page" class="rounded-md px-3 py-2 text-sm font-medium hover:bg-black/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                    {{ __('home.home') }}
                </a>

                @php($nextLocale = app()->isLocale('bn') ? 'en' : 'bn')
                <form method="POST" action="{{ route('language.update', ['locale' => $nextLocale]) }}">
                    @csrf
                    <button type="submit" lang="{{ $nextLocale }}" class="cursor-pointer rounded-md border border-white/60 px-3 py-2 text-sm font-semibold hover:bg-black/15 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                        {{ $nextLocale === 'bn' ? 'বাংলা' : 'English' }}
                    </button>
                </form>
            </div>
        </nav>

        <main class="grid flex-1 place-items-center px-6 py-12 text-center">
            <div class="flex max-w-xl flex-col gap-4">
                <h1 class="text-3xl font-semibold tracking-tight sm:text-5xl">
                    {{ __('home.title') }}
                </h1>
                <p class="text-base text-gray-600 sm:text-lg">
                    {{ __('home.description') }}
                </p>
            </div>
        </main>
    </body>
</html>
