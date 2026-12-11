<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\Laserforce;

use Lsr\Lg\Results\Interface\Models\TeamInterface;
use Lsr\Lg\Results\Laserforce\TargetInterface;
use Lsr\Orm\Model;

/**
 * @phpstan-ignore-next-line
 */
class Target extends Model implements TargetInterface
{
    use WithMockGame;

    public const string TABLE = 'mock_laserforce_targets';

    public string $identifier = '';
    public string $name = '';
    public ?TeamInterface $team = null;
    public int $teamNum = -1;

    public function jsonSerialize(): array {
        return ['identifier' => $this->identifier, 'name' => $this->name];
    }
}
