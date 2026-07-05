<?php

use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\WeeklyAverageLoadResolver;
use Illuminate\Support\Carbon;

function averageLoadResolver(): WeeklyAverageLoadResolver
{
    return app(WeeklyAverageLoadResolver::class);
}

test('a user with no workout logs has an all-zero average series', function () {
    $user = User::factory()->create();

    $result = averageLoadResolver()->resolve($user);

    expect($result['averages'])->toHaveCount(12)
        ->and(array_sum($result['averages']))->toBe(0.0);
});

test('the average includes the regular sets and the final set weight', function () {
    $user = User::factory()->create();

    WorkoutLog::factory()->for($user)->create([
        'weights' => [40, 42, null, 44],
        'final_set_weight' => 30.5,
        'performed_at' => now(),
    ]);

    $result = averageLoadResolver()->resolve($user);

    // (40 + 42 + 44 + 30.5) / 4 sets = 39.125
    expect(end($result['averages']))->toBe(39.1);
});

test('training more often in a week does not change the average if the weights are the same', function () {
    $user = User::factory()->create();

    WorkoutLog::factory()->for($user)->create([
        'weights' => [50, 50],
        'final_set_weight' => null,
        'performed_at' => now(),
    ]);
    WorkoutLog::factory()->for($user)->create([
        'weights' => [50, 50],
        'final_set_weight' => null,
        'performed_at' => now(),
    ]);

    $result = averageLoadResolver()->resolve($user);

    expect(end($result['averages']))->toBe(50.0);
});

test('doing more exercises in a session does not change the average if the weights are the same', function () {
    $user = User::factory()->create();

    WorkoutLog::factory()->for($user)->create([
        'weights' => [50, 50, 50, 50, 50],
        'final_set_weight' => null,
        'performed_at' => now(),
    ]);

    $result = averageLoadResolver()->resolve($user);

    expect(end($result['averages']))->toBe(50.0);
});

test('the average is bucketed into the correct Monday-starting week', function () {
    $user = User::factory()->create();
    $monday = now()->startOfWeek(Carbon::MONDAY);

    WorkoutLog::factory()->for($user)->create([
        'weights' => [10],
        'final_set_weight' => null,
        'performed_at' => $monday,
    ]);
    WorkoutLog::factory()->for($user)->create([
        'weights' => [30],
        'final_set_weight' => null,
        'performed_at' => $monday->copy()->addDays(6)->endOfDay(),
    ]);

    $result = averageLoadResolver()->resolve($user);

    expect(end($result['averages']))->toBe(20.0);
});

test('another user\'s logs are not counted', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    WorkoutLog::factory()->for($otherUser)->create([
        'weights' => [100],
        'performed_at' => now(),
    ]);

    $result = averageLoadResolver()->resolve($user);

    expect(array_sum($result['averages']))->toBe(0.0);
});
