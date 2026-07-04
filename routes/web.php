<?php

use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\ScheduleController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

// Personal app: 'auth' only, no 'verified' (single seeded user, no email flow).
// Additional resource actions (show/create/store/edit/update/destroy) are
// registered incrementally as their controller methods are implemented.
Route::middleware(['auth'])->group(function () {
    Route::resource('schedules', ScheduleController::class)->only(['index', 'show']);
    Route::resource('exercises', ExerciseController::class)->except(['show']);
});

require __DIR__.'/settings.php';
