<?php

namespace App\Http\Controllers;

use App\Services\NextScheduleResolver;
use App\Services\WeeklyAttendanceResolver;
use App\Services\WeeklyVolumeResolver;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        NextScheduleResolver $nextSchedule,
        WeeklyAttendanceResolver $attendance,
        WeeklyVolumeResolver $volume,
    ): Response {
        return Inertia::render('Dashboard', [
            'nextSchedule' => $nextSchedule->resolve($request->user()),
            'attendance' => $attendance->resolve($request->user()),
            'volume' => $volume->resolve($request->user()),
        ]);
    }
}
