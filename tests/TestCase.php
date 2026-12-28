<?php

namespace Tests;

use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function userWithRole(string $role): User
    {
        return match ($role) {
            'teacher' => Teacher::factory()->create()->user,
            'student' => Student::factory()->create()->user,
            default => User::factory()->create(['role' => $role]),
        };
    }
}
