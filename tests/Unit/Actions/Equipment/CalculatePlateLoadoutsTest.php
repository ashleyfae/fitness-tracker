<?php

namespace Tests\Unit\Actions\Equipment;

use App\Actions\Equipment\CalculatePlateLoadouts;
use App\DataTransferObjects\PlateLoadout;
use App\Enums\LoadingMode;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

#[CoversClass(CalculatePlateLoadouts::class)]
class CalculatePlateLoadoutsTest extends TestCase
{
    private const DUMBBELL = [
        'bar_kg' => 1.5,
        'plates' => [
            ['kg' => 2.5, 'count' => 4],
            ['kg' => 1.25, 'count' => 4],
            ['kg' => 0.5, 'count' => 8],
        ],
    ];

    private const BARBELL = [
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
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'equipment.dumbbell' => self::DUMBBELL,
            'equipment.barbell' => self::BARBELL,
        ]);
    }

    #[DataProvider('providerReachableWeights')]
    public function test_it_calculates_reachable_weights(LoadingMode $mode, array $expectedWeights): void
    {
        $loadouts = (new CalculatePlateLoadouts)->fromConfig($mode);

        $this->assertSame($expectedWeights, $loadouts->map(fn (PlateLoadout $l) => $l->totalKg)->all());
    }

    /** @see test_it_calculates_reachable_weights */
    public static function providerReachableWeights(): Generator
    {
        yield 'two dumbbells' => [
            'mode' => LoadingMode::DumbbellPair,
            'expectedWeights' => [1.5, 2.5, 3.5, 4.0, 5.0, 6.0, 6.5, 7.5, 8.5, 9.0, 10.0, 11.0],
        ];

        yield 'one dumbbell' => [
            'mode' => LoadingMode::DumbbellSingle,
            'expectedWeights' => [
                1.5, 2.5, 3.5, 4.0, 4.5, 5.0, 5.5, 6.0, 6.5, 7.0, 7.5, 8.0, 8.5, 9.0, 9.5, 10.0, 10.5,
                11.0, 11.5, 12.0, 12.5, 13.0, 13.5, 14.0, 14.5, 15.0, 15.5, 16.0, 16.5, 17.0, 17.5,
                18.0, 18.5, 19.5, 20.5,
            ],
        ];

        yield 'barbell: every 1kg from empty bar to fully loaded' => [
            'mode' => LoadingMode::Barbell,
            'expectedWeights' => array_map('floatval', range(20, 135)),
        ];
    }

    #[DataProvider('providerPlatesPerSide')]
    public function test_it_uses_fewest_plates(LoadingMode $mode, float $weightKg, ?array $expectedPlates): void
    {
        $loadout = (new CalculatePlateLoadouts)
            ->fromConfig($mode)
            ->first(fn (PlateLoadout $l) => $l->totalKg === $weightKg);

        $this->assertSame($expectedPlates, $loadout?->platesPerSide);
    }

    /** @see test_it_uses_fewest_plates */
    public static function providerPlatesPerSide(): Generator
    {
        yield 'empty dumbbell handle' => [
            'mode' => LoadingMode::DumbbellPair,
            'weightKg' => 1.5,
            'expectedPlates' => [],
        ];

        yield 'two dumbbells 7.5kg' => [
            'mode' => LoadingMode::DumbbellPair,
            'weightKg' => 7.5,
            'expectedPlates' => [2.5, 0.5],
        ];

        yield 'two dumbbells 8.5kg uses spares' => [
            'mode' => LoadingMode::DumbbellPair,
            'weightKg' => 8.5,
            'expectedPlates' => [2.5, 0.5, 0.5],
        ];

        yield 'two dumbbells cannot make 12.5kg' => [
            'mode' => LoadingMode::DumbbellPair,
            'weightKg' => 12.5,
            'expectedPlates' => null,
        ];

        yield 'one dumbbell 12.5kg' => [
            'mode' => LoadingMode::DumbbellSingle,
            'weightKg' => 12.5,
            'expectedPlates' => [2.5, 2.5, 0.5],
        ];

        yield 'one dumbbell prefers one 2.5 over two 1.25s' => [
            'mode' => LoadingMode::DumbbellSingle,
            'weightKg' => 6.5,
            'expectedPlates' => [2.5],
        ];

        yield 'empty barbell' => [
            'mode' => LoadingMode::Barbell,
            'weightKg' => 20.0,
            'expectedPlates' => [],
        ];

        yield 'barbell prefers one 5 over 2.5 + 2 + 0.5' => [
            'mode' => LoadingMode::Barbell,
            'weightKg' => 30.0,
            'expectedPlates' => [5.0],
        ];

        yield 'barbell 61kg' => [
            'mode' => LoadingMode::Barbell,
            'weightKg' => 61.0,
            'expectedPlates' => [20.0, 0.5],
        ];

        yield 'barbell 100kg only has one 20 per side' => [
            'mode' => LoadingMode::Barbell,
            'weightKg' => 100.0,
            'expectedPlates' => [20.0, 15.0, 5.0],
        ];

        yield 'barbell cannot make 62.5kg' => [
            'mode' => LoadingMode::Barbell,
            'weightKg' => 62.5,
            'expectedPlates' => null,
        ];
    }
}
