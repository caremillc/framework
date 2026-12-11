<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Collection\Contract;

use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\Relationship\RelationManager;
use Closure;
use Countable;
use IteratorAggregate;
use JsonSerializable;

/**
 * @template T of Model
 * @extends IteratorAggregate<int, T>
 */
interface CollectionInterface extends Countable, IteratorAggregate, JsonSerializable
{
    /**
     * @return list<T>
     */
    public function all(): array;

    /**
     * @return int<0, max>
     */
    public function count(): int;

    public function isEmpty(): bool;

    public function isNotEmpty(): bool;

    /**
     * @return T|null
     */
    public function get(int $index): ?Model;

    /**
     * @return T|null
     */
    public function first(): ?Model;

    /**
     * @return T|null
     */
    public function last(): ?Model;

    /**
     * @param Closure(T): bool $predicate
     * @return self<T>
     */
    public function filter(Closure $predicate): self;

    /**
     * @template R
     * @param Closure(T): R $callback
     * @return list<R>
     */
    public function map(Closure $callback): array;

    /**
     * @template R
     * @param Closure(R, T): R $callback
     * @param R $initial
     * @return R
     */
    public function reduce(Closure $callback, mixed $initial): mixed;

    /**
     * @param Closure(T): void $callback
     */
    public function each(Closure $callback): void;

    /**
     * @return list<string|int|float|bool|null>
     */
    public function pluck(string $attribute): array;

    /**
     * @return list<string|int|null>
     */
    public function keys(): array;

    /**
     * @return self<T>
     */
    public function slice(int $offset, ?int $length = null): self;

    /**
     * @param Closure(T, T): int $comparator
     * @return self<T>
     */
    public function sort(Closure $comparator): self;

    /**
     * @return self<T>
     */
    public function unique(): self;

    /**
     * @param string|list<string> $relations
     * @return self<T>
     */
    public function load(RelationManager $manager, string|array $relations): self;

    /**
     * @return list<array<string, mixed>>
     */
    public function toArray(): array;

    /**
     * @return list<array<string, mixed>>
     */
    public function jsonSerialize(): array;

}
