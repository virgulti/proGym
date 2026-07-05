<?php

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\ExerciseProgressResolver;

function progressResolver(): ExerciseProgressResolver
{
    return app(ExerciseProgressResolver::class);
}

test('an exercise never logged has an empty progression', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->for($user)->create();

    $result = progressResolver()->resolve($exercise);

    expect($result['labels'])->toBe([])
        ->and($result['series'])->toBe([]);
});

test('one series is built per set, aligned by index across sessions', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();

    WorkoutLog::factory()->for($user)->for($schedule)->for($exercise)->create([
        'weights' => [40, 42],
        'performed_at' => now()->subDays(2),
    ]);
    WorkoutLog::factory()->for($user)->for($schedule)->for($exercise)->create([
        'weights' => [41, 44, 46],
        'performed_at' => now()->subDay(),
    ]);

    $result = progressResolver()->resolve($exercise);

    expect($result['labels'])->toHaveCount(2)
        ->and($result['series'])->toHaveCount(3)
        ->and($result['series'][0]['data'])->toBe([40, 41])
        ->and($result['series'][1]['data'])->toBe([42, 44])
        ->and($result['series'][2]['data'])->toBe([null, 46]);
});

test('sessions from multiple schedules for the same exercise are combined in order', function () {
    $user = User::factory()->create();
    $scheduleA = Schedule::factory()->for($user)->create();
    $scheduleB = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();

    WorkoutLog::factory()->for($user)->for($scheduleA)->for($exercise)->create([
        'weights' => [10],
        'performed_at' => now()->subDays(2),
    ]);
    WorkoutLog::factory()->for($user)->for($scheduleB)->for($exercise)->create([
        'weights' => [20],
        'performed_at' => now()->subDay(),
    ]);

    $result = progressResolver()->resolve($exercise);

    expect($result['series'][0]['data'])->toBe([10, 20]);
});
