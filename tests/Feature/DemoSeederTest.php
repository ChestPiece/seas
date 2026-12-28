<?php

namespace Tests\Feature;

use App\Models\Section;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use DatabaseMigrations;

    public function test_seed_is_complete_and_repeatable(): void
    {
        $this->seed();
        $first = $this->snapshot();
        $this->assertSame([1, 3, 60, 3, 4], [$first['semesters'], $first['teachers'], $first['students'], $first['courses'], $first['sections']]);
        $this->assertSame(45, Section::first()->enrollments()->count());
        foreach (Section::all() as $section) {
            $ids = $section->enrollments()->pluck('id');
            foreach (['attendance', 'lms_activities', 'assessment_results', 'submissions'] as $table) {
                $this->assertGreaterThan(0, DB::table($table)->whereIn('enrollment_id', $ids)->count(), $table);
            }
        }
        $this->artisan('migrate:fresh', ['--seed' => true]);
        $this->assertSame($first, $this->snapshot());
    }

    private function snapshot(): array
    {
        $out = [];
        foreach (['semesters', 'teachers', 'students', 'courses', 'sections', 'enrollments', 'attendance', 'lms_activities', 'assessments', 'assessment_results', 'submissions'] as $table) {
            $out[$table] = DB::table($table)->count();
        }

        return $out + ['marks' => DB::table('assessment_results')->sum('obtained_marks'), 'minutes' => DB::table('lms_activities')->sum('study_minutes')];
    }
}
