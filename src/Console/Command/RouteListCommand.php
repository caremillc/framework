<?php

declare(strict_types=1);

namespace Careminate\Console\Command;

use Careminate\Console\Contract\CommandInterface;
use Careminate\Console\Contract\InputInterface;
use Careminate\Console\Contract\OutputInterface;
use Careminate\Console\Exception\InvalidInputException;
use Careminate\Console\ExitCode;
use Careminate\Routing\Contract\RouterInterface;
use Careminate\Routing\Route;
use Closure;

final class RouteListCommand implements CommandInterface
{
    public function __construct(
        private readonly RouterInterface $router
    ) {
    }

    public static function name(): string
    {
        return 'route:list';
    }

    public static function description(): string
    {
        return 'List registered HTTP routes.';
    }

    public static function usage(): string
    {
        return 'php careminate route:list '
            . '[--method=GET] [--name=prefix] [--json]';
    }

    public static function maxArguments(): int
    {
        return 0;
    }

    /**
     * @return array<string, bool>
     */
    public static function options(): array
    {
        return [
            'method' => true,
            'name' => true,
            'json' => false,
        ];
    }

    public function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $method = $input->option('method');
        $name = $input->option('name');

        if ($method !== null) {
            if (
                !is_string($method)
                || preg_match(
                    '/^[A-Za-z][A-Za-z0-9_-]*$/D',
                    $method
                ) !== 1
            ) {
                throw new InvalidInputException(
                    'Invalid HTTP method filter.'
                );
            }

            $method = strtoupper($method);
        }

        if (
            $name !== null
            && !is_string($name)
        ) {
            throw new InvalidInputException(
                'Invalid route name filter.'
            );
        }

        $rows = [];

        foreach ($this->router->routes() as $route) {
            if (
                $method !== null
                && !in_array(
                    $method,
                    $route->methods(),
                    true
                )
            ) {
                continue;
            }

            if (
                $name !== null
                && !str_starts_with(
                    $route->name() ?? '',
                    $name
                )
            ) {
                continue;
            }

            $rows[] = $this->describe($route);
        }

        if ($input->hasOption('json')) {
            $output->writeln(
                json_encode(
                    $rows,
                    JSON_THROW_ON_ERROR
                    | JSON_INVALID_UTF8_SUBSTITUTE
                    | JSON_UNESCAPED_SLASHES
                    | JSON_UNESCAPED_UNICODE
                    | JSON_PRETTY_PRINT
                )
            );

            return ExitCode::Success->value;
        }

        $this->renderTable(
            $rows,
            $output
        );

        return ExitCode::Success->value;
    }

    /**
     * @return array{
     *     methods: list<string>,
     *     path: string,
     *     name: string|null,
     *     handler: string,
     *     middleware: list<string>
     * }
     */
    private function describe(Route $route): array
    {
        $handler = $route->handler();

        $action = match (true) {
            $handler instanceof Closure => 'Closure',
            is_array($handler) =>
                $handler[0] . '::' . $handler[1],
            default => $handler . '::__invoke',
        };

        $middleware = [];

        foreach ($route->middleware() as $entry) {
            $middleware[] = is_string($entry)
                ? $entry
                : $entry::class;
        }

        return [
            'methods' => $route->methods(),
            'path' => $route->path(),
            'name' => $route->name(),
            'handler' => $action,
            'middleware' => $middleware,
        ];
    }

    /**
     * @param list<array{
     *     methods: list<string>,
     *     path: string,
     *     name: string|null,
     *     handler: string,
     *     middleware: list<string>
     * }> $rows
     */
    private function renderTable(
        array $rows,
        OutputInterface $output
    ): void {
        $table = [
            [
                'METHOD',
                'URI',
                'NAME',
                'MIDDLEWARE',
            ],
        ];

        foreach ($rows as $row) {
            $table[] = [
                implode('|', $row['methods']),
                $this->safeText($row['path']),
                $this->safeText($row['name'] ?? '-'),
                (string) count($row['middleware']),
            ];
        }

        $widths = [6, 3, 4, 10];

        foreach ($table as $row) {
            foreach ($row as $index => $value) {
                $widths[$index] = max(
                    $widths[$index],
                    strlen($value)
                );
            }
        }

        foreach ($table as $row) {
            $columns = [];

            foreach ($row as $index => $value) {
                $columns[] = str_pad(
                    $value,
                    $widths[$index]
                );
            }

            $output->writeln(
                rtrim(
                    implode('  ', $columns)
                )
            );
        }

        $output->writeln();

        $output->writeln(
            sprintf(
                'Total routes: %d',
                count($rows)
            )
        );
    }

    private function safeText(string $value): string
    {
        return preg_replace(
            '/[\x00-\x1F\x7F]/',
            '?',
            $value
        ) ?? '[invalid]';
    }
}
