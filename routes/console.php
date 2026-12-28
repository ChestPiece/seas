<?php

use App\Models\Section;
use App\Services\AnalysisFailed;
use App\Services\EngagementService;
use Illuminate\Support\Facades\Artisan;

Artisan::command('seas:analyse', function (EngagementService $service) {
    foreach (Section::with('course', 'semester')->get() as $section) {
        try {
            $this->info($section->label().': '.$service->analyse($section)['scored'].' students scored');
        } catch (AnalysisFailed $e) {
            $this->error($section->label().': '.$e->getMessage());
        }
    }
})->purpose('Run the engagement analysis for every section');
