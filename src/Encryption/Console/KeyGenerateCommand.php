<?php

declare(strict_types=1);

namespace Careminate\Encryption\Console;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Encryption\EncryptionKey;

final class KeyGenerateCommand implements CommandInterface
{
    public static function name(): string
    {
        return 'key:generate';
    }
    public static function description(): string
    {
        return 'Generate a new encryption key without modifying configuration.';
    }
    public static function usage(): string
    {
        return 'key:generate';
    }
    public static function maxArguments(): int
    {
        return 0;
    }
    /** @return array<string, bool> */
    public static function options(): array
    {
        return [];
    }
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(EncryptionKey::generate('new')->export());
        return 0;
    }
}
