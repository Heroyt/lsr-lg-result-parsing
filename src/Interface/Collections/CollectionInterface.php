<?php

declare(strict_types=1);

/**
 * @author Tomáš Vojík <xvojik00@stud.fit.vutbr.cz>, <vojik@wboy.cz>
 */

namespace Lsr\Lg\Results\Interface\Collections;

use ArrayAccess;
use Countable;
use Iterator;
use JsonSerializable;
use Lsr\Orm\Model;

/**
 * @template T of Model
 * @extends ArrayAccess<int, T>
 * @extends Iterator<int, T>
 */
interface CollectionInterface extends ArrayAccess, JsonSerializable, Countable, Iterator
{
    /**
     * Create a new collection from array of data
     *
     * @param T[] $array
     *
     * @return CollectionInterface<T>
     */
    public static function fromArray(array $array): CollectionInterface;

    /**
     * Get all collection's data as an array
     *
     * @return T[]
     */
    public function getAll(): array;

    /**
     * @return CollectionQueryInterface<T>
     */
    public function query(): CollectionQueryInterface;

    /**
     * Checks whether the given model already exists in collection
     *
     * @param T $model
     *
     * @return bool
     */
    public function contains(Model $model): bool;

    /**
     * Get collection's model type
     *
     * @return class-string<T>
     */
    public function getType(): string;

    /**
     * Sort collection's data using a callback function
     *
     * @param  callable  $callback
     *
     * @return CollectionInterface<T>
     */
    public function sort(callable $callback): CollectionInterface;
}
