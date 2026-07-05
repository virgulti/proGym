<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Resolves the schedule the user should do next, based on the rotation of
 * schedules inside their active workout (the one performed longest ago).
 */
class NextScheduleResolver
{
    /**
     * @return array{id: int, name: string, workout_name: string, last_performed_label: string}|null
     */
    public function resolve(User $user): ?array
    {
        $activeWorkout = $user->workouts()->where('is_active', true)->first();

        if ($activeWorkout === null) {
            return null;
        }

        $schedule = $activeWorkout->schedules()
            ->reorder()
            ->withMax('workoutLogs as last_performed_at', 'performed_at')
            ->orderBy('last_performed_at')
            ->first();

        if ($schedule === null) {
            return null;
        }

        return [
            'id' => $schedule->id,
            'name' => $schedule->name,
            'workout_name' => $activeWorkout->name,
            'last_performed_label' => self::lastPerformedLabel($schedule->last_performed_at),
        ];
    }

    public static function lastPerformedLabel(?string $lastPerformedAt): string
    {
        if ($lastPerformedAt === null) {
            return 'Mai eseguita';
        }

        $days = (int) Carbon::parse($lastPerformedAt)->startOfDay()->diffInDays(now()->startOfDay());

        return match (true) {
            $days === 0 => 'Oggi',
            $days === 1 => '1 giorno fa',
            default => "{$days} giorni fa",
        };
    }
}
