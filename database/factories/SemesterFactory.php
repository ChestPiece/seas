<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

class SemesterFactory extends Factory
{
    public function definition(): array
    {
        return [
            'title' => fake()->unique()->numerify('Term ####'),
            'start_date' => '2026-09-01',
            'end_date' => '2027-01-31',
        ];
    }
}
