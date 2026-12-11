<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Laserforce;

require_once __DIR__ . '/../Mocks/Laserforce/bootstrap.php';

use Lsr\Lg\Results\Tests\Mocks\Laserforce\Game;
use Lsr\Lg\Results\Tests\Mocks\Laserforce\GameModeProvider;
use Lsr\Lg\Results\Tests\Mocks\Laserforce\Parser;
use Lsr\Lg\Results\Tests\Mocks\Laserforce\Player;
use PHPUnit\Framework\TestCase;

abstract class LaserforceTestCase extends TestCase
{
    public const string FIXTURES = __DIR__ . '/../fixtures/laserforce';

    protected static function parseFixture(string $name, ?GameModeProvider $modes = null): Game {
        return Parser::create($modes)->setFile(self::FIXTURES . '/' . $name . '.tdf')->parse();
    }

    protected static function parseText(string $text, ?GameModeProvider $modes = null): Game {
        return Parser::create($modes)->setContents($text)->parse();
    }

    protected static function parseBytes(string $bytes): Game {
        return Parser::create()->setSource('game.tdf', $bytes)->parse();
    }

    /**
     * @return array<string, mixed>
     */
    protected static function expected(string $name): array {
        $json = file_get_contents(self::FIXTURES . '/' . $name . '.expected.json');
        self::assertIsString($json);
        $expected = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($expected);
        return $expected;
    }

    /**
     * @return array<string, array{string}>
     */
    public static function fixtures(): array {
        $names = [];
        foreach (glob(self::FIXTURES . '/*.tdf') ?: [] as $file) {
            $name = basename($file, '.tdf');
            $names[$name] = [$name];
        }
        return $names;
    }

    /**
     * Players of a game by their entity id.
     *
     * @return array<string, Player>
     */
    protected static function playersById(Game $game): array {
        $players = [];
        foreach ($game->players as $player) {
            $players[$player->identifier] = $player;
        }
        return $players;
    }
}
