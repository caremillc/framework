<?php

declare(strict_types=1);

namespace Careminate\Tests\Unit\Database\Migration;

use Careminate\Config\Repository;
use Careminate\Console\Exception\InvalidInputException;
use Careminate\Console\Input\Input;
use Careminate\Database\ConnectionManager;
use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Migration\Command\MakeMigrationCommand;
use Careminate\Database\Migration\Command\MigrateCommand;
use Careminate\Database\Migration\Command\MigrateRollbackCommand;
use Careminate\Database\Migration\Command\MigrateStatusCommand;
use Careminate\Database\Migration\Contract\MigrationInterface;
use Careminate\Database\Migration\Exception\MigrationException;
use Careminate\Database\Migration\MigrationGenerator;
use Careminate\Database\Migration\MigrationLoader;
use Careminate\Database\Migration\MigrationLock;
use Careminate\Database\Migration\MigrationRepository;
use Careminate\Database\Migration\Migrator;
use Careminate\Tests\Fixtures\Console\BufferedOutput;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class MigratorTest extends TestCase
{
    private const string FIRST =
        '2026_12_06_000001_create_users';

    private const string SECOND =
        '2026_12_06_000002_create_profiles';

    private string $directory;

    private ConnectionManager $manager;

    private ConnectionInterface $database;

    private MigrationLoader $loader;

    private MigrationLock $lock;

    private Migrator $migrator;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'careminate-migrations-'
            . bin2hex(random_bytes(8));

        if (!mkdir($this->directory, 0700)) {
            throw new RuntimeException(
                'Unable to create migration test directory.'
            );
        }

        $config = new Repository();

        $config->set('database', [
            'default' => 'testing',
            'connections' => [
                'testing' => [
                    'driver' => 'sqlite',
                    'database' => ':memory:',
                ],
                'secondary' => [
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

        $this->loader = new MigrationLoader(
            $this->directory
        );

        $this->lock = new MigrationLock(
            $this->directory
        );

        $this->migrator = new Migrator(
            $this->manager,
            $this->loader,
            $this->lock
        );
    }

    protected function tearDown(): void
    {
        if (isset($this->database)) {
            if (
                $this->database->isConnected()
                && $this->database->pdo()->inTransaction()
            ) {
                $this->database->pdo()->rollBack();
            }
        }

        if (isset($this->manager)) {
            $this->manager->disconnectAll();
        }

        if (!isset($this->directory)) {
            return;
        }

        $entries = scandir($this->directory);

        if ($entries === false) {
            throw new RuntimeException(
                'Unable to inspect test directory.'
            );
        }

        foreach ($entries as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            unlink(
                $this->directory
                    . DIRECTORY_SEPARATOR
                    . $entry
            );
        }

        rmdir($this->directory);
    }

    private function writeFile(
        string $filename,
        string $contents
    ): void {
        $written = file_put_contents(
            $this->directory
                . DIRECTORY_SEPARATOR
                . $filename,
            $contents
        );

        self::assertSame(
            strlen($contents),
            $written
        );
    }

    private function migration(
        string $name,
        string $up,
        string $down
    ): void {
        $template = <<<'PHP'
<?php

declare(strict_types=1);

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Migration\Contract\MigrationInterface;

return new class implements MigrationInterface {
    public function up(ConnectionInterface $database): void
    {
        %s
    }

    public function down(ConnectionInterface $database): void
    {
        %s
    }
};
PHP;

        $this->writeFile(
            $name . '.php',
            sprintf(
                $template,
                $up,
                $down
            )
        );
    }

    private function users(): void
    {
        $this->migration(
            self::FIRST,
            '$database->execute(
                "CREATE TABLE users (id INTEGER PRIMARY KEY)"
            );',
            '$database->execute("DROP TABLE users");'
        );
    }

    private function profiles(): void
    {
        $this->migration(
            self::SECOND,
            '$database->execute(
                "CREATE TABLE profiles (
                    user_id INTEGER NOT NULL,
                    FOREIGN KEY (user_id) REFERENCES users(id)
                )"
            );',
            '$database->execute("DROP TABLE profiles");'
        );
    }

    private function tableExists(
        string $table
    ): bool {
        return $this->database->scalar(
            'SELECT COUNT(*) FROM sqlite_master
             WHERE type = ? AND name = ?',
            ['table', $table]
        ) === 1;
    }

    public function testDiscoversMigrationsInOrder(): void
    {
        $this->profiles();
        $this->users();

        self::assertSame(
            [self::FIRST, self::SECOND],
            array_keys($this->loader->discover())
        );
    }

    public function testIgnoresNonPhpFiles(): void
    {
        $this->writeFile('README.md', 'Migrations');

        self::assertSame(
            [],
            $this->loader->discover()
        );
    }

    public function testRejectsInvalidMigrationFilename(): void
    {
        $this->writeFile(
            'invalid.php',
            '<?php return null;'
        );

        $this->expectException(
            MigrationException::class
        );

        $this->loader->discover();
    }

    public function testLoadsMigrationContract(): void
    {
        $this->users();

        self::assertInstanceOf(
            MigrationInterface::class,
            $this->loader->load(self::FIRST)
        );
    }

    public function testRejectsInvalidMigrationContract(): void
    {
        $this->writeFile(
            self::FIRST . '.php',
            '<?php return new stdClass();'
        );

        $this->expectException(
            MigrationException::class
        );

        $this->loader->load(self::FIRST);
    }

    public function testAppliesPendingMigration(): void
    {
        $this->users();

        self::assertSame(
            [self::FIRST],
            $this->migrator->migrate()
        );

        self::assertTrue(
            $this->tableExists('users')
        );
    }

    public function testDoesNotRepeatAppliedMigration(): void
    {
        $this->users();

        $this->migrator->migrate();

        self::assertSame(
            [],
            $this->migrator->migrate()
        );
    }

    public function testAppliesMultipleMigrationsInOrder(): void
    {
        $this->profiles();
        $this->users();

        self::assertSame(
            [self::FIRST, self::SECOND],
            $this->migrator->migrate()
        );

        self::assertTrue(
            $this->tableExists('profiles')
        );
    }

    public function testRollsBackInReverseOrder(): void
    {
        $this->users();
        $this->profiles();

        $this->migrator->migrate();

        self::assertSame(
            [self::SECOND, self::FIRST],
            $this->migrator->rollback()
        );

        self::assertFalse(
            $this->tableExists('users')
        );

        self::assertFalse(
            $this->tableExists('profiles')
        );
    }

    public function testRollsBackOnlyLatestBatch(): void
    {
        $this->users();

        $this->migrator->migrate();

        $this->profiles();

        $this->migrator->migrate();

        self::assertSame(
            [self::SECOND],
            $this->migrator->rollback()
        );

        self::assertTrue(
            $this->tableExists('users')
        );

        self::assertFalse(
            $this->tableExists('profiles')
        );
    }

    public function testReturnsEmptyRollback(): void
    {
        self::assertSame(
            [],
            $this->migrator->rollback()
        );
    }

    public function testReportsPendingStatus(): void
    {
        $this->users();

        self::assertSame(
            [[
                'migration' => self::FIRST,
                'status' => 'pending',
                'batch' => null,
            ]],
            $this->migrator->status()
        );

        self::assertFalse(
            $this->tableExists(
                'careminate_migrations'
            )
        );
    }

    public function testReportsAppliedStatus(): void
    {
        $this->users();

        $this->migrator->migrate();

        self::assertSame(
            [[
                'migration' => self::FIRST,
                'status' => 'applied',
                'batch' => 1,
            ]],
            $this->migrator->status()
        );
    }

    public function testReportsMissingMigration(): void
    {
        $this->users();

        $this->migrator->migrate();

        unlink(
            $this->directory
                . DIRECTORY_SEPARATOR
                . self::FIRST
                . '.php'
        );

        self::assertSame(
            [[
                'migration' => self::FIRST,
                'status' => 'missing',
                'batch' => 1,
            ]],
            $this->migrator->status()
        );
    }

    public function testRejectsMigrationWithMissingHistoryFile(): void
    {
        $this->users();

        $this->migrator->migrate();

        unlink(
            $this->directory
                . DIRECTORY_SEPARATOR
                . self::FIRST
                . '.php'
        );

        $this->expectException(
            MigrationException::class
        );

        $this->migrator->migrate();
    }

    public function testRejectsRollbackWithMissingFile(): void
    {
        $this->users();

        $this->migrator->migrate();

        unlink(
            $this->directory
                . DIRECTORY_SEPARATOR
                . self::FIRST
                . '.php'
        );

        $this->expectException(
            MigrationException::class
        );

        $this->migrator->rollback();
    }

    public function testFailedMigrationRollsBackSqliteChanges(): void
    {
        $this->migration(
            self::FIRST,
            '$database->execute(
                "CREATE TABLE users (id INTEGER)"
            );
            throw new RuntimeException("Migration failed");',
            '$database->execute("DROP TABLE users");'
        );

        try {
            $this->migrator->migrate();

            self::fail(
                'Failed migration was accepted.'
            );
        } catch (MigrationException) {
            self::assertFalse(
                $this->tableExists('users')
            );

            $repository = new MigrationRepository(
                $this->database
            );

            self::assertSame(
                [],
                $repository->applied()
            );
        }
    }

    public function testFailedRollbackPreservesHistory(): void
    {
        $this->migration(
            self::FIRST,
            '$database->execute(
                "CREATE TABLE users (id INTEGER)"
            );',
            '$database->execute("DROP TABLE users");
            throw new RuntimeException("Rollback failed");'
        );

        $this->migrator->migrate();

        try {
            $this->migrator->rollback();

            self::fail(
                'Failed rollback was accepted.'
            );
        } catch (MigrationException) {
            self::assertTrue(
                $this->tableExists('users')
            );

            $repository = new MigrationRepository(
                $this->database
            );

            self::assertCount(
                1,
                $repository->applied()
            );
        }
    }

    public function testPreservesPreviouslySuccessfulMigration(): void
    {
        $this->users();

        $this->migration(
            self::SECOND,
            'throw new RuntimeException("Migration failed");',
            'throw new RuntimeException("Not applied");'
        );

        try {
            $this->migrator->migrate();

            self::fail(
                'Failed migration was accepted.'
            );
        } catch (MigrationException) {
            self::assertTrue(
                $this->tableExists('users')
            );

            $repository = new MigrationRepository(
                $this->database
            );

            self::assertCount(
                1,
                $repository->applied()
            );
        }
    }

    public function testSupportsNamedConnection(): void
    {
        $this->users();

        $this->migrator->migrate('secondary');

        self::assertFalse(
            $this->tableExists('users')
        );

        self::assertSame(
            1,
            $this->manager
                ->connection('secondary')
                ->scalar(
                    'SELECT COUNT(*) FROM sqlite_master
                     WHERE name = ?',
                    ['users']
                )
        );
    }

    public function testRejectsExistingTransaction(): void
    {
        $this->users();

        $this->database->pdo()->beginTransaction();

        $this->expectException(
            MigrationException::class
        );

        $this->migrator->migrate();
    }

    public function testGeneratesMigrationFile(): void
    {
        $generator = new MigrationGenerator(
            $this->loader
        );

        $filename = $generator->create(
            'create_examples'
        );

        self::assertStringEndsWith(
            '_create_examples.php',
            $filename
        );

        self::assertInstanceOf(
            MigrationInterface::class,
            $this->loader->load(
                substr($filename, 0, -4)
            )
        );
    }

    public function testRejectsInvalidGenerationName(): void
    {
        $generator = new MigrationGenerator(
            $this->loader
        );

        $this->expectException(
            MigrationException::class
        );

        $generator->create('../invalid');
    }

    public function testGeneratedMigrationRequiresImplementation(): void
    {
        $generator = new MigrationGenerator(
            $this->loader
        );

        $generator->create('create_examples');

        $this->expectException(
            MigrationException::class
        );

        $this->migrator->migrate();
    }


    public function testReleasesLockAfterFailure(): void
    {
        try {
            $this->lock->synchronized(
                static function (): never {
                    throw new RuntimeException(
                        'Expected test failure.'
                    );
                }
            );
        } catch (RuntimeException $exception) {
            self::assertSame(
                'Expected test failure.',
                $exception->getMessage()
            );
        }

        self::assertSame(
            42,
            $this->lock->synchronized(
                static fn (): int => 42
            )
        );
    }


    public function testMigrateCommandRequiresApproval(): void
    {
        $command = new MigrateCommand(
            $this->migrator
        );

        $this->expectException(
            InvalidInputException::class
        );

        $command->execute(
            new Input('migrate'),
            new BufferedOutput()
        );
    }

    public function testRollbackCommandRequiresApproval(): void
    {
        $command = new MigrateRollbackCommand(
            $this->migrator
        );

        $this->expectException(
            InvalidInputException::class
        );

        $command->execute(
            new Input('migrate:rollback'),
            new BufferedOutput()
        );
    }

    public function testExecutesApprovedMigrateCommand(): void
    {
        $this->users();

        $command = new MigrateCommand(
            $this->migrator
        );

        $output = new BufferedOutput();

        self::assertSame(
            0,
            $command->execute(
                new Input(
                    'migrate',
                    [],
                    ['force' => true]
                ),
                $output
            )
        );

        self::assertStringContainsString(
            'Applied: ' . self::FIRST,
            $output->stdout()
        );
    }

    public function testExecutesApprovedRollbackCommand(): void
    {
        $this->users();

        $this->migrator->migrate();

        $command = new MigrateRollbackCommand(
            $this->migrator
        );

        $output = new BufferedOutput();

        self::assertSame(
            0,
            $command->execute(
                new Input(
                    'migrate:rollback',
                    [],
                    ['force' => true]
                ),
                $output
            )
        );

        self::assertFalse(
            $this->tableExists('users')
        );
    }

    public function testStatusCommandProducesJson(): void
    {
        $this->users();

        $command = new MigrateStatusCommand(
            $this->migrator
        );

        $output = new BufferedOutput();

        self::assertSame(
            0,
            $command->execute(
                new Input(
                    'migrate:status',
                    [],
                    ['json' => true]
                ),
                $output
            )
        );

        self::assertJsonStringEqualsJsonString(
            json_encode(
                [[
                    'migration' => self::FIRST,
                    'status' => 'pending',
                    'batch' => null,
                ]],
                JSON_THROW_ON_ERROR
            ),
            $output->stdout()
        );
    }

    public function testMakeMigrationCommand(): void
    {
        $command = new MakeMigrationCommand(
            new MigrationGenerator(
                $this->loader
            )
        );

        self::assertSame(
            0,
            $command->execute(
                new Input(
                    'make:migration',
                    ['create_examples']
                ),
                new BufferedOutput()
            )
        );

        self::assertCount(
            1,
            $this->loader->discover()
        );
    }
}
