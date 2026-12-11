<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

use Dibi\Row;
use Lsr\Orm\Interfaces\InsertExtendInterface;

/**
 * LaserBall statistics of a player.
 *
 * @phpstan-consistent-constructor
 */
class LaserBallCounts implements InsertExtendInterface
{
    public function __construct(
        public int $ballGot = 0,
        public int $steals = 0,
        public int $lost = 0,
        public int $passes = 0,
        public int $clears = 0,
        public int $goals = 0,
    ) {
    }

    /**
     * @inheritDoc
     */
    public static function parseRow(Row $row): static {
        return new static(
            /** @phpstan-ignore cast.int */
            (int)($row->ball_got ?? 0),
            /** @phpstan-ignore cast.int */
            (int)($row->steals ?? 0),
            /** @phpstan-ignore cast.int */
            (int)($row->lost ?? 0),
            /** @phpstan-ignore cast.int */
            (int)($row->passes ?? 0),
            /** @phpstan-ignore cast.int */
            (int)($row->clears ?? 0),
            /** @phpstan-ignore cast.int */
            (int)($row->goals ?? 0),
        );
    }

    /**
     * @inheritDoc
     */
    public function addQueryData(array &$data): void {
        $data['ball_got'] = $this->ballGot;
        $data['steals'] = $this->steals;
        $data['lost'] = $this->lost;
        $data['passes'] = $this->passes;
        $data['clears'] = $this->clears;
        $data['goals'] = $this->goals;
    }
}
