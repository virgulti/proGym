<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreScheduleRequest;
use App\Models\Exercise;
use App\Models\Schedule;
use App\Models\Workout;
use App\Models\WorkoutNote;
use App\Services\NextScheduleResolver;
use App\Services\PreviousSetWeightResolver;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class ScheduleController extends Controller
{
    /**
     * Display the authenticated user's schedules, ordered from the one
     * performed longest ago to the most recently performed. Schedules
     * never performed sort first. Schedules in the active workout are
     * split out from the rest, keeping this same ordering within each group.
     */
    public function index(Request $request): Response
    {
        $activeWorkout = $request->user()->workouts()->where('is_active', true)->first();
        $activeWorkoutScheduleIds = $activeWorkout?->schedules()->pluck('schedules.id')->all() ?? [];

        $schedules = $request->user()->schedules()
            ->withMax('workoutLogs as last_performed_at', 'performed_at')
            ->orderBy('last_performed_at')
            ->get()
            ->map(fn (Schedule $schedule) => [
                'id' => $schedule->id,
                'name' => $schedule->name,
                'description' => $schedule->description,
                'last_performed_label' => NextScheduleResolver::lastPerformedLabel($schedule->last_performed_at),
            ]);

        [$activeWorkoutSchedules, $otherSchedules] = $schedules->partition(
            fn (array $schedule) => in_array($schedule['id'], $activeWorkoutScheduleIds, true)
        );

        return Inertia::render('schedules/Index', [
            'activeWorkoutSchedules' => $activeWorkoutSchedules->values(),
            'otherSchedules' => $otherSchedules->values(),
        ]);
    }

    /**
     * Display a schedule with its exercises, ordered and grouped for supersets.
     */
    public function show(Schedule $schedule, PreviousSetWeightResolver $resolver): Response
    {
        Gate::authorize('view', $schedule);

        $todayNotes = WorkoutNote::query()
            ->where('schedule_id', $schedule->id)
            ->whereDate('performed_at', today())
            ->pluck('note', 'exercise_id');

        return Inertia::render('schedules/Show', [
            'schedule' => $schedule->only(['id', 'name', 'description', 'notes']),
            'exercises' => $this->presentScheduleExercises($schedule, $resolver, $todayNotes),
        ]);
    }

    /**
     * Show the form for creating a new schedule, optionally pre-associated
     * with a workout (so it's attached to it once saved).
     */
    public function create(Request $request): Response
    {
        return Inertia::render('schedules/Create', [
            'workoutId' => $request->integer('workout') ?: null,
        ]);
    }

    /**
     * Store a newly created schedule, attaching it to the given workout
     * (as the last one in its order) when one was provided.
     */
    public function store(StoreScheduleRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $workoutId = $data['workout_id'] ?? null;
        unset($data['workout_id']);

        $schedule = $request->user()->schedules()->create($data);

        if ($workoutId === null) {
            return to_route('schedules.index');
        }

        $workout = Workout::findOrFail($workoutId);
        $workout->schedules()->attach($schedule->id, ['order' => $workout->schedules()->count() + 1]);

        return to_route('workouts.index');
    }

    /**
     * Show the schedule editor: attach/detach/reorder/configure exercises.
     */
    public function edit(Schedule $schedule): Response
    {
        Gate::authorize('update', $schedule);

        $attachedIds = $schedule->exercises()->pluck('exercises.id');

        return Inertia::render('schedules/Edit', [
            'schedule' => $schedule->only(['id', 'name', 'description', 'notes']),
            'exercises' => $this->presentScheduleExercises($schedule),
            'availableExercises' => $schedule->user->exercises()
                ->whereNotIn('id', $attachedIds)
                ->get(['id', 'name']),
        ]);
    }

    /**
     * @param  Collection<int, string>|null  $todayNotes  Today's note text keyed by exercise ID.
     * @return Collection<int, array<string, mixed>>
     */
    private function presentScheduleExercises(Schedule $schedule, ?PreviousSetWeightResolver $resolver = null, ?Collection $todayNotes = null): Collection
    {
        return $schedule->exercises()->get()->map(fn (Exercise $exercise) => [
            'id' => $exercise->id,
            'name' => $exercise->name,
            'description' => $exercise->description,
            'image_url' => $exercise->getFirstMediaUrl('image') ?: null,
            'order' => $exercise->pivot->order,
            'sets' => $exercise->pivot->sets,
            'reps' => $exercise->pivot->reps,
            'is_custom_reps' => $exercise->pivot->is_custom_reps,
            'custom_reps' => $exercise->pivot->custom_reps,
            'rest_seconds' => $exercise->pivot->rest_seconds,
            'has_final_set' => $exercise->pivot->has_final_set,
            'final_set_drop_percent' => $exercise->pivot->final_set_drop_percent,
            'superset_group' => $exercise->pivot->superset_group,
            'weight_mode' => $exercise->pivot->weight_mode,
            'previous' => $resolver?->resolve($schedule, $exercise, $exercise->pivot->final_set_drop_percent),
            'today_note' => $todayNotes?->get($exercise->id),
        ]);
    }
}
