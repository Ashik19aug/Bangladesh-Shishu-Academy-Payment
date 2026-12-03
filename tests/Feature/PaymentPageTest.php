<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class PaymentPageTest extends TestCase
{
    #[TestWith(['/make-payment', 'Make Payment', 'Online payments will be available here soon.'])]
    #[TestWith(['/check-payment', 'Check Payment', 'You’ll be able to check your payment status here soon.'])]
    public function test_payment_page_shows_its_placeholder_content(string $path, string $title, string $description): void
    {
        $this->get($path)
            ->assertOk()
            ->assertSee("<title>{$title}</title>", false)
            ->assertSeeText($description);
    }

    public function test_language_switch_stays_on_the_payment_page(): void
    {
        $this->post('/language/bn/payments.check')->assertRedirect('/check-payment');

        $this->get('/check-payment')
            ->assertOk()
            ->assertSee('<title>পেমেন্ট যাচাই করুন</title>', false)
            ->assertSeeText('শিগগিরই এখানে আপনার পেমেন্টের অবস্থা যাচাই করতে পারবেন।');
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
            ->assertSeeText('To be completed by the guardian');
    }

    public function test_language_switch_translates_the_senior_admission_form(): void
    {
        $this->post('/language/bn/payments.make.senior')->assertRedirect('/make-payment/senior-admission');

        $this->get('/make-payment/senior-admission')
            ->assertOk()
            ->assertSee('<title>সিনিয়র শাখার ভর্তি ফরম</title>', false)
            ->assertSeeText('উচ্চাঙ্গ সংগীত')
            ->assertSeeText('০৫:৩০টা');
    }
}
