<?php

namespace App\Http\Controllers;

use App\Actions\Dumbbells\CalculateDumbbellLoadouts;
use App\Actions\WorkoutSessions\CompleteExerciseGoals;
use App\Actions\WorkoutSessions\PrepareWorkoutSessionData;
use App\DataTransferObjects\DumbbellLoadout;
use App\Enums\DumbbellMode;
use App\Http\Requests\StoreWorkoutSessionRequest;
use App\Models\WorkoutSession;
use Illuminate\Http\Request;

class WorkoutSessionController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(WorkoutSession::class, 'workoutSession');
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $sessions = $request->user()
            ->workoutSessions()
            ->with([
                'routine',
                'exercises.exercise',
                'exercises.sets',
            ])
            ->orderByDesc('ended_at')
            ->paginate(20);

        return view('workout-sessions.index', [
            'sessions' => $sessions,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(Request $request)
    {
        return view('workout-sessions.create', [
            'routines' => $request->user()->routines()->withCount('exercises')->orderBy('name')->get(),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreWorkoutSessionRequest $request)
    {
        $workoutSession = $request->user()->workoutSessions()->create($request->validated());

        return redirect()->route('workouts.edit', $workoutSession);
    }

    /**
     * Display the workout session.
     * This is designed to be used after a session has completed and is no longer in-progress.
     */
    public function show(WorkoutSession $workoutSession)
    {
        $workoutSession->load([
            'routine',
            'exercises.exercise',
            'exercises.sets',
            'completedGoals.exercise',
        ]);

        return view('workout-sessions.show', [
            'session' => $workoutSession,
            'completedGoals' => $workoutSession->completedGoals,
        ]);
    }

    /**
     * Show the form for editing the workout session.
     * This is the UI to be shown while a session is in-progress and exercises are being completed in real time.
     */
    public function edit(
        WorkoutSession $workoutSession,
        PrepareWorkoutSessionData $prepareData,
        CalculateDumbbellLoadouts $calculateLoadouts,
    ) {
        $exercises = $prepareData->execute($workoutSession);

        // Every reachable dumbbell weight, keyed by mode, for the plate calculator modal
        $dumbbellLoadouts = collect(DumbbellMode::cases())->mapWithKeys(fn (DumbbellMode $mode) => [
            $mode->value => $calculateLoadouts->fromConfig($mode)->map(fn (DumbbellLoadout $l) => $l->toArray()),
        ]);

        return view('workout-sessions.edit', [
            'workoutSession' => $workoutSession,
            'exercises' => $exercises,
            'dumbbellLoadouts' => $dumbbellLoadouts,
        ]);
    }

    /**
     * Complete the workout session.
     */
    public function complete(WorkoutSession $workoutSession, CompleteExerciseGoals $completeGoals)
    {
        $this->authorize('update', $workoutSession);

        $workoutSession->update(['ended_at' => now()]);

        $completeGoals->execute($workoutSession);

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => route('workouts.show', $workoutSession),
            ]);
        }

        return redirect()->route('workouts.show', $workoutSession);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, WorkoutSession $workoutSession)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(WorkoutSession $workoutSession)
    {
        //
    }
}
