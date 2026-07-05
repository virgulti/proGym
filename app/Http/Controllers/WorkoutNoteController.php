<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkoutNoteRequest;
use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\WorkoutNote;
use Illuminate\Http\RedirectResponse;

class WorkoutNoteController extends Controller
{
    /**
     * Save (or clear, if blank) today's note for an exercise within a schedule.
     */
    public function store(StoreWorkoutNoteRequest $request, Schedule $schedule, Exercise $exercise): RedirectResponse
    {
        abort_unless($schedule->exercises()->where('exercises.id', $exercise->id)->exists(), 404);

        $note = trim((string) $request->validated('note'));

        $existing = WorkoutNote::query()
            ->where('schedule_id', $schedule->id)
            ->where('exercise_id', $exercise->id)
            ->whereDate('performed_at', today())
            ->first();

        if ($note === '') {
            $existing?->delete();

            return back();
        }

        if ($existing) {
            $existing->update(['note' => $note]);
        } else {
            WorkoutNote::create([
                'user_id' => $request->user()->id,
                'schedule_id' => $schedule->id,
                'exercise_id' => $exercise->id,
                'note' => $note,
                'performed_at' => now(),
            ]);
        }

        return back();
    }
}
