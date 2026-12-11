<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Enums;

/**
 * Phase of a game results file, derived from the timestamps the console wrote into it so far.
 */
enum GameStatusState: string
{
    /** The file is not a readable results file of the expected system. */
    case UNKNOWN = 'unknown';
    /** The game was loaded (armed), but the play has not started yet. */
    case LOADED = 'loaded';
    /** The play has started and has not ended yet. */
    case STARTED = 'started';
    /** The play ended (or results were downloaded). */
    case FINISHED = 'finished';
}
