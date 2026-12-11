<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Laserforce;

require_once __DIR__ . '/../Mocks/Laserforce/bootstrap.php';

use Lsr\Lg\Results\Exception\ResultsParseException;
use Lsr\Lg\Results\Laserforce\Tdf;
use Lsr\Lg\Results\ResultsParser;
use Lsr\Lg\Results\Tests\Mocks\Laserforce\Parser;
use PHPUnit\Framework\Attributes\DataProvider;

final class ResultsParserDetectionTest extends LaserforceTestCase
{
    public function test_vendor_files_are_detected_by_content(): void {
        $bytes = TdfBuilder::mission()->bytes();

        self::assertStringStartsWith("\xFF\xFE", $bytes);
        self::assertTrue(Parser::checkFile('', $bytes));
        // The display path is not read when the contents are given
        self::assertTrue(Parser::checkFile(__DIR__ . '/not-a-file.txt', $bytes));
    }

    public function test_files_are_detected_by_their_first_bytes(): void {
        self::assertTrue(Parser::checkFile(self::FIXTURES . '/zombie.tdf'));
    }

    public function test_only_tdf_files_are_read_for_detection(): void {
        $copy = tempnam(sys_get_temp_dir(), 'tdf');
        self::assertIsString($copy);
        try {
            file_put_contents($copy, TdfBuilder::mission()->bytes());
            self::assertFalse(Parser::checkFile($copy), 'No .tdf extension');
            self::assertTrue(Parser::checkFile($copy, (string)file_get_contents($copy)));
        } finally {
            unlink($copy);
        }
        self::assertFalse(Parser::checkFile(self::FIXTURES . '/missing.tdf'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function notTdf(): array {
        return [
            'LaserMaxx Evo5'       => ['SITE{Arena EVO-5 MAXX}#'],
            'LaserMaxx Evo6'       => ["SITE{Arena EVO-6 MAXX}#\nGAME{1,,20220101000000,20220101000000,0}#"],
            'UTF-16 text'          => ["\xFF\xFE" . mb_convert_encoding("Hello world, this is not a game\r\n", 'UTF-16LE', 'UTF-8')],
            'marker not at start'  => ["\r\n;0/info\tfile-version\tprogram-version\tcentre\r\n"],
            'other first record'   => [";1/mission\ttype\tdesc\tstart\tduration\tpenalty\r\n"],
            'only the BOM'         => ["\xFF\xFE"],
            'empty'                => [''],
        ];
    }

    #[DataProvider('notTdf')]
    public function test_other_files_are_not_recognized(string $contents): void {
        self::assertFalse(Parser::checkFile('game.tdf', $contents));
    }

    public function test_nothing_to_check(): void {
        self::assertFalse(Parser::checkFile());
    }

    public function test_plain_utf8_and_utf16_big_endian_are_accepted(): void {
        $text = TdfBuilder::mission()->text();

        self::assertTrue(Parser::checkFile('', $text));
        self::assertTrue(Parser::checkFile('', "\xEF\xBB\xBF" . $text));
        self::assertTrue(Parser::checkFile('', "\xFE\xFF" . mb_convert_encoding($text, 'UTF-16BE', 'UTF-8')));
    }

    public function test_encoding_round_trip(): void {
        $text = "Čeněk Řehoř Šárka ★\r\n";

        self::assertSame($text, Tdf::decode(Tdf::encode($text)));
    }

    public function test_file_glob(): void {
        self::assertSame('*.tdf', Parser::getFileGlob());
    }

    public function test_generic_parser_finds_the_laser_force_parser(): void {
        $generic = new ResultsParser(['laserforce' => Parser::create()]);
        $generic->setFile(self::FIXTURES . '/laserball-classic.tdf');

        $game = $generic->parse();

        self::assertSame('LaserBall Classic', $game->modeName);
        self::assertSame(4, $game->playerCount);
    }

    public function test_generic_parser_with_contents(): void {
        $generic = new ResultsParser(['laserforce' => Parser::create()]);
        $generic->setSource(
            'My game.tdf',
            TdfBuilder::mission('Solo mission')->team(0, 'Players', 11, 'Fire')->neutralTeam(1)->bytes(),
        );

        self::assertSame('Solo mission', $generic->parse()->modeName);
    }

    public function test_unrecognized_file_is_an_error(): void {
        $generic = new ResultsParser(['laserforce' => Parser::create()]);
        $generic->setContents('SITE{Arena EVO-6 MAXX}#');

        $this->expectException(ResultsParseException::class);
        $generic->parse();
    }
}
