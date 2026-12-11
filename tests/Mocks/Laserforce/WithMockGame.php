<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\Laserforce;

use Lsr\Lg\Results\Interface\Models\GameInterface;

/**
 * Game reference of the mock models.
 */
trait WithMockGame
{
    public GameInterface $game;

    public function loadGame(): GameInterface {
        return $this->game;
    }

    public function setGame(GameInterface $game): static {
        $this->game = $game;
        return $this;
    }

    public function saveGame(): bool {
        return true;
    }
}
