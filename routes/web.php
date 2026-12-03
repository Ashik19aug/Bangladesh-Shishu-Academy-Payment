<?php

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;

Route::get('/', function (): View {
    App::setLocale(session('locale', config('app.locale')));

    return view('welcome');
})->name('home');

Route::post('/language/{locale}', function (string $locale): RedirectResponse {
    session(['locale' => $locale]);

    return to_route('home');
})->whereIn('locale', ['en', 'bn'])->name('language.update');
