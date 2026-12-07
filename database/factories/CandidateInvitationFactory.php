<?php

namespace Database\Factories;

use App\Models\CandidateInvitation;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CandidateInvitation>
 */
class CandidateInvitationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => CandidateInvitation::APPLY,
            'vacancy_id' => Vacancy::factory()->published(),
            'title' => 'Dr',
            'surname' => fake()->lastName(),
            'first_name' => fake()->firstName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '08031234567',
        ];
    }
}
