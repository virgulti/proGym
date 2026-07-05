<?php

namespace App\Services;

use App\Models\User;
use App\Models\WorkoutLog;
use Illuminate\Support\Carbon;

/**
 * Averages the weight lifted per set (regular sets plus the final drop-set,
 * when logged) per Monday-starting week, over a trailing window of weeks.
 *
 * A raw weekly sum is misleading as a progress trend: it goes up simply by
 * training more often that week, or by doing more exercises/sets, even if
 * the actual weights used didn't change. Dividing by the number of sets
 * performed that week removes both of those biases, leaving a number that
 * only moves when the weights themselves go up or down.
 */
class WeeklyAverageLoadResolver
{
    private const WEEKS = 12;

    /**
     * @return array{labels: array<int, string>, averages: array<int, float>}
     */
    public function resolve(User $user): array
    {
        $firstWeekStart = now()->startOfWeek(Carbon::MONDAY)->subWeeks(self::WEEKS - 1);

        $logsByWeek = WorkoutLog::query()
            ->where('user_id', $user->id)
            ->where('performed_at', '>=', $firstWeekStart)
            ->get(['weights', 'final_set_weight', 'performed_at'])
            ->groupBy(fn (WorkoutLog $log) => $log->performed_at->copy()->startOfWeek(Carbon::MONDAY)->toDateString());

        $averagePerWeek = $logsByWeek->map(function ($logs) {
            $loggedWeights = $logs->flatMap(function (WorkoutLog $log) {
                $weights = collect($log->weights ?? [])->filter(fn (?float $weight) => $weight !== null)->values();

                if ($log->final_set_weight !== null) {
                    $weights->push($log->final_set_weight);
                }

                return $weights;
            });

            return $loggedWeights->isEmpty() ? 0 : $loggedWeights->avg();
        });

        $labels = [];
        $averages = [];

        for ($i = 0; $i < self::WEEKS; $i++) {
            $weekStart = $firstWeekStart->copy()->addWeeks($i);

            $labels[] = $weekStart->format('d/m');
            $averages[] = round($averagePerWeek->get($weekStart->toDateString(), 0), 1);
        }

        return ['labels' => $labels, 'averages' => $averages];
    }
}
