<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\LaserMaxx;

use Dibi\Row;
use Lsr\Lg\Results\LaserMaxx\AccuracyBonus;
use Lsr\Lg\Results\LaserMaxx\Evo5\Scoring as Evo5Scoring;
use Lsr\Lg\Results\LaserMaxx\Evo6\EncouragementBonus;
use Lsr\Lg\Results\LaserMaxx\Evo6\Scoring as Evo6Scoring;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The scoring rules of a game are stored as columns and read back when a stored game is recalculated or saved again.
 * Every value differs, so a column written from or read into the wrong field shows up.
 */
final class ScoringPersistenceTest extends TestCase
{
    /** @return iterable<string, array{Evo5Scoring|Evo6Scoring}> */
    public static function scorings(): iterable {
        yield 'EVO-5' => [new Evo5Scoring(-50, 100, -10, -25, -5, -1, 11, 12, 13, 14, 5000, AccuracyBonus::THRESHOLD, 60, 700)];
        yield 'EVO-6' => [new Evo6Scoring(-50, 100, -10, -25, -5, -1, 11, 12, 13, 14, 5000, AccuracyBonus::THRESHOLD, 60, 700, EncouragementBonus::FLAT_BONUS, 15, 16, -17, 18, 19)];
    }

    #[DataProvider('scorings')]
    public function test_stored_scoring_is_read_back_as_it_was_written(Evo5Scoring|Evo6Scoring $scoring): void {
        $data = [];
        $scoring->addQueryData($data);

        self::assertEquals($scoring, $scoring::parseRow(new Row($data)));
    }
}
