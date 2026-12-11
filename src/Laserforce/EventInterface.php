<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

use Lsr\Lg\Results\Interface\Models\ModelInterface;
use Lsr\Lg\Results\Interface\Models\PlayerInterface;
use Lsr\Lg\Results\Interface\Models\TeamInterface;
use Lsr\Lg\Results\Interface\WithGameInterface;

/**
 * One entry of the event log of a LaserForce game.
 *
 * @template G of LaserForceGameInterface<*, *, *>
 * @extends WithGameInterface<G>
 */
interface EventInterface extends ModelInterface, WithGameInterface
{
    /** Milliseconds since the mission start. */
    public int $time {
        get;
        set;
    }

    /**
     * Raw record code: the four-digit hexadecimal code of a `4/event` record (e.g. `0206`), `8` for a team change.
     */
    public string $typeId {
        get;
        set;
    }

    /** Null for codes the library does not know. */
    public ?EventType $type {
        get;
        set;
    }

    /** Points the first actor got with the event (taken from the score record just before the event). */
    public ?int $score1 {
        get;
        set;
    }

    /** Points the second actor got with the event. */
    public ?int $score2 {
        get;
        set;
    }

    /**
     * Subject of the event; null for system events (mission start/end) and team events.
     *
     * @var PlayerInterface<*, *, *>|TargetInterface<*>|null
     */
    public null|PlayerInterface|TargetInterface $actor1 {
        get;
        set;
    }

    /**
     * Object of the event (the player hit, the target destroyed, the ball receiver, ...).
     *
     * @var PlayerInterface<*, *, *>|TargetInterface<*>|null
     */
    public null|PlayerInterface|TargetInterface $actor2 {
        get;
        set;
    }

    /**
     * The team the event is about when it names one (team eliminated, team won, ran out of time, team change).
     *
     * @var TeamInterface<*, *>|null
     */
    public ?TeamInterface $team {
        get;
        set;
    }

    /**
     * All columns of the record after the event code (`4/event`) or after the entity id (`8/team-change`), as written
     * in the file: the subject, the verb text (with its surrounding spaces) and the object.
     *
     * @var list<string>
     */
    public array $arguments {
        get;
        set;
    }
}
