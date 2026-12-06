<?php

declare(strict_types=1);

namespace Careminate\Database\Migration;

use Careminate\Database\Migration\Contract\MigrationInterface;
use Careminate\Database\Migration\Exception\MigrationException;
use Throwable;

final class MigrationLoader
{
    private readonly string $directory;

    public function __construct(string $directory)
    {
        $resolved = realpath($directory);

        if (
            $resolved === false
            || !is_dir($resolved)
        ) {
            throw new MigrationException(
                'Migration directory does not exist.'
            );
        }

        $this->directory = $resolved;
    }

    public function directory(): string
    {
        return $this->directory;
    }

    public static function validName(
        string $name
    ): bool {
        return strlen($name) <= 191
            && preg_match(
                '/^[0-9]{4}_[0-9]{2}_[0-9]{2}_[0-9]{6}_[a-z][a-z0-9_]*$/D',
                $name
            ) === 1;
    }

    /**
     * @return array<string, string>
     */
    public function discover(): array
    {
        $entries = scandir($this->directory);

        if ($entries === false) {
            throw new MigrationException(
                'Unable to discover migration files.'
            );
        }

        $migrations = [];

        foreach ($entries as $entry) {
            if (!str_ends_with(strtolower($entry), '.php')) {
                continue;
            }

            $name = substr($entry, 0, -4);

            if (
                !str_ends_with($entry, '.php')
                || !self::validName($name)
            ) {
                throw new MigrationException(
                    'Invalid migration filename.'
                );
            }

            $path = $this->directory
                . DIRECTORY_SEPARATOR
                . $entry;

            if (
                is_link($path)
                || !is_file($path)
                || !is_readable($path)
            ) {
                throw new MigrationException(
                    'Invalid migration file.'
                );
            }

            $resolved = realpath($path);

            if (
                $resolved === false
                || $resolved !== $path
            ) {
                throw new MigrationException(
                    'Migration file resolved unexpectedly.'
                );
            }

            if (isset($migrations[$name])) {
                throw new MigrationException(
                    'Duplicate migration identifier.'
                );
            }

            $migrations[$name] = $resolved;
        }

        ksort($migrations, SORT_STRING);

        return $migrations;
    }

    public function load(
        string $name
    ): MigrationInterface {
        if (!self::validName($name)) {
            throw new MigrationException(
                'Invalid migration identifier.'
            );
        }

        $migrations = $this->discover();

        $path = $migrations[$name] ?? null;

        if ($path === null) {
            throw new MigrationException(
                'Migration file was not found.'
            );
        }

        try {
            $migration = (
                static function (
                    string $file
                ): mixed {
                    return require $file;
                }
            )($path);
        } catch (Throwable $exception) {
            throw new MigrationException(
                'Unable to load migration: ' . $name,
                0,
                $exception
            );
        }

        if (!$migration instanceof MigrationInterface) {
            throw new MigrationException(
                'Migration must implement MigrationInterface.'
            );
        }

        return $migration;
    }
}
