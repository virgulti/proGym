<?php

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\User;
use App\Models\Workout;
use Inertia\Testing\AssertableInertia as Assert;

test('the index reports how many exercises each schedule has', function () {
    $user = User::factory()->create();
    $workout = Workout::factory()->for($user)->create();
    $schedule = Schedule::factory()->for($user)->create();
    $first = Exercise::factory()->for($user)->create();
    $second = Exercise::factory()->for($user)->create();
    $schedule->exercises()->attach($first, ['order' => 1, 'sets' => 3, 'rest_seconds' => 60, 'final_set_drop_percent' => 30]);
    $schedule->exercises()->attach($second, ['order' => 2, 'sets' => 3, 'rest_seconds' => 60, 'final_set_drop_percent' => 30]);
    $workout->schedules()->attach($schedule, ['order' => 1]);

    $this->actingAs($user)
        ->get('/workouts')
        ->assertInertia(fn (Assert $page) => $page
            ->where('workouts.0.schedules.0.exercises_count', 2)
        );
});

test('a user can create a workout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post('/workouts', [
        'name' => 'Push Pull Legs',
    ])->assertRedirect();

    expect($user->workouts()->count())->toBe(1);
});

test('a user can attach schedules to a workout in order', function () {
    $user = User::factory()->create();
    $workout = Workout::factory()->for($user)->create();
    $first = Schedule::factory()->for($user)->create();
    $second = Schedule::factory()->for($user)->create();

    $this->actingAs($user)->post("/workouts/{$workout->id}/schedules", [
        'schedule_id' => $first->id,
        'order' => 1,
    ])->assertRedirect();

    $this->actingAs($user)->post("/workouts/{$workout->id}/schedules", [
        'schedule_id' => $second->id,
        'order' => 2,
    ])->assertRedirect();

    $ordered = $workout->schedules()->get();
    expect($ordered->pluck('id')->all())->toBe([$first->id, $second->id]);
});

test('a user cannot attach another user\'s schedule to their workout', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $workout = Workout::factory()->for($user)->create();
    $foreignSchedule = Schedule::factory()->for($otherUser)->create();

    $this->actingAs($user)->post("/workouts/{$workout->id}/schedules", [
        'schedule_id' => $foreignSchedule->id,
        'order' => 1,
    ])->assertInvalid(['schedule_id']);
});

test('activating a workout deactivates the user\'s other workouts', function () {
    $user = User::factory()->create();
    $active = Workout::factory()->for($user)->create(['is_active' => true]);
    $toActivate = Workout::factory()->for($user)->create(['is_active' => false]);

    $this->actingAs($user)->post("/workouts/{$toActivate->id}/activate")
        ->assertRedirect();

    expect($active->fresh()->is_active)->toBeFalse()
        ->and($toActivate->fresh()->is_active)->toBeTrue();
});

test('a user cannot activate another user\'s workout', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $workout = Workout::factory()->for($owner)->create();

    $this->actingAs($intruder)->post("/workouts/{$workout->id}/activate")
        ->assertForbidden();
});

test('reordering updates the order column consistently', function () {
    $user = User::factory()->create();
    $workout = Workout::factory()->for($user)->create();
    $first = Schedule::factory()->for($user)->create();
    $second = Schedule::factory()->for($user)->create();
    $third = Schedule::factory()->for($user)->create();

    $workout->schedules()->attach($first, ['order' => 1]);
    $workout->schedules()->attach($second, ['order' => 2]);
    $workout->schedules()->attach($third, ['order' => 3]);

    $this->actingAs($user)->put("/workouts/{$workout->id}/schedules-reorder", [
        'schedule_ids' => [$third->id, $first->id, $second->id],
    ])->assertRedirect();

    $ordered = $workout->schedules()->get();
    expect($ordered->firstWhere('id', $third->id)->pivot->order)->toBe(1)
        ->and($ordered->firstWhere('id', $first->id)->pivot->order)->toBe(2)
        ->and($ordered->firstWhere('id', $second->id)->pivot->order)->toBe(3);
});

test('a user can detach a schedule from a workout without deleting it', function () {
    $user = User::factory()->create();
    $workout = Workout::factory()->for($user)->create();
    $schedule = Schedule::factory()->for($user)->create();
    $workout->schedules()->attach($schedule, ['order' => 1]);

    $this->actingAs($user)->delete("/workouts/{$workout->id}/schedules/{$schedule->id}")
        ->assertRedirect();

    expect($workout->schedules()->count())->toBe(0)
        ->and(Schedule::find($schedule->id))->not->toBeNull();
});
