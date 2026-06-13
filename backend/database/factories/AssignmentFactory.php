<?php

namespace Database\Factories;

use App\Models\Assignment;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssignmentFactory extends Factory
{
    protected $model = Assignment::class;

    public function definition(): array
    {
        return [
            'section_id' => Section::factory(),
            'title' => 'Assignment ' . fake()->word(),
            'description' => fake()->sentence(),
            'max_score' => fake()->numberBetween(10, 100),
            'due_date' => fake()->dateTimeBetween('+1 days', '+1 week'),
        ];
    }
}
