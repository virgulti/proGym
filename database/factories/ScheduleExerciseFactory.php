<?php

namespace Database\Factories;

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\ScheduleExercise;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ScheduleExercise>
 */
class ScheduleExerciseFactory extends Factory
{
    protected $model = ScheduleExercise::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'schedule_id' => Schedule::factory(),
            'exercise_id' => Exercise::factory(),
            'order' => 0,
            'sets' => 3,
            'reps' => 10,
            'is_custom_reps' => false,
            'custom_reps' => null,
            'rest_seconds' => 60,
            'has_final_set' => false,
            'final_set_drop_percent' => 30,
            'superset_group' => null,
        ];
    }
}
