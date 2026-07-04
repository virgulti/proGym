<?php

use App\Models\Schedule;
use App\Models\User;
use App\Models\WorkoutLog;
use Database\Seeders\LegacyGymDataSeeder;

test('it imports the real legacy data from easygym.sql', function () {
    $this->seed(LegacyGymDataSeeder::class);

    $user = User::where('email', 'stefano.virgulti@gmail.com')->firstOrFail();

    expect(Schedule::where('user_id', $user->id)->count())->toBe(3)
        ->and(Schedule::where('user_id', $user->id)->pluck('name')->sort()->values()->all())->toBe(['A', 'B', 'C'])
        ->and($user->exercises()->count())->toBe(24)
        ->and($user->schedules()->first()->exercises()->count())->toBe(8);

    // Two legacy session rows (ids 9 and 10) are exact duplicates
    // (same schedule, exercise and timestamp) so the day-scoped upsert
    // in the seeder correctly collapses 118 raw rows into 117 logs.
    expect(WorkoutLog::where('user_id', $user->id)->count())->toBe(117);

    $scheduleA = Schedule::where('user_id', $user->id)->where('name', 'A')->firstOrFail();
    $tricipiteBilanciere = $scheduleA->exercises()->where('name', 'tricipite bilanciere')->firstOrFail();

    // Legacy exercises.w_max is a PERCENTAGE, not a weight: this exercise
    // has is_set_max=1 and w_max=0, meaning a plain "(max)" set with no
    // weight reduction.
    expect($tricipiteBilanciere->pivot->has_final_set)->toBeTrue()
        ->and($tricipiteBilanciere->pivot->final_set_drop_percent)->toBe(0);

    $frontRowStretto = $scheduleA->exercises()->where('name', 'front row stretto')->firstOrFail();

    // Session id 28 recorded on this exercise: w1=17, w2=21, w3=21, w_max=14
    // (a real recorded weight for the final set, unrelated to the 30%
    // config on the exercise itself).
    $log = WorkoutLog::where('schedule_id', $scheduleA->id)
        ->where('exercise_id', $frontRowStretto->id)
        ->where('performed_at', '2024-03-12 18:17:31')
        ->firstOrFail();

    expect($log->weights)->toBe([17, 21, 21])
        ->and($log->final_set_weight)->toBe(14.0);
});

test('running the seeder twice does not duplicate data', function () {
    $this->seed(LegacyGymDataSeeder::class);
    $this->seed(LegacyGymDataSeeder::class);

    $user = User::where('email', 'stefano.virgulti@gmail.com')->firstOrFail();

    expect(Schedule::where('user_id', $user->id)->count())->toBe(3)
        ->and($user->exercises()->count())->toBe(24)
        ->and(WorkoutLog::where('user_id', $user->id)->count())->toBe(117);
});
