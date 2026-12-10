<?php

namespace App\Actions\Dumbbells;

use App\DataTransferObjects\DumbbellLoadout;
use App\Enums\DumbbellMode;
use Illuminate\Support\Collection;

class CalculateDumbbellLoadouts
{
    /**
     * Calculate every reachable weight using the dumbbell configured in config/equipment.php.
     *
     * @return Collection<int, DumbbellLoadout>
     */
    public function fromConfig(DumbbellMode $mode): Collection
    {
        return $this->execute(
            $mode,
            (float) config('equipment.dumbbell.handle_kg'),
            config('equipment.dumbbell.plates'),
        );
    }

    /**
     * Calculate every reachable weight for one dumbbell, ordered lightest first.
     * When several plate combinations make the same weight, the one using the
     * fewest plates wins (ties go to the combination with heavier plates).
     *
     * Weights are handled internally as integer grams to avoid float drift.
     *
     * @param  array<int, array{kg: float, count: int}>  $plates  Full inventory, including spares.
     * @return Collection<int, DumbbellLoadout>
     */
    public function execute(DumbbellMode $mode, float $handleKg, array $plates): Collection
    {
        // Plates available per side, heaviest first.
        $perSide = collect($plates)
            ->map(fn (array $plate) => [
                'grams' => $this->toGrams($plate['kg']),
                'max' => intdiv((int) $plate['count'], $mode->sides()),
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

        $handleGrams = $this->toGrams($handleKg);

        return collect($best)
            ->map(fn (array $combination, int $sideGrams) => new DumbbellLoadout(
                totalKg: ($handleGrams + 2 * $sideGrams) / 1000,
                platesPerSide: array_map(fn (int $grams) => (float) ($grams / 1000), $combination),
            ))
            ->values();
    }

    /**
     * Every possible set of plates for one side.
     *
     * @param  array<int, array{grams: int, max: int}>  $plates
     * @return \Generator<int[]> plate weights in grams, heaviest first
     */
    private function combinations(array $plates, int $index = 0): \Generator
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
