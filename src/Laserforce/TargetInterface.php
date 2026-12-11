<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

use Lsr\Lg\Results\Interface\Models\GameInterface;
use Lsr\Lg\Results\Interface\Models\ModelInterface;
use Lsr\Lg\Results\Interface\Models\TeamInterface;
use Lsr\Lg\Results\Interface\WithGameInterface;

/**
 * A non-player entity of a LaserForce game (a base, standard target, beacon, ...).
 *
 * @template G of GameInterface
 * @extends WithGameInterface<G>
 */
interface TargetInterface extends ModelInterface, WithGameInterface
{
    /** Entity id of the TDF file, e.g. `@49`. */
    public string $identifier {
        get;
        set;
    }

    public string $name {
        get;
        set;
    }

    /**
     * The team the target belongs to; null for the neutral team.
     *
     * @var TeamInterface<*, *>|null
     */
    public ?TeamInterface $team {
        get;
        set;
    }

    /** Index of the target's team in the TDF team list (the neutral team has the last index). */
    public int $teamNum {
        get;
        set;
    }
}
