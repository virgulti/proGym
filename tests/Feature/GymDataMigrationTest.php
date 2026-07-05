<?php

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\User;
use App\Models\Workout;
use App\Models\WorkoutLog;

function seedGymData(User $user): array
{
    $exercise = Exercise::factory()->for($user)->create();
    $schedule = Schedule::factory()->for($user)->create();
    $schedule->exercises()->attach($exercise, ['order' => 1, 'sets' => 3, 'rest_seconds' => 60, 'final_set_drop_percent' => 30]);

    $workout = Workout::factory()->for($user)->create();
    $workout->schedules()->attach($schedule, ['order' => 1]);

    WorkoutLog::factory()->for($user)->for($schedule)->for($exercise)->create();

    DB::table('workout_notes')->insert([
        'user_id' => $user->id,
        'schedule_id' => $schedule->id,
        'exercise_id' => $exercise->id,
        'note' => 'Test note',
        'performed_at' => now(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::table('media')->insert([
        'model_type' => Exercise::class,
        'model_id' => $exercise->id,
        'collection_name' => 'image',
        'name' => $exercise->name,
        'file_name' => 'photo.png',
        'mime_type' => 'image/png',
        'disk' => 'public',
        'size' => 1234,
        'manipulations' => '[]',
        'custom_properties' => '[]',
        'generated_conversions' => '[]',
        'responsive_images' => '[]',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    return compact('exercise', 'schedule', 'workout');
}

test('gym:export writes every related table to the JSON file', function () {
    $user = User::factory()->create(['email' => 'dev@example.com']);
    seedGymData($user);

    $path = storage_path('app/gym-export-test.json');

    $this->artisan('gym:export', ['email' => 'dev@example.com', 'path' => $path])
        ->assertSuccessful();

    $data = json_decode(file_get_contents($path), true);

    expect($data['exercises'])->toHaveCount(1)
        ->and($data['schedules'])->toHaveCount(1)
        ->and($data['schedule_exercise'])->toHaveCount(1)
        ->and($data['workouts'])->toHaveCount(1)
        ->and($data['schedule_workout'])->toHaveCount(1)
        ->and($data['workout_logs'])->toHaveCount(1)
        ->and($data['workout_notes'])->toHaveCount(1)
        ->and($data['media'])->toHaveCount(1);

    unlink($path);
});

test('gym:export fails for an unknown email', function () {
    $this->artisan('gym:export', ['email' => 'nobody@example.com'])
        ->assertFailed();
});

test('gym:import recreates every table pointed at the target account, preserving IDs', function () {
    $devUser = User::factory()->create(['email' => 'dev@example.com']);
    $seeded = seedGymData($devUser);

    $path = storage_path('app/gym-export-test.json');
    $this->artisan('gym:export', ['email' => 'dev@example.com', 'path' => $path])->assertSuccessful();

    // Simulate a fresh production database: wipe everything gym-related.
    DB::table('media')->delete();
    DB::table('workout_notes')->delete();
    DB::table('workout_logs')->delete();
    DB::table('schedule_workout')->delete();
    DB::table('schedule_exercise')->delete();
    DB::table('workouts')->delete();
    DB::table('schedules')->delete();
    DB::table('exercises')->delete();

    $prodUser = User::factory()->create(['email' => 'prod@example.com']);

    $this->artisan('gym:import', ['path' => $path, 'email' => 'prod@example.com'])
        ->assertSuccessful();

    $exercise = Exercise::find($seeded['exercise']->id);
    $schedule = Schedule::find($seeded['schedule']->id);
    $workout = Workout::find($seeded['workout']->id);

    expect($exercise->user_id)->toBe($prodUser->id)
        ->and($schedule->user_id)->toBe($prodUser->id)
        ->and($workout->user_id)->toBe($prodUser->id)
        ->and($schedule->exercises()->count())->toBe(1)
        ->and($workout->schedules()->count())->toBe(1)
        ->and(DB::table('workout_logs')->where('user_id', $prodUser->id)->count())->toBe(1)
        ->and(DB::table('workout_notes')->where('user_id', $prodUser->id)->count())->toBe(1)
        ->and(DB::table('media')->where('model_id', $exercise->id)->count())->toBe(1);

    unlink($path);
});

test('gym:import refuses to run if any target ID already exists', function () {
    $devUser = User::factory()->create(['email' => 'dev@example.com']);
    $seeded = seedGymData($devUser);

    $path = storage_path('app/gym-export-test.json');
    $this->artisan('gym:export', ['email' => 'dev@example.com', 'path' => $path])->assertSuccessful();

    $prodUser = User::factory()->create(['email' => 'prod@example.com']);

    // An unrelated media row already occupies the exported media row's ID,
    // simulating a genuine conflict for the import to detect.
    $mediaId = DB::table('media')->where('model_id', $seeded['exercise']->id)->value('id');
    DB::table('media')->delete();
    DB::table('media')->insert([
        'id' => $mediaId,
        'model_type' => Exercise::class,
        'model_id' => $seeded['exercise']->id,
        'collection_name' => 'image',
        'name' => 'unrelated',
        'file_name' => 'unrelated.png',
        'disk' => 'public',
        'size' => 1,
        'manipulations' => '[]',
        'custom_properties' => '[]',
        'generated_conversions' => '[]',
        'responsive_images' => '[]',
    ]);

    $this->artisan('gym:import', ['path' => $path, 'email' => 'prod@example.com'])
        ->assertFailed();

    expect(DB::table('media')->count())->toBe(1) // still just the unrelated row, no duplicate
        ->and(DB::table('exercises')->where('user_id', $prodUser->id)->count())->toBe(0);

    unlink($path);
});

test('gym:import fails for an unknown email', function () {
    $devUser = User::factory()->create(['email' => 'dev@example.com']);
    seedGymData($devUser);

    $path = storage_path('app/gym-export-test.json');
    $this->artisan('gym:export', ['email' => 'dev@example.com', 'path' => $path])->assertSuccessful();

    $this->artisan('gym:import', ['path' => $path, 'email' => 'nobody@example.com'])
        ->assertFailed();

    unlink($path);
});
