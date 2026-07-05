<?php

namespace App\Services;

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\WorkoutLog;
use Illuminate\Support\Arr;

/**
 * Resolves the weight placeholders shown for an exercise inside a schedule,
 * replicating (and improving on) the logic in the old plain-PHP app's
 * session.php: getLastSessionWeights()/getCurrentSessionWeights().
 */
class PreviousSetWeightResolver
{
    /**
     * @return array{
     *     weights: array<int, float|null>,
     *     completed_sets: array<int, bool>,
     *     final_set_weight: float|null,
     *     today: array{id: int, weights: array<int, float|null>, completed_sets: array<int, bool>, final_set_weight: float|null}|null,
     * }
     */
    public function resolve(Schedule $schedule, Exercise $exercise, int $finalSetDropPercent): array
    {
        $today = WorkoutLog::query()
            ->where('schedule_id', $schedule->id)
            ->where('exercise_id', $exercise->id)
            ->whereDate('performed_at', today())
            ->latest('performed_at')
            ->first();

        $history = WorkoutLog::query()
            ->where('schedule_id', $schedule->id)
            ->where('exercise_id', $exercise->id)
            ->whereDate('performed_at', '<', today())
            ->latest('performed_at')
            ->first();

        $historyWeights = $history?->weights ?? [];

        return [
            'weights' => $historyWeights,
            'completed_sets' => $history?->completed_sets ?? [],
            'final_set_weight' => $this->resolveFinalSetPlaceholder($historyWeights, $history?->final_set_weight, $finalSetDropPercent),
            'today' => $today ? [
                'id' => $today->id,
                'weights' => $today->weights ?? [],
                'completed_sets' => $today->completed_sets ?? [],
                'final_set_weight' => $today->final_set_weight,
            ] : null,
        ];
    }

    /**
     * @param  array<int, float|null>  $historyWeights
     */
    private function resolveFinalSetPlaceholder(array $historyWeights, ?float $historicalFinalSetWeight, int $finalSetDropPercent): ?float
    {
        $lastRegularWeight = Arr::last($historyWeights);

        $computedFromRegular = $lastRegularWeight !== null
            ? round($lastRegularWeight * (1 - $finalSetDropPercent / 100), 2)
            : null;

        return match (true) {
            $computedFromRegular !== null && $historicalFinalSetWeight !== null => max($computedFromRegular, $historicalFinalSetWeight),
            $computedFromRegular !== null => $computedFromRegular,
            default => $historicalFinalSetWeight,
        };
    }
}
