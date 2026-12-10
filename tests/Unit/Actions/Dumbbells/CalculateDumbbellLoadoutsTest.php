<?php

namespace Tests\Unit\Actions\Dumbbells;

use App\Actions\Dumbbells\CalculateDumbbellLoadouts;
use App\DataTransferObjects\DumbbellLoadout;
use App\Enums\DumbbellMode;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(CalculateDumbbellLoadouts::class)]
class CalculateDumbbellLoadoutsTest extends TestCase
{
    private const HANDLE_KG = 1.5;

    private const PLATES = [
        ['kg' => 2.5, 'count' => 4],
        ['kg' => 1.25, 'count' => 4],
        ['kg' => 0.5, 'count' => 8],
    ];

    #[DataProvider('providerReachableWeights')]
    public function test_it_calculates_reachable_weights(DumbbellMode $mode, array $expectedWeights): void
    {
        $loadouts = (new CalculateDumbbellLoadouts)->execute($mode, self::HANDLE_KG, self::PLATES);

        $this->assertSame($expectedWeights, $loadouts->map(fn (DumbbellLoadout $l) => $l->totalKg)->all());
    }

    /** @see test_it_calculates_reachable_weights */
    public static function providerReachableWeights(): Generator
    {
        yield 'two dumbbells' => [
            'mode' => DumbbellMode::Pair,
            'expectedWeights' => [1.5, 2.5, 3.5, 4.0, 5.0, 6.0, 6.5, 7.5, 8.5, 9.0, 10.0, 11.0],
        ];

        yield 'one dumbbell' => [
            'mode' => DumbbellMode::Single,
            'expectedWeights' => [
                1.5, 2.5, 3.5, 4.0, 4.5, 5.0, 5.5, 6.0, 6.5, 7.0, 7.5, 8.0, 8.5, 9.0, 9.5, 10.0, 10.5,
                11.0, 11.5, 12.0, 12.5, 13.0, 13.5, 14.0, 14.5, 15.0, 15.5, 16.0, 16.5, 17.0, 17.5,
                18.0, 18.5, 19.5, 20.5,
            ],
        ];
    }

    #[DataProvider('providerPlatesPerSide')]
    public function test_it_uses_fewest_plates(DumbbellMode $mode, float $weightKg, ?array $expectedPlates): void
    {
        $loadout = (new CalculateDumbbellLoadouts)
            ->execute($mode, self::HANDLE_KG, self::PLATES)
            ->first(fn (DumbbellLoadout $l) => $l->totalKg === $weightKg);

        $this->assertSame($expectedPlates, $loadout?->platesPerSide);
    }

    /** @see test_it_uses_fewest_plates */
    public static function providerPlatesPerSide(): Generator
    {
        yield 'empty handle' => [
            'mode' => DumbbellMode::Pair,
            'weightKg' => 1.5,
            'expectedPlates' => [],
        ];

        yield 'two dumbbells 7.5kg' => [
            'mode' => DumbbellMode::Pair,
            'weightKg' => 7.5,
            'expectedPlates' => [2.5, 0.5],
        ];

        yield 'two dumbbells 8.5kg uses spares' => [
            'mode' => DumbbellMode::Pair,
            'weightKg' => 8.5,
            'expectedPlates' => [2.5, 0.5, 0.5],
        ];

        yield 'two dumbbells fully loaded' => [
            'mode' => DumbbellMode::Pair,
            'weightKg' => 10.0,
            'expectedPlates' => [2.5, 1.25, 0.5],
        ];

        yield 'two dumbbells cannot make 12.5kg' => [
            'mode' => DumbbellMode::Pair,
            'weightKg' => 12.5,
            'expectedPlates' => null,
        ];

        yield 'one dumbbell 12.5kg' => [
            'mode' => DumbbellMode::Single,
            'weightKg' => 12.5,
            'expectedPlates' => [2.5, 2.5, 0.5],
        ];

        yield 'one dumbbell prefers one 2.5 over two 1.25s' => [
            'mode' => DumbbellMode::Single,
            'weightKg' => 6.5,
            'expectedPlates' => [2.5],
        ];

        yield 'one dumbbell everything' => [
            'mode' => DumbbellMode::Single,
            'weightKg' => 20.5,
            'expectedPlates' => [2.5, 2.5, 1.25, 1.25, 0.5, 0.5, 0.5, 0.5],
        ];
    }

    public function test_it_reads_the_configured_dumbbell(): void
    {
        config([
            'equipment.dumbbell.handle_kg' => 2.0,
            'equipment.dumbbell.plates' => [['kg' => 1.0, 'count' => 4]],
        ]);

        $loadouts = (new CalculateDumbbellLoadouts)->fromConfig(DumbbellMode::Pair);

        $this->assertSame([2.0, 4.0], $loadouts->map(fn (DumbbellLoadout $l) => $l->totalKg)->all());
    }
}
