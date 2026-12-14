<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Validation;

use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\Schema\Blueprint;
use Careminate\Validation\DatabaseRules;
use PHPUnit\Framework\TestCase;

final class DatabaseRulesTest extends TestCase
{
    public function testExistenceAndUniqueness(): void
    {
        $config = new Repository();
        $config->set('database', ['default' => 'testing', 'connections' => ['testing' => ['driver' => 'sqlite', 'database' => ':memory:']]]);
        $manager = new ConnectionManager($config);
        try {
            $db = $manager->connection();
            $db->schema()->create('users', static function (Blueprint $table): void {
                $table->id();
                $table->string('email')->unique();
            });
            $db->table('users')->insert(['email' => 'existing@example.com']);
            $rules = new DatabaseRules($manager);
            self::assertNull($rules->exists('users', 'id')->validate(1, []));
            self::assertNotNull($rules->exists('users', 'id')->validate(999, []));
            self::assertNull($rules->unique('users', 'email')->validate('new@example.com', []));
            self::assertNotNull($rules->unique('users', 'email')->validate('existing@example.com', []));
            self::assertNotNull($rules->exists('users', 'id')->validate([], []));
        } finally {
            $manager->disconnectAll();
        }
    }
}
