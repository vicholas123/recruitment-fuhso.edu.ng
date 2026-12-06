<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApplicationRequest extends FormRequest
{
    public const TITLES = ['Mr', 'Mrs', 'Miss', 'Ms', 'Dr', 'Prof', 'Pharm', 'Engr', 'Barr'];

    public const QUALIFICATIONS = ['SSCE', 'OND / NCE', 'HND', 'B.Sc. / B.A. / B.Ed.', 'MBBS / BDS', 'PGD', 'M.Sc. / M.A. / MPH', 'Ph.D.', 'Fellowship'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $vacancy = $this->route('vacancy');
        $documentKb = config('recruitment.max_document_kb');

        return [
            'department_applied' => $vacancy->department_choices
                ? ['required', Rule::in($vacancy->department_choices)]
                : ['prohibited'],
            'title' => ['required', Rule::in(self::TITLES)],
            'surname' => ['required', 'string', 'max:80'],
            'first_name' => ['required', 'string', 'max:80'],
            'other_names' => ['nullable', 'string', 'max:120'],
            'email' => [
                'required', 'email:rfc', 'max:150',
                Rule::unique('applications')->where('vacancy_id', $vacancy->id),
            ],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9 ]{10,16}$/'],
            'gender' => ['required', Rule::in(['male', 'female'])],
            'date_of_birth' => ['required', 'date', 'before:-18 years', 'after:-70 years'],
            'marital_status' => ['nullable', Rule::in(['single', 'married', 'divorced', 'widowed'])],
            'nationality' => ['required', 'string', 'max:60'],
            'state_of_origin' => ['required', 'string', 'max:60'],
            'lga' => ['required', 'string', 'max:80'],
            'address' => ['required', 'string', 'max:500'],
            'highest_qualification' => ['required', Rule::in(self::QUALIFICATIONS)],
            'discipline' => ['required', 'string', 'max:120'],
            'institution' => ['required', 'string', 'max:150'],
            'graduation_year' => ['required', 'integer', 'min:1970', 'max:'.now()->year],
            'years_of_experience' => ['required', 'integer', 'min:0', 'max:50'],
            'current_employer' => ['nullable', 'string', 'max:150'],
            'current_position' => ['nullable', 'string', 'max:120'],
            'professional_body' => ['nullable', 'string', 'max:150'],
            'cover_letter' => ['nullable', 'string', 'max:5000'],
            'cv' => ['required', 'file', 'mimes:pdf', "max:{$documentKb}"],
            'credentials' => ['required', 'file', 'mimes:pdf', "max:{$documentKb}"],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:'.config('recruitment.max_photo_kb')],
            'declaration' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'An application has already been submitted for this position with this email address.',
            'date_of_birth.before' => 'Applicants must be at least 18 years old.',
            'phone.regex' => 'Enter a valid phone number, e.g. 08031234567.',
            'cv.mimes' => 'Your CV must be a PDF file.',
            'credentials.mimes' => 'Your credentials must be combined into a single PDF file.',
            'declaration.accepted' => 'You must confirm that the information you supplied is correct.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'lga' => 'local government area',
            'department_applied' => 'department',
            'cv' => 'curriculum vitae',
            'photo' => 'passport photograph',
        ];
    }
}
