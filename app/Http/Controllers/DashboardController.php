<?php

namespace App\Http\Controllers;

use App\Services\NextScheduleResolver;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, NextScheduleResolver $resolver): Response
    {
        return Inertia::render('Dashboard', [
            'nextSchedule' => $resolver->resolve($request->user()),
        ]);
    }
}
