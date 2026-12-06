<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\Vacancy;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'vacancy_id' => Vacancy::factory()->published(),
            'title' => 'Mr',
            'surname' => fake()->lastName(),
            'first_name' => fake()->firstName(),
            'other_names' => null,
            'email' => fake()->unique()->safeEmail(),
            'phone' => '0803'.fake()->numerify('#######'),
            'gender' => 'male',
            'date_of_birth' => '1990-05-14',
            'marital_status' => 'single',
            'nationality' => 'Nigerian',
            'state_of_origin' => 'Benue',
            'lga' => 'Otukpo',
            'address' => fake()->address(),
            'highest_qualification' => 'M.Sc.',
            'discipline' => 'Public Health',
            'institution' => 'University of Nigeria, Nsukka',
            'graduation_year' => 2016,
            'years_of_experience' => 5,
            'cv_path' => 'applications/cv/sample.pdf',
            'credentials_path' => 'applications/credentials/sample.pdf',
            'photo_path' => 'applications/photos/sample.jpg',
        ];
    }
}
