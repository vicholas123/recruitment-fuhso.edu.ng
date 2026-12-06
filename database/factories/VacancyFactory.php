<?php

namespace Database\Factories;

use App\Enums\EmploymentType;
use App\Enums\JobCategory;
use App\Enums\VacancyStatus;
use App\Models\Department;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vacancy>
 */
class VacancyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->randomElement(['Lecturer II', 'Senior Lecturer', 'Assistant Registrar', 'Medical Laboratory Scientist', 'Nursing Officer II']),
            'department_id' => Department::factory(),
            'category' => fake()->randomElement(JobCategory::cases()),
            'employment_type' => EmploymentType::Permanent,
            'grade_level' => 'CONUASS 3',
            'positions' => fake()->numberBetween(1, 4),
            'summary' => fake()->sentence(18),
            'description' => fake()->paragraphs(2, true),
            'responsibilities' => fake()->paragraphs(1, true),
            'requirements' => fake()->paragraphs(1, true),
            'opens_at' => today()->subDays(3),
            'closes_at' => today()->addDays(21),
        ];
    }

    public function published(): static
    {
        return $this->state(fn () => ['status' => VacancyStatus::Published, 'published_at' => now()]);
    }

    public function closed(): static
    {
        return $this->state(fn () => ['status' => VacancyStatus::Closed]);
    }
}
