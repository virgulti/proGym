<?php

use App\Models\Schedule;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutLog;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the dashboard has no next schedule without an active workout', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page->where('nextSchedule', null));
});

test('the dashboard suggests the least recently performed schedule of the active workout', function () {
    $user = User::factory()->create();
    $workout = Workout::factory()->for($user)->create(['is_active' => true]);
    $recent = Schedule::factory()->for($user)->create();
    $stale = Schedule::factory()->for($user)->create();
    $workout->schedules()->attach($recent, ['order' => 1]);
    $workout->schedules()->attach($stale, ['order' => 2]);

    WorkoutLog::factory()->for($user)->for($recent, 'schedule')->create(['performed_at' => now()]);
    WorkoutLog::factory()->for($user)->for($stale, 'schedule')->create(['performed_at' => now()->subDays(10)]);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('nextSchedule.id', $stale->id)
            ->where('nextSchedule.workout_name', $workout->name)
        );
});
