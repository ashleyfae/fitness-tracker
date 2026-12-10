<?php

namespace App\Enums;

/**
 * How a piece of plate-loaded equipment is being used, which determines
 * how its plate inventory is shared out.
 */
enum LoadingMode: string
{
    /** One dumbbell loaded using the whole dumbbell plate inventory. */
    case DumbbellSingle = 'dumbbell-single';

    /** Two identically loaded dumbbells sharing the plate inventory. */
    case DumbbellPair = 'dumbbell-pair';

    case Barbell = 'barbell';

    /**
     * Key of this equipment in config/equipment.php.
     */
    public function equipment(): string
    {
        return match ($this) {
            self::DumbbellSingle, self::DumbbellPair => 'dumbbell',
            self::Barbell => 'barbell',
        };
    }

    /**
     * Number of bar sides the plate inventory is shared across.
     */
    public function sides(): int
    {
        return match ($this) {
            self::DumbbellSingle, self::Barbell => 2,
            self::DumbbellPair => 4,
        };
    }
}
