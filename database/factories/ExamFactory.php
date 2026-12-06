<?php

namespace Database\Factories;

use App\Models\Exam;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exam>
 */
class ExamFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vacancy_id' => Vacancy::factory()->published(),
            'title' => 'Screening Test',
            'instructions' => 'Answer all questions.',
            'duration_minutes' => 30,
            'questions_per_candidate' => null,
            'pass_mark' => 50,
            'shuffle_questions' => true,
            'shuffle_options' => true,
            'available_from' => now()->subHour(),
            'available_until' => now()->addDays(2),
            'is_active' => true,
        ];
    }
}
