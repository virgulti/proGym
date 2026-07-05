<?php

namespace App\Services;

use App\Models\Exercise;
use App\Models\WorkoutLog;

/**
 * Builds the per-set weight progression for an exercise across every
 * session it has ever been logged in, regardless of which schedule.
 */
class ExerciseProgressResolver
{
    /**
     * @return array{
     *     labels: array<int, string>,
     *     series: array<int, array{label: string, data: array<int, float|null>}>,
     * }
     */
    public function resolve(Exercise $exercise): array
    {
        $logs = WorkoutLog::query()
            ->where('exercise_id', $exercise->id)
            ->orderBy('performed_at')
            ->get(['weights', 'performed_at']);

        $setCount = (int) $logs->max(fn (WorkoutLog $log) => count($log->weights ?? []));

        $labels = $logs->map(fn (WorkoutLog $log) => $log->performed_at->format('d/m/Y'))->all();

        $series = [];

        for ($i = 0; $i < $setCount; $i++) {
            $series[] = [
                'label' => 'Serie '.($i + 1),
                'data' => $logs->map(fn (WorkoutLog $log) => $log->weights[$i] ?? null)->all(),
            ];
        }

        return ['labels' => $labels, 'series' => $series];
    }
}
