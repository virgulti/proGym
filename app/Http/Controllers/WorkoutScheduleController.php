<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderWorkoutScheduleRequest;
use App\Http\Requests\StoreWorkoutScheduleRequest;
use App\Models\Schedule;
use App\Models\Workout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class WorkoutScheduleController extends Controller
{
    /**
     * Attach a schedule to a workout.
     */
    public function store(StoreWorkoutScheduleRequest $request, Workout $workout): RedirectResponse
    {
        $data = $request->validated();
        $scheduleId = $data['schedule_id'];
        unset($data['schedule_id']);

        $workout->schedules()->attach($scheduleId, $data);

        return back();
    }

    /**
     * Remove a schedule from a workout (the schedule itself is untouched).
     */
    public function destroy(Workout $workout, Schedule $schedule): RedirectResponse
    {
        Gate::authorize('update', $workout);

        $workout->schedules()->detach($schedule->id);

        return back();
    }

    /**
     * Reorder a workout's schedules according to the given sequence.
     */
    public function reorder(ReorderWorkoutScheduleRequest $request, Workout $workout): RedirectResponse
    {
        foreach ($request->validated('schedule_ids') as $index => $scheduleId) {
            $workout->schedules()->updateExistingPivot($scheduleId, ['order' => $index + 1]);
        }

        return back();
    }
}
