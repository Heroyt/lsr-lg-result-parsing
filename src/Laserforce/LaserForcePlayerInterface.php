<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

use Lsr\Lg\Results\Interface\Models\GameInterface;
use Lsr\Lg\Results\Interface\Models\PlayerInterface;
use Lsr\Lg\Results\Interface\Models\TeamInterface;

/**
 * @template G of GameInterface
 * @template T of TeamInterface
 * @template U of \Lsr\LaserLiga\PlayerInterface
 * @extends PlayerInterface<G, T, U>
 */
interface LaserForcePlayerInterface extends PlayerInterface
{
    /** Entity id of the TDF file, e.g. `#Xy7Qk`. */
    public string $identifier {
        get;
        set;
    }

    /** Level: the start level of the entity record plus the number of level-ups. */
    public int $level {
        get;
        set;
    }

    /** The `category` column of the entity record (the role in Space Marines). */
    public int $category {
        get;
        set;
    }

    public PlayerRole $role {
        get;
        set;
    }

    public int $hitsOther {
        get;
        set;
    }

    public int $hitsOwn {
        get;
        set;
    }

    public int $deathsOwn {
        get;
        set;
    }

    public int $deathsOther {
        get;
        set;
    }

    public int $rocketTargetCount {
        get;
        set;
    }

    public int $rocketMissCount {
        get;
        set;
    }

    public int $rocketCount {
        get;
        set;
    }

    public int $rocketDeathCount {
        get;
        set;
    }

    public int $punishCount {
        get;
        set;
    }

    public int $addedLives {
        get;
        set;
    }

    public int $addedAmmo {
        get;
        set;
    }

    public int $addedTeamLives {
        get;
        set;
    }

    public int $addedTeamAmmo {
        get;
        set;
    }

    public int $livesAddedTo {
        get;
        set;
    }

    public int $ammoAddedTo {
        get;
        set;
    }

    public int $beaconCount {
        get;
        set;
    }

    public int $targetHitsCount {
        get;
        set;
    }

    public int $targetsDestroyedCount {
        get;
        set;
    }

    public PowerCount $powers {
        get;
        set;
    }

    public LaserBallCounts $laserBall {
        get;
        set;
    }

    /**
     * Events the player takes part in, in the order of the file. Implementations must keep all of them.
     *
     * @var EventInterface<*>[]
     */
    public array $events {
        get;
        set;
    }

    /**
     * @var array{hits:array<string,TargetHitInterface>,destroyed:array<string,TargetHitInterface>} Target hits keyed
     *     by the target's identifier.
     */
    public array $targetHits {
        get;
        set;
    }

    /**
     * @param  EventInterface<*>  $event
     * @return $this
     */
    public function addEvent(EventInterface $event): static;

    /**
     * Add hits on a target (creates or increases the player's {@see TargetHitType::HIT} record of the target).
     *
     * @param  TargetInterface<*>  $target
     * @return $this
     */
    public function addTargetHits(TargetInterface $target, int $count = 1): static;

    /**
     * Add destroyed targets (creates or increases the player's {@see TargetHitType::DESTROYED} record of the target).
     *
     * @param  TargetInterface<*>  $target
     * @return $this
     */
    public function addTargetDestroyed(TargetInterface $target, int $count = 1): static;
}
