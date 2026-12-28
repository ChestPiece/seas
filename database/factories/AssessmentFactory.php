<?php

namespace Database\Factories;

use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

class AssessmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'section_id' => Section::factory(),
            'type' => 'quiz',
            'title' => fake()->unique()->numerify('Quiz ###'),
            'total_marks' => 10,
            'due_date' => '2026-10-01',
        ];
    }
}
