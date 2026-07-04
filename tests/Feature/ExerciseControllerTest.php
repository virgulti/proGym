<?php

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\User;
use App\Models\WorkoutLog;

test('a user can create an exercise', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/exercises', ['name' => 'Squat', 'description' => 'Legs'])
        ->assertRedirect('/exercises');

    expect($user->exercises()->where('name', 'Squat')->exists())->toBeTrue();
});

test('creating an exercise requires a name', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post('/exercises', ['name' => ''])
        ->assertInvalid(['name']);
});

test('a user can update their own exercise', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->for($user)->create(['name' => 'Old name']);

    $this->actingAs($user)
        ->put("/exercises/{$exercise->id}", ['name' => 'New name', 'description' => null])
        ->assertRedirect('/exercises');

    expect($exercise->fresh()->name)->toBe('New name');
});

test('a user cannot update another user\'s exercise', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $exercise = Exercise::factory()->for($owner)->create();

    $this->actingAs($intruder)
        ->put("/exercises/{$exercise->id}", ['name' => 'Hacked'])
        ->assertForbidden();

    expect($exercise->fresh()->name)->not->toBe('Hacked');
});

test('a user can delete an exercise with no workout logs', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->for($user)->create();

    $this->actingAs($user)
        ->delete("/exercises/{$exercise->id}")
        ->assertRedirect('/exercises');

    expect(Exercise::find($exercise->id))->toBeNull();
});

test('a user cannot delete an exercise that has workout logs', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();
    WorkoutLog::factory()->create([
        'user_id' => $user->id,
        'schedule_id' => $schedule->id,
        'exercise_id' => $exercise->id,
    ]);

    $this->actingAs($user)
        ->delete("/exercises/{$exercise->id}")
        ->assertSessionHasErrors('exercise');

    expect(Exercise::find($exercise->id))->not->toBeNull();
});

test('a user cannot delete another user\'s exercise', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $exercise = Exercise::factory()->for($owner)->create();

    $this->actingAs($intruder)
        ->delete("/exercises/{$exercise->id}")
        ->assertForbidden();

    expect(Exercise::find($exercise->id))->not->toBeNull();
});
