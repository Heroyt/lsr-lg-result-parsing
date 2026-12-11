<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

/**
 * Player role (class) in the Space Marines missions. Stored in the `category` column of the entity start record.
 */
enum PlayerRole: string
{
    case PLAYER = 'player';
    case HEAVY = 'heavy';
    case SCOUT = 'scout';
    case CAPTAIN = 'captain';
    case MEDIC = 'medic';
    case AMMO = 'ammo';

    public static function getForSpaceMarines(int $role): PlayerRole {
        return match ($role) {
            1 => self::CAPTAIN,
            2 => self::SCOUT,
            3 => self::HEAVY,
            4 => self::MEDIC,
            5 => self::AMMO,
            default => self::PLAYER,
        };
    }
}
