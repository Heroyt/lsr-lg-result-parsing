<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\LaserMaxx\Hits;

use Lsr\Lg\Results\LaserMaxx\Evo5\Evo5GameInterface;
use Lsr\Lg\Results\LaserMaxx\Evo5\Scoring;

final class Evo5HitsGame implements Evo5GameInterface
{
    use HitsGameMembers;

    public Scoring $scoring;

    public function __construct() {
        $this->scoring = new Scoring();
        $this->initCollections();
    }
}
