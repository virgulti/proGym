<?php

namespace Database\Seeders;

use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\ScheduleExercise;
use App\Models\User;
use App\Models\WorkoutLog;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Imports the real historical data from the old plain-PHP app
 * (../old-easygym/easygym.sql), pre-extracted into
 * database/legacy/easygym-export.json. Safe to re-run: every write is
 * keyed on a natural identifier (email, schedule/exercise name, or the
 * schedule+exercise+performed_at triple) so nothing is duplicated.
 *
 * See ../old-easygym/session.php for the field semantics this mapping
 * relies on: `exercises.w_max` in the legacy schema is a PERCENTAGE
 * (-> final_set_drop_percent), while `sessions.w_max` is an actual
 * recorded WEIGHT (-> final_set_weight). Do not swap the two.
 */
class LegacyGymDataSeeder extends Seeder
{
    private const FIXTURE_PATH = __DIR__.'/../legacy/easygym-export.json';

    public function run(): void
    {
        $data = json_decode(file_get_contents(self::FIXTURE_PATH), true, flags: JSON_THROW_ON_ERROR);

        $user = $this->importUser();
        $scheduleMap = $this->importSchedules($data['schedules'], $user);
        $exerciseMap = $this->importExercises($data['exercises'], $user);

        $this->importScheduleExercises($data['exercises'], $scheduleMap, $exerciseMap);
        $this->importWorkoutLogs($data['sessions'], $user, $scheduleMap, $exerciseMap);
    }

    private function importUser(): User
    {
        return User::query()->firstOrCreate(
            ['email' => 'stefano.virgulti@gmail.com'],
            [
                'name' => 'Stefano',
                'password' => Hash::make(Str::random(32)),
                'email_verified_at' => now(),
            ]
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $schedules
     * @return array<int, int> legacy schedule id => new Schedule id
     */
    private function importSchedules(array $schedules, User $user): array
    {
        $map = [];

        foreach ($schedules as $row) {
            $schedule = Schedule::query()->updateOrCreate(
                ['user_id' => $user->id, 'name' => $row['name']],
                [
                    'description' => $row['description'],
                    'notes' => $row['notes'],
                ]
            );

            $map[$row['id']] = $schedule->id;
        }

        return $map;
    }

    /**
     * Deduplicates by name: legacy exercises are one row per schedule
     * instance, the new catalog is reusable across schedules.
     *
     * @param  array<int, array<string, mixed>>  $exercises
     * @return array<int, int> legacy exercise id => catalog Exercise id
     */
    private function importExercises(array $exercises, User $user): array
    {
        $map = [];

        foreach ($exercises as $row) {
            $exercise = Exercise::query()->firstOrCreate([
                'user_id' => $user->id,
                'name' => $row['name'],
            ]);

            $map[$row['id']] = $exercise->id;
        }

        return $map;
    }

    /**
     * @param  array<int, array<string, mixed>>  $exerciseRows
     * @param  array<int, int>  $scheduleMap
     * @param  array<int, int>  $exerciseMap
     */
    private function importScheduleExercises(array $exerciseRows, array $scheduleMap, array $exerciseMap): void
    {
        $supersetGroups = $this->resolveSupersetGroups($exerciseRows);

        foreach ($exerciseRows as $row) {
            $isCustomReps = (bool) $row['is_custom_reps'];

            $customReps = $isCustomReps
                ? collect(range(1, 10))->map(fn (int $n) => $row['r'.$n])->filter(fn ($v) => $v !== null)->values()->all()
                : null;

            ScheduleExercise::query()->updateOrCreate(
                [
                    'schedule_id' => $scheduleMap[$row['schedule_id']],
                    'exercise_id' => $exerciseMap[$row['id']],
                ],
                [
                    'order' => $row['order'],
                    'sets' => $row['sets'],
                    'reps' => $isCustomReps ? null : $row['reps'],
                    'is_custom_reps' => $isCustomReps,
                    'custom_reps' => $customReps,
                    'rest_seconds' => $row['rest'],
                    'has_final_set' => (bool) $row['is_set_max'],
                    'final_set_drop_percent' => $row['w_max'] ?? 30,
                    'superset_group' => $supersetGroups[$row['id']] ?? null,
                ]
            );
        }
    }

    /**
     * Legacy `superset` is a boolean flag that only ever pairs an exercise
     * with the immediately preceding one (by `order`) in the same
     * schedule. Turn each adjacent pair into a shared group number,
     * scoped per schedule.
     *
     * @param  array<int, array<string, mixed>>  $exerciseRows
     * @return array<int, int> legacy exercise id => superset group number
     */
    private function resolveSupersetGroups(array $exerciseRows): array
    {
        $groups = [];

        foreach (collect($exerciseRows)->groupBy('schedule_id') as $rows) {
            $sorted = $rows->sortBy('order')->values();
            $groupNumber = 0;
            $previous = null;

            foreach ($sorted as $row) {
                if ($previous && $row['superset'] && $previous['superset'] && $row['order'] === $previous['order'] + 1) {
                    $groups[$previous['id']] ??= ++$groupNumber;
                    $groups[$row['id']] = $groups[$previous['id']];
                }
                $previous = $row;
            }
        }

        return $groups;
    }

    /**
     * @param  array<int, array<string, mixed>>  $sessions
     * @param  array<int, int>  $scheduleMap
     * @param  array<int, int>  $exerciseMap
     */
    private function importWorkoutLogs(array $sessions, User $user, array $scheduleMap, array $exerciseMap): void
    {
        foreach ($sessions as $row) {
            $weights = collect(range(1, 10))->map(fn (int $n) => $row['w'.$n])->all();

            // Trim trailing unset sets but keep internal nulls (0 vs "not done").
            while ($weights !== [] && end($weights) === null) {
                array_pop($weights);
            }

            WorkoutLog::query()->updateOrCreate(
                [
                    'schedule_id' => $scheduleMap[$row['schedule_id']],
                    'exercise_id' => $exerciseMap[$row['exercise_id']],
                    'performed_at' => $row['timestamp'],
                ],
                [
                    'user_id' => $user->id,
                    'weights' => $weights,
                    'final_set_weight' => $row['w_max'],
                ]
            );
        }
    }
}
