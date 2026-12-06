<?php

namespace App\Http\Controllers;

use App\AdmissionPaymentGateway;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\DB;

class CheckPaymentController extends Controller
{
    private const DEMO_PAYMENTS = [
        1001 => [
            'division' => 'junior',
            'subject' => 'music',
            'year' => 'first',
            'time' => '03:00',
            'date' => '2026-01-12',
            'fees' => ['form' => 100, 'registration' => 600, 'tuition' => 600, 'misc' => 200],
            'paid' => 1500,
        ],
        1002 => [
            'division' => 'senior',
            'subject' => 'computer_skills',
            'year' => 'first',
            'time' => '04:15',
            'date' => '2026-01-15',
            'fees' => ['form' => 100, 'registration' => 800, 'tuition' => 1100, 'misc' => 200],
            'paid' => 2200,
        ],
        1003 => [
            'division' => 'junior',
            'subject' => 'art',
            'year' => 'second',
            'time' => '04:15',
            'date' => '2026-01-18',
            'fees' => ['form' => 100, 'registration' => 600, 'tuition' => 600, 'misc' => 200],
            'paid' => 1000,
        ],
        1004 => [
            'division' => 'senior',
            'subject' => 'classical_music',
            'year' => 'second',
            'time' => '05:30',
            'date' => null,
            'fees' => ['form' => 100, 'registration' => 700, 'tuition' => 800, 'misc' => 200],
            'paid' => 0,
        ],
    ];

    public function __invoke(Request $request): View
    {
        App::setLocale(session('locale', config('app.locale')));

        $query = $request->query('serial');
        $serial = is_string($query) ? mb_substr($query, 0, 64) : '';
        $normalizedSerial = strtr(strtoupper(preg_replace('/\s+/u', '', $serial) ?? ''), [
            '০' => '0', '১' => '1', '২' => '2', '৩' => '3', '৪' => '4',
            '৫' => '5', '৬' => '6', '৭' => '7', '৮' => '8', '৯' => '9',
        ]);

        $samples = [];
        foreach (self::DEMO_PAYMENTS as $number => $payment) {
            $total = array_sum($payment['fees']);
            $samples[$number] = [
                ...$payment,
                'number' => $number,
                'serial' => 'BSA-2026-'.$number,
                'total' => $total,
                'due' => $total - $payment['paid'],
                'status' => match ($payment['paid']) {
                    0 => 'unpaid',
                    $total => 'paid',
                    default => 'partial',
                },
            ];
        }

        $record = null;
        $realPayment = null;
        $online = config('services.sslcommerz.enabled');
        if (! $online && preg_match('/\A(?:BSA-2026-)?([0-9]{4})\z/', $normalizedSerial, $matches) === 1) {
            $record = $samples[$matches[1]] ?? null;
        } elseif (preg_match('/\A'.AdmissionPaymentGateway::REFERENCE_PATTERN.'\z/', $normalizedSerial) === 1) {
            $realPayment = DB::table('admission_payments')->where('transaction_id', $normalizedSerial)
                ->first(['transaction_id', 'status', 'amount_minor', 'paid_at']);
        }

        return view('welcome', [
            'page' => 'payments.check',
            'samples' => $samples,
            'online' => $online,
            'record' => $record,
            'realPayment' => $realPayment,
            'serial' => $realPayment->transaction_id ?? $record['serial'] ?? $serial,
            'searched' => $request->has('serial'),
        ]);
    }
}
