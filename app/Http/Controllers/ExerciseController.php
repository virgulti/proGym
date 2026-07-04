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
        $exercises = $request->user()->exercises()->get(['id', 'name', 'description'])
            ->map(fn (Exercise $exercise) => $this->present($exercise));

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
        $exercise = $request->user()->exercises()->create($request->safe()->except('image'));

        if ($request->hasFile('image')) {
            $exercise->addMediaFromRequest('image')->toMediaCollection('image');
        }

        return to_route('exercises.index');
    }

    /**
     * Show the form for editing an exercise.
     */
    public function edit(Exercise $exercise): Response
    {
        Gate::authorize('update', $exercise);

        return Inertia::render('exercises/Edit', [
            'exercise' => $this->present($exercise),
        ]);
    }

    /**
     * Update an exercise in the catalog.
     */
    public function update(UpdateExerciseRequest $request, Exercise $exercise): RedirectResponse
    {
        $exercise->update($request->safe()->except('image'));

        if ($request->hasFile('image')) {
            $exercise->addMediaFromRequest('image')->toMediaCollection('image');
        }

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

    /**
     * @return array{id: int, name: string, description: string|null, image_url: string|null}
     */
    private function present(Exercise $exercise): array
    {
        return [
            'id' => $exercise->id,
            'name' => $exercise->name,
            'description' => $exercise->description,
            'image_url' => $exercise->getFirstMediaUrl('image') ?: null,
        ];
    }
}
