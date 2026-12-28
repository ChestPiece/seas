<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\Section;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Numbers behind the dashboards. Works for a whole section or for one student. */
class StatsService
{
    /** Logins per student for each week. */
    public function weeklyLogins(Collection $enrollmentIds): array
    {
        $rows = DB::table('lms_activities')->whereIn('enrollment_id', $enrollmentIds)
            ->groupBy('activity_date')->orderBy('activity_date')->selectRaw('activity_date day, sum(logins) value')->get();

        return $this->byWeek($rows, fn ($week) => round($week->sum('value') / max(1, $enrollmentIds->count()), 1));
    }

    /** Attendance percentage for each week. */
    public function weeklyAttendance(Collection $enrollmentIds): array
    {
        $rows = DB::table('attendance')->whereIn('enrollment_id', $enrollmentIds)->where('status', '<>', 'leave')->groupBy('class_date')->orderBy('class_date')
            ->selectRaw("class_date day, sum(status in ('present','late')) attended, count(*) total")->get();

        return $this->byWeek($rows, fn ($week) => round(100 * $week->sum('attended') / $week->sum('total')));
    }

    /** Average percentage of marks in each assessment that has results. */
    public function assessmentAverages(Collection $enrollmentIds): array
    {
        $rows = DB::table('assessment_results')->join('assessments', 'assessments.id', '=', 'assessment_id')->whereIn('enrollment_id', $enrollmentIds)
            ->groupBy('assessments.id', 'title', 'total_marks', 'due_date')->orderBy('due_date')
            ->selectRaw('title, 100 * avg(obtained_marks) / total_marks value')->get();

        return ['labels' => $rows->pluck('title')->all(), 'values' => $rows->map(fn ($r) => round($r->value))->all()];
    }

    public function attendancePercent(Collection $enrollmentIds): ?int
    {
        $row = DB::table('attendance')->whereIn('enrollment_id', $enrollmentIds)->where('status', '<>', 'leave')
            ->selectRaw("sum(status in ('present','late')) attended, count(*) total")->first();

        return $row->total ? (int) round(100 * $row->attended / $row->total) : null;
    }

    /** Missing assignments per enrollment: due assignments without a delivered submission. */
    public function missingAssignments(Section $section, Collection $enrollmentIds): Collection
    {
        $due = $section->assessments()->where('type', 'assignment')
            ->where(fn ($q) => $q->whereDate('due_date', '<=', today())->orWhereHas('submissions'))->pluck('id');
        $delivered = DB::table('submissions')->whereIn('assessment_id', $due)->whereIn('enrollment_id', $enrollmentIds)
            ->where('status', '<>', 'missing')->groupBy('enrollment_id')->selectRaw('enrollment_id, count(*) n')->pluck('n', 'enrollment_id');

        return $enrollmentIds->mapWithKeys(fn ($id) => [$id => $due->count() - ($delivered[$id] ?? 0)]);
    }

    /** Last day with a login per enrollment. */
    public function lastLogins(Collection $enrollmentIds): Collection
    {
        return DB::table('lms_activities')->whereIn('enrollment_id', $enrollmentIds)->where('logins', '>', 0)
            ->groupBy('enrollment_id')->selectRaw('enrollment_id, max(activity_date) day')->pluck('day', 'enrollment_id')->map(fn ($d) => Carbon::parse($d));
    }

    /** Everything one student page shows. */
    public function profile(Enrollment $enrollment): array
    {
        $enrollment->load('section.course', 'section.semester', 'student.user', 'latestScore.recommendations', 'results', 'submissions');
        $ids = collect([$enrollment->id]);
        $results = $enrollment->results->keyBy('assessment_id');
        $submissions = $enrollment->submissions->keyBy('assessment_id');

        return [
            'enrollment' => $enrollment,
            'score' => $enrollment->latestScore,
            'assessments' => $enrollment->section->assessments()->orderBy('due_date')->get()->map(fn ($a) => [
                'title' => $a->title, 'type' => $a->type->label(), 'due' => $a->due_date,
                'result' => match (true) {
                    ! isset($results[$a->id]) => 'No result yet',
                    ! $results[$a->id]->attempted => 'Not attempted',
                    default => $results[$a->id]->obtained_marks.' / '.$a->total_marks,
                },
                'submission' => ($submissions[$a->id] ?? null)?->status,
            ]),
            'attendance' => $this->attendancePercent($ids),
            'lastLogin' => $this->lastLogins($ids)->first(),
            'logins' => $this->weeklyLogins($ids),
            'attendanceTrend' => $this->weeklyAttendance($ids),
            'marks' => $this->assessmentAverages($ids),
        ];
    }

    private function byWeek(Collection $rows, callable $value): array
    {
        if ($rows->isEmpty()) {
            return ['labels' => [], 'values' => []];
        }
        $start = Carbon::parse($rows->first()->day);
        $weeks = $rows->groupBy(fn ($r) => intdiv((int) $start->diffInDays(Carbon::parse($r->day)), 7) + 1);

        return ['labels' => $weeks->keys()->map(fn ($w) => "W$w")->all(), 'values' => $weeks->map($value)->values()->all()];
    }
}
