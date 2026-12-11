<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Laserforce;

require_once __DIR__ . '/../Mocks/Laserforce/bootstrap.php';

use DateTimeImmutable;
use Lsr\Lg\Results\Interface\Models\GameInterface;
use Lsr\Lg\Results\Laserforce\EventType;
use Lsr\Lg\Results\Laserforce\ResultsGenerator;
use Lsr\Lg\Results\Laserforce\Sm5Stats;
use Lsr\Lg\Results\Laserforce\Tdf;
use Lsr\Lg\Results\Tests\Mocks\Laserforce\Event;
use Lsr\Lg\Results\Tests\Mocks\Laserforce\Game;
use Lsr\Lg\Results\Tests\Mocks\Laserforce\Parser;
use Lsr\Lg\Results\Tests\Mocks\Laserforce\Player;
use Lsr\Lg\Results\Tests\Mocks\Laserforce\Target;
use Lsr\Lg\Results\Tests\Mocks\Laserforce\Team;
use PHPUnit\Framework\Attributes\DataProvider;

use function assert;

final class GeneratorTest extends LaserforceTestCase
{
    /**
     * @return ResultsGenerator<Team, Player, array<string,mixed>, Game>
     */
    private static function generator(): ResultsGenerator {
        return new ResultsGenerator();
    }

    /**
     * Everything the game holds, in a form that can be compared between two games.
     *
     * @return array<string, mixed>
     */
    private static function snapshot(Game $game): array {
        $snapshot = [
            'mode'    => $game->modeName,
            'type'    => $game->gameType,
            'start'   => $game->start?->format('c'),
            'end'     => $game->end?->format('c'),
            'timing'  => $game->timing?->gameLength,
            'meta'    => $game->getMeta(),
            'rounds'  => $game->rounds,
            'teams'   => [],
            'players' => [],
            'targets' => [],
            'events'  => [],
        ];
        foreach ($game->teams as $team) {
            $snapshot['teams'][$team->index] = [$team->name, $team->color, $team->score, $team->playerCount];
        }
        foreach ($game->players as $player) {
            $hits = [];
            foreach ($player->getHitsPlayers() as $hit) {
                assert($hit->playerTarget instanceof Player);
                $hits[$hit->playerTarget->identifier] = $hit->count;
            }
            ksort($hits);
            $targetHits = [];
            foreach ($player->targetHits as $type => $byTarget) {
                foreach ($byTarget as $identifier => $hit) {
                    $targetHits[$type][$identifier] = $hit->count;
                }
            }
            $snapshot['players'][$player->identifier] = [
                $player->name,
                $player->vest,
                $player->teamNum,
                $player->level,
                $player->category,
                $player->role,
                $player->score,
                $player->shots,
                $player->hits,
                $player->deaths,
                $player->hitsOwn,
                $player->hitsOther,
                $player->deathsOwn,
                $player->deathsOther,
                $player->accuracy,
                (array)$player->powers,
                (array)$player->laserBall,
                $player->rocketCount,
                $player->beaconCount,
                $player->punishCount,
                $player->addedLives,
                $player->addedAmmo,
                $player->livesAddedTo,
                $player->ammoAddedTo,
                $player->targetHitsCount,
                $player->targetsDestroyedCount,
                $hits,
                $targetHits,
                $player->battlesuit,
                $player->startTime,
                $player->endTime,
                $player->endType,
                $player->sm5Stats?->toColumns(),
                count($player->events),
            ];
        }
        foreach ($game->targets as $target) {
            $snapshot['targets'][$target->identifier] = [$target->name, $target->teamNum, $target->team?->index];
        }
        foreach ($game->events as $event) {
            $snapshot['events'][] = [
                $event->time,
                $event->typeId,
                $event->type,
                $event->arguments,
                $event->actor1 instanceof Player || $event->actor1 instanceof Target ? $event->actor1->identifier : null,
                $event->actor2 instanceof Player || $event->actor2 instanceof Target ? $event->actor2->identifier : null,
                $event->score1,
                $event->score2,
                $event->team?->index,
            ];
        }
        return $snapshot;
    }

    #[DataProvider('fixtures')]
    public function test_generated_file_gives_the_same_game(string $name): void {
        $original = self::parseFixture($name);

        $bytes = self::generator()->generate($original);
        $parsed = Parser::create()->setSource($name . '.tdf', $bytes)->parse();

        self::assertTrue(Parser::checkFile('', $bytes));
        self::assertEquals(self::snapshot($original), self::snapshot($parsed));
    }

    #[DataProvider('fixtures')]
    public function test_generated_file_keeps_the_vendor_layout(string $name): void {
        $original = self::parseFixture($name);
        $text = self::generator()->generateText($original);
        $raw = Tdf::decode((string)file_get_contents(self::FIXTURES . '/' . $name . '.tdf'));

        // The header lines are the vendor's
        $headers = static fn (string $contents): array => array_values(array_unique(array_filter(
            explode("\r\n", $contents),
            static fn (string $line) => str_starts_with($line, ';'),
        )));
        $generated = $headers($text);
        $expected = $headers($raw);
        sort($generated);
        sort($expected);
        self::assertSame($expected, $generated);
        // Every event of the original is written, the score records of the events too
        self::assertSame(preg_match_all('/^[48]\t/m', $raw), preg_match_all('/^[48]\t/m', $text));
        self::assertSame(
            substr_count($raw, "\r\n6\t"),
            substr_count($text, "\r\n6\t"),
            'Every entity has an end record',
        );
        self::assertStringEndsWith("\r\n", $text);
    }

    public function test_bytes_are_utf16_with_bom(): void {
        $game = self::parseFixture('laserball-classic');
        $generator = self::generator();

        $bytes = $generator->generate($game);

        self::assertStringStartsWith("\xFF\xFE", $bytes);
        self::assertSame($generator->generateText($game), Tdf::decode($bytes));
        self::assertStringContainsString('Čeněk', Tdf::decode($bytes));
    }

    public function test_generate_to_file(): void {
        $game = self::parseFixture('zombie');
        $file = tempnam(sys_get_temp_dir(), 'tdf') . '.tdf';
        try {
            self::assertTrue(self::generator()->generateToFile($game, $file));

            self::assertTrue(Parser::checkFile($file));
            self::assertSame('Zombie Apocalypse', Parser::create()->setFile($file)->parse()->modeName);
        } finally {
            @unlink($file);
        }
    }

    public function test_check_game(): void {
        self::assertTrue(ResultsGenerator::checkGame(new Game()));
        self::assertFalse(ResultsGenerator::checkGame($this->createStub(GameInterface::class)));
    }

    /**
     * A game built from scratch, without a source file: the generator needs no vendor file to start from.
     */
    private static function buildGame(): Game {
        $game = new Game();
        $game->modeName = 'Built mission';
        $game->start = new DateTimeImmutable('2024-03-05 18:30:00');
        $game->setMeta(['missionType' => 7, 'scorePenalty' => -1000, 'duration' => 600000, 'endTime' => 90000]);

        $red = new Team();
        $red->index = 0;
        $red->color = 1;
        $red->name = 'Rudí';
        $blue = new Team();
        $blue->index = 2; // The team list has a gap
        $blue->color = 4;
        $blue->name = 'Modří';
        $game->teams->set($red, 0)->set($blue, 2);

        $ann = new Player();
        $ann->identifier = '#ann';
        $ann->name = 'Ann';
        $ann->vest = 'Suit 1';
        $ann->teamNum = 0;
        $ann->team = $red;
        $ann->category = 3;
        $ann->level = 2;
        $ann->score = 120;
        $ann->startTime = 5;
        $ann->endTime = 90000;
        $ann->endType = 2;
        $bob = new Player();
        $bob->identifier = '#bob';
        $bob->name = 'Bob';
        $bob->vest = 'Suit 2';
        $bob->teamNum = 2;
        $bob->team = $blue;
        $bob->score = -20;
        $bob->endTime = 60000;
        $bob->endType = 4;
        $bob->sm5Stats = new Sm5Stats(shotsHit: 1, shotsFired: 3, timesZapped: 1, shotOpponent: 1);
        $game->players->set($ann, 1)->set($bob, 2);

        $base = new Target();
        $base->identifier = '@7';
        $base->name = 'Base';
        $base->team = null;
        $game->targets->set($base, 1);

        $events = [
            [0, '0100', EventType::START, ['* Začátek Mise *'], null, null, null, null],
            [1000, '0206', EventType::HIT, ['#ann', ' trefil ', '#bob'], $ann, $bob, 100, -20],
            [2000, '0E00', EventType::LEVEL_UP, ['#ann', ' je povýšen na ', 'Gunner'], $ann, null, null, null],
            [3000, '0201', EventType::MISS, ['#bob', ' misses'], $bob, null, null, null],
            [90000, '0101', EventType::END, ['* Konec Mise *'], null, null, null, null],
        ];
        foreach ($events as [$time, $code, $type, $arguments, $actor1, $actor2, $score1, $score2]) {
            $event = new Event();
            $event->time = $time;
            $event->typeId = $code;
            $event->type = $type;
            $event->arguments = $arguments;
            $event->actor1 = $actor1;
            $event->actor2 = $actor2;
            $event->score1 = $score1;
            $event->score2 = $score2;
            $game->addEvent($event);
        }
        return $game;
    }

    public function test_game_built_from_scratch(): void {
        $text = self::generator()->generateText(self::buildGame());

        $sm5 = implode("\t", ['7', '#bob', '1', '3', '1', ...array_fill(0, 16, '0'), '1', '0', '0', '0']);
        $lines = [
            ";0/info\tfile-version\tprogram-version\tcentre",
            "0\t2.004\t8.307\t1-1",
            ";1/mission\ttype\tdesc\tstart\tduration\tpenalty",
            "1\t7\tBuilt mission\t20240305183000\t600000\t-1000",
            ";2/team\tindex\tdesc\tcolour-enum\tcolour-desc\tcolour-rgb",
            "2\t0\tRudí\t1\tRed\t#FF0000",
            "2\t1\tTeam 1\t0\tNone\t#808080",
            "2\t2\tModří\t4\tBlue\t#4060FF",
            "2\t3\tNeutrální\t0\tNone\t#808080",
            ";4/event\ttime\ttype\tvaries",
            "4\t0000000\t0100\t* Začátek Mise *",
        ];
        // The head of the file is exact, the records of the entities and events are checked below
        $actual = explode("\r\n", $text);
        foreach ($lines as $index => $line) {
            self::assertSame($line, $actual[$index], 'Line ' . $index);
        }
        self::assertSame(";3/entity-start\ttime\tid\ttype\tdesc\tteam\tlevel\tcategory\tbattlesuit", $actual[count($lines)]);
        self::assertStringContainsString("\r\n3\t0000005\t#ann\tplayer\tAnn\t0\t1\t3\tSuit 1\r\n", $text);
        self::assertStringContainsString("\r\n3\t0000000\t#bob\tplayer\tBob\t2\t0\t0\tSuit 2\r\n", $text);
        self::assertStringContainsString("\r\n3\t0000000\t@7\tstandard-target\tBase\t3\t0\t0\tBase\r\n", $text);
        // The score records come right before their events, with the running total
        self::assertStringContainsString(
            "\r\n5\t0001000\t#ann\t0\t100\t100\r\n5\t0001000\t#bob\t0\t-20\t-20\r\n4\t0001000\t0206\t#ann\t trefil \t#bob\r\n",
            $text,
        );
        // The level in the entity record is the level the player started with
        self::assertStringContainsString("\t#ann\tplayer\tAnn\t0\t1\t3\t", $text);
        // The ends: Bob was eliminated, the mission ends after the entity records of the end time
        $sm5Header = ";7/sm5-stats\tid\tshotsHit\tshotsFired\ttimesZapped\ttimesMissiled\tmissileHits\tnukesDetonated"
            . "\tnukesActivated\tnukeCancels\tmedicHits\townMedicHits\tmedicNukes\tscoutRapid\tlifeBoost\tammoBoost"
            . "\tlivesLeft\tshotsLeft\tpenalties\tshot3Hit\townNukeCancels\tshotOpponent\tshotTeam\tmissiledOpponent"
            . "\tmissiledTeam";
        self::assertStringContainsString("\r\n6\t0060000\t#bob\t04\t-20\r\n{$sm5Header}\r\n{$sm5}\r\n", $text);
        self::assertStringContainsString("\r\n6\t0090000\t#ann\t02\t120\r\n", $text);
        self::assertStringContainsString("\r\n6\t0090000\t@7\t02\t0\r\n4\t0090000\t0101\t* Konec Mise *\r\n", $text);
        self::assertStringEndsWith("0101\t* Konec Mise *\r\n", $text);
    }

    public function test_game_built_from_scratch_parses_back(): void {
        $built = self::buildGame();

        $game = Parser::create()->setSource('built.tdf', self::generator()->generate($built))->parse();

        self::assertSame('Built mission', $game->modeName);
        self::assertSame('2024-03-05 18:30:00', $game->start?->format('Y-m-d H:i:s'));
        self::assertSame('2024-03-05 18:31:30', $game->end?->format('Y-m-d H:i:s'));
        self::assertSame([0, 2], array_keys($game->teams->getAll()));
        self::assertSame('Rudí', $game->teams->get(0)?->name);
        self::assertSame(4, $game->teams->get(2)?->color);
        self::assertSame(120, $game->teams->get(0)?->score);
        $players = self::playersById($game);
        self::assertSame(2, $players['#ann']->level);
        self::assertSame(3, $players['#ann']->category);
        self::assertSame(1, $players['#ann']->hits);
        self::assertSame(1, $players['#bob']->deaths);
        self::assertSame(4, $players['#bob']->endType);
        self::assertSame(60000, $players['#bob']->endTime);
        self::assertSame(1, $players['#bob']->sm5Stats?->timesZapped);
        self::assertSame(100, $game->events[1]->score1);
        self::assertSame(-20, $game->events[1]->score2);
        $target = $game->targets->get(1);
        self::assertNull($target?->team);
        self::assertSame(3, $target?->teamNum, 'The target of the neutral team');
    }
}
