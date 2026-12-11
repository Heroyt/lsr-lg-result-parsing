<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\LaserMaxx;

use DateTimeImmutable;
use Lsr\LaserLiga\PlayerProviderInterface;
use Lsr\Lg\Results\Interface\GameModeProviderInterface;
use Lsr\Lg\Results\LaserMaxx\Evo5\ResultsGenerator;
use Lsr\Lg\Results\Tests\Mocks\LaserMaxx\Evo5GameMock;
use Lsr\Lg\Results\Tests\Mocks\LaserMaxx\Evo5ParserMock;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Mocks/LaserMaxx/Evo5GameMock.php';
require_once __DIR__ . '/../Mocks/LaserMaxx/Evo5ParserMock.php';

final class Evo5ScoringTest extends TestCase
{
    /**
     * Vendor order of SCORING[6..9]: machine gun (blast), invisibility (stealth), shield, agent (spy).
     */
    private const string SCORING_LINE = 'SCORING{-50,100,-10,-25,-50,-1,10,20,75,120,5000,0,0,0,0,0}#';

    public function test_shield_and_agent_scores_are_read_from_their_vendor_positions(): void {
        $game = $this->parse(self::SCORING_LINE);

        self::assertSame(75, $game->scoring->shield, 'SCORING[8] is the shield power score');
        self::assertSame(120, $game->scoring->agent, 'SCORING[9] is the agent (spy) power score');
        self::assertSame(10, $game->scoring->machineGun);
        self::assertSame(20, $game->scoring->invisibility);
        self::assertSame(-50, $game->scoring->deathOther);
        self::assertSame(100, $game->scoring->hitOther);
        self::assertSame(-10, $game->scoring->deathOwn);
        self::assertSame(-25, $game->scoring->hitOwn);
        self::assertSame(-50, $game->scoring->hitPod);
        self::assertSame(-1, $game->scoring->shot);
        self::assertSame(5000, $game->scoring->highscore);
    }

    public function test_generated_results_keep_shield_and_agent_scores_when_parsed_again(): void {
        $source = $this->parse(self::SCORING_LINE);
        $source->start = new DateTimeImmutable('2025-02-08 21:18:52');
        $source->end = new DateTimeImmutable('2025-02-08 21:24:49');

        $generated = new ResultsGenerator()->getHeader($source);

        self::assertStringContainsString('SCORING{-50,100,-10,-25,-50,-1,10,20,75,120,', $generated);
        $parsed = new Evo5ParserMock(
            $this->createStub(PlayerProviderInterface::class),
            $this->createStub(GameModeProviderInterface::class),
            Evo5GameMock::class,
        )->setContents($generated)->parse();
        self::assertSame(75, $parsed->scoring->shield);
        self::assertSame(120, $parsed->scoring->agent);
    }

    private function parse(string $scoringLine): Evo5GameMock {
        $contents = implode("\r\n", [
            'SITE{1,0504011,EVO-5 MAXX}#',
            'GAME{9,,20250208211852,20250208212449,0}#',
            'TIMING{10, 15, 20, 20250208211902,20250208212428,20250208212448}#',
            'STYLE{Team play,,1,15,0}#',
            'STYLEX{5,9999,999,0,0}#',
            'STYLEFLAGS{0,0,1,1,0,0,0,0,0,1,0,1,0,1,1,1,1,1,0,0,0,1,0,0,1,0,0}#',
            $scoringLine,
            'GROUP{,}#',
        ]);
        $parser = new Evo5ParserMock(
            $this->createStub(PlayerProviderInterface::class),
            $this->createStub(GameModeProviderInterface::class),
            Evo5GameMock::class,
        );

        $game = $parser->setContents($contents)->parse();
        self::assertInstanceOf(Evo5GameMock::class, $game);
        return $game;
    }
}
