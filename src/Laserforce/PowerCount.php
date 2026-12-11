<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

use Dibi\Row;
use Lsr\Orm\Interfaces\InsertExtendInterface;

/**
 * How many times a player activated each power (bonus).
 *
 * @phpstan-consistent-constructor
 */
class PowerCount implements InsertExtendInterface
{
    public function __construct(
        public int $machineGun = 0,
        public int $invincibility = 0,
        public int $payback = 0,
        public int $nukeStart = 0,
        public int $nuke = 0,
        public int $shield = 0,
        public int $reset = 0,
    ) {
    }

    /**
     * @inheritDoc
     */
    public static function parseRow(Row $row): static {
        return new static(
            /** @phpstan-ignore cast.int */
            (int)($row->machine_gun ?? 0),
            /** @phpstan-ignore cast.int */
            (int)($row->invincibility ?? 0),
            /** @phpstan-ignore cast.int */
            (int)($row->payback ?? 0),
            /** @phpstan-ignore cast.int */
            (int)($row->nuke_start ?? 0),
            /** @phpstan-ignore cast.int */
            (int)($row->nuke ?? 0),
            /** @phpstan-ignore cast.int */
            (int)($row->shield ?? 0),
            /** @phpstan-ignore cast.int */
            (int)($row->reset ?? 0),
        );
    }

    /**
     * @inheritDoc
     */
    public function addQueryData(array &$data): void {
        $data['machine_gun'] = $this->machineGun;
        $data['invincibility'] = $this->invincibility;
        $data['payback'] = $this->payback;
        $data['nuke_start'] = $this->nukeStart;
        $data['nuke'] = $this->nuke;
        $data['shield'] = $this->shield;
        $data['reset'] = $this->reset;
    }
}
