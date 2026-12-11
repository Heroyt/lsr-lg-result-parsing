<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

/**
 * Mission type numbers (the `type` column of the TDF mission record).
 *
 * The number selects the rules (scoring and event semantics) of a mission; several missions (the arena's named
 * mission definitions) share one number. The case names follow the missions seen with the number in real result
 * files, the vendor does not publish the list.
 */
enum MissionType: int
{
    case SPACE_MARINES = 5;
    case HIGHLANDER = 6;
    /** Domination and Level Up missions. */
    case STANDARD = 7;
    case GLADIATOR = 9;
    case BABA = 11;
    case REVOLVER = 14;
    /** Shadows and Rocket Master missions. */
    case ROCKETS = 16;
    case ZOMBIE = 24;
    case SNIPERS = 25;
    case COLOUR_CONQUEST = 27;
    /** LaserBall Classic, Classic 5s and Mayhem. */
    case LASERBALL = 28;
}
