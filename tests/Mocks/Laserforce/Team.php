<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\Laserforce;

use Lsr\Lg\Results\Laserforce\LaserForceTeamInterface;
use Lsr\Lg\Results\PlayerCollection;
use Lsr\Orm\Model;

/**
 * @phpstan-ignore-next-line
 */
class Team extends Model implements LaserForceTeamInterface
{
    use WithMockGame;
    use WithMockPlayers;

    public const string TABLE = 'mock_laserforce_teams';

    public int $color = 0;
    public int $score = 0;
    public ?int $bonus = null;
    public int $position = 0;
    public string $name = '';
    public int $index = 0;

    public function __construct() {
        parent::__construct();
        $this->players = new PlayerCollection();
        $this->playersSorted = new PlayerCollection();
    }

    public function jsonSerialize(): array {
        return ['index' => $this->index, 'name' => $this->name, 'score' => $this->score];
    }
}
