<?php

use App\Http\Controllers\StudentController;
use Illuminate\Support\Facades\Route;

foreach (StudentController::PAGES as $page) {
    Route::get("/$page", [StudentController::class, 'show'])->defaults('page', $page)->name($page);
}
Route::post('/suggestions/{id}/read', [StudentController::class, 'markRead'])->whereNumber('id')->name('suggestions.read');
