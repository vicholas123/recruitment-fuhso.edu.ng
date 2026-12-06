<?php

namespace Database\Factories;

use App\Models\Application;
use App\Models\ApplicationMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApplicationMessage>
 */
class ApplicationMessageFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'application_id' => Application::factory(),
            'subject' => fake()->sentence(5),
            'body' => fake()->paragraph(),
        ];
    }
}
