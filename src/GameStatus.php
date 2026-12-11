<?php

declare(strict_types=1);

namespace Lsr\Lg\Results;

use DateTimeInterface;
use Lsr\Lg\Results\Enums\GameStatusState;

/**
 * Lightweight status of a game results file, read without parsing the whole file.
 *
 * The values come from the `GAME` and `TIMING` lines. A date the console did not fill in is `null`.
 */
final readonly class GameStatus
{
    public GameStatusState $state;

    /**
     * @param string $system System identifier of the parser that produced the status (e.g. `evo5`, `evo6`)
     * @param ?int $fileNumber Game number (`GAME[0]`)
     * @param ?int $playerCount Number of players (`GAME[4]`)
     * @param ?DateTimeInterface $loadedAt When the game was loaded - the "Start game" action (`GAME[2]`)
     * @param ?DateTimeInterface $playStartedAt Actual start of the play (`TIMING[3]`)
     * @param ?DateTimeInterface $playEndedAt Actual end of the play (`TIMING[4]`)
     * @param ?DateTimeInterface $realEndedAt Real end of the game, after the game over time (`TIMING[5]`)
     * @param ?DateTimeInterface $importedAt When the results were downloaded from the packs (`GAME[3]`)
     * @param ?GameStatusState $state Explicit state; derived from the timestamps when omitted
     */
    public function __construct(
        public string             $system,
        public ?int               $fileNumber = null,
        public ?int               $playerCount = null,
        public ?DateTimeInterface $loadedAt = null,
        public ?DateTimeInterface $playStartedAt = null,
        public ?DateTimeInterface $playEndedAt = null,
        public ?DateTimeInterface $realEndedAt = null,
        public ?DateTimeInterface $importedAt = null,
        ?GameStatusState          $state = null,
    ) {
        $this->state = $state ?? self::deriveState($loadedAt, $playStartedAt, $playEndedAt, $realEndedAt);
    }

    public static function unknown(string $system): self {
        return new self($system, state: GameStatusState::UNKNOWN);
    }

    private static function deriveState(
        ?DateTimeInterface $loadedAt,
        ?DateTimeInterface $playStartedAt,
        ?DateTimeInterface $playEndedAt,
        ?DateTimeInterface $realEndedAt,
    ): GameStatusState {
        if ($realEndedAt !== null || $playEndedAt !== null) {
            return GameStatusState::FINISHED;
        }

        if ($playStartedAt !== null) {
            return GameStatusState::STARTED;
        }

        if ($loadedAt !== null) {
            return GameStatusState::LOADED;
        }

        return GameStatusState::UNKNOWN;
    }
}
