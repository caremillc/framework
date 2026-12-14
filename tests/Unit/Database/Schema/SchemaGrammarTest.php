<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Schema;

use Careminate\Database\Schema\Blueprint;
use Careminate\Database\Schema\Exception\SchemaException;
use Careminate\Database\Schema\Grammar\MySqlGrammar;
use Careminate\Database\Schema\Grammar\SqliteGrammar;
use Careminate\Database\Schema\SchemaGrammarFactory;
use PHPUnit\Framework\TestCase;

final class SchemaGrammarTest extends TestCase
{
    private function users(): Blueprint
    {
        $table = new Blueprint('users');

        $table->id();

        $table->string('name', 150);

        $table->string('email', 254)
            ->unique();

        return $table;
    }

    public function testCompilesMySqlTable(): void
    {
        $statements = new MySqlGrammar()
            ->compileCreate($this->users());

        self::assertSame(
            [
                'CREATE TABLE `users` '
                    . '(`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT, '
                    . '`name` VARCHAR(150) NOT NULL, '
                    . '`email` VARCHAR(254) NOT NULL, '
                    . 'PRIMARY KEY (`id`), '
                    . 'UNIQUE KEY `users_email_unique` (`email`)) '
                    . 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
            ],
            $statements
        );
    }

    public function testCompilesSqliteTable(): void
    {
        $statements = new SqliteGrammar()
            ->compileCreate($this->users());

        self::assertSame(
            [
                'CREATE TABLE "users" ('
                    . '"id" INTEGER PRIMARY KEY AUTOINCREMENT '
                    . 'CHECK ("id" >= 0), '
                    . '"name" VARCHAR(150) NOT NULL, '
                    . '"email" VARCHAR(254) NOT NULL)',

                'CREATE UNIQUE INDEX "users_email_unique" '
                    . 'ON "users" ("email")',
            ],
            $statements
        );
    }

    public function testCompilesBooleanDefault(): void
    {
        $table = new Blueprint('users');

        $table->boolean('active')
            ->default(true);

        $statements = new SqliteGrammar()
            ->compileCreate($table);

        self::assertStringContainsString(
            '"active" INTEGER NOT NULL DEFAULT 1 '
                . 'CHECK ("active" IN (0, 1))',
            $statements[0]
        );
    }

    public function testCompilesNullDefault(): void
    {
        $table = new Blueprint('users');

        $table->string('email')
            ->nullable()
            ->default(null);

        $statements = new MySqlGrammar()
            ->compileCreate($table);

        self::assertStringContainsString(
            '`email` VARCHAR(255) NULL DEFAULT NULL',
            $statements[0]
        );
    }

    public function testEscapesQuotedStringDefaults(): void
    {
        $table = new Blueprint('examples');

        $table->string('name')
            ->default("O'Reilly");

        $statements = new MySqlGrammar()
            ->compileCreate($table);

        self::assertStringContainsString(
            "`name` VARCHAR(255) NOT NULL DEFAULT 'O''Reilly'",
            $statements[0]
        );
    }

    public function testRejectsBackslashInDefault(): void
    {
        $table = new Blueprint('examples');

        $table->string('path')
            ->default('example\path');

        $this->expectException(
            SchemaException::class
        );

        new MySqlGrammar()->compileCreate($table);
    }

    public function testCompilesCurrentTimestamp(): void
    {
        $table = new Blueprint('users');

        $table->timestamps();

        $statements = new MySqlGrammar()
            ->compileCreate($table);

        self::assertStringContainsString(
            '`created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP',
            $statements[0]
        );
    }

    public function testCompilesDecimalColumn(): void
    {
        $table = new Blueprint('products');

        $table->decimal('price', 12, 2);

        $statements = new MySqlGrammar()
            ->compileCreate($table);

        self::assertStringContainsString(
            '`price` DECIMAL(12, 2) NOT NULL',
            $statements[0]
        );
    }

    public function testCompilesCompositePrimaryKey(): void
    {
        $table = new Blueprint('memberships');

        $table->foreignId('user_id');
        $table->foreignId('role_id');

        $table->primary([
            'user_id',
            'role_id',
        ]);

        $statements = new SqliteGrammar()
            ->compileCreate($table);

        self::assertStringContainsString(
            'PRIMARY KEY ("user_id", "role_id")',
            $statements[0]
        );
    }

    public function testCompilesForeignKey(): void
    {
        $table = new Blueprint('profiles');

        $table->foreignId('user_id');

        $table->foreign('user_id')
            ->references('id')
            ->on('users')
            ->cascadeOnDelete();

        $statements = new MySqlGrammar()
            ->compileCreate($table);

        self::assertStringContainsString(
            'CONSTRAINT `profiles_user_id_foreign` '
                . 'FOREIGN KEY (`user_id`) '
                . 'REFERENCES `users` (`id`) '
                . 'ON DELETE CASCADE ON UPDATE RESTRICT',
            $statements[0]
        );
    }

    public function testCompilesSqliteIndex(): void
    {
        $table = new Blueprint('profiles');

        $table->string('city');
        $table->index('city');

        $statements = new SqliteGrammar()
            ->compileCreate($table);

        self::assertCount(2, $statements);

        self::assertSame(
            'CREATE INDEX "profiles_city_index" '
                . 'ON "profiles" ("city")',
            $statements[1]
        );
    }

    public function testCompilesDropTable(): void
    {
        self::assertSame(
            'DROP TABLE `users`',
            new MySqlGrammar()->compileDrop(
                'users'
            )
        );
    }

    public function testCompilesConditionalDrop(): void
    {
        self::assertSame(
            'DROP TABLE IF EXISTS `users`',
            new MySqlGrammar()->compileDrop(
                'users',
                true
            )
        );
    }

    public function testCompilesRename(): void
    {
        self::assertSame(
            'ALTER TABLE `users` RENAME TO `members`',
            new MySqlGrammar()->compileRename(
                'users',
                'members'
            )
        );
    }

    public function testCompilesTableExistenceQuery(): void
    {
        $query = new MySqlGrammar()
            ->compileHasTable('users');

        self::assertStringContainsString(
            'information_schema.tables',
            $query->sql
        );

        self::assertSame(
            ['BASE TABLE', 'users'],
            $query->bindings
        );
    }

    public function testCompilesSqliteColumnMetadata(): void
    {
        $query = new SqliteGrammar()
            ->compileColumns('users');

        self::assertSame(
            'PRAGMA table_info("users")',
            $query->sql
        );

        self::assertSame([], $query->bindings);
    }

    public function testResolvesGrammarByDriver(): void
    {
        self::assertInstanceOf(
            MySqlGrammar::class,
            SchemaGrammarFactory::create('mysql')
        );

        self::assertInstanceOf(
            SqliteGrammar::class,
            SchemaGrammarFactory::create('sqlite')
        );
    }

    public function testRejectsUnsupportedDriver(): void
    {
        $this->expectException(
            SchemaException::class
        );

        SchemaGrammarFactory::create('unsupported');
    }
}
