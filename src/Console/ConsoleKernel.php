<?php

declare(strict_types=1);

namespace Careminate\Console;

use Careminate\Console\Contract\KernelInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\Exception\InvalidInputException;
use Careminate\Console\Input\InputParser;
use Careminate\Exception\Contract\ExceptionReporterInterface;
use Careminate\Foundation\Application;
use Throwable;

final class ConsoleKernel implements KernelInterface
{
    public function __construct(
        private readonly Application $application,
        private readonly InputParser $parser,
        private readonly ConsoleApplication $console,
        private readonly ExceptionReporterInterface $reporter
    ) {
    }

    /**
     * @param list<string> $arguments
     */
    public function handle(
        array $arguments,
        OutputInterface $output
    ): int {
        try {
            $this->application->boot();

            $input = $this->parser->parse(
                $arguments
            );

            return $this->console->run(
                $input,
                $output
            );
        } catch (InvalidInputException $exception) {
            $output->error(
                'Error: ' . $exception->getMessage()
            );

            return ExitCode::Invalid->value;
        } catch (Throwable $exception) {
            try {
                $this->reporter->report(
                    $exception
                );
            } catch (Throwable) {
                // Reporting failures must not hide
                // the original command failure.
            }

            $output->error(
                'Console command execution failed.'
            );

            return ExitCode::Failure->value;
        }
    }
}
