<?php

namespace Tests\Feature;

use App\Models\Assessment;
use App\Models\Attendance;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportTest extends TestCase
{
    use RefreshDatabase;

    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 10:00');
        $this->section = Section::factory()->create();
        foreach (['BC1', 'BC2'] as $reg) {
            Enrollment::factory()->create(['section_id' => $this->section->id, 'student_id' => Student::factory()->create(['reg_no' => $reg])]);
        }
        Assessment::factory()->create(['section_id' => $this->section->id, 'title' => 'Quiz 1', 'total_marks' => 10]);
        Assessment::factory()->create(['section_id' => $this->section->id, 'title' => 'Assignment 1', 'type' => 'assignment', 'total_marks' => 20]);
        $this->actingAs($this->section->teacher->user);
    }

    private function upload(string $type, string $csv, string $name = 'data.csv')
    {
        return $this->post("/teacher/sections/{$this->section->id}/import/$type", ['file' => UploadedFile::fake()->createWithContent($name, $csv)]);
    }

    private function errorsText(): string
    {
        return collect(session('import')['errors'])->map(fn ($e) => implode(': ', $e))->implode("\n");
    }

    public function test_attendance_csv_with_bom_blank_rows_and_every_date_format(): void
    {
        $csv = "\xEF\xBB\xBFReg_No,Class_Date,Status,Remarks\r\nbc1,2026-10-05,Present,\r\n,,,\r\nBC1,06/10/2026,late,bus\r\nBC2,46302,absent,\r\n";
        $this->upload('attendance', $csv)->assertSessionHasNoErrors();
        $this->assertSame(3, session('import')['saved'], $this->errorsText());
        $this->assertSame(['2026-10-05', '2026-10-06', '2026-10-07'], Attendance::orderBy('class_date')->get()->map(fn ($a) => $a->class_date->toDateString())->all());
    }

    public function test_bad_rows_are_listed_and_good_rows_are_saved(): void
    {
        $this->upload('attendance', "reg_no,class_date,status,remarks\nBC1,2026-10-05,present,\nXX9,2026-10-05,present,\nBC1,2026-13-45,present,\nBC1,2026-10-06,maybe,\nBC1,2027-01-05,present,\nBC1,2025-10-06,present,\n");
        $this->assertSame(1, session('import')['saved']);
        $errors = $this->errorsText();
        foreach (['Row 3: Student XX9', 'Row 4: class_date', 'Row 5: status', 'Row 6: class_date', 'Row 7: class_date'] as $text) {
            $this->assertStringContainsString($text, $errors);
        }
        $this->assertDatabaseCount('attendance', 1);
    }

    public function test_marks_rules(): void
    {
        $this->upload('marks', "reg_no,assessment,obtained_marks,attempted\nBC1,quiz 1,8.5,yes\nBC2,Quiz 1,,no\nBC1,Assignment 1,21,yes\nBC2,Assignment 1,-1,yes\nBC1,Quiz 9,5,yes\nBC2,Assignment 1,abc,yes\n");
        $this->assertSame(2, session('import')['saved']);
        $this->assertCount(4, session('import')['errors']);
        $this->assertDatabaseHas('assessment_results', ['obtained_marks' => 8.5, 'attempted' => 1]);
        $this->assertDatabaseHas('assessment_results', ['obtained_marks' => 0, 'attempted' => 0]);
    }

    public function test_lms_and_submissions(): void
    {
        $this->upload('lms', "reg_no,activity_date,logins,lecture_views,study_minutes,activity_count,last_login_at\nBC1,2026-10-05,2,1,60,4,2026-10-05 18:30\nBC2,2026-10-05,two,1,60,4,\n");
        $this->assertSame(1, session('import')['saved']);
        $this->assertDatabaseHas('lms_activities', ['logins' => 2, 'last_login_at' => '2026-10-05 18:30:00']);

        $this->upload('submissions', "reg_no,assessment,status,submitted_at\nBC1,Assignment 1,On time,2026-10-01\nBC2,Assignment 1,missing,\nBC1,Quiz 1,late,\n");
        $this->assertSame(2, session('import')['saved']);
        $this->assertStringContainsString('Row 4', $this->errorsText());
    }

    public function test_same_file_twice_updates_instead_of_duplicating(): void
    {
        $csv = "reg_no,class_date,status,remarks\nBC1,2026-10-05,present,\nBC2,2026-10-05,absent,\n";
        $this->upload('attendance', $csv);
        $this->upload('attendance', str_replace('absent', 'late', $csv));
        $this->assertDatabaseCount('attendance', 2);
        $this->assertDatabaseHas('attendance', ['status' => 'late']);
        $this->assertDatabaseMissing('attendance', ['status' => 'absent']);
    }

    public function test_xlsx_with_real_date_cells(): void
    {
        $book = new Spreadsheet;
        $sheet = $book->getActiveSheet();
        $sheet->fromArray([['reg_no', 'class_date', 'status', 'remarks'], ['BC1', 46300, 'present', null]]);
        $sheet->getStyle('B2')->getNumberFormat()->setFormatCode('dd/mm/yyyy');
        $path = tempnam(sys_get_temp_dir(), 'seas');
        (new Xlsx($book))->save($path);
        $this->upload('attendance', file_get_contents($path), 'data.xlsx');
        unlink($path);
        $this->assertSame(1, session('import')['saved']);
        $this->assertSame('2026-10-05', Attendance::first()->class_date->toDateString());
    }

    public function test_unusable_files_are_rejected(): void
    {
        $this->upload('attendance', "reg_no,status\nBC1,present\n")->assertSessionHasErrors('file');
        $this->upload('attendance', '')->assertSessionHasErrors('file');
        $this->upload('attendance', 'hello', 'data.pdf')->assertSessionHasErrors('file');
        $this->upload('attendance', 'not a zip', 'data.xlsx')->assertSessionHasErrors('file');
        $this->upload('attendance', str_repeat('x', 5 * 1024 * 1024 + 2048))->assertSessionHasErrors('file');
        $this->assertDatabaseCount('attendance', 0);
    }

    public function test_manual_grid_uses_the_same_rules(): void
    {
        $quiz = Assessment::firstWhere('title', 'Quiz 1');
        $url = "/teacher/sections/{$this->section->id}/entry";
        $this->post("$url/attendance", ['date' => '2026-10-05', 'rows' => ['BC1' => ['status' => 'present'], 'BC2' => ['status' => '']]]);
        $this->assertDatabaseCount('attendance', 1);
        $this->post("$url/marks", ['assessment' => $quiz->id, 'rows' => ['BC1' => ['obtained_marks' => '99', 'attempted' => 'yes'], 'BC2' => ['obtained_marks' => '7', 'attempted' => 'yes']]]);
        $this->assertStringContainsString('BC1', $this->errorsText());
        $this->assertDatabaseCount('assessment_results', 1);
        foreach (['attendance?date=2026-10-05', "marks?assessment=$quiz->id", 'lms', 'submissions'] as $page) {
            $this->get("/teacher/entry/$page")->assertOk()->assertSee('BC2');
        }
    }

    public function test_template_lists_the_section_and_uploads_back_cleanly(): void
    {
        $csv = $this->get("/teacher/sections/{$this->section->id}/template/marks")->assertOk()->streamedContent();
        $this->assertStringContainsString('BC2,"Quiz 1"', $csv);
        $this->upload('marks', $csv);
        $this->assertSame([0, []], [session('import')['saved'], session('import')['errors']]);
    }

    public function test_assessments_can_be_managed(): void
    {
        $url = "/teacher/sections/{$this->section->id}/assessments";
        $data = ['type' => 'midterm', 'title' => 'Midterm', 'total_marks' => 40, 'due_date' => '2026-11-20'];
        $this->post($url, $data)->assertSessionHasNoErrors();
        $this->post($url, $data)->assertSessionHasErrors('title');
        $midterm = Assessment::firstWhere('title', 'Midterm');
        $this->upload('marks', "reg_no,assessment,obtained_marks,attempted\nBC1,Midterm,35,yes\n");
        $this->put("/teacher/assessments/$midterm->id", ['total_marks' => 30] + $data)->assertSessionHasErrors('total_marks');
        $this->put("/teacher/assessments/$midterm->id", ['title' => 'Mid Term'] + $data)->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertSee('Mid Term');
        $this->delete("/teacher/assessments/$midterm->id");
        $this->assertModelMissing($midterm);
    }

    public function test_another_teachers_section_is_forbidden(): void
    {
        $other = Section::factory()->create();
        $assessment = Assessment::factory()->create(['section_id' => $other->id]);
        $this->get("/teacher/entry/attendance?section=$other->id")->assertForbidden();
        $this->get("/teacher/sections/$other->id/template/marks")->assertForbidden();
        $this->get("/teacher/sections/$other->id/assessments")->assertForbidden();
        $this->post("/teacher/sections/$other->id/import/attendance", [])->assertForbidden();
        $this->post("/teacher/sections/$other->id/entry/attendance", [])->assertForbidden();
        $this->post("/teacher/sections/$other->id/assessments", [])->assertForbidden();
        $this->put("/teacher/assessments/$assessment->id", [])->assertForbidden();
        $this->delete("/teacher/assessments/$assessment->id")->assertForbidden();
        $this->post("/teacher/sections/{$this->section->id}/entry/marks", ['assessment' => $assessment->id, 'rows' => ['BC1' => ['obtained_marks' => '1']]])->assertNotFound();
    }
}
