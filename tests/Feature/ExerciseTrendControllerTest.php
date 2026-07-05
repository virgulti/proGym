<?php

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the index lists only exercises attached to a schedule', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $inSchedule = Exercise::factory()->for($user)->create();
    $notInSchedule = Exercise::factory()->for($user)->create();
    $schedule->exercises()->attach($inSchedule, ['order' => 1, 'sets' => 3, 'rest_seconds' => 60, 'final_set_drop_percent' => 30]);

    $this->actingAs($user)
        ->get('/trending')
        ->assertInertia(fn (Assert $page) => $page
            ->component('trending/Index')
            ->has('exercises', 1)
            ->where('exercises.0.id', $inSchedule->id)
        );

    expect($notInSchedule)->not->toBeNull();
});

test('a user can view their own exercise progression', function () {
    $user = User::factory()->create();
    $exercise = Exercise::factory()->for($user)->create();

    $this->actingAs($user)
        ->get("/trending/{$exercise->id}")
        ->assertInertia(fn (Assert $page) => $page
            ->component('trending/Show')
            ->where('exercise.id', $exercise->id)
        );
});

test('a user cannot view another user\'s exercise progression', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $exercise = Exercise::factory()->for($owner)->create();

    $this->actingAs($intruder)
        ->get("/trending/{$exercise->id}")
        ->assertForbidden();
});
