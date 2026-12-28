<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private Section $a;

    private Section $b;

    private Section $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->a = Section::factory()->create(['course_id' => Course::factory()->create(['code' => 'CS301'])]);
        $this->b = Section::factory()->create(['teacher_id' => $this->a->teacher_id, 'course_id' => Course::factory()->create(['code' => 'CS401'])]);
        $this->foreign = Section::factory()->create();
        $ali = Student::factory()->create(['reg_no' => 'BC1', 'user_id' => User::factory()->create(['role' => 'student', 'name' => '=1+1'])]);
        $this->enroll($this->a, $ali, 80, 'highly_engaged', 'low');
        $this->enroll($this->b, $ali, 30, 'at_risk', 'high');
        $this->enroll($this->a, Student::factory()->create(['reg_no' => 'BC2']), 40, 'low_engaged', 'medium');
        $this->enroll($this->a, Student::factory()->create(['reg_no' => 'BC3']), null);
        $this->enroll($this->foreign, Student::factory()->create(['reg_no' => 'BC9']), 90, 'highly_engaged', 'low');
        $this->actingAs($this->a->teacher->user);
    }

    private function enroll(Section $section, Student $student, ?float $score, string $category = '', string $risk = ''): void
    {
        $e = Enrollment::factory()->create(['section_id' => $section->id, 'student_id' => $student->id]);
        if ($score !== null) {
            // an older score that must never appear in a report
            $e->scores()->create(['score' => 1, 'category' => 'at_risk', 'risk_level' => 'high', 'model_used' => 'x', 'indicators' => ['attendance' => 1], 'calculated_at' => now()]);
            $e->scores()->create(['score' => $score, 'category' => $category, 'risk_level' => $risk, 'model_used' => 'x', 'calculated_at' => now(),
                'indicators' => ['attendance' => 66, 'lms' => 60, 'assignments' => 70, 'marks' => 50, 'quizzes' => null]]);
        }
    }

    private function rows(string $type, array $filters = [], ?User $viewer = null)
    {
        return app(ReportService::class)->rows($type, $filters, $viewer ?? $this->a->teacher->user);
    }

    public function test_section_report_and_every_filter(): void
    {
        $ids = fn (array $f) => $this->rows('section', $f)->map(fn ($r) => $r['Student ID'].'/'.$r['Course'])->all();
        $this->assertSame(['BC1/CS301', 'BC2/CS301', 'BC3/CS301', 'BC1/CS401'], $ids([]));
        $this->assertSame(['BC1/CS401'], $ids(['course' => $this->b->course_id]));
        $this->assertSame(['BC1/CS401'], $ids(['section' => $this->b->id]));
        $this->assertSame(['BC1/CS401'], $ids(['semester' => $this->b->semester_id]));
        $this->assertSame(['BC1/CS401'], $ids(['category' => 'at_risk']));
        $this->assertSame(['BC2/CS301'], $ids(['risk' => 'medium']));
        $this->assertSame(['BC1/CS301'], $ids(['course' => $this->a->course_id, 'category' => 'highly_engaged', 'risk' => 'low']));
        $this->assertSame([], $ids(['course' => $this->b->course_id, 'category' => 'highly_engaged']));
        $this->assertSame([], $ids(['section' => $this->foreign->id]));
        $this->assertSame(80.0, $this->rows('section')[0]['Score']);
        $this->assertSame('No data', $this->rows('section')[2]['Category']);
    }

    public function test_course_report_has_one_summary_row_per_section(): void
    {
        $rows = $this->rows('course');
        $this->assertCount(2, $rows);
        $this->assertSame([3, 60.0, 1, 0, 1, 0], array_values(array_intersect_key($rows[0], array_flip(['Students', 'Average score', 'Highly Engaged', 'Moderately Engaged', 'Low Engaged', 'At Risk']))));
    }

    public function test_student_report_shows_every_section_of_one_student(): void
    {
        $rows = $this->rows('student', ['student' => 'bc1']);
        $this->assertSame(['CS301', 'CS401'], $rows->pluck('Course')->all());
        $this->assertSame(66, $rows[0]['Attendance %']);
    }

    public function test_admin_sees_all_sections_and_students_are_refused(): void
    {
        $admin = $this->userWithRole('admin');
        $this->assertCount(5, $this->rows('section', [], $admin));
        $this->actingAs($admin)->get('/reports')->assertOk()->assertSee('BC9');
        $this->actingAs($this->userWithRole('student'))->get('/reports')->assertForbidden();
        $this->get('/reports/export/csv')->assertForbidden();
    }

    public function test_page_shows_rows_and_rejects_bad_filters(): void
    {
        foreach (['section', 'course', 'student'] as $type) {
            $this->get("/reports?type=$type")->assertOk()->assertSee('CS401')->assertDontSee('BC9');
        }
        $this->get('/reports?type=section&category=nonsense')->assertSessionHasErrors('category');
    }

    public function test_exports_match_the_page_and_defuse_formulas(): void
    {
        $csv = $this->get('/reports/export/csv?type=section')->assertOk()->streamedContent();
        $lines = array_map(fn ($l) => str_getcsv($l, escape: ''), explode("\n", trim(substr($csv, 3))));
        $this->assertCount(5, $lines);
        $this->assertSame(array_keys($this->rows('section')[0]), $lines[0]);
        $this->assertContains("'=1+1", $lines[1]);

        $path = tempnam(sys_get_temp_dir(), 'seas');
        file_put_contents($path, $this->get('/reports/export/xlsx?type=section&risk=medium')->assertOk()->streamedContent());
        $sheet = IOFactory::createReader('Xlsx')->load($path)->getActiveSheet();
        $this->assertSame(2, $sheet->getHighestRow());
        $this->assertSame('BC2', $sheet->getCell('A2')->getValue());
        file_put_contents($path, $this->get('/reports/export/xlsx?type=section')->streamedContent());
        $cell = IOFactory::createReader('Xlsx')->load($path)->getActiveSheet()->getCell('B2');
        $this->assertSame(['=1+1', 's'], [$cell->getValue(), $cell->getDataType()]);
        unlink($path);

        $this->assertStringStartsWith('%PDF', $this->get('/reports/export/pdf?type=section')->assertOk()->getContent());
    }

    public function test_empty_result_exports_headers_only(): void
    {
        $csv = $this->get('/reports/export/csv?type=section&section='.$this->foreign->id)->streamedContent();
        $this->assertCount(1, explode("\n", trim($csv)));
        $this->assertStringContainsString('Student ID', $csv);
        $this->get('/reports/export/pdf?type=course&section='.$this->foreign->id)->assertOk();
        $this->get('/reports/export/xlsx?type=student&section='.$this->foreign->id)->assertOk();
    }
}
