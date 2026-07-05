<?php

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\User;

test('a user can attach a catalog exercise to their schedule with pivot config', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();

    $this->actingAs($user)->post("/schedules/{$schedule->id}/exercises", [
        'exercise_id' => $exercise->id,
        'order' => 1,
        'sets' => 4,
        'reps' => 8,
        'rest_seconds' => 90,
        'has_final_set' => true,
        'final_set_drop_percent' => 30,
        'weight_mode' => 'total',
    ])->assertRedirect();

    $pivot = $schedule->exercises()->first()->pivot;
    expect($pivot->sets)->toBe(4)
        ->and($pivot->has_final_set)->toBeTrue();
});

test('a user cannot attach another user\'s exercise to their schedule', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $foreignExercise = Exercise::factory()->for($otherUser)->create();

    $this->actingAs($user)->post("/schedules/{$schedule->id}/exercises", [
        'exercise_id' => $foreignExercise->id,
        'order' => 1,
        'sets' => 3,
        'reps' => 10,
        'rest_seconds' => 60,
        'final_set_drop_percent' => 30,
    ])->assertInvalid(['exercise_id']);
});

test('a user cannot attach an exercise to another user\'s schedule', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $schedule = Schedule::factory()->for($owner)->create();
    $exercise = Exercise::factory()->for($intruder)->create();

    $this->actingAs($intruder)->post("/schedules/{$schedule->id}/exercises", [
        'exercise_id' => $exercise->id,
        'order' => 1,
        'sets' => 3,
        'reps' => 10,
        'rest_seconds' => 60,
        'final_set_drop_percent' => 30,
    ])->assertForbidden();
});

test('a user can update the pivot configuration of an attached exercise', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();
    $schedule->exercises()->attach($exercise, ['order' => 1, 'sets' => 3, 'reps' => 10, 'rest_seconds' => 60, 'final_set_drop_percent' => 30]);

    $this->actingAs($user)->put("/schedules/{$schedule->id}/exercises/{$exercise->id}", [
        'order' => 1,
        'sets' => 5,
        'reps' => 6,
        'rest_seconds' => 120,
        'final_set_drop_percent' => 30,
        'weight_mode' => 'one_side',
    ])->assertRedirect();

    $pivot = $schedule->exercises()->first()->pivot;
    expect($pivot->sets)->toBe(5)
        ->and($pivot->rest_seconds)->toBe(120);
});

test('a user can detach an exercise from a schedule without deleting it', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();
    $schedule->exercises()->attach($exercise, ['order' => 1, 'sets' => 3, 'rest_seconds' => 60, 'final_set_drop_percent' => 30]);

    $this->actingAs($user)->delete("/schedules/{$schedule->id}/exercises/{$exercise->id}")
        ->assertRedirect();

    expect($schedule->exercises()->count())->toBe(0)
        ->and(Exercise::find($exercise->id))->not->toBeNull();
});

test('a user cannot detach an exercise from another user\'s schedule', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $schedule = Schedule::factory()->for($owner)->create();
    $exercise = Exercise::factory()->for($owner)->create();
    $schedule->exercises()->attach($exercise, ['order' => 1, 'sets' => 3, 'rest_seconds' => 60, 'final_set_drop_percent' => 30]);

    $this->actingAs($intruder)->delete("/schedules/{$schedule->id}/exercises/{$exercise->id}")
        ->assertForbidden();

    expect($schedule->exercises()->count())->toBe(1);
});

test('final_set_drop_percent is not required when has_final_set is absent', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();

    $this->actingAs($user)->post("/schedules/{$schedule->id}/exercises", [
        'exercise_id' => $exercise->id,
        'order' => 1,
        'sets' => 3,
        'rest_seconds' => 60,
        'weight_mode' => 'total',
    ])->assertRedirect();

    $pivot = $schedule->exercises()->first()->pivot;
    expect($pivot->has_final_set)->toBeFalse();
});

test('final_set_drop_percent is required when has_final_set is checked', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();

    $this->actingAs($user)->post("/schedules/{$schedule->id}/exercises", [
        'exercise_id' => $exercise->id,
        'order' => 1,
        'sets' => 3,
        'rest_seconds' => 60,
        'has_final_set' => true,
        'weight_mode' => 'total',
    ])->assertInvalid(['final_set_drop_percent']);
});

test('unchecking has_final_set on update actually turns it off', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();
    $schedule->exercises()->attach($exercise, [
        'order' => 1,
        'sets' => 3,
        'rest_seconds' => 60,
        'final_set_drop_percent' => 30,
        'has_final_set' => true,
    ]);

    $this->actingAs($user)->put("/schedules/{$schedule->id}/exercises/{$exercise->id}", [
        'order' => 1,
        'sets' => 3,
        'rest_seconds' => 60,
        'weight_mode' => 'total',
        // has_final_set intentionally omitted, as an unchecked checkbox would be.
    ])->assertRedirect();

    $pivot = $schedule->exercises()->first()->pivot;
    expect($pivot->has_final_set)->toBeFalse();
});

test('reordering updates the order column consistently', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $first = Exercise::factory()->for($user)->create();
    $second = Exercise::factory()->for($user)->create();
    $third = Exercise::factory()->for($user)->create();

    $schedule->exercises()->attach($first, ['order' => 1, 'sets' => 3, 'rest_seconds' => 60, 'final_set_drop_percent' => 30]);
    $schedule->exercises()->attach($second, ['order' => 2, 'sets' => 3, 'rest_seconds' => 60, 'final_set_drop_percent' => 30]);
    $schedule->exercises()->attach($third, ['order' => 3, 'sets' => 3, 'rest_seconds' => 60, 'final_set_drop_percent' => 30]);

    $this->actingAs($user)->put("/schedules/{$schedule->id}/exercises-reorder", [
        'exercise_ids' => [$third->id, $first->id, $second->id],
    ])->assertRedirect();

    $ordered = $schedule->exercises()->get();
    expect($ordered->firstWhere('id', $third->id)->pivot->order)->toBe(1)
        ->and($ordered->firstWhere('id', $first->id)->pivot->order)->toBe(2)
        ->and($ordered->firstWhere('id', $second->id)->pivot->order)->toBe(3);
});
