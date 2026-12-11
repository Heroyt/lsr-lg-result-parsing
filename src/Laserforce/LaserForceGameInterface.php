<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

use Lsr\Lg\Results\Interface\Models\GameInterface;
use Lsr\Lg\Results\Interface\Models\PlayerInterface;
use Lsr\Lg\Results\Interface\Models\TeamInterface;

/**
 * @template T of TeamInterface
 * @template P of PlayerInterface
 * @template M of array<string,mixed>
 * @extends GameInterface<T, P, M>
 */
interface LaserForceGameInterface extends GameInterface
{
    /** @var class-string<TargetInterface<*>> */
    public string $targetClass {
        get;
    }

    /** @var class-string<EventInterface<*>> */
    public string $eventClass {
        get;
    }

    /** Number of rounds played (LaserBall). */
    public int $rounds {
        get;
        set;
    }

    /** Number of teams that took part in the game (the neutral team of the targets does not count). */
    public int $normalTeamCount {
        get;
        set;
    }

    /** @var TargetCollection<TargetInterface<*>&\Lsr\Orm\Model> */
    public TargetCollection $targets {
        get;
        set;
    }

    /**
     * The event log in the order of the file. Implementations must keep all events, also those with the same time.
     *
     * @var EventInterface<*>[]
     */
    public array $events {
        get;
        set;
    }

    /**
     * @param  EventInterface<*>  $event
     * @return $this
     */
    public function addEvent(EventInterface $event): static;

    /**
     * @param  TargetInterface<*>  ...$targets
     * @return $this
     */
    public function addTarget(TargetInterface ...$targets): static;
}
