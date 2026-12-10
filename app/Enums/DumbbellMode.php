<?php

namespace App\Enums;

enum DumbbellMode: string
{
    /** One dumbbell loaded using the whole plate inventory. */
    case Single = 'single';

    /** Two identically loaded dumbbells sharing the plate inventory. */
    case Pair = 'pair';

    /**
     * Number of handle sides the plate inventory is shared across.
     */
    public function sides(): int
    {
        return match ($this) {
            self::Single => 2,
            self::Pair => 4,
        };
    }
}
