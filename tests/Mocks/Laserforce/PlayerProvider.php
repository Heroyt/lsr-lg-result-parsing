<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Tests\Mocks\Laserforce;

use LogicException;
use Lsr\LaserLiga\DataObjects\LigaPlayer\LigaPlayerData;
use Lsr\LaserLiga\PlayerInterface;
use Lsr\LaserLiga\PlayerProviderInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Player provider that knows no players (the LaserForce results carry no user codes).
 */
class PlayerProvider implements PlayerProviderInterface
{
    public function findPlayersLocal(string $search, bool $includeMail = true): array {
        return [];
    }

    public function findPlayersPublic(string $search, bool $noSave = false): ?array {
        return null;
    }

    public function getPlayersFromResponse(ResponseInterface $response, bool $noSave = false): ?array {
        return null;
    }

    public function getPlayerObjectFromData(LigaPlayerData $data, bool $noSave = false): PlayerInterface {
        throw new LogicException('Not supported by the mock.');
    }

    public function findPublicPlayerByCode(string $code, bool $noSave = false): ?PlayerInterface {
        return null;
    }

    public function findAllPublicPlayers(bool $noSave = false): ?array {
        return null;
    }

    public function findAllPublicPlayersByCodes(array $codes, bool $noSave = false): ?array {
        return null;
    }

    public function findAllPublicPlayersByOldCode(string $code, bool $noSave = false): ?array {
        return null;
    }
}
