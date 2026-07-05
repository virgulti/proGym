<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Counts the number of distinct days per week (Monday-Sunday) the user
 * logged a workout, over a trailing window of weeks.
 */
class WeeklyAttendanceResolver
{
    private const WEEKS = 12;

    /**
     * @return array{labels: array<int, string>, counts: array<int, int>}
     */
    public function resolve(User $user): array
    {
        $firstWeekStart = now()->startOfWeek(Carbon::MONDAY)->subWeeks(self::WEEKS - 1);

        $visitsPerWeek = DB::table('workout_logs')
            ->where('user_id', $user->id)
            ->where('performed_at', '>=', $firstWeekStart)
            ->selectRaw('date(performed_at) as day')
            ->distinct()
            ->get()
            ->groupBy(fn (object $row) => Carbon::parse($row->day)->startOfWeek(Carbon::MONDAY)->toDateString())
            ->map->count();

        $labels = [];
        $counts = [];

        for ($i = 0; $i < self::WEEKS; $i++) {
            $weekStart = $firstWeekStart->copy()->addWeeks($i);

            $labels[] = $weekStart->format('d/m');
            $counts[] = $visitsPerWeek->get($weekStart->toDateString(), 0);
        }

        return ['labels' => $labels, 'counts' => $counts];
    }
}
