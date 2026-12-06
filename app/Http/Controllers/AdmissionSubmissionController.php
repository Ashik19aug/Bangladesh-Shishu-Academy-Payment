<?php

namespace App\Http\Controllers;

use App\AdmissionPaymentGateway;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class AdmissionSubmissionController extends Controller
{
    private const COMMON_FIELDS = [
        'serial_number', 'academic_year', 'subject', 'course_year',
        'student_name_bn', 'student_name_en', 'nationality', 'date_of_birth',
        'birth_registration_number', 'mother_name_bn', 'mother_name_en',
        'mother_occupation', 'mother_mobile', 'father_name_bn', 'father_name_en',
        'father_occupation', 'father_mobile', 'present_address', 'permanent_address',
        'alternate_number', 'contact_relationship', 'whatsapp', 'email',
        'school_name_and_address', 'school_class', 'school_section', 'school_roll',
        'class_time', 'other_training', 'training_institution_1', 'training_institution_2',
        'fee_amount_words', 'guardian_name',
    ];

    public function __invoke(Request $request, string $division, AdmissionPaymentGateway $gateway): RedirectResponse
    {
        $formRedirect = to_route('payments.make.'.$division, status: 303);
        $online = config('services.sslcommerz.enabled');
        if ($online && ! $gateway->configured()) {
            return $formRedirect->with('checkout_unavailable', true);
        }

        $rules = [
            'fee_amount' => ['bail', 'required', 'decimal:0,2', 'min:'.($online ? AdmissionPaymentGateway::MINIMUM_AMOUNT : 0)],
            'parents_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,bmp,webp', 'max:2048'],
            'student_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,bmp,webp', 'max:2048'],
        ];
        if ($online) {
            $rules['fee_amount'][] = 'max:'.AdmissionPaymentGateway::MAXIMUM_AMOUNT;
            $rules += [
                'payment_reference' => ['required', 'regex:/\A'.AdmissionPaymentGateway::REFERENCE_PATTERN.'\z/'],
                'guardian_name' => ['required', 'string', 'max:50'],
                'email' => ['required', 'email', 'max:50'],
                'present_address' => ['required', 'string'],
                'payment_city' => ['required', 'string', 'max:50'],
                'payment_postcode' => ['required', 'string', 'max:30'],
                'payment_phone' => ['required', 'regex:/\A\+?[0-9]{7,19}\z/'],
            ];
        }
        $validated = $request->validate($rules);
        $fee = $online ? AdmissionPaymentGateway::minorUnits((string) $validated['fee_amount']) : null;
        $reference = $validated['payment_reference'] ?? null;
        if ($reference !== null && DB::table('admission_payments')->where('transaction_id', $reference)->exists()) {
            return $formRedirect->with('checkout_already_submitted', $reference);
        }

        $divisionFields = $division === 'senior'
            ? ['class_day_one', 'class_day_two']
            : ['class_days', 'custom_class_days'];
        $allowedFields = array_flip([...self::COMMON_FIELDS, ...$divisionFields]);
        $details = array_filter(array_intersect_key($request->post(), $allowedFields), is_string(...));
        $details['fee_amount'] = $fee === null ? (string) $validated['fee_amount'] : AdmissionPaymentGateway::decimal($fee);
        if ($online) {
            $details = [...$details, ...Arr::except($validated, ['fee_amount', 'payment_reference', 'parents_photo', 'student_photo'])];
        }
        $details['birth_certificate_attached'] = filter_var($request->post('birth_certificate_attached'), FILTER_VALIDATE_BOOL);
        $details['same_address'] = filter_var($request->post('same_address'), FILTER_VALIDATE_BOOL);

        if ($details['same_address']) {
            $details['permanent_address'] = $details['present_address'] ?? null;
        }

        $photos = Arr::only($validated, ['parents_photo', 'student_photo']);
        $photoPaths = [];

        try {
            foreach (array_filter($photos) as $field => $photo) {
                $path = $photo->store('admission-photos', 'local');

                if ($path === false) {
                    throw new RuntimeException('Unable to store an admission photo.');
                }

                $photoPaths[$field] = $path;
            }

            DB::transaction(function () use ($division, $details, $photoPaths, $reference, $fee): void {
                $timestamp = now();
                $admission = DB::table('admission_submissions')->insertGetId([
                    'division' => $division,
                    'form_data' => json_encode([...$details, ...$photoPaths], JSON_THROW_ON_ERROR),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);

                if ($reference !== null) {
                    DB::table('admission_payments')->insert([
                        'admission_submission_id' => $admission,
                        'transaction_id' => $reference,
                        'amount_minor' => $fee,
                        'currency' => 'BDT',
                        'sandbox' => (bool) config('services.sslcommerz.sandbox'),
                        'status' => 'pending',
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ]);
                }
            });
        } catch (Throwable $exception) {
            Storage::disk('local')->delete(array_values($photoPaths));

            if ($exception instanceof UniqueConstraintViolationException && $reference !== null
                && DB::table('admission_payments')->where('transaction_id', $reference)->exists()) {
                return $formRedirect->with('checkout_already_submitted', $reference);
            }

            throw $exception;
        }

        if ($reference !== null) {
            $checkoutUrl = $gateway->start($reference, $fee, $division, [
                'name' => $validated['guardian_name'],
                'email' => $validated['email'],
                'address' => $validated['present_address'],
                'city' => $validated['payment_city'],
                'postcode' => $validated['payment_postcode'],
                'phone' => $validated['payment_phone'],
            ]);

            return $checkoutUrl === null
                ? $formRedirect->with('checkout_start_failed', $reference)
                : redirect()->away($checkoutUrl, 303);
        }

        return $formRedirect->with('admission_saved', true);
    }
}
