<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

use Lsr\Lg\Results\Interface\Models\GameInterface;
use Lsr\Lg\Results\Interface\Models\TeamInterface;

/**
 * Optional extension of {@see LaserForcePlayerInterface} for data of the TDF file the generic models have no place
 * for. The parser fills it when the player class implements it and the generator writes it when it is set.
 *
 * @template G of GameInterface
 * @template T of TeamInterface
 * @template U of \Lsr\LaserLiga\PlayerInterface
 * @extends LaserForcePlayerInterface<G, T, U>
 */
interface LaserForceDetailedPlayerInterface extends LaserForcePlayerInterface
{
    /** Name of the battlesuit (the vendor's character name of the unit) the player used. */
    public string $battlesuit {
        get;
        set;
    }

    /** Milliseconds since the mission start when the entity joined the game. */
    public int $startTime {
        get;
        set;
    }

    /** Milliseconds since the mission start when the entity left the game (eliminated or the mission ended). */
    public ?int $endTime {
        get;
        set;
    }

    /**
     * The `type` column of the entity end record: 2 = still playing when the mission ended, 4 = eliminated,
     * 1 = left the game early or the mission ended early.
     */
    public ?int $endType {
        get;
        set;
    }

    /** Unit counters of Space Marines missions. */
    public ?Sm5Stats $sm5Stats {
        get;
        set;
    }
}
