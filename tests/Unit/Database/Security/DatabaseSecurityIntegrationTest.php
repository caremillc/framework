<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Security;

use Careminate\Authentication\Identity;
use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\ORM\Exception\ModelException;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Database\ORM\ModelManager;
use Careminate\Database\Schema\Blueprint;
use Careminate\Database\Security\DatabaseSecurityException;
use Careminate\Database\Security\PublicModelProjection;
use Careminate\Database\Security\QueryFieldMap;
use Careminate\Database\Security\ScopedModelReader;
use Careminate\Database\Security\WritableAttributes;
use Careminate\Tests\Fixtures\Database\Security\SecurityRecord;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class DatabaseSecurityIntegrationTest extends TestCase
{
    private ConnectionManager $manager;
    private ConnectionInterface $db;
    private ModelManager $models;

    protected function setUp(): void
    {
        $config = new Repository();
        $config->set('database', [
            'default' => 'testing',
            'connections' => ['testing' => ['driver' => 'sqlite', 'database' => ':memory:']],
        ]);
        $this->manager = new ConnectionManager($config);
        $this->db = $this->manager->connection();
        $this->models = new ModelManager($this->manager, new ModelHydrator());
        $this->db->schema()->create('security_records', static function (Blueprint $table): void {
            $table->id();
            $table->foreignId('owner_id');
            $table->string('title');
            $table->string('secret');
        });
        $this->db->table('security_records')->insert(['id' => 1, 'owner_id' => 42, 'title' => "O'Reilly", 'secret' => 'private-1']);
        $this->db->table('security_records')->insert(['id' => 2, 'owner_id' => 7, 'title' => "O'Reilly", 'secret' => 'private-2']);
        $this->db->table('security_records')->insert(['id' => 3, 'owner_id' => 42, 'title' => 'other', 'secret' => 'private-3']);
    }

    protected function tearDown(): void
    {
        $this->manager->disconnectAll();
    }

    /** @return ScopedModelReader<SecurityRecord> */
    private function reader(): ScopedModelReader
    {
        return new ScopedModelReader(
            $this->models,
            SecurityRecord::class,
            'owner_id',
            new QueryFieldMap(['name' => 'title'], ['id' => 'id']),
        );
    }

    public function testQuotedValueIsMatchedLiterally(): void
    {
        $rows = $this->db->table('security_records')->where('title', '=', "O'Reilly")->get();
        self::assertCount(2, $rows);
    }

    public function testSqlLikeValueCannotBroadenQuery(): void
    {
        $value = "' OR '1'='1";
        self::assertSame(0, $this->db->table('security_records')->where('title', '=', $value)->count());
        self::assertSame(3, $this->db->table('security_records')->count());
    }

    public function testUpdateValueStaysLiteral(): void
    {
        $value = "test', secret = 'changed";
        $this->db->table('security_records')->where('id', '=', 1)->update(['title' => $value]);
        $record = $this->models->query(SecurityRecord::class)->findOrFail(1);
        self::assertSame($value, $record->getAttribute('title'));
        self::assertSame('private-1', $record->getAttribute('secret'));
        self::assertSame("O'Reilly", $this->models->query(SecurityRecord::class)->findOrFail(2)->getAttribute('title'));
    }

    public function testWhereInTreatsEachValueAsData(): void
    {
        $records = $this->models->query(SecurityRecord::class)->whereIn('title', ["O'Reilly", "' OR '1'='1"])->get();
        self::assertCount(2, $records);
    }

    public function testScopedFindCannotReadOtherOwner(): void
    {
        $reader = $this->reader();
        self::assertSame(1, $reader->find(new Identity(42), 1)?->key());
        self::assertNull($reader->find(new Identity(42), 2));
    }

    public function testDatabaseCoercionCannotGrantOwnership(): void
    {
        self::assertNull($this->reader()->find(new Identity('42'), 1));
        self::assertSame([], $this->reader()->list(new Identity('42'), [], 'id'));
    }

    public function testScopedFiltersCannotBroadenOwnership(): void
    {
        $reader = $this->reader();
        $records = $reader->list(new Identity(42), ['name' => "O'Reilly"], 'id');
        self::assertCount(1, $records);
        self::assertSame(1, $records[0]->key());
        self::assertSame([], $reader->list(new Identity(42), ['name' => "' OR '1'='1"], 'id'));
    }

    public function testScopedSortAndLimit(): void
    {
        $records = $this->reader()->list(new Identity(42), [], 'id', 'DESC', 1);
        self::assertCount(1, $records);
        self::assertSame(3, $records[0]->key());
    }

    public function testScopedFilterRejectsOwnershipField(): void
    {
        $this->expectException(DatabaseSecurityException::class);
        $this->reader()->list(new Identity(42), ['owner_id' => 7], 'id');
    }

    public function testScopedFilterRejectsNonScalar(): void
    {
        $this->expectException(DatabaseSecurityException::class);
        $this->reader()->list(new Identity(42), ['name' => ['other']], 'id');
    }

    public function testScopedListRejectsExcessiveLimit(): void
    {
        $this->expectException(DatabaseSecurityException::class);
        $this->reader()->list(new Identity(42), [], 'id', limit: 101);
    }

    public function testFindRejectsUngroupedOr(): void
    {
        $this->expectException(ModelException::class);
        $this->models->query(SecurityRecord::class)
            ->where('owner_id', '=', 42)
            ->orWhere('owner_id', '=', 7)
            ->find(2);
    }

    public function testWritableAttributesRejectsEntireInputBeforeFill(): void
    {
        $record = $this->models->query(SecurityRecord::class)->findOrFail(1);
        try {
            new WritableAttributes(['title'])->apply($record, ['title' => 'changed', 'owner_id' => 7]);
            self::fail('Protected attribute was accepted.');
        } catch (DatabaseSecurityException) {
            self::assertSame("O'Reilly", $record->getAttribute('title'));
            self::assertSame(42, $record->getAttribute('owner_id'));
        }
    }

    public function testWritableAttributesAppliesAllowedFields(): void
    {
        $record = $this->models->query(SecurityRecord::class)->findOrFail(1);
        new WritableAttributes(['title'])->apply($record, ['title' => 'updated']);
        self::assertSame('updated', $record->getAttribute('title'));
        self::assertSame('private-1', $record->getAttribute('secret'));
    }

    public function testPublicProjectionCannotUnhideSecret(): void
    {
        $record = $this->models->query(SecurityRecord::class)->findOrFail(1);
        $projection = new PublicModelProjection(['id', 'title', 'secret']);
        self::assertSame(['id' => 1, 'title' => "O'Reilly"], $projection->project($record));
    }

    public function testRollbackDoesNotPersistPartialWrite(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('diagnostic rollback');

        try {
            $this->db->transaction(static function (ConnectionInterface $database): void {
                $database->table('security_records')->insert(['owner_id' => 42, 'title' => 'partial', 'secret' => 'private']);
                throw new RuntimeException('diagnostic rollback');
            });
        } finally {
            self::assertSame(3, $this->db->table('security_records')->count());
            self::assertFalse($this->db->transactions()->isFailed());
        }
    }
}
