<?php

namespace App\Models;

use Database\Factories\ScheduleExerciseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $schedule_id
 * @property int $exercise_id
 * @property int $order
 * @property int $sets
 * @property int|null $reps
 * @property bool $is_custom_reps
 * @property array<int, int>|null $custom_reps
 * @property int $rest_seconds
 * @property bool $has_final_set
 * @property int $final_set_drop_percent
 * @property int|null $superset_group
 * @property string $weight_mode
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'order',
    'sets',
    'reps',
    'is_custom_reps',
    'custom_reps',
    'rest_seconds',
    'has_final_set',
    'final_set_drop_percent',
    'superset_group',
    'weight_mode',
])]
class ScheduleExercise extends Pivot
{
    /** @use HasFactory<ScheduleExerciseFactory> */
    use HasFactory;

    public $incrementing = true;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_custom_reps' => 'boolean',
            'custom_reps' => 'array',
            'has_final_set' => 'boolean',
        ];
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(Schedule::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}
