<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

use DateTimeImmutable;
use Lsr\Exceptions\FileException;
use Lsr\Lg\Results\AbstractResultsParser;
use Lsr\Lg\Results\Enums\GameModeType;
use Lsr\Lg\Results\Exception\ResultsParseException;
use Lsr\Lg\Results\Timing;
use Lsr\Orm\Model;

/**
 * Result parser for the LaserForce system (`.tdf` files, see `docs/laserforce-tdf.md`)
 *
 * The parser reads the whole game: the players, the targets and the teams, the full event log and the final scores.
 * It also derives the player statistics (shots, hits, deaths, target hits, powers, LaserBall counters, ...) from the
 * event log, so the application models do not process the events themselves.
 *
 * @template-covariant Team of LaserForceTeamInterface
 * @template-covariant Player of LaserForcePlayerInterface
 * @template-covariant Meta of array<string,mixed>
 * @template Game of LaserForceGameInterface<Team, Player, Meta>
 * @extends AbstractResultsParser<Game>
 */
abstract class ResultsParser extends AbstractResultsParser
{
    public const string SYSTEM = 'laserforce';

    /** Maximal time (ms) between a score record and the event it belongs to. */
    private const int SCORE_EVENT_MAX_GAP = 1;

    /** Minimal column count (including the record type) of every record type. */
    private const array MIN_COLUMNS = [
        Tdf::RECORD_INFO => 4,
        Tdf::RECORD_MISSION => 6,
        Tdf::RECORD_TEAM => 6,
        Tdf::RECORD_ENTITY_START => 9,
        Tdf::RECORD_EVENT => 3,
        Tdf::RECORD_SCORE => 6,
        Tdf::RECORD_ENTITY_END => 5,
        Tdf::RECORD_SM5_STATS => 25,
        Tdf::RECORD_TEAM_CHANGE => 5,
    ];

    /**
     * @inheritDoc
     */
    public static function getFileGlob(): string {
        return '*.tdf';
    }

    /**
     * @inheritDoc
     */
    public static function checkFile(string $fileName = '', string $contents = ''): bool {
        if ($fileName === '' && $contents === '') {
            return false;
        }

        if ($contents === '') {
            if (strtolower(pathinfo($fileName, PATHINFO_EXTENSION)) !== 'tdf') {
                return false;
            }

            // The marker is within the first bytes, no need to read the whole file.
            $contents = @file_get_contents($fileName, false, null, 0, 128);
            if ($contents === false) {
                return false;
            }
        }

        return Tdf::looksLikeTdf($contents);
    }

    /**
     * Read a TDF file. The vendor's encoding (UTF-16LE with BOM) is converted to UTF-8.
     *
     * @inheritDoc
     */
    public function setFile(string $fileName): static {
        if ( ! file_exists($fileName) || ! is_readable($fileName)) {
            throw new FileException('File "' . $fileName . '" does not exist or is not readable');
        }

        $contents = file_get_contents($fileName);
        if ($contents === false) {
            throw new FileException('File "' . $fileName . '" read failed');
        }

        $this->fileName = $fileName;
        $this->fileContents = Tdf::decode($contents);
        $mtime = filemtime($fileName);
        $this->sourceMtime = is_int($mtime) ? $mtime : null;
        $this->matches = [];
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function setContents(string $contents): static {
        $this->fileContents = Tdf::decode($contents);
        $this->sourceMtime = null;
        $this->matches = [];
        return $this;
    }

    /**
     * @inheritDoc
     */
    public function setSource(string $displayPath, string $contents, ?int $mtime = null): static {
        $this->fileName = $displayPath;
        $this->fileContents = Tdf::decode($contents);
        $this->sourceMtime = $mtime;
        $this->matches = [];
        return $this;
    }

    /**
     * Parse a game results file and return a parsed object
     *
     * @return Game
     * @throws ResultsParseException
     */
    public function parse(): LaserForceGameInterface {
        /** @var Game $game */
        $game = new ($this->gameClass);

        $game->resultsFile = $this->getSourceBaseName();
        $fTime = $this->getSourceMtime();
        if ($fTime !== null) {
            $game->fileTime = new DateTimeImmutable()->setTimestamp($fTime);
        }

        /** @var ParseContext<Team, Player> $ctx */
        $ctx = new ParseContext();
        $lineNo = 0;
        $found = false;
        foreach (explode("\n", $this->getFileContents()) as $line) {
            $lineNo++;
            $line = rtrim($line, "\r");
            if ($line === '') {
                continue;
            }
            if ($line[0] === ';') {
                $this->checkHeader($line, $lineNo);
                $found = true;
                continue;
            }

            $columns = explode("\t", $line);
            $type = $columns[0];
            if ( ! isset(self::MIN_COLUMNS[$type])) {
                // Unknown record types of newer program versions are skipped.
                continue;
            }
            if (count($columns) < self::MIN_COLUMNS[$type]) {
                throw new ResultsParseException(
                    'Invalid column count in record type ' . $type . ' on line ' . $lineNo . ': ' . $this->getSourcePath(
                    ),
                );
            }

            switch ($type) {
                case Tdf::RECORD_INFO:
                    $ctx->info = [
                        'fileVersion'    => $columns[1],
                        'programVersion' => $columns[2],
                        'centre'         => $columns[3],
                    ];
                    break;
                case Tdf::RECORD_MISSION:
                    $ctx->missionType = (int)$columns[1];
                    $ctx->missionName = $columns[2];
                    $ctx->missionStart = $columns[3];
                    $ctx->duration = (int)$columns[4];
                    $ctx->penalty = (int)$columns[5];
                    break;
                case Tdf::RECORD_TEAM:
                    $this->processTeamDefinition($ctx, $columns);
                    break;
                case Tdf::RECORD_ENTITY_START:
                    $this->processEntityStart($game, $ctx, $columns, $lineNo);
                    break;
                case Tdf::RECORD_EVENT:
                    $this->processEventRecord($game, $ctx, $columns, $lineNo);
                    break;
                case Tdf::RECORD_SCORE:
                    $ctx->pendingScores[] = [$columns[2], (int)$columns[4], (int)$columns[1]];
                    break;
                case Tdf::RECORD_ENTITY_END:
                    $this->processEntityEnd($ctx, $columns, $lineNo);
                    break;
                case Tdf::RECORD_SM5_STATS:
                    $this->processSm5Stats($ctx, $columns, $lineNo);
                    break;
                case Tdf::RECORD_TEAM_CHANGE:
                    $this->processTeamChange($game, $ctx, $columns, $lineNo);
                    break;
            }
        }

        if ( ! $found || $ctx->missionName === '') {
            throw new ResultsParseException('The results file cannot be parsed: ' . $this->getSourcePath());
        }

        $this->finish($game, $ctx);
        $this->processExtensions($game, $game->getMeta());

        return $game;
    }

    /**
     * Validate the `;N/name<TAB>column...` header line of a record type.
     *
     * @throws ResultsParseException
     */
    private function checkHeader(string $line, int $lineNo): void {
        $parts = explode("\t", $line);
        $type = (string)strtok($parts[0], '/');
        $type = substr($type, 1);
        if ( ! isset(Tdf::COLUMNS[$type])) {
            return;
        }
        $expected = Tdf::COLUMNS[$type];
        if (array_slice($parts, 1, count($expected)) !== $expected) {
            throw new ResultsParseException(
                'Unsupported column layout of record type ' . $type . ' on line ' . $lineNo . ': ' . $this->getSourcePath(
                ),
            );
        }
    }

    /**
     * @param  list<string>  $columns
     * @param  ParseContext<Team, Player>  $ctx
     */
    private function processTeamDefinition(ParseContext $ctx, array $columns): void {
        $index = (int)$columns[1];
        $colour = (int)$columns[3];
        $ctx->teamDefs[$index] = [
            'name'       => $columns[2],
            'colour'     => $colour,
            'colourName' => $columns[4],
            'rgb'        => $columns[5],
        ];
        foreach ([$columns[2], $columns[4] . ' tým', $columns[4] . ' team'] as $name) {
            $ctx->teamByName[mb_strtolower(trim($name))] ??= $index;
        }

        $playing = 0;
        foreach ($ctx->teamDefs as $def) {
            if ($def['colour'] !== TeamColour::NONE->value) {
                $playing++;
            }
        }
        $ctx->solo = $playing <= 1;
    }

    /**
     * Get (create on the first use) the team model of a team index.
     *
     * @param  Game  $game
     * @param  ParseContext<Team, Player>  $ctx
     * @return (Team&Model)|null Null for the neutral team.
     * @throws ResultsParseException
     * @param  ParseContext<Team, Player>  $ctx
     */
    private function getTeam(LaserForceGameInterface $game, ParseContext $ctx, int $index, int $lineNo): ?Model {
        if ( ! isset($ctx->teamDefs[$index])) {
            throw new ResultsParseException(
                'Unknown team ' . $index . ' on line ' . $lineNo . ': ' . $this->getSourcePath(),
            );
        }
        if ($ctx->isNeutralTeam($index)) {
            return null;
        }
        if (isset($ctx->teams[$index])) {
            return $ctx->teams[$index];
        }

        $def = $ctx->teamDefs[$index];
        /** @var Team&Model $team */
        $team = new ($game->teamClass);
        $team->setGame($game);
        $team->index = $index;
        $team->color = $def['colour'];
        $team->name = $def['name'];
        $ctx->teams[$index] = $team;
        return $team;
    }

    /**
     * @param  Game  $game
     * @param  list<string>  $columns
     * @throws ResultsParseException
     * @param  ParseContext<Team, Player>  $ctx
     */
    private function processEntityStart(
        LaserForceGameInterface $game,
        ParseContext            $ctx,
        array                   $columns,
        int                     $lineNo,
    ): void {
        [, $time, $id, $type, $name, $teamIndex, $level, $category, $battlesuit] = $columns;
        $teamIndex = (int)$teamIndex;
        $team = $this->getTeam($game, $ctx, $teamIndex, $lineNo);

        if ($type === Tdf::ENTITY_TYPE_PLAYER) {
            if ($team === null) {
                throw new ResultsParseException(
                    'Player ' . $id . ' has no team on line ' . $lineNo . ': ' . $this->getSourcePath(),
                );
            }
            /** @var Player&Model $player */
            $player = new ($game->playerClass);
            $player->setGame($game);
            $player->identifier = $id;
            $player->name = $name;
            $player->vest = $battlesuit;
            $player->team = $team;
            $player->teamNum = $teamIndex;
            $player->level = (int)$level;
            $player->category = (int)$category;
            if ($ctx->missionType === MissionType::SPACE_MARINES->value) {
                $player->role = PlayerRole::getForSpaceMarines($player->category);
            }
            if ($player instanceof LaserForceDetailedPlayerInterface) {
                $player->battlesuit = $battlesuit;
                $player->startTime = (int)$time;
            }
            $game->players->set($player, $ctx->nextPlayerKey++);
            $ctx->players[$id] = $player;
            $ctx->teamOf[$id] = $teamIndex;
            $ctx->usedTeams[$teamIndex] = true;
            return;
        }

        /** @var TargetInterface<*>&Model $target */
        $target = new ($game->targetClass);
        $target->setGame($game);
        $target->identifier = $id;
        $target->name = $name;
        $target->teamNum = $teamIndex;
        $target->team = $team;
        $game->addTarget($target);
        $ctx->targets[$id] = $target;
    }

    /**
     * Find a player or a target by the entity id.
     *
     * @return (Player&Model)|(TargetInterface<*>&Model)|null Null if the text is not an
     *     entity id.
     * @throws ResultsParseException
     * @param  ParseContext<Team, Player>  $ctx
     */
    private function findEntity(ParseContext $ctx, string $text, int $lineNo): ?Model {
        if ($text === '' || ($text[0] !== '#' && $text[0] !== '@')) {
            return null;
        }
        $entity = $ctx->players[$text] ?? $ctx->targets[$text] ?? null;
        if ($entity === null) {
            throw new ResultsParseException(
                'Unknown entity ' . $text . ' on line ' . $lineNo . ': ' . $this->getSourcePath(),
            );
        }
        return $entity;
    }

    /**
     * @param  Game  $game
     * @param  list<string>  $columns
     * @throws ResultsParseException
     * @param  ParseContext<Team, Player>  $ctx
     */
    private function processEventRecord(
        LaserForceGameInterface $game,
        ParseContext            $ctx,
        array                   $columns,
        int                     $lineNo,
    ): void {
        $time = (int)$columns[1];
        $code = $columns[2];
        $arguments = array_slice($columns, 3);

        /** @var EventInterface<*>&Model $event */
        $event = new ($game->eventClass);
        $event->setGame($game);
        $event->time = $time;
        $event->typeId = $code;
        $event->type = EventType::getForType($code);
        $event->arguments = $arguments;

        $actor1 = isset($arguments[0]) ? $this->findEntity($ctx, $arguments[0], $lineNo) : null;
        $actor2 = isset($arguments[2]) ? $this->findEntity($ctx, $arguments[2], $lineNo) : null;
        $event->actor1 = $actor1;
        $event->actor2 = $actor2;

        // Events about a whole team name it instead of an entity (team eliminated, won, ran out of time, ...)
        $teamName = null;
        if ($actor1 === null && isset($arguments[0])) {
            $teamName = $arguments[0];
        } elseif ($actor2 === null && isset($arguments[2])) {
            $teamName = $arguments[2];
        }
        if ($teamName !== null) {
            $teamIndex = $ctx->findTeamIndex($teamName);
            $event->team = $teamIndex === null ? null : $this->getTeam($game, $ctx, $teamIndex, $lineNo);
        }

        // The score records of an event are written right before it, with the same time or a millisecond earlier.
        // Score records further away are periodic points (beacons held, ...) that belong to no event.
        foreach ($ctx->pendingScores as [$entity, $delta, $scoreTime]) {
            if ($time - $scoreTime > self::SCORE_EVENT_MAX_GAP) {
                continue;
            }
            if ($actor1 !== null && $actor1 === ($ctx->players[$entity] ?? $ctx->targets[$entity] ?? null)) {
                $event->score1 = ($event->score1 ?? 0) + $delta;
            } elseif ($actor2 !== null && $actor2 === ($ctx->players[$entity] ?? $ctx->targets[$entity] ?? null)) {
                $event->score2 = ($event->score2 ?? 0) + $delta;
            }
        }
        $ctx->pendingScores = [];

        if ($event->type === EventType::END) {
            $ctx->endTime = $time;
        }
        $ctx->lastTime = max($ctx->lastTime, $time);

        $this->registerEvent($game, $event);
        $this->processEvent($ctx, $game, $event);
    }

    /**
     * @param  Game  $game
     * @param  EventInterface<*>&Model  $event
     */
    private function registerEvent(LaserForceGameInterface $game, EventInterface $event): void {
        $game->addEvent($event);
        $actor1 = $event->actor1;
        $actor2 = $event->actor2;
        if ($actor1 instanceof LaserForcePlayerInterface) {
            $actor1->addEvent($event);
        }
        if ($actor2 instanceof LaserForcePlayerInterface && $actor2 !== $actor1) {
            $actor2->addEvent($event);
        }
    }

    /**
     * Update the statistics of the players with an event.
     *
     * @param  Game  $game
     * @param  EventInterface<*>  $event
     * @param  ParseContext<Team, Player>  $ctx
     */
    private function processEvent(ParseContext $ctx, LaserForceGameInterface $game, EventInterface $event): void {
        $actor1 = $event->actor1;
        $actor2 = $event->actor2;
        $player1 = $actor1 instanceof LaserForcePlayerInterface ? $actor1 : null;
        $player2 = $actor2 instanceof LaserForcePlayerInterface ? $actor2 : null;
        $target2 = $actor2 instanceof TargetInterface ? $actor2 : null;

        switch ($event->type) {
            case EventType::HIT:
            case EventType::HIT_OWN:
                if ($player1 === null) {
                    break;
                }
                if ($player2 !== null) {
                    $this->registerPlayerHit(
                        $player1,
                        $player2,
                        $event->type === EventType::HIT_OWN || $this->isFriendly($ctx, $player1, $player2),
                    );
                } elseif ($target2 !== null) {
                    $player1->shots++;
                    $player1->targetHitsCount++;
                    $player1->addTargetHits($target2);
                }
                break;
            case EventType::TARGET_HIT:
                if ($player1 !== null && $target2 !== null) {
                    $player1->shots++;
                    $player1->targetHitsCount++;
                    $player1->addTargetHits($target2);
                }
                break;
            case EventType::TARGET_DESTROYED:
                if ($player1 !== null && $target2 !== null) {
                    $player1->shots++;
                    $player1->targetsDestroyedCount++;
                    $player1->addTargetDestroyed($target2);
                }
                break;
            case EventType::TARGET_ROCKET_DESTROYED:
                // A rocket is not a shot.
                if ($player1 !== null && $target2 !== null) {
                    $player1->targetsDestroyedCount++;
                    $player1->addTargetDestroyed($target2);
                }
                break;
            case EventType::TARGET_MISS:
            case EventType::MISS:
                if ($player1 !== null) {
                    $player1->shots++;
                }
                break;
            case EventType::TARGETS:
                if ($player1 !== null) {
                    $player1->rocketTargetCount++;
                }
                break;
            case EventType::ROCKET_MISS:
                if ($player1 !== null) {
                    $player1->rocketMissCount++;
                }
                break;
            case EventType::ROCKET:
                if ($player1 === null) {
                    break;
                }
                $player1->rocketCount++;
                if ($player2 !== null) {
                    $this->registerPlayerHit($player1, $player2, $this->isFriendly($ctx, $player1, $player2), false);
                    $player2->rocketDeathCount++;
                } elseif ($target2 !== null) {
                    $player1->targetHitsCount++;
                    $player1->addTargetHits($target2);
                }
                break;
            case EventType::LEVEL_UP:
                if ($player1 !== null) {
                    $player1->level++;
                }
                break;
            case EventType::PUNISHED:
                if ($player1 !== null) {
                    $player1->punishCount++;
                }
                break;
            case EventType::MACHINE_GUN:
                if ($player1 !== null) {
                    $player1->powers->machineGun++;
                }
                break;
            case EventType::INVINCIBILITY:
                if ($player1 !== null) {
                    $player1->powers->invincibility++;
                }
                break;
            case EventType::NUKE_START:
                if ($player1 !== null) {
                    $player1->powers->nukeStart++;
                }
                break;
            case EventType::NUKE:
                if ($player1 !== null) {
                    $player1->powers->nuke++;
                }
                break;
            case EventType::PAYBACK:
                if ($player1 !== null) {
                    $player1->powers->payback++;
                }
                break;
            case EventType::RESET:
                if ($player1 !== null) {
                    $player1->powers->reset++;
                }
                break;
            case EventType::SHIELD:
                if ($player1 !== null) {
                    $player1->powers->shield++;
                }
                break;
            case EventType::ADD_LIVES:
                // The giver can be a player (medic) or a target (a recharging station).
                if ($player2 !== null) {
                    if ($player1 !== null) {
                        $player1->addedLives++;
                    }
                    $player2->livesAddedTo++;
                }
                break;
            case EventType::ADD_AMMO:
                if ($player2 !== null) {
                    if ($player1 !== null) {
                        $player1->addedAmmo++;
                    }
                    $player2->ammoAddedTo++;
                }
                break;
            case EventType::ADD_TEAM_LIVES:
                if ($player1 !== null) {
                    $player1->addedTeamLives++;
                }
                break;
            case EventType::ADD_TEAM_AMMO:
                if ($player1 !== null) {
                    $player1->addedTeamAmmo++;
                }
                break;
            case EventType::BEACON:
                if ($player1 !== null) {
                    $player1->beaconCount++;
                }
                break;
            default:
                if ($event->type?->isModeAction() === true && $ctx->missionType === MissionType::LASERBALL->value) {
                    $this->processLaserBallEvent($game, $event->type, $player1, $player2, $target2);
                }
                break;
        }
    }

    /**
     * Statistics of the LaserBall events (codes 1100 - 1109).
     *
     * @param  Game  $game
     * @param  LaserForcePlayerInterface<*, *, *>|null  $player1
     * @param  LaserForcePlayerInterface<*, *, *>|null  $player2
     * @param  TargetInterface<*>|null  $target2
     */
    private function processLaserBallEvent(
        LaserForceGameInterface         $game,
        EventType                       $type,
        ?LaserForcePlayerInterface      $player1,
        ?LaserForcePlayerInterface      $player2,
        ?TargetInterface                $target2,
    ): void {
        switch ($type) {
            case EventType::MODE_ACTION_1: // pass
                if ($player1 !== null && $player2 !== null) {
                    $player1->shots++;
                    $player1->laserBall->passes++;
                    $player2->laserBall->ballGot++;
                }
                break;
            case EventType::MODE_ACTION_2: // goal
            case EventType::MODE_ACTION_3: // goal at a target (Mayhem)
                if ($player1 !== null) {
                    $player1->shots++;
                    $player1->laserBall->goals++;
                }
                break;
            case EventType::MODE_ACTION_4: // steal
                if ($player1 !== null && $player2 !== null) {
                    $this->registerPlayerHit($player1, $player2, false);
                    $player1->laserBall->steals++;
                    $player2->laserBall->lost++;
                }
                break;
            case EventType::MODE_ACTION_5: // block - a hit on the ball carrier
                if ($player1 !== null && $player2 !== null) {
                    $this->registerPlayerHit($player1, $player2, false);
                } elseif ($player1 !== null && $target2 !== null) {
                    $player1->shots++;
                    $player1->targetHitsCount++;
                    $player1->addTargetHits($target2);
                }
                break;
            case EventType::MODE_ACTION_6: // round start
                $game->rounds++;
                break;
            case EventType::MODE_ACTION_8: // gets the ball
                if ($player1 !== null) {
                    $player1->laserBall->ballGot++;
                }
                break;
            case EventType::MODE_ACTION_10: // clear
                if ($player1 !== null && $player2 !== null) {
                    $player1->shots++;
                    $player1->laserBall->clears++;
                    $player2->laserBall->ballGot++;
                }
                break;
            default:
                break;
        }
    }

    /**
     * @param  LaserForcePlayerInterface<*, *, *>  $shooter
     * @param  LaserForcePlayerInterface<*, *, *>  $victim
     * @param  bool  $own  The hit is a hit of a teammate.
     * @param  bool  $shot  The hit was made by a shot (rockets are no shots).
     */
    private function registerPlayerHit(
        LaserForcePlayerInterface $shooter,
        LaserForcePlayerInterface $victim,
        bool                      $own,
        bool                      $shot = true,
    ): void {
        if ($shot) {
            $shooter->shots++;
        }
        $shooter->hits++;
        $victim->deaths++;
        if ($own) {
            $shooter->hitsOwn++;
            $victim->deathsOwn++;
        } else {
            $shooter->hitsOther++;
            $victim->deathsOther++;
        }
        $shooter->addHits($victim);
    }

    /**
     * Teammates are the players in the same team at the time of the event. All players of a solo mission share one
     * team, but they do not play as teammates (hits between teammates have their own event code).
     *
     * @param  LaserForcePlayerInterface<*, *, *>  $player1
     * @param  LaserForcePlayerInterface<*, *, *>  $player2
     * @param  ParseContext<Team, Player>  $ctx
     */
    private function isFriendly(
        ParseContext              $ctx,
        LaserForcePlayerInterface $player1,
        LaserForcePlayerInterface $player2,
    ): bool {
        return ! $ctx->solo && $ctx->teamOf[$player1->identifier] === $ctx->teamOf[$player2->identifier];
    }

    /**
     * @param  list<string>  $columns
     * @throws ResultsParseException
     * @param  ParseContext<Team, Player>  $ctx
     */
    private function processEntityEnd(ParseContext $ctx, array $columns, int $lineNo): void {
        $ctx->pendingScores = [];
        $ctx->lastTime = max($ctx->lastTime, (int)$columns[1]);
        $player = $ctx->players[$columns[2]] ?? null;
        if ($player === null) {
            if ( ! isset($ctx->targets[$columns[2]])) {
                throw new ResultsParseException(
                    'Unknown entity ' . $columns[2] . ' on line ' . $lineNo . ': ' . $this->getSourcePath(),
                );
            }
            return;
        }
        $player->score = (int)$columns[4];
        if ($player instanceof LaserForceDetailedPlayerInterface) {
            $player->endTime = (int)$columns[1];
            $player->endType = (int)$columns[3];
        }
    }

    /**
     * @param  list<string>  $columns
     * @throws ResultsParseException
     * @param  ParseContext<Team, Player>  $ctx
     */
    private function processSm5Stats(ParseContext $ctx, array $columns, int $lineNo): void {
        $player = $ctx->players[$columns[1]] ?? null;
        if ($player === null) {
            if ( ! isset($ctx->targets[$columns[1]])) {
                throw new ResultsParseException(
                    'Unknown entity ' . $columns[1] . ' on line ' . $lineNo . ': ' . $this->getSourcePath(),
                );
            }
            return;
        }
        if ($player instanceof LaserForceDetailedPlayerInterface) {
            $player->sm5Stats = Sm5Stats::fromColumns(array_slice($columns, 2));
        }
    }

    /**
     * @param  Game  $game
     * @param  list<string>  $columns
     * @throws ResultsParseException
     * @param  ParseContext<Team, Player>  $ctx
     */
    private function processTeamChange(
        LaserForceGameInterface $game,
        ParseContext            $ctx,
        array                   $columns,
        int                     $lineNo,
    ): void {
        $player = $ctx->players[$columns[2]] ?? null;
        if ($player === null) {
            throw new ResultsParseException(
                'Unknown player ' . $columns[2] . ' on line ' . $lineNo . ': ' . $this->getSourcePath(),
            );
        }
        $newTeam = (int)$columns[4];
        $ctx->teamOf[$columns[2]] = $newTeam;
        $ctx->usedTeams[$newTeam] = true;
        $time = (int)$columns[1];
        $ctx->lastTime = max($ctx->lastTime, $time);

        /** @var EventInterface<*>&Model $event */
        $event = new ($game->eventClass);
        $event->setGame($game);
        $event->time = $time;
        $event->typeId = Tdf::RECORD_TEAM_CHANGE;
        $event->type = EventType::TEAM_CHANGE;
        $event->arguments = [$columns[3], $columns[4]];
        $event->actor1 = $player;
        $event->team = $this->getTeam($game, $ctx, $newTeam, $lineNo);
        $this->registerEvent($game, $event);
    }

    /**
     * Set the values that need the whole file: teams, mode, timing and totals.
     *
     * @param  Game  $game
     * @throws ResultsParseException
     * @param  ParseContext<Team, Player>  $ctx
     */
    private function finish(LaserForceGameInterface $game, ParseContext $ctx): void {
        // Teams that took part in the game, with their score
        ksort($ctx->usedTeams);
        foreach (array_keys($ctx->usedTeams) as $index) {
            $team = $this->getTeam($game, $ctx, $index, 0);
            if ($team === null) {
                continue;
            }
            $game->teams->set($team, $index);
        }
        $game->normalTeamCount = count($ctx->usedTeams);
        // A team without players that only owns targets (the goals of LaserBall) is not a team of the game.
        foreach ($ctx->targets as $target) {
            if ($target->team !== null && ! isset($ctx->usedTeams[$target->teamNum])) {
                $target->team = null;
            }
        }

        $playerCounts = [];
        $scores = [];
        foreach ($ctx->players as $player) {
            $player->accuracy = $player->shots > 0 ? (int)round(100 * $player->hits / $player->shots) : 0;
            $index = $player->teamNum;
            $playerCounts[$index] = ($playerCounts[$index] ?? 0) + 1;
            $scores[$index] = ($scores[$index] ?? 0) + $player->score;
        }
        foreach ($ctx->teams as $index => $team) {
            $team->playerCount = $playerCounts[$index] ?? 0;
            $team->score = $scores[$index] ?? 0;
        }
        $game->playerCount = count($ctx->players);

        // Mission
        $type = $ctx->solo ? GameModeType::SOLO : GameModeType::TEAM;
        $game->modeName = $ctx->missionName;
        $game->mode = $this->gameModeProvider->find($ctx->missionName, $type, self::SYSTEM);
        $game->gameType = $type;

        $game->timing = new Timing(0, (int)round($ctx->duration / 60000), 0);
        $start = DateTimeImmutable::createFromFormat('YmdHis', $ctx->missionStart);
        if ($start !== false) {
            $game->start = $start;
            $milliseconds = $ctx->endTime ?? $ctx->lastTime;
            $game->end = $start->modify('+' . intdiv($milliseconds, 1000) . ' seconds');
        }

        $game->setMeta(
            $ctx->info + [
                'missionType'  => $ctx->missionType,
                'scorePenalty' => $ctx->penalty,
                'duration'     => $ctx->duration,
                'endTime'      => $ctx->endTime ?? $ctx->lastTime,
                'teams'        => $ctx->teamDefs,
            ],
        );
    }
}
