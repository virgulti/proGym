<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkoutLogRequest;
use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\WorkoutLog;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class WorkoutLogController extends Controller
{
    /**
     * Record (or update, if already logged today) the weights for an
     * exercise within a schedule.
     */
    public function store(StoreWorkoutLogRequest $request, Schedule $schedule, Exercise $exercise): RedirectResponse
    {
        abort_unless($schedule->exercises()->where('exercises.id', $exercise->id)->exists(), 404);

        $data = $request->validated();

        $log = WorkoutLog::query()
            ->where('schedule_id', $schedule->id)
            ->where('exercise_id', $exercise->id)
            ->whereDate('performed_at', today())
            ->first();

        $attributes = [
            'weights' => $data['weights'],
            'completed_sets' => $data['completed_sets'] ?? null,
            'final_set_weight' => $data['final_set_weight'] ?? null,
            'performed_at' => now(),
        ];

        if ($log) {
            $log->update($attributes);
        } else {
            WorkoutLog::create([
                'user_id' => $request->user()->id,
                'schedule_id' => $schedule->id,
                'exercise_id' => $exercise->id,
                ...$attributes,
            ]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => "Salvato: {$exercise->name}"]);

        return back();
    }
}
