<?php

namespace App\Http\Requests;

use App\Enums\EmploymentType;
use App\Enums\JobCategory;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VacancyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'department_id' => ['required', 'exists:departments,id'],
            'category' => ['required', Rule::enum(JobCategory::class)],
            'employment_type' => ['required', Rule::enum(EmploymentType::class)],
            'grade_level' => ['nullable', 'string', 'max:60'],
            'positions' => ['required', 'integer', 'min:1', 'max:500'],
            'summary' => ['required', 'string', 'max:400'],
            'description' => ['required', 'string', 'max:20000'],
            'responsibilities' => ['nullable', 'string', 'max:20000'],
            'requirements' => ['required', 'string', 'max:20000'],
            'how_to_apply' => ['nullable', 'string', 'max:5000'],
            'opens_at' => ['required', 'date'],
            'closes_at' => ['required', 'date', 'after_or_equal:opens_at'],
        ];
    }
}
