<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamAttempt;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ExamAttempt>
 */
class ExamAttemptFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'exam_id' => Exam::factory(),
            'application_id' => Application::factory(),
            'token_hash' => ExamAttempt::hashToken(Str::random(40)),
            'invited_at' => now(),
        ];
    }
}
