<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\LaserMaxx;

use Lsr\Lg\Results\Interface\Models\GameInterface;
use Lsr\Lg\Results\LaserMaxx\Evo5\ResultsParser;

/**
 * Concrete EVO-5 parser producing {@see Evo5GameMock}.
 *
 * @extends ResultsParser<never, never, array<string, mixed>, Evo5GameMock>
 */
final class Evo5ParserMock extends ResultsParser
{
    protected function processExtensions(GameInterface $game, array $meta): void {
    }
}
