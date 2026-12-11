<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\Laserforce;

use Lsr\Lg\Results\Interface\Models\PlayerInterface;
use Lsr\Lg\Results\Interface\Models\TeamInterface;
use Lsr\Lg\Results\Laserforce\EventInterface;
use Lsr\Lg\Results\Laserforce\EventType;
use Lsr\Lg\Results\Laserforce\TargetInterface;
use Lsr\Orm\Model;

/**
 * @phpstan-ignore-next-line
 */
class Event extends Model implements EventInterface
{
    use WithMockGame;

    public const string TABLE = 'mock_laserforce_events';

    public int $time = 0;
    public string $typeId = '';
    public ?EventType $type = null;
    public ?int $score1 = null;
    public ?int $score2 = null;
    public null|PlayerInterface|TargetInterface $actor1 = null;
    public null|PlayerInterface|TargetInterface $actor2 = null;
    public ?TeamInterface $team = null;
    /** @var list<string> */
    public array $arguments = [];

    public function jsonSerialize(): array {
        return ['time' => $this->time, 'type' => $this->typeId, 'arguments' => $this->arguments];
    }
}
