<?php

use App\AdmissionPaymentGateway;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('admissions:reconcile-payments', function (AdmissionPaymentGateway $gateway): void {
    if (! $gateway->configured()) {
        return;
    }

    DB::table('admission_payments')
        ->whereIn('status', ['pending', 'review'])
        ->where('sandbox', (bool) config('services.sslcommerz.sandbox'))
        ->where(function (Builder $query): void {
            $query->whereNull('last_checked_at')->orWhere('last_checked_at', '<=', now()->subMinutes(5));
        })
        ->where('created_at', '<=', now()->subMinutes(5))
        ->orderBy('last_checked_at')
        ->orderBy('id')
        ->limit(20)
        ->get()
        ->each(fn ($payment) => $gateway->refresh($payment));
})->purpose('Check unconfirmed admission payments with SSLCOMMERZ');

Schedule::command('admissions:reconcile-payments')->everyFiveMinutes()->withoutOverlapping(5)
    ->when(fn (): bool => app(AdmissionPaymentGateway::class)->configured());
