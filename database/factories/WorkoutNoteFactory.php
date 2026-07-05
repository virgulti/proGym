<?php

namespace Database\Factories;

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\User;
use App\Models\WorkoutNote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkoutNote>
 */
class WorkoutNoteFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'schedule_id' => Schedule::factory(),
            'exercise_id' => Exercise::factory(),
            'note' => fake()->sentence(),
            'performed_at' => now(),
        ];
    }
}
