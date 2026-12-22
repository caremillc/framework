<?php

declare(strict_types=1);

namespace Careminate\Development\Command;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\ExitCode;
use Careminate\Development\Exception\GenerationException;
use Careminate\Development\Exception\InvalidGenerationInput;
use Careminate\Development\GeneratorKind;
use Careminate\Development\SourceGenerator;

abstract class GeneratorCommand implements CommandInterface
{
    final public function __construct(private readonly SourceGenerator $generator)
    {
    }

    abstract protected static function kind(): GeneratorKind;

    final public static function name(): string
    {
        return 'make:'.static::kind()->value;
    }

    final public static function description(): string
    {
        return 'Generate an application '.static::kind()->value.' class.';
    }

    final public static function usage(): string
    {
        $option = static::kind()->requiredOption();

        return 'php careminate '.static::name().' <ClassName>'
            .($option === null ? '' : ' --'.$option.'=value').' [--dry-run]';
    }

    final public static function maxArguments(): int
    {
        return 1;
    }

    /** @return array<string, bool> */
    final public static function options(): array
    {
        $required = static::kind()->requiredOption();

        return $required === null ? ['dry-run' => false] : ['dry-run' => false, $required => true];
    }

    final public function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $name = $input->argument(0);
            if ($name === null) {
                throw new InvalidGenerationInput('Class name is required.');
            }
            $required = static::kind()->requiredOption();
            $option = $required === null ? null : $input->option($required);
            if (is_bool($option)) {
                throw new InvalidGenerationInput('Generator option requires a value.');
            }
            $dryRun = $input->option('dry-run') === true;
            $path = $this->generator->generate(static::kind(), $name, $option, $dryRun);
            $output->writeln(($dryRun ? 'Would create: ' : 'Created: ').$path);

            return ExitCode::Success->value;
        } catch (InvalidGenerationInput $exception) {
            $output->error($exception->getMessage());

            return ExitCode::Invalid->value;
        } catch (GenerationException $exception) {
            $output->error($exception->getMessage());

            return ExitCode::Failure->value;
        }
    }
}
