<?php

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\User;
use App\Models\WorkoutLog;

test('schedules are ordered from never performed to most recently performed', function () {
    $user = User::factory()->create();

    $never = Schedule::factory()->for($user)->create(['name' => 'Never']);
    $oldest = Schedule::factory()->for($user)->create(['name' => 'Oldest']);
    $recent = Schedule::factory()->for($user)->create(['name' => 'Recent']);

    $exercise = Exercise::factory()->for($user)->create();

    WorkoutLog::factory()->create([
        'user_id' => $user->id,
        'schedule_id' => $oldest->id,
        'exercise_id' => $exercise->id,
        'performed_at' => now()->subDays(10),
    ]);
    WorkoutLog::factory()->create([
        'user_id' => $user->id,
        'schedule_id' => $recent->id,
        'exercise_id' => $exercise->id,
        'performed_at' => now()->subDay(),
    ]);

    $response = $this->actingAs($user)->get('/schedules');

    $response->assertInertia(fn ($page) => $page
        ->component('schedules/Index')
        ->where('schedules.0.name', 'Never')
        ->where('schedules.0.last_performed_label', 'Mai eseguita')
        ->where('schedules.1.name', 'Oldest')
        ->where('schedules.2.name', 'Recent')
        ->where('schedules.2.last_performed_label', '1 giorno fa')
    );
});

test('a user cannot view another user\'s schedule', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $schedule = Schedule::factory()->for($owner)->create();

    $this->actingAs($intruder)->get("/schedules/{$schedule->id}")->assertForbidden();
});

test('showing a schedule returns its exercises ordered with pivot data', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $first = Exercise::factory()->for($user)->create(['name' => 'First']);
    $second = Exercise::factory()->for($user)->create(['name' => 'Second']);

    $schedule->exercises()->attach($second, ['order' => 2, 'sets' => 3, 'reps' => 10]);
    $schedule->exercises()->attach($first, ['order' => 1, 'sets' => 4, 'reps' => 8, 'superset_group' => null]);

    $response = $this->actingAs($user)->get("/schedules/{$schedule->id}");

    $response->assertInertia(fn ($page) => $page
        ->component('schedules/Show')
        ->where('exercises.0.name', 'First')
        ->where('exercises.0.sets', 4)
        ->where('exercises.1.name', 'Second')
    );
});
