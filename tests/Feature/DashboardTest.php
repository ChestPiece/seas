<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 10:00');
        $this->section = Section::factory()->create();
    }

    private function student(string $regNo, ?float $score, string $category = '', string $risk = 'low', string $lastLogin = '2026-12-20'): Enrollment
    {
        $e = Enrollment::factory()->create(['section_id' => $this->section->id, 'student_id' => Student::factory()->create(['reg_no' => $regNo])]);
        $e->lmsActivities()->create(['activity_date' => $lastLogin, 'logins' => 4]);
        $e->attendance()->create(['class_date' => '2026-12-14', 'status' => $score > 50 ? 'present' : 'absent']);
        if ($score !== null) {
            $e->scores()->create(['score' => $score, 'category' => $category, 'risk_level' => $risk, 'model_used' => 'random_forest', 'calculated_at' => now(),
                'indicators' => ['attendance' => 80, 'lms' => 60, 'assignments' => 70, 'marks' => 50, 'quizzes' => null]])
                ->recommendations()->create(['message' => "Tip for $regNo", 'priority' => 'high']);
        }

        return $e;
    }

    public function test_teacher_sees_totals_and_lists(): void
    {
        $this->student('GOOD', 80, 'highly_engaged');
        $this->student('LOW', 40, 'low_engaged', 'medium');
        $this->student('RISK', 30, 'at_risk', 'high', '2026-11-01');
        $this->student('EDGE', 34, 'low_engaged', 'high');
        $this->actingAs($this->section->teacher->user)->get('/teacher/dashboard')->assertOk()
            ->assertViewHas('total', 4)->assertViewHas('averageScore', 46.0)->assertViewHas('averageAttendance', 25)
            ->assertViewHas('categories', ['highly_engaged' => 1, 'moderately_engaged' => 0, 'low_engaged' => 2, 'at_risk' => 1])
            ->assertViewHas('alerts', fn ($rows) => $rows->pluck('student.reg_no')->all() === ['RISK', 'EDGE', 'LOW'])
            ->assertViewHas('inactive', fn ($rows) => $rows->pluck('student.reg_no')->all() === ['RISK']);
    }

    public function test_empty_states_show_a_prompt(): void
    {
        $this->actingAs($this->section->teacher->user)->get('/teacher/dashboard')->assertOk()->assertSee('No analysis yet');
        $this->actingAs($this->userWithRole('teacher'))->get('/teacher/dashboard')->assertOk()->assertSee('no sections yet');
        $this->actingAs($this->userWithRole('student'))->get('/student/dashboard')->assertOk()->assertSee('not enrolled');
        $e = $this->student('NEW', null);
        $this->actingAs($e->student->user)->get('/student/dashboard')->assertOk()->assertSee('No score yet');
    }

    public function test_student_sees_only_own_records(): void
    {
        $mine = $this->student('MINE', 62, 'moderately_engaged');
        $other = $this->student('OTHER', 30, 'at_risk', 'high');
        $foreign = Enrollment::factory()->create(['student_id' => $other->student_id]);
        $quiz = Assessment::factory()->create(['section_id' => $this->section->id, 'title' => 'Quiz 7']);
        $quiz->results()->create(['enrollment_id' => $mine->id, 'obtained_marks' => 6]);

        $this->actingAs($mine->student->user);
        foreach (['dashboard', 'courses', 'attendance', 'assessments', 'suggestions'] as $page) {
            $this->get("/student/$page")->assertOk()->assertDontSee('OTHER')->assertDontSee('Tip for OTHER');
        }
        $this->get('/student/dashboard')->assertSee('62')->assertSee('Moderately Engaged')->assertSee('Quiz 7')->assertSee('6 / 10')->assertSee('Tip for MINE')->assertSee('No data');
        $this->get("/student/dashboard?section=$foreign->section_id")->assertNotFound();
        $this->get("/teacher/students/$mine->id")->assertForbidden();

        $tip = $mine->latestScore->recommendations->first();
        $this->post("/student/suggestions/$tip->id/read");
        $this->assertTrue($tip->refresh()->is_read);
        $theirs = $other->latestScore->recommendations->first();
        $this->post("/student/suggestions/$theirs->id/read")->assertNotFound();
        $this->assertFalse($theirs->refresh()->is_read);
    }

    public function test_teacher_opens_only_own_students(): void
    {
        $e = $this->student('EDGE', 74, 'highly_engaged');
        $this->actingAs($this->section->teacher->user)->get("/teacher/students/$e->id")->assertOk()->assertSee('Score band: Moderately Engaged');
        $this->get('/teacher/sections')->assertOk()->assertSee('Database Systems');
        $this->get('/teacher/analysis')->assertOk()->assertSee('synthetic');
        $this->get('/teacher/students/'.Enrollment::factory()->create()->id)->assertForbidden();
        $this->get('/teacher/dashboard?section='.Section::factory()->create()->id)->assertForbidden();
    }

    public function test_query_count_does_not_grow_with_students(): void
    {
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/teacher/dashboard')->assertOk();
            $this->get('/reports')->assertOk();

            return count(DB::getQueryLog());
        };
        $this->actingAs($this->section->teacher->user);
        foreach (range(1, 3) as $i) {
            $this->student("S$i", 30, 'at_risk', 'high');
        }
        $count(); // the first request also loads the signed in teacher once
        $few = $count();
        foreach (range(4, 200) as $i) {
            $this->student("S$i", 30, 'at_risk', 'high');
        }
        $this->assertSame($few, $count());
    }
}
