<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\Laserforce;

use Lsr\Lg\Results\Laserforce\LaserForcePlayerInterface;
use Lsr\Lg\Results\Laserforce\TargetHitInterface;
use Lsr\Lg\Results\Laserforce\TargetHitType;
use Lsr\Lg\Results\Laserforce\TargetInterface;

class TargetHit implements TargetHitInterface
{
    public function __construct(
        public LaserForcePlayerInterface $player,
        public TargetInterface $target,
        public int $count = 0,
        public TargetHitType $type = TargetHitType::HIT,
    ) {
    }

    public function save(): bool {
        return true;
    }

    public function getQueryData(): array {
        return [
            'id_player' => $this->player->id,
            'id_target' => $this->target->id,
            'type'      => $this->type->value,
            'count'     => $this->count,
        ];
    }

    public function jsonSerialize(): array {
        return $this->getQueryData();
    }
}
