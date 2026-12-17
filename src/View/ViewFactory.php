<?php

declare(strict_types=1);

namespace Careminate\View;

use Careminate\View\Contract\ViewEngineInterface;
use Careminate\View\Contract\ViewFactoryInterface;
use Careminate\View\Contract\ViewInterface;

final class ViewFactory implements ViewFactoryInterface
{
    /** @var array<string,mixed> */
    private array $shared = [];
    public function __construct(private readonly ViewEngineInterface $engine)
    {
    }
    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }
    /** @param array<string,mixed> $data */
    public function make(string $name, array $data = []): ViewInterface
    {
        return new View($this->engine, $name, array_replace($this->shared, $data));
    }
    /** @param array<string,mixed> $data */
    public function render(string $name, array $data = []): string
    {
        return $this->make($name, $data)->render();
    }
}
