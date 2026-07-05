<?php

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\User;
use App\Models\WorkoutLog;

function attachExercise(Schedule $schedule, Exercise $exercise): void
{
    $schedule->exercises()->attach($exercise, [
        'order' => 1,
        'sets' => 3,
        'rest_seconds' => 60,
        'final_set_drop_percent' => 30,
    ]);
}

test('logging an exercise never performed before creates a new workout log without errors', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();
    attachExercise($schedule, $exercise);

    $this->actingAs($user)
        ->post("/schedules/{$schedule->id}/exercises/{$exercise->id}/workout-logs", [
            'weights' => [40, 42, 44],
            'final_set_weight' => 30,
        ])
        ->assertRedirect();

    $log = WorkoutLog::where('schedule_id', $schedule->id)->where('exercise_id', $exercise->id)->firstOrFail();
    expect($log->weights)->toBe([40, 42, 44])
        ->and($log->final_set_weight)->toBe(30.0);
});

test('logging the same exercise again on the same day updates the existing log', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();
    attachExercise($schedule, $exercise);

    $this->actingAs($user)->post("/schedules/{$schedule->id}/exercises/{$exercise->id}/workout-logs", [
        'weights' => [40, 42, 44],
    ]);

    $this->actingAs($user)->post("/schedules/{$schedule->id}/exercises/{$exercise->id}/workout-logs", [
        'weights' => [41, 43, 45],
    ]);

    $logs = WorkoutLog::where('schedule_id', $schedule->id)->where('exercise_id', $exercise->id)->get();
    expect($logs)->toHaveCount(1)
        ->and($logs->first()->weights)->toBe([41, 43, 45]);
});

test('a weight of zero is stored distinctly from a null (not performed) set', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();
    attachExercise($schedule, $exercise);

    $this->actingAs($user)->post("/schedules/{$schedule->id}/exercises/{$exercise->id}/workout-logs", [
        'weights' => [0, null, 10],
    ])->assertRedirect();

    $log = WorkoutLog::where('schedule_id', $schedule->id)->where('exercise_id', $exercise->id)->firstOrFail();
    expect($log->weights[0])->toBe(0)
        ->and($log->weights[1])->toBeNull()
        ->and($log->weights[2])->toBe(10);
});

test('completed_sets is stored alongside weights', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();
    attachExercise($schedule, $exercise);

    $this->actingAs($user)->post("/schedules/{$schedule->id}/exercises/{$exercise->id}/workout-logs", [
        'weights' => [40, 42, 44],
        'completed_sets' => [true, false, true],
    ])->assertRedirect();

    $log = WorkoutLog::where('schedule_id', $schedule->id)->where('exercise_id', $exercise->id)->firstOrFail();
    expect($log->completed_sets)->toBe([true, false, true]);
});

test('a user cannot log a workout for a schedule they do not own', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $schedule = Schedule::factory()->for($owner)->create();
    $exercise = Exercise::factory()->for($owner)->create();
    attachExercise($schedule, $exercise);

    $this->actingAs($intruder)
        ->post("/schedules/{$schedule->id}/exercises/{$exercise->id}/workout-logs", ['weights' => [10]])
        ->assertForbidden();
});

test('a user cannot log a workout for an exercise not attached to the schedule', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();
    // Not attached to the schedule.

    $this->actingAs($user)
        ->post("/schedules/{$schedule->id}/exercises/{$exercise->id}/workout-logs", ['weights' => [10]])
        ->assertNotFound();
});
