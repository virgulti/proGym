<?php

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\User;
use App\Models\WorkoutLog;

test('a schedule can have exercises attached with pivot data', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();

    $schedule->exercises()->attach($exercise, [
        'order' => 1,
        'sets' => 4,
        'reps' => 8,
        'rest_seconds' => 90,
        'has_final_set' => true,
        'final_set_drop_percent' => 30,
    ]);

    $attached = $schedule->exercises()->first();

    expect($attached->id)->toBe($exercise->id)
        ->and($attached->pivot->sets)->toBe(4)
        ->and($attached->pivot->has_final_set)->toBeTrue()
        ->and($attached->pivot->final_set_drop_percent)->toBe(30);
});

test('a workout log belongs to a user, schedule and exercise', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();

    $log = WorkoutLog::factory()->create([
        'user_id' => $user->id,
        'schedule_id' => $schedule->id,
        'exercise_id' => $exercise->id,
        'weights' => [50.5, 52.5, 55.5],
        'performed_at' => now(),
    ]);

    expect($log->user->is($user))->toBeTrue()
        ->and($log->schedule->is($schedule))->toBeTrue()
        ->and($log->exercise->is($exercise))->toBeTrue()
        ->and($log->weights)->toBe([50.5, 52.5, 55.5]);
});
