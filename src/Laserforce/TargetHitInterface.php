<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

use JsonSerializable;

/**
 * How many times a player hit (or destroyed) a target.
 */
interface TargetHitInterface extends JsonSerializable
{
    /** @var LaserForcePlayerInterface<*, *, *> */
    public LaserForcePlayerInterface $player {
        get;
        set;
    }

    /** @var TargetInterface<*> */
    public TargetInterface $target {
        get;
        set;
    }

    public int $count {
        get;
        set;
    }

    public TargetHitType $type {
        get;
        set;
    }

    public function save(): bool;

    /**
     * @return array{id_player:int|null,id_target:int|null,type:string,count:int}
     */
    public function getQueryData(): array;
}
