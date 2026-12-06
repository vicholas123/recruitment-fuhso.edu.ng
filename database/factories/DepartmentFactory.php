<?php

namespace Database\Factories;

use App\Enums\DepartmentType;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Department of '.fake()->unique()->words(2, true),
            'type' => fake()->randomElement(DepartmentType::cases()),
        ];
    }
}
