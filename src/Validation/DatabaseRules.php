<?php

declare(strict_types=1);

namespace Careminate\Validation;

use Careminate\Database\Contract\ConnectionManagerInterface;
use Careminate\Database\Schema\Identifier;
use Careminate\Validation\Contract\RuleInterface;

final readonly class DatabaseRules
{
    public function __construct(private ConnectionManagerInterface $database)
    {
    }

    public function exists(string $table, string $column, ?string $connection = null): RuleInterface
    {
        return $this->make($table, $column, $connection, false);
    }

    public function unique(string $table, string $column, ?string $connection = null): RuleInterface
    {
        return $this->make($table, $column, $connection, true);
    }

    private function make(string $table, string $column, ?string $connection, bool $unique): RuleInterface
    {
        Identifier::validate($table);
        Identifier::validate($column);
        return new CallbackRule($unique ? 'unique' : 'exists', function (mixed $value, array $input) use ($table, $column, $connection, $unique): ?string {
            if (!is_int($value) && !is_string($value)) {
                return 'This field has an invalid lookup value.';
            }
            $db = $this->database->connection($connection);
            if ($db->transactions()->isFailed()) {
                throw new \LogicException('Database transaction is unhealthy.');
            }
            $exists = $db->table($table)->where($column, '=', $value)->exists();
            return $unique ? ($exists ? 'This value is already in use.' : null) : ($exists ? null : 'This value does not exist.');
        });
    }
}
