<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\Laserforce;

use Lsr\Lg\Results\Interface\Models\PlayerHitInterface;
use Lsr\Lg\Results\Interface\Models\PlayerInterface;

class PlayerHit implements PlayerHitInterface
{
    public function __construct(
        public PlayerInterface $playerShot,
        public PlayerInterface $playerTarget,
        public int $count = 0,
    ) {
    }

    public function save(): bool {
        return true;
    }

    public function getQueryData(): array {
        return [
            'id_player' => $this->playerShot->id,
            'id_target' => $this->playerTarget->id,
            'count'     => $this->count,
        ];
    }

    public function jsonSerialize(): array {
        return $this->getQueryData();
    }
}
