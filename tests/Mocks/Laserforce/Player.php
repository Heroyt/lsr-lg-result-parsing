<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\Laserforce;

use Lsr\LaserLiga\PlayerInterface as UserInterface;
use Lsr\Lg\Results\Interface\Models\PlayerHitInterface;
use Lsr\Lg\Results\Interface\Models\PlayerInterface;
use Lsr\Lg\Results\Interface\Models\TeamInterface;
use Lsr\Lg\Results\Laserforce\EventInterface;
use Lsr\Lg\Results\Laserforce\LaserBallCounts;
use Lsr\Lg\Results\Laserforce\LaserForceDetailedPlayerInterface;
use Lsr\Lg\Results\Laserforce\PlayerRole;
use Lsr\Lg\Results\Laserforce\PowerCount;
use Lsr\Lg\Results\Laserforce\Sm5Stats;
use Lsr\Lg\Results\Laserforce\TargetHitType;
use Lsr\Lg\Results\Laserforce\TargetInterface;
use Lsr\Orm\Model;

/**
 * @phpstan-ignore-next-line
 */
class Player extends Model implements LaserForceDetailedPlayerInterface
{
    use WithMockGame;

    public const string TABLE = 'mock_laserforce_players';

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
    /** @var PlayerHitInterface<static>[]|null */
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

    public string $identifier = '';
    public int $level = 0;
    public int $category = 0;
    public PlayerRole $role = PlayerRole::PLAYER;
    public int $hitsOther = 0;
    public int $hitsOwn = 0;
    public int $deathsOwn = 0;
    public int $deathsOther = 0;
    public int $rocketTargetCount = 0;
    public int $rocketMissCount = 0;
    public int $rocketCount = 0;
    public int $rocketDeathCount = 0;
    public int $punishCount = 0;
    public int $addedLives = 0;
    public int $addedAmmo = 0;
    public int $addedTeamLives = 0;
    public int $addedTeamAmmo = 0;
    public int $livesAddedTo = 0;
    public int $ammoAddedTo = 0;
    public int $beaconCount = 0;
    public int $targetHitsCount = 0;
    public int $targetsDestroyedCount = 0;
    public PowerCount $powers;
    public LaserBallCounts $laserBall;
    /** @var EventInterface<*>[] */
    public array $events = [];
    /** @var array{hits:array<string,TargetHit>,destroyed:array<string,TargetHit>} */
    public array $targetHits = ['hits' => [], 'destroyed' => []];

    public string $battlesuit = '';
    public int $startTime = 0;
    public ?int $endTime = null;
    public ?int $endType = null;
    public ?Sm5Stats $sm5Stats = null;

    public function __construct() {
        parent::__construct();
        $this->powers = new PowerCount();
        $this->laserBall = new LaserBallCounts();
    }

    public function saveHits(): bool {
        return true;
    }

    public function loadHits(): array {
        return $this->getHitsPlayers();
    }

    public function getHitsPlayers(): array {
        return $this->hitPlayers ?? [];
    }

    public function addHits(PlayerInterface $player, int $count = 1): static {
        $key = spl_object_id($player);
        $hit = $this->hitPlayers[$key] ?? null;
        if ($hit === null) {
            $this->hitPlayers[$key] = new PlayerHit($this, $player, $count);
        } else {
            $hit->count += $count;
        }
        return $this;
    }

    public function getHitsPlayer(PlayerInterface $player): int {
        return ($this->hitPlayers[spl_object_id($player)] ?? null)?->count ?? 0;
    }

    public function calculateSkill(): int {
        return 0;
    }

    public function getKd(): float {
        return $this->deaths === 0 ? (float)$this->hits : $this->hits / $this->deaths;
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

    public function addEvent(EventInterface $event): static {
        $this->events[] = $event;
        return $this;
    }

    public function addTargetHits(TargetInterface $target, int $count = 1): static {
        return $this->addTargetHit(TargetHitType::HIT, $target, $count);
    }

    public function addTargetDestroyed(TargetInterface $target, int $count = 1): static {
        return $this->addTargetHit(TargetHitType::DESTROYED, $target, $count);
    }

    private function addTargetHit(TargetHitType $type, TargetInterface $target, int $count): static {
        $key = $type === TargetHitType::HIT ? 'hits' : 'destroyed';
        if (isset($this->targetHits[$key][$target->identifier])) {
            $this->targetHits[$key][$target->identifier]->count += $count;
        } else {
            $this->targetHits[$key][$target->identifier] = new TargetHit($this, $target, $count, $type);
        }
        return $this;
    }

    public function jsonSerialize(): array {
        return ['identifier' => $this->identifier, 'name' => $this->name, 'score' => $this->score];
    }
}
