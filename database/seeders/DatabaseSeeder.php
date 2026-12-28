<?php

namespace Database\Seeders;

use App\Models\Assessment;
use App\Models\Course;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Demo data. All people are fictional and all numbers are synthetic.
 * Each student has a hidden engagement level (0 to 1) that drives every record, so the data looks consistent.
 */
class DatabaseSeeder extends Seeder
{
    private const FIRST = ['Ali', 'Sana', 'Usman', 'Hira', 'Bilal', 'Fatima', 'Hamza', 'Zainab', 'Ahmed', 'Maryam', 'Omar', 'Noor', 'Saad', 'Iqra', 'Danish'];

    private const LAST = ['Raza', 'Iqbal', 'Khalid', 'Batool'];

    private Randomizer $rand;

    public function run(): void
    {
        $this->rand = new Randomizer(new Mt19937(42));
        $password = Hash::make(config('seas.demo_password'));
        $user = fn (string $role, string $email, string $name) => User::create(['role' => $role, 'email' => $email, 'name' => $name, 'password' => $password]);

        $user('admin', 'admin@seas.edu.pk', 'System Admin');
        $teachers = [];
        foreach (['Ayesha Khan', 'Imran Siddiqui', 'Nadia Farooq'] as $i => $name) {
            $teachers[] = Teacher::create([
                'user_id' => $user('teacher', $i ? 'teacher'.($i + 1).'@seas.edu.pk' : 'teacher@seas.edu.pk', $name)->id,
                'employee_no' => 'EMP-00'.($i + 1), 'department' => 'Computer Science', 'phone' => '0300-000000'.($i + 1),
            ]);
        }

        $students = $levels = [];
        for ($i = 0; $i < 60; $i++) {
            $name = self::FIRST[$i % 15].' '.self::LAST[intdiv($i, 15)];
            $student = Student::create([
                'user_id' => $user('student', $i ? 'student'.($i + 1).'@seas.edu.pk' : 'student@seas.edu.pk', $name)->id,
                'reg_no' => 'BC2502'.str_pad($i + 1, 5, '0', STR_PAD_LEFT), 'program' => 'BSCS', 'batch' => 'Fall 2025',
            ]);
            $students[] = $student->id;
            // 30% high, 40% moderate, 17% low, 13% very low. The first student is moderate for the demo login.
            $roll = $i ? $this->rand->getInt(1, 100) : 50;
            $base = match (true) {
                $roll <= 30 => 0.9, $roll <= 70 => 0.66, $roll <= 87 => 0.42, default => 0.2
            };
            $levels[$student->id] = $this->near($base, 0.07);
        }

        $semester = Semester::create(['title' => 'Fall 2026', 'start_date' => '2026-10-19', 'end_date' => '2027-02-28', 'is_active' => true]);
        $courses = collect([['CS301', 'Database Systems'], ['CS401', 'Software Engineering'], ['CS205', 'Data Structures']])
            ->map(fn ($c) => Course::create(['code' => $c[0], 'title' => $c[1], 'credit_hours' => 3]));

        // [course, teacher, section, first student, number of students]
        foreach ([[0, 0, 'A', 0, 45], [0, 1, 'B', 45, 15], [1, 0, 'A', 0, 25], [2, 2, 'A', 20, 30]] as [$c, $t, $name, $from, $count]) {
            $section = Section::create(['course_id' => $courses[$c]->id, 'semester_id' => $semester->id, 'teacher_id' => $teachers[$t]->id, 'name' => $name]);
            $this->fillSection($section, array_slice($students, $from, $count), $levels);
        }
    }

    private function fillSection(Section $section, array $studentIds, array $levels): void
    {
        $start = Carbon::parse('2026-10-19');
        $assessments = [];
        foreach ([['Quiz 1', 'quiz', 10, 2], ['Assignment 1', 'assignment', 20, 3], ['Quiz 2', 'quiz', 10, 4], ['Midterm', 'midterm', 40, 5],
            ['Assignment 2', 'assignment', 20, 6], ['Quiz 3', 'quiz', 10, 7], ['Assignment 3', 'assignment', 20, 8], ['Quiz 4', 'quiz', 10, 9]] as [$title, $type, $total, $week]) {
            $assessments[] = Assessment::create(['section_id' => $section->id, 'title' => $title, 'type' => $type, 'total_marks' => $total,
                'due_date' => $start->copy()->addWeeks($week)->addDays(4)->toDateString()]);
        }

        $rows = ['attendance' => [], 'lms_activities' => [], 'assessment_results' => [], 'submissions' => []];
        foreach ($studentIds as $studentId) {
            $level = $levels[$studentId];
            $id = $section->enrollments()->create(['student_id' => $studentId, 'enrolled_on' => $start])->id;
            $base = ['enrollment_id' => $id, 'created_at' => $start, 'updated_at' => $start];

            for ($week = 0; $week < 10; $week++) {
                foreach ([0, 2] as $day) {
                    $rows['attendance'][] = $base + ['class_date' => $start->copy()->addWeeks($week)->addDays($day)->toDateString(),
                        'status' => $this->chance(0.25 + 0.72 * $level) ? ($this->chance(0.1) ? 'late' : 'present') : ($this->chance(0.12) ? 'leave' : 'absent')];
                }
                foreach ([0, 2, 5] as $day) {
                    $logins = (int) round($this->near(2.0 * $level, 0.7));
                    $date = $start->copy()->addWeeks($week)->addDays($day);
                    $rows['lms_activities'][] = $base + ['activity_date' => $date->toDateString(), 'logins' => $logins,
                        'lecture_views' => $logins ? (int) round($this->near(1.6 * $level, 0.6)) : 0,
                        'study_minutes' => $logins ? (int) round($this->near(70 * $level, 12)) : 0,
                        'activity_count' => $logins ? (int) round($this->near(4 * $level, 1)) : 0,
                        'last_login_at' => $logins ? $date->copy()->setTime($this->rand->getInt(9, 22), $this->rand->getInt(0, 59))->toDateTimeString() : null];
                }
            }
            foreach ($assessments as $a) {
                $done = $a->type->value === 'midterm' ? $this->chance(0.7 + 0.3 * $level) : $this->chance(0.15 + 0.9 * $level);
                $rows['assessment_results'][] = $base + ['assessment_id' => $a->id, 'attempted' => $done,
                    'obtained_marks' => $done ? round(min(1, $this->near(0.3 + 0.65 * $level, 0.08)) * $a->total_marks) : 0];
                if ($a->type->value === 'assignment') {
                    $status = ! $done ? 'missing' : ($this->chance($level) ? 'on_time' : ($this->chance(0.7) ? 'late' : 'resubmitted'));
                    $rows['submissions'][] = $base + ['assessment_id' => $a->id, 'status' => $status, 'submitted_at' => match ($status) {
                        'missing' => null, 'on_time' => $a->due_date->copy()->subDay()->setTime(20, 0)->toDateTimeString(),
                        default => $a->due_date->copy()->addDays(2)->setTime(20, 0)->toDateTimeString(),
                    }];
                }
            }
        }
        foreach ($rows as $table => $data) {
            foreach (array_chunk($data, 500) as $chunk) {
                DB::table($table)->insert($chunk);
            }
        }
    }

    private function chance(float $p): bool
    {
        return $this->rand->getInt(0, 9999) < $p * 10000;
    }

    /** Roughly normal value around $mean, never below zero. */
    private function near(float $mean, float $sd): float
    {
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += $this->rand->getInt(0, 10000) / 10000;
        }

        return max(0, $mean + ($sum - 6) * $sd);
    }
}
