<?php

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Route;

$showPage = function (): View {
    App::setLocale(session('locale', config('app.locale')));

    return view('welcome', ['page' => Route::currentRouteName()]);
};

Route::get('/', $showPage)->name('home');
Route::get('/make-payment', $showPage)->name('payments.make');
Route::get('/make-payment/junior-admission', $showPage)->name('payments.make.junior');
Route::get('/make-payment/senior-admission', $showPage)->name('payments.make.senior');
Route::get('/check-payment', $showPage)->name('payments.check');

Route::post('/language/{locale}/{page?}', function (string $locale, string $page = 'home'): RedirectResponse {
    session(['locale' => $locale]);

    return to_route($page);
})->whereIn('locale', ['en', 'bn'])
    ->where('page', 'home|payments\.(?:make(?:\.(?:junior|senior))?|check)')
    ->name('language.update');
