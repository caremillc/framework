<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\ORM\SoftDelete;

use Careminate\Config\Repository;
use Careminate\Database\ConnectionManager;
use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\ORM\ModelHydrator;
use Careminate\Database\ORM\ModelManager;
use Careminate\Database\ORM\Scope\ScopeException;
use Careminate\Database\ORM\SoftDelete\SoftDeleteException;
use Careminate\Database\Schema\Blueprint;
use Careminate\Tests\Fixtures\Database\ORM\SoftDelete\Document;
use PHPUnit\Framework\TestCase;

final class SoftDeleteTest extends TestCase
{
    private ConnectionManager $manager;

    private ConnectionInterface $database;

    private ModelManager $models;

    protected function setUp(): void
    {
        $config = new Repository();

        $config->set('database', [
            'default' => 'testing',
            'connections' => [
                'testing' => [
                    'driver' => 'sqlite',
                    'database' => ':memory:',
                ],
            ],
        ]);

        $this->manager = new ConnectionManager(
            $config
        );

        $this->database = $this->manager
            ->connection();

        $this->models = new ModelManager(
            $this->manager,
            new ModelHydrator()
        );

        $this->database->schema()->create(
            'documents',
            static function (Blueprint $table): void {
                $table->id();

                $table->string('title');

                $table->timestamp('deleted_at')
                    ->nullable();
            }
        );
    }

    protected function tearDown(): void
    {
        $this->manager->disconnectAll();
    }

    private function document(
        string $title = 'Example'
    ): Document {
        return $this->models->create(
            Document::class,
            ['title' => $title]
        );
    }

    public function testSoftDeletesRecord(): void
    {
        $document = $this->document();

        $this->models->delete($document);

        self::assertTrue($document->exists());

        self::assertTrue($document->trashed());

        self::assertSame(
            1,
            $this->database
                ->table('documents')
                ->count()
        );
    }

    public function testDefaultQueryExcludesTrashed(): void
    {
        $document = $this->document();

        $this->models->delete($document);

        self::assertSame(
            0,
            $this->models
                ->query(Document::class)
                ->count()
        );
    }

    public function testIncludesTrashedRecords(): void
    {
        $document = $this->document();

        $this->models->delete($document);

        self::assertSame(
            1,
            $this->models
                ->query(Document::class)
                ->withTrashed()
                ->count()
        );
    }

    public function testSelectsOnlyTrashedRecords(): void
    {
        $this->document('Active');

        $trashed = $this->document('Trashed');

        $this->models->delete($trashed);

        $result = $this->models
            ->query(Document::class)
            ->onlyTrashed()
            ->collection();

        self::assertSame(
            ['Trashed'],
            $result->pluck('title')
        );
    }

    public function testRestoresDefaultQueryMode(): void
    {
        $document = $this->document();

        $this->models->delete($document);

        self::assertSame(
            0,
            $this->models
                ->query(Document::class)
                ->withTrashed()
                ->withoutTrashed()
                ->count()
        );
    }

    public function testRestoresSoftDeletedRecord(): void
    {
        $document = $this->document();

        $this->models->delete($document);

        $this->models->restore($document);

        self::assertFalse($document->trashed());

        self::assertTrue($document->exists());

        self::assertSame(
            1,
            $this->models
                ->query(Document::class)
                ->count()
        );
    }

    public function testForceDeletesRecord(): void
    {
        $document = $this->document();

        $this->models->delete($document);

        $this->models->forceDelete($document);

        self::assertFalse($document->exists());

        self::assertSame(
            0,
            $this->database
                ->table('documents')
                ->count()
        );
    }

    public function testRejectsRepeatedSoftDeletion(): void
    {
        $document = $this->document();

        $this->models->delete($document);

        $this->expectException(
            SoftDeleteException::class
        );

        $this->models->delete($document);
    }

    public function testRejectsRestoringActiveRecord(): void
    {
        $document = $this->document();

        $this->expectException(
            SoftDeleteException::class
        );

        $this->models->restore($document);
    }

    public function testPaginationExcludesTrashedRecords(): void
    {
        $this->document('First');

        $this->document('Second');

        $third = $this->document('Third');

        $this->models->delete($third);

        $page = $this->models
            ->query(Document::class)
            ->paginate(1, 1);

        self::assertSame(2, $page->total());

        self::assertSame(2, $page->lastPage());

        self::assertCount(1, $page);
    }

    public function testRejectsUngroupedOrWithSoftDeleteScope(): void
    {
        $this->expectException(
            ScopeException::class
        );

        $this->models
            ->query(Document::class)
            ->where('title', '=', 'First')
            ->orWhere('title', '=', 'Second')
            ->get();
    }

    public function testPreservesOriginalQueryMode(): void
    {
        $document = $this->document();

        $this->models->delete($document);

        $query = $this->models
            ->query(Document::class);

        $includingTrashed = clone $query;

        $includingTrashed->withTrashed();

        self::assertSame(
            1,
            $includingTrashed->count()
        );

        self::assertSame(
            0,
            $query->count()
        );
    }
}
