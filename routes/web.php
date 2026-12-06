<?php

use App\Http\Controllers\AdmissionSubmissionController;
use App\Http\Controllers\CheckPaymentController;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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
Route::post('/make-payment/{division}-admission', AdmissionSubmissionController::class)
    ->whereIn('division', ['junior', 'senior'])
    ->name('payments.admission.store');
Route::get('/check-payment', CheckPaymentController::class)->name('payments.check');

Route::post('/language/{locale}/{page?}', function (Request $request, string $locale, string $page = 'home'): RedirectResponse {
    session(['locale' => $locale]);

    return to_route($page, $page === 'payments.check' ? $request->only('serial') : []);
})->whereIn('locale', ['en', 'bn'])
    ->where('page', 'home|payments\.(?:make(?:\.(?:junior|senior))?|check)')
    ->name('language.update');
