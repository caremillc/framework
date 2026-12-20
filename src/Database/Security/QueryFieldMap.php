<?php

declare(strict_types=1);

namespace Careminate\Database\Security;

use Careminate\Database\Schema\Identifier;

/** Map public API field names to developer-approved SQL identifiers. */
final readonly class QueryFieldMap
{
    /** @param array<string, string> $filters
     *  @param array<string, string> $sorts
     */
    public function __construct(private array $filters, private array $sorts)
    {
        foreach ([$filters, $sorts] as $map) {
            foreach ($map as $alias => $column) {
                self::validateIdentifier($alias);
                self::validateIdentifier($column);
            }
        }
    }

    public static function validateIdentifier(string $identifier): void
    {
        if (preg_match('/\A[A-Za-z_][A-Za-z0-9_]{0,63}\z/', $identifier) !== 1) {
            throw new DatabaseSecurityException('Invalid database field identifier.');
        }
        Identifier::validate($identifier);
    }

    public function filter(string $name): string
    {
        return $this->filters[$name] ?? throw new DatabaseSecurityException('Unsupported filter field.');
    }

    public function sort(string $name): string
    {
        return $this->sorts[$name] ?? throw new DatabaseSecurityException('Unsupported sort field.');
    }

    public static function direction(string $direction): string
    {
        return match (strtoupper($direction)) {
            'ASC' => 'ASC',
            'DESC' => 'DESC',
            default => throw new DatabaseSecurityException('Unsupported sort direction.'),
        };
    }
}
