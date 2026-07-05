<?php

namespace App\Console\Commands;

use App\Models\Exercise;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Exports one user's gym data (exercises, schedules, workouts, pivots, logs,
 * notes, media rows) to a JSON file, preserving original IDs, so it can be
 * replayed into another environment with GymImportData.
 */
class ExportGymData extends Command
{
    protected $signature = 'gym:export {email} {path=storage/app/gym-export.json}';

    protected $description = "Export a user's gym data to a JSON file for migrating to another environment";

    private const TABLES = [
        'exercises', 'schedules', 'schedule_exercise', 'workouts',
        'schedule_workout', 'workout_logs', 'workout_notes', 'media',
    ];

    public function handle(): int
    {
        $user = User::where('email', $this->argument('email'))->first();

        if (! $user) {
            $this->error("No user found with email {$this->argument('email')}.");

            return self::FAILURE;
        }

        $exerciseIds = DB::table('exercises')->where('user_id', $user->id)->pluck('id');
        $scheduleIds = DB::table('schedules')->where('user_id', $user->id)->pluck('id');
        $workoutIds = DB::table('workouts')->where('user_id', $user->id)->pluck('id');

        $data = [
            'exercises' => $this->rows(DB::table('exercises')->where('user_id', $user->id)),
            'schedules' => $this->rows(DB::table('schedules')->where('user_id', $user->id)),
            'schedule_exercise' => $this->rows(DB::table('schedule_exercise')->whereIn('schedule_id', $scheduleIds)),
            'workouts' => $this->rows(DB::table('workouts')->where('user_id', $user->id)),
            'schedule_workout' => $this->rows(DB::table('schedule_workout')->whereIn('workout_id', $workoutIds)),
            'workout_logs' => $this->rows(DB::table('workout_logs')->where('user_id', $user->id)),
            'workout_notes' => $this->rows(DB::table('workout_notes')->where('user_id', $user->id)),
            'media' => $this->rows(DB::table('media')->where('model_type', Exercise::class)->whereIn('model_id', $exerciseIds)),
        ];

        $path = $this->argument('path');
        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT));

        $this->info("Exported to {$path}:");

        foreach (self::TABLES as $table) {
            $this->line("  {$table}: ".count($data[$table]));
        }

        $this->newLine();
        $this->info('Upload storage/app/public/{id}/ via WinSCP for these media IDs:');
        $this->line(collect($data['media'])->pluck('id')->implode(', ') ?: '(none)');

        return self::SUCCESS;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function rows(Builder $query): array
    {
        return $query->get()->map(fn (object $row) => (array) $row)->all();
    }
}
