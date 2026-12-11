<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

use Lsr\Lg\Results\AbstractResultsGenerator;
use Lsr\Lg\Results\Interface\Models\GameInterface;

/**
 * Generator of LaserForce results (TDF files, see `docs/laserforce-tdf.md`) from a game model.
 *
 * The file is written from the parsed model: the players and targets with their teams, the whole event log with the
 * score records of the events and the final scores. Event records are written as they are stored in the model
 * ({@see EventInterface::$arguments} are used verbatim), so a generated file parses back into an equal game.
 *
 * Values the model does not hold come from the game's meta (`missionType`, `scorePenalty`, `duration`, `endTime`,
 * `fileVersion`, `programVersion`, `centre`) or have defaults.
 *
 * @template-covariant Team of LaserForceTeamInterface
 * @template-covariant Player of LaserForcePlayerInterface
 * @template-covariant Meta of array<string,mixed>
 * @template Game of LaserForceGameInterface<Team, Player, Meta>
 * @extends AbstractResultsGenerator<Game>
 */
class ResultsGenerator extends AbstractResultsGenerator
{
    private const string EOL = "\r\n";

    /** Sort ranks of the records with the same time. */
    private const int RANK_MISSION_START = 0;
    private const int RANK_ENTITY_START = 1;
    private const int RANK_EVENT = 2;
    private const int RANK_ENTITY_END = 3;
    private const int RANK_MISSION_END = 4;

    /**
     * @template G of GameInterface
     * @param G $game
     * @return bool
     * @phpstan-assert-if-true Game $game
     */
    public static function checkGame(GameInterface $game): bool {
        return $game instanceof LaserForceGameInterface;
    }

    /**
     * Generate the contents of a TDF file in the vendor's encoding (UTF-16LE with BOM).
     *
     * @param  Game  $game
     * @return string
     */
    public function generate(GameInterface $game): string {
        return Tdf::encode($this->generateText($game));
    }

    /**
     * Generate the TDF text as UTF-8.
     *
     * @param  Game  $game
     */
    public function generateText(LaserForceGameInterface $game): string {
        $meta = $game->getMeta();
        $lines = [];

        $lines[] = Tdf::headerLine(Tdf::RECORD_INFO);
        $lines[] = $this->record(
            Tdf::RECORD_INFO,
            $this->metaString($meta, 'fileVersion', '2.004'),
            $this->metaString($meta, 'programVersion', '8.307'),
            $this->metaString($meta, 'centre', '1-1'),
        );

        $duration = $this->metaInt($meta, 'duration', ($game->timing->gameLength ?? 12) * 60000);
        $lines[] = Tdf::headerLine(Tdf::RECORD_MISSION);
        $lines[] = $this->record(
            Tdf::RECORD_MISSION,
            (string)$this->metaInt($meta, 'missionType', MissionType::STANDARD->value),
            $game->modeName,
            $game->start?->format('YmdHis') ?? '19700101000000',
            (string)$duration,
            (string)$this->metaInt($meta, 'scorePenalty', 0),
        );

        // Teams: the team list of the original file (when known), the teams of the game on top of it
        $definitions = [];
        $declared = $meta['teams'] ?? null;
        if (is_array($declared)) {
            foreach ($declared as $index => $definition) {
                if (is_int($index) && is_array($definition)) {
                    $definitions[$index] = [
                        $this->metaString($definition, 'name', 'Team ' . $index),
                        $this->metaInt($definition, 'colour', TeamColour::NONE->value),
                        $this->metaString($definition, 'colourName', TeamColour::NONE->description()),
                        $this->metaString($definition, 'rgb', TeamColour::NONE->rgb()),
                    ];
                }
            }
        }
        foreach ($game->teams as $team) {
            $colour = TeamColour::tryFrom($team->color) ?? TeamColour::NONE;
            $known = $definitions[$team->index] ?? null;
            $definitions[$team->index] = $known !== null && $known[1] === $team->color
                ? [$team->name, $team->color, $known[2], $known[3]]
                : [$team->name, $team->color, $colour->description(), $colour->rgb()];
        }
        $neutralIndex = null;
        foreach ($definitions as $index => $definition) {
            if ($definition[1] === TeamColour::NONE->value) {
                $neutralIndex ??= $index;
            }
        }
        if ($neutralIndex === null) {
            $neutralIndex = $definitions === [] ? 0 : max(array_keys($definitions)) + 1;
            $definitions[$neutralIndex] = [
                'Neutrální',
                TeamColour::NONE->value,
                TeamColour::NONE->description(),
                TeamColour::NONE->rgb(),
            ];
        }
        $lines[] = Tdf::headerLine(Tdf::RECORD_TEAM);
        for ($index = 0, $max = max(array_keys($definitions)); $index <= $max; $index++) {
            [$name, $colour, $colourName, $rgb] = $definitions[$index] ?? [
                'Team ' . $index,
                TeamColour::NONE->value,
                TeamColour::NONE->description(),
                TeamColour::NONE->rgb(),
            ];
            $lines[] = $this->record(Tdf::RECORD_TEAM, (string)$index, $name, (string)$colour, $colourName, $rgb);
        }

        // Everything else is written in the order of time
        $missionEnd = $this->metaInt($meta, 'endTime', $this->lastEventTime($game, $duration));
        /** @var list<array{int, int, int, list<string>}> $items time, rank, sequence, lines */
        $items = [];
        $sequence = 0;

        $levelUps = [];
        foreach ($game->events as $event) {
            if ($event->type === EventType::LEVEL_UP && $event->actor1 instanceof LaserForcePlayerInterface) {
                $levelUps[$event->actor1->identifier] = ($levelUps[$event->actor1->identifier] ?? 0) + 1;
            }
        }

        $scores = [];
        foreach ($game->players as $player) {
            $detailed = $player instanceof LaserForceDetailedPlayerInterface ? $player : null;
            $items[] = [
                $detailed->startTime ?? 0,
                self::RANK_ENTITY_START,
                $sequence++,
                [
                    $this->record(
                        Tdf::RECORD_ENTITY_START,
                        $this->time($detailed->startTime ?? 0),
                        $player->identifier,
                        Tdf::ENTITY_TYPE_PLAYER,
                        $player->name,
                        (string)$player->teamNum,
                        (string)($player->level - ($levelUps[$player->identifier] ?? 0)),
                        (string)$player->category,
                        $detailed !== null && $detailed->battlesuit !== '' ? $detailed->battlesuit : (string)$player->vest,
                    ),
                ],
            ];

            $endTime = $detailed->endTime ?? $missionEnd;
            $endLines = [
                $this->record(
                    Tdf::RECORD_ENTITY_END,
                    $this->time($endTime),
                    $player->identifier,
                    sprintf('%02d', $detailed->endType ?? 2),
                    (string)$player->score,
                ),
            ];
            if ($detailed?->sm5Stats !== null) {
                $endLines[] = $this->record(
                    Tdf::RECORD_SM5_STATS,
                    $player->identifier,
                    ...array_map('strval', $detailed->sm5Stats->toColumns()),
                );
            }
            $items[] = [$endTime, self::RANK_ENTITY_END, $sequence++, $endLines];
        }

        foreach ($game->targets as $target) {
            $teamIndex = $target->team instanceof LaserForceTeamInterface ? $target->team->index : $target->teamNum;
            if ( ! isset($definitions[$teamIndex])) {
                $teamIndex = $neutralIndex;
            }
            $items[] = [
                0,
                self::RANK_ENTITY_START,
                $sequence++,
                [
                    $this->record(
                        Tdf::RECORD_ENTITY_START,
                        $this->time(0),
                        $target->identifier,
                        Tdf::ENTITY_TYPE_STANDARD_TARGET,
                        $target->name,
                        (string)$teamIndex,
                        '0',
                        '0',
                        $target->name,
                    ),
                ],
            ];
            $items[] = [
                $missionEnd,
                self::RANK_ENTITY_END,
                $sequence++,
                [$this->record(Tdf::RECORD_ENTITY_END, $this->time($missionEnd), $target->identifier, '02', '0')],
            ];
        }

        foreach ($game->events as $event) {
            $rank = match ($event->type) {
                EventType::START => self::RANK_MISSION_START,
                EventType::END => self::RANK_MISSION_END,
                default => self::RANK_EVENT,
            };
            $items[] = [$event->time, $rank, $sequence++, $this->eventLines($event, $scores)];
        }

        usort(
            $items,
            static fn (array $a, array $b): int => [$a[0], $a[1], $a[2]] <=> [$b[0], $b[1], $b[2]],
        );

        $written = [];
        foreach ($items as [, , , $itemLines]) {
            foreach ($itemLines as $line) {
                $type = $line[0];
                if ( ! isset($written[$type])) {
                    $written[$type] = true;
                    $lines[] = Tdf::headerLine($type);
                }
                $lines[] = $line;
            }
        }

        return implode(self::EOL, $lines) . self::EOL;
    }

    /**
     * @param  EventInterface<*>  $event
     * @param  array<string, int>  $scores  Running score of every entity (updated).
     * @return list<string>
     */
    private function eventLines(EventInterface $event, array &$scores): array {
        $lines = [];
        foreach ([[$event->actor1, $event->score1], [$event->actor2, $event->score2]] as [$actor, $delta]) {
            if ($delta === null || $actor === null) {
                continue;
            }
            $id = $actor instanceof LaserForcePlayerInterface || $actor instanceof TargetInterface
                ? $actor->identifier
                : '';
            $old = $scores[$id] ?? 0;
            $scores[$id] = $old + $delta;
            $lines[] = $this->record(
                Tdf::RECORD_SCORE,
                $this->time($event->time),
                $id,
                (string)$old,
                (string)$delta,
                (string)$scores[$id],
            );
        }

        if ($event->type === EventType::TEAM_CHANGE) {
            $actor = $event->actor1;
            $lines[] = $this->record(
                Tdf::RECORD_TEAM_CHANGE,
                $this->time($event->time),
                $actor instanceof LaserForcePlayerInterface ? $actor->identifier : '',
                ...$event->arguments,
            );
            return $lines;
        }

        $lines[] = $this->record(Tdf::RECORD_EVENT, $this->time($event->time), $event->typeId, ...$event->arguments);
        return $lines;
    }

    private function record(string $type, string ...$columns): string {
        return $type . "\t" . implode("\t", $columns);
    }

    private function time(int $milliseconds): string {
        return sprintf('%07d', $milliseconds);
    }

    /**
     * @param  Game  $game
     */
    private function lastEventTime(LaserForceGameInterface $game, int $default): int {
        $last = $default;
        foreach ($game->events as $event) {
            if ($event->type === EventType::END) {
                return $event->time;
            }
            $last = max($last, $event->time);
        }
        return $last;
    }

    /**
     * @param  array<mixed>  $meta
     */
    private function metaString(array $meta, string|int $key, string $default): string {
        $value = $meta[$key] ?? null;
        return is_string($value) || is_int($value) ? (string)$value : $default;
    }

    /**
     * @param  array<mixed>  $meta
     */
    private function metaInt(array $meta, string|int $key, int $default): int {
        $value = $meta[$key] ?? null;
        return is_int($value) || (is_string($value) && is_numeric($value)) ? (int)$value : $default;
    }
}
