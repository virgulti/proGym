<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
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
}
