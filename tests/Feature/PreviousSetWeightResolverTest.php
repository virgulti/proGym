<?php

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\PreviousSetWeightResolver;

function resolver(): PreviousSetWeightResolver
{
    return app(PreviousSetWeightResolver::class);
}

test('an exercise never performed has no placeholders', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();

    $result = resolver()->resolve($schedule, $exercise, 30);

    expect($result['weights'])->toBe([])
        ->and($result['final_set_weight'])->toBeNull()
        ->and($result['today'])->toBeNull();
});

test('history weights are used as placeholders excluding today', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();

    WorkoutLog::factory()->create([
        'user_id' => $user->id,
        'schedule_id' => $schedule->id,
        'exercise_id' => $exercise->id,
        'weights' => [40, 42, 44],
        'final_set_weight' => null,
        'performed_at' => now()->subDays(3),
    ]);

    $result = resolver()->resolve($schedule, $exercise, 30);

    expect($result['weights'])->toBe([40, 42, 44])
        // last regular weight 44 * 0.7 = 30.8
        ->and($result['final_set_weight'])->toBe(30.8)
        ->and($result['today'])->toBeNull();
});

test('final set placeholder picks the higher of computed and historical value', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();

    WorkoutLog::factory()->create([
        'user_id' => $user->id,
        'schedule_id' => $schedule->id,
        'exercise_id' => $exercise->id,
        'weights' => [40, 42, 44],
        'final_set_weight' => 35,
        'performed_at' => now()->subDays(3),
    ]);

    $result = resolver()->resolve($schedule, $exercise, 30);

    // computed (30.8) < historical actual (35) -> pick 35
    expect($result['final_set_weight'])->toBe(35.0);
});

test('a drop percent of zero keeps the final set at the same weight ("(max)" case)', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();

    WorkoutLog::factory()->create([
        'user_id' => $user->id,
        'schedule_id' => $schedule->id,
        'exercise_id' => $exercise->id,
        'weights' => [40, 42, 44],
        'final_set_weight' => null,
        'performed_at' => now()->subDays(3),
    ]);

    $result = resolver()->resolve($schedule, $exercise, 0);

    expect($result['final_set_weight'])->toBe(44.0);
});

test('a log already recorded today is exposed separately without affecting the historical placeholder', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();

    WorkoutLog::factory()->create([
        'user_id' => $user->id,
        'schedule_id' => $schedule->id,
        'exercise_id' => $exercise->id,
        'weights' => [40, 42, 44],
        'performed_at' => now()->subDays(3),
    ]);

    $todayLog = WorkoutLog::factory()->create([
        'user_id' => $user->id,
        'schedule_id' => $schedule->id,
        'exercise_id' => $exercise->id,
        'weights' => [45, 47, 50],
        'performed_at' => now(),
    ]);

    $result = resolver()->resolve($schedule, $exercise, 30);

    expect($result['weights'])->toBe([40, 42, 44])
        ->and($result['today']['id'])->toBe($todayLog->id)
        ->and($result['today']['weights'])->toBe([45, 47, 50]);
});

test('completed_sets from the last session is exposed as a reminder', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();

    WorkoutLog::factory()->create([
        'user_id' => $user->id,
        'schedule_id' => $schedule->id,
        'exercise_id' => $exercise->id,
        'weights' => [40, 42, 44],
        'completed_sets' => [true, false, true],
        'performed_at' => now()->subDays(3),
    ]);

    $result = resolver()->resolve($schedule, $exercise, 30);

    expect($result['completed_sets'])->toBe([true, false, true]);
});
