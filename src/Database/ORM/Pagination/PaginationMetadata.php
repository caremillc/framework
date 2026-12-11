<?php

declare(strict_types=1);

namespace Careminate\Database\ORM\Pagination;

use JsonSerializable;

final readonly class PaginationMetadata implements JsonSerializable
{
    public const int DEFAULT_PER_PAGE = 15;
    public const int MAX_PER_PAGE = 100;

    public int $offset;
    public int $lastPage;

    public function __construct(
        public int $total,
        public int $perPage,
        public int $currentPage
    ) {
        if ($total < 0) {
            throw new PaginationException('Pagination total cannot be negative.');
        }

        $this->offset = self::calculateOffset($perPage, $currentPage);
        $this->lastPage = max(1, intdiv($total, $perPage) + ($total % $perPage === 0 ? 0 : 1));
    }

    public static function calculateOffset(int $perPage, int $page): int
    {
        if ($perPage < 1 || $perPage > self::MAX_PER_PAGE) {
            throw new PaginationException('Page size must be between 1 and 100.');
        }
        if ($page < 1) {
            throw new PaginationException('Page number must be positive.');
        }
        if ($page - 1 > intdiv(PHP_INT_MAX - $perPage, $perPage)) {
            throw new PaginationException('Pagination offset exceeds supported range.');
        }

        return ($page - 1) * $perPage;
    }

    public function hasMorePages(): bool
    {
        return $this->currentPage < $this->lastPage;
    }
    public function hasPreviousPage(): bool
    {
        return $this->currentPage > 1;
    }
    public function onFirstPage(): bool
    {
        return $this->currentPage === 1;
    }
    public function isOutOfRange(): bool
    {
        return $this->currentPage > $this->lastPage;
    }
    public function nextPage(): ?int
    {
        return $this->hasMorePages() ? $this->currentPage + 1 : null;
    }
    public function previousPage(): ?int
    {
        return $this->hasPreviousPage() ? $this->currentPage - 1 : null;
    }

    /** @return array<string, int|bool|null> */
    public function toArray(): array
    {
        return [
            'total' => $this->total,
            'per_page' => $this->perPage,
            'current_page' => $this->currentPage,
            'last_page' => $this->lastPage,
            'has_more_pages' => $this->hasMorePages(),
            'has_previous_page' => $this->hasPreviousPage(),
            'next_page' => $this->nextPage(),
            'previous_page' => $this->previousPage(),
            'out_of_range' => $this->isOutOfRange(),
        ];
    }

    /** @return array<string, int|bool|null> */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
