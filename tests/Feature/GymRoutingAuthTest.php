<?php

use App\Models\Schedule;
use App\Models\User;

test('guests are redirected to login when visiting schedules', function () {
    $this->get('/schedules')->assertRedirect('/login');
});

test('guests are redirected to login when visiting exercises', function () {
    $this->get('/exercises')->assertRedirect('/login');
});

test('an authenticated user only sees their own schedules', function () {
    $user = User::factory()->create();
    $otherUser = User::factory()->create();

    Schedule::factory()->for($user)->create(['name' => 'Mine']);
    Schedule::factory()->for($otherUser)->create(['name' => 'Not mine']);

    $response = $this->actingAs($user)->get('/schedules');

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('schedules/Index')
        ->has('otherSchedules', 1)
        ->where('otherSchedules.0.name', 'Mine')
    );
});
