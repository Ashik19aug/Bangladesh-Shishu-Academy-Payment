<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdmissionPaymentCallbackControllerTest extends TestCase
{
    private const HOST = 'https://sandbox.sslcommerz.com';

    private const REFERENCE = 'BSA-0123456789ABCDEF01234567';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'https://academy.example',
            'database.default' => 'admission_payment_test',
            'database.connections.admission_payment_test' => ['driver' => 'sqlite', 'database' => ':memory:'],
            'services.sslcommerz.sandbox' => true,
            'services.sslcommerz.store_id' => 'academy-test',
            'services.sslcommerz.store_password' => 'sandbox-placeholder',
        ]);
        Http::preventStrayRequests();
    }

    #[TestWith(['junior', '500.25', '500.25', 50025, null, '/gwprocess/v4/gw.php'])]
    #[TestWith(['senior', '750', '750.00', 75000, 'test-session', '/EasyCheckOut'])]
    #[TestWith(['junior', '500.25', '500.25', 50025, 'test-session', '/EasyCheckOut/session'])]
    public function test_admission_redirects_to_checkout_using_the_submitted_fee(string $division, string $enteredFee, string $fee, int $minorUnits, ?string $sessionKey, string $checkoutPath): void
    {
        $this->createPaymentTables();
        Log::spy();
        $checkout = self::HOST.$checkoutPath.'?token=test-session';
        Http::fake([self::HOST.'/gwprocess/v4/api.php' => function (Request $request) use ($division, $checkout, $sessionKey) {
            $this->assertSame(0, DB::transactionLevel());
            $payment = DB::table('admission_payments')->where('transaction_id', $request['tran_id'])->sole();
            $this->assertDatabaseHas('admission_submissions', ['id' => $payment->admission_submission_id, 'division' => $division]);

            return Http::response([
                'status' => 'SUCCESS',
                'GatewayPageURL' => $checkout,
                ...($sessionKey === null ? [] : ['sessionkey' => $sessionKey]),
            ]);
        }]);
        $url = '/make-payment/'.$division.'-admission';
        $form = $this->get($url)->assertOk()
            ->assertSeeText('Continue to SSLCOMMERZ')
            ->assertSee('name="fee_amount" type="number"', false);
        $this->assertMatchesRegularExpression('/name="payment_reference" value="BSA-[0-9A-F]{24}"/', $form->getContent());
        preg_match('/name="payment_reference" value="([^"]+)"/', $form->getContent(), $reference);
        $submission = [
            'payment_reference' => $reference[1],
            'fee_amount' => $enteredFee,
            'guardian_name' => 'Test Guardian',
            'email' => 'guardian@example.com',
            'present_address' => 'Test address',
            'payment_city' => 'Dhaka',
            'payment_postcode' => '1000',
            'payment_phone' => '01700000000',
        ];

        $this->post($url, $submission)->assertRedirect($checkout);

        $savedForm = DB::table('admission_submissions')->where('division', $division)->sole();
        $this->assertSame($fee, json_decode($savedForm->form_data, true, flags: JSON_THROW_ON_ERROR)['fee_amount']);
        $this->assertDatabaseHas('admission_payments', [
            'transaction_id' => $reference[1],
            'amount_minor' => $minorUnits,
            'status' => 'pending',
            'gateway_session_key' => $sessionKey,
        ]);
        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request['store_id'] === 'academy-test'
            && $request['tran_id'] === $reference[1]
            && $request['total_amount'] === $fee
            && $request['currency'] === 'BDT'
            && $request['success_url'] === 'https://academy.example/payments/sslcommerz/'.$reference[1].'/success'
            && $request['fail_url'] === 'https://academy.example/payments/sslcommerz/'.$reference[1].'/fail'
            && $request['cancel_url'] === 'https://academy.example/payments/sslcommerz/'.$reference[1].'/cancel'
            && $request['ipn_url'] === 'https://academy.example/payments/sslcommerz/ipn');

        Log::shouldHaveReceived('log')->once()->withArgs(fn (string $level, string $message, array $context): bool => $level === 'info'
            && $message === 'SSLCOMMERZ checkout response received.'
            && $context['gateway_status'] === 'SUCCESS'
            && $context['gateway_url_accepted'] === true
            && ! str_contains(json_encode($context, JSON_THROW_ON_ERROR), 'test-session'));

        $this->post($url, $submission)->assertRedirect($url)
            ->assertSessionHas('checkout_already_submitted', $reference[1]);
        Http::assertSentCount(1);
        $this->assertDatabaseCount('admission_submissions', 1);
    }

    public function test_missing_store_credentials_blocks_submission_before_checkout(): void
    {
        $this->createPaymentTables();
        config(['services.sslcommerz.store_password' => null]);
        Http::fake();
        $url = '/make-payment/junior-admission';

        $this->post($url)->assertRedirect($url)->assertSessionHas('checkout_unavailable', true);

        $this->assertDatabaseEmpty('admission_submissions');
        Http::assertNothingSent();
    }

    #[TestWith(['9.99'])]
    #[TestWith(['500000.01'])]
    #[TestWith(['25.001'])]
    public function test_invalid_online_fees_are_rejected_before_saving_or_calling_the_gateway(string $fee): void
    {
        $this->createPaymentTables();
        Http::fake();
        $url = '/make-payment/junior-admission';

        $this->from($url)->post($url, ['fee_amount' => $fee])
            ->assertRedirect($url)
            ->assertSessionHasErrors('fee_amount');

        $this->assertDatabaseEmpty('admission_submissions');
        $this->assertDatabaseEmpty('admission_payments');
        Http::assertNothingSent();
    }

    public function test_ipn_validation_marks_payment_paid_once_and_browser_return_shows_confirmation(): void
    {
        $this->createPaymentTables();
        $this->createPendingPayment();
        Http::fake([self::HOST.'/validator/api/validationserverAPI.php*' => Http::response($this->validation())]);
        $payload = ['tran_id' => self::REFERENCE, 'val_id' => 'valid-1', 'store_id' => 'untrusted-store'];

        $this->post('/payments/sslcommerz/ipn', $payload)->assertOk()->assertExactJson(['status' => 'paid']);

        $this->assertDatabaseHas('admission_payments', [
            'transaction_id' => self::REFERENCE,
            'status' => 'paid',
            'validation_id' => 'valid-1',
            'bank_transaction_id' => 'bank-transaction',
        ]);
        Http::assertSent(fn (Request $request): bool => $request['store_id'] === 'academy-test'
            && $request['val_id'] === 'valid-1');
        $this->post('/payments/sslcommerz/'.self::REFERENCE.'/success', $payload)
            ->assertRedirect('/check-payment?serial='.self::REFERENCE);
        $this->post('/payments/sslcommerz/'.self::REFERENCE.'/cancel', ['tran_id' => self::REFERENCE])
            ->assertRedirect('/check-payment?serial='.self::REFERENCE);
        Http::assertSentCount(1);
        $this->get('/check-payment?serial='.self::REFERENCE)->assertOk()
            ->assertSeeText('Payment confirmed')->assertSeeText('500.25');
    }

    #[TestWith(['SUCCESS', 'pending', 'https://sandbox.sslcommerz.com.checkout.example/EasyCheckOut'])]
    #[TestWith(['SUCCESS', 'pending', 'http://sandbox.sslcommerz.com/EasyCheckOut'])]
    #[TestWith(['SUCCESS', 'pending', 'https://sandbox.sslcommerz.com/EasyCheckOutOther'])]
    #[TestWith(['FAILED', 'failed', 'https://checkout.example/gwprocess/v4/gw.php'])]
    public function test_unusable_checkout_response_is_logged_and_returns_to_the_admission_form(string $gatewayStatus, string $paymentStatus, string $checkoutUrl): void
    {
        $this->createPaymentTables();
        Log::spy();
        Http::fake([self::HOST.'/gwprocess/v4/api.php' => Http::response([
            'status' => $gatewayStatus,
            'sessionkey' => 'test-session',
            'GatewayPageURL' => $checkoutUrl.'?token=test-session',
            'failedreason' => 'Invalid callback for guardian@example.com with sandbox-placeholder. See https://checkout.example/?token=test-session',
        ])]);
        $url = '/make-payment/junior-admission';

        $this->post($url, [
            'payment_reference' => self::REFERENCE,
            'fee_amount' => '500.25',
            'guardian_name' => 'Test Guardian',
            'email' => 'guardian@example.com',
            'present_address' => 'Test address',
            'payment_city' => 'Dhaka',
            'payment_postcode' => '1000',
            'payment_phone' => '01700000000',
        ])->assertRedirect($url)->assertSessionHas('checkout_start_failed', self::REFERENCE);

        $this->assertDatabaseCount('admission_submissions', 1);
        $this->assertDatabaseHas('admission_payments', ['status' => $paymentStatus, 'gateway_session_key' => null]);
        Log::shouldHaveReceived('log')->once()->with('warning', 'SSLCOMMERZ checkout response received.', [
            'reference' => self::REFERENCE,
            'gateway_host' => 'sandbox.sslcommerz.com',
            'http_status' => 200,
            'response_is_json' => true,
            'gateway_status' => $gatewayStatus,
            'gateway_url_present' => true,
            'gateway_url_accepted' => false,
            'session_key_present' => true,
            'failure_reason' => 'Invalid callback for [redacted] with [redacted]. See [redacted]',
        ]);
        $this->withCookie(config('session.cookie'), session()->getId())->get($url)->assertOk()
            ->assertSeeText('Your application was saved under payment reference '.self::REFERENCE.'. Checkout could not open.');
    }

    public function test_successful_browser_return_validates_payment_without_an_ipn(): void
    {
        $this->createPaymentTables();
        $this->createPendingPayment();
        Http::fake([self::HOST.'/validator/api/validationserverAPI.php*' => Http::response($this->validation())]);

        $this->post('/payments/sslcommerz/'.self::REFERENCE.'/success', ['tran_id' => self::REFERENCE, 'val_id' => 'valid-1'])
            ->assertRedirect('/check-payment?serial='.self::REFERENCE);

        $this->assertDatabaseHas('admission_payments', ['status' => 'paid', 'validation_id' => 'valid-1']);
    }

    #[TestWith(['amount', '10.00'])]
    #[TestWith(['currency_type', 'USD'])]
    #[TestWith(['tran_id', 'SOME-OTHER-TRANSACTION'])]
    public function test_a_mismatched_gateway_validation_leaves_payment_pending(string $field, string $value): void
    {
        $this->createPaymentTables();
        $this->createPendingPayment();
        Http::fake([
            self::HOST.'/validator/api/validationserverAPI.php*' => Http::response($this->validation([$field => $value])),
            self::HOST.'/validator/api/merchantTransIDvalidationAPI.php*' => Http::response(['APIConnect' => 'DONE', 'element' => []]),
        ]);

        $this->post('/payments/sslcommerz/ipn', ['tran_id' => self::REFERENCE, 'val_id' => 'valid-1'])
            ->assertServiceUnavailable()
            ->assertExactJson(['status' => 'pending']);

        $this->assertDatabaseHas('admission_payments', ['status' => 'pending', 'validation_id' => null, 'paid_at' => null]);
    }

    public function test_a_high_risk_gateway_payment_goes_to_review(): void
    {
        $this->createPaymentTables();
        $this->createPendingPayment();
        Http::fake([self::HOST.'/validator/api/validationserverAPI.php*' => Http::response($this->validation(['risk_level' => '1']))]);

        $this->post('/payments/sslcommerz/ipn', ['tran_id' => self::REFERENCE, 'val_id' => 'valid-1'])
            ->assertOk()->assertExactJson(['status' => 'review']);

        $this->assertDatabaseHas('admission_payments', ['status' => 'review', 'paid_at' => null]);
    }

    #[TestWith(['cancel', 'CANCELLED', 'cancelled'])]
    #[TestWith(['fail', 'FAILED', 'failed'])]
    public function test_an_unsuccessful_browser_return_uses_the_gateway_status(string $source, string $gatewayStatus, string $localStatus): void
    {
        $this->createPaymentTables();
        $this->createPendingPayment();
        Http::fake([self::HOST.'/validator/api/merchantTransIDvalidationAPI.php*' => Http::response([
            'APIConnect' => 'DONE',
            'element' => [['tran_id' => self::REFERENCE, 'status' => $gatewayStatus]],
        ])]);

        $this->post('/payments/sslcommerz/'.self::REFERENCE.'/'.$source, ['tran_id' => self::REFERENCE])
            ->assertRedirect('/check-payment?serial='.self::REFERENCE);

        $this->assertDatabaseHas('admission_payments', ['status' => $localStatus, 'paid_at' => null]);
    }

    public function test_reconciliation_recovers_a_payment_when_callbacks_never_arrive(): void
    {
        $this->createPaymentTables();
        $this->createPendingPayment();
        Http::fake([self::HOST.'/validator/api/merchantTransIDvalidationAPI.php*' => Http::response([
            'APIConnect' => 'DONE',
            'element' => [$this->validation()],
        ])]);

        $this->artisan('admissions:reconcile-payments')->assertSuccessful();

        $this->assertDatabaseHas('admission_payments', ['transaction_id' => self::REFERENCE, 'status' => 'paid']);
    }

    private function createPaymentTables(): void
    {
        $paths = database_path('migrations');
        foreach (['2026_12_06_040628_create_admission_submissions_table.php', '2026_12_06_042314_create_admission_payments_table.php'] as $filename) {
            (require $paths.'/'.$filename)->up();
        }
    }

    private function createPendingPayment(): void
    {
        $admission = DB::table('admission_submissions')->insertGetId(['division' => 'junior', 'form_data' => '{}']);
        DB::table('admission_payments')->insert([
            'admission_submission_id' => $admission,
            'transaction_id' => self::REFERENCE,
            'amount_minor' => 50025,
            'currency' => 'BDT',
            'sandbox' => true,
            'created_at' => now()->subMinutes(10),
        ]);
    }

    private function validation(array $overrides = []): array
    {
        return [
            'status' => 'VALIDATED',
            'tran_id' => self::REFERENCE,
            'val_id' => 'valid-1',
            'amount' => '500.25',
            'currency' => 'BDT',
            'currency_type' => 'BDT',
            'currency_amount' => '500.25',
            'risk_level' => '0',
            'bank_tran_id' => 'bank-transaction',
            ...$overrides,
        ];
    }
}
