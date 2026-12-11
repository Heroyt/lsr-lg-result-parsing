<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

/**
 * The `7/sm5-stats` record: the unit's own counters of a Space Marines player.
 *
 * Field names are the vendor's column names. The counters come straight from the unit and are not always equal to
 * the numbers derived from the event log (see `docs/laserforce-tdf.md`).
 */
final readonly class Sm5Stats
{
    public function __construct(
        public int $shotsHit = 0,
        public int $shotsFired = 0,
        public int $timesZapped = 0,
        public int $timesMissiled = 0,
        public int $missileHits = 0,
        public int $nukesDetonated = 0,
        public int $nukesActivated = 0,
        public int $nukeCancels = 0,
        public int $medicHits = 0,
        public int $ownMedicHits = 0,
        public int $medicNukes = 0,
        public int $scoutRapid = 0,
        public int $lifeBoost = 0,
        public int $ammoBoost = 0,
        public int $livesLeft = 0,
        public int $shotsLeft = 0,
        public int $penalties = 0,
        public int $shot3Hit = 0,
        public int $ownNukeCancels = 0,
        public int $shotOpponent = 0,
        public int $shotTeam = 0,
        public int $missiledOpponent = 0,
        public int $missiledTeam = 0,
    ) {
    }

    /**
     * @param  list<string>  $columns  Columns after the entity id, in the order of the TDF header.
     */
    public static function fromColumns(array $columns): self {
        return new self(...array_map('intval', array_slice($columns, 0, 23)));
    }

    /**
     * @return list<int> Columns after the entity id, in the order of the TDF header.
     */
    public function toColumns(): array {
        return [
            $this->shotsHit,
            $this->shotsFired,
            $this->timesZapped,
            $this->timesMissiled,
            $this->missileHits,
            $this->nukesDetonated,
            $this->nukesActivated,
            $this->nukeCancels,
            $this->medicHits,
            $this->ownMedicHits,
            $this->medicNukes,
            $this->scoutRapid,
            $this->lifeBoost,
            $this->ammoBoost,
            $this->livesLeft,
            $this->shotsLeft,
            $this->penalties,
            $this->shot3Hit,
            $this->ownNukeCancels,
            $this->shotOpponent,
            $this->shotTeam,
            $this->missiledOpponent,
            $this->missiledTeam,
        ];
    }
}
