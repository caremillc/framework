<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Pagination;

use Careminate\Database\ORM\Collection\ModelCollection;
use Careminate\Database\ORM\Model;
use Careminate\Database\ORM\Pagination\Contract\PaginatorInterface;

/**
 * @template T of Model
 * @implements PaginatorInterface<T>
 */
final readonly class Paginator implements PaginatorInterface
{
    /** @param ModelCollection<T> $items */
    public function __construct(private ModelCollection $items, private PaginationMetadata $metadata)
    {
        if ($items->count() > $metadata->perPage) {
            throw new PaginationException('Collection exceeds paginator page size.');
        }
    }

    /**
     * @return ModelCollection<T>
     */
    public function items(): ModelCollection
    {
        return $this->items;
    }

    public function metadata(): PaginationMetadata
    {
        return $this->metadata;
    }

    /**
     * @return int<0, max>
     */
    public function count(): int
    {
        return $this->items->count();
    }

    public function total(): int
    {
        return $this->metadata->total;
    }

    public function perPage(): int
    {
        return $this->metadata->perPage;
    }

    public function currentPage(): int
    {
        return $this->metadata->currentPage;
    }

    public function lastPage(): int
    {
        return $this->metadata->lastPage;
    }

    public function hasMorePages(): bool
    {
        return $this->metadata->hasMorePages();
    }

    public function hasPreviousPage(): bool
    {
        return $this->metadata->hasPreviousPage();
    }

    public function onFirstPage(): bool
    {
        return $this->metadata->onFirstPage();
    }

    public function isOutOfRange(): bool
    {
        return $this->metadata->isOutOfRange();
    }

    public function nextPage(): ?int
    {
        return $this->metadata->nextPage();
    }

    public function previousPage(): ?int
    {
        return $this->metadata->previousPage();
    }

    public function from(): ?int
    {
        return $this->items->isEmpty() ? null : $this->metadata->offset + 1;
    }

    public function to(): ?int
    {
        return $this->items->isEmpty() ? null : $this->metadata->offset + $this->items->count();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return ['data' => $this->items->toArray(), 'meta' => [...$this->metadata->toArray(), 'count' => $this->count(), 'from' => $this->from(), 'to' => $this->to()]];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

}
