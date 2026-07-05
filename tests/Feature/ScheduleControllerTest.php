<?php

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\User;
use App\Models\Workout;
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
        ->where('activeWorkoutSchedules', [])
        ->where('otherSchedules.0.name', 'Never')
        ->where('otherSchedules.0.last_performed_label', 'Mai eseguita')
        ->where('otherSchedules.1.name', 'Oldest')
        ->where('otherSchedules.2.name', 'Recent')
        ->where('otherSchedules.2.last_performed_label', '1 giorno fa')
    );
});

test('schedules in the active workout are split out from the rest, keeping the same order', function () {
    $user = User::factory()->create();

    $inWorkout = Schedule::factory()->for($user)->create(['name' => 'InWorkout']);
    $notInWorkout = Schedule::factory()->for($user)->create(['name' => 'NotInWorkout']);

    $workout = Workout::factory()->for($user)->create(['is_active' => true]);
    $workout->schedules()->attach($inWorkout, ['order' => 1]);

    $response = $this->actingAs($user)->get('/schedules');

    $response->assertInertia(fn ($page) => $page
        ->component('schedules/Index')
        ->has('activeWorkoutSchedules', 1)
        ->where('activeWorkoutSchedules.0.name', 'InWorkout')
        ->has('otherSchedules', 1)
        ->where('otherSchedules.0.name', 'NotInWorkout')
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

test('a user can create a schedule without a workout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/schedules', [
        'name' => 'C',
        'description' => 'Petto, tricipiti',
    ])->assertRedirect('/schedules');

    $schedule = Schedule::where('user_id', $user->id)->firstOrFail();
    expect($schedule->name)->toBe('C')
        ->and($schedule->workouts()->count())->toBe(0);
});

test('creating a schedule with a workout_id attaches it as the last schedule in that workout', function () {
    $user = User::factory()->create();
    $workout = Workout::factory()->for($user)->create();
    $existing = Schedule::factory()->for($user)->create();
    $workout->schedules()->attach($existing, ['order' => 1]);

    $this->actingAs($user)->post('/schedules', [
        'name' => 'D',
        'workout_id' => $workout->id,
    ])->assertRedirect('/workouts');

    $schedule = Schedule::where('user_id', $user->id)->where('name', 'D')->firstOrFail();
    $pivot = $workout->schedules()->find($schedule->id)->pivot;
    expect($pivot->order)->toBe(2);
});

test('a user cannot attach a new schedule to another user\'s workout', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $workout = Workout::factory()->for($owner)->create();

    $this->actingAs($intruder)->post('/schedules', [
        'name' => 'E',
        'workout_id' => $workout->id,
    ])->assertInvalid(['workout_id']);
});
