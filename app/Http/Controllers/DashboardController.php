<?php

namespace App\Http\Controllers;

use App\Services\NextScheduleResolver;
use App\Services\WeeklyAttendanceResolver;
use App\Services\WeeklyAverageLoadResolver;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        NextScheduleResolver $nextSchedule,
        WeeklyAttendanceResolver $attendance,
        WeeklyAverageLoadResolver $averageLoad,
    ): Response {
        return Inertia::render('Dashboard', [
            'nextSchedule' => $nextSchedule->resolve($request->user()),
            'attendance' => $attendance->resolve($request->user()),
            'averageLoad' => $averageLoad->resolve($request->user()),
        ]);
    }
}
