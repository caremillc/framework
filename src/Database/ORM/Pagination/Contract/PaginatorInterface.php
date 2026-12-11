<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Pagination\Contract;

use Careminate\Database\ORM\Collection\ModelCollection;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\Pagination\PaginationMetadata;
use Countable;
use JsonSerializable;

/** @template T of Model */
interface PaginatorInterface extends Countable, JsonSerializable
{
    /**
     * @return ModelCollection<T>
     */
    public function items(): ModelCollection;

    public function metadata(): PaginationMetadata;

    /**
     * @return int<0, max>
     */
    public function count(): int;

    public function total(): int;

    public function perPage(): int;

    public function currentPage(): int;

    public function lastPage(): int;

    public function hasMorePages(): bool;

    public function hasPreviousPage(): bool;

    public function onFirstPage(): bool;

    public function isOutOfRange(): bool;

    public function nextPage(): ?int;

    public function previousPage(): ?int;

    public function from(): ?int;

    public function to(): ?int;

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array;

}
