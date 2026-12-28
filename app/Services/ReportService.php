<?php

namespace App\Services;

use App\Enums\Category;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** The page and every export read from rows(), so they always show the same data. */
class ReportService
{
    public const TYPES = ['section' => 'Section wise', 'course' => 'Course wise', 'student' => 'Student wise'];

    public const COLUMNS = [
        'section' => ['Student ID', 'Name', 'Course', 'Section', 'Semester', 'Score', 'Attendance %', 'Category', 'Risk level'],
        'course' => ['Course', 'Title', 'Section', 'Semester', 'Teacher', 'Students', 'Average score', 'Average attendance %', 'Highly Engaged', 'Moderately Engaged', 'Low Engaged', 'At Risk'],
        'student' => ['Student ID', 'Name', 'Course', 'Section', 'Semester', 'Score', 'Attendance %', 'LMS %', 'Assignments %', 'Marks %', 'Quizzes %', 'Category', 'Risk level'],
    ];

    /** Sections the viewer may report on. */
    public function sections(User $viewer): Builder
    {
        return Section::with('course', 'semester', 'teacher.user')
            ->when($viewer->role->value !== 'admin', fn ($q) => $q->where('teacher_id', $viewer->teacher?->id ?? 0));
    }

    /** @param array{semester?: int, course?: int, section?: int, category?: string, risk?: string, student?: string} $filters */
    public function rows(string $type, array $filters, User $viewer): Collection
    {
        $f = array_filter($filters);
        $sections = $this->sections($viewer)
            ->when($f['semester'] ?? null, fn ($q, $v) => $q->where('semester_id', $v))
            ->when($f['course'] ?? null, fn ($q, $v) => $q->where('course_id', $v))
            ->when($f['section'] ?? null, fn ($q, $v) => $q->whereKey($v))
            ->get()->sortBy(fn ($s) => [$s->course->code, $s->name, $s->id])->keyBy('id');

        $enrollments = Enrollment::with('student.user', 'latestScore')->whereIn('section_id', $sections->keys())
            ->when($f['student'] ?? null, fn ($q, $v) => $q->whereHas('student', fn ($s) => $s->where('reg_no', strtoupper($v))))
            ->get()
            ->filter(fn ($e) => (! isset($f['category']) || $e->latestScore?->category->value === $f['category'])
                && (! isset($f['risk']) || $e->latestScore?->risk_level->value === $f['risk']))
            ->sortBy('student.reg_no')->groupBy('section_id');

        return $sections->flatMap(function (Section $s) use ($enrollments, $type) {
            $mine = $enrollments[$s->id] ?? collect();

            return $type === 'course' ? [$this->summary($s, $mine)] : $mine->map(fn ($e) => $this->line($s, $e, $type))->values();
        })->values();
    }

    private function line(Section $s, Enrollment $e, string $type): array
    {
        $score = $e->latestScore;
        $i = $score?->indicators ?? [];
        $values = [
            'Student ID' => $e->student->reg_no, 'Name' => $e->student->user->name,
            'Course' => $s->course->code, 'Section' => $s->name, 'Semester' => $s->semester->title,
            'Score' => $score?->score, 'Attendance %' => $i['attendance'] ?? null, 'LMS %' => $i['lms'] ?? null, 'Assignments %' => $i['assignments'] ?? null,
            'Marks %' => $i['marks'] ?? null, 'Quizzes %' => $i['quizzes'] ?? null,
            'Category' => $score?->category->label() ?? 'No data', 'Risk level' => $score?->risk_level->label() ?? '',
        ];

        return array_intersect_key($values, array_flip(self::COLUMNS[$type]));
    }

    private function summary(Section $s, Collection $enrollments): array
    {
        $scores = $enrollments->pluck('latestScore')->filter();
        $average = fn (string $key) => ($v = $scores->avg($key)) === null ? null : round($v, 1);

        return [
            'Course' => $s->course->code, 'Title' => $s->course->title, 'Section' => $s->name, 'Semester' => $s->semester->title, 'Teacher' => $s->teacher->user->name,
            'Students' => $enrollments->count(), 'Average score' => $average('score'), 'Average attendance %' => $average('indicators.attendance'),
        ] + collect(Category::cases())->mapWithKeys(fn ($c) => [$c->label() => $scores->where('category', $c)->count()])->all();
    }
}
