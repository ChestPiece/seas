<?php

namespace App\Http\Controllers\Teacher;

use App\Enums\AssessmentType;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AssessmentController extends Controller
{
    public function index(Request $request, Section $section)
    {
        $assessments = $section->assessments()->withCount('results')->orderBy('due_date')->get();

        return view('teacher.assessments', [
            'section' => $section->load('course', 'semester'),
            'assessments' => $assessments,
            'editing' => $assessments->firstWhere('id', $request->integer('edit')),
        ]);
    }

    public function store(Request $request, Section $section)
    {
        $section->assessments()->create($this->validated($request, $section));

        return back()->with('ok', 'Assessment added.');
    }

    public function update(Request $request, Assessment $assessment)
    {
        Gate::authorize('manage', $assessment->section);
        $assessment->update($this->validated($request, $assessment->section, $assessment));

        return redirect()->route('teacher.assessments.index', $assessment->section_id)->with('ok', 'Assessment saved.');
    }

    public function destroy(Assessment $assessment)
    {
        Gate::authorize('manage', $assessment->section);
        $assessment->delete();

        return redirect()->route('teacher.assessments.index', $assessment->section_id)->with('ok', 'Assessment deleted.');
    }

    private function validated(Request $request, Section $section, ?Assessment $assessment = null): array
    {
        $highest = max(1, (float) $assessment?->results()->max('obtained_marks'));
        // Submission records only make sense for assignments, so the type is fixed once they exist.
        $types = $assessment?->submissions()->exists() ? ['assignment'] : array_column(AssessmentType::cases(), 'value');

        return $request->validate([
            'type' => ['required', Rule::in($types)],
            'title' => ['required', 'string', 'max:100', Rule::unique('assessments')->where('section_id', $section->id)->ignore($assessment)],
            'total_marks' => ['required', 'numeric', "min:$highest", 'max:999'],
            'due_date' => ['required', 'date'],
        ], ['total_marks.min' => "Total marks cannot be below $highest, the highest marks already entered."]);
    }
}
