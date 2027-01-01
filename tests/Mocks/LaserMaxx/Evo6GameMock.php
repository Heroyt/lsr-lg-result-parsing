<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\LaserMaxx;

use BadMethodCallException;
use DateTimeInterface;
use Dibi\Row;
use Lsr\Lg\Results\Enums\GameModeType;
use Lsr\Lg\Results\Interface\Models\GameGroupInterface;
use Lsr\Lg\Results\Interface\Models\GameModeInterface;
use Lsr\Lg\Results\Interface\Models\MusicModeInterface;
use Lsr\Lg\Results\Interface\Models\PlayerInterface;
use Lsr\Lg\Results\Interface\Models\TeamInterface;
use Lsr\Lg\Results\LaserMaxx\Evo6\Evo6GameInterface;
use Lsr\Lg\Results\LaserMaxx\Evo6\Evo6PlayerInterface;
use Lsr\Lg\Results\LaserMaxx\Evo6\Evo6TeamInterface;
use Lsr\Lg\Results\LaserMaxx\Evo6\GameStyleType;
use Lsr\Lg\Results\LaserMaxx\Evo6\HitGainSettings;
use Lsr\Lg\Results\LaserMaxx\Evo6\RespawnSettings;
use Lsr\Lg\Results\LaserMaxx\Evo6\Scoring;
use Lsr\Lg\Results\LaserMaxx\Evo6\TriggerSpeed;
use Lsr\Lg\Results\LaserMaxx\VipSettings;
use Lsr\Lg\Results\LaserMaxx\ZombieSettings;
use Lsr\Lg\Results\PlayerCollection;
use Lsr\Lg\Results\TeamCollection;
use Lsr\Lg\Results\Timing;
use Lsr\Orm\ModelQuery;

/**
 * Minimal in-memory EVO-6 game: plain public properties and no persistence.
 *
 * Players and teams are not supported, only game-level settings are.
 *
 * @implements Evo6GameInterface<Evo6TeamInterface, Evo6PlayerInterface, array<string, mixed>>
 */
final class Evo6GameMock implements Evo6GameInterface
{
    public ?int $id = null;
    public ?string $resultsFile = null;
    public string $modeName = '';
    public ?DateTimeInterface $fileTime = null;
    public ?DateTimeInterface $start = null;
    public ?DateTimeInterface $importTime = null;
    public ?DateTimeInterface $end = null;
    public ?Timing $timing = null;
    public string $code = '';
    public ?GameModeInterface $mode = null;
    public GameModeType $gameType = GameModeType::SOLO;
    public ?MusicModeInterface $music = null;
    public ?GameGroupInterface $group = null;

    public int $fileNumber = 0;
    public int $lives = 0;
    public int $ammo = 0;
    public int $respawn = 0;
    public int $reloadClips = 0;
    public bool $allowFriendlyFire = false;
    public bool $antiStalking = false;
    public bool $blastShots = false;
    public bool $switchOn = false;
    public int $switchLives = 0;
    public ZombieSettings $zombieSettings;
    public VipSettings $vipSettings;
    public ?DateTimeInterface $playEnd = null;
    public ?DateTimeInterface $realEnd = null;
    public Scoring $scoring;
    public TriggerSpeed $triggerSpeed = TriggerSpeed::FAST;
    public GameStyleType $gameStyleType = GameStyleType::TEAM;
    public HitGainSettings $hitGainSettings;
    public RespawnSettings $respawnSettings;

    public int $playerCount = 0;
    public string $playerClass = PlayerInterface::class;
    public PlayerCollection $players;
    public PlayerCollection $playersSorted;
    public int $teamCount = 0;
    public string $teamClass = TeamInterface::class;
    public TeamCollection $teams;
    public TeamCollection $teamsSorted;

    /** @var array<string, mixed> */
    private array $meta = [];

    public function __construct() {
        $this->scoring = new Scoring();
        $this->players = new PlayerCollection();
        $this->playersSorted = new PlayerCollection();
        $this->teams = new TeamCollection();
        $this->teamsSorted = new TeamCollection();
    }

    public function isFinished(): bool {
        return $this->end !== null;
    }

    public function isEnded(): bool {
        return $this->isFinished();
    }

    public function isStarted(): bool {
        return $this->start !== null;
    }

    public function setMetaValue(string $key, mixed $value): static {
        $this->meta[$key] = $value;
        return $this;
    }

    public function getMeta(): array {
        return $this->meta;
    }

    public function setMeta(array $meta): static {
        $this->meta = $meta;
        return $this;
    }

    public function loadPlayers(): PlayerCollection {
        return $this->players;
    }

    public function getMinScore(): int {
        return 0;
    }

    public function getMaxScore(): int {
        return 0;
    }

    public function addPlayer(PlayerInterface ...$players): static {
        throw new BadMethodCallException('Players are not supported by the mock.');
    }

    public function savePlayers(): bool {
        return true;
    }

    public function loadTeams(): TeamCollection {
        return $this->teams;
    }

    public function addTeam(TeamInterface ...$teams): static {
        throw new BadMethodCallException('Teams are not supported by the mock.');
    }

    public function saveTeams(): bool {
        return true;
    }

    public static function get(int $id, ?Row $row = null): static {
        throw new BadMethodCallException('Persistence is not supported by the mock.');
    }

    public static function getAll(): array {
        return [];
    }

    public static function exists(int $id): bool {
        return false;
    }

    public static function query(): ModelQuery {
        throw new BadMethodCallException('Persistence is not supported by the mock.');
    }

    public function save(): bool {
        return true;
    }

    public function jsonSerialize(): array {
        return [];
    }
}
