<?php

declare(strict_types=1);

namespace Careminate\Console\Input;

use Careminate\Console\Exception\InvalidInputException;

final class InputParser
{
    /**
     * @param list<string> $arguments
     */
    public function parse(array $arguments): Input
    {
        $tokens = array_slice($arguments, 1);

        $command = $tokens[0] ?? 'list';

        if ($command === '--help') {
            $command = 'help';
        }

        if (
            preg_match(
                '/^[a-z][a-z0-9:_-]*$/D',
                $command
            ) !== 1
        ) {
            throw new InvalidInputException(
                'Invalid command name.'
            );
        }

        $positionals = [];
        $options = [];
        $parseOptions = true;

        foreach (array_slice($tokens, 1) as $token) {
            if ($parseOptions && $token === '--') {
                $parseOptions = false;

                continue;
            }

            if (
                !$parseOptions
                || !str_starts_with($token, '-')
                || $token === '-'
            ) {
                $positionals[] = $token;

                continue;
            }

            if (!str_starts_with($token, '--')) {
                throw new InvalidInputException(
                    'Short options are not supported.'
                );
            }

            $parts = explode(
                '=',
                substr($token, 2),
                2
            );

            $name = $parts[0];

            if (
                preg_match(
                    '/^[a-z][a-z0-9-]*$/D',
                    $name
                ) !== 1
            ) {
                throw new InvalidInputException(
                    'Invalid option name.'
                );
            }

            if (array_key_exists($name, $options)) {
                throw new InvalidInputException(
                    'Duplicate command option.'
                );
            }

            $options[$name] = $parts[1] ?? true;
        }

        return new Input(
            $command,
            $positionals,
            $options
        );
    }
}
