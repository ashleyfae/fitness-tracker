<?php

namespace App\Actions\Equipment;

use App\DataTransferObjects\PlateLoadout;
use App\Enums\LoadingMode;
use Generator;
use Illuminate\Support\Collection;

class CalculatePlateLoadouts
{
    /**
     * Calculate every reachable weight using the equipment configured in config/equipment.php.
     *
     * @return Collection<int, PlateLoadout>
     */
    public function fromConfig(LoadingMode $mode): Collection
    {
        $equipment = config('equipment.'.$mode->equipment());

        return $this->execute($mode->sides(), (float) $equipment['bar_kg'], $equipment['plates']);
    }

    /**
     * Calculate every reachable weight for one bar, ordered lightest first.
     * When several plate combinations make the same weight, the one using the
     * fewest plates wins (ties go to the combination with heavier plates).
     *
     * Weights are handled internally as integer grams to avoid float drift.
     *
     * @param  int  $sides  Number of bar sides sharing the inventory (2 for one bar, 4 for a pair).
     * @param  array<int, array{kg: float, count: int}>  $plates  Full inventory, including spares.
     * @return Collection<int, PlateLoadout>
     */
    public function execute(int $sides, float $barKg, array $plates): Collection
    {
        // Plates available per side, heaviest first.
        $perSide = collect($plates)
            ->map(fn (array $plate) => [
                'grams' => $this->toGrams($plate['kg']),
                'max' => intdiv((int) $plate['count'], $sides),
            ])
            ->filter(fn (array $plate) => $plate['max'] > 0)
            ->sortByDesc('grams')
            ->values()
            ->all();

        /** @var array<int, int[]> $best side grams => plates (in grams) on one side */
        $best = [];

        foreach ($this->combinations($perSide) as $combination) {
            $sideGrams = array_sum($combination);

            if (! isset($best[$sideGrams]) || $this->isBetter($combination, $best[$sideGrams])) {
                $best[$sideGrams] = $combination;
            }
        }

        ksort($best);

        $barGrams = $this->toGrams($barKg);

        return collect($best)
            ->map(fn (array $combination, int $sideGrams) => new PlateLoadout(
                totalKg: ($barGrams + 2 * $sideGrams) / 1000,
                platesPerSide: array_map(fn (int $grams) => (float) ($grams / 1000), $combination),
            ))
            ->values();
    }

    /**
     * Every possible set of plates for one side.
     *
     * @param  array<int, array{grams: int, max: int}>  $plates
     * @return Generator<int[]> plate weights in grams, heaviest first
     */
    private function combinations(array $plates, int $index = 0): Generator
    {
        if ($index >= count($plates)) {
            yield [];

            return;
        }

        $plate = $plates[$index];

        for ($count = 0; $count <= $plate['max']; $count++) {
            foreach ($this->combinations($plates, $index + 1) as $rest) {
                yield [...array_fill(0, $count, $plate['grams']), ...$rest];
            }
        }
    }

    /**
     * Fewer plates is better; for an equal count, prefer heavier plates first.
     *
     * @param  int[]  $candidate
     * @param  int[]  $current
     */
    private function isBetter(array $candidate, array $current): bool
    {
        if (count($candidate) !== count($current)) {
            return count($candidate) < count($current);
        }

        return $candidate > $current; // element-wise comparison of equal-length arrays
    }

    private function toGrams(float $kg): int
    {
        return (int) round($kg * 1000);
    }
}
