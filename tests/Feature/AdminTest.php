<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Semester;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->admin = $this->userWithRole('admin'));
    }

    private function student(array $with = []): array
    {
        return $with + ['name' => 'Ali Raza', 'email' => 'ali@seas.test', 'password' => 'secret-pass', 'status' => 'active', 'reg_no' => 'BC250210045', 'program' => 'BSCS', 'batch' => 'Fall 2025', 'phone' => '0300'];
    }

    public function test_student_can_be_added_viewed_updated_searched_and_deleted(): void
    {
        $this->post('/admin/students', $this->student())->assertRedirect('/admin/students');
        $student = Student::firstWhere('reg_no', 'BC250210045');
        $this->assertSame('student', $student->user->role->value);

        Student::factory()->create(['reg_no' => 'ZZ1']);
        $this->get('/admin/students?q=raza')->assertSee('BC250210045')->assertDontSee('ZZ1');
        $this->get("/admin/students/$student->id/edit")->assertOk()->assertSee('Ali Raza');

        $old = $student->user->password;
        $this->put("/admin/students/$student->id", $this->student(['name' => 'Ali R', 'password' => '']))->assertSessionHasNoErrors();
        $student->refresh();
        $this->assertSame('Ali R', $student->user->name);
        $this->assertSame($old, $student->user->password);

        $enrollment = Enrollment::factory()->create(['student_id' => $student->id]);
        Attendance::create(['enrollment_id' => $enrollment->id, 'class_date' => '2026-10-01', 'status' => 'present']);
        $this->delete("/admin/students/$student->id");
        $this->assertDatabaseMissing('users', ['email' => 'ali@seas.test']);
        $this->assertDatabaseCount('attendance', 0);
    }

    public function test_duplicates_are_validation_errors_and_leave_no_orphan_user(): void
    {
        $this->post('/admin/students', $this->student());
        $this->post('/admin/students', $this->student(['email' => 'other@seas.test']))->assertSessionHasErrors('reg_no');
        $this->post('/admin/students', $this->student(['reg_no' => 'BC2']))->assertSessionHasErrors('email');
        $this->assertDatabaseMissing('users', ['email' => 'other@seas.test']);
        $this->assertDatabaseCount('students', 1);
    }

    public function test_teacher_course_semester_and_section_can_be_managed(): void
    {
        $this->post('/admin/teachers', ['name' => 'Ayesha Khan', 'email' => 't@seas.test', 'password' => 'secret-pass', 'status' => 'active', 'employee_no' => 'E1', 'department' => 'CS'])->assertSessionHasNoErrors();
        $this->post('/admin/courses', ['code' => 'CS301', 'title' => 'Database Systems', 'credit_hours' => 3])->assertSessionHasNoErrors();
        $this->post('/admin/semesters', ['title' => 'Fall 2026', 'start_date' => '2026-09-01', 'end_date' => '2027-01-31', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->post('/admin/semesters', ['title' => 'Bad', 'start_date' => '2026-09-01', 'end_date' => '2026-01-31', 'is_active' => 0])->assertSessionHasErrors('end_date');
        $ids = ['course_id' => Course::first()->id, 'semester_id' => Semester::first()->id, 'teacher_id' => Teacher::first()->id];
        $this->post('/admin/sections', $ids + ['name' => 'A'])->assertSessionHasNoErrors();
        $this->post('/admin/sections', $ids + ['name' => 'A'])->assertSessionHasErrors('name');
        $this->get('/admin/sections')->assertSee('CS301')->assertSee('Ayesha Khan');

        foreach (['teachers' => Teacher::first(), 'courses' => Course::first(), 'semesters' => Semester::first()] as $path => $row) {
            $this->get("/admin/$path/$row->id/edit")->assertOk();
            $this->delete("/admin/$path/$row->id")->assertSessionHasErrors('delete');
            $this->assertModelExists($row);
        }
        $section = Section::first();
        $enrollment = Enrollment::factory()->create(['section_id' => $section->id]);
        $this->delete("/admin/sections/$section->id")->assertSessionHasErrors('delete');
        $enrollment->delete();
        $this->delete("/admin/sections/$section->id")->assertSessionHasNoErrors();
        $this->delete('/admin/courses/'.Course::first()->id)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('courses', 0);
    }

    public function test_only_one_semester_is_active(): void
    {
        $first = Semester::factory()->create(['is_active' => true]);
        $this->post('/admin/semesters', ['title' => 'Spring', 'start_date' => '2027-02-01', 'end_date' => '2027-06-30', 'is_active' => 1]);
        $this->assertFalse($first->refresh()->is_active);
        $this->assertSame(1, Semester::where('is_active', true)->count());
    }

    public function test_admin_manages_accounts_but_not_away_own_access(): void
    {
        $user = $this->userWithRole('student');
        $this->put("/admin/users/$user->id", ['name' => 'New', 'email' => $user->email, 'password' => 'brand-new-pass', 'status' => 'inactive'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('brand-new-pass', $user->refresh()->password));
        $this->assertSame('inactive', $user->status);
        $this->assertSame('student', $user->role->value);

        $me = $this->admin;
        $this->put("/admin/users/$me->id", ['name' => 'Me', 'email' => $me->email, 'password' => '', 'status' => 'inactive'])->assertSessionHasErrors('status');
        $this->delete("/admin/users/$me->id")->assertSessionHasErrors('delete');
        $this->assertModelExists($me);

        $this->post('/admin/users', ['name' => 'Second', 'email' => 'b@seas.test', 'password' => 'secret-pass', 'status' => 'active']);
        $this->assertSame('admin', User::firstWhere('email', 'b@seas.test')->role->value);
    }

    public function test_bulk_enrollment_reports_unknown_and_ignores_duplicates(): void
    {
        $section = Section::factory()->create();
        $a = Student::factory()->create(['reg_no' => 'BC1']);
        Student::factory()->create(['reg_no' => 'BC2']);
        $this->post("/admin/sections/$section->id/enrollments", ['reg_nos' => "BC1, bc2\nBC1\n  NOPE  "])->assertSessionHas('ok')->assertSessionHasErrors('reg_nos');
        $this->post("/admin/sections/$section->id/enrollments", ['reg_nos' => 'BC1']);
        $this->assertSame(2, $section->enrollments()->count());
        $this->get("/admin/sections/$section->id/enrollments")->assertOk()->assertSee('BC2');
        $enrollment = $a->enrollments()->first();
        $this->delete("/admin/enrollments/$enrollment->id");
        $this->assertSame(1, $section->enrollments()->count());
    }

    public function test_unknown_resource_is_404(): void
    {
        $this->get('/admin/passwords')->assertNotFound();
    }
}
