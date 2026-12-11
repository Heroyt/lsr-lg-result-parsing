<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\Laserforce;

use DateTimeInterface;
use Lsr\Lg\Results\Enums\GameModeType;
use Lsr\Lg\Results\Interface\Models\GameGroupInterface;
use Lsr\Lg\Results\Interface\Models\GameModeInterface;
use Lsr\Lg\Results\Interface\Models\MusicModeInterface;
use Lsr\Lg\Results\Interface\Models\TeamInterface;
use Lsr\Lg\Results\Laserforce\EventInterface;
use Lsr\Lg\Results\Laserforce\LaserForceGameInterface;
use Lsr\Lg\Results\Laserforce\TargetCollection;
use Lsr\Lg\Results\Laserforce\TargetInterface;
use Lsr\Lg\Results\PlayerCollection;
use Lsr\Lg\Results\TeamCollection;
use Lsr\Lg\Results\Timing;
use Lsr\Orm\Model;

/**
 * Minimal in-memory implementation of the LaserForce game model used to test the parser.
 *
 * @phpstan-ignore-next-line
 */
class Game extends Model implements LaserForceGameInterface
{
    use WithMockPlayers;

    public const string TABLE = 'mock_laserforce_games';

    public ?string $resultsFile = null;
    public string $modeName = '';
    public ?DateTimeInterface $fileTime = null;
    public ?DateTimeInterface $start = null;
    public ?DateTimeInterface $importTime = null;
    public ?DateTimeInterface $end = null;
    public ?Timing $timing = null;
    public string $code = '';
    public ?GameModeInterface $mode = null;
    public GameModeType $gameType = GameModeType::TEAM;
    public ?MusicModeInterface $music = null;
    public ?GameGroupInterface $group = null;

    public int $teamCount {
        get => count($this->teams);
    }

    public string $teamClass {
        get => Team::class;
    }

    public TeamCollection $teams;
    public TeamCollection $teamsSorted;

    public string $targetClass {
        get => Target::class;
    }

    public string $eventClass {
        get => Event::class;
    }

    public int $rounds = 0;
    public int $normalTeamCount = 0;
    public TargetCollection $targets;

    /** @var EventInterface<*>[] */
    public array $events = [];

    /** @var array<string,mixed> */
    private array $meta = [];

    public function __construct() {
        parent::__construct();
        $this->players = new PlayerCollection();
        $this->playersSorted = new PlayerCollection();
        $this->teams = new TeamCollection();
        $this->teamsSorted = new TeamCollection();
        $this->targets = new TargetCollection();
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

    public function loadTeams(): TeamCollection {
        return $this->teams;
    }

    public function addTeam(TeamInterface ...$teams): static {
        foreach ($teams as $team) {
            assert($team instanceof Model);
            $this->teams->set($team, count($this->teams) + 1);
        }
        return $this;
    }

    public function saveTeams(): bool {
        return true;
    }

    public function addEvent(EventInterface $event): static {
        $this->events[] = $event;
        return $this;
    }

    public function addTarget(TargetInterface ...$targets): static {
        foreach ($targets as $target) {
            assert($target instanceof Model);
            $this->targets->set($target, count($this->targets) + 1);
        }
        return $this;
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
}
