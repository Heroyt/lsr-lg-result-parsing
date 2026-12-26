<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\LaserMaxx;

use Lsr\LaserLiga\PlayerProviderInterface;
use Lsr\Lg\Results\Interface\GameModeProviderInterface;
use Lsr\Lg\Results\LaserMaxx\Evo6\ResultsGenerator;
use Lsr\Lg\Results\LaserMaxx\VipSettings;
use Lsr\Lg\Results\LaserMaxx\ZombieSettings;
use Lsr\Lg\Results\Tests\Mocks\LaserMaxx\Evo6GameMock;
use Lsr\Lg\Results\Tests\Mocks\LaserMaxx\Evo6ParserMock;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../Mocks/LaserMaxx/Evo6GameMock.php';
require_once __DIR__ . '/../Mocks/LaserMaxx/Evo6ParserMock.php';

/**
 * EVO-6 names the VIP and zombie modes by the game type, STYLE[5]; the consoles write 0 into VIPSTYLE[0] and
 * VAMPIRESTYLE[0] even for those modes.
 */
final class Evo6SpecialModeTest extends TestCase
{
    /** @return iterable<string, array{int, int, int, bool, bool}> Game type, VIPSTYLE[0], VAMPIRESTYLE[0], VIP, zombies */
    public static function modes(): iterable {
        yield 'team deathmatch' => [1, 0, 0, false, false];
        yield 'zombies solo' => [3, 0, 0, false, true];
        yield 'zombies team' => [4, 0, 0, false, true];
        yield 'VIP' => [5, 0, 0, true, false];
        yield 'switches set by their own lines' => [1, 1, 1, true, true];
    }

    #[DataProvider('modes')]
    public function test_vip_and_zombies_are_on_as_the_file_states(int $gameType, int $vipLine, int $zombieLine, bool $vip, bool $zombies): void {
        $contents = implode("\r\n", [
            'SITE{1,0000000,EVO-6 MAXX}#',
            'GAME{9,,20261208211852,20261208212449,0}#',
            'TIMING{10, 15, 20, 20261208211902,20261208212428,20261208212448}#',
            'STYLE{Mode,,1,15,0,' . $gameType . ',0}#',
            'STYLEX{5,9999,999}#',
            'VIPSTYLE{' . $vipLine . ',1,20,0,1,1,200,0,0,0,1,0,5,0,0,2,0}#',
            'VAMPIRESTYLE{' . $zombieLine . ',0,0,10,9999,2,0}#',
        ]);
        $game = new Evo6ParserMock(
            $this->createStub(PlayerProviderInterface::class),
            $this->createStub(GameModeProviderInterface::class),
            Evo6GameMock::class,
        )->setContents($contents)->parse();
        self::assertInstanceOf(Evo6GameMock::class, $game);

        self::assertSame([$vip, $zombies], [$game->vipSettings->on, $game->zombieSettings->on]);
    }

    public function test_exported_vip_and_zombie_lines_keep_switches_the_game_type_does_not_state(): void {
        $game = new Evo6GameMock();
        $game->vipSettings = new VipSettings(on: true, lives: 3, ammo: 20);
        $game->zombieSettings = new ZombieSettings(on: true, lives: 2, ammo: 30, infectHits: 1);
        $generator = new ResultsGenerator();

        $parsed = new Evo6ParserMock(
            $this->createStub(PlayerProviderInterface::class),
            $this->createStub(GameModeProviderInterface::class),
            Evo6GameMock::class,
        )->setContents($generator->getVipStyle($game) . "\r\n" . $generator->getZombieStyle($game))->parse();
        self::assertInstanceOf(Evo6GameMock::class, $parsed);

        self::assertSame(
            [true, 3, 20, true, 2, 30],
            [
                $parsed->vipSettings->on,
                $parsed->vipSettings->lives,
                $parsed->vipSettings->ammo,
                $parsed->zombieSettings->on,
                $parsed->zombieSettings->lives,
                $parsed->zombieSettings->ammo,
            ],
        );
    }
}
