<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

enum TargetHitType: string
{
    case HIT = 'hit';
    case DESTROYED = 'destroyed';
}
