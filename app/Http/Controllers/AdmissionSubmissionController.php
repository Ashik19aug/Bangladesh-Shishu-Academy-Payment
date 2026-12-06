<?php

namespace App\Http\Controllers;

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

    public function __invoke(Request $request, string $division): RedirectResponse
    {
        $validated = $request->validate([
            'fee_amount' => ['bail', 'required', 'decimal:0,2', 'min:0'],
            'parents_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,bmp,webp', 'max:2048'],
            'student_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,gif,bmp,webp', 'max:2048'],
        ]);

        $divisionFields = $division === 'senior'
            ? ['class_day_one', 'class_day_two']
            : ['class_days', 'custom_class_days'];
        $allowedFields = array_flip([...self::COMMON_FIELDS, ...$divisionFields]);
        $details = array_filter(array_intersect_key($request->post(), $allowedFields), is_string(...));
        $details['fee_amount'] = (string) $validated['fee_amount'];
        $details['birth_certificate_attached'] = filter_var($request->post('birth_certificate_attached'), FILTER_VALIDATE_BOOL);
        $details['same_address'] = filter_var($request->post('same_address'), FILTER_VALIDATE_BOOL);

        if ($details['same_address']) {
            $details['permanent_address'] = $details['present_address'] ?? null;
        }

        $photos = Arr::except($validated, 'fee_amount');
        $photoPaths = [];

        try {
            foreach (array_filter($photos) as $field => $photo) {
                $path = $photo->store('admission-photos', 'local');

                if ($path === false) {
                    throw new RuntimeException('Unable to store an admission photo.');
                }

                $photoPaths[$field] = $path;
            }

            $timestamp = now();
            $saved = DB::table('admission_submissions')->insert([
                'division' => $division,
                'form_data' => json_encode([...$details, ...$photoPaths], JSON_THROW_ON_ERROR),
                'created_at' => $timestamp,
                'updated_at' => $timestamp,
            ]);

            if (! $saved) {
                throw new RuntimeException('Unable to save the admission form.');
            }
        } catch (Throwable $exception) {
            Storage::disk('local')->delete(array_values($photoPaths));

            throw $exception;
        }

        return to_route('payments.make.'.$division)->with('admission_saved', true);
    }
}
