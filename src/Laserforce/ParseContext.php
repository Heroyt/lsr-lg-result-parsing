<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

use Lsr\Orm\Model;

/**
 * Working state of one {@see ResultsParser::parse()} run.
 *
 * @template Team of LaserForceTeamInterface
 * @template Player of LaserForcePlayerInterface
 * @internal
 */
final class ParseContext
{
    /** @var array<int, array{name: string, colour: int, colourName: string, rgb: string}> Team definitions by index. */
    public array $teamDefs = [];

    /** @var array<int, Team&Model> Team models created so far. */
    public array $teams = [];

    /** @var array<int, true> Indexes of the teams that have (or had) at least one player. */
    public array $usedTeams = [];

    /** @var array<string, int> Team index by lower-cased team name or colour title. */
    public array $teamByName = [];

    /** @var array<string, Player&Model> Players by entity id. */
    public array $players = [];

    /** @var array<string, TargetInterface<*>&Model> Non-player entities by entity id. */
    public array $targets = [];

    /** @var array<string, int> Current team index of every player (changes with team-change records). */
    public array $teamOf = [];

    /** @var list<array{string, int, int}> Entity id, delta and time of the score records read since the last event. */
    public array $pendingScores = [];

    /** True if the mission has at most one team of players (no team play). */
    public bool $solo = true;

    public int $missionType = 0;
    public string $missionName = '';
    public string $missionStart = '';
    /** Planned mission length in milliseconds. */
    public int $duration = 0;
    public int $penalty = 0;

    /** Time (ms) of the mission end event, null if the file has none. */
    public ?int $endTime = null;
    /** Time (ms) of the last record of the file. */
    public int $lastTime = 0;

    public int $nextPlayerKey = 1;

    /** @var array<string, string> Values of the info record. */
    public array $info = [];

    /**
     * The team index of a team name or colour title found in an event, null if unknown.
     */
    public function findTeamIndex(string $name): ?int {
        return $this->teamByName[mb_strtolower(trim($name))] ?? null;
    }

    public function isNeutralTeam(int $index): bool {
        return ($this->teamDefs[$index]['colour'] ?? null) === TeamColour::NONE->value;
    }
}
