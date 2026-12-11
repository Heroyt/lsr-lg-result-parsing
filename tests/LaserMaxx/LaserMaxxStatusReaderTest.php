<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\LaserMaxx;

use Lsr\Lg\Results\Enums\GameStatusState;
use Lsr\Lg\Results\LaserMaxx\Evo5\ResultsParser as Evo5Parser;
use Lsr\Lg\Results\LaserMaxx\Evo6\ResultsParser as Evo6Parser;
use Lsr\Lg\Results\LaserMaxx\LaserMaxxStatusReader;
use PHPUnit\Framework\TestCase;

final class LaserMaxxStatusReaderTest extends TestCase
{
    private const string EMPTY = '20000101000000';

    /** @var string[] */
    private array $tempFiles = [];

    protected function tearDown(): void {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
        $this->tempFiles = [];
    }

    public function test_finished_game_exposes_all_times(): void {
        $status = LaserMaxxStatusReader::read(
            Evo6Parser::class,
            '0009.game',
            $this->content(
                'EVO-6 MAXX',
                'GAME{9,,20250208211852,20250208212449,4}#',
                'TIMING{10, 15, 20, 20250208211902,20250208212428,20250208212448}#',
            ),
        );

        self::assertSame('evo6', $status->system);
        self::assertSame(GameStatusState::FINISHED, $status->state);
        self::assertSame(9, $status->fileNumber);
        self::assertSame(4, $status->playerCount);
        self::assertSame('2025-02-08 21:18:52', $status->loadedAt?->format('Y-m-d H:i:s'));
        self::assertSame('2025-02-08 21:24:49', $status->importedAt?->format('Y-m-d H:i:s'));
        self::assertSame('2025-02-08 21:19:02', $status->playStartedAt?->format('Y-m-d H:i:s'));
        self::assertSame('2025-02-08 21:24:28', $status->playEndedAt?->format('Y-m-d H:i:s'));
        self::assertSame('2025-02-08 21:24:48', $status->realEndedAt?->format('Y-m-d H:i:s'));
    }

    public function test_game_that_ended_without_downloaded_results_is_finished(): void {
        $status = LaserMaxxStatusReader::read(
            Evo5Parser::class,
            '0012.game',
            $this->content(
                'EVO-5 MAXX',
                'GAME{12,,20250208211852,' . self::EMPTY . ',3}#',
                'TIMING{10, 15, 5, 20250208211902,20250208213402}#',
            ),
        );

        self::assertSame('evo5', $status->system);
        self::assertSame(GameStatusState::FINISHED, $status->state);
        self::assertNull($status->importedAt);
        self::assertNull($status->realEndedAt, 'The 5 argument TIMING has no real end');
        self::assertNotNull($status->playEndedAt);
    }

    public function test_armed_game_is_loaded(): void {
        $status = LaserMaxxStatusReader::read(
            Evo6Parser::class,
            '0012.game',
            $this->content(
                'EVO-6 MAXX',
                'GAME{12,,20250208214146,' . self::EMPTY . ',3}#',
                'TIMING{10, 15, 5, ' . self::EMPTY . ',' . self::EMPTY . ',' . self::EMPTY . '}#',
            ),
        );

        self::assertSame(GameStatusState::LOADED, $status->state);
        self::assertSame(12, $status->fileNumber);
        self::assertSame(3, $status->playerCount);
        self::assertNotNull($status->loadedAt);
        self::assertNull($status->importedAt);
        self::assertNull($status->playStartedAt);
        self::assertNull($status->playEndedAt);
        self::assertNull($status->realEndedAt);
    }

    public function test_game_in_play_is_started(): void {
        $status = LaserMaxxStatusReader::read(
            Evo5Parser::class,
            '0012.game',
            $this->content(
                'EVO-5 MAXX',
                'GAME{12,,20250208214146,' . self::EMPTY . ',3}#',
                'TIMING{10, 15, 5, 20250208214156,' . self::EMPTY . ',' . self::EMPTY . '}#',
            ),
        );

        self::assertSame(GameStatusState::STARTED, $status->state);
        self::assertSame('2025-02-08 21:41:56', $status->playStartedAt?->format('Y-m-d H:i:s'));
        self::assertNull($status->playEndedAt);
    }

    public function test_unrecognized_contents_are_unknown(): void {
        $evo6 = $this->content('EVO-6 MAXX', 'GAME{12,,20250208214146,' . self::EMPTY . ',3}#');

        foreach ([
            'garbage'                   => LaserMaxxStatusReader::read(Evo5Parser::class, 'x.game', "\x00\xFFnot a game file"),
            'results of another system' => LaserMaxxStatusReader::read(Evo5Parser::class, 'x.game', $evo6),
            'no status lines'           => LaserMaxxStatusReader::read(
                Evo5Parser::class,
                'x.game',
                'SITE{1,0504011,EVO-5 MAXX}#',
            ),
            'empty contents'            => LaserMaxxStatusReader::read(Evo5Parser::class, 'x.game', ''),
            'missing file'              => LaserMaxxStatusReader::read(
                Evo5Parser::class,
                __DIR__ . '/does-not-exist.game',
            ),
        ] as $case => $status) {
            self::assertSame(GameStatusState::UNKNOWN, $status->state, $case);
            self::assertSame('evo5', $status->system, $case);
            self::assertNull($status->fileNumber, $case);
            self::assertNull($status->loadedAt, $case);
        }
    }

    public function test_malformed_status_lines_are_ignored(): void {
        $status = LaserMaxxStatusReader::read(
            Evo5Parser::class,
            '0012.game',
            $this->content(
                'EVO-5 MAXX',
                'GAME{12,,20250208214146}#',
                'TIMING{10, 15}#',
            ),
        );

        self::assertSame(GameStatusState::UNKNOWN, $status->state);
        self::assertNull($status->fileNumber);
    }

    public function test_reads_status_from_file_when_contents_are_not_given(): void {
        $file = $this->tempFile(
            $this->content(
                'EVO-6 MAXX',
                'GAME{9,,20250208211852,20250208212449,4}#',
                'TIMING{10, 15, 20, 20250208211902,20250208212428,20250208212448}#',
            ),
        );

        $status = LaserMaxxStatusReader::read(Evo6Parser::class, $file);

        self::assertSame(GameStatusState::FINISHED, $status->state);
        self::assertSame(9, $status->fileNumber);
    }

    public function test_only_the_first_16_kib_of_a_file_are_read(): void {
        $head = $this->content(
            'EVO-5 MAXX',
            'GAME{9,,20250208211852,' . self::EMPTY . ',4}#',
        );
        $padding = str_repeat("PACK{1,Player,0,0,0,0,0}#\n", 800);
        $timing = 'TIMING{10, 15, 20, 20250208211902,20250208212428,20250208212448}#';

        // The running game's file ends in the middle of a line: the status is still read
        $file = $this->tempFile($head . "\n" . $timing . "\n" . $padding . 'PACKX{1,12');
        self::assertSame(GameStatusState::FINISHED, LaserMaxxStatusReader::read(Evo5Parser::class, $file)->state);

        // TIMING behind the 16 KiB limit is not seen
        $file = $this->tempFile($head . "\n" . $padding . $timing . "\n");
        $status = LaserMaxxStatusReader::read(Evo5Parser::class, $file);
        self::assertSame(GameStatusState::LOADED, $status->state);
        self::assertNull($status->playEndedAt);
    }

    private function content(string $system, string ...$lines): string {
        return implode("\r\n", ['SITE{1,0504011,' . $system . '}#', ...$lines]);
    }

    private function tempFile(string $contents): string {
        $file = tempnam(sys_get_temp_dir(), 'lmx-status-');
        self::assertIsString($file);
        file_put_contents($file, $contents);
        $this->tempFiles[] = $file;
        return $file;
    }
}
