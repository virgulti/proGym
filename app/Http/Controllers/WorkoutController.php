<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreWorkoutRequest;
use App\Http\Requests\UpdateWorkoutRequest;
use App\Models\Workout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class WorkoutController extends Controller
{
    /**
     * Display the authenticated user's workouts, each with its schedules.
     */
    public function index(Request $request): Response
    {
        $workouts = $request->user()->workouts()
            ->with(['schedules' => fn ($query) => $query
                ->select(['schedules.id', 'schedules.name'])
                ->withCount('exercises')])
            ->orderByDesc('is_active')
            ->get()
            ->map(fn (Workout $workout) => [
                'id' => $workout->id,
                'name' => $workout->name,
                'is_active' => $workout->is_active,
                'schedules' => $workout->schedules->map(fn ($schedule) => [
                    'id' => $schedule->id,
                    'name' => $schedule->name,
                    'order' => $schedule->pivot->order,
                    'exercises_count' => $schedule->exercises_count,
                ]),
            ]);

        return Inertia::render('workouts/Index', [
            'workouts' => $workouts,
            'availableSchedules' => $request->user()->schedules()
                ->get(['id', 'name']),
        ]);
    }

    /**
     * Store a newly created workout.
     */
    public function store(StoreWorkoutRequest $request): RedirectResponse
    {
        $request->user()->workouts()->create($request->validated());

        return back();
    }

    /**
     * Update a workout's name.
     */
    public function update(UpdateWorkoutRequest $request, Workout $workout): RedirectResponse
    {
        $workout->update($request->validated());

        return back();
    }

    /**
     * Make the given workout the user's only active workout.
     */
    public function activate(Workout $workout): RedirectResponse
    {
        Gate::authorize('update', $workout);

        $workout->activate();

        return back();
    }

    /**
     * Remove a workout (its schedules are untouched).
     */
    public function destroy(Workout $workout): RedirectResponse
    {
        Gate::authorize('delete', $workout);

        $workout->delete();

        return back();
    }
}
