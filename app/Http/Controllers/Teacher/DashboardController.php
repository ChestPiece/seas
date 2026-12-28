<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\Category;
use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class DashboardController extends Controller
{
    use PicksSection;

    public function index(Request $request, StatsService $stats)
    {
        [$sections, $section] = $this->sections($request);
        if (! $section) {
            return view('teacher.dashboard', ['section' => null]);
        }
        $enrollments = $section->enrollments()->with('student.user', 'latestScore')->get();
        $ids = $enrollments->pluck('id');
        $scores = $enrollments->pluck('latestScore')->filter();
        $lastLogins = $stats->lastLogins($ids);
        $cutoff = $lastLogins->max()?->copy()->subDays(config('seas.inactive_days'));

        return view('teacher.dashboard', [
            'sections' => $sections,
            'section' => $section,
            'total' => $enrollments->count(),
            'averageScore' => $scores->isEmpty() ? null : round($scores->avg('score'), 1),
            'averageAttendance' => $stats->attendancePercent($ids),
            'categories' => collect(Category::cases())->mapWithKeys(fn ($c) => [$c->value => $scores->where('category', $c)->count()])->all(),
            'calculatedAt' => $scores->max('calculated_at'),
            // Weak students, plus anyone the score itself puts at high risk.
            'alerts' => $enrollments->filter(fn ($e) => $e->latestScore && (in_array($e->latestScore->category, [Category::LowEngaged, Category::AtRisk]) || $e->latestScore->risk_level->value === 'high'))
                ->sortBy('latestScore.score')->values(),
            'inactive' => $cutoff ? $enrollments->filter(fn ($e) => ! isset($lastLogins[$e->id]) || $lastLogins[$e->id]->lt($cutoff))->values() : collect(),
            'lastLogins' => $lastLogins,
            'missing' => $stats->missingAssignments($section, $ids),
            'logins' => $stats->weeklyLogins($ids),
            'attendanceTrend' => $stats->weeklyAttendance($ids),
            'marks' => $stats->assessmentAverages($ids),
        ]);
    }

    public function sectionList(Request $request)
    {
        [$sections] = $this->sections($request);

        return view('teacher.sections', ['sections' => $sections->isEmpty() ? $sections : $sections->toQuery()->with('course', 'semester')->withCount(['enrollments', 'assessments'])->get()]);
    }

    public function analysis(Request $request)
    {
        [$sections, $section] = $this->sections($request);
        $runs = $section
            ? $section->enrollments()->join('engagement_scores', 'enrollment_id', '=', 'enrollments.id')->toBase()->groupBy('calculated_at')->orderByDesc('calculated_at')
                ->limit(10)->selectRaw('calculated_at, count(*) students, avg(score) average')->get()
            : collect();
        $metrics = json_decode((string) @file_get_contents(base_path('ml/artifacts/metrics.json')), true);

        return view('teacher.analysis', compact('sections', 'section', 'runs', 'metrics'));
    }

    public function student(Enrollment $enrollment, StatsService $stats)
    {
        Gate::authorize('manage', $enrollment->section);

        return view('teacher.student', $stats->profile($enrollment));
    }
}
