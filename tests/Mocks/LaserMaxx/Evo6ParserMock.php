<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\LaserMaxx;

use Lsr\Lg\Results\Interface\Models\GameInterface;
use Lsr\Lg\Results\LaserMaxx\Evo6\ResultsParser;

/**
 * Concrete EVO-6 parser producing {@see Evo6GameMock}.
 *
 * @extends ResultsParser<never, never, array<string, mixed>, Evo6GameMock>
 */
final class Evo6ParserMock extends ResultsParser
{
    protected function processExtensions(GameInterface $game, array $meta): void {
    }
}
