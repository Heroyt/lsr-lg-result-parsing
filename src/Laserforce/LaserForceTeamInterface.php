<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

use Lsr\Lg\Results\Interface\Models\GameInterface;
use Lsr\Lg\Results\Interface\Models\PlayerInterface;
use Lsr\Lg\Results\Interface\Models\TeamInterface;

/**
 * @template P of PlayerInterface
 * @template G of GameInterface
 * @extends TeamInterface<P, G>
 */
interface LaserForceTeamInterface extends TeamInterface
{
    /**
     * Index of the team in the TDF team list. {@see TeamInterface::$color} holds the vendor's colour number
     * ({@see TeamColour}).
     */
    public int $index {
        get;
        set;
    }
}
