<?php

namespace App;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use stdClass;

class AdmissionPaymentGateway
{
    public const REFERENCE_PATTERN = 'BSA-[0-9A-F]{24}';

    public const MINIMUM_AMOUNT = 10;

    public const MAXIMUM_AMOUNT = 500_000;

    private const SUCCESS = ['VALID', 'VALIDATED'];

    private const CLOSED = [
        'FAILED' => 'failed',
        'CANCELLED' => 'cancelled',
        'EXPIRED' => 'expired',
    ];

    public function configured(): bool
    {
        return filled(config('services.sslcommerz.store_id'))
            && filled(config('services.sslcommerz.store_password'));
    }

    /**
     * @param  array{name: string, email: string, address: string, city: string, postcode: string, phone: string}  $customer
     */
    public function start(string $reference, int $fee, string $division, array $customer): ?string
    {
        $sandbox = (bool) config('services.sslcommerz.sandbox');
        $appUrl = rtrim(config('app.url'), '/');
        $callback = fn (string $source): string => $appUrl.route('payments.sslcommerz.return', [
            'reference' => $reference,
            'source' => $source,
        ], absolute: false);

        try {
            $response = $this->client($sandbox)->asForm()->post('/gwprocess/v4/api.php', [
                ...$this->credentials(),
                'total_amount' => self::decimal($fee),
                'currency' => 'BDT',
                'tran_id' => $reference,
                'success_url' => $callback('success'),
                'fail_url' => $callback('fail'),
                'cancel_url' => $callback('cancel'),
                'ipn_url' => $appUrl.route('payments.sslcommerz.ipn', absolute: false),
                'cus_name' => $customer['name'],
                'cus_email' => $customer['email'],
                'cus_add1' => mb_substr($customer['address'], 0, 50),
                'cus_add2' => mb_substr($customer['address'], 50, 50),
                'cus_city' => $customer['city'],
                'cus_state' => $customer['city'],
                'cus_postcode' => $customer['postcode'],
                'cus_country' => 'Bangladesh',
                'cus_phone' => $customer['phone'],
                'shipping_method' => 'NO',
                'num_of_item' => 1,
                'product_name' => ucfirst($division).' admission fee',
                'product_category' => 'Education',
                'product_profile' => 'non-physical-goods',
            ]);
        } catch (ConnectionException) {
            Log::warning('SSLCOMMERZ checkout request did not receive a response.', [
                'reference' => $reference,
                'gateway_host' => $this->host($sandbox),
            ]);

            return null;
        }

        $payload = $response->json();
        $url = $payload['GatewayPageURL'] ?? null;
        $sessionKey = $payload['sessionkey'] ?? null;
        $status = $payload['status'] ?? null;
        $usableUrl = $this->trustedCheckoutUrl($url, $sandbox);
        $validSessionKey = is_string($sessionKey) && $sessionKey !== '' && strlen($sessionKey) <= 50;
        $successful = $response->successful() && $status === 'SUCCESS' && $usableUrl;

        Log::log($successful ? 'info' : 'warning', 'SSLCOMMERZ checkout response received.', [
            'reference' => $reference,
            'gateway_host' => $this->host($sandbox),
            'http_status' => $response->status(),
            'response_is_json' => is_array($payload),
            'gateway_status' => in_array($status, ['SUCCESS', 'FAILED', 'INVALID_REQUEST'], true) ? $status : null,
            'gateway_url_present' => is_string($url) && $url !== '',
            'gateway_url_accepted' => $usableUrl,
            'session_key_present' => $validSessionKey,
            'failure_reason' => $this->checkoutFailureReason($payload['failedreason'] ?? null, [
                ...array_values($this->credentials()),
                ...array_values($customer),
                mb_substr($customer['address'], 0, 50),
                mb_substr($customer['address'], 50, 50),
                $sessionKey,
            ]),
        ]);

        if ($successful) {
            if ($validSessionKey) {
                DB::table('admission_payments')->where('transaction_id', $reference)->update([
                    'gateway_session_key' => $sessionKey,
                    'updated_at' => now(),
                ]);
            }

            return $url;
        }

        if ($response->successful() && $status === 'FAILED') {
            DB::table('admission_payments')->where('transaction_id', $reference)->where('status', 'pending')
                ->update(['status' => 'failed', 'updated_at' => now()]);
        }

        return null;
    }

    /** @param  list<mixed>  $sensitiveValues */
    private function checkoutFailureReason(mixed $reason, array $sensitiveValues): ?string
    {
        if (! is_string($reason) || blank($reason)) {
            return null;
        }

        $replacements = [];
        foreach ($sensitiveValues as $value) {
            if (is_string($value) && $value !== '') {
                $replacements[$value] = '[redacted]';
                $replacements[rawurlencode($value)] = '[redacted]';
                $replacements[urlencode($value)] = '[redacted]';
            }
        }

        $reason = strtr($reason, $replacements);
        $reason = preg_replace('~https?://[^\s]+|[\w.+%-]+@[\w.-]+\.[a-z]{2,}|\+?\d{7,}~i', '[redacted]', $reason);

        return Str::limit(Str::squish($reason ?? ''), 300, '');
    }

    public function refresh(stdClass $payment, ?string $validationId = null): string
    {
        if ($payment->status === 'paid' || ! $this->configured()
            || (bool) $payment->sandbox !== (bool) config('services.sslcommerz.sandbox')) {
            return $payment->status;
        }

        $attempt = DB::table('admission_payments')->where('id', $payment->id);
        $attempt->update(['last_checked_at' => now()]);
        $result = $validationId === null ? null : $this->query($payment, '/validator/api/validationserverAPI.php', ['val_id' => $validationId]);
        if ($result === null || ! $this->matches($payment, $result, $validationId)) {
            $result = $this->findTransaction($payment);
        }

        if ($result !== null && $this->matches($payment, $result)) {
            $risk = $result['risk_level'] ?? null;
            $status = in_array($risk, [0, '0'], true) ? 'paid' : 'review';
            $attempt->where('status', '<>', 'paid')->update([
                'status' => $status,
                'validation_id' => $result['val_id'],
                'bank_transaction_id' => mb_substr((string) ($result['bank_tran_id'] ?? ''), 0, 80) ?: null,
                'paid_at' => $status === 'paid' ? now() : null,
                'updated_at' => now(),
            ]);
        } elseif (isset(self::CLOSED[$result['status'] ?? ''])) {
            $attempt->where('status', 'pending')->update([
                'status' => self::CLOSED[$result['status']],
                'updated_at' => now(),
            ]);
        }

        return DB::table('admission_payments')->where('id', $payment->id)->value('status');
    }

    private function findTransaction(stdClass $payment): ?array
    {
        $result = $this->query($payment, '/validator/api/merchantTransIDvalidationAPI.php', ['tran_id' => $payment->transaction_id]);
        $elements = $result['element'] ?? null;
        if (! is_array($elements) || ($result['APIConnect'] ?? null) !== 'DONE') {
            return null;
        }

        $transactions = collect($elements)->filter(fn ($value): bool => is_array($value) && ($value['tran_id'] ?? null) === $payment->transaction_id);
        $successful = $transactions->first(fn (array $value): bool => $this->matches($payment, $value));
        if ($successful !== null || $transactions->isEmpty()) {
            return $successful;
        }

        if ($transactions->every(fn (array $value): bool => is_string($value['status'] ?? null) && isset(self::CLOSED[$value['status']]))) {
            return $transactions->first();
        }

        return null;
    }

    private function matches(stdClass $payment, array $result, ?string $validationId = null): bool
    {
        $id = $result['val_id'] ?? null;
        $bankId = $result['bank_tran_id'] ?? null;

        return in_array($result['status'] ?? null, self::SUCCESS, true)
            && ($result['tran_id'] ?? null) === $payment->transaction_id
            && ($result['currency_type'] ?? $result['currency'] ?? null) === $payment->currency
            && ($result['currency'] ?? $payment->currency) === $payment->currency
            && self::minorUnits($result['amount'] ?? null) === (int) $payment->amount_minor
            && self::minorUnits($result['currency_amount'] ?? $result['amount'] ?? null) === (int) $payment->amount_minor
            && is_string($id) && $id !== '' && strlen($id) <= 50
            && ($validationId === null || $validationId === $id)
            && ($bankId === null || is_string($bankId));
    }

    private function query(stdClass $payment, string $endpoint, array $parameters): ?array
    {
        try {
            $response = $this->client((bool) $payment->sandbox)->get($endpoint, [
                ...$this->credentials(),
                ...$parameters,
                'v' => 1,
                'format' => 'json',
            ]);
        } catch (ConnectionException) {
            Log::warning('Admission payment could not be checked with SSLCOMMERZ.', ['reference' => $payment->transaction_id]);

            return null;
        }

        $payload = $response->json();

        return $response->successful() && is_array($payload) ? $payload : null;
    }

    private function credentials(): array
    {
        return [
            'store_id' => config('services.sslcommerz.store_id'),
            'store_passwd' => config('services.sslcommerz.store_password'),
        ];
    }

    private function client(bool $sandbox): PendingRequest
    {
        return Http::baseUrl('https://'.$this->host($sandbox))->acceptJson()
            ->withoutRedirecting()->connectTimeout(3)->timeout(8);
    }

    private function trustedCheckoutUrl(mixed $url, bool $sandbox): bool
    {
        if (! is_string($url) || str_contains($url, '\\') || preg_match('/[\x00-\x20\x7f]/', $url)
            || ! str_starts_with($url, 'https://'.$this->host($sandbox).'/')) {
            return false;
        }

        $path = parse_url($url, PHP_URL_PATH);

        return is_string($path) && (str_starts_with($path, '/gwprocess/')
            || ($sandbox && ($path === '/EasyCheckOut' || str_starts_with($path, '/EasyCheckOut/'))));
    }

    private function host(bool $sandbox): string
    {
        return $sandbox ? 'sandbox.sslcommerz.com' : 'securepay.sslcommerz.com';
    }

    public static function minorUnits(mixed $amount): ?int
    {
        if ((! is_string($amount) && ! is_int($amount))
            || ! preg_match('/\A\+?0*([0-9]{1,8})(?:\.([0-9]{0,2}))?\z/', (string) $amount, $parts)) {
            return null;
        }

        return (int) $parts[1] * 100 + (int) str_pad($parts[2] ?? '', 2, '0');
    }

    public static function decimal(int $amount): string
    {
        return sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }
}
