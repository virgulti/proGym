<?php

use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\WeeklyVolumeResolver;
use Illuminate\Support\Carbon;

function volumeResolver(): WeeklyVolumeResolver
{
    return app(WeeklyVolumeResolver::class);
}

test('a user with no workout logs has an all-zero volume series', function () {
    $user = User::factory()->create();

    $result = volumeResolver()->resolve($user);

    expect($result['volumes'])->toHaveCount(12)
        ->and(array_sum($result['volumes']))->toBe(0.0);
});

test('volume sums the regular sets and the final set weight', function () {
    $user = User::factory()->create();

    WorkoutLog::factory()->for($user)->create([
        'weights' => [40, 42, null, 44],
        'final_set_weight' => 30.5,
        'performed_at' => now(),
    ]);

    $result = volumeResolver()->resolve($user);

    expect(array_sum($result['volumes']))->toBe(156.5);
});

test('volume is bucketed into the correct Monday-starting week', function () {
    $user = User::factory()->create();
    $monday = now()->startOfWeek(Carbon::MONDAY);

    WorkoutLog::factory()->for($user)->create([
        'weights' => [10],
        'final_set_weight' => null,
        'performed_at' => $monday,
    ]);
    WorkoutLog::factory()->for($user)->create([
        'weights' => [20],
        'final_set_weight' => null,
        'performed_at' => $monday->copy()->addDays(6)->endOfDay(),
    ]);

    $result = volumeResolver()->resolve($user);

    expect(end($result['volumes']))->toBe(30.0);
});

test('volume from another user is not counted', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    WorkoutLog::factory()->for($otherUser)->create([
        'weights' => [100],
        'performed_at' => now(),
    ]);

    $result = volumeResolver()->resolve($user);

    expect(array_sum($result['volumes']))->toBe(0.0);
});
