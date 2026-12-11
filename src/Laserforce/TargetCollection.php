<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

use Lsr\Lg\Results\Collections\AbstractCollection;
use Lsr\Lg\Results\Interface\Collections\CollectionQueryInterface;
use Lsr\Orm\Model;

/**
 * A collection of target models.
 *
 * @template T of TargetInterface&Model
 * @extends AbstractCollection<T>
 */
class TargetCollection extends AbstractCollection
{
    /**
     * @var class-string<T>
     * @phpstan-ignore property.defaultValue
     */
    protected string $type = TargetInterface::class;

    /**
     * @return TargetQuery<T>
     */
    public function query(): CollectionQueryInterface {
        /** @var TargetQuery<T> $query */
        $query = new TargetQuery($this);
        return $query;
    }
}
