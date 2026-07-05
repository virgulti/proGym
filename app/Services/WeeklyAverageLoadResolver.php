<?php

namespace App\Services;

use App\Models\User;
use App\Models\WorkoutLog;
use Illuminate\Support\Carbon;

/**
 * Sums the weight lifted across all exercises (all regular sets plus the
 * final drop-set, when logged) per Monday-starting week, over a trailing
 * window of weeks, as a rough progress trend.
 */
class WeeklyVolumeResolver
{
    private const WEEKS = 12;

    /**
     * @return array{labels: array<int, string>, volumes: array<int, float>}
     */
    public function resolve(User $user): array
    {
        $firstWeekStart = now()->startOfWeek(Carbon::MONDAY)->subWeeks(self::WEEKS - 1);

        $volumePerWeek = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->where('performed_at', '>=', $firstWeekStart)
            ->get(['weights', 'final_set_weight', 'performed_at'])
            ->groupBy(fn (WorkoutLog $log) => $log->performed_at->copy()->startOfWeek(Carbon::MONDAY)->toDateString())
            ->map(fn ($logs) => $logs->sum(fn (WorkoutLog $log) => collect($log->weights ?? [])->filter(fn (?float $weight) => $weight !== null)->sum()
                + ($log->final_set_weight ?? 0)));

        $labels = [];
        $volumes = [];

        for ($i = 0; $i < self::WEEKS; $i++) {
            $weekStart = $firstWeekStart->copy()->addWeeks($i);

            $labels[] = $weekStart->format('d/m');
            $volumes[] = round($volumePerWeek->get($weekStart->toDateString(), 0), 1);
        }

        return ['labels' => $labels, 'volumes' => $volumes];
    }
}
