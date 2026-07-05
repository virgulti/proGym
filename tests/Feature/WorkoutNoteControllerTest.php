<?php

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\User;
use App\Models\WorkoutNote;

test('a user can save a note for an exercise in a schedule', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();
    $schedule->exercises()->attach($exercise, ['order' => 1, 'sets' => 3, 'rest_seconds' => 60, 'final_set_drop_percent' => 30]);

    $this->actingAs($user)->post("/schedules/{$schedule->id}/exercises/{$exercise->id}/notes", [
        'note' => 'Ginocchio destro un po\' dolorante.',
    ])->assertRedirect();

    expect(WorkoutNote::query()->where('schedule_id', $schedule->id)->where('exercise_id', $exercise->id)->first()?->note)
        ->toBe('Ginocchio destro un po\' dolorante.');
});

test('saving a note twice the same day updates it instead of duplicating it', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();
    $schedule->exercises()->attach($exercise, ['order' => 1, 'sets' => 3, 'rest_seconds' => 60, 'final_set_drop_percent' => 30]);

    $this->actingAs($user)->post("/schedules/{$schedule->id}/exercises/{$exercise->id}/notes", ['note' => 'Prima nota']);
    $this->actingAs($user)->post("/schedules/{$schedule->id}/exercises/{$exercise->id}/notes", ['note' => 'Nota aggiornata']);

    $notes = WorkoutNote::query()->where('schedule_id', $schedule->id)->where('exercise_id', $exercise->id)->get();
    expect($notes)->toHaveCount(1)
        ->and($notes->first()->note)->toBe('Nota aggiornata');
});

test('submitting a blank note clears it', function () {
    $user = User::factory()->create();
    $schedule = Schedule::factory()->for($user)->create();
    $exercise = Exercise::factory()->for($user)->create();
    $schedule->exercises()->attach($exercise, ['order' => 1, 'sets' => 3, 'rest_seconds' => 60, 'final_set_drop_percent' => 30]);
    WorkoutNote::factory()->for($user)->for($schedule)->for($exercise)->create(['performed_at' => now()]);

    $this->actingAs($user)->post("/schedules/{$schedule->id}/exercises/{$exercise->id}/notes", [
        'note' => '  ',
    ])->assertRedirect();

    expect(WorkoutNote::query()->where('schedule_id', $schedule->id)->where('exercise_id', $exercise->id)->count())->toBe(0);
});

test('a user cannot save a note on another user\'s schedule', function () {
    $owner = User::factory()->create();
    $intruder = User::factory()->create();
    $schedule = Schedule::factory()->for($owner)->create();
    $exercise = Exercise::factory()->for($owner)->create();
    $schedule->exercises()->attach($exercise, ['order' => 1, 'sets' => 3, 'rest_seconds' => 60, 'final_set_drop_percent' => 30]);

    $this->actingAs($intruder)->post("/schedules/{$schedule->id}/exercises/{$exercise->id}/notes", [
        'note' => 'Non dovrebbe funzionare',
    ])->assertForbidden();
});
