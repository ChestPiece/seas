<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Services\AnalysisFailed;
use App\Services\EngagementService;

class AnalysisController extends Controller
{
    public function store(Section $section, EngagementService $service)
    {
        try {
            $done = $service->analyse($section);
        } catch (AnalysisFailed $e) {
            return back()->withErrors(['analysis' => $e->getMessage()]);
        }
        $skipped = $done['skipped'] ? " {$done['skipped']} students have no data and were not scored." : '';

        return redirect()->route('teacher.dashboard', ['section' => $section->id])->with('ok', "{$done['scored']} students scored.$skipped");
    }
}
