<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests;

use Lsr\Lg\Results\LaserMaxx\Evo5\ResultsParser as Evo5Parser;
use Lsr\Lg\Results\LaserMaxx\Evo6\ResultsParser as Evo6Parser;
use PHPUnit\Framework\TestCase;

final class ResultsParserDetectionTest extends TestCase
{
    public function test_content_detection_distinguishes_generations_without_reading_display_path(): void {
        $evo5 = 'SITE{Arena EVO-5 MAXX}#';
        $evo6 = 'SITE{Arena EVO-6 MAXX}#';
        $displayPath = __DIR__ . '/not-a-file.txt';

        self::assertTrue(Evo5Parser::checkFile($displayPath, $evo5));
        self::assertFalse(Evo6Parser::checkFile($displayPath, $evo5));
        self::assertTrue(Evo6Parser::checkFile($displayPath, $evo6));
        self::assertFalse(Evo5Parser::checkFile($displayPath, $evo6));
    }

    public function test_missing_site_marker_and_empty_source_are_not_recognized(): void {
        self::assertFalse(Evo5Parser::checkFile(contents: 'EVO-5 MAXX'));
        self::assertFalse(Evo6Parser::checkFile(contents: 'EVO-6 MAXX'));
        self::assertFalse(Evo5Parser::checkFile());
        self::assertFalse(Evo6Parser::checkFile());
    }
}
