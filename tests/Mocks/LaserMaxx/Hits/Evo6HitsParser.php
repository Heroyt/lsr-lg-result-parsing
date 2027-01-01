<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\LaserMaxx\Hits;

use Lsr\Lg\Results\Interface\Models\GameInterface;
use Lsr\Lg\Results\LaserMaxx\Evo6\ResultsParser;

final class Evo6HitsParser extends ResultsParser
{
    protected function processExtensions(GameInterface $game, array $meta): void {
    }
}
