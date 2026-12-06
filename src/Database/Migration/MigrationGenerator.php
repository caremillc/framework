<?php

declare(strict_types=1);

namespace Careminate\Database\Migration;

use Careminate\Database\Migration\Exception\MigrationException;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

final class MigrationGenerator
{
    public function __construct(
        private readonly MigrationLoader $loader
    ) {
    }

    public function create(
        string $name
    ): string {
        if (
            strlen($name) > 160
            || preg_match(
                '/^[a-z][a-z0-9_]*$/D',
                $name
            ) !== 1
        ) {
            throw new MigrationException(
                'Invalid migration name.'
            );
        }

        $timestamp = new DateTimeImmutable(
            'now',
            new DateTimeZone('UTC')
        )->format('Y_m_d_His');

        $identifier = $timestamp
            . '_'
            . $name;

        $filename = $identifier . '.php';

        $path = $this->loader->directory()
            . DIRECTORY_SEPARATOR
            . $filename;

        $stream = @fopen($path, 'xb');

        if ($stream === false) {
            throw new MigrationException(
                'Unable to create migration file. '
                . 'The file may already exist.'
            );
        }

        try {
            try {
                $contents = $this->template();

                $length = strlen($contents);

                $offset = 0;

                while ($offset < $length) {
                    $written = fwrite(
                        $stream,
                        substr($contents, $offset)
                    );

                    if (
                        $written === false
                        || $written === 0
                    ) {
                        throw new MigrationException(
                            'Unable to write migration file.'
                        );
                    }

                    $offset += $written;
                }

                if (!fflush($stream)) {
                    throw new MigrationException(
                        'Unable to flush migration file.'
                    );
                }
            } finally {
                fclose($stream);
            }
        } catch (Throwable $exception) {
            @unlink($path);

            throw new MigrationException(
                'Migration file generation failed.',
                0,
                $exception
            );
        }

        return $filename;
    }

    private function template(): string
    {
        return <<<'PHP'
<?php

declare(strict_types=1);

use Careminate\Database\Contract\ConnectionInterface;
use Careminate\Database\Migration\Contract\MigrationInterface;
use Careminate\Database\Migration\Exception\MigrationException;

return new class implements MigrationInterface {
    public function up(
        ConnectionInterface $database
    ): void {
        throw new MigrationException(
            'Migration up operation has not been implemented.'
        );
    }

    public function down(
        ConnectionInterface $database
    ): void {
        throw new MigrationException(
            'Migration down operation has not been implemented.'
        );
    }
};

PHP;
    }
}
