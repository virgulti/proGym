<?php

use App\Models\User;
use App\Models\WorkoutLog;
use App\Services\WeeklyAttendanceResolver;
use Illuminate\Support\Carbon;

function attendanceResolver(): WeeklyAttendanceResolver
{
    return app(WeeklyAttendanceResolver::class);
}

test('a user with no workout logs has an all-zero attendance series', function () {
    $user = User::factory()->create();

    $result = attendanceResolver()->resolve($user);

    expect($result['counts'])->toHaveCount(12)
        ->and(array_sum($result['counts']))->toBe(0);
});

test('multiple logs on the same day count as a single visit', function () {
    $user = User::factory()->create();
    $today = now();

    WorkoutLog::factory()->for($user)->create(['performed_at' => $today]);
    WorkoutLog::factory()->for($user)->create(['performed_at' => $today->copy()->addHour()]);

    $result = attendanceResolver()->resolve($user);

    expect(array_sum($result['counts']))->toBe(1);
});

test('visits are bucketed into the correct Monday-starting week', function () {
    $user = User::factory()->create();
    $monday = now()->startOfWeek(Carbon::MONDAY);

    WorkoutLog::factory()->for($user)->create(['performed_at' => $monday]);
    WorkoutLog::factory()->for($user)->create(['performed_at' => $monday->copy()->addDays(2)]);
    WorkoutLog::factory()->for($user)->create(['performed_at' => $monday->copy()->addDays(6)->endOfDay()]);

    $result = attendanceResolver()->resolve($user);

    expect(end($result['counts']))->toBe(3);
});

test('visits from another user are not counted', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    WorkoutLog::factory()->for($otherUser)->create(['performed_at' => now()]);

    $result = attendanceResolver()->resolve($user);

    expect(array_sum($result['counts']))->toBe(0);
});
