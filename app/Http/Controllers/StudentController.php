<?php

namespace App\Http\Controllers;

use App\Models\Recommendation;
use App\Services\StatsService;
use Illuminate\Http\Request;

class StudentController extends Controller
{
    public const PAGES = ['dashboard', 'courses', 'attendance', 'assessments', 'suggestions'];

    public function show(Request $request, StatsService $stats, string $page)
    {
        // Every lookup starts from the signed in student, so another student's records cannot be reached.
        $enrollments = $request->user()->student->enrollments()->with('section.course', 'section.semester', 'section.teacher.user', 'latestScore')->get();
        $sections = $enrollments->pluck('section')->sortByDesc('semester.start_date')->values();
        if ($page === 'courses' || $enrollments->isEmpty()) {
            return view('student.courses', compact('enrollments'));
        }
        $id = $request->integer('section') ?: $sections->first()->id;
        $enrollment = $enrollments->firstWhere('section_id', $id) ?? abort(404);

        return view("student.$page", $stats->profile($enrollment) + ['sections' => $sections, 'section' => $enrollment->section,
            'records' => $page === 'attendance' ? $enrollment->attendance()->latest('class_date')->get() : null]);
    }

    public function markRead(Request $request, int $id)
    {
        Recommendation::whereHas('engagementScore.enrollment', fn ($q) => $q->where('student_id', $request->user()->student->id))
            ->findOrFail($id)->update(['is_read' => true]);

        return back();
    }
}
