<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\Laserforce;

use Lsr\Lg\Results\Interface\Models\GameInterface;
use Lsr\Lg\Results\Laserforce\ResultsParser;

/**
 * Concrete parser over the mock models.
 *
 * @extends ResultsParser<Team, Player, array<string,mixed>, Game>
 * @phpstan-ignore-next-line
 */
final class Parser extends ResultsParser
{
    public static function create(?GameModeProvider $modes = null): self {
        return new self(new PlayerProvider(), $modes ?? new GameModeProvider(), Game::class);
    }

    protected function processExtensions(GameInterface $game, array $meta): void {
    }
}
