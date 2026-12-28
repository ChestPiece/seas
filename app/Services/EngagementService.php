<?php

namespace App\Services;

use App\Enums\Category;
use App\Enums\RiskLevel;
use App\Models\Section;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Process;

/** Collects raw counts, lets ml/predict.py score them, and stores the result. */
class EngagementService
{
    public function __construct(private RecommendationService $recommendations) {}

    /** @return array{scored: int, skipped: int} */
    public function analyse(Section $section): array
    {
        $raw = $this->rawCounts($section);
        if (! $raw) {
            throw new AnalysisFailed('No students are enrolled in this section.');
        }
        $results = $this->runPython($raw);
        $scored = array_filter($results, fn ($r) => $r['score'] !== null);
        if (! $scored) {
            throw new AnalysisFailed('There is no attendance, marks, submission or activity data in this section yet.');
        }

        DB::transaction(function () use ($scored, $raw, $section) {
            $enrollments = $section->enrollments()->get()->keyBy('id');
            foreach ($scored as $id => $r) {
                $category = Category::from($r['category']);
                $enrollments[$id]->scores()->create([
                    'score' => $r['score'], 'category' => $category, 'risk_level' => RiskLevel::fromScore($r['score'], $category),
                    'model_used' => $r['model_used'], 'indicators' => $r['indicators'], 'calculated_at' => now(),
                ])->recommendations()->createMany($this->recommendations->for($raw[$id], $r['indicators']));
            }
        });

        return ['scored' => count($scored), 'skipped' => count($results) - count($scored)];
    }

    /** One query per table, so the cost does not grow with the number of students. */
    private function rawCounts(Section $section): array
    {
        $ids = $section->enrollments()->pluck('id');
        $attendance = DB::table('attendance')->whereIn('enrollment_id', $ids)->groupBy('enrollment_id')
            ->selectRaw("enrollment_id, sum(status in ('present','late')) attended, sum(status <> 'leave') classes")->get()->keyBy('enrollment_id');
        $lms = DB::table('lms_activities')->whereIn('enrollment_id', $ids)->groupBy('enrollment_id')
            ->selectRaw('enrollment_id, sum(logins) logins, sum(lecture_views) lecture_views, sum(study_minutes) study_minutes, sum(activity_count) activity_count, min(activity_date) first_day, max(activity_date) last_day')
            ->get()->keyBy('enrollment_id');
        $weeks = $lms->isEmpty() ? 0 : (int) ceil((Carbon::parse($lms->min('first_day'))->diffInDays(Carbon::parse($lms->max('last_day'))) + 1) / 7);

        $results = DB::table('assessment_results')->whereIn('enrollment_id', $ids)->get();
        $submissions = DB::table('submissions')->whereIn('enrollment_id', $ids)->get();
        $recorded = $results->pluck('assessment_id')->merge($submissions->pluck('assessment_id'))->unique()->flip();
        $due = $section->assessments()->orderBy('due_date')->get()->filter(fn ($a) => $a->due_date->lte(today()) || isset($recorded[$a->id]));
        $quizzes = $due->filter(fn ($a) => $a->type->value === 'quiz');
        $tasks = $due->filter(fn ($a) => $a->type->value === 'assignment');
        $totals = $section->assessments()->pluck('total_marks', 'id');
        $results = $results->groupBy('enrollment_id');
        $submissions = $submissions->groupBy('enrollment_id');

        $out = [];
        foreach ($ids as $id) {
            $mine = $results[$id] ?? collect();
            $attempted = $mine->where('attempted', 1)->pluck('assessment_id')->flip();
            $status = ($submissions[$id] ?? collect())->pluck('status', 'assessment_id');
            $byStatus = $tasks->countBy(fn ($a) => $status[$a->id] ?? 'missing');
            $out[$id] = [
                'enrollment_id' => $id,
                'attended' => (int) ($attendance[$id]->attended ?? 0), 'classes' => (int) ($attendance[$id]->classes ?? 0),
                'weeks' => $weeks,
                'logins' => (int) ($lms[$id]->logins ?? 0), 'lecture_views' => (int) ($lms[$id]->lecture_views ?? 0),
                'study_minutes' => (int) ($lms[$id]->study_minutes ?? 0), 'activity_count' => (int) ($lms[$id]->activity_count ?? 0),
                'assignments' => (object) $byStatus->all(),
                'obtained' => (float) $mine->sum('obtained_marks'), 'possible' => (float) $mine->sum(fn ($r) => $totals[$r->assessment_id]),
                'quizzes_attempted' => $quizzes->filter(fn ($a) => isset($attempted[$a->id]))->count(), 'quizzes_total' => $quizzes->count(),
                'open_quizzes' => $quizzes->reject(fn ($a) => isset($attempted[$a->id]))->pluck('title')->values()->all(),
                'missing_tasks' => $tasks->filter(fn ($a) => ($status[$a->id] ?? 'missing') === 'missing')->pluck('title')->values()->all(),
            ];
        }

        return $out;
    }

    /** @return array<int, array> results keyed by enrollment id */
    private function runPython(array $raw): array
    {
        try {
            $run = Process::timeout(60)
                // Python on Windows cannot start without SystemRoot, and "artisan serve" may drop it.
                ->env(['SystemRoot' => getenv('SystemRoot') ?: 'C:\\Windows'])
                ->input(json_encode(['students' => array_values($raw)]))
                ->run([config('seas.python'), base_path('ml/predict.py')]);
        } catch (ProcessTimedOutException) {
            throw new AnalysisFailed('The analysis took too long and was stopped. Old scores are unchanged. Try again.');
        } catch (\Throwable $e) {
            Log::error('Python did not start: '.$e->getMessage());
            throw new AnalysisFailed('Python could not be started. Old scores are unchanged. Check SEAS_PYTHON in the .env file.');
        }
        if ($run->errorOutput() !== '') {
            Log::warning('ml/predict.py: '.$run->errorOutput());
        }

        $results = collect(json_decode($run->output(), true)['results'] ?? [])->keyBy('enrollment_id');
        $valid = $run->successful() && $results->keys()->sort()->values()->all() === collect($raw)->keys()->sort()->values()->all()
            && $results->every(fn ($r) => array_key_exists('score', $r) && isset($r['indicators'], $r['model_used'])
                && ($r['score'] === null || (is_numeric($r['score']) && Category::tryFrom((string) $r['category']))));
        if (! $valid) {
            throw new AnalysisFailed('The Python module failed. Old scores are unchanged. Run setup.bat again, or see storage/logs/laravel.log.');
        }

        return $results->all();
    }
}
