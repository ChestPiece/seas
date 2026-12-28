<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Enrollment;
use App\Models\EngagementScore;
use App\Models\Section;
use App\Models\Student;
use App\Services\EngagementService;
use App\Services\ImportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class EngagementTest extends TestCase
{
    use RefreshDatabase;

    private Section $section;

    private Enrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 10:00');
        $this->section = Section::factory()->create();
        $this->enrollment = $this->enroll('BC1');
        $this->actingAs($this->section->teacher->user);
    }

    private function enroll(string $regNo): Enrollment
    {
        return Enrollment::factory()->create(['section_id' => $this->section->id, 'student_id' => Student::factory()->create(['reg_no' => $regNo])]);
    }

    /** 10 classes with 8 attended, one leave, two quizzes with one attempted, two assignments with one missing. */
    private function fillData(): void
    {
        foreach (['Quiz 1' => 'quiz', 'Quiz 2' => 'quiz', 'Assignment 1' => 'assignment', 'Assignment 2' => 'assignment'] as $title => $type) {
            Assessment::factory()->create(['section_id' => $this->section->id, 'title' => $title, 'type' => $type, 'total_marks' => 10]);
        }
        Assessment::factory()->create(['section_id' => $this->section->id, 'title' => 'Quiz 3', 'due_date' => '2027-01-20']);
        $rows = [];
        for ($d = 1; $d <= 11; $d++) {
            $rows["r$d"] = ['reg_no' => 'BC1', 'class_date' => sprintf('2026-10-%02d', $d), 'status' => $d <= 7 ? 'present' : ($d === 8 ? 'late' : ($d === 11 ? 'leave' : 'absent')), 'remarks' => ''];
        }
        $this->import('attendance', $rows);
        $this->import('lms', array_map(fn ($day) => ['reg_no' => 'BC1', 'activity_date' => $day, 'logins' => '5', 'lecture_views' => '1', 'study_minutes' => '180', 'activity_count' => '10', 'last_login_at' => ''], ['2026-10-05', '2026-10-18']));
        $this->import('marks', [
            ['reg_no' => 'BC1', 'assessment' => 'Quiz 1', 'obtained_marks' => '8', 'attempted' => 'yes'],
            ['reg_no' => 'BC1', 'assessment' => 'Quiz 2', 'obtained_marks' => '', 'attempted' => 'no'],
        ]);
        $this->import('submissions', [['reg_no' => 'BC1', 'assessment' => 'Assignment 1', 'status' => 'late', 'submitted_at' => '']]);
    }

    private function import(string $type, array $rows): void
    {
        $this->assertSame([], app(ImportService::class)->import($type, $this->section->fresh(), $rows)->errors);
    }

    private function fakePython(array $change = []): void
    {
        Process::fake(function ($process) use ($change) {
            $students = json_decode($process->input, true)['students'];

            return Process::result(json_encode(['results' => array_map(fn ($s) => $change + [
                'enrollment_id' => $s['enrollment_id'], 'score' => 30.5, 'category' => 'low_engaged', 'model_used' => 'random_forest',
                'indicators' => ['attendance' => 30, 'lms' => 50, 'assignments' => 30, 'marks' => 40, 'quizzes' => 50],
            ], $students)]));
        });
    }

    public function test_real_python_scores_the_section_end_to_end(): void
    {
        $this->fillData();
        $this->enroll('EMPTY'); // has no records at all
        $this->post("/teacher/sections/{$this->section->id}/analyse")->assertSessionHasNoErrors()->assertSessionHas('ok');

        $score = $this->enrollment->latestScore;
        // attendance 8/10, lms mean(100,25,100,100) over 2 weeks, assignments (60+0)/2, marks 8/20, quizzes 1/2 (Quiz 3 is not due)
        $this->assertEquals(['attendance' => 80, 'lms' => 81.25, 'assignments' => 30, 'marks' => 40, 'quizzes' => 50], $score->indicators);
        $this->assertSame(57.75, $score->score);
        $this->assertContains($score->model_used, ['random_forest', 'decision_tree']);
        $messages = $score->recommendations->pluck('message')->implode("\n");
        foreach (['pending lectures', 'Attempt Quiz 2', 'Submit Assignment 2', 'Revise weak topics'] as $text) {
            $this->assertStringContainsString($text, $messages);
        }
        foreach (['Improve attendance', 'Quiz 1', 'Quiz 3', 'Assignment 1'] as $text) {
            $this->assertStringNotContainsString($text, $messages);
        }
        // EMPTY has two due quizzes and two due assignments but no attempts, so it is scored on those as zero.
        $this->assertSame('at_risk', Enrollment::latest('id')->first()->latestScore->category->value);
    }

    public function test_a_section_without_any_data_is_reported_not_scored(): void
    {
        $this->post("/teacher/sections/{$this->section->id}/analyse")->assertSessionHasErrors('analysis');
        $this->assertDatabaseCount('engagement_scores', 0);
    }

    public function test_each_run_keeps_history_and_low_scores_are_high_risk(): void
    {
        $this->fillData();
        $this->fakePython();
        app(EngagementService::class)->analyse($this->section);
        app(EngagementService::class)->analyse($this->section);
        $this->assertSame(2, $this->enrollment->scores()->count());
        $score = $this->enrollment->latestScore;
        $this->assertSame('low_engaged', $score->category->value);
        $this->assertSame('high', $score->risk_level->value);
        $this->assertStringContainsString('Improve attendance', $score->recommendations->first()->message);
        $this->assertSame('high', $score->recommendations->first()->priority->value);
    }

    public function test_python_problems_show_a_message_and_keep_old_scores(): void
    {
        $this->fillData();
        $this->fakePython();
        app(EngagementService::class)->analyse($this->section);
        $before = EngagementScore::count();

        $problems = [
            'crash' => fn () => Process::result(errorOutput: 'Traceback', exitCode: 1),
            'garbage' => fn () => Process::result('not json'),
            'wrong category' => fn () => Process::result(json_encode(['results' => [['enrollment_id' => $this->enrollment->id, 'score' => 50, 'category' => 'great', 'model_used' => 'x', 'indicators' => []]]])),
            'unknown student' => fn () => Process::result(json_encode(['results' => [['enrollment_id' => 999, 'score' => 50, 'category' => 'at_risk', 'model_used' => 'x', 'indicators' => []]]])),
            'timeout' => fn ($p) => throw new ProcessTimedOutException(new \Symfony\Component\Process\Exception\ProcessTimedOutException(new \Symfony\Component\Process\Process(['python']), 1), Process::result()),
        ];
        foreach ($problems as $name => $problem) {
            Process::swap(new \Illuminate\Process\Factory);
            Process::fake($problem);
            $this->post("/teacher/sections/{$this->section->id}/analyse")->assertSessionHasErrors('analysis');
            $this->assertSame($before, EngagementScore::count(), $name);
        }
    }

    public function test_missing_python_shows_a_message(): void
    {
        $this->fillData();
        config(['seas.python' => 'C:/nowhere/python.exe']);
        $this->post("/teacher/sections/{$this->section->id}/analyse")->assertSessionHasErrors('analysis');
        $this->assertDatabaseCount('engagement_scores', 0);
    }

    public function test_another_teachers_section_cannot_be_analysed(): void
    {
        $this->post('/teacher/sections/'.Section::factory()->create()->id.'/analyse')->assertForbidden();
    }
}
