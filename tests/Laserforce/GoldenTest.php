<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Laserforce;

require_once __DIR__ . '/../Mocks/Laserforce/bootstrap.php';

use Lsr\Lg\Results\Enums\GameModeType;
use Lsr\Lg\Results\Laserforce\EventType;
use Lsr\Lg\Results\Laserforce\LaserForcePlayerInterface;
use Lsr\Lg\Results\Laserforce\PlayerRole;
use Lsr\Lg\Results\Laserforce\PowerCount;
use Lsr\Lg\Results\Laserforce\Tdf;
use Lsr\Lg\Results\Tests\Mocks\Laserforce\GameModeProvider;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Parses pseudonymised real result files and compares the result with `<name>.expected.json`.
 *
 * The expected values were derived from the raw records of the files with a separate implementation (summing the
 * event records of every player, not with the library's parser); `testHitsMatchTheEventLogOfTheUnit` and
 * `testSpaceMarinesCountersOfTheUnit` check the derivation against numbers the unit counted itself.
 */
final class GoldenTest extends LaserforceTestCase
{
    /**
     * @param  string  $name
     */
    #[DataProvider('fixtures')]
    public function test_game_header(string $name): void {
        $expected = self::expected($name);
        $modes = new GameModeProvider();
        $game = self::parseFixture($name, $modes);

        self::assertSame($name, $game->resultsFile);
        self::assertSame($expected['mode'], $game->modeName);
        self::assertSame($expected['type'], $game->getMeta()['missionType']);
        self::assertSame($expected['penalty'], $game->getMeta()['scorePenalty']);
        self::assertSame(
            $expected['solo'] ? GameModeType::SOLO : GameModeType::TEAM,
            $game->gameType,
        );
        self::assertSame(
            [['name' => $expected['mode'], 'type' => $game->gameType, 'system' => 'laserforce']],
            $modes->requests,
        );
        self::assertSame($expected['playerCount'], $game->playerCount);
        self::assertCount($expected['playerCount'], $game->players);
        self::assertCount($expected['targetCount'], $game->targets);
        self::assertCount($expected['eventCount'], $game->events);
        self::assertSame($expected['rounds'], $game->rounds);

        // Start: the mission record has the local time, the duration is in ms, the end is the end event
        self::assertNotNull($game->start);
        self::assertSame($expected['start'], $game->start->format('YmdHis'));
        self::assertNotNull($game->end);
        self::assertSame(
            intdiv($expected['endMs'], 1000),
            $game->end->getTimestamp() - $game->start->getTimestamp(),
        );
        self::assertNotNull($game->timing);
        self::assertSame((int)round($expected['plannedMs'] / 60000), $game->timing->gameLength);
        self::assertSame($expected['plannedMs'], $game->getMeta()['duration']);
        self::assertSame($expected['endMs'], $game->getMeta()['endTime']);
    }

    #[DataProvider('fixtures')]
    public function test_teams_and_team_scores(string $name): void {
        $expected = self::expected($name);
        $game = self::parseFixture($name);

        self::assertSame(count($expected['teams']), $game->teamCount);
        self::assertSame(count($expected['teams']), $game->normalTeamCount);
        $actual = [];
        foreach ($game->teams as $team) {
            $actual[(string)$team->index] = [
                'name'    => $team->name,
                'colour'  => $team->color,
                'players' => $team->playerCount,
                'score'   => $team->score,
            ];
        }
        self::assertEquals($expected['teams'], $actual);

        // The team score is the sum of the final scores of its players
        $sum = 0;
        foreach ($game->teams as $team) {
            $sum += $team->score;
        }
        $scoreOfPlayers = 0;
        foreach ($game->players as $player) {
            $scoreOfPlayers += $player->score;
        }
        self::assertSame($scoreOfPlayers, $sum);
    }

    #[DataProvider('fixtures')]
    public function test_player_statistics(string $name): void {
        $expected = self::expected($name);
        $players = self::playersById(self::parseFixture($name));

        self::assertSame(array_keys($expected['players']), array_keys($players));
        foreach ($expected['players'] as $id => $values) {
            $player = $players[$id];
            $message = $values['name'] . ' (' . $id . ')';
            self::assertSame($values['name'], $player->name, $message);
            self::assertSame($values['team'], $player->teamNum, $message);
            self::assertSame($values['team'], $player->team?->index, $message);
            self::assertSame($values['category'], $player->category, $message);
            self::assertSame($values['score'], $player->score, $message . ' score');
            self::assertSame($values['shots'], $player->shots, $message . ' shots');
            self::assertSame($values['hits'], $player->hits, $message . ' hits');
            self::assertSame($values['deaths'], $player->deaths, $message . ' deaths');
            self::assertSame($values['hitsOwn'], $player->hitsOwn, $message . ' hitsOwn');
            self::assertSame($values['hitsOther'], $player->hitsOther, $message . ' hitsOther');
            self::assertSame($values['deathsOwn'], $player->deathsOwn, $message . ' deathsOwn');
            self::assertSame($values['deathsOther'], $player->deathsOther, $message . ' deathsOther');
            self::assertSame($values['accuracy'], $player->accuracy, $message . ' accuracy');
            self::assertSame($values['startLevel'] + ($values['levelUps'] ?? 0), $player->level, $message . ' level');
            self::assertSame($values['tHits'] ?? 0, $player->targetHitsCount, $message . ' target hits');
            self::assertSame($values['tDest'] ?? 0, $player->targetsDestroyedCount, $message . ' targets destroyed');
            self::assertSame($values['rockets'] ?? 0, $player->rocketCount, $message . ' rockets');
            self::assertSame($values['rocketDeaths'] ?? 0, $player->rocketDeathCount, $message . ' rocket deaths');
            self::assertSame($values['rocketTargets'] ?? 0, $player->rocketTargetCount, $message . ' rocket targets');
            self::assertSame($values['rocketMiss'] ?? 0, $player->rocketMissCount, $message . ' rocket misses');
            self::assertSame($values['punished'] ?? 0, $player->punishCount, $message . ' punished');
            self::assertSame($values['beacons'] ?? 0, $player->beaconCount, $message . ' beacons');
            self::assertSame($values['addedLives'] ?? 0, $player->addedLives, $message . ' added lives');
            self::assertSame($values['addedAmmo'] ?? 0, $player->addedAmmo, $message . ' added ammo');
            self::assertSame($values['livesAddedTo'] ?? 0, $player->livesAddedTo, $message . ' lives added to');
            self::assertSame($values['ammoAddedTo'] ?? 0, $player->ammoAddedTo, $message . ' ammo added to');
            self::assertSame($values['addedTeamLives'] ?? 0, $player->addedTeamLives, $message . ' team lives');
            self::assertSame($values['addedTeamAmmo'] ?? 0, $player->addedTeamAmmo, $message . ' team ammo');

            self::assertSame(
                [
                    'machineGun'    => $values['machineGun'] ?? 0,
                    'invincibility' => $values['invincibility'] ?? 0,
                    'payback'       => $values['payback'] ?? 0,
                    'nukeStart'     => $values['nukeStart'] ?? 0,
                    'nuke'          => $values['nuke'] ?? 0,
                    'shield'        => $values['shield'] ?? 0,
                    'reset'         => $values['reset'] ?? 0,
                ],
                (array)$player->powers,
                $message . ' powers',
            );
            self::assertSame(
                [
                    'ballGot' => $values['ballGot'] ?? 0,
                    'steals'  => $values['steals'] ?? 0,
                    'lost'    => $values['lost'] ?? 0,
                    'passes'  => $values['passes'] ?? 0,
                    'clears'  => $values['clears'] ?? 0,
                    'goals'   => $values['goals'] ?? 0,
                ],
                (array)$player->laserBall,
                $message . ' LaserBall',
            );
        }
    }

    #[DataProvider('fixtures')]
    public function test_hit_matrix(string $name): void {
        $expected = self::expected($name);
        $game = self::parseFixture($name);
        $players = self::playersById($game);
        $byName = [];
        foreach ($players as $player) {
            $byName[$player->name] = $player;
        }

        $total = 0;
        foreach ($expected['players'] as $id => $values) {
            $actual = [];
            foreach ($players[$id]->getHitsPlayers() as $hit) {
                self::assertInstanceOf(LaserForcePlayerInterface::class, $hit->playerTarget);
                $actual[$hit->playerTarget->name] = $hit->count;
                self::assertSame($byName[$hit->playerTarget->name], $hit->playerTarget);
            }
            self::assertEquals($values['hitPlayers'], $actual, $values['name'] . ' hits');
            $total += array_sum($actual);
        }

        // Every hit of a player is a death of another one
        $deaths = 0;
        foreach ($players as $player) {
            $deaths += $player->deaths;
        }
        self::assertSame($deaths, $total);
    }

    #[DataProvider('fixtures')]
    public function test_target_hits(string $name): void {
        $expected = self::expected($name);
        $game = self::parseFixture($name);

        $targets = [];
        foreach ($game->targets as $target) {
            $targets[$target->identifier] = ['name' => $target->name, 'team' => $target->teamNum];
        }
        self::assertEquals($expected['targets'], $targets);

        foreach (self::playersById($game) as $id => $player) {
            foreach (['hits' => 'targetHits', 'destroyed' => 'targetsDestroyed'] as $type => $key) {
                $actual = [];
                foreach ($player->targetHits[$type] as $identifier => $hit) {
                    $actual[$hit->target->name . ' ' . $identifier] = $hit->count;
                    self::assertSame($player, $hit->player);
                }
                self::assertEquals($expected['players'][$id][$key] ?? [], $actual, $player->name . ' ' . $type);
            }
        }
    }

    #[DataProvider('fixtures')]
    public function test_event_log(string $name): void {
        $expected = self::expected($name);
        $game = self::parseFixture($name);

        // Counts by the raw event code (team changes are `8`)
        $codes = [];
        $last = -1;
        foreach ($game->events as $event) {
            $codes[$event->typeId] = ($codes[$event->typeId] ?? 0) + 1;
            self::assertGreaterThanOrEqual($last, $event->time, 'The log is in time order');
            $last = $event->time;
            self::assertSame($game, $event->game);
        }
        self::assertEquals($expected['eventCodes'], $codes);

        // Independent of the expected values: the number of event lines of the raw file
        $raw = Tdf::decode((string)file_get_contents(self::FIXTURES . '/' . $name . '.tdf'));
        self::assertSame(
            preg_match_all('/^[48]\t/m', $raw),
            count($game->events),
        );
        self::assertSame(
            $expected['eventCodes']['0201'] ?? 0,
            preg_match_all('/^4\t\d+\t0201\t/m', $raw),
        );

        // The first and the last events are the mission start and end
        self::assertSame('0100', $game->events[0]->typeId);
        self::assertSame('0101', $game->events[array_key_last($game->events)]->typeId);
    }

    #[DataProvider('fixtures')]
    public function test_every_player_knows_its_events(string $name): void {
        $game = self::parseFixture($name);

        $perPlayer = [];
        foreach ($game->events as $event) {
            $actors = [];
            foreach ([$event->actor1, $event->actor2] as $actor) {
                if ($actor instanceof LaserForcePlayerInterface) {
                    $actors[spl_object_id($actor)] = $actor;
                }
            }
            foreach ($actors as $id => $actor) {
                $perPlayer[$id] = ($perPlayer[$id] ?? 0) + 1;
            }
        }
        foreach ($game->players as $player) {
            self::assertCount($perPlayer[spl_object_id($player)] ?? 0, $player->events, $player->name);
        }
    }

    /**
     * The unit of a Space Marines player counts its shots and zaps itself (the `7/sm5-stats` record). The numbers
     * are independent of the event log the statistics are derived from.
     */
    public function test_space_marines_counters_of_the_unit(): void {
        $game = self::parseFixture('space-marines');

        $withStats = 0;
        foreach ($game->players as $player) {
            self::assertNotNull($player->sm5Stats, $player->name);
            $withStats++;
            self::assertSame($player->sm5Stats->shotOpponent, $player->hitsOther, $player->name . ' opponents');
            self::assertSame($player->sm5Stats->shotTeam, $player->hitsOwn, $player->name . ' teammates');
            self::assertSame($player->sm5Stats->timesZapped, $player->deaths, $player->name . ' zapped');
        }
        self::assertSame(8, $withStats);
        // Friendly fire exists in the file, so the check above is not trivial
        self::assertGreaterThan(0, array_sum(array_map(static fn ($p) => $p->hitsOwn, $game->players->getAll())));
    }

    public function test_space_marines_roles_come_from_the_category(): void {
        $game = self::parseFixture('space-marines');

        $roles = [];
        foreach ($game->players as $player) {
            $roles[$player->category] = $player->role;
        }
        ksort($roles);
        self::assertSame(
            [1 => PlayerRole::CAPTAIN, 3 => PlayerRole::HEAVY, 4 => PlayerRole::MEDIC, 5 => PlayerRole::AMMO],
            $roles,
        );
        // The category means something else in the other missions
        foreach (self::parseFixture('zombie')->players as $player) {
            self::assertSame(PlayerRole::PLAYER, $player->role);
        }
    }

    public function test_space_marines_end_of_players(): void {
        $game = self::parseFixture('space-marines');

        $types = [];
        foreach ($game->players as $player) {
            $types[$player->endType] = ($types[$player->endType] ?? 0) + 1;
            self::assertNotNull($player->endTime);
            self::assertLessThanOrEqual($game->getMeta()['endTime'], $player->endTime);
        }
        ksort($types);
        // One player was eliminated (04), the others were in the game when the mission ended (01)
        self::assertSame([1 => 7, 4 => 1], $types);
    }

    public function test_laser_ball_score_is_the_number_of_goals(): void {
        foreach (['laserball-classic', 'laserball-mayhem'] as $name) {
            $game = self::parseFixture($name);
            foreach ($game->players as $player) {
                self::assertSame($player->score, $player->laserBall->goals, $name . ' ' . $player->name);
            }
        }
    }

    public function test_laser_ball_goal_targets_of_teams_without_players_belong_to_no_team(): void {
        $game = self::parseFixture('laserball-classic');

        // The file has four teams with a goal each, two of them with players
        self::assertSame(2, $game->teamCount);
        $owners = [];
        foreach ($game->targets as $target) {
            $owners[$target->teamNum] = $target->team?->index;
        }
        ksort($owners);
        self::assertSame([0 => 0, 1 => null, 2 => null, 3 => 3, 4 => null], $owners);
    }

    public function test_zombie_team_changes_are_events(): void {
        $game = self::parseFixture('zombie');
        $players = self::playersById($game);

        $changes = array_values(array_filter($game->events, static fn ($e) => $e->type === EventType::TEAM_CHANGE));
        self::assertCount(2, $changes);
        foreach ($changes as $change) {
            self::assertSame('8', $change->typeId);
            self::assertSame(2, $change->team?->index);
            self::assertInstanceOf(LaserForcePlayerInterface::class, $change->actor1);
            self::assertContains($change, $players[$change->actor1->identifier]->events);
        }
        // The players keep the team they started in
        self::assertSame(1, $changes[0]->actor1->teamNum);
    }

    public function test_level_ups_raise_the_level(): void {
        $game = self::parseFixture('level-up-solo');

        $ranks = [];
        foreach ($game->events as $event) {
            if ($event->type === EventType::LEVEL_UP) {
                $ranks[] = $event->arguments[2];
            }
        }
        self::assertContains('Captain', $ranks);
        self::assertContains('Trooper', $ranks);
        $levels = array_sum(array_map(static fn ($p) => $p->level, $game->players->getAll()));
        // Start levels of the file plus the level-ups
        $raw = Tdf::decode((string)file_get_contents(self::FIXTURES . '/level-up-solo.tdf'));
        preg_match_all('/^3\t\d+\t#\w+\tplayer\t[^\t]*\t\d+\t(\d+)\t/m', $raw, $startLevels);
        self::assertSame(array_sum($startLevels[1]) + count($ranks), $levels);
        self::assertGreaterThan(0, count($ranks));
        self::assertSame(GameModeType::SOLO, $game->gameType);
        self::assertSame(1, $game->teamCount);
    }

    public function test_domination_beacons_and_powers(): void {
        $game = self::parseFixture('domination');

        $beacons = 0;
        $powers = new PowerCount();
        foreach ($game->players as $player) {
            $beacons += $player->beaconCount;
            $powers->machineGun += $player->powers->machineGun;
            $powers->invincibility += $player->powers->invincibility;
            $powers->nuke += $player->powers->nuke;
        }
        $raw = Tdf::decode((string)file_get_contents(self::FIXTURES . '/domination.tdf'));
        self::assertSame(preg_match_all('/^4\t\d+\t0B00\t/m', $raw), $beacons);
        self::assertSame(preg_match_all('/^4\t\d+\t0400\t/m', $raw), $powers->machineGun);
        self::assertSame(preg_match_all('/^4\t\d+\t0402\t/m', $raw), $powers->invincibility);
        self::assertSame(preg_match_all('/^4\t\d+\t0405\t/m', $raw), $powers->nuke);
        self::assertGreaterThan(0, $beacons);
    }

    public function test_score_records_are_attached_to_the_events_they_belong_to(): void {
        $game = self::parseFixture('domination');

        // A hit gives 100 points to the shooter. The periodic 202 points of a held beacon (every ~2 s) are written
        // in the same stream, but belong to no event.
        $hits = 0;
        $points = [];
        foreach ($game->events as $event) {
            if ($event->typeId === '0206') {
                $hits++;
                $points[var_export($event->score1, true)] = ($points[var_export($event->score1, true)] ?? 0) + 1;
            }
        }
        self::assertSame(['100' => $hits], $points);
    }

    public function test_score_of_every_event_matches_the_raw_score_records(): void {
        $game = self::parseFixture('domination');
        $raw = Tdf::decode((string)file_get_contents(self::FIXTURES . '/domination.tdf'));

        // Raw: the score records of an event directly precede it. Compare the first hit of the first player.
        self::assertSame(1, preg_match(
            '/^5\t(\d+)\t(#\w+)\t0\t100\t100\r?\n4\t\1\t0205\t\2\t trefil \t(#\w+)/m',
            $raw,
            $match,
        ));
        $events = array_values(array_filter(
            $game->events,
            static fn ($e) => $e->typeId === '0205' && $e->actor1?->identifier === $match[2],
        ));
        self::assertSame((int)$match[1], $events[0]->time);
        self::assertSame(100, $events[0]->score1);
        self::assertNull($events[0]->score2);
        self::assertSame($match[3], $events[0]->actor2?->identifier);
    }

    public function test_diacritics_are_decoded_from_utf16(): void {
        $game = self::parseFixture('laserball-mayhem');
        $names = array_map(static fn ($player) => $player->name, $game->players->getAll());

        self::assertContains('Čeněk', $names);
        self::assertContains('Řehoř', $names);
        self::assertContains('Ťapka', $names);
        self::assertContains('Ůlinka', $names);
        // The team names and the event texts of the file are decoded as well
        $texts = [];
        foreach ($game->events as $event) {
            $texts[] = implode('', $event->arguments);
        }
        self::assertContains('★ Round Start ★', array_map('trim', $texts));
    }
}
