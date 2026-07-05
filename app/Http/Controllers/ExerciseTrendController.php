<?php

namespace App\Http\Controllers;

use App\Models\Exercise;
use App\Services\ExerciseProgressResolver;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ExerciseTrendController extends Controller
{
    /**
     * List the exercises attached to at least one of the user's schedules.
     */
    public function index(Request $request): Response
    {
        $exercises = $request->user()->exercises()
            ->whereHas('schedules')
            ->get(['id', 'name']);

        return Inertia::render('trending/Index', [
            'exercises' => $exercises,
        ]);
    }

    /**
     * Show an exercise's per-set weight progression across every session.
     */
    public function show(Exercise $exercise, ExerciseProgressResolver $resolver): Response
    {
        Gate::authorize('view', $exercise);

        return Inertia::render('trending/Show', [
            'exercise' => $exercise->only(['id', 'name']),
            'progress' => $resolver->resolve($exercise),
        ]);
    }
}
