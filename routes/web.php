<?php

use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ScheduleExerciseController;
use App\Http\Controllers\WorkoutLogController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
});

// Personal app: 'auth' only, no 'verified' (single seeded user, no email flow).
// Additional resource actions (show/create/store/edit/update/destroy) are
// registered incrementally as their controller methods are implemented.
Route::middleware(['auth'])->group(function () {
    Route::resource('schedules', ScheduleController::class)->only(['index', 'show', 'edit']);
    Route::resource('exercises', ExerciseController::class)->except(['show']);

    Route::post('schedules/{schedule}/exercises', [ScheduleExerciseController::class, 'store'])->name('schedules.exercises.store');
    Route::put('schedules/{schedule}/exercises-reorder', [ScheduleExerciseController::class, 'reorder'])->name('schedules.exercises.reorder');
    Route::put('schedules/{schedule}/exercises/{exercise}', [ScheduleExerciseController::class, 'update'])->name('schedules.exercises.update');
    Route::delete('schedules/{schedule}/exercises/{exercise}', [ScheduleExerciseController::class, 'destroy'])->name('schedules.exercises.destroy');

    Route::post('schedules/{schedule}/exercises/{exercise}/workout-logs', [WorkoutLogController::class, 'store'])->name('schedules.exercises.workout-logs.store');
});

require __DIR__.'/settings.php';
