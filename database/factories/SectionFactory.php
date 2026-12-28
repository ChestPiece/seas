<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\Semester;
use App\Models\Teacher;
use Illuminate\Database\Eloquent\Factories\Factory;

class SectionFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_id' => Course::factory(),
            'semester_id' => Semester::factory(),
            'teacher_id' => Teacher::factory(),
            'name' => 'A',
        ];
    }
}
