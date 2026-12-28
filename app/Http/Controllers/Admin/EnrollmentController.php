<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Enrollment;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    public function index(Section $section)
    {
        return view('admin.enrollments', [
            'section' => $section->load('course', 'semester', 'teacher.user'),
            'enrollments' => $section->enrollments()->with('student.user')->get()->sortBy('student.reg_no'),
        ]);
    }

    public function store(Request $request, Section $section)
    {
        $request->validate(['reg_nos' => ['required', 'string', 'max:20000']]);
        $wanted = collect(preg_split('/[\s,;]+/', strtoupper($request->reg_nos), -1, PREG_SPLIT_NO_EMPTY))->unique();
        $found = Student::whereIn('reg_no', $wanted)->pluck('id', 'reg_no');

        $added = 0;
        foreach ($found as $studentId) {
            $added += (int) $section->enrollments()->firstOrCreate(['student_id' => $studentId], ['enrolled_on' => today()])->wasRecentlyCreated;
        }
        $unknown = $wanted->diff($found->keys()->map(fn ($r) => strtoupper($r)));
        $response = back()->with('ok', "$added students enrolled.");

        return $unknown->isEmpty() ? $response : $response->withErrors(['reg_nos' => 'Student IDs not found: '.$unknown->take(20)->implode(', ')]);
    }

    public function destroy(Enrollment $enrollment)
    {
        $enrollment->delete();

        return back()->with('ok', 'Student removed from the section.');
    }
}
