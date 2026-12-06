<?php

namespace App\Http\Controllers;

use App\AdmissionPaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use stdClass;

class AdmissionPaymentCallbackController extends Controller
{
    public function complete(Request $request, string $reference, string $source, AdmissionPaymentGateway $gateway): RedirectResponse
    {
        $payment = $this->payment($reference);
        if ($payment !== null && ($request->post('tran_id') === $reference || $request->post('tran_id') === null)) {
            $gateway->refresh($payment, $this->validationId($request));
        }

        return to_route('payments.check', ['serial' => $reference], 303);
    }

    public function notify(Request $request, AdmissionPaymentGateway $gateway): JsonResponse
    {
        $reference = $request->post('tran_id');
        if (! is_string($reference) || ! preg_match('/\A'.AdmissionPaymentGateway::REFERENCE_PATTERN.'\z/', $reference)) {
            return response()->json(['status' => 'invalid_reference'], 422);
        }

        $payment = $this->payment($reference);
        if ($payment === null) {
            return response()->json(['status' => 'not_found'], 404);
        }

        $status = $gateway->refresh($payment, $this->validationId($request));

        return response()->json(['status' => $status], $status === 'pending' ? 503 : 200);
    }

    private function payment(string $reference): ?stdClass
    {
        return DB::table('admission_payments')->where('transaction_id', $reference)->first();
    }

    private function validationId(Request $request): ?string
    {
        $id = $request->post('val_id');

        return is_string($id) && $id !== '' && strlen($id) <= 50 ? $id : null;
    }
}
