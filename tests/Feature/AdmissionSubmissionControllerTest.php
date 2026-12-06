<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdmissionSubmissionControllerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['services.sslcommerz.enabled' => false]);
    }

    #[TestWith(['junior', 'class_days', 'friday_saturday', '500', 'en', 'Your admission form was submitted successfully.'])]
    #[TestWith(['senior', 'class_day_one', 'monday', '500.25', 'bn', 'আপনার ভর্তি ফরম সফলভাবে জমা হয়েছে।'])]
    public function test_submission_saves_the_form_and_displays_a_success_alert(string $division, string $scheduleField, string $scheduleValue, string $feeAmount, string $locale, string $message): void
    {
        config([
            'database.default' => 'admission_test',
            'database.connections.admission_test' => ['driver' => 'sqlite', 'database' => ':memory:'],
        ]);
        Schema::create('admission_submissions', function (Blueprint $table): void {
            $table->id();
            $table->string('division');
            $table->json('form_data');
            $table->timestamps();
        });
        Storage::fake('local');
        $url = '/make-payment/'.$division.'-admission';

        $this->get($url)->assertOk()
            ->assertSee('method="POST" action="'.url($url).'" enctype="multipart/form-data"', false);

        $response = $this->withSession(['locale' => $locale])
            ->post($url, [
                'student_name_bn' => 'নমুনা শিক্ষার্থী',
                'birth_registration_number' => '01234567890123456',
                'birth_certificate_attached' => 'on',
                'present_address' => 'Dhaka',
                'same_address' => 'on',
                $scheduleField => $scheduleValue,
                'fee_amount' => $feeAmount,
                'parents_photo' => UploadedFile::fake()->image('parents.jpg'),
                'student_photo' => null,
                'unexpected' => 'ignored',
            ]);

        $response->assertRedirect($url);
        $submission = DB::table('admission_submissions')->sole();
        $this->assertSame($division, $submission->division);
        $details = json_decode($submission->form_data, true, flags: JSON_THROW_ON_ERROR);
        Storage::disk('local')->assertExists($details['parents_photo']);
        unset($details['parents_photo']);
        $this->assertSame([
            'student_name_bn' => 'নমুনা শিক্ষার্থী',
            'birth_registration_number' => '01234567890123456',
            'present_address' => 'Dhaka',
            $scheduleField => $scheduleValue,
            'fee_amount' => $feeAmount,
            'birth_certificate_attached' => true,
            'same_address' => true,
            'permanent_address' => 'Dhaka',
        ], $details);
        $this->get($url)->assertOk()->assertSee('role="alert"', false)->assertSeeText($message);
        $this->get($url)->assertOk()->assertDontSeeText($message);
    }

    public function test_an_invalid_photo_returns_an_upload_alert(): void
    {
        $url = '/make-payment/junior-admission';

        $this->from($url)->post($url, [
            'fee_amount' => '500',
            'student_photo' => UploadedFile::fake()->create('document.pdf', 20),
        ])
            ->assertRedirect($url)
            ->assertSessionHasErrors('student_photo')
            ->assertSessionMissing('admission_saved');

        $this->withCookie(config('session.cookie'), session()->getId())->get($url)->assertOk()
            ->assertSeeText('Choose a JPEG, PNG, GIF, BMP, or WebP image up to 2 MB for each photo.');
    }

    #[TestWith(['junior', 'five hundred'])]
    #[TestWith(['senior', ''])]
    #[TestWith(['junior', '-1'])]
    #[TestWith(['senior', '500.255'])]
    public function test_an_invalid_fee_returns_a_field_error(string $division, string $feeAmount): void
    {
        $url = '/make-payment/'.$division.'-admission';

        $this->from($url)->post($url, ['fee_amount' => $feeAmount])
            ->assertRedirect($url)
            ->assertSessionHasErrors('fee_amount')
            ->assertSessionMissing('admission_saved');

        $this->withCookie(config('session.cookie'), session()->getId())->get($url)->assertOk()
            ->assertSeeText('Enter an admission fee of 0 or more, with up to two decimal places.');
    }
}
