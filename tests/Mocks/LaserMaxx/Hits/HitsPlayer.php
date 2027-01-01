<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\LaserMaxx\Hits;

use Lsr\LaserLiga\PlayerInterface as UserInterface;
use Lsr\Lg\Results\Interface\Models\GameInterface;
use Lsr\Lg\Results\Interface\Models\PlayerInterface;
use Lsr\Lg\Results\Interface\Models\TeamInterface;
use Lsr\Lg\Results\LaserMaxx\Evo5\BonusCounts;
use Lsr\Orm\Model;

/**
 * In-memory LaserMaxx player of both systems that counts its hits by the vest of the target.
 */
final class HitsPlayer extends Model implements PlayerInterface
{
    public const string TABLE = 'mock_hits_players';

    public GameInterface $game;
    public string $name = '';
    public int $score = 0;
    public int $position = 0;
    public int $skill = 0;
    public int $shots = 0;
    public int|string $vest = 0;
    public int $accuracy = 0;
    public int $hits = 0;
    public int $deaths = 0;
    public ?TeamInterface $team = null;
    public ?UserInterface $user = null;
    public ?array $hitPlayers = null;
    public int $teamNum = 0;
    public int $color {
        get => $this->team->color ?? 0;
    }
    public int $miss {
        get => $this->shots - $this->hits;
    }
    public ?PlayerInterface $favouriteTarget = null;
    public ?PlayerInterface $favouriteTargetOf = null;
    public ?float $relativeHits = null;
    public ?float $relativeDeaths = null;

    // LaserMaxx
    public bool $vip = false;
    public bool $birthday = false;
    public string $myLasermaxx = '';
    public BonusCounts $bonus;
    public int $bonuses = 0;
    public int $activity = 0;
    public int $calories = 0;
    public int $shotPoints = 0;
    public int $scoreBonus = 0;
    public int $scoreAccuracy = 0;
    public int $scorePowers = 0;
    public int $scoreMines = 0;
    public int $scoreVip = 0;
    public int $scoreActivity = 0;
    public int $scoreEncouragement = 0;
    public int $scoreKnockout = 0;
    public int $scorePenalty = 0;
    public int $scoreReality = 0;
    public int $penaltyCount = 0;
    public int $ammoRest = 0;
    public int $livesRest = 0;
    public int $minesHits = 0;
    public int $hitsOther = 0;
    public int $hitsOwn = 0;
    public int $deathsOwn = 0;
    public int $deathsOther = 0;

    /** @var array<int|string, int> hits by the target's vest */
    private array $hitsByVest = [];

    public function __construct() {
        parent::__construct();
        $this->bonus = new BonusCounts();
    }

    public function addHits(PlayerInterface $player, int $count = 1): static {
        $this->hitsByVest[$player->vest] = ($this->hitsByVest[$player->vest] ?? 0) + $count;
        return $this;
    }

    public function getHitsPlayer(PlayerInterface $player): int {
        return $this->hitsByVest[$player->vest] ?? 0;
    }

    public function getHitsPlayers(): array {
        return $this->hitsByVest;
    }

    public function loadHits(): array {
        return $this->hitsByVest;
    }

    public function saveHits(): bool {
        return true;
    }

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

    public function calculateSkill(): int {
        return 0;
    }

    public function getKd(): float {
        return 0.0;
    }

    public function getExpectedAverageHitCount(): float {
        return 0.0;
    }

    public function getExpectedAverageTeammateHitCount(): float {
        return 0.0;
    }

    public function getSkillParts(): array {
        return [];
    }

    public function jsonSerialize(): array {
        return $this->hitsByVest;
    }
}
