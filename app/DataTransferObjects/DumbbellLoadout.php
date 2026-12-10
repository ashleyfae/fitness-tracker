<?php

namespace App\DataTransferObjects;

/**
 * A reachable dumbbell weight and the plates needed on each side to make it.
 */
readonly class DumbbellLoadout
{
    /**
     * @param  float  $totalKg  Weight of one loaded dumbbell (handle + plates).
     * @param  float[]  $platesPerSide  Plates on each side, heaviest first.
     */
    public function __construct(
        public float $totalKg,
        public array $platesPerSide,
    ) {}

    /**
     * @return array{kg: float, plates: float[]}
     */
    public function toArray(): array
    {
        return [
            'kg' => $this->totalKg,
            'plates' => $this->platesPerSide,
        ];
    }
}
