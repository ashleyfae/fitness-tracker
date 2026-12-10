<?php

namespace Tests\Feature\Http\Controllers;

use App\Http\Controllers\WorkoutSessionController;
use App\Models\User;
use App\Models\WorkoutSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(WorkoutSessionController::class)]
class WorkoutSessionControllerTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @covers \App\Http\Controllers\WorkoutSessionController::edit()
     */
    public function test_edit_includes_plate_calculator_loadouts(): void
    {
        $user = User::factory()->create();
        $session = WorkoutSession::factory()->for($user)->create(['ended_at' => null]);

        $response = $this->actingAs($user)->get(route('workouts.edit', $session));

        $response->assertOk()
            ->assertSee('id="plate-calculator-modal"', false)
            ->assertViewHas('plateLoadouts', function ($loadouts) {
                return $loadouts->keys()->all() === ['dumbbell-single', 'dumbbell-pair', 'barbell']
                    && $loadouts['dumbbell-pair']->last() === ['kg' => 11.0, 'plates' => [2.5, 1.25, 0.5, 0.5]]
                    && $loadouts['barbell']->first() === ['kg' => 20.0, 'plates' => []];
            });
    }
}
