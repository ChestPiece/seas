<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ReportController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

foreach (['admin', 'teacher', 'student'] as $role) {
    Route::middleware(['auth', "role:$role"])->prefix($role)->name("$role.")->group(base_path("routes/$role.php"));
}

Route::middleware(['auth', 'role:admin,teacher'])->controller(ReportController::class)->group(function () {
    Route::get('/reports', 'index')->name('reports');
    Route::get('/reports/export/{format}', 'export')->whereIn('format', ['csv', 'xlsx', 'pdf'])->name('reports.export');
});
