<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Plate-Loaded Equipment
    |--------------------------------------------------------------------------
    |
    | Used by the plate calculator on the workout session screen. `plates` is
    | the full inventory for that equipment, including spares. Plates are
    | always loaded in matching pairs (one per side of the bar).
    |
    */

    // Two adjustable dumbbells share this inventory (8x 0.5kg = 4 fitted + 4 spares)
    'dumbbell' => [
        'bar_kg' => 1.5,
        'plates' => [
            ['kg' => 2.5, 'count' => 4],
            ['kg' => 1.25, 'count' => 4],
            ['kg' => 0.5, 'count' => 8],
        ],
    ],

    'barbell' => [
        'bar_kg' => 20,
        'plates' => [
            ['kg' => 20, 'count' => 2],
            ['kg' => 15, 'count' => 2],
            ['kg' => 10, 'count' => 2],
            ['kg' => 5, 'count' => 2],
            ['kg' => 2.5, 'count' => 2],
            ['kg' => 2, 'count' => 2],
            ['kg' => 1.5, 'count' => 2],
            ['kg' => 1, 'count' => 2],
            ['kg' => 0.5, 'count' => 2],
        ],
    ],

];
