<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Adjustable Dumbbells
    |--------------------------------------------------------------------------
    |
    | Used by the plate calculator on the workout session screen. `plates` is
    | the full inventory across both dumbbells, including spares. Plates are
    | always loaded in matching pairs (one per side of the handle).
    |
    */

    'dumbbell' => [
        'handle_kg' => 1.5,
        'plates' => [
            ['kg' => 2.5, 'count' => 4],
            ['kg' => 1.25, 'count' => 4],
            ['kg' => 0.5, 'count' => 8],
        ],
    ],

];
