<?php

declare(strict_types=1);

namespace Lsr\Lg\Results\Laserforce;

use Lsr\Lg\Results\Collections\AbstractCollectionQuery;
use Lsr\Orm\Model;

/**
 * Query object for target models.
 *
 * @template T of TargetInterface&Model
 * @extends AbstractCollectionQuery<T>
 */
class TargetQuery extends AbstractCollectionQuery
{
}
