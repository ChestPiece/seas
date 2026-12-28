<?php

use App\Http\Controllers\Teacher\AnalysisController;
use App\Http\Controllers\Teacher\AssessmentController;
use App\Http\Controllers\Teacher\DashboardController;
use App\Http\Controllers\Teacher\EntryController;
use App\Services\ImportService;
use Illuminate\Support\Facades\Route;

Route::controller(DashboardController::class)->group(function () {
    Route::get('/dashboard', 'index')->name('dashboard');
    Route::get('/sections', 'sectionList')->name('sections');
    Route::get('/analysis', 'analysis')->name('analysis');
    Route::get('/students/{enrollment}', 'student')->name('student');
});

$types = array_keys(ImportService::TYPES);
Route::get('/entry/{type}', [EntryController::class, 'show'])->whereIn('type', $types)->name('entry');

Route::middleware('can:manage,section')->prefix('sections/{section}')->group(function () use ($types) {
    Route::post('/import/{type}', [EntryController::class, 'import'])->whereIn('type', $types)->name('import');
    Route::post('/entry/{type}', [EntryController::class, 'store'])->whereIn('type', $types)->name('entry.store');
    Route::get('/template/{type}', [EntryController::class, 'template'])->whereIn('type', $types)->name('template');
    Route::post('/analyse', [AnalysisController::class, 'store'])->name('analyse');
    Route::get('/assessments', [AssessmentController::class, 'index'])->name('assessments.index');
    Route::post('/assessments', [AssessmentController::class, 'store'])->name('assessments.store');
});
Route::put('/assessments/{assessment}', [AssessmentController::class, 'update'])->name('assessments.update');
Route::delete('/assessments/{assessment}', [AssessmentController::class, 'destroy'])->name('assessments.destroy');
