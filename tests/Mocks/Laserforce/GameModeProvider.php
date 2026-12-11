<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\Laserforce;

use Lsr\Lg\Results\Enums\GameModeType;
use Lsr\Lg\Results\Interface\GameModeProviderInterface;
use Lsr\Lg\Results\Interface\Models\GameModeInterface;

/**
 * Game mode provider that finds no mode and remembers what was asked.
 */
class GameModeProvider implements GameModeProviderInterface
{
    /** @var list<array{name:string,type:GameModeType,system:string}> */
    public array $requests = [];

    public function find(string $name, GameModeType $type = GameModeType::TEAM, string $system = ''): ?GameModeInterface {
        $this->requests[] = ['name' => $name, 'type' => $type, 'system' => $system];
        return null;
    }
}
