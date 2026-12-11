<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

/**
 * Team colours of the `colour-enum` column of the TDF team record.
 *
 * Only the values seen in real result files are listed, the numbers are the vendor's.
 */
enum TeamColour: int
{
    case NONE = 0;
    case RED = 1;
    case GREEN = 2;
    case YELLOW = 3;
    case BLUE = 4;
    case AQUA = 5;
    case WHITE = 7;
    case ORANGE = 8;
    case PINK = 9;
    case BLACK = 10;
    case FIRE = 11;
    case ICE = 12;
    case EARTH = 13;
    case CRYSTAL = 14;
    case INVISIBLE_1 = 16;

    /** The `colour-desc` column. */
    public function description(): string {
        return match ($this) {
            self::NONE => 'None',
            self::RED => 'Red',
            self::GREEN => 'Green',
            self::YELLOW => 'Yellow',
            self::BLUE => 'Blue',
            self::AQUA => 'Aqua',
            self::WHITE => 'White',
            self::ORANGE => 'Orange',
            self::PINK => 'Pink',
            self::BLACK => 'Black',
            self::FIRE => 'Fire',
            self::ICE => 'Ice',
            self::EARTH => 'Earth',
            self::CRYSTAL => 'Crystal',
            self::INVISIBLE_1 => 'Invisible 1',
        };
    }

    /** The `colour-rgb` column. */
    public function rgb(): string {
        return match ($this) {
            self::NONE, self::BLACK => '#808080',
            self::RED => '#FF0000',
            self::GREEN => '#40FF00',
            self::YELLOW => '#FFFF00',
            self::BLUE => '#4060FF',
            self::AQUA => '#00FFFF',
            self::WHITE => '#FFFFFF',
            self::ORANGE => '#FF9000',
            self::PINK => '#FF10B0',
            self::FIRE => '#FF5000',
            self::ICE => '#00A0DD',
            self::EARTH => '#A0FF00',
            self::CRYSTAL => '#FF00FF',
            self::INVISIBLE_1 => '#303030',
        };
    }
}
