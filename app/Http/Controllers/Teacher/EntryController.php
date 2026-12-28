<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Services\ImportResult;
use App\Services\ImportService;
use App\Services\SpreadsheetReader;
use Illuminate\Http\Request;

class EntryController extends Controller
{
    use PicksSection;

    public function show(Request $request, string $type)
    {
        [$sections, $section] = $this->sections($request);
        $spec = ImportService::TYPES[$type];
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $request->query('date', today()->toDateString());
        $students = $existing = $assessments = $assessment = null;

        if ($section) {
            // 50 per page also keeps the form far below PHP's max_input_vars limit of 1000.
            $students = $section->enrollments()->with('student.user')->join('students', 'students.id', '=', 'student_id')
                ->orderBy('reg_no')->select('enrollments.*')->paginate(50)->withQueryString();
            $assessments = $this->assessments($section, $type);
            $assessment = $assessments->firstWhere('id', $request->integer('assessment')) ?? $assessments->first();
            $query = $spec['model']::whereIn('enrollment_id', $students->pluck('id'));
            $existing = (in_array($type, ['marks', 'submissions'])
                ? $query->where('assessment_id', $assessment?->id) : $query->whereDate($spec['key'], $date))->get()->keyBy('enrollment_id');
        }

        return view('teacher.entry', compact('type', 'spec', 'sections', 'section', 'date', 'students', 'existing', 'assessments', 'assessment'));
    }

    public function import(Request $request, Section $section, string $type, ImportService $service)
    {
        $request->validate(['file' => ['required', 'file', 'extensions:csv,xlsx', 'max:5120']], ['file.max' => 'The file is larger than 5 MB.']);

        return $this->done($service->import($type, $section, SpreadsheetReader::rows($request->file('file'), ImportService::TYPES[$type]['columns'])));
    }

    public function store(Request $request, Section $section, string $type, ImportService $service)
    {
        $byAssessment = in_array($type, ['marks', 'submissions']);
        $data = $request->validate([
            $byAssessment ? 'assessment' : 'date' => ['required', $byAssessment ? 'integer' : 'date_format:Y-m-d'],
            'rows' => ['required', 'array'], 'rows.*' => ['array'], 'rows.*.*' => ['nullable', 'string', 'max:150'],
        ]);
        $columns = ImportService::TYPES[$type]['columns'];
        $fixed = $byAssessment
            ? ['assessment' => $section->assessments()->findOrFail($data['assessment'])->title]
            : [ImportService::TYPES[$type]['key'] => $data['date']];

        $rows = [];
        foreach ($data['rows'] as $regNo => $cells) {
            foreach ($columns as $column) {
                $rows[$regNo][$column] = $column === 'reg_no' ? (string) $regNo : ($fixed[$column] ?? trim((string) ($cells[$column] ?? '')));
            }
        }

        return $this->done($service->import($type, $section, $rows));
    }

    public function template(Section $section, string $type)
    {
        $columns = ImportService::TYPES[$type]['columns'];
        $regNos = $section->enrollments()->with('student')->get()->pluck('student.reg_no')->sort();
        $middle = in_array($type, ['marks', 'submissions']) ? $this->assessments($section, $type)->pluck('title') : [today()->toDateString()];

        return response()->streamDownload(function () use ($columns, $regNos, $middle) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $columns, escape: '');
            foreach ($middle as $value) {
                foreach ($regNos as $regNo) {
                    fputcsv($out, array_pad([$regNo, $value], count($columns), ''), escape: '');
                }
            }
        }, "seas-$type-template.csv", ['Content-Type' => 'text/csv']);
    }

    private function assessments(Section $section, string $type)
    {
        return $section->assessments()->when($type === 'submissions', fn ($q) => $q->where('type', 'assignment'))->orderBy('due_date')->get();
    }

    private function done(ImportResult $result)
    {
        return back()->with('import', ['saved' => $result->saved, 'errors' => $result->errors]);
    }
}
