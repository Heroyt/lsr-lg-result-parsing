<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\LaserMaxx\Hits;

use Lsr\Lg\Results\LaserMaxx\Evo6\Evo6GameInterface;
use Lsr\Lg\Results\LaserMaxx\Evo6\GameStyleType;
use Lsr\Lg\Results\LaserMaxx\Evo6\HitGainSettings;
use Lsr\Lg\Results\LaserMaxx\Evo6\RespawnSettings;
use Lsr\Lg\Results\LaserMaxx\Evo6\Scoring;
use Lsr\Lg\Results\LaserMaxx\Evo6\TriggerSpeed;

final class Evo6HitsGame implements Evo6GameInterface
{
    use HitsGameMembers;

    public Scoring $scoring;
    public TriggerSpeed $triggerSpeed = TriggerSpeed::FAST;
    public GameStyleType $gameStyleType = GameStyleType::TEAM;
    public HitGainSettings $hitGainSettings;
    public RespawnSettings $respawnSettings;

    public function __construct() {
        $this->scoring = new Scoring();
        $this->initCollections();
    }
}
