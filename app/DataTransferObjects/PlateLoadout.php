<?php

namespace App\DataTransferObjects;

/**
 * A reachable weight and the plates needed on each side of the bar to make it.
 */
readonly class PlateLoadout
{
    /**
     * @param  float  $totalKg  Weight of one loaded bar (bar + plates).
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
