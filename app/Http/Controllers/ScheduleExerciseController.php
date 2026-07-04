<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderScheduleExerciseRequest;
use App\Http\Requests\StoreScheduleExerciseRequest;
use App\Http\Requests\UpdateScheduleExerciseRequest;
use App\Models\Exercise;
use App\Models\Schedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class ScheduleExerciseController extends Controller
{
    /**
     * Attach a catalog exercise to a schedule with its pivot configuration.
     */
    public function store(StoreScheduleExerciseRequest $request, Schedule $schedule): RedirectResponse
    {
        $data = $request->validated();
        $exerciseId = $data['exercise_id'];
        unset($data['exercise_id']);

        $schedule->exercises()->attach($exerciseId, $data);

        return back();
    }

    /**
     * Update the pivot configuration for an exercise already in the schedule.
     */
    public function update(UpdateScheduleExerciseRequest $request, Schedule $schedule, Exercise $exercise): RedirectResponse
    {
        $schedule->exercises()->updateExistingPivot($exercise->id, $request->validated());

        return back();
    }

    /**
     * Remove an exercise from the schedule (the exercise itself and its
     * workout logs are untouched).
     */
    public function destroy(Schedule $schedule, Exercise $exercise): RedirectResponse
    {
        Gate::authorize('update', $schedule);

        $schedule->exercises()->detach($exercise->id);

        return back();
    }

    /**
     * Reorder the schedule's exercises according to the given sequence.
     */
    public function reorder(ReorderScheduleExerciseRequest $request, Schedule $schedule): RedirectResponse
    {
        foreach ($request->validated('exercise_ids') as $index => $exerciseId) {
            $schedule->exercises()->updateExistingPivot($exerciseId, ['order' => $index + 1]);
        }

        return back();
    }
}
