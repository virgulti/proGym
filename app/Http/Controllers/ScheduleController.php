<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    /**
     * Display the authenticated user's schedules.
     */
    public function index(Request $request): Response
    {
        $schedules = $request->user()->schedules()->get(['id', 'name', 'description']);

        return Inertia::render('schedules/Index', [
            'schedules' => $schedules,
        ]);
    }
}
