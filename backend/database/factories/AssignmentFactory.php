<?php

namespace Database\Factories;

use App\Models\Assignment;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assignment>
 */
class AssignmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'section_id' => \App\Models\Section::factory(),
            'title' => fake()->sentence(),
            'description' => fake()->paragraph(),
            'max_score' => fake()->numberBetween(10, 100),
            'due_date' => fake()->dateTimeBetween('now', '+1 month'),
        ];
    }
}
