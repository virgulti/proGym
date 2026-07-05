<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExerciseController;
use App\Http\Controllers\ExerciseTrendController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\ScheduleExerciseController;
use App\Http\Controllers\WorkoutController;
use App\Http\Controllers\WorkoutLogController;
use App\Http\Controllers\WorkoutNoteController;
use App\Http\Controllers\WorkoutScheduleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (Request $request) => $request->user()
    ? redirect()->route('dashboard')
    : redirect()->route('login'))->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
});

// Personal app: 'auth' only, no 'verified' (single seeded user, no email flow).
// Additional resource actions (show/create/store/edit/update/destroy) are
// registered incrementally as their controller methods are implemented.
Route::middleware(['auth'])->group(function () {
    Route::resource('schedules', ScheduleController::class)->only(['index', 'create', 'store', 'show', 'edit']);
    Route::resource('exercises', ExerciseController::class)->except(['show']);

    Route::get('trending', [ExerciseTrendController::class, 'index'])->name('trending.index');
    Route::get('trending/{exercise}', [ExerciseTrendController::class, 'show'])->name('trending.show');

    Route::post('schedules/{schedule}/exercises', [ScheduleExerciseController::class, 'store'])->name('schedules.exercises.store');
    Route::put('schedules/{schedule}/exercises-reorder', [ScheduleExerciseController::class, 'reorder'])->name('schedules.exercises.reorder');
    Route::put('schedules/{schedule}/exercises/{exercise}', [ScheduleExerciseController::class, 'update'])->name('schedules.exercises.update');
    Route::delete('schedules/{schedule}/exercises/{exercise}', [ScheduleExerciseController::class, 'destroy'])->name('schedules.exercises.destroy');

    Route::post('schedules/{schedule}/exercises/{exercise}/workout-logs', [WorkoutLogController::class, 'store'])->name('schedules.exercises.workout-logs.store');
    Route::post('schedules/{schedule}/exercises/{exercise}/notes', [WorkoutNoteController::class, 'store'])->name('schedules.exercises.notes.store');

    Route::resource('workouts', WorkoutController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::post('workouts/{workout}/activate', [WorkoutController::class, 'activate'])->name('workouts.activate');

    Route::post('workouts/{workout}/schedules', [WorkoutScheduleController::class, 'store'])->name('workouts.schedules.store');
    Route::put('workouts/{workout}/schedules-reorder', [WorkoutScheduleController::class, 'reorder'])->name('workouts.schedules.reorder');
    Route::delete('workouts/{workout}/schedules/{schedule}', [WorkoutScheduleController::class, 'destroy'])->name('workouts.schedules.destroy');
});

require __DIR__.'/settings.php';
