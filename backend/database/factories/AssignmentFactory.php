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
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->paragraph(),
            'max_score' => $this->faker->numberBetween(10, 100),
            'due_date' => $this->faker->dateTimeBetween('+1 days', '+1 month')->format('Y-m-d H:i:s'),
        ];
    }
}
