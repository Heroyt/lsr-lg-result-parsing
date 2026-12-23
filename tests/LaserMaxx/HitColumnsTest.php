<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\LaserMaxx;

use Lsr\LaserLiga\PlayerProviderInterface;
use Lsr\Lg\Results\Interface\GameModeProviderInterface;
use Lsr\Lg\Results\Tests\Mocks\LaserMaxx\Hits\Evo5HitsGame;
use Lsr\Lg\Results\Tests\Mocks\LaserMaxx\Hits\Evo5HitsParser;
use Lsr\Lg\Results\Tests\Mocks\LaserMaxx\Hits\Evo6HitsGame;
use Lsr\Lg\Results\Tests\Mocks\LaserMaxx\Hits\Evo6HitsParser;
use Lsr\Lg\Results\Tests\Mocks\LaserMaxx\Hits\HitsPlayer;
use Lsr\Logging\Logger;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Stringable;

foreach (['HitsGameMembers', 'HitsPlayer', 'Evo5HitsGame', 'Evo5HitsParser', 'Evo6HitsGame', 'Evo6HitsParser'] as $mock) {
    require_once __DIR__ . '/../Mocks/LaserMaxx/Hits/' . $mock . '.php';
}
// The ORM writes the configuration cache of the mock player into TMP_DIR
if ( ! defined('TMP_DIR')) {
    define('TMP_DIR', sys_get_temp_dir() . '/lsr-lg-results-tests-' . getmypid() . '/');
}

/**
 * Which column of a HITS row belongs to which vest.
 *
 * The console writes one column for every HITS row. A pack that failed to send its results keeps its PACK row, but has no
 * PACKX row, no HITS row and no column. In the files here vest `s` hit vest `t` exactly `10 s + t` times.
 */
final class HitColumnsTest extends TestCase
{
    private const array VESTS = [1, 2, 3, 4];

    private const string WARNING = 'HITS columns do not match the HITS rows, reading them in the order of the PACK rows';

    /** @var list<string> */
    private array $warnings = [];

    /**
     * @return iterable<string, array{int, list<int>}> system, vests that sent results
     */
    public static function games(): iterable {
        $cases = [
            'all packs' => [1, 2, 3, 4],
            'first vest missing' => [2, 3, 4],
            'vest in the middle missing' => [1, 3, 4],
            'last vest missing' => [1, 2, 3],
            'two vests missing' => [2, 4],
        ];
        foreach ([5, 6] as $system) {
            foreach ($cases as $name => $sent) {
                yield 'EVO-' . $system . ', ' . $name => [$system, $sent];
            }
        }
    }

    /**
     * @param list<int> $sent
     */
    #[DataProvider('games')]
    public function test_every_hit_is_counted_for_the_vest_it_was_scored_on(int $system, array $sent): void {
        $hits = $this->parse($system, $this->file($system, $sent, $this->hitRows($sent)));

        self::assertSame($this->expected($sent), $hits);
        self::assertSame([], $this->warnings);
    }

    /**
     * @return iterable<string, array{int}>
     */
    public static function systems(): iterable {
        yield 'EVO-5' => [5];
        yield 'EVO-6' => [6];
    }

    #[DataProvider('systems')]
    public function test_preliminary_results_without_shots_have_no_hits(int $system): void {
        $rows = array_map(static fn (int $vest): array => [$vest, 0, 0, 0, 0], self::VESTS);

        $hits = $this->parse($system, $this->file($system, self::VESTS, $rows, shots: 0));

        self::assertSame(array_fill_keys(self::VESTS, array_fill_keys(self::VESTS, 0)), $hits);
        self::assertSame([], $this->warnings);
    }

    #[DataProvider('systems')]
    public function test_a_file_without_results_of_any_pack_has_no_hits(int $system): void {
        $hits = $this->parse($system, $this->file($system, [], []));

        self::assertSame(array_fill_keys(self::VESTS, array_fill_keys(self::VESTS, 0)), $hits);
        self::assertSame([], $this->warnings);
    }

    #[DataProvider('systems')]
    public function test_columns_that_do_not_match_the_rows_are_read_by_the_pack_order_with_a_warning(int $system): void {
        // Three rows, but a column for each of the four PACK rows
        $rows = [];
        foreach ([1, 2, 4] as $shooter) {
            $rows[] = [$shooter, ...array_map(static fn (int $target): int => 10 * $shooter + $target, self::VESTS)];
        }

        $hits = $this->parse($system, $this->file($system, [1, 2, 4], $rows));

        self::assertSame([1 => 11, 2 => 12, 3 => 13, 4 => 14], $hits[1]);
        self::assertSame([1 => 41, 2 => 42, 3 => 43, 4 => 44], $hits[4]);
        self::assertSame([self::WARNING], $this->warnings);
    }

    /**
     * HITS rows as the console writes them: a row and a column for every vest that sent its results.
     *
     * @param list<int> $sent
     * @return list<list<int>>
     */
    private function hitRows(array $sent): array {
        return array_map(
            static fn (int $shooter): array => [
                $shooter,
                ...array_map(static fn (int $target): int => $shooter === $target ? 0 : 10 * $shooter + $target, $sent),
            ],
            $sent,
        );
    }

    /**
     * @param list<int> $sent
     * @return array<int, array<int, int>> hits by shooter and target; vests without results hit and were hit 0 times
     */
    private function expected(array $sent): array {
        $expected = [];
        foreach (self::VESTS as $shooter) {
            foreach (self::VESTS as $target) {
                $counted = $shooter !== $target && in_array($shooter, $sent, true) && in_array($target, $sent, true);
                $expected[$shooter][$target] = $counted ? 10 * $shooter + $target : 0;
            }
        }
        return $expected;
    }

    /**
     * A short results file: every vest has a PACK row, the vests that sent results also PACKX.
     *
     * @param list<int> $sent
     * @param list<list<int>> $hitRows
     */
    private function file(int $system, array $sent, array $hitRows, int $shots = 100): string {
        $lines = [
            'SITE{1,0000000,EVO-' . $system . ' MAXX}#',
            'GAME{1,,20250101120000,20250101121500,' . count($sent) . '}#',
        ];
        foreach (self::VESTS as $vest) {
            $lines[] = 'PACK{' . $vest . ',Player ' . $vest . ',0,0,0,0,0' . ($system === 6 ? ',0' : '') . '}#';
        }
        foreach ($sent as $vest) {
            $lines[] = 'PACKX{' . $vest . ',0,' . $shots . ',0,0,0,,0' . ($system === 6 ? ',0' : '') . '}#';
        }
        foreach ($hitRows as $row) {
            $lines[] = 'HITS{' . implode(',', $row) . '}#';
        }
        return implode("\r\n", $lines);
    }

    /**
     * @return array<int, array<int, int>> hits by shooter and target
     */
    private function parse(int $system, string $contents): array {
        $logger = new class (sys_get_temp_dir()) extends Logger {
            /** @var list<string> */
            public array $warnings = [];

            public function log($level, $message, array $context = []): void {
                $this->warnings[] = $message instanceof Stringable ? $message->__toString() : $message;
            }
        };
        $parserClass = $system === 5 ? Evo5HitsParser::class : Evo6HitsParser::class;
        $parser = new $parserClass(
            $this->createStub(PlayerProviderInterface::class),
            $this->createStub(GameModeProviderInterface::class),
            $system === 5 ? Evo5HitsGame::class : Evo6HitsGame::class,
            $logger,
        );
        $players = $parser->setContents($contents)->parse()->players;
        $this->warnings = array_values(array_filter($logger->warnings, static fn (string $w): bool => str_contains($w, 'HITS')));

        $hits = [];
        foreach (self::VESTS as $shooter) {
            $player = $players->get($shooter);
            self::assertInstanceOf(HitsPlayer::class, $player);
            foreach (self::VESTS as $target) {
                $other = $players->get($target);
                self::assertInstanceOf(HitsPlayer::class, $other);
                $hits[$shooter][$target] = $player->getHitsPlayer($other);
            }
        }
        return $hits;
    }
}
