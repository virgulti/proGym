<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreExerciseRequest;
use App\Http\Requests\UpdateExerciseRequest;
use App\Models\Exercise;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ExerciseController extends Controller
{
    /**
     * Display the authenticated user's exercise catalog.
     */
    public function index(Request $request): Response
    {
        $exercises = $request->user()->exercises()->get(['id', 'name', 'description']);

        return Inertia::render('exercises/Index', [
            'exercises' => $exercises,
        ]);
    }

    /**
     * Show the form for creating a new exercise.
     */
    public function create(): Response
    {
        return Inertia::render('exercises/Create');
    }

    /**
     * Store a newly created exercise in the catalog.
     */
    public function store(StoreExerciseRequest $request): RedirectResponse
    {
        $request->user()->exercises()->create($request->validated());

        return to_route('exercises.index');
    }

    /**
     * Show the form for editing an exercise.
     */
    public function edit(Exercise $exercise): Response
    {
        Gate::authorize('update', $exercise);

        return Inertia::render('exercises/Edit', [
            'exercise' => $exercise->only(['id', 'name', 'description']),
        ]);
    }

    /**
     * Update an exercise in the catalog.
     */
    public function update(UpdateExerciseRequest $request, Exercise $exercise): RedirectResponse
    {
        $exercise->update($request->validated());

        return to_route('exercises.index');
    }

    /**
     * Remove an exercise from the catalog.
     */
    public function destroy(Exercise $exercise): RedirectResponse
    {
        Gate::authorize('delete', $exercise);

        if ($exercise->workoutLogs()->exists()) {
            return back()->withErrors([
                'exercise' => 'Non puoi eliminare un esercizio che ha gia\' delle sessioni registrate.',
            ]);
        }

        $exercise->delete();

        return to_route('exercises.index');
    }
}
