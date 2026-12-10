<?php
/** @var \App\Models\WorkoutSession $workoutSession */
/** @var \Illuminate\Support\Collection<\App\DataTransferObjects\WorkoutExerciseData> $exercises */
?>
@extends('layouts.page')

@section('title', 'Workout Session')

@section('header')
    <h1>Workout: {{ $workoutSession->routine?->name ?? 'Unknown Workout' }}</h1>
    <p>Started: {{ $workoutSession->started_at->format('g:i A') }}</p>
@endsection

@section('content')
    <div id="workout-session"
         data-session-id="{{ $workoutSession->id }}"
         data-csrf="{{ csrf_token() }}"
         data-total-exercises="{{ $exercises->count() }}">

        @foreach($exercises as $exerciseData)
            <div class="exercise"
                 data-exercise-id="{{ $exerciseData->exercise->id }}"
                 data-workout-exercise-id="{{ $exerciseData->workoutExerciseId }}"
                 data-expected-sets="{{ $exerciseData->expectedSets }}"
                 data-rest-seconds="{{ $exerciseData->restSeconds }}"
                 data-sort="{{ $exerciseData->sort }}">

                <div class="exercise-header">
                    <h2>
                        <button class="exercise-name-btn{{ $exerciseData->exercise->description ? ' has-description' : '' }}"
                                data-name="{{ $exerciseData->exercise->name }}"
                                data-description="{{ $exerciseData->exercise->description ?? '' }}"
                        >{{ $exerciseData->exercise->name }}</button>
                    </h2>
                    @if($exerciseData->goal)
                        <span
                            class="badge goal-badge"
                            title="Goal: {{ $exerciseData->goal->target_sets }} sets &times; {{ $exerciseData->goal->target_weight_kg }}kg &times; {{ $exerciseData->goal->target_reps }} reps"
                        >&#9733; Goal</span>
                    @endif
                    <button class="remove-exercise" aria-label="Remove exercise from session">Remove</button>
                </div>

                <div class="sets-container">
                    @for($i = 1; $i <= $exerciseData->maxSets(); $i++)
                        @php
                            $set = $exerciseData->actualSets->get($i - 1);
                            $previousSet = $exerciseData->previousSets?->get($i - 1);
                            $isCompleted = $set !== null;
                            $isNext = !$isCompleted && $exerciseData->actualSets->count() === $i - 1;

                            $classes = ['set'];
                            if ($isCompleted) {
                                $classes[] = 'set--complete';
                            } else {
                                $classes[] = 'set--incomplete';
                                if ($isNext) {
                                    $classes[] = 'set--next';
                                }
                            }
                        @endphp

                        <div class="{{ implode(' ', $classes) }}" data-set-index="{{ $i }}" @if($set) data-set-id="{{ $set->id }}" @endif>
                            <div class="set--number">Set {{ $i }}</div>

                            <div class="set--fields">
                                @if($set)
                                    {{-- Existing set (editable) --}}
                                    <div class="set--field-group">
                                        <input type="number"
                                               class="set-weight"
                                               data-set-id="{{ $set->id }}"
                                               value="{{ $set->weight_kg }}"
                                               step="0.5"
                                               placeholder="Weight (kg)">
                                        <span class="plate-calc-trigger" role="button" tabindex="0" aria-label="Open plate calculator">kg</span>
                                    </div>
                                    <div class="set--field-group">
                                        <input type="number"
                                               class="set-reps"
                                               data-set-id="{{ $set->id }}"
                                               value="{{ $set->number_reps }}"
                                               placeholder="Reps">
                                        <span>reps</span>
                                    </div>
                                    <button class="save-set" data-set-id="{{ $set->id }}" aria-label="Save set">&#10003;</button>
                                    <button class="delete-set" data-set-id="{{ $set->id }}" aria-label="Delete set">&times;</button>
                                @else
                                    {{-- Empty set: goal values take priority over previous session --}}
                                    <div class="set--field-group">
                                        <input type="number"
                                               class="set-weight"
                                               value="{{ $exerciseData->goal?->target_weight_kg ?? $previousSet?->weight_kg ?? '' }}"
                                               step="0.5"
                                               placeholder="Weight (kg)">
                                        <span class="plate-calc-trigger" role="button" tabindex="0" aria-label="Open plate calculator">kg</span>
                                    </div>
                                    <div class="set--field-group">
                                        <input type="number"
                                               class="set-reps"
                                               value="{{ $exerciseData->goal?->target_reps ?? $previousSet?->number_reps ?? '' }}"
                                               placeholder="Reps">
                                        <span>reps</span>
                                    </div>
                                    <button class="add-set" aria-label="Add set">&#10003;</button>
                                    <button class="dummy-delete-set">&times;</button> {{-- here to avoid shifted layout compared to existing set above --}}
                                @endif
                            </div>
                        </div>
                    @endfor

                    <div class="add-extra-set-wrap">
                        {{-- Button to add additional sets beyond expected --}}
                        <button class="add-extra-set">+ Add Another Set</button>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="workout-actions">
            <button type="button" class="modal-trigger" data-target="add-exercise-modal">+ Add Exercise</button>
            <button id="complete-workout" class="success">Complete Workout</button>
        </div>
    </div>

    <x-elements.modal id="add-exercise-modal">
        <h3>Add Exercise</h3>
        <x-features.search-exercises />
    </x-elements.modal>

    <x-elements.modal id="exercise-description-modal">
        <h3 id="exercise-description-modal-name"></h3>
        <div id="exercise-description-modal-body"></div>
    </x-elements.modal>

    {{-- Plate Calculator Modal (opened by tapping "kg" next to a set's weight) --}}
    <x-elements.modal id="plate-calculator-modal">
        <h3>Plate calculator</h3>
        <div class="plate-calc">
            <div class="plate-calc--tabs" role="tablist" aria-label="Equipment">
                <button type="button" class="plate-calc--tab" role="tab" data-equipment="dumbbell">Dumbbell</button>
                <button type="button" class="plate-calc--tab" role="tab" data-equipment="barbell">Barbell</button>
            </div>

            <div id="plate-calc-dumbbell-options" class="plate-calc--options">
                <div class="plate-calc--segmented" role="group" aria-label="Number of dumbbells">
                    <button type="button" class="plate-calc--mode" data-mode="single">One DB</button>
                    <button type="button" class="plate-calc--mode" data-mode="pair">Two DBs</button>
                </div>

                <label class="plate-calc--total">
                    <input type="checkbox" id="plate-calc-total">
                    Logged as total of both
                </label>
            </div>

            <div class="plate-calc--weight">
                <input type="number" id="plate-calc-weight" step="0.5" min="0" inputmode="decimal">
                <span id="plate-calc-weight-unit">kg</span>
                <span id="plate-calc-total-hint" class="plate-calc--hint"></span>
            </div>

            <div id="plate-calc-result" class="plate-calc--result" aria-live="polite"></div>

            <div class="plate-calc--nav">
                <button type="button" id="plate-calc-prev"></button>
                <button type="button" id="plate-calc-use" class="success">Use</button>
                <button type="button" id="plate-calc-next"></button>
            </div>
        </div>
        <script type="application/json" id="plate-calc-loadouts">@json($plateLoadouts)</script>
    </x-elements.modal>

    {{-- Rest Timer Modal --}}
    <div id="rest-timer-modal">
        <h3>Rest:</h3>
        <div class="rest-timer-content">
            <div id="rest-timer-display">0:00</div>
            <button id="skip-rest">Skip Rest</button>
        </div>
    </div>
@endsection

@section('head')
    <script src="{{ mix('assets/js/workout-session.js') }}"></script>
@endsection
