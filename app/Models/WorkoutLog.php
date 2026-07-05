<?php

namespace App\Models;

use Database\Factories\WorkoutLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $schedule_id
 * @property int $exercise_id
 * @property array<int, float|null>|null $weights
 * @property array<int, bool>|null $completed_sets
 * @property float|null $final_set_weight
 * @property Carbon $performed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['user_id', 'schedule_id', 'exercise_id', 'weights', 'completed_sets', 'final_set_weight', 'performed_at'])]
class WorkoutLog extends Model
{
    /** @use HasFactory<WorkoutLogFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'weights' => 'array',
            'completed_sets' => 'array',
            'final_set_weight' => 'float',
            'performed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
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
