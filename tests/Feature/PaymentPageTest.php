<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PaymentPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.sslcommerz.enabled' => false]);
    }

    #[TestWith(['/make-payment', 'Make Payment', 'Online payments will be available here soon.'])]
    public function test_payment_page_shows_its_placeholder_content(string $path, string $title, string $description): void
    {
        $this->get($path)
            ->assertOk()
            ->assertSee("<title>{$title}</title>", false)
            ->assertSeeText($description);
    }

    public function test_language_switch_stays_on_the_payment_page(): void
    {
        $this->post('/language/bn/payments.check', ['serial' => 'BSA-2026-1003'])
            ->assertRedirect('/check-payment?serial=BSA-2026-1003');

        $this->get('/check-payment?serial=BSA-2026-1003')
            ->assertOk()
            ->assertSee('<title>পেমেন্ট যাচাই করুন</title>', false)
            ->assertSeeText('নমুনা ভর্তি ফি ইনভয়েস')
            ->assertSeeText('৳ ৫০০');
    }

    public function test_check_payment_shows_search_and_sample_links_on_first_load(): void
    {
        $this->get('/check-payment')
            ->assertOk()
            ->assertSee('name="serial"', false)
            ->assertSeeText('View an admission fee receipt')
            ->assertSeeText('BSA-2026-1004')
            ->assertDontSeeText('Sample admission payment invoice');
    }

    #[TestWith(['bsa-2026-1001', '1001', 'Paid', '0'])]
    #[TestWith([' ১০০৩ ', '1003', 'Partially paid', '500'])]
    #[TestWith(['BSA-২০২৬-১০০৪', '1004', 'Unpaid', '1,800'])]
    public function test_demo_payment_search_shows_a_sample_receipt(string $serial, string $number, string $status, string $due): void
    {
        $this->get('/check-payment?'.http_build_query(['serial' => $serial]))
            ->assertOk()
            ->assertSeeText('Sample admission payment invoice')
            ->assertSeeText('DEMO-2026-'.$number)
            ->assertSeeText($status)
            ->assertSeeText('৳ '.$due)
            ->assertSeeText('Admission form fee')
            ->assertDontSeeText('Payment method')
            ->assertDontSeeText('Admission and registration fee')
            ->assertDontSeeText('Tuition / course fee')
            ->assertDontSeeText('ID card and miscellaneous fees')
            ->assertSee('data-print-payment', false)
            ->assertDontSeeText('This sample invoice is for demonstration only.');
    }

    #[TestWith(['1234', 'No sample record found'])]
    #[TestWith(['', 'Enter an admission serial number to continue.'])]
    #[TestWith([['1001'], 'Enter an admission serial number to continue.'])]
    public function test_invalid_payment_search_shows_feedback_without_a_receipt(string|array $serial, string $message): void
    {
        $this->get('/check-payment?'.http_build_query(['serial' => $serial]))
            ->assertOk()
            ->assertSeeText($message)
            ->assertDontSeeText('Sample admission payment invoice');
    }

    public function test_language_switch_rejects_an_unknown_return_page(): void
    {
        $this->post('/language/bn/paymentsXcheck')->assertNotFound();
    }

    public function test_home_navbar_links_to_both_admission_payment_pages(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('href="'.url('/make-payment/junior-admission').'"', false)
            ->assertSee('href="'.url('/make-payment/senior-admission').'"', false);
    }

    public function test_language_switch_stays_on_the_admission_payment_page(): void
    {
        $this->post('/language/bn/payments.make.junior')->assertRedirect('/make-payment/junior-admission');

        $this->get('/make-payment/junior-admission')
            ->assertOk()
            ->assertSee('<title>জুনিয়র শাখার ভর্তি ফরম</title>', false)
            ->assertSeeText('জন্মনিবন্ধন নম্বর')
            ->assertSeeText('অভিভাবক কর্তৃক পূরণীয়')
            ->assertDontSeeText('দাপ্তরিক ব্যবহারের জন্য');
    }

    public function test_junior_admission_page_shows_the_form(): void
    {
        $this->get('/make-payment/junior-admission')
            ->assertOk()
            ->assertSee('<title>Junior Division Admission Form</title>', false)
            ->assertSee('name="birth_registration_number"', false)
            ->assertSee('name="class_time" value="04:15"', false)
            ->assertSee('type="radio" name="subject" value="music"', false)
            ->assertDontSee('name="class_day_one"', false)
            ->assertSeeText('Admission fee and payment details')
            ->assertSee('name="fee_amount"', false)
            ->assertDontSee('name="guardian_signature"', false)
            ->assertDontSee('name="payment_method"', false)
            ->assertDontSee('name="transaction_number"', false)
            ->assertDontSee('name="payment_date"', false)
            ->assertDontSee('name="student_signature"', false)
            ->assertDontSee('name="student_signature_date"', false)
            ->assertDontSee('name="guardian_signature_date"', false)
            ->assertSeeText('Attach a photocopy of the birth certificate.')
            ->assertSeeText('To be completed by the guardian')
            ->assertDontSeeText('For office use');
    }

    public function test_senior_admission_page_shows_its_subjects_years_and_class_times(): void
    {
        $this->get('/make-payment/senior-admission')
            ->assertOk()
            ->assertSee('<title>Senior Division Admission Form</title>', false)
            ->assertSeeText('Computer skill development: freelancing and graphic design')
            ->assertSee('name="course_year" value="first"', false)
            ->assertSee('name="course_year" value="second"', false)
            ->assertDontSee('name="course_year" value="foundation"', false)
            ->assertDontSee('name="course_year" value="third"', false)
            ->assertSee('name="class_time" value="04:15"', false)
            ->assertSee('name="class_time" value="05:30"', false)
            ->assertDontSee('name="class_time" value="03:00"', false)
            ->assertSee('name="birth_registration_number"', false)
            ->assertSee('name="class_day_one"', false)
            ->assertSee('name="class_day_two"', false)
            ->assertSeeText('Parents and guardian information')
            ->assertSee('name="fee_amount"', false)
            ->assertDontSee('name="guardian_signature"', false)
            ->assertDontSee('name="payment_method"', false)
            ->assertDontSee('name="transaction_number"', false)
            ->assertDontSee('name="payment_date"', false)
            ->assertDontSee('name="student_signature"', false)
            ->assertDontSee('name="student_signature_date"', false)
            ->assertDontSee('name="guardian_signature_date"', false)
            ->assertSeeText('To be completed by the guardian')
            ->assertSeeText('Admission fee and payment details')
            ->assertDontSeeText('For office use');
    }

    public function test_language_switch_translates_the_senior_admission_form(): void
    {
        $this->post('/language/bn/payments.make.senior')->assertRedirect('/make-payment/senior-admission');

        $this->get('/make-payment/senior-admission')
            ->assertOk()
            ->assertSee('<title>সিনিয়র শাখার ভর্তি ফরম</title>', false)
            ->assertSeeText('উচ্চাঙ্গ সংগীত')
            ->assertSeeText('ভর্তি ফি ও পেমেন্ট বিবরণ')
            ->assertSeeText('০৫:৩০টা');
    }
}
