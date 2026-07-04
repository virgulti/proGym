<?php

namespace Database\Factories;

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\User;
use App\Models\WorkoutLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WorkoutLog>
 */
class WorkoutLogFactory extends Factory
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
            'weights' => [fake()->randomFloat(1, 10, 100), fake()->randomFloat(1, 10, 100)],
            'final_set_weight' => null,
            'performed_at' => fake()->dateTimeBetween('-6 months', 'now'),
        ];
    }
}
