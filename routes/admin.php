<?php

use App\Http\Controllers\Admin\EnrollmentController;
use App\Http\Controllers\Admin\ResourceController;
use App\Models\Course;
use App\Models\Section;
use App\Models\Student;
use App\Models\Teacher;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', fn () => view('admin.dashboard', ['counts' => [
    'students' => Student::count(), 'teachers' => Teacher::count(), 'courses' => Course::count(), 'sections' => Section::count(),
]]))->name('dashboard');

Route::get('/sections/{section}/enrollments', [EnrollmentController::class, 'index'])->name('enrollments.index');
Route::post('/sections/{section}/enrollments', [EnrollmentController::class, 'store'])->name('enrollments.store');
Route::delete('/enrollments/{enrollment}', [EnrollmentController::class, 'destroy'])->name('enrollments.destroy');

Route::controller(ResourceController::class)->prefix('{resource}')->name('resource.')
    ->whereIn('resource', ResourceController::RESOURCES)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}/edit', 'edit')->whereNumber('id')->name('edit');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
    });
