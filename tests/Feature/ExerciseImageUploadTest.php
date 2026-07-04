<?php

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('a user can upload an image when creating an exercise', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)->post('/exercises', [
        'name' => 'Squat',
        'image' => UploadedFile::fake()->image('squat.jpg'),
    ])->assertRedirect('/exercises');

    $exercise = Exercise::where('name', 'Squat')->firstOrFail();

    expect($exercise->getMedia('image'))->toHaveCount(1)
        ->and($exercise->getFirstMediaUrl('image'))->not->toBe('');
});

test('uploading a new image replaces the previous one', function () {
    Storage::fake('public');
    $user = User::factory()->create();
    $exercise = Exercise::factory()->for($user)->create();
    $exercise->addMedia(UploadedFile::fake()->image('old.jpg'))->toMediaCollection('image');

    expect($exercise->getMedia('image'))->toHaveCount(1);
    $oldMediaId = $exercise->getFirstMedia('image')->id;

    $this->actingAs($user)->put("/exercises/{$exercise->id}", [
        'name' => $exercise->name,
        'image' => UploadedFile::fake()->image('new.jpg'),
    ])->assertRedirect('/exercises');

    $exercise->refresh();

    expect($exercise->getMedia('image'))->toHaveCount(1)
        ->and($exercise->getFirstMedia('image')->id)->not->toBe($oldMediaId);
});

test('an oversized image is rejected', function () {
    Storage::fake('public');
    $user = User::factory()->create();

    $this->actingAs($user)->post('/exercises', [
        'name' => 'Squat',
        'image' => UploadedFile::fake()->create('too-big.jpg', 6000, 'image/jpeg'),
    ])->assertInvalid(['image']);
});
