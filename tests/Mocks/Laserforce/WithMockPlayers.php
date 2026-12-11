<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\Laserforce;

use Lsr\Lg\Results\Interface\Models\PlayerInterface;
use Lsr\Lg\Results\PlayerCollection;
use Lsr\Orm\Model;

/**
 * Player collection of the mock models.
 */
trait WithMockPlayers
{
    public int $playerCount = 0;

    public string $playerClass {
        get => Player::class;
    }

    /** @var PlayerCollection<PlayerInterface&Model> */
    public PlayerCollection $players;

    /** @var PlayerCollection<PlayerInterface&Model> */
    public PlayerCollection $playersSorted;

    /**
     * @return PlayerCollection<PlayerInterface&Model>
     */
    public function loadPlayers(): PlayerCollection {
        return $this->players;
    }

    public function getMinScore(): int {
        $scores = array_map(static fn (PlayerInterface $player) => $player->score, $this->players->getAll());
        return $scores === [] ? 0 : min($scores);
    }

    public function getMaxScore(): int {
        $scores = array_map(static fn (PlayerInterface $player) => $player->score, $this->players->getAll());
        return $scores === [] ? 0 : max($scores);
    }

    public function addPlayer(PlayerInterface ...$players): static {
        foreach ($players as $player) {
            assert($player instanceof Model);
            $this->players->set($player, count($this->players) + 1);
        }
        return $this;
    }

    public function savePlayers(): bool {
        return true;
    }
}
